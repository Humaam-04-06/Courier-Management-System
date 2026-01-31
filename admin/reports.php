<?php
/**
 * Admin Reports Page
 * Generate comprehensive business reports with PDF/Excel export
 * Author: Courier Management System
 * Theme: Professional Glassmorphism with Blue (#007BFF)
 */

session_start();
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

// Get filter parameters
$report_type = isset($_GET['type']) ? $_GET['type'] : 'revenue';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-01'); // First day of current month
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d'); // Today
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$agent_filter = isset($_GET['agent']) ? $_GET['agent'] : 'all';
$service_filter = isset($_GET['service']) ? $_GET['service'] : 'all';

// Fetch report data based on type
$reportData = [];
$summaryStats = [];

try {
    // Get summary statistics
    $statsQuery = "
        SELECT 
            COUNT(*) as total_bookings,
            SUM(total_amount) as total_revenue,
            SUM(CASE WHEN current_status = 'delivered' THEN 1 ELSE 0 END) as delivered_count,
            SUM(CASE WHEN current_status = 'delivered' THEN total_amount ELSE 0 END) as delivered_revenue,
            AVG(total_amount) as avg_order_value,
            SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END) as paid_revenue,
            SUM(CASE WHEN payment_status = 'pending' THEN total_amount ELSE 0 END) as pending_revenue
        FROM couriers 
        WHERE booking_date BETWEEN :date_from AND :date_to
    ";
    
    $stmt = $pdo->prepare($statsQuery);
    $stmt->execute([
        'date_from' => $date_from . ' 00:00:00',
        'date_to' => $date_to . ' 23:59:59'
    ]);
    $summaryStats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Revenue Report
    if ($report_type === 'revenue') {
        $query = "
            SELECT 
                c.courier_id,
                c.tracking_number,
                c.booking_date,
                c.sender_name,
                c.receiver_name,
                sc.city_name as sender_city,
                rc.city_name as receiver_city,
                s.service_name,
                c.weight,
                c.total_amount,
                c.paid_amount,
                c.payment_status,
                c.payment_method,
                c.current_status,
                u.full_name as agent_name
            FROM couriers c
            LEFT JOIN cities sc ON c.sender_city_id = sc.city_id
            LEFT JOIN cities rc ON c.receiver_city_id = rc.city_id
            LEFT JOIN services s ON c.service_id = s.service_id
            LEFT JOIN agents a ON c.assigned_agent_id = a.agent_id
            LEFT JOIN users u ON a.user_id = u.user_id
            WHERE c.booking_date BETWEEN :date_from AND :date_to
        ";
        
        if ($status_filter !== 'all') {
            $query .= " AND c.current_status = :status";
        }
        if ($agent_filter !== 'all') {
            $query .= " AND c.assigned_agent_id = :agent_id";
        }
        if ($service_filter !== 'all') {
            $query .= " AND c.service_id = :service_id";
        }
        
        $query .= " ORDER BY c.booking_date DESC";
        
        $stmt = $pdo->prepare($query);
        $params = [
            'date_from' => $date_from . ' 00:00:00',
            'date_to' => $date_to . ' 23:59:59'
        ];
        
        if ($status_filter !== 'all') $params['status'] = $status_filter;
        if ($agent_filter !== 'all') $params['agent_id'] = $agent_filter;
        if ($service_filter !== 'all') $params['service_id'] = $service_filter;
        
        $stmt->execute($params);
        $reportData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Agent Performance Report
    elseif ($report_type === 'agent_performance') {
        $query = "
            SELECT 
                u.user_id,
                u.full_name as agent_name,
                ag.employee_code,
                ci.city_name as agent_city,
                COUNT(c.courier_id) as total_assigned,
                SUM(CASE WHEN c.current_status = 'delivered' THEN 1 ELSE 0 END) as delivered,
                SUM(CASE WHEN c.current_status = 'in_transit' THEN 1 ELSE 0 END) as in_transit,
                SUM(CASE WHEN c.current_status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(c.total_amount) as total_revenue,
                ROUND((SUM(CASE WHEN c.current_status = 'delivered' THEN 1 ELSE 0 END) / COUNT(c.courier_id) * 100), 2) as success_rate
            FROM users u
            INNER JOIN agents ag ON u.user_id = ag.user_id
            LEFT JOIN cities ci ON ag.city_id = ci.city_id
            LEFT JOIN couriers c ON ag.agent_id = c.assigned_agent_id 
                AND c.booking_date BETWEEN :date_from AND :date_to
            WHERE u.role = 'agent'
        ";
        
        if ($agent_filter !== 'all') {
            $query .= " AND ag.agent_id = :agent_id";
        }
        
        $query .= " GROUP BY u.user_id, u.full_name, ag.employee_code, ci.city_name
                    ORDER BY total_assigned DESC";
        
        $stmt = $pdo->prepare($query);
        $params = [
            'date_from' => $date_from . ' 00:00:00',
            'date_to' => $date_to . ' 23:59:59'
        ];
        
        if ($agent_filter !== 'all') $params['agent_id'] = $agent_filter;
        
        $stmt->execute($params);
        $reportData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Customer Bookings Report
    elseif ($report_type === 'customer_bookings') {
        $query = "
            SELECT 
                u.user_id,
                u.full_name as customer_name,
                u.email,
                u.phone,
                ci.city_name as customer_city,
                COUNT(c.courier_id) as total_bookings,
                SUM(c.total_amount) as total_spent,
                SUM(CASE WHEN c.current_status = 'delivered' THEN 1 ELSE 0 END) as delivered,
                SUM(CASE WHEN c.current_status = 'delivered' THEN c.total_amount ELSE 0 END) as delivered_revenue,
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
        $stmt->execute([
            'date_from' => $date_from . ' 00:00:00',
            'date_to' => $date_to . ' 23:59:59'
        ]);
        $reportData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Service Performance Report
    elseif ($report_type === 'service_performance') {
        $query = "
            SELECT 
                s.service_id,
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
        
        if ($service_filter !== 'all') {
            $query .= " AND s.service_id = :service_id";
        }
        
        $query .= " GROUP BY s.service_id, s.service_name, s.base_rate, s.rate_per_kg
                    ORDER BY total_revenue DESC";
        
        $stmt = $pdo->prepare($query);
        $params = [
            'date_from' => $date_from . ' 00:00:00',
            'date_to' => $date_to . ' 23:59:59'
        ];
        
        if ($service_filter !== 'all') $params['service_id'] = $service_filter;
        
        $stmt->execute($params);
        $reportData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Daily Revenue Chart Data
    $chartQuery = "
        SELECT 
            DATE(booking_date) as date,
            COUNT(*) as bookings,
            SUM(total_amount) as revenue
        FROM couriers
        WHERE booking_date BETWEEN :date_from AND :date_to
        GROUP BY DATE(booking_date)
        ORDER BY date ASC
    ";
    $stmt = $pdo->prepare($chartQuery);
    $stmt->execute([
        'date_from' => $date_from . ' 00:00:00',
        'date_to' => $date_to . ' 23:59:59'
    ]);
    $chartData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all agents for filter dropdown
    $agentsQuery = "SELECT a.agent_id, u.full_name, ag.employee_code 
                    FROM agents a
                    INNER JOIN users u ON a.user_id = u.user_id
                    INNER JOIN agents ag ON a.agent_id = ag.agent_id
                    WHERE u.status = 'active'
                    ORDER BY u.full_name";
    $agentsList = $pdo->query($agentsQuery)->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all services for filter dropdown
    $servicesQuery = "SELECT service_id, service_name FROM services WHERE is_active = 1 ORDER BY service_name";
    $servicesList = $pdo->query($servicesQuery)->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}

$pageTitle = "Reports & Analytics";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - Admin Panel</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard-layout.css">
    <link rel="stylesheet" href="../assets/css/footer.css">
    <link rel="stylesheet" href="../assets/css/glassmorphism.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>navbar.css">
    <link rel="stylesheet" href="../assets/css/reports.css">
</head>
<body class="dashboard-layout">

<!-- Include Public Navbar -->
    <?php include '../includes/navbar.php'; ?>
    
    <!-- Include Sidebar -->
    <?php include '../includes/sidebar.php'; ?>
    
<!-- Include Header -->
    <?php // include '../includes/dashboard-header.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <div class="reports-container">
        <div class="col-12">
            <div class="glass-card p-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap">
                    <div>
                        <h2 class="mb-2"><i class="fas fa-chart-line me-2"></i>Reports & Analytics</h2>
                        <p class="text-muted mb-0">Generate comprehensive business intelligence reports</p>
                    </div>
                    <div class="d-flex gap-2 mt-3 mt-md-0">
                        <button class="btn btn-primary" onclick="printReport()">
                            <i class="fas fa-print me-2"></i>Print
                        </button>
                        <button class="btn btn-success" onclick="exportToExcel()">
                            <i class="fas fa-file-excel me-2"></i>Excel
                        </button>
                        <button class="btn btn-danger" onclick="exportToPDF()">
                            <i class="fas fa-file-pdf me-2"></i>PDF
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-12">
            <div class="glass-card p-4">
                <h5 class="mb-3"><i class="fas fa-filter me-2"></i>Filters</h5>
                <form method="GET" action="" id="filterForm">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Report Type</label>
                            <select name="type" class="form-select" id="reportType">
                                <option value="revenue" <?php echo $report_type === 'revenue' ? 'selected' : ''; ?>>Revenue Report</option>
                                <option value="agent_performance" <?php echo $report_type === 'agent_performance' ? 'selected' : ''; ?>>Agent Performance</option>
                                <option value="customer_bookings" <?php echo $report_type === 'customer_bookings' ? 'selected' : ''; ?>>Customer Bookings</option>
                                <option value="service_performance" <?php echo $report_type === 'service_performance' ? 'selected' : ''; ?>>Service Performance</option>
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">From Date</label>
                            <input type="date" name="date_from" class="form-control" value="<?php echo $date_from; ?>" max="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">To Date</label>
                            <input type="date" name="date_to" class="form-control" value="<?php echo $date_to; ?>" max="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="col-md-2" id="statusFilterDiv" style="display: <?php echo $report_type === 'revenue' ? 'block' : 'none'; ?>;">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Status</option>
                                <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="picked_up" <?php echo $status_filter === 'picked_up' ? 'selected' : ''; ?>>Picked Up</option>
                                <option value="in_transit" <?php echo $status_filter === 'in_transit' ? 'selected' : ''; ?>>In Transit</option>
                                <option value="out_for_delivery" <?php echo $status_filter === 'out_for_delivery' ? 'selected' : ''; ?>>Out for Delivery</option>
                                <option value="delivered" <?php echo $status_filter === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                            </select>
                        </div>
                        
                        <div class="col-md-2" id="agentFilterDiv" style="display: <?php echo in_array($report_type, ['revenue', 'agent_performance']) ? 'block' : 'none'; ?>;">
                            <label class="form-label">Agent</label>
                            <select name="agent" class="form-select">
                                <option value="all">All Agents</option>
                                <?php foreach ($agentsList as $agent): ?>
                                    <option value="<?php echo $agent['agent_id']; ?>" <?php echo $agent_filter == $agent['agent_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($agent['full_name']) . ' (' . $agent['employee_code'] . ')'; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-2" id="serviceFilterDiv" style="display: <?php echo in_array($report_type, ['revenue', 'service_performance']) ? 'block' : 'none'; ?>;">
                            <label class="form-label">Service</label>
                            <select name="service" class="form-select">
                                <option value="all">All Services</option>
                                <?php foreach ($servicesList as $service): ?>
                                    <option value="<?php echo $service['service_id']; ?>" <?php echo $service_filter == $service['service_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($service['service_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-1 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="stat-card glass-card p-4">
                <div class="stat-icon">
                    <i class="fas fa-box"></i>
                </div>
                <div class="stat-content">
                    <h3 class="stat-number" data-target="<?php echo $summaryStats['total_bookings'] ?? 0; ?>">0</h3>
                    <p class="stat-label">Total Bookings</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="stat-card glass-card p-4">
                <div class="stat-icon">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="stat-content">
                    <h3 class="stat-number">PKR <span data-target="<?php echo number_format($summaryStats['total_revenue'] ?? 0, 0); ?>">0</span></h3>
                    <p class="stat-label">Total Revenue</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="stat-card glass-card p-4">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <h3 class="stat-number" data-target="<?php echo $summaryStats['delivered_count'] ?? 0; ?>">0</h3>
                    <p class="stat-label">Delivered</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="stat-card glass-card p-4">
                <div class="stat-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-content">
                    <h3 class="stat-number">PKR <span data-target="<?php echo number_format($summaryStats['avg_order_value'] ?? 0, 0); ?>">0</span></h3>
                    <p class="stat-label">Avg Order Value</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-12">
            <div class="glass-card p-4">
                <h5 class="mb-3"><i class="fas fa-chart-area me-2"></i>Revenue Trend</h5>
                <canvas id="revenueChart" height="80"></canvas>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="glass-card p-4">
                <h5 class="mb-3">
                    <i class="fas fa-table me-2"></i>
                    <?php 
                        $reportTitles = [
                            'revenue' => 'Revenue Report',
                            'agent_performance' => 'Agent Performance Report',
                            'customer_bookings' => 'Customer Bookings Report',
                            'service_performance' => 'Service Performance Report'
                        ];
                        echo $reportTitles[$report_type];
                    ?>
                </h5>
                
                <?php if (empty($reportData)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                        <h5 class="text-muted">No data found for the selected criteria</h5>
                        <p class="text-muted">Try adjusting your filters</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover" id="reportTable">
                            <thead>
                                <?php if ($report_type === 'revenue'): ?>
                                    <tr>
                                        <th>#</th>
                                        <th>Tracking No.</th>
                                        <th>Date</th>
                                        <th>Sender</th>
                                        <th>Receiver</th>
                                        <th>Route</th>
                                        <th>Service</th>
                                        <th>Weight</th>
                                        <th>Amount</th>
                                        <th>Payment</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($reportData as $index => $row): ?>
                                        <tr>
                                            <td><?php echo $index + 1; ?></td>
                                            <td><strong><?php echo htmlspecialchars($row['tracking_number']); ?></strong></td>
                                            <td><?php echo date('d M Y', strtotime($row['booking_date'])); ?></td>
                                            <td><?php echo htmlspecialchars($row['sender_name']); ?></td>
                                            <td><?php echo htmlspecialchars($row['receiver_name']); ?></td>
                                            <td><?php echo htmlspecialchars($row['sender_city']) . ' → ' . htmlspecialchars($row['receiver_city']); ?></td>
                                            <td><?php echo htmlspecialchars($row['service_name']); ?></td>
                                            <td><?php echo $row['weight']; ?> kg</td>
                                            <td><strong>PKR <?php echo number_format($row['total_amount'], 2); ?></strong></td>
                                            <td><span class="badge bg-<?php echo $row['payment_status'] === 'paid' ? 'success' : ($row['payment_status'] === 'partial' ? 'warning' : 'danger'); ?>">
                                                <?php echo ucfirst($row['payment_status']); ?>
                                            </span></td>
                                            <td><span class="badge bg-<?php echo getStatusColor($row['current_status']); ?>">
                                                <?php echo ucwords(str_replace('_', ' ', $row['current_status'])); ?>
                                            </span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                
                                <?php elseif ($report_type === 'agent_performance'): ?>
                                    <tr>
                                        <th>#</th>
                                        <th>Agent Name</th>
                                        <th>Employee Code</th>
                                        <th>City</th>
                                        <th>Total Assigned</th>
                                        <th>Delivered</th>
                                        <th>In Transit</th>
                                        <th>Pending</th>
                                        <th>Revenue</th>
                                        <th>Success Rate</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($reportData as $index => $row): ?>
                                        <tr>
                                            <td><?php echo $index + 1; ?></td>
                                            <td><strong><?php echo htmlspecialchars($row['agent_name']); ?></strong></td>
                                            <td><span class="badge bg-secondary"><?php echo $row['employee_code']; ?></span></td>
                                            <td><?php echo htmlspecialchars($row['agent_city'] ?? 'N/A'); ?></td>
                                            <td><strong><?php echo $row['total_assigned'] ?? 0; ?></strong></td>
                                            <td><span class="badge bg-success"><?php echo $row['delivered'] ?? 0; ?></span></td>
                                            <td><span class="badge bg-primary"><?php echo $row['in_transit'] ?? 0; ?></span></td>
                                            <td><span class="badge bg-warning"><?php echo $row['pending'] ?? 0; ?></span></td>
                                            <td><strong>PKR <?php echo number_format($row['total_revenue'] ?? 0, 2); ?></strong></td>
                                            <td>
                                                <div class="progress" style="height: 20px;">
                                                    <div class="progress-bar bg-success" style="width: <?php echo $row['success_rate'] ?? 0; ?>%">
                                                        <?php echo number_format($row['success_rate'] ?? 0, 1); ?>%
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                
                                <?php elseif ($report_type === 'customer_bookings'): ?>
                                    <tr>
                                        <th>#</th>
                                        <th>Customer Name</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>City</th>
                                        <th>Total Bookings</th>
                                        <th>Delivered</th>
                                        <th>Total Spent</th>
                                        <th>Last Booking</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($reportData as $index => $row): ?>
                                        <tr>
                                            <td><?php echo $index + 1; ?></td>
                                            <td><strong><?php echo htmlspecialchars($row['customer_name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                                            <td><?php echo htmlspecialchars($row['phone']); ?></td>
                                            <td><?php echo htmlspecialchars($row['customer_city'] ?? 'N/A'); ?></td>
                                            <td><strong><?php echo $row['total_bookings']; ?></strong></td>
                                            <td><span class="badge bg-success"><?php echo $row['delivered']; ?></span></td>
                                            <td><strong>PKR <?php echo number_format($row['total_spent'], 2); ?></strong></td>
                                            <td><?php echo $row['last_booking'] ? date('d M Y', strtotime($row['last_booking'])) : 'N/A'; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                
                                <?php elseif ($report_type === 'service_performance'): ?>
                                    <tr>
                                        <th>#</th>
                                        <th>Service Name</th>
                                        <th>Base Rate</th>
                                        <th>Per KG Rate</th>
                                        <th>Total Bookings</th>
                                        <th>Total Revenue</th>
                                        <th>Avg Revenue</th>
                                        <th>Total Weight</th>
                                        <th>Delivered</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($reportData as $index => $row): ?>
                                        <tr>
                                            <td><?php echo $index + 1; ?></td>
                                            <td><strong><?php echo htmlspecialchars($row['service_name']); ?></strong></td>
                                            <td>PKR <?php echo number_format($row['base_rate'], 2); ?></td>
                                            <td>PKR <?php echo number_format($row['rate_per_kg'], 2); ?></td>
                                            <td><strong><?php echo $row['total_bookings'] ?? 0; ?></strong></td>
                                            <td><strong>PKR <?php echo number_format($row['total_revenue'] ?? 0, 2); ?></strong></td>
                                            <td>PKR <?php echo number_format($row['avg_revenue'] ?? 0, 2); ?></td>
                                            <td><?php echo number_format($row['total_weight'] ?? 0, 2); ?> kg</td>
                                            <td><span class="badge bg-success"><?php echo $row['delivered_count'] ?? 0; ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <?php endif; ?>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script>
    // Pass PHP data to JavaScript
    const chartData = <?php echo json_encode($chartData); ?>;
    const reportType = '<?php echo $report_type; ?>';
</script>
<script src="../assets/js/reports.js"></script>

<!-- Include NLP Chat Widget -->
<?php include '../includes/nlp-chat-widget.php'; ?>

</body>
</html>

<?php
// Helper function for status colors
function getStatusColor($status) {
    $colors = [
        'pending' => 'warning',
        'picked_up' => 'info',
        'in_transit' => 'primary',
        'out_for_delivery' => 'info',
        'delivered' => 'success',
        'cancelled' => 'danger',
        'returned' => 'secondary'
    ];
    return $colors[$status] ?? 'secondary';
}
?>