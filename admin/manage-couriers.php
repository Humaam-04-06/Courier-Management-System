<?php
/**
 * Manage Couriers Page - Admin Panel
 * View, Edit, Delete all courier records with advanced filtering
 */

require_once '../includes/db.php';
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/auth-check.php';
require_once '../includes/functions.php';

// Require admin access
requireAdmin();

// Handle delete action
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $courier_id = (int)$_GET['id'];
    
    try {
        // Delete tracking history first (foreign key constraint)
        $stmt = $pdo->prepare("DELETE FROM courier_tracking WHERE courier_id = ?");
        $stmt->execute([$courier_id]);
        
        // Delete courier
        $stmt = $pdo->prepare("DELETE FROM couriers WHERE courier_id = ?");
        $stmt->execute([$courier_id]);
        
        $_SESSION['success_message'] = "Courier deleted successfully!";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error deleting courier: " . $e->getMessage();
    }
    
    header("Location: manage-couriers.php");
    exit();
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search_query = isset($_GET['search']) ? $_GET['search'] : '';

// Build SQL query with filters
$sql = "SELECT 
    c.*,
    receiver_city.city_name as receiver_city_name,
    sender_city.city_name as sender_city_name,
    s.service_name,
    u.full_name as created_by_name
FROM couriers c
LEFT JOIN cities receiver_city ON c.receiver_city_id = receiver_city.city_id
LEFT JOIN cities sender_city ON c.sender_city_id = sender_city.city_id
LEFT JOIN services s ON c.service_id = s.service_id
LEFT JOIN users u ON c.created_by = u.user_id
WHERE 1=1";

$params = [];

if (!empty($status_filter)) {
    $sql .= " AND c.current_status = ?";
    $params[] = $status_filter;
}

