<?php
/**
 * XLSX Export Endpoint (Admin)
 * Generates real .xlsx files (no Composer dependency) based on current report filters
 */

session_start();
require_once '../includes/config.php';
require_once '../includes/db.php';

// Only admins can export
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo 'Forbidden';
    exit();
}

// Input params (align with admin/reports.php)
$report_type = isset($_GET['type']) ? $_GET['type'] : 'revenue';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-01');
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d');
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$agent_filter = isset($_GET['agent']) ? $_GET['agent'] : 'all';
$service_filter = isset($_GET['service']) ? $_GET['service'] : 'all';

// Fetch report data (reuse queries from reports.php)
$rows = [];
$headers = [];

try {
    if ($report_type === 'revenue') {
        $headers = [
            '#', 'Tracking No.', 'Date', 'Sender', 'Receiver', 'Route', 'Service', 'Weight', 'Amount', 'Payment', 'Status'
        ];
        $query = "
            SELECT 
                c.tracking_number,
                c.booking_date,
                c.sender_name,
                c.receiver_name,
                sc.city_name as sender_city,
                rc.city_name as receiver_city,
                s.service_name,
                c.weight,
                c.total_amount,
                c.payment_status,
                c.current_status
            FROM couriers c
            LEFT JOIN cities sc ON c.sender_city_id = sc.city_id
            LEFT JOIN cities rc ON c.receiver_city_id = rc.city_id
            LEFT JOIN services s ON c.service_id = s.service_id
            WHERE c.booking_date BETWEEN :date_from AND :date_to
        ";
        if ($status_filter !== 'all') $query .= " AND c.current_status = :status";
        if ($agent_filter !== 'all') $query .= " AND c.assigned_agent_id = :agent_id";
        if ($service_filter !== 'all') $query .= " AND c.service_id = :service_id";
        $query .= " ORDER BY c.booking_date DESC";

        $stmt = $pdo->prepare($query);
        $params = [
            'date_from' => $date_from . ' 00:00:00',
            'date_to'   => $date_to . ' 23:59:59',
        ];
        if ($status_filter !== 'all') $params['status'] = $status_filter;
        if ($agent_filter !== 'all') $params['agent_id'] = $agent_filter;
        if ($service_filter !== 'all') $params['service_id'] = $service_filter;
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $i = 1;
        foreach ($data as $r) {
            $rows[] = [
                $i++,
                (string)$r['tracking_number'],
                date('Y-m-d', strtotime($r['booking_date'])),
                (string)$r['sender_name'],
                (string)$r['receiver_name'],
                (string)($r['sender_city'] . ' -> ' . $r['receiver_city']),
                (string)$r['service_name'],
                (float)$r['weight'],
                (float)$r['total_amount'],
                ucfirst((string)$r['payment_status']),
                ucwords(str_replace('_', ' ', (string)$r['current_status'])),
            ];
        }
    } elseif ($report_type === 'agent_performance') {
        $headers = ['#','Agent Name','Employee Code','City','Total Assigned','Delivered','In Transit','Pending','Revenue','Success Rate %'];
        $query = "
            SELECT 
                u.full_name as agent_name,
                ag.employee_code,
                ci.city_name as agent_city,
                COUNT(c.courier_id) as total_assigned,
                SUM(CASE WHEN c.current_status = 'delivered' THEN 1 ELSE 0 END) as delivered,
                SUM(CASE WHEN c.current_status = 'in_transit' THEN 1 ELSE 0 END) as in_transit,
                SUM(CASE WHEN c.current_status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(c.total_amount) as total_revenue,
                ROUND((SUM(CASE WHEN c.current_status = 'delivered' THEN 1 ELSE 0 END) / NULLIF(COUNT(c.courier_id),0) * 100), 2) as success_rate
            FROM users u
            INNER JOIN agents ag ON u.user_id = ag.user_id
            LEFT JOIN cities ci ON ag.city_id = ci.city_id
            LEFT JOIN couriers c ON ag.agent_id = c.assigned_agent_id 
                AND c.booking_date BETWEEN :date_from AND :date_to
            WHERE u.role = 'agent'
        ";
        if ($agent_filter !== 'all') $query .= " AND ag.agent_id = :agent_id";
        $query .= " GROUP BY u.user_id, u.full_name, ag.employee_code, ci.city_name ORDER BY total_assigned DESC";
        $stmt = $pdo->prepare($query);
        $params = [ 'date_from' => $date_from . ' 00:00:00', 'date_to' => $date_to . ' 23:59:59' ];
        if ($agent_filter !== 'all') $params['agent_id'] = $agent_filter;
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $i = 1;
        foreach ($data as $r) {
            $rows[] = [
                $i++,
                (string)$r['agent_name'],
                (string)$r['employee_code'],
                (string)($r['agent_city'] ?? 'N/A'),
                (int)($r['total_assigned'] ?? 0),
                (int)($r['delivered'] ?? 0),
                (int)($r['in_transit'] ?? 0),
                (int)($r['pending'] ?? 0),
                (float)($r['total_revenue'] ?? 0),
                (float)($r['success_rate'] ?? 0),
            ];
        }
    } elseif ($report_type === 'customer_bookings') {
        $headers = ['#','Customer Name','Email','Phone','City','Total Bookings','Delivered','Total Spent','Last Booking'];
        $query = "
            SELECT 
                u.full_name as customer_name,
                u.email,
                u.phone,
                ci.city_name as customer_city,
                COUNT(c.courier_id) as total_bookings,
                SUM(CASE WHEN c.current_status = 'delivered' THEN 1 ELSE 0 END) as delivered,
                SUM(c.total_amount) as total_spent,
                MAX(c.booking_date) as last_booking
            FROM users u
            LEFT JOIN customers cu ON u.user_id = cu.user_id
            LEFT JOIN cities ci ON cu.city_id = ci.city_id
            LEFT JOIN couriers c ON cu.customer_id = c.customer_id 
                AND c.booking_date BETWEEN :date_from AND :date_to
            WHERE u.role = 'customer'
            GROUP BY u.user_id, u.full_name, u.email, u.phone, ci.city_name
            HAVING total_bookings > 0
            ORDER BY total_spent DESC
        ";
        $stmt = $pdo->prepare($query);
        $stmt->execute([ 'date_from' => $date_from . ' 00:00:00', 'date_to' => $date_to . ' 23:59:59' ]);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $i = 1;
        foreach ($data as $r) {
            $rows[] = [
                $i++,
                (string)$r['customer_name'],
                (string)$r['email'],
                (string)$r['phone'],
                (string)($r['customer_city'] ?? 'N/A'),
                (int)$r['total_bookings'],
                (int)$r['delivered'],
                (float)$r['total_spent'],
                $r['last_booking'] ? date('Y-m-d', strtotime($r['last_booking'])) : 'N/A',
            ];
        }
    } elseif ($report_type === 'service_performance') {
        $headers = ['#','Service Name','Base Rate','Per KG Rate','Total Bookings','Total Revenue','Avg Revenue','Total Weight','Delivered'];
        $query = "
            SELECT 
                s.service_name,
                s.base_rate,
                s.rate_per_kg,
                COUNT(c.courier_id) as total_bookings,
                SUM(c.total_amount) as total_revenue,
                AVG(c.total_amount) as avg_revenue,
                SUM(c.weight) as total_weight,
                SUM(CASE WHEN c.current_status = 'delivered' THEN 1 ELSE 0 END) as delivered_count
            FROM services s
            LEFT JOIN couriers c ON s.service_id = c.service_id 
                AND c.booking_date BETWEEN :date_from AND :date_to
            WHERE s.is_active = 1
        ";
        if ($service_filter !== 'all') $query .= " AND s.service_id = :service_id";
        $query .= " GROUP BY s.service_id, s.service_name, s.base_rate, s.rate_per_kg ORDER BY total_revenue DESC";
        $stmt = $pdo->prepare($query);
        $params = [ 'date_from' => $date_from . ' 00:00:00', 'date_to' => $date_to . ' 23:59:59' ];
        if ($service_filter !== 'all') $params['service_id'] = $service_filter;
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $i = 1;
        foreach ($data as $r) {
            $rows[] = [
                $i++,
                (string)$r['service_name'],
                (float)$r['base_rate'],
                (float)$r['rate_per_kg'],
                (int)($r['total_bookings'] ?? 0),
                (float)($r['total_revenue'] ?? 0),
                (float)($r['avg_revenue'] ?? 0),
                (float)($r['total_weight'] ?? 0),
                (int)($r['delivered_count'] ?? 0),
            ];
        }
    } else {
        throw new Exception('Invalid report type');
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Error generating report: ' . htmlspecialchars($e->getMessage());
    exit();
}

// If ZipArchive isn't available, we'll fallback to Excel XML (.xls) which opens in Excel/Sheets
$zipAvailable = class_exists('ZipArchive');

function xlsx_escape($str) {
    $str = (string)$str;
    return htmlspecialchars($str, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

function buildXlsx(array $headers, array $rows, string $sheetName = 'Report') {
    $sheetName = preg_replace('/[^A-Za-z0-9 _-]/', '', $sheetName);

    // Build sheet XML
    $colsCount = max(1, count($headers));
    $columns = '';
    for ($i = 0; $i < $colsCount; $i++) { $columns .= '<col min="'.($i+1).'" max="'.($i+1).'" width="20" customWidth="1"/>';}    

    $sheetData = '<row>'; // header
    foreach ($headers as $h) {
        $sheetData .= '<c t="inlineStr"><is><t>'.xlsx_escape($h).'</t></is></c>';
    }
    $sheetData .= '</row>';

    foreach ($rows as $r) {
        $sheetData .= '<row>';
        foreach ($r as $cell) {
            if (is_numeric($cell)) {
                $sheetData .= '<c t="n"><v>'.(0 + $cell).'</v></c>';
            } else {
                $sheetData .= '<c t="inlineStr"><is><t>'.xlsx_escape((string)$cell).'</t></is></c>';
            }
        }
        $sheetData .= '</row>';
    }

    $sheetXml = '<?xml version="1.0" encoding="UTF-8"?>'
        .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
        .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        .'<cols>'.$columns.'</cols>'
        .'<sheetData>'.$sheetData.'</sheetData>'
        .'</worksheet>';

    $workbookXml = '<?xml version="1.0" encoding="UTF-8"?>'
        .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
        .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        .'<sheets>'
        .'<sheet name="'.xlsx_escape($sheetName).'" sheetId="1" r:id="rId1"/>'
        .'</sheets>'
        .'</workbook>';

    $workbookRels = '<?xml version="1.0" encoding="UTF-8"?>'
        .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        .'</Relationships>';

    $contentTypes = '<?xml version="1.0" encoding="UTF-8"?>'
        .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        .'<Default Extension="xml" ContentType="application/xml"/>'
        .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        .'</Types>';

    $rootRels = '<?xml version="1.0" encoding="UTF-8"?>'
        .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        .'</Relationships>';

    $zip = new ZipArchive();
    $tmpFile = tempnam(sys_get_temp_dir(), 'xlsx_');
    $zip->open($tmpFile, ZipArchive::OVERWRITE);
    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $rootRels);
    $zip->addFromString('xl/workbook.xml', $workbookXml);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
    $zip->close();
    return $tmpFile;
}

$sheetTitleMap = [
    'revenue' => 'Revenue Report',
    'agent_performance' => 'Agent Performance',
    'customer_bookings' => 'Customer Bookings',
    'service_performance' => 'Service Performance',
];
$sheetName = $sheetTitleMap[$report_type] ?? 'Report';

if ($zipAvailable) {
    // Preferred: real XLSX
    $filePath = buildXlsx($headers, $rows, $sheetName);
    $fileName = 'report_' . $report_type . '_' . date('Y-m-d') . '.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    header('Content-Length: ' . filesize($filePath));
    header('Pragma: public');
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
    readfile($filePath);
    @unlink($filePath);
    exit();
}

// Fallback: Excel 2003 XML (.xls) - compatible with Excel and Google Sheets
function buildExcelXml(array $headers, array $rows, string $sheetName = 'Report') {
    $sheetName = preg_replace('/[^A-Za-z0-9 _-]/', '', $sheetName);
    $xml = '<?xml version="1.0"?>' .
        '<?mso-application progid="Excel.Sheet"?>' .
        '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" ' .
        'xmlns:o="urn:schemas-microsoft-com:office:office" ' .
        'xmlns:x="urn:schemas-microsoft-com:office:excel" ' .
        'xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet" ' .
        'xmlns:html="http://www.w3.org/TR/REC-html40">';
    $xml .= '<Worksheet ss:Name="' . xlsx_escape($sheetName) . '"><Table>';

    // Header row (bold)
    $xml .= '<Row>';
    foreach ($headers as $h) {
        $xml .= '<Cell><Data ss:Type="String"><![CDATA[' . $h . ']]></Data></Cell>';
    }
    $xml .= '</Row>';

    foreach ($rows as $r) {
        $xml .= '<Row>';
        foreach ($r as $cell) {
            if (is_numeric($cell)) {
                $xml .= '<Cell><Data ss:Type="Number">' . (0 + $cell) . '</Data></Cell>';
            } else {
                $xml .= '<Cell><Data ss:Type="String"><![CDATA[' . (string)$cell . ']]></Data></Cell>';
            }
        }
        $xml .= '</Row>';
    }

    $xml .= '</Table></Worksheet></Workbook>';
    return $xml;
}

$xml = buildExcelXml($headers, $rows, $sheetName);
$fileName = 'report_' . $report_type . '_' . date('Y-m-d') . '.xls';
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="' . $fileName . '"');
header('Pragma: public');
header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
echo $xml;
exit();


