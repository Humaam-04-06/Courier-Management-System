<?php
/**
 * Customer Track Courier
 * Customer-specific tracking interface with booking list and timeline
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

// Initialize variables
$selected_courier = null;
$tracking_history = [];
$tracking_number = '';

// Handle tracking request (from URL or POST)
if (isset($_GET['tracking']) && !empty($_GET['tracking'])) {
    $tracking_number = trim($_GET['tracking']);
} elseif (isset($_POST['tracking_number']) && !empty($_POST['tracking_number'])) {
    $tracking_number = trim($_POST['tracking_number']);
}

// If tracking number provided, fetch courier details
if (!empty($tracking_number)) {
    $stmt = $pdo->prepare("
        SELECT 
            c.*,
            s.service_name, s.icon as service_icon, s.estimated_days,
            from_city.city_name as sender_city,
            to_city.city_name as receiver_city
        FROM couriers c
        LEFT JOIN services s ON c.service_id = s.service_id
        LEFT JOIN cities from_city ON c.sender_city_id = from_city.city_id
        LEFT JOIN cities to_city ON c.receiver_city_id = to_city.city_id
        WHERE c.tracking_number = ? AND c.customer_id = ?
    ");
    $stmt->execute([$tracking_number, $customer_id]);
    $selected_courier = $stmt->fetch();
    
    // If courier found, get tracking history
    if ($selected_courier) {
        $stmt = $pdo->prepare("
            SELECT ct.*, u.full_name as updated_by_name
            FROM courier_tracking ct
            LEFT JOIN users u ON ct.updated_by = u.user_id
            WHERE ct.courier_id = ?
            ORDER BY ct.created_at DESC
        ");
        $stmt->execute([$selected_courier['courier_id']]);
        $tracking_history = $stmt->fetchAll();
    }
}

// Get all customer bookings for quick selection
$stmt = $pdo->prepare("
    SELECT 
        c.courier_id,
        c.tracking_number,
        c.current_status,
        c.booking_date,
        c.receiver_name,
        from_city.city_name as sender_city,
        to_city.city_name as receiver_city
    FROM couriers c
    LEFT JOIN cities from_city ON c.sender_city_id = from_city.city_id
    LEFT JOIN cities to_city ON c.receiver_city_id = to_city.city_id
    WHERE c.customer_id = ?
    ORDER BY c.booking_date DESC
    LIMIT 10
");
$stmt->execute([$customer_id]);
$recent_bookings = $stmt->fetchAll();

$page_title = "Track Courier";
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
    <link rel="stylesheet" href="../assets/css/track-courier.css">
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
        <!-- Track Courier Content -->
        <div class="track-wrapper">
        <div class="container-fluid">
            
            <!-- Page Header -->
            <div class="page-header">
                <h1 class="page-title">
                    <i class="fas fa-location-dot me-3"></i>Track Your Courier
                </h1>
                <p class="page-subtitle">Monitor your shipments in real-time</p>
            </div>
            
            <div class="row">
                
                <!-- Left Column - Recent Bookings & Search -->
                <div class="col-lg-4 mb-4">
                    
                    <!-- Search Box -->
                    <div class="glass-card search-card mb-4">
                        <div class="card-header-custom">
                            <h4 class="card-title-custom">
                                <i class="fas fa-search me-2"></i>Search Tracking
                            </h4>
                        </div>
                        <div class="card-body-custom">
                            <form method="POST" action="" id="trackingForm">
                                <div class="mb-3">
                                    <label class="form-label">Tracking Number</label>
                                    <input type="text" 
                                           class="form-control glass-input" 
                                           name="tracking_number" 
                                           id="trackingInput"
                                           placeholder="Enter tracking number"
                                           value="<?= htmlspecialchars($tracking_number) ?>"
                                           required>
                                </div>
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-search me-2"></i>Track Shipment
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Recent Bookings -->
                    <div class="glass-card recent-bookings-card">
                        <div class="card-header-custom">
                            <h4 class="card-title-custom">
                                <i class="fas fa-clock-rotate-left me-2"></i>Recent Bookings
                            </h4>
                        </div>
                        <div class="card-body-custom">
                            <?php if (empty($recent_bookings)): ?>
                                <div class="empty-state-small">
                                    <i class="fas fa-inbox fa-3x mb-2"></i>
                                    <p>No bookings yet</p>
                                    <a href="book-courier.php" class="btn btn-sm btn-primary">
                                        <i class="fas fa-plus me-1"></i>Book Now
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="booking-list">
                                    <?php foreach ($recent_bookings as $booking): ?>
                                    <div class="booking-item <?= ($tracking_number === $booking['tracking_number']) ? 'active' : '' ?>" 
                                         onclick="trackBooking('<?= $booking['tracking_number'] ?>')">
                                        <div class="booking-info">
                                            <div class="booking-tracking">
                                                <i class="fas fa-barcode me-2"></i>
                                                <strong><?= htmlspecialchars($booking['tracking_number']) ?></strong>
                                            </div>
                                            <div class="booking-route">
                                                <small>
                                                    <?= htmlspecialchars($booking['sender_city']) ?> 
                                                    <i class="fas fa-arrow-right mx-1"></i>
                                                    <?= htmlspecialchars($booking['receiver_city']) ?>
                                                </small>
                                            </div>
                                            <div class="booking-meta">
                                                <span class="booking-date">
                                                    <i class="fas fa-calendar me-1"></i>
                                                    <?= date('d M Y', strtotime($booking['booking_date'])) ?>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="booking-status">
                                            <?php
                                            $status = $booking['current_status'];
                                            $statusClass = '';
                                            switch($status) {
                                                case 'pending': $statusClass = 'warning'; break;
                                                case 'picked_up':
                                                case 'in_transit': $statusClass = 'primary'; break;
                                                case 'out_for_delivery': $statusClass = 'info'; break;
                                                case 'delivered': $statusClass = 'success'; break;
                                                default: $statusClass = 'secondary';
                                            }
                                            ?>
                                            <span class="status-dot bg-<?= $statusClass ?>"></span>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="text-center mt-3">
                                    <a href="my-bookings.php" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-list me-1"></i>View All Bookings
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                </div>
                
                <!-- Right Column - Tracking Details -->
                <div class="col-lg-8 mb-4">
                    
                    <?php if ($selected_courier): ?>
                        
                        <!-- Status Banner -->
                        <div class="glass-card status-banner mb-4">
                            <?php
                            $status = $selected_courier['current_status'];
                            $statusConfig = [
                                'pending' => ['color' => '#ffc107', 'icon' => 'clock', 'text' => 'Pending Pickup', 'bg' => 'rgba(255, 193, 7, 0.1)'],
                                'picked_up' => ['color' => '#17a2b8', 'icon' => 'box-open', 'text' => 'Picked Up', 'bg' => 'rgba(23, 162, 184, 0.1)'],
                                'in_transit' => ['color' => '#007BFF', 'icon' => 'truck-fast', 'text' => 'In Transit', 'bg' => 'rgba(0, 123, 255, 0.1)'],
                                'out_for_delivery' => ['color' => '#28a745', 'icon' => 'truck', 'text' => 'Out for Delivery', 'bg' => 'rgba(40, 167, 69, 0.1)'],
                                'delivered' => ['color' => '#28a745', 'icon' => 'check-circle', 'text' => 'Delivered Successfully', 'bg' => 'rgba(40, 167, 69, 0.1)'],
                                'cancelled' => ['color' => '#dc3545', 'icon' => 'times-circle', 'text' => 'Cancelled', 'bg' => 'rgba(220, 53, 69, 0.1)'],
                            ];
                            $currentStatus = $statusConfig[$status] ?? $statusConfig['pending'];
                            ?>
                            <div class="status-content" style="background: <?= $currentStatus['bg'] ?>;">
                                <div class="status-icon-large" style="background: <?= $currentStatus['color'] ?>;">
                                    <i class="fas fa-<?= $currentStatus['icon'] ?>"></i>
                                </div>
                                <div class="status-details">
                                    <h2><?= $currentStatus['text'] ?></h2>
                                    <p class="tracking-number-display">
                                        <i class="fas fa-barcode me-2"></i>
                                        <?= htmlspecialchars($selected_courier['tracking_number']) ?>
                                        <button class="btn btn-sm btn-outline-primary ms-2" onclick="copyTracking('<?= $selected_courier['tracking_number'] ?>')">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                    </p>
                                </div>
                                <div class="status-actions">
                                    <button class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                                        <i class="fas fa-print me-1"></i>Print
                                    </button>
                                    <button class="btn btn-outline-primary btn-sm" onclick="shareTracking()">
                                        <i class="fas fa-share-alt me-1"></i>Share
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Shipment Details -->
                        <div class="glass-card mb-4">
                            <div class="card-header-custom">
                                <h4 class="card-title-custom">
                                    <i class="fas fa-info-circle me-2"></i>Shipment Details
                                </h4>
                            </div>
                            <div class="card-body-custom">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <div class="detail-box">
                                            <label><i class="fas fa-circle-dot me-2 text-primary"></i>From</label>
                                            <p class="city-name"><?= htmlspecialchars($selected_courier['sender_city']) ?></p>
                                            <p class="address-text"><?= htmlspecialchars($selected_courier['sender_address']) ?></p>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="detail-box">
                                            <label><i class="fas fa-location-dot me-2 text-danger"></i>To</label>
                                            <p class="city-name"><?= htmlspecialchars($selected_courier['receiver_city']) ?></p>
                                            <p class="address-text"><?= htmlspecialchars($selected_courier['receiver_address']) ?></p>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="info-item">
                                            <i class="fas fa-user text-primary"></i>
                                            <div>
                                                <small>Receiver</small>
                                                <strong><?= htmlspecialchars($selected_courier['receiver_name']) ?></strong>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="info-item">
                                            <i class="fas fa-<?= htmlspecialchars($selected_courier['service_icon']) ?> text-primary"></i>
                                            <div>
                                                <small>Service</small>
                                                <strong><?= htmlspecialchars($selected_courier['service_name']) ?></strong>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <div class="info-item">
                                            <i class="fas fa-weight-hanging text-primary"></i>
                                            <div>
                                                <small>Weight</small>
                                                <strong><?= number_format($selected_courier['weight'], 1) ?> KG</strong>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Tracking Timeline -->
                        <div class="glass-card">
                            <div class="card-header-custom">
                                <h4 class="card-title-custom">
                                    <i class="fas fa-history me-2"></i>Tracking Timeline
                                </h4>
                            </div>
                            <div class="card-body-custom">
                                <?php if (empty($tracking_history)): ?>
                                    <div class="empty-state-small">
                                        <i class="fas fa-clock fa-3x mb-2"></i>
                                        <p>No tracking updates yet</p>
                                    </div>
                                <?php else: ?>
                                    <div class="timeline">
                                        <?php foreach ($tracking_history as $index => $track): ?>
                                        <div class="timeline-item <?= $index === 0 ? 'active' : '' ?>">
                                            <div class="timeline-marker">
                                                <?php
                                                $trackStatus = $statusConfig[$track['status']] ?? ['icon' => 'circle'];
                                                ?>
                                                <i class="fas fa-<?= $trackStatus['icon'] ?>"></i>
                                            </div>
                                            <div class="timeline-content">
                                                <div class="timeline-header">
                                                    <h5><?= ucfirst(str_replace('_', ' ', $track['status'])) ?></h5>
                                                    <span class="timeline-date">
                                                        <i class="fas fa-clock me-1"></i>
                                                        <?= date('d M Y, h:i A', strtotime($track['created_at'])) ?>
                                                    </span>
                                                </div>
                                                <?php if (!empty($track['location'])): ?>
                                                <p class="timeline-location">
                                                    <i class="fas fa-map-marker-alt me-1"></i>
                                                    <?= htmlspecialchars($track['location']) ?>
                                                </p>
                                                <?php endif; ?>
                                                <?php if (!empty($track['remarks'])): ?>
                                                <p class="timeline-remarks"><?= htmlspecialchars($track['remarks']) ?></p>
                                                <?php endif; ?>
                                                <?php if (!empty($track['updated_by_name'])): ?>
                                                <small class="text-muted">
                                                    <i class="fas fa-user-check me-1"></i>
                                                    Updated by: <?= htmlspecialchars($track['updated_by_name']) ?>
                                                </small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                    <?php elseif (!empty($tracking_number)): ?>
                        <!-- Not Found -->
                        <div class="glass-card">
                            <div class="empty-state">
                                <i class="fas fa-search fa-5x mb-3 text-muted"></i>
                                <h4>Tracking Number Not Found</h4>
                                <p>The tracking number <strong><?= htmlspecialchars($tracking_number) ?></strong> was not found in your bookings.</p>
                                <p class="text-muted">Please check the number and try again, or select from your recent bookings.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Initial State -->
                        <div class="glass-card">
                            <div class="empty-state">
                                <i class="fas fa-location-crosshairs fa-5x mb-3 text-primary"></i>
                                <h4>Track Your Shipment</h4>
                                <p>Enter a tracking number or select from your recent bookings to view detailed tracking information.</p>
                                <div class="mt-4">
                                    <a href="book-courier.php" class="btn btn-primary">
                                        <i class="fas fa-plus me-2"></i>Book New Courier
                                    </a>
                                    <a href="my-bookings.php" class="btn btn-outline-primary ms-2">
                                        <i class="fas fa-list me-2"></i>View All Bookings
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                </div>
                
            </div>
            
        </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script src="../assets/js/track-courier.js"></script>
    
</body>
</html>