if (!empty($search_query)) {
    $sql .= " AND (c.tracking_number LIKE ? OR c.sender_name LIKE ? OR c.receiver_name LIKE ?)";
    $search_param = "%$search_query%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$sql .= " ORDER BY c.booking_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$couriers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics manually for this page
$stats = [];
$stmt = $pdo->query("SELECT COUNT(*) as total FROM couriers");
$stats['total_couriers'] = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM couriers WHERE current_status = 'delivered'");
$stats['delivered_couriers'] = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM couriers WHERE current_status = 'in_transit'");
$stats['in_transit_couriers'] = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM couriers WHERE current_status = 'pending'");
$stats['pending_couriers'] = $stmt->fetch()['total'];

// Get pending approvals count
$stmt = $pdo->query("SELECT COUNT(*) as total FROM couriers WHERE approval_status = 'pending_approval'");
$stats['pending_approvals'] = $stmt->fetch()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Couriers - <?php echo SITE_NAME; ?></title>
    
    <!-- CSS Files -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/glassmorphism.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>navbar.css">
    <link rel="stylesheet" href="../assets/css/dashboard-layout.css">
    <link rel="stylesheet" href="../assets/css/footer.css">
    <link rel="stylesheet" href="../assets/css/manage-couriers.css">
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
        <div class="container-fluid manage-couriers-container">
        <!-- Page Header -->
        <div class="page-header">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="page-title">
                        <i class="fas fa-boxes"></i> Manage Couriers
                    </h1>
                    <p class="page-subtitle">View, search, and manage all courier records</p>
                </div>
                <div class="col-md-6 text-end">
                    <a href="new-courier.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-plus-circle"></i> Create New Courier
                    </a>
                </div>
            </div>
        </div>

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

        <!-- Quick Stats -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stat-card glass-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, rgba(0, 123, 255, 0.2), rgba(30, 144, 255, 0.1));">
                        <i class="fas fa-box-open" style="color: #007BFF;"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_couriers']; ?></h3>
                        <p>Total Couriers</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card glass-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, rgba(40, 167, 69, 0.2), rgba(40, 167, 69, 0.1));">
                        <i class="fas fa-check-circle" style="color: #28a745;"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['delivered_couriers']; ?></h3>
                        <p>Delivered</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card glass-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, rgba(255, 193, 7, 0.2), rgba(255, 193, 7, 0.1));">
                        <i class="fas fa-truck-fast" style="color: #ffc107;"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['in_transit_couriers']; ?></h3>
                        <p>In Transit</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card glass-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, rgba(220, 53, 69, 0.2), rgba(220, 53, 69, 0.1));">
                        <i class="fas fa-clock" style="color: #dc3545;"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['pending_couriers']; ?></h3>
                        <p>Pending</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters Section -->
        <div class="glass-card filters-section mb-4">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">
                        <i class="fas fa-search"></i> Search
                    </label>
                    <input type="text" name="search" class="form-control glass-input" 
                           placeholder="Tracking number, sender, receiver..." 
                           value="<?php echo htmlspecialchars($search_query); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">
                        <i class="fas fa-filter"></i> Status
                    </label>
                    <select name="status" class="form-select glass-input">
                        <option value="">All Statuses</option>
                        <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="picked_up" <?php echo $status_filter === 'picked_up' ? 'selected' : ''; ?>>Picked Up</option>
                        <option value="in_transit" <?php echo $status_filter === 'in_transit' ? 'selected' : ''; ?>>In Transit</option>
                        <option value="out_for_delivery" <?php echo $status_filter === 'out_for_delivery' ? 'selected' : ''; ?>>Out for Delivery</option>
                        <option value="delivered" <?php echo $status_filter === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                        <option value="failed" <?php echo $status_filter === 'failed' ? 'selected' : ''; ?>>Failed</option>
                        <option value="returned" <?php echo $status_filter === 'returned' ? 'selected' : ''; ?>>Returned</option>
                    </select>
                </div>
                <div class="col-md-5 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Filter
                    </button>
                    <a href="manage-couriers.php" class="btn btn-secondary">
                        <i class="fas fa-redo"></i> Reset
                    </a>
                    <button type="button" class="btn btn-success" onclick="exportToExcel()">
                        <i class="fas fa-file-excel"></i> Export
                    </button>
                </div>
            </form>
        </div>

        <!-- Couriers Table -->
        <div class="glass-card table-container">
            <div class="table-responsive">
                <table id="couriersTable" class="table table-hover">
                    <thead>
                        <tr>
                            <th>Tracking #</th>
                            <th>Sender</th>
                            <th>Receiver</th>
                            <th>Route</th>
                            <th>Service</th>
                            <th>Status</th>
                            <th>Amount</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($couriers as $courier): ?>
                        <tr>
                            <td>
                                <strong class="tracking-number"><?php echo $courier['tracking_number']; ?></strong>
                            </td>
                            <td>
                                <div class="user-info">
                                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($courier['sender_name']); ?>
                                </div>
                            </td>
                            <td>
                                <div class="user-info">
                                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($courier['receiver_name']); ?>
                                </div>
                            </td>
                            <td>
                                <div class="route-info">
                                    <i class="fas fa-arrow-right"></i>
                                    <?php echo htmlspecialchars($courier['sender_city_name']); ?> 
                                    → 
                                    <?php echo htmlspecialchars($courier['receiver_city_name']); ?>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-info">
                                    <?php echo htmlspecialchars($courier['service_name']); ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                $status_colors = [
                                    'pending' => 'warning',
                                    'picked_up' => 'info',
                                    'in_transit' => 'primary',
                                    'out_for_delivery' => 'success',
                                    'delivered' => 'success',
                                    'failed' => 'danger',
                                    'returned' => 'secondary'
                                ];
                                $status_color = $status_colors[$courier['current_status']] ?? 'secondary';
                                ?>
                                <span class="badge bg-<?php echo $status_color; ?> status-badge">
                                    <?php echo ucwords(str_replace('_', ' ', $courier['current_status'])); ?>
                                </span>
                            </td>
                            <td>
                                <strong class="amount">PKR <?php echo number_format($courier['total_amount'], 2); ?></strong>
                            </td>
                            <td>
                                <small><?php echo date('d M Y', strtotime($courier['booking_date'])); ?></small>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <!-- <a href="courier-details.php?id=<?php echo $courier['courier_id']; ?>" 
                                       class="btn btn-sm btn-primary" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a> -->
                                    <a href="courier-details.php?id=<?php echo $courier['courier_id']; ?>" 
                                       class="btn btn-sm btn-warning" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <button onclick="deleteCourier(<?php echo $courier['courier_id']; ?>, '<?php echo $courier['tracking_number']; ?>')" 
                                            class="btn btn-sm btn-danger" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="../assets/js/manage-couriers.js"></script>
    
    <!-- Include NLP Chat Widget -->
    <?php include '../includes/nlp-chat-widget.php'; ?>
</body>
</html>
