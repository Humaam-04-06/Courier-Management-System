<?php
/**
 * Agent Courier Details Page
 * View full courier information, tracking timeline, and update status
 * Professional agent-specific interface with quick actions
 */

require_once '../includes/db.php';
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/auth-check.php';
require_once '../includes/functions.php';

// Require agent access
requireAgent();

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];

// Get agent details
$stmt = $pdo->prepare("SELECT agent_id FROM agents WHERE user_id = ?");
$stmt->execute([$user_id]);
$agent = $stmt->fetch();
$agent_id = $agent['agent_id'] ?? null;

if (!$agent_id) {
    die("Error: Agent profile not found. Please contact administrator.");
}

// Get courier ID from URL
$courier_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;


if ($courier_id === 0) {
    header("Location: my-couriers.php");
    exit();
}

// Handle status update via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    // Debug: Log what we received
    error_log("DEBUG: Status update POST received");
    error_log("DEBUG: Courier ID: " . $courier_id);
    error_log("DEBUG: New Status: " . $_POST['status']);
    error_log("DEBUG: Current Status: " . $_POST['current_status']);
    
    $new_status = $_POST['status'] ?? '';
    $current_status = $_POST['current_status'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $remarks = trim($_POST['remarks'] ?? '');
    
    try {
        // Validate that status is selected
        if (empty($new_status)) {
            $_SESSION['error_message'] = "Please select a new status.";
            header("Location: courier-details.php?id=$courier_id&error=1");
            exit();
        }
        
        // Validate that status is different from current
        if ($new_status === $current_status) {
            $_SESSION['error_message'] = "Please select a different status. Current status is already: " . ucwords(str_replace('_', ' ', $current_status));
            header("Location: courier-details.php?id=$courier_id&error=2");
            exit();
        }
        
        // Begin transaction
        $pdo->beginTransaction();
        
        // First, verify the courier is assigned to this agent
        $stmt = $pdo->prepare("SELECT courier_id, current_status, assigned_agent_id FROM couriers WHERE courier_id = ?");
        $stmt->execute([$courier_id]);
        $courier_check = $stmt->fetch();
        
        if (!$courier_check) {
            throw new Exception("Courier not found.");
        }
        
        if ($courier_check['assigned_agent_id'] != $agent_id) {
            throw new Exception("This courier is not assigned to you.");
        }
        
        // Update courier status
        $stmt = $pdo->prepare("UPDATE couriers SET current_status = ? WHERE courier_id = ? AND assigned_agent_id = ?");
        $result = $stmt->execute([$new_status, $courier_id, $agent_id]);
        
        if (!$result) {
            throw new Exception("Failed to update courier status in database.");
        }
        
        // Check if update was successful
        if ($stmt->rowCount() === 0) {
            throw new Exception("Failed to update courier status. Make sure you have permission to update this courier.");
        }
        
        // Add tracking history entry
        $stmt = $pdo->prepare("INSERT INTO courier_tracking (courier_id, status, location, remarks, updated_by, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $tracking_result = $stmt->execute([$courier_id, $new_status, $location, $remarks, $user_id]);
        
        if (!$tracking_result) {
            throw new Exception("Failed to add tracking history.");
        }
        
        // Update actual_delivery if status is delivered
        if ($new_status === 'delivered') {
            $stmt = $pdo->prepare("UPDATE couriers SET actual_delivery = NOW() WHERE courier_id = ?");
            $stmt->execute([$courier_id]);
        }
        
        // Update pickup_date if status is picked_up
        if ($new_status === 'picked_up') {
            $stmt = $pdo->prepare("UPDATE couriers SET pickup_date = NOW() WHERE courier_id = ?");
            $stmt->execute([$courier_id]);
        }
        
        // Commit transaction
        $pdo->commit();
        
        $_SESSION['success_message'] = "Status updated successfully from '" . ucwords(str_replace('_', ' ', $current_status)) . "' to '" . ucwords(str_replace('_', ' ', $new_status)) . "'! Tracking timeline has been updated.";
        header("Location: courier-details.php?id=$courier_id&updated=1&t=" . time());
        exit();
        
    } catch (PDOException $e) {
        // Rollback on database error
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['error_message'] = "Database error: " . $e->getMessage();
        header("Location: courier-details.php?id=$courier_id&error=db");
        exit();
    } catch (Exception $e) {
        // Rollback on general error
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['error_message'] = "Error: " . $e->getMessage();
        header("Location: courier-details.php?id=$courier_id&error=general");
        exit();
    }
}

// Get courier details (only if assigned to this agent)
$stmt = $pdo->prepare("
    SELECT 
        c.*,
        receiver_city.city_name as receiver_city_name,
        receiver_city.province as receiver_province,
        sender_city.city_name as sender_city_name,
        sender_city.province as sender_province,
        s.service_name,
        s.estimated_days,
        u.full_name as created_by_name,
        agent_user.full_name as agent_name,
        cust_user.full_name as customer_name
    FROM couriers c
    LEFT JOIN cities receiver_city ON c.receiver_city_id = receiver_city.city_id
    LEFT JOIN cities sender_city ON c.sender_city_id = sender_city.city_id
    LEFT JOIN services s ON c.service_id = s.service_id
    LEFT JOIN users u ON c.created_by = u.user_id
    LEFT JOIN agents agent_table ON c.assigned_agent_id = agent_table.agent_id
    LEFT JOIN users agent_user ON agent_table.user_id = agent_user.user_id
    LEFT JOIN customers cust ON c.customer_id = cust.customer_id
    LEFT JOIN users cust_user ON cust.user_id = cust_user.user_id
    WHERE c.courier_id = ? AND c.assigned_agent_id = ?
");
$stmt->execute([$courier_id, $agent_id]);
$courier = $stmt->fetch(PDO::FETCH_ASSOC);

// If courier not found or not assigned to this agent, redirect
if (!$courier) {
    $_SESSION['error_message'] = "Courier not found or not assigned to you.";
    header("Location: my-couriers.php");
    exit();
}

// Get tracking history
$stmt = $pdo->prepare("
    SELECT 
        ct.*,
        u.full_name as updated_by_name
    FROM courier_tracking ct
    LEFT JOIN users u ON ct.updated_by = u.user_id
    WHERE ct.courier_id = ? 
    ORDER BY ct.created_at DESC
");
$stmt->execute([$courier_id]);
$tracking_history = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Status info for display
$status_info = [
    'pending' => ['color' => '#ffc107', 'icon' => 'fa-clock', 'text' => 'Pending Pickup'],
    'picked_up' => ['color' => '#17a2b8', 'icon' => 'fa-hand-holding-box', 'text' => 'Picked Up'],
    'in_transit' => ['color' => '#007BFF', 'icon' => 'fa-truck-fast', 'text' => 'In Transit'],
    'out_for_delivery' => ['color' => '#28a745', 'icon' => 'fa-shipping-fast', 'text' => 'Out for Delivery'],
    'delivered' => ['color' => '#28a745', 'icon' => 'fa-check-circle', 'text' => 'Delivered'],
    'cancelled' => ['color' => '#dc3545', 'icon' => 'fa-times-circle', 'text' => 'Cancelled'],
    'returned' => ['color' => '#6c757d', 'icon' => 'fa-undo', 'text' => 'Returned']
];

$current_status = $status_info[$courier['current_status']] ?? $status_info['pending'];
$page_title = "Courier Details";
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
    <link rel="stylesheet" href="../assets/css/agent-courier-details.css">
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
        <!-- Page Header -->
        <div class="page-header">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="page-title">
                        <i class="fas fa-box"></i> Courier Details
                    </h1>
                    <p class="tracking-number-display" id="trackingNumber" title="Click to copy">
                        <i class="fas fa-barcode"></i> <?php echo htmlspecialchars($courier['tracking_number']); ?>
                    </p>
                </div>
                <div class="col-md-6 text-end">
                    <a href="my-couriers.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to My Couriers
                    </a>
                    <button onclick="window.print()" class="btn btn-primary">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
            </div>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- Debug Info (temporary) -->
        <?php if (isset($_GET['debug']) && $_GET['debug'] == '1'): ?>
            <div class="alert alert-info">
                <strong>Debug Info:</strong><br>
                Courier ID: <?php echo $courier_id; ?><br>
                Agent ID: <?php echo $agent_id; ?><br>
                Current Status: <?php echo $courier['current_status']; ?><br>
                Request Method: <?php echo $_SERVER['REQUEST_METHOD']; ?><br>
                <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
                    POST Data: <?php print_r($_POST); ?>
                <?php endif; ?>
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
                        <div class="current-status-box" style="border-left: 5px solid <?php echo $current_status['color']; ?>">
                            <div class="status-icon" style="background: <?php echo $current_status['color']; ?>">
                                <i class="fas <?php echo $current_status['icon']; ?>"></i>
                            </div>
                            <div class="status-info">
                                <h4><?php echo $current_status['text']; ?></h4>
                                <p>Tracking: <?php echo htmlspecialchars($courier['tracking_number']); ?></p>
                                <p class="text-muted mb-0">Last updated: <?php echo date('d M Y, h:i A', strtotime($courier['booking_date'])); ?></p>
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
                                <!-- <div class="info-item">
                                    <i class="fas fa-phone"></i>
                                    <div>
                                        <label>Phone</label>
                                        <p><a href="tel:<?php echo htmlspecialchars($courier['sender_phone']); ?>" class="phone-link"><?php echo htmlspecialchars($courier['sender_phone']); ?></a></p>
                                    </div>
                                </div> -->
                                <?php if ($courier['sender_email']): ?>
                                <div class="info-item">
                                    <i class="fas fa-envelope"></i>
                                    <div>
                                        <label>Email</label>
                                        <p><?php echo htmlspecialchars($courier['sender_email']); ?></p>
                                    </div>
                                </div>
                                <?php endif; ?>
                                <div class="info-item">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <div>
                                        <label>Address</label>
                                        <p><?php echo htmlspecialchars($courier['sender_address']); ?></p>
                                        <p class="text-muted"><?php echo htmlspecialchars($courier['sender_city_name']); ?>, <?php echo htmlspecialchars($courier['sender_province']); ?></p>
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
                                <!-- <div class="info-item">
                                    <i class="fas fa-phone"></i>
                                    <div>
                                        <label>Phone</label>
                                        <p><a href="tel:<?php echo htmlspecialchars($courier['receiver_phone']); ?>" class="phone-link"><?php echo htmlspecialchars($courier['receiver_phone']); ?></a></p>
                                    </div>
                                </div> -->
                                <?php if ($courier['receiver_email']): ?>
                                <div class="info-item">
                                    <i class="fas fa-envelope"></i>
                                    <div>
                                        <label>Email</label>
                                        <p><?php echo htmlspecialchars($courier['receiver_email']); ?></p>
                                    </div>
                                </div>
                                <?php endif; ?>
                                <div class="info-item">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <div>
                                        <label>Delivery Address</label>
                                        <p><?php echo htmlspecialchars($courier['receiver_address']); ?></p>
                                        <p class="text-muted"><?php echo htmlspecialchars($courier['receiver_city_name']); ?>, <?php echo htmlspecialchars($courier['receiver_province']); ?></p>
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
                            <div class="col-md-4">
                                <div class="info-item">
                                    <i class="fas fa-weight-hanging"></i>
                                    <div>
                                        <label>Weight</label>
                                        <p><?php echo number_format($courier['weight'], 2); ?> kg</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-item">
                                    <i class="fas fa-box"></i>
                                    <div>
                                        <label>Package Type</label>
                                        <p><?php echo ucfirst(htmlspecialchars($courier['package_type'])); ?></p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-item">
                                    <i class="fas fa-shipping-fast"></i>
                                    <div>
                                        <label>Service</label>
                                        <p><?php echo htmlspecialchars($courier['service_name']); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <?php if ($courier['length'] || $courier['width'] || $courier['height']): ?>
                        <div class="row mt-3">
                            <div class="col-md-12">
                                <div class="info-item">
                                    <i class="fas fa-ruler-combined"></i>
                                    <div>
                                        <label>Dimensions (L x W x H)</label>
                                        <p><?php echo number_format($courier['length'], 1); ?> x <?php echo number_format($courier['width'], 1); ?> x <?php echo number_format($courier['height'], 1); ?> cm</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($courier['description']): ?>
                        <div class="info-item mt-3">
                            <i class="fas fa-align-left"></i>
                            <div>
                                <label>Description</label>
                                <p><?php echo nl2br(htmlspecialchars($courier['description'])); ?></p>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="row mt-3">
                            <div class="col-md-6">
                                <div class="info-item">
                                    <i class="fas fa-calendar-alt"></i>
                                    <div>
                                        <label>Estimated Delivery</label>
                                        <p><?php echo date('d M Y', strtotime($courier['estimated_delivery'])); ?></p>
                                    </div>
                                </div>
                            </div>
                            <?php if ($courier['is_fragile']): ?>
                            <div class="col-md-6">
                                <div class="info-item">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    <div>
                                        <label>Special Handling</label>
                                        <p><span class="badge bg-warning text-dark">Fragile Item</span></p>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Tracking Timeline -->
                <div class="glass-card">
                    <div class="card-header">
                        <h3><i class="fas fa-route"></i> Tracking Timeline</h3>
                    </div>
                    <div class="card-body">
                        <?php if (count($tracking_history) > 0): ?>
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
                                    <?php if ($track['updated_by_name']): ?>
                                    <p class="timeline-updated-by">
                                        <i class="fas fa-user"></i> Updated by: <?php echo htmlspecialchars($track['updated_by_name']); ?>
                                    </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <p class="text-center text-muted py-4">No tracking history available yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right Column -->
            <div class="col-lg-4">
                <!-- Quick Actions -->
                <div class="glass-card mb-4">
                    <div class="card-header">
                        <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
                    </div>
                    <div class="card-body">
                        <!-- <a href="tel:<?php echo htmlspecialchars($courier['receiver_phone']); ?>" class="btn btn-success w-100 mb-2">
                            <i class="fas fa-phone"></i> Call Receiver
                        </a> -->
                        <!-- <a href="sms:<?php echo htmlspecialchars($courier['receiver_phone']); ?>" class="btn btn-info w-100 mb-2">
                            <i class="fas fa-sms"></i> Send SMS
                        </a> -->
                        <button onclick="navigateToAddress()" class="btn btn-primary w-100 mb-2">
                            <i class="fas fa-map-location-dot"></i> Navigate to Address
                        </button>
                        <button onclick="shareTracking()" class="btn btn-secondary w-100">
                            <i class="fas fa-share-nodes"></i> Share Tracking
                        </button>
                    </div>
                </div>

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
                            <strong class="<?php echo ($courier['total_amount'] - $courier['paid_amount']) > 0 ? 'text-danger' : 'text-success'; ?>">
                                PKR <?php echo number_format($courier['total_amount'] - $courier['paid_amount'], 2); ?>
                            </strong>
                        </div>
                        <div class="payment-status">
                            <?php
                            $payment_badge = [
                                'paid' => 'bg-success',
                                'partial' => 'bg-warning text-dark',
                                'pending' => 'bg-danger'
                            ];
                            $badge_class = $payment_badge[$courier['payment_status']] ?? 'bg-secondary';
                            ?>
                            <span class="badge <?php echo $badge_class; ?>">
                                <?php echo ucfirst($courier['payment_status']); ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Update Status Form -->
                <div class="glass-card">
                    <div class="card-header">
                        <h3><i class="fas fa-sync-alt"></i> Update Status</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="courier-details.php?id=<?php echo $courier_id; ?>" id="statusUpdateForm">
                            
                            <input type="hidden" name="current_status" value="<?php echo htmlspecialchars($courier['current_status']); ?>">
                            <input type="hidden" name="courier_id" value="<?php echo $courier_id; ?>">
                            <div class="mb-3">
                                <label class="form-label">New Status *</label>
                                <select name="status" id="statusSelect" class="form-select glass-input" required>
                                    <option value="">-- Select Status --</option>
                                    <option value="pending">Pending Pickup</option>
                                    <option value="picked_up">Picked Up</option>
                                    <option value="in_transit">In Transit</option>
                                    <option value="out_for_delivery">Out for Delivery</option>
                                    <option value="delivered">Delivered</option>
                                    <option value="returned">Returned</option>
                                </select>
                                <div class="form-text">
                                    <i class="fas fa-info-circle"></i> Current Status: <strong><?php echo ucwords(str_replace('_', ' ', $courier['current_status'])); ?></strong>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Current Location</label>
                                <input type="text" name="location" class="form-control glass-input" placeholder="e.g., Karachi Hub" maxlength="100">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Remarks (Optional)</label>
                                <textarea name="remarks" class="form-control glass-input" rows="3" placeholder="Additional notes or reason for status change..." maxlength="500"></textarea>
                            </div>
                            <button type="submit" name="update_status" value="1" class="btn btn-primary w-100">
                                <i class="fas fa-save"></i> Update Status
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Pass courier data to JavaScript
        const courierData = {
            tracking: '<?php echo htmlspecialchars($courier['tracking_number']); ?>',
            receiverAddress: '<?php echo htmlspecialchars($courier['receiver_address']); ?>',
            receiverCity: '<?php echo htmlspecialchars($courier['receiver_city_name']); ?>',
            receiverProvince: '<?php echo htmlspecialchars($courier['receiver_province']); ?>'
        };
    </script>
    <script src="../assets/js/agent-courier-details.js"></script>
</body>
</html>
