<?php
/**
 * Agent Dashboard
 * Professional agent overview with statistics, assigned couriers, and quick actions
 * 100% Dynamic Content from Database
 */

require_once '../includes/db.php';
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/auth-check.php';

// Check if user is logged in and is an agent
requireAgent();

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];
$email = $_SESSION['email'];

// ============================================
// GET AGENT DETAILS
// ============================================

$stmt = $pdo->prepare("
    SELECT 
        a.*,
        c.city_name,
        c.province,
        u.status as account_status
    FROM agents a
    LEFT JOIN cities c ON a.city_id = c.city_id
    LEFT JOIN users u ON a.user_id = u.user_id
    WHERE a.user_id = ?
");
$stmt->execute([$user_id]);
$agent = $stmt->fetch();
$agent_id = $agent['agent_id'] ?? null;

if (!$agent_id) {
    die("Error: Agent profile not found. Please contact administrator.");
}

// ============================================
// GET AGENT STATISTICS
// ============================================

// Total assigned couriers
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM couriers WHERE assigned_agent_id = ?");
$stmt->execute([$agent_id]);
$stats['total_assigned'] = $stmt->fetch()['total'] ?? 0;

// Active deliveries (in transit, picked up, out for delivery)
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total 
    FROM couriers 
    WHERE assigned_agent_id = ? 
    AND current_status IN ('in_transit', 'picked_up', 'out_for_delivery')
");
$stmt->execute([$agent_id]);
$stats['active_deliveries'] = $stmt->fetch()['total'] ?? 0;

// Completed deliveries
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total 
    FROM couriers 
    WHERE assigned_agent_id = ? 
    AND current_status = 'delivered'
");
$stmt->execute([$agent_id]);
$stats['completed'] = $stmt->fetch()['total'] ?? 0;

// Today's tasks (couriers with today's date or pending)
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total 
    FROM couriers 
    WHERE assigned_agent_id = ? 
    AND (DATE(booking_date) = CURDATE() OR current_status IN ('pending', 'picked_up'))
    AND current_status NOT IN ('delivered', 'cancelled', 'returned')
");
$stmt->execute([$agent_id]);
$stats['today_tasks'] = $stmt->fetch()['total'] ?? 0;

// Pending pickups
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total 
    FROM couriers 
    WHERE assigned_agent_id = ? 
    AND current_status = 'pending'
");
$stmt->execute([$agent_id]);
$stats['pending_pickup'] = $stmt->fetch()['total'] ?? 0;

// Success rate (percentage of delivered vs total)
if ($stats['total_assigned'] > 0) {
    $stats['success_rate'] = round(($stats['completed'] / $stats['total_assigned']) * 100, 1);
} else {
    $stats['success_rate'] = 0;
}

// ============================================
// GET ASSIGNED COURIERS (Recent 10)
// ============================================

$stmt = $pdo->prepare("
    SELECT 
        c.*,
        sc.city_name as sender_city,
        rc.city_name as receiver_city,
        s.service_name,
        s.estimated_days,
        CONCAT(cu.full_name) as customer_name,
        cu.phone as customer_phone
    FROM couriers c
    LEFT JOIN cities sc ON c.sender_city_id = sc.city_id
    LEFT JOIN cities rc ON c.receiver_city_id = rc.city_id
    LEFT JOIN services s ON c.service_id = s.service_id
    LEFT JOIN customers cust ON c.customer_id = cust.customer_id
    LEFT JOIN users cu ON cust.user_id = cu.user_id
    WHERE c.assigned_agent_id = ?
    ORDER BY 
        CASE 
            WHEN c.current_status IN ('pending', 'picked_up', 'out_for_delivery') THEN 1
            WHEN c.current_status = 'in_transit' THEN 2
            ELSE 3
        END,
        c.booking_date DESC
    LIMIT 10
");
$stmt->execute([$agent_id]);
$assigned_couriers = $stmt->fetchAll();

// ============================================
// GET TODAY'S PRIORITY TASKS
// ============================================

$stmt = $pdo->prepare("
    SELECT 
        c.*,
        sc.city_name as sender_city,
        rc.city_name as receiver_city
    FROM couriers c
    LEFT JOIN cities sc ON c.sender_city_id = sc.city_id
    LEFT JOIN cities rc ON c.receiver_city_id = rc.city_id
    WHERE c.assigned_agent_id = ?
    AND c.current_status IN ('pending', 'picked_up', 'out_for_delivery')
    ORDER BY 
        CASE c.current_status
            WHEN 'out_for_delivery' THEN 1
            WHEN 'picked_up' THEN 2
            WHEN 'pending' THEN 3
        END,
        c.booking_date ASC
    LIMIT 5
");
$stmt->execute([$agent_id]);
$priority_tasks = $stmt->fetchAll();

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

// Time-based greeting
$hour = date('G');
if ($hour < 12) {
    $greeting = "Good Morning";
} elseif ($hour < 18) {
    $greeting = "Good Afternoon";
} else {
    $greeting = "Good Evening";
}

$page_title = "Agent Dashboard";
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
    <link rel="stylesheet" href="../assets/css/agent-dashboard.css">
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
            <div class="welcome-header mb-4">
                <div class="row align-items-center g-3">
                    <div class="col-12 col-lg-8 mb-3 mb-lg-0">
                        <h1 class="dashboard-title h3 h-md-2">
                            <i class="fas fa-user-tie me-2 me-md-3"></i><?= $greeting ?>, <?= htmlspecialchars(explode(' ', $full_name)[0]) ?>!
                        </h1>
                        <p class="dashboard-subtitle mb-0 d-flex flex-column flex-md-row gap-2">
                            <span><i class="fas fa-id-badge me-2"></i>Agent ID: <strong><?= htmlspecialchars($agent['employee_code'] ?? 'N/A') ?></strong></span>
                            <span><i class="fas fa-location-dot me-2"></i><?= htmlspecialchars($agent['city_name'] ?? 'Pakistan') ?></span>
                        </p>
                    </div>
                    <div class="col-12 col-lg-4 text-center text-lg-end">
                        <div class="d-flex flex-column flex-sm-row gap-2 justify-content-center justify-content-lg-end">
                            <a href="my-couriers.php" class="btn btn-primary glass-btn">
                                <i class="fas fa-box-open me-2"></i>All Couriers
                            </a>
                            <a href="../admin/manage-couriers.php?agent=<?= $agent_id ?>" class="btn btn-outline-primary glass-btn">
                                <i class="fas fa-list me-2"></i>View Reports
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Statistics Cards -->
            <div class="row stats-row">
                <!-- Total Assigned -->
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="glass-card stat-card stat-primary">
                        <div class="stat-icon">
                            <i class="fas fa-box-open"></i>
                        </div>
                        <div class="stat-content">
                            <h3 class="stat-number" data-target="<?= $stats['total_assigned'] ?>">0</h3>
                            <p class="stat-label">Total Assigned</p>
                        </div>
                        <div class="stat-footer">
                            <small><i class="fas fa-truck me-2"></i>All time deliveries</small>
                        </div>
                    </div>
                </div>
                
                <!-- Active Deliveries -->
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="glass-card stat-card stat-info">
                        <div class="stat-icon">
                            <i class="fas fa-truck-fast"></i>
                        </div>
                        <div class="stat-content">
                            <h3 class="stat-number" data-target="<?= $stats['active_deliveries'] ?>">0</h3>
                            <p class="stat-label">Active Deliveries</p>
                        </div>
                        <div class="stat-footer">
                            <small><i class="fas fa-spinner fa-pulse me-2"></i>In progress now</small>
                        </div>
                    </div>
                </div>
                
                <!-- Completed -->
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="glass-card stat-card stat-success">
                        <div class="stat-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-content">
                            <h3 class="stat-number" data-target="<?= $stats['completed'] ?>">0</h3>
                            <p class="stat-label">Completed</p>
                        </div>
                        <div class="stat-footer">
                            <small><i class="fas fa-trophy me-2"></i><?= $stats['success_rate'] ?>% Success Rate</small>
                        </div>
                    </div>
                </div>
                
                <!-- Today's Tasks -->
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="glass-card stat-card stat-warning">
                        <div class="stat-icon">
                            <i class="fas fa-calendar-day"></i>
                        </div>
                        <div class="stat-content">
                            <h3 class="stat-number" data-target="<?= $stats['today_tasks'] ?>">0</h3>
                            <p class="stat-label">Today's Tasks</p>
                        </div>
                        <div class="stat-footer">
                            <small><i class="fas fa-clock me-2"></i><?= $stats['pending_pickup'] ?> pending pickup</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <!-- Priority Tasks -->
                <div class="col-lg-5 mb-4">
                    <div class="glass-card">
                        <div class="card-header">
                            <h4><i class="fas fa-exclamation-circle me-2"></i>Priority Tasks</h4>
                            <p class="text-muted mb-0">Urgent deliveries requiring attention</p>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($priority_tasks)): ?>
                                <div class="empty-state py-5">
                                    <i class="fas fa-check-circle"></i>
                                    <h5>All Caught Up!</h5>
                                    <p class="text-muted">No urgent tasks at the moment</p>
                                </div>
                            <?php else: ?>
                                <div class="priority-list">
                                    <?php foreach ($priority_tasks as $task): ?>
                                        <div class="priority-item">
                                            <div class="priority-status status-<?= $task['current_status'] ?>">
                                                <i class="fas <?= $status_icons[$task['current_status']] ?>"></i>
                                            </div>
                                            <div class="priority-info">
                                                <h6><?= htmlspecialchars($task['tracking_number']) ?></h6>
                                                <p class="mb-1">
                                                    <i class="fas fa-location-dot me-1"></i>
                                                    <?= htmlspecialchars($task['sender_city']) ?> → <?= htmlspecialchars($task['receiver_city']) ?>
                                                </p>
                                                <small class="text-muted">
                                                    <i class="fas fa-user me-1"></i><?= htmlspecialchars($task['receiver_name']) ?>
                                                </small>
                                            </div>
                                            <!-- <div class="priority-actions">
                                                <button class="btn btn-sm btn-primary" onclick="updateStatus('<?= $task['courier_id'] ?>', '<?= $task['tracking_number'] ?>')">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <a href="courier-details.php?id=<?= $task['courier_id'] ?>" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </div> -->
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="col-lg-7 mb-4">
                    <div class="glass-card">
                        <div class="card-header">
                            <h4><i class="fas fa-bolt me-2"></i>Quick Actions</h4>
                            <p class="text-muted mb-0">Common tasks and shortcuts</p>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <a href="my-couriers.php?status=pending" class="action-card">
                                        <div class="action-icon action-icon-warning">
                                            <i class="fas fa-clock"></i>
                                        </div>
                                        <div class="action-content">
                                            <h6>Pending Pickups</h6>
                                            <p class="text-muted mb-0"><?= $stats['pending_pickup'] ?> couriers waiting</p>
                                        </div>
                                        <i class="fas fa-arrow-right action-arrow"></i>
                                    </a>
                                </div>
                                
                                <div class="col-md-6">
                                    <a href="my-couriers.php?status=in_transit" class="action-card">
                                        <div class="action-icon action-icon-primary">
                                            <i class="fas fa-truck-fast"></i>
                                        </div>
                                        <div class="action-content">
                                            <h6>In Transit</h6>
                                            <p class="text-muted mb-0"><?= $stats['active_deliveries'] ?> active deliveries</p>
                                        </div>
                                        <i class="fas fa-arrow-right action-arrow"></i>
                                    </a>
                                </div>
                                
                                <!-- <div class="col-md-6">
                                    <a href="scan-tracking.php" class="action-card">
                                        <div class="action-icon action-icon-info">
                                            <i class="fas fa-qrcode"></i>
                                        </div>
                                        <div class="action-content">
                                            <h6>Scan Tracking</h6>
                                            <p class="text-muted mb-0">Quick update via QR</p>
                                        </div>
                                        <i class="fas fa-arrow-right action-arrow"></i>
                                    </a>
                                </div> -->
                                
                                <div class="col-md-6">
                                    <a href="../track.php" class="action-card">
                                        <div class="action-icon action-icon-success">
                                            <i class="fas fa-search-location"></i>
                                        </div>
                                        <div class="action-content">
                                            <h6>Track Courier</h6>
                                            <p class="text-muted mb-0">Search by tracking #</p>
                                        </div>
                                        <i class="fas fa-arrow-right action-arrow"></i>
                                    </a>
                                </div>
                                
                                <div class="col-md-6">
                                    <a href="profile.php" class="action-card">
                                        <div class="action-icon action-icon-secondary">
                                            <i class="fas fa-user-circle"></i>
                                        </div>
                                        <div class="action-content">
                                            <h6>My Profile</h6>
                                            <p class="text-muted mb-0">Update information</p>
                                        </div>
                                        <i class="fas fa-arrow-right action-arrow"></i>
                                    </a>
                                </div>
                                
                                <!-- <div class="col-md-6">
                                    <a href="performance.php" class="action-card">
                                        <div class="action-icon action-icon-danger">
                                            <i class="fas fa-chart-line"></i>
                                        </div>
                                        <div class="action-content">
                                            <h6>Performance</h6>
                                            <p class="text-muted mb-0">View statistics</p>
                                        </div>
                                        <i class="fas fa-arrow-right action-arrow"></i>
                                    </a>
                                </div> -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Assigned Couriers -->
            <div class="row">
                <div class="col-12">
                    <div class="glass-card custom-div">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <div>
                                <h4><i class="fas fa-box-open me-2"></i>Recent Assigned Couriers</h4>
                                <p class="text-muted mb-0">Latest deliveries assigned to you</p>
                            </div>
                            <a href="my-couriers.php" class="btn btn-sm btn-primary">
                                View All <i class="fas fa-arrow-right ms-2"></i>
                            </a>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($assigned_couriers)): ?>
                                <div class="empty-state py-5">
                                    <i class="fas fa-box-open"></i>
                                    <h5>No Couriers Assigned Yet</h5>
                                    <p class="text-muted">Your assigned deliveries will appear here</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table courier-table">
                                        <thead>
                                            <tr>
                                                <th>Tracking #</th>
                                                <th>Customer</th>
                                                <th>Route</th>
                                                <th>Service</th>
                                                <th>Status</th>
                                                <th>Booked</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($assigned_couriers as $courier): ?>
                                                <tr>
                                                    <td>
                                                        <span class="tracking-number" onclick="copyToClipboard('<?= $courier['tracking_number'] ?>')" title="Click to copy">
                                                            <?= htmlspecialchars($courier['tracking_number']) ?>
                                                            <i class="fas fa-copy ms-1"></i>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div>
                                                            <strong><?= htmlspecialchars($courier['customer_name'] ?? 'N/A') ?></strong><br>
                                                            <small class="text-muted">
                                                                <i class="fas fa-phone me-1"></i><?= htmlspecialchars($courier['customer_phone'] ?? 'N/A') ?>
                                                            </small>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <span class="route-info">
                                                            <i class="fas fa-location-dot text-primary me-1"></i><?= htmlspecialchars($courier['sender_city']) ?>
                                                            <i class="fas fa-arrow-right mx-2"></i>
                                                            <i class="fas fa-location-dot text-success me-1"></i><?= htmlspecialchars($courier['receiver_city']) ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-info">
                                                            <?= htmlspecialchars($courier['service_name']) ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-<?= $status_colors[$courier['current_status']] ?>">
                                                            <i class="fas <?= $status_icons[$courier['current_status']] ?> me-1"></i>
                                                            <?= ucwords(str_replace('_', ' ', $courier['current_status'])) ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <small class="text-muted">
                                                            <?= date('M d, Y', strtotime($courier['booking_date'])) ?>
                                                        </small>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group btn-group-sm">
                                                            <!-- <button class="btn btn-outline-primary" onclick="updateStatus('<?= $courier['courier_id'] ?>', '<?= $courier['tracking_number'] ?>')" title="Update Status">
                                                                <i class="fas fa-edit"></i>
                                                            </button> -->
                                                            <a href="courier-details.php?id=<?= $courier['courier_id'] ?>" class="btn btn-outline-info" title="View Details">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                            <a href="../track.php?tracking=<?= $courier['tracking_number'] ?>" class="btn btn-outline-success" title="Track">
                                                                <i class="fas fa-location-arrow"></i>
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
            </div>
            
        </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    
    <!-- Include NLP Chat Widget -->
    <?php include '../includes/nlp-chat-widget.php'; ?>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script src="../assets/js/agent-dashboard.js"></script>
</body>
</html>
