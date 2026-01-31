<?php
/**
 * Approve Couriers - Admin Panel
 * View pending bookings and approve/reject with agent assignment
 */

require_once '../includes/db.php';
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/auth-check.php';
require_once '../includes/functions.php';
require_once '../includes/email-functions.php';

// Require admin access
requireAdmin();

$admin_id = $_SESSION['user_id'];

// Handle approve/reject action
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $courier_id = intval($_POST['courier_id'] ?? 0);
    $assigned_agent_id = isset($_POST['agent_id']) ? intval($_POST['agent_id']) : null;
    $rejection_reason = $_POST['rejection_reason'] ?? '';
    
    if ($courier_id > 0 && in_array($action, ['approve', 'reject'])) {
        try {
            $pdo->beginTransaction();
            
            if ($action === 'approve') {
                // Approve courier
                $sql = "UPDATE couriers 
                       SET approval_status = 'approved', 
                           approved_by = ?, 
                           approved_at = NOW()";
                
                // Add agent assignment if provided
                if ($assigned_agent_id && $assigned_agent_id > 0) {
                    $sql .= ", assigned_agent_id = ?";
                    $params = [$admin_id, $assigned_agent_id, $courier_id];
                } else {
                    $params = [$admin_id, $courier_id];
                }
                
                $sql .= " WHERE courier_id = ?";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                
                // Add tracking record
                $stmt = $pdo->prepare("
                    INSERT INTO courier_tracking (courier_id, status, location, remarks, updated_by, created_at)
                    VALUES (?, 'pending', 'Admin Approved', 'Booking approved by admin', ?, NOW())
                ");
                $stmt->execute([$courier_id, $admin_id]);
                
                $_SESSION['success_message'] = "Courier approved successfully!" . ($assigned_agent_id ? " Assigned to agent." : "");

                // Notify customer about approval (status pending)
                try {
                    // Reuse booking email as confirmation of approval
                    @sendStatusUpdateEmail((int)$courier_id, 'pending', 'Admin Approved', 'Your booking has been approved and is being processed.');
                } catch (Throwable $e) {}
                
            } else if ($action === 'reject') {
                // Reject courier
                $stmt = $pdo->prepare("
                    UPDATE couriers 
                    SET approval_status = 'rejected',
                        rejection_reason = ?,
                        current_status = 'cancelled'
                    WHERE courier_id = ?
                ");
                $stmt->execute([$rejection_reason, $courier_id]);
                
                // Add tracking record
                $stmt = $pdo->prepare("
                    INSERT INTO courier_tracking (courier_id, status, location, remarks, updated_by, created_at)
                    VALUES (?, 'cancelled', 'Rejected by Admin', ?, ?, NOW())
                ");
                $stmt->execute([$courier_id, $rejection_reason, $admin_id]);
                
                $_SESSION['success_message'] = "Courier rejected successfully.";

                // Notify customer about rejection/cancellation
                try {
                    @sendStatusUpdateEmail((int)$courier_id, 'cancelled', 'Rejected by Admin', $rejection_reason);
                } catch (Throwable $e) {}
            }
            
            $pdo->commit();
            header("Location: approve-couriers.php");
            exit();
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['error_message'] = "Error: " . $e->getMessage();
        }
    }
}

// Get pending couriers
$stmt = $pdo->prepare("
    SELECT 
        c.*,
        receiver_city.city_name as receiver_city_name,
        sender_city.city_name as sender_city_name,
        s.service_name,
        u.full_name as customer_name,
        u.phone as customer_phone
    FROM couriers c
    LEFT JOIN cities receiver_city ON c.receiver_city_id = receiver_city.city_id
    LEFT JOIN cities sender_city ON c.sender_city_id = sender_city.city_id
    LEFT JOIN services s ON c.service_id = s.service_id
    LEFT JOIN customers cust ON c.customer_id = cust.customer_id
    LEFT JOIN users u ON cust.user_id = u.user_id
    WHERE c.approval_status = 'pending_approval'
    ORDER BY c.booking_date ASC
");
$stmt->execute();
$pending_couriers = $stmt->fetchAll();

// Get all agents for assignment dropdown
$stmt = $pdo->query("
    SELECT a.agent_id, u.full_name, a.employee_code, ci.city_name, a.city_id
    FROM agents a
    JOIN users u ON a.user_id = u.user_id
    LEFT JOIN cities ci ON a.city_id = ci.city_id
    WHERE u.status = 'active'
    ORDER BY u.full_name
");
$agents = $stmt->fetchAll();

// Status colors
$status_colors = [
    'pending_approval' => 'warning',
    'approved' => 'success',
    'rejected' => 'danger'
];

$page_title = "Approve Couriers";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - <?= SITE_NAME ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/glassmorphism.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>navbar.css">
    <link rel="stylesheet" href="../assets/css/dashboard-layout.css">
    <link rel="stylesheet" href="../assets/css/footer.css">
</head>
<body class="dashboard-layout">
    
    <?php include '../includes/navbar.php'; ?>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            
            <!-- Page Header -->
            <div class="page-header mb-4">
                <h1>
                    <i class="fas fa-gavel me-2"></i>Approve Couriers
                </h1>
                <p class="text-muted">Review and approve/reject customer bookings</p>
            </div>
            
            <!-- Messages -->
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
            
            <?php if (empty($pending_couriers)): ?>
                <div class="glass-card text-center py-5">
                    <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                    <h4>No Pending Approvals</h4>
                    <p class="text-muted">All bookings have been processed.</p>
                    <a href="manage-couriers.php" class="btn btn-primary mt-3">
                        <i class="fas fa-list"></i> View All Couriers
                    </a>
                </div>
            <?php else: ?>
                <div class="glass-card" >
                    <div class="card-header">
                        <h4><i class="fas fa-hourglass-half me-2"></i>Pending Approvals (<?= count($pending_couriers) ?>)</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php foreach ($pending_couriers as $courier): ?>
                                <div class="col-md-6 mb-4">
                                    <div class="glass-card border-warning">
                                        <div class="card-header bg-warning text-dark">
                                            <h5><i class="fas fa-clock me-2"></i><?= htmlspecialchars($courier['tracking_number']) ?></h5>
                                        </div>
                                        <div class="card-body">
                                            <div class="info-row">
                                                <strong>Customer:</strong> <?= htmlspecialchars($courier['customer_name'] ?? 'N/A') ?>
                                            </div>
                                            <div class="info-row">
                                                <strong>Route:</strong> 
                                                <i class="fas fa-map-marker-alt text-primary"></i> <?= htmlspecialchars($courier['sender_city_name']) ?> 
                                                <i class="fas fa-arrow-right mx-2"></i> 
                                                <?= htmlspecialchars($courier['receiver_city_name']) ?>
                                            </div>
                                            <div class="info-row">
                                                <strong>Receiver:</strong> <?= htmlspecialchars($courier['receiver_name']) ?>
                                            </div>
                                            <div class="info-row">
                                                <strong>Service:</strong> <?= htmlspecialchars($courier['service_name']) ?>
                                            </div>
                                            <div class="info-row">
                                                <strong>Amount:</strong> PKR <?= number_format($courier['total_amount'], 2) ?>
                                            </div>
                                            <div class="info-row">
                                                <strong>Booked:</strong> <?= date('M d, Y H:i', strtotime($courier['booking_date'])) ?>
                                            </div>
                                            
                                            <hr>
                                            
                                            <!-- Action Buttons -->
                                            <form method="POST" action="" class="approval-form">
                                                <input type="hidden" name="courier_id" value="<?= $courier['courier_id'] ?>">
                                                
                                                <div class="mb-3">
                                                    <label class="form-label"><strong>Assign to Agent (Optional):</strong></label>
                                                    <select name="agent_id" class="form-select">
                                                        <option value="">-- No Assignment --</option>
                                                        <?php foreach ($agents as $agent): ?>
                                                            <?php 
                                                            // Only show agents from the destination city
                                                            if ($agent['city_id'] != $courier['receiver_city_id']) continue; 
                                                            ?>
                                                            <option value="<?= $agent['agent_id'] ?>">
                                                                <?= htmlspecialchars($agent['full_name']) ?> (<?= htmlspecialchars($agent['employee_code']) ?>) - <?= htmlspecialchars($agent['city_name']) ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <small class="text-muted">Select an agent to assign this courier to</small>
                                                </div>
                                                
                                                <div class="d-grid gap-2">
                                                    <button type="submit" name="action" value="approve" class="btn btn-success">
                                                        <i class="fas fa-check-circle"></i> Approve Booking
                                                    </button>
                                                    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal<?= $courier['courier_id'] ?>">
                                                        <i class="fas fa-times-circle"></i> Reject Booking
                                                    </button>
                                                </div>
                                            </form>
                                            
                                            <!-- Reject Modal moved to bottom of page -->
                                            
                                            <div class="mt-3">
                                                <a href="courier-details.php?id=<?= $courier['courier_id'] ?>" class="btn btn-outline-info btn-sm w-100">
                                                    <i class="fas fa-eye"></i> View Full Details
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    
    <!-- Reject Modals (Placed outside for z-index fix) -->
    <?php if (!empty($pending_couriers)): ?>
        <?php foreach ($pending_couriers as $courier): ?>
        <div class="modal fade" id="rejectModal<?= $courier['courier_id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title"><i class="fas fa-times-circle me-2"></i>Reject Booking</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" action="">
                        <div class="modal-body">
                            <input type="hidden" name="courier_id" value="<?= $courier['courier_id'] ?>">
                            <input type="hidden" name="action" value="reject">
                            
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <strong>Warning:</strong> This action cannot be undone. The booking status will be changed to 'Cancelled'.
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Rejection Reason <span class="text-danger">*</span></label>
                                <textarea name="rejection_reason" class="form-control" rows="3" required placeholder="Please explain why this booking is being rejected..."></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-danger">
                                <i class="fas fa-times-circle me-2"></i>Confirm Rejection
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

