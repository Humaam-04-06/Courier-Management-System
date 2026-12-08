<?php
/**
 * Courier Details Page - Admin Panel
 * View full courier information, tracking timeline, and update status
 */

require_once '../includes/db.php';
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/auth-check.php';
require_once '../includes/functions.php';

// Require admin access
requireAdmin();

// Get courier ID
$courier_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($courier_id === 0) {
    header("Location: manage-couriers.php");
    exit();
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $new_status = $_POST['status'];
    $location = $_POST['location'] ?? '';
    $remarks = $_POST['remarks'] ?? '';
    
    try {
        // Update courier status
        $stmt = $pdo->prepare("UPDATE couriers SET current_status = ? WHERE courier_id = ?");
        $stmt->execute([$new_status, $courier_id]);
        
        // Add tracking history (need updated_by - using created_by for now)
        $stmt = $pdo->prepare("INSERT INTO courier_tracking (courier_id, status, location, remarks, updated_by, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$courier_id, $new_status, $location, $remarks, $_SESSION['user_id']]);
        
        // Update actual_delivery if status is delivered
        if ($new_status === 'delivered') {
            $stmt = $pdo->prepare("UPDATE couriers SET actual_delivery = NOW() WHERE courier_id = ?");
            $stmt->execute([$courier_id]);
        }
        
        $_SESSION['success_message'] = "Status updated successfully!";
        header("Location: courier-details.php?id=$courier_id");
        exit();
        
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error updating status: " . $e->getMessage();
    }
}

// Get courier details
$stmt = $pdo->prepare("
    SELECT 
        c.*,
        receiver_city.city_name as receiver_city_name,
        sender_city.city_name as sender_city_name,
        s.service_name,
        s.estimated_days,
        u.full_name as created_by_name,
        agent_user.full_name as agent_name
    FROM couriers c
    LEFT JOIN cities receiver_city ON c.receiver_city_id = receiver_city.city_id
    LEFT JOIN cities sender_city ON c.sender_city_id = sender_city.city_id
    LEFT JOIN services s ON c.service_id = s.service_id
    LEFT JOIN users u ON c.created_by = u.user_id
    LEFT JOIN agents agent_table ON c.assigned_agent_id = agent_table.agent_id
    LEFT JOIN users agent_user ON agent_table.user_id = agent_user.user_id
    WHERE c.courier_id = ?
");
$stmt->execute([$courier_id]);
$courier = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$courier) {
    header("Location: manage-couriers.php");
    exit();
}

// Get tracking history
$stmt = $pdo->prepare("
    SELECT * FROM courier_tracking 
    WHERE courier_id = ? 
    ORDER BY created_at DESC
");
$stmt->execute([$courier_id]);
$tracking_history = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courier Details - <?php echo $courier['tracking_number']; ?></title>
    
    <!-- CSS Files -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/glassmorphism.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>navbar.css">
    <link rel="stylesheet" href="../assets/css/dashboard-layout.css">
    <link rel="stylesheet" href="../assets/css/footer.css">
    <link rel="stylesheet" href="../assets/css/courier-details.css">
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
        <div class="container-fluid courier-details-container">
        <!-- Header -->
        <div class="page-header">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="page-title">
                        <i class="fas fa-box"></i> Courier Details
                    </h1>
                    <p class="tracking-number-display">
                        <i class="fas fa-barcode"></i> <?php echo $courier['tracking_number']; ?>
                    </p>
                </div>
                <div class="col-md-6 text-end">
                    <a href="manage-couriers.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to List
                    </a>
                    <a href="new-courier.php?id=<?php echo $courier_id; ?>" class="btn btn-warning">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                    <button onclick="window.print()" class="btn btn-primary">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
            </div>
        </div>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Left Column -->
            <div class="col-lg-8">
                <!-- Status Card -->
                <div class="glass-card mb-4">
                    <div class="card-header">
                        <h3><i class="fas fa-info-circle"></i> Current Status</h3>
                    </div>
                    <div class="card-body">
                        <?php
                        $status_info = [
                            'pending' => ['color' => '#ffc107', 'icon' => 'fa-clock', 'text' => 'Pending Pickup'],
                            'picked_up' => ['color' => '#17a2b8', 'icon' => 'fa-hand-holding-box', 'text' => 'Picked Up'],
                            'in_transit' => ['color' => '#007BFF', 'icon' => 'fa-truck-fast', 'text' => 'In Transit'],
                            'out_for_delivery' => ['color' => '#28a745', 'icon' => 'fa-shipping-fast', 'text' => 'Out for Delivery'],
                            'delivered' => ['color' => '#28a745', 'icon' => 'fa-check-circle', 'text' => 'Delivered'],
                            'failed' => ['color' => '#dc3545', 'icon' => 'fa-times-circle', 'text' => 'Delivery Failed'],
                            'returned' => ['color' => '#6c757d', 'icon' => 'fa-undo', 'text' => 'Returned']
                        ];
                        $current_status = $status_info[$courier['current_status']] ?? $status_info['pending'];
                        ?>
                        <div class="current-status-box" style="border-left: 5px solid <?php echo $current_status['color']; ?>">
                            <div class="status-icon" style="background: <?php echo $current_status['color']; ?>">
                                <i class="fas <?php echo $current_status['icon']; ?>"></i>
                            </div>
                            <div class="status-info">
                                <h4><?php echo $current_status['text']; ?></h4>
                                <p>Last updated: <?php echo date('d M Y, h:i A', strtotime($courier['booking_date'])); ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sender & Receiver Info -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="glass-card mb-4">
                            <div class="card-header">
                                <h3><i class="fas fa-user-circle"></i> Sender Information</h3>
                            </div>
                            <div class="card-body">
                                <div class="info-item">
                                    <i class="fas fa-user"></i>
                                    <div>
                                        <label>Full Name</label>
                                        <p><?php echo htmlspecialchars($courier['sender_name']); ?></p>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <i class="fas fa-phone"></i>
                                    <div>
                                        <label>Phone</label>
                                        <p><?php echo htmlspecialchars($courier['sender_phone']); ?></p>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <i class="fas fa-envelope"></i>
                                    <div>
                                        <label>Email</label>
                                        <p><?php echo htmlspecialchars($courier['sender_email']); ?></p>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <div>
                                        <label>Address</label>
                                        <p><?php echo htmlspecialchars($courier['sender_address']); ?></p>
                                        <p class="text-muted"><?php echo htmlspecialchars($courier['sender_city_name']); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="glass-card mb-4">
                            <div class="card-header">
                                <h3><i class="fas fa-user-check"></i> Receiver Information</h3>
                            </div>
                            <div class="card-body">
                                <div class="info-item">
                                    <i class="fas fa-user"></i>
                                    <div>
                                        <label>Full Name</label>
                                        <p><?php echo htmlspecialchars($courier['receiver_name']); ?></p>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <i class="fas fa-phone"></i>
                                    <div>
                                        <label>Phone</label>
                                        <p><?php echo htmlspecialchars($courier['receiver_phone']); ?></p>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <i class="fas fa-envelope"></i>
                                    <div>
                                        <label>Email</label>
                                        <p><?php echo htmlspecialchars($courier['receiver_email']); ?></p>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <div>
                                        <label>Address</label>
                                        <p><?php echo htmlspecialchars($courier['receiver_address']); ?></p>
                                        <p class="text-muted"><?php echo htmlspecialchars($courier['receiver_city_name']); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Package Details -->
                <div class="glass-card mb-4">
                    <div class="card-header">
                        <h3><i class="fas fa-box-open"></i> Package Details</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="info-item">
                                    <i class="fas fa-weight-hanging"></i>
                                    <div>
                                        <label>Weight</label>
                                        <p><?php echo $courier['weight']; ?> kg</p>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <i class="fas fa-box"></i>
                                    <div>
                                        <label>Type</label>
                                        <p><?php echo ucfirst(htmlspecialchars($courier['package_type'])); ?></p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-item">
                                    <i class="fas fa-shipping-fast"></i>
                                    <div>
                                        <label>Service</label>
                                        <p><?php echo htmlspecialchars($courier['service_name']); ?></p>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <i class="fas fa-calendar-alt"></i>
                                    <div>
                                        <label>Estimated Delivery</label>
                                        <p><?php echo date('d M Y', strtotime($courier['estimated_delivery'])); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php if ($courier['description']): ?>
                        <div class="info-item">
                            <i class="fas fa-align-left"></i>
                            <div>
                                <label>Description</label>
                                <p><?php echo nl2br(htmlspecialchars($courier['description'])); ?></p>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Tracking Timeline -->
                <div class="glass-card">
                    <div class="card-header">
                        <h3><i class="fas fa-route"></i> Tracking Timeline</h3>
                    </div>
                    <div class="card-body">
                        <div class="timeline">
                            <?php foreach ($tracking_history as $index => $track): ?>
                            <div class="timeline-item <?php echo $index === 0 ? 'active' : ''; ?>">
                                <div class="timeline-icon">
                                    <i class="fas <?php echo $status_info[$track['status']]['icon'] ?? 'fa-circle'; ?>"></i>
                                </div>
                                <div class="timeline-content">
                                    <h5><?php echo ucwords(str_replace('_', ' ', $track['status'])); ?></h5>
                                    <p class="timeline-time">
                                        <i class="fas fa-clock"></i> <?php echo date('d M Y, h:i A', strtotime($track['created_at'])); ?>
                                    </p>
                                    <?php if ($track['location']): ?>
                                    <p class="timeline-location">
                                        <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($track['location']); ?>
                                    </p>
                                    <?php endif; ?>
                                    <?php if ($track['remarks']): ?>
                                    <p class="timeline-remarks"><?php echo htmlspecialchars($track['remarks']); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column -->
            <div class="col-lg-4">
                <!-- Payment Info -->
                <div class="glass-card mb-4">
                    <div class="card-header">
                        <h3><i class="fas fa-money-bill-wave"></i> Payment Information</h3>
                    </div>
                    <div class="card-body">
                        <div class="payment-row">
                            <span>Total Amount</span>
                            <strong>PKR <?php echo number_format($courier['total_amount'], 2); ?></strong>
                        </div>
                        <div class="payment-row">
                            <span>Paid Amount</span>
                            <strong>PKR <?php echo number_format($courier['paid_amount'], 2); ?></strong>
                        </div>
                        <div class="payment-row total">
                            <span>Balance Due</span>
                            <strong>PKR <?php echo number_format($courier['total_amount'] - $courier['paid_amount'], 2); ?></strong>
                        </div>
                        <div class="payment-status">
                            <span class="badge <?php echo $courier['payment_status'] === 'paid' ? 'bg-success' : 'bg-warning'; ?>">
                                <?php echo ucfirst($courier['payment_status']); ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Update Status Form -->
                <div class="glass-card mb-4">
                    <div class="card-header">
                        <h3><i class="fas fa-sync-alt"></i> Update Status</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label">New Status</label>
                                <select name="status" class="form-select glass-input" required>
                                    <option value="pending" <?php echo $courier['current_status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="picked_up" <?php echo $courier['current_status'] === 'picked_up' ? 'selected' : ''; ?>>Picked Up</option>
                                    <option value="in_transit" <?php echo $courier['current_status'] === 'in_transit' ? 'selected' : ''; ?>>In Transit</option>
                                    <option value="out_for_delivery" <?php echo $courier['current_status'] === 'out_for_delivery' ? 'selected' : ''; ?>>Out for Delivery</option>
                                    <option value="delivered" <?php echo $courier['current_status'] === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                    <option value="cancelled">Cancelled</option>
                                    <option value="returned">Returned</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Location</label>
                                <input type="text" name="location" class="form-control glass-input" placeholder="e.g., Karachi Hub">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Remarks (Optional)</label>
                                <textarea name="remarks" class="form-control glass-input" rows="3" placeholder="Additional notes..."></textarea>
                            </div>
                            <button type="submit" name="update_status" class="btn btn-primary w-100">
                                <i class="fas fa-save"></i> Update Status
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Actions -->
                <!-- <div class="glass-card">
                    <div class="card-header">
                        <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
                    </div>
                    <div class="card-body">
                        <button class="btn btn-info w-100 mb-2" onclick="sendSMS()">
                            <i class="fas fa-sms"></i> Send SMS Update
                        </button>
                        <button class="btn btn-success w-100 mb-2" onclick="downloadInvoice()">
                            <i class="fas fa-file-pdf"></i> Download Invoice
                        </button>
                        <a href="mailto:<?php echo htmlspecialchars($courier['receiver_email']); ?>" class="btn btn-secondary w-100">
                            <i class="fas fa-envelope"></i> Email Customer
                        </a>
                    </div>
                </div> -->
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/courier-details.js"></script>
</body>
</html>
