<?php
/**
 * Customer Dashboard
 * Professional customer overview with statistics, recent bookings, and quick actions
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
$email = $_SESSION['email'];

// Get customer details
$stmt = $pdo->prepare("
    SELECT c.*, ci.city_name, ci.province
    FROM customers c
    LEFT JOIN cities ci ON c.city_id = ci.city_id
    WHERE c.user_id = ?
");
$stmt->execute([$user_id]);
$customer = $stmt->fetch();
$customer_id = $customer['customer_id'] ?? null;

// Get customer statistics
$stats = [];

// Total bookings
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM couriers WHERE customer_id = ?");
$stmt->execute([$customer_id]);
$stats['total_bookings'] = $stmt->fetch()['total'] ?? 0;

// Active shipments (not delivered, not cancelled)
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total 
    FROM couriers 
    WHERE customer_id = ? 
    AND current_status NOT IN ('delivered', 'cancelled', 'returned')
");
$stmt->execute([$customer_id]);
$stats['active_shipments'] = $stmt->fetch()['total'] ?? 0;

// Delivered shipments
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total 
    FROM couriers 
    WHERE customer_id = ? 
    AND current_status = 'delivered'
");
$stmt->execute([$customer_id]);
$stats['delivered'] = $stmt->fetch()['total'] ?? 0;

// Total spent
$stmt = $pdo->prepare("
    SELECT SUM(total_amount) as total 
    FROM couriers 
    WHERE customer_id = ?
");
$stmt->execute([$customer_id]);
$stats['total_spent'] = $stmt->fetch()['total'] ?? 0;

// Pending payments
$stmt = $pdo->prepare("
    SELECT SUM(total_amount - paid_amount) as total 
    FROM couriers 
    WHERE customer_id = ? 
    AND payment_status != 'paid'
");
$stmt->execute([$customer_id]);
$stats['pending_payment'] = $stmt->fetch()['total'] ?? 0;

// Get recent bookings (last 5)
$stmt = $pdo->prepare("
    SELECT 
        c.*,
        sc.city_name as sender_city,
        rc.city_name as receiver_city,
        s.service_name,
        s.estimated_days
    FROM couriers c
    LEFT JOIN cities sc ON c.sender_city_id = sc.city_id
    LEFT JOIN cities rc ON c.receiver_city_id = rc.city_id
    LEFT JOIN services s ON c.service_id = s.service_id
    WHERE c.customer_id = ?
    ORDER BY c.booking_date DESC
    LIMIT 5
");
$stmt->execute([$customer_id]);
$recent_bookings = $stmt->fetchAll();

// Status color mapping
$status_colors = [
    'pending' => 'warning',
    'picked_up' => 'info',
    'in_transit' => 'primary',
    'out_for_delivery' => 'info',
    'delivered' => 'success',
    'cancelled' => 'danger',
    'returned' => 'secondary'
];

// Status icons
$status_icons = [
    'pending' => 'fa-clock',
    'picked_up' => 'fa-box',
    'in_transit' => 'fa-truck-fast',
    'out_for_delivery' => 'fa-truck',
    'delivered' => 'fa-check-circle',
    'cancelled' => 'fa-times-circle',
    'returned' => 'fa-rotate-left'
];

$page_title = "Customer Dashboard";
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
    <link rel="stylesheet" href="../assets/css/customer-dashboard.css">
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
        <!-- Dashboard Content -->
        <div class="dashboard-wrapper">
        <div class="container-fluid">
            
            <!-- Welcome Header -->
            <div class="welcome-header">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="dashboard-title">
                            <i class="fas fa-user-circle me-3"></i>Welcome back, <?= htmlspecialchars(explode(' ', $full_name)[0]) ?>!
                        </h1>
                        <p class="dashboard-subtitle">
                            <i class="fas fa-location-dot me-2"></i><?= htmlspecialchars($customer['city_name'] ?? 'Pakistan') ?>, <?= htmlspecialchars($customer['province'] ?? '') ?>
                            <span class="ms-3"><i class="fas fa-envelope me-2"></i><?= htmlspecialchars($email) ?></span>
                        </p>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <a href="book-courier.php" class="btn btn-primary btn-lg glass-btn pulse-btn">
                            <i class="fas fa-plus-circle me-2"></i>Book New Courier
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Statistics Cards -->
            <div class="row stats-row">
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="glass-card stat-card stat-primary">
                        <div class="stat-icon">
                            <i class="fas fa-box-open"></i>
                        </div>
                        <div class="stat-content">
                            <h3 class="stat-number" data-target="<?= $stats['total_bookings'] ?>">0</h3>
                            <p class="stat-label">Total Bookings</p>
                        </div>
                        <div class="stat-footer">
                            <a href="my-bookings.php">View All <i class="fas fa-arrow-right ms-2"></i></a>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="glass-card stat-card stat-info">
                        <div class="stat-icon">
                            <i class="fas fa-truck-fast"></i>
                        </div>
                        <div class="stat-content">
                            <h3 class="stat-number" data-target="<?= $stats['active_shipments'] ?>">0</h3>
                            <p class="stat-label">Active Shipments</p>
                        </div>
                        <div class="stat-footer">
                            <a href="track-courier.php">Track Now <i class="fas fa-arrow-right ms-2"></i></a>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="glass-card stat-card stat-success">
                        <div class="stat-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-content">
                            <h3 class="stat-number" data-target="<?= $stats['delivered'] ?>">0</h3>
                            <p class="stat-label">Delivered</p>
                        </div>
                        <div class="stat-footer">
                            <span class="text-success">
                                <i class="fas fa-check me-1"></i>
                                <?= $stats['total_bookings'] > 0 ? round(($stats['delivered'] / $stats['total_bookings']) * 100) : 0 ?>% Success Rate
                            </span>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="glass-card stat-card stat-warning">
                        <div class="stat-icon">
                            <i class="fas fa-wallet"></i>
                        </div>
                        <div class="stat-content">
                            <h3 class="stat-number">PKR <?= number_format($stats['total_spent'], 0) ?></h3>
                            <p class="stat-label">Total Spent</p>
                        </div>
                        <div class="stat-footer">
                            <?php if ($stats['pending_payment'] > 0): ?>
                                <span class="text-danger">
                                    <i class="fas fa-exclamation-circle me-1"></i>
                                    PKR <?= number_format($stats['pending_payment'], 0) ?> Pending
                                </span>
                            <?php else: ?>
                                <span class="text-success">
                                    <i class="fas fa-check me-1"></i>All Paid
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Main Content Row -->
            <div class="row">
                <!-- Recent Bookings -->
                <div class="col-xl-8 mb-4">
                    <div class="glass-card">
                        <div class="card-header-custom">
                            <h4 class="card-title-custom">
                                <i class="fas fa-history me-2"></i>Recent Bookings
                            </h4>
                            <a href="my-bookings.php" class="btn btn-sm btn-outline-primary">
                                View All <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                        
                        <div class="card-body-custom">
                            <?php if (empty($recent_bookings)): ?>
                                <div class="empty-state">
                                    <i class="fas fa-box-open fa-4x mb-3"></i>
                                    <h5>No Bookings Yet</h5>
                                    <p>Start by booking your first courier shipment</p>
                                    <a href="book-courier.php" class="btn btn-primary mt-3">
                                        <i class="fas fa-plus-circle me-2"></i>Book Now
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table booking-table">
                                        <thead>
                                            <tr>
                                                <th>Tracking #</th>
                                                <th>Route</th>
                                                <th>Service</th>
                                                <th>Date</th>
                                                <th>Amount</th>
                                                <th>Status</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recent_bookings as $booking): ?>
                                            <tr>
                                                <td>
                                                    <span class="tracking-badge" onclick="copyTracking('<?= $booking['tracking_number'] ?>')">
                                                        <i class="fas fa-barcode me-1"></i><?= $booking['tracking_number'] ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="route-info">
                                                        <small class="d-block"><?= htmlspecialchars($booking['sender_city']) ?></small>
                                                        <i class="fas fa-arrow-down text-primary" style="font-size: 10px;"></i>
                                                        <small class="d-block"><?= htmlspecialchars($booking['receiver_city']) ?></small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="service-badge">
                                                        <?= htmlspecialchars($booking['service_name']) ?>
                                                    </span>
                                                </td>
                                                <td><?= date('d M Y', strtotime($booking['booking_date'])) ?></td>
                                                <td><strong>PKR <?= number_format($booking['total_amount'], 0) ?></strong></td>
                                                <td>
                                                    <span class="badge bg-<?= $status_colors[$booking['current_status']] ?>">
                                                        <i class="fas <?= $status_icons[$booking['current_status']] ?> me-1"></i>
                                                        <?= ucwords(str_replace('_', ' ', $booking['current_status'])) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="d-flex gap-1">
                                                        <a href="invoice.php?id=<?= $booking['courier_id'] ?>" 
                                                           class="btn btn-sm btn-success"
                                                           title="View Invoice">
                                                            <i class="fas fa-file-invoice"></i>
                                                        </a>
                                                        <a href="../track.php?tracking=<?= $booking['tracking_number'] ?>" 
                                                           class="btn btn-sm btn-outline-primary"
                                                           title="Track Shipment">
                                                            <i class="fas fa-location-dot"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions & Profile -->
                <div class="col-xl-4 mb-4">
                    <!-- Quick Actions -->
                    <div class="glass-card mb-4">
                        <div class="card-header-custom">
                            <h4 class="card-title-custom">
                                <i class="fas fa-bolt me-2"></i>Quick Actions
                            </h4>
                        </div>
                        <div class="card-body-custom">
                            <div class="quick-action-grid">
                                <a href="book-courier.php" class="quick-action-item">
                                    <div class="action-icon bg-primary">
                                        <i class="fas fa-plus-circle"></i>
                                    </div>
                                    <span>Book Courier</span>
                                </a>
                                <a href="track-courier.php" class="quick-action-item">
                                    <div class="action-icon bg-info">
                                        <i class="fas fa-map-marker-alt"></i>
                                    </div>
                                    <span>Track Package</span>
                                </a>
                                <a href="my-bookings.php" class="quick-action-item">
                                    <div class="action-icon bg-success">
                                        <i class="fas fa-list"></i>
                                    </div>
                                    <span>My Bookings</span>
                                </a>
                                <a href="my-bookings.php" class="quick-action-item">
                                    <div class="action-icon bg-warning">
                                        <i class="fas fa-file-invoice"></i>
                                    </div>
                                    <span>Invoices</span>
                                </a>
                                <a href="profile.php" class="quick-action-item">
                                    <div class="action-icon bg-secondary">
                                        <i class="fas fa-user-cog"></i>
                                    </div>
                                    <span>Profile</span>
                                </a>
                                <a href="../contact.php" class="quick-action-item">
                                    <div class="action-icon bg-dark">
                                        <i class="fas fa-headset"></i>
                                    </div>
                                    <span>Support</span>
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Profile Summary -->
                    <div class="glass-card">
                        <div class="card-header-custom">
                            <h4 class="card-title-custom">
                                <i class="fas fa-id-card me-2"></i>Profile Summary
                            </h4>
                        </div>
                        <div class="card-body-custom">
                            <div class="profile-summary">
                                <div class="profile-avatar">
                                    <i class="fas fa-user-circle"></i>
                                </div>
                                <h5 class="profile-name"><?= htmlspecialchars($full_name) ?></h5>
                                <p class="profile-email"><?= htmlspecialchars($email) ?></p>
                                
                                <div class="profile-details">
                                    <div class="detail-item">
                                        <i class="fas fa-phone text-primary"></i>
                                        <span><?= htmlspecialchars($customer['phone'] ?? 'Not set') ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-location-dot text-primary"></i>
                                        <span><?= htmlspecialchars($customer['city_name'] ?? 'Not set') ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-calendar text-primary"></i>
                                        <span>Member since <?= date('M Y', strtotime($customer['created_at'])) ?></span>
                                    </div>
                                </div>
                                
                                <a href="profile.php" class="btn btn-outline-primary w-100 mt-3">
                                    <i class="fas fa-edit me-2"></i>Edit Profile
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
        </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    
    <!-- Include NLP Chat Widget -->
    <?php include '../includes/nlp-chat-widget.php'; ?>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script src="../assets/js/customer-dashboard.js"></script>
    
    <script>
    // Copy tracking number function
    function copyTracking(trackingNumber) {
        navigator.clipboard.writeText(trackingNumber).then(() => {
            // Show toast or alert
            const toast = document.createElement('div');
            toast.className = 'copy-toast';
            toast.textContent = 'Tracking number copied!';
            document.body.appendChild(toast);
            setTimeout(() => toast.remove(), 2000);
        });
    }
    </script>
</body>
</html>
