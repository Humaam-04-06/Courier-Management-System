<?php
/**
 * Customer Invoice Page
 * Professional invoice view with download PDF functionality
 * Color Theme: Blue #007BFF, Black #0E0E0E, White #FFFFFF, Gray #B0B0B0
 */

require_once '../includes/db.php';
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];

// Get customer_id
$stmt = $pdo->prepare("SELECT customer_id FROM customers WHERE user_id = ?");
$stmt->execute([$user_id]);
$customer = $stmt->fetch();
$customer_id = $customer['customer_id'] ?? null;

if (!$customer_id) {
    die("Customer profile not found.");
}

// Get courier ID from URL
$courier_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($courier_id <= 0) {
    header('Location: my-bookings.php');
    exit;
}

// Get courier details with all related information
$stmt = $pdo->prepare("
    SELECT 
        c.*,
        s.service_name, s.base_rate, s.rate_per_kg, s.icon as service_icon,
        from_city.city_name as sender_city,
        to_city.city_name as receiver_city,
        cust.address as customer_address, cust.postal_code as customer_postal,
        u.email as customer_email, u.phone as customer_phone
    FROM couriers c
    LEFT JOIN services s ON c.service_id = s.service_id
    LEFT JOIN cities from_city ON c.sender_city_id = from_city.city_id
    LEFT JOIN cities to_city ON c.receiver_city_id = to_city.city_id
    LEFT JOIN customers cust ON c.customer_id = cust.customer_id
    LEFT JOIN users u ON cust.user_id = u.user_id
    WHERE c.courier_id = ? AND c.customer_id = ?
");
$stmt->execute([$courier_id, $customer_id]);
$courier = $stmt->fetch();

// If courier not found or doesn't belong to this customer
if (!$courier) {
    header('Location: my-bookings.php');
    exit;
}

// Calculate price breakdown
$base_rate = $courier['base_rate'] ?? 0;
$weight_charge = ($courier['weight'] ?? 0) * ($courier['rate_per_kg'] ?? 0);
$fragile_charge = ($courier['is_fragile'] == 1) ? 50 : 0;
$insurance_charge = ($courier['insurance_value'] ?? 0) * 0.02; // 2% of insurance value
$subtotal = $base_rate + $weight_charge + $fragile_charge + $insurance_charge;
$tax_rate = 0.00; // 0% tax (adjust if needed)
$tax_amount = $subtotal * $tax_rate;
$discount = 0; // No discount for now
$total = $subtotal + $tax_amount - $discount;

// Generate invoice number (if not exists in DB, we create one dynamically)
$invoice_number = "INV-" . date('Y') . "-" . str_pad($courier_id, 6, '0', STR_PAD_LEFT);
$invoice_date = date('F d, Y', strtotime($courier['booking_date']));

// Payment status badge
$payment_status = ucfirst($courier['payment_status']);
$payment_badge_class = match($courier['payment_status']) {
    'paid' => 'success',
    'partial' => 'warning',
    'pending' => 'danger',
    default => 'secondary'
};

$page_title = "Invoice #" . $invoice_number;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - <?= SITE_NAME ?></title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/glassmorphism.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>navbar.css">
    <link rel="stylesheet" href="../assets/css/dashboard-layout.css">
    <link rel="stylesheet" href="../assets/css/footer.css">
    <link rel="stylesheet" href="../assets/css/invoice.css">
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
        <!-- Invoice Content -->
        <div class="invoice-wrapper">
        <div class="container">
            
            <!-- Page Header with Actions -->
            <div class="page-header">
                <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
                    <div>
                        <h1 class="page-title">
                            <i class="fas fa-file-invoice me-3"></i>Invoice Details
                        </h1>
                        <p class="page-subtitle">Invoice for Tracking #<?= htmlspecialchars($courier['tracking_number']) ?></p>
                    </div>
                    <div class="action-buttons">
                        <button class="btn btn-outline-secondary me-2" id="printBtn" title="Print Invoice (Ctrl+P)">
                            <i class="fas fa-print me-2"></i>Print
                        </button>
                        <button class="btn btn-outline-primary me-2" id="shareBtn" title="Share Invoice">
                            <i class="fas fa-share-nodes me-2"></i>Share
                        </button>
                        <button class="btn btn-primary" id="downloadPdfBtn" title="Save as PDF (Opens print dialog)">
                            <i class="fas fa-download me-2"></i>Save as PDF
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Invoice Card -->
            <div class="glass-card invoice-card" id="invoiceContent">
                
                <!-- Invoice Header -->
                <div class="invoice-header">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <div class="company-info">
                                <div class="company-logo">
                                    <i class="fas fa-truck-fast fa-3x text-primary"></i>
                                </div>
                                <h2 class="company-name"><?= SITE_NAME ?></h2>
                                <p class="company-tagline">Fast, Secure & Reliable Delivery</p>
                            </div>
                        </div>
                        <div class="col-md-6 text-md-end">
                            <div class="invoice-meta">
                                <h3 class="invoice-title">INVOICE</h3>
                                <p class="invoice-number"><?= $invoice_number ?></p>
                                <p class="invoice-date">
                                    <i class="fas fa-calendar me-2"></i><?= $invoice_date ?>
                                </p>
                                <span class="badge badge-<?= $payment_badge_class ?> payment-badge">
                                    <?= $payment_status ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <hr class="invoice-divider">
                
                <!-- Bill From & Bill To -->
                <div class="invoice-parties">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="party-info">
                                <h5 class="party-label">
                                    <i class="fas fa-building me-2"></i>Bill From
                                </h5>
                                <p class="party-name"><?= SITE_NAME ?></p>
                                <p class="party-detail"><i class="fas fa-location-dot me-2"></i>Karachi, Pakistan</p>
                                <p class="party-detail"><i class="fas fa-phone me-2"></i>+92-300-1234567</p>
                                <p class="party-detail"><i class="fas fa-envelope me-2"></i>info@cms.com</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="party-info">
                                <h5 class="party-label">
                                    <i class="fas fa-user me-2"></i>Bill To
                                </h5>
                                <p class="party-name"><?= htmlspecialchars($courier['sender_name']) ?></p>
                                <p class="party-detail"><i class="fas fa-location-dot me-2"></i><?= htmlspecialchars($courier['sender_address']) ?>, <?= htmlspecialchars($courier['sender_city']) ?></p>
                                <p class="party-detail"><i class="fas fa-phone me-2"></i><?= htmlspecialchars($courier['sender_phone']) ?></p>
                                <p class="party-detail"><i class="fas fa-envelope me-2"></i><?= htmlspecialchars($courier['sender_email']) ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <hr class="invoice-divider">
                
                <!-- Shipment Details -->
                <div class="shipment-details">
                    <h5 class="section-title">
                        <i class="fas fa-box me-2"></i>Shipment Details
                    </h5>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="detail-item">
                                <span class="detail-label">Tracking Number:</span>
                                <span class="detail-value tracking-number" onclick="copyTracking('<?= $courier['tracking_number'] ?>')">
                                    <?= htmlspecialchars($courier['tracking_number']) ?>
                                    <i class="fas fa-copy ms-2 copy-icon"></i>
                                </span>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="detail-item">
                                <span class="detail-label">Service Type:</span>
                                <span class="detail-value">
                                    <i class="fas fa-<?= htmlspecialchars($courier['service_icon']) ?> me-1"></i>
                                    <?= htmlspecialchars($courier['service_name']) ?>
                                </span>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="detail-item">
                                <span class="detail-label">From:</span>
                                <span class="detail-value"><?= htmlspecialchars($courier['sender_city']) ?></span>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="detail-item">
                                <span class="detail-label">To:</span>
                                <span class="detail-value"><?= htmlspecialchars($courier['receiver_city']) ?></span>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="detail-item">
                                <span class="detail-label">Weight:</span>
                                <span class="detail-value"><?= number_format($courier['weight'], 2) ?> KG</span>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="detail-item">
                                <span class="detail-label">Package Type:</span>
                                <span class="detail-value"><?= htmlspecialchars($courier['package_type']) ?></span>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="detail-item">
                                <span class="detail-label">Status:</span>
                                <span class="detail-value">
                                    <span class="badge badge-status-<?= $courier['current_status'] ?>">
                                        <?= ucfirst(str_replace('_', ' ', $courier['current_status'])) ?>
                                    </span>
                                </span>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="detail-item">
                                <span class="detail-label">Estimated Delivery:</span>
                                <span class="detail-value"><?= date('M d, Y', strtotime($courier['estimated_delivery'])) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <hr class="invoice-divider">
                
                <!-- Receiver Information -->
                <div class="receiver-info">
                    <h5 class="section-title">
                        <i class="fas fa-location-dot me-2"></i>Delivery Address
                    </h5>
                    <div class="receiver-card">
                        <p class="receiver-name"><?= htmlspecialchars($courier['receiver_name']) ?></p>
                        <p class="receiver-detail"><i class="fas fa-map-marker-alt me-2"></i><?= htmlspecialchars($courier['receiver_address']) ?>, <?= htmlspecialchars($courier['receiver_city']) ?></p>
                        <p class="receiver-detail"><i class="fas fa-phone me-2"></i><?= htmlspecialchars($courier['receiver_phone']) ?></p>
                        <?php if (!empty($courier['receiver_email'])): ?>
                        <p class="receiver-detail"><i class="fas fa-envelope me-2"></i><?= htmlspecialchars($courier['receiver_email']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <hr class="invoice-divider">
                
                <!-- Charges Breakdown -->
                <div class="charges-section">
                    <h5 class="section-title">
                        <i class="fas fa-receipt me-2"></i>Charges Breakdown
                    </h5>
                    
                    <table class="charges-table">
                        <thead>
                            <tr>
                                <th>Description</th>
                                <th class="text-center">Rate</th>
                                <th class="text-center">Quantity</th>
                                <th class="text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($courier['service_name']) ?> - Base Rate</strong>
                                    <br>
                                    <small class="text-muted">Standard shipping charge</small>
                                </td>
                                <td class="text-center">PKR <?= number_format($base_rate, 2) ?></td>
                                <td class="text-center">1</td>
                                <td class="text-end">PKR <?= number_format($base_rate, 2) ?></td>
                            </tr>
                            <tr>
                                <td>
                                    <strong>Weight Charge</strong>
                                    <br>
                                    <small class="text-muted"><?= number_format($courier['weight'], 2) ?> KG × PKR <?= number_format($courier['rate_per_kg'], 2) ?>/KG</small>
                                </td>
                                <td class="text-center">PKR <?= number_format($courier['rate_per_kg'], 2) ?></td>
                                <td class="text-center"><?= number_format($courier['weight'], 2) ?></td>
                                <td class="text-end">PKR <?= number_format($weight_charge, 2) ?></td>
                            </tr>
                            <?php if ($courier['is_fragile'] == 1): ?>
                            <tr>
                                <td>
                                    <strong>Fragile Item Handling</strong>
                                    <br>
                                    <small class="text-muted">Extra care packaging</small>
                                </td>
                                <td class="text-center">PKR 50.00</td>
                                <td class="text-center">1</td>
                                <td class="text-end">PKR <?= number_format($fragile_charge, 2) ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($courier['insurance_value'] > 0): ?>
                            <tr>
                                <td>
                                    <strong>Insurance Coverage</strong>
                                    <br>
                                    <small class="text-muted">2% of declared value (PKR <?= number_format($courier['insurance_value'], 2) ?>)</small>
                                </td>
                                <td class="text-center">2%</td>
                                <td class="text-center">PKR <?= number_format($courier['insurance_value'], 2) ?></td>
                                <td class="text-end">PKR <?= number_format($insurance_charge, 2) ?></td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                        <tfoot>
                            <tr class="subtotal-row">
                                <td colspan="3" class="text-end"><strong>Subtotal:</strong></td>
                                <td class="text-end"><strong>PKR <?= number_format($subtotal, 2) ?></strong></td>
                            </tr>
                            <?php if ($tax_amount > 0): ?>
                            <tr>
                                <td colspan="3" class="text-end">Tax (<?= ($tax_rate * 100) ?>%):</td>
                                <td class="text-end">PKR <?= number_format($tax_amount, 2) ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($discount > 0): ?>
                            <tr>
                                <td colspan="3" class="text-end">Discount:</td>
                                <td class="text-end text-success">-PKR <?= number_format($discount, 2) ?></td>
                            </tr>
                            <?php endif; ?>
                            <tr class="total-row">
                                <td colspan="3" class="text-end"><h5 class="mb-0">Total Amount:</h5></td>
                                <td class="text-end"><h5 class="mb-0 text-primary">PKR <?= number_format($total, 2) ?></h5></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                
                <hr class="invoice-divider">
                
                <!-- Payment Information -->
                <div class="payment-info">
                    <div class="row">
                        <div class="col-md-6">
                            <h5 class="section-title">
                                <i class="fas fa-credit-card me-2"></i>Payment Information
                            </h5>
                            <div class="payment-details">
                                <div class="payment-item">
                                    <span class="payment-label">Payment Method:</span>
                                    <span class="payment-value"><?= ucfirst($courier['payment_method'] ?? 'Cash') ?></span>
                                </div>
                                <div class="payment-item">
                                    <span class="payment-label">Payment Status:</span>
                                    <span class="payment-value">
                                        <span class="badge badge-<?= $payment_badge_class ?>"><?= $payment_status ?></span>
                                    </span>
                                </div>
                                <div class="payment-item">
                                    <span class="payment-label">Paid Amount:</span>
                                    <span class="payment-value">PKR <?= number_format($courier['paid_amount'], 2) ?></span>
                                </div>
                                <?php if ($courier['payment_status'] !== 'paid'): ?>
                                <div class="payment-item">
                                    <span class="payment-label">Balance Due:</span>
                                    <span class="payment-value text-danger">
                                        <strong>PKR <?= number_format($total - $courier['paid_amount'], 2) ?></strong>
                                    </span>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h5 class="section-title">
                                <i class="fas fa-info-circle me-2"></i>Important Notes
                            </h5>
                            <div class="notes-box">
                                <ul class="notes-list">
                                    <li>Please keep this invoice for your records</li>
                                    <li>For queries, contact us at info@cms.com</li>
                                    <li>Tracking number is required for all inquiries</li>
                                    <?php if (!empty($courier['notes'])): ?>
                                    <li><?= htmlspecialchars($courier['notes']) ?></li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Invoice Footer -->
                <div class="invoice-footer">
                    <p class="footer-text">
                        <i class="fas fa-circle-check me-2"></i>
                        This is a computer-generated invoice. No signature required.
                    </p>
                    <p class="footer-copyright">
                        © <?= date('Y') ?> <?= SITE_NAME ?>. All Rights Reserved.
                    </p>
                </div>
                
            </div>
            
            <!-- Back Button -->
            <div class="text-center mt-4">
                <a href="my-bookings.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to My Bookings
                </a>
            </div>
            
        </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    
    <!-- Custom Invoice JS -->
    <script src="../assets/js/invoice.js"></script>
    
    <script>
    // Pass data to JS
    const invoiceData = {
        tracking_number: '<?= $courier['tracking_number'] ?>',
        invoice_number: '<?= $invoice_number ?>',
        courier_id: <?= $courier_id ?>
    };
    </script>
    
    <!-- Include NLP Chat Widget -->
    <?php include '../includes/nlp-chat-widget.php'; ?>
    
</body>
</html>
