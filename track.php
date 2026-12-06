<?php
/**
 * Public Track Page
 * Track courier by tracking number (no login required)
 */

require_once 'includes/db.php';
require_once 'includes/config.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

$tracking_number = '';
$courier = null;
$tracking_history = [];
$error_message = '';

// Handle tracking form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tracking_number'])) {
    $tracking_number = trim($_POST['tracking_number']);
    
    if (!empty($tracking_number)) {
        // Get courier details
        $stmt = $pdo->prepare("
            SELECT 
                c.*,
                sender_city.city_name as sender_city_name,
                receiver_city.city_name as receiver_city_name,
                s.service_name,
                s.estimated_days
            FROM couriers c
            LEFT JOIN cities sender_city ON c.sender_city_id = sender_city.city_id
            LEFT JOIN cities receiver_city ON c.receiver_city_id = receiver_city.city_id
            LEFT JOIN services s ON c.service_id = s.service_id
            WHERE c.tracking_number = ?
        ");
        $stmt->execute([$tracking_number]);
        $courier = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($courier) {
            // Get tracking history
            $stmt = $pdo->prepare("
                SELECT * FROM courier_tracking 
                WHERE courier_id = ? 
                ORDER BY created_at DESC
            ");
            $stmt->execute([$courier['courier_id']]);
            $tracking_history = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $error_message = "Tracking number not found. Please check and try again.";
        }
    } else {
        $error_message = "Please enter a tracking number.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Your Courier - <?php echo SITE_NAME; ?></title>
    
    <!-- CSS Files -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/glassmorphism.css">
    <link rel="stylesheet" href="assets/css/navbar.css">
    <link rel="stylesheet" href="assets/css/footer.css">
    <link rel="stylesheet" href="assets/css/track.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="track-page-container">
        <!-- Hero Section -->
        <div class="track-hero">
            <div class="container">
                <h1 class="hero-title">
                    <i class="fas fa-search-location"></i> Track Your Courier
                </h1>
                <p class="hero-subtitle">Enter your tracking number to get real-time updates</p>
            </div>
        </div>

        <!-- Tracking Form -->
        <div class="container">
            <div class="tracking-form-section">
                <div class="glass-card">
                    <form method="POST" action="" class="tracking-form">
                        <div class="form-group">
                            <label for="tracking_number">
                                <i class="fas fa-barcode"></i> Tracking Number
                            </label>
                            <div class="input-with-button">
                                <input type="text" 
                                       id="tracking_number" 
                                       name="tracking_number" 
                                       class="form-control glass-input" 
                                       placeholder="Enter tracking number (e.g., CMS2025001234)"
                                       value="<?php echo htmlspecialchars($tracking_number); ?>"
                                       required>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search"></i> Track
                                </button>
                            </div>
                        </div>
                    </form>
                    
                    <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($courier): ?>
            <!-- Tracking Results -->
            <div class="tracking-results">
                <!-- Status Banner -->
                <div class="status-banner glass-card">
                    <?php
                    $status_info = [
                        'pending' => ['color' => '#ffc107', 'icon' => 'fa-clock', 'text' => 'Pending Pickup', 'bg' => 'rgba(255, 193, 7, 0.1)'],
                        'picked_up' => ['color' => '#17a2b8', 'icon' => 'fa-hand-holding-box', 'text' => 'Picked Up', 'bg' => 'rgba(23, 162, 184, 0.1)'],
                        'in_transit' => ['color' => '#007BFF', 'icon' => 'fa-truck-fast', 'text' => 'In Transit', 'bg' => 'rgba(0, 123, 255, 0.1)'],
                        'out_for_delivery' => ['color' => '#28a745', 'icon' => 'fa-shipping-fast', 'text' => 'Out for Delivery', 'bg' => 'rgba(40, 167, 69, 0.1)'],
                        'delivered' => ['color' => '#28a745', 'icon' => 'fa-check-circle', 'text' => 'Delivered', 'bg' => 'rgba(40, 167, 69, 0.1)'],
                        'failed' => ['color' => '#dc3545', 'icon' => 'fa-times-circle', 'text' => 'Delivery Failed', 'bg' => 'rgba(220, 53, 69, 0.1)'],
                        'returned' => ['color' => '#6c757d', 'icon' => 'fa-undo', 'text' => 'Returned', 'bg' => 'rgba(108, 117, 125, 0.1)']
                    ];
                    $current_status = $status_info[$courier['current_status']] ?? $status_info['pending'];
                    ?>
                    <div class="status-content" style="background: <?php echo $current_status['bg']; ?>;">
                        <div class="status-icon" style="background: <?php echo $current_status['color']; ?>;">
                            <i class="fas <?php echo $current_status['icon']; ?>"></i>
                        </div>
                        <div class="status-text">
                            <h2><?php echo $current_status['text']; ?></h2>
                            <p class="tracking-num">Tracking #: <?php echo $courier['tracking_number']; ?></p>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Left Column - Shipping Details -->
                    <div class="col-lg-8">
                        <!-- Route Info -->
                        <div class="glass-card mb-4">
                            <div class="card-header">
                                <h3><i class="fas fa-route"></i> Shipping Route</h3>
                            </div>
                            <div class="card-body">
                                <div class="route-visualization">
                                    <div class="route-point">
                                        <div class="point-icon">
                                            <i class="fas fa-circle-dot"></i>
                                        </div>
                                        <div class="point-info">
                                            <h4>From</h4>
                                            <p class="city-name"><?php echo htmlspecialchars($courier['sender_city_name']); ?></p>
                                            <p class="address"><?php echo htmlspecialchars($courier['sender_address']); ?></p>
                                        </div>
                                    </div>
                                    <div class="route-line">
                                        <i class="fas fa-arrow-down"></i>
                                    </div>
                                    <div class="route-point">
                                        <div class="point-icon">
                                            <i class="fas fa-location-dot"></i>
                                        </div>
                                        <div class="point-info">
                                            <h4>To</h4>
                                            <p class="city-name"><?php echo htmlspecialchars($courier['receiver_city_name']); ?></p>
                                            <p class="address"><?php echo htmlspecialchars($courier['receiver_address']); ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Tracking Timeline -->
                        <div class="glass-card">
                            <div class="card-header">
                                <h3><i class="fas fa-history"></i> Tracking History</h3>
                            </div>
                            <div class="card-body">
                                <div class="timeline">
                                    <?php foreach ($tracking_history as $index => $track): ?>
                                    <div class="timeline-item <?php echo $index === 0 ? 'active' : ''; ?>">
                                        <div class="timeline-marker">
                                            <i class="fas <?php echo $status_info[$track['status']]['icon'] ?? 'fa-circle'; ?>"></i>
                                        </div>
                                        <div class="timeline-content">
                                            <h5><?php echo ucwords(str_replace('_', ' ', $track['status'])); ?></h5>
                                            <p class="time">
                                                <i class="fas fa-clock"></i> 
                                                <?php echo date('d M Y, h:i A', strtotime($track['created_at'])); ?>
                                            </p>
                                            <?php if ($track['location']): ?>
                                            <p class="location">
                                                <i class="fas fa-map-marker-alt"></i> 
                                                <?php echo htmlspecialchars($track['location']); ?>
                                            </p>
                                            <?php endif; ?>
                                            <?php if ($track['remarks']): ?>
                                            <p class="remarks"><?php echo htmlspecialchars($track['remarks']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column - Package Info -->
                    <div class="col-lg-4">
                        <!-- Package Details -->
                        <div class="glass-card mb-4">
                            <div class="card-header">
                                <h3><i class="fas fa-box"></i> Package Details</h3>
                            </div>
                            <div class="card-body">
                                <div class="detail-item">
                                    <i class="fas fa-weight-hanging"></i>
                                    <div>
                                        <label>Weight</label>
                                        <p><?php echo $courier['weight']; ?> kg</p>
                                    </div>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-box-open"></i>
                                    <div>
                                        <label>Type</label>
                                        <p><?php echo ucfirst(htmlspecialchars($courier['package_type'])); ?></p>
                                    </div>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-shipping-fast"></i>
                                    <div>
                                        <label>Service</label>
                                        <p><?php echo htmlspecialchars($courier['service_name']); ?></p>
                                    </div>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-calendar-check"></i>
                                    <div>
                                        <label>Estimated Delivery</label>
                                        <p><?php echo date('d M Y', strtotime($courier['estimated_delivery'])); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Contact Info -->
                        <div class="glass-card">
                            <div class="card-header">
                                <h3><i class="fas fa-headset"></i> Need Help?</h3>
                            </div>
                            <div class="card-body">
                                <p>Having issues with your delivery? Contact our support team.</p>
                                <a href="contact.php" class="btn btn-primary w-100 mb-2">
                                    <i class="fas fa-phone"></i> Contact Support
                                </a>
                                <?php if (isset($_SESSION['user_id'])): ?>
                                <a href="customer/dashboard.php" class="btn btn-secondary w-100">
                                    <i class="fas fa-tachometer-alt"></i> My Dashboard
                                </a>
                                <?php else: ?>
                                <a href="login.php" class="btn btn-secondary w-100">
                                    <i class="fas fa-sign-in-alt"></i> Login to View More
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
    
    <!-- Include NLP Chat Widget -->
    <?php include 'includes/nlp-chat-widget.php'; ?>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/track.js"></script>
</body>
</html>
