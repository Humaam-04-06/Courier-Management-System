<?php
/**
 * Customer My Bookings
 * View all customer courier bookings with filters and search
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

// Get all bookings for this customer (including approval status)
$stmt = $pdo->prepare("
    SELECT 
        c.*,
        s.service_name, s.icon as service_icon,
        from_city.city_name as sender_city,
        to_city.city_name as receiver_city
    FROM couriers c
    LEFT JOIN services s ON c.service_id = s.service_id
    LEFT JOIN cities from_city ON c.sender_city_id = from_city.city_id
    LEFT JOIN cities to_city ON c.receiver_city_id = to_city.city_id
    WHERE c.customer_id = ?
    ORDER BY c.booking_date DESC
");
$stmt->execute([$customer_id]);
$bookings = $stmt->fetchAll();

// Get statistics
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM couriers WHERE customer_id = ?");
$stmt->execute([$customer_id]);
$total_bookings = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM couriers WHERE customer_id = ? AND current_status = 'pending'");
$stmt->execute([$customer_id]);
$pending = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM couriers WHERE customer_id = ? AND current_status IN ('in_transit', 'out_for_delivery')");
$stmt->execute([$customer_id]);
$active = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM couriers WHERE customer_id = ? AND current_status = 'delivered'");
$stmt->execute([$customer_id]);
$delivered = $stmt->fetch()['total'];

$page_title = "My Bookings";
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
    
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/glassmorphism.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>navbar.css">
    <link rel="stylesheet" href="../assets/css/dashboard-layout.css">
    <link rel="stylesheet" href="../assets/css/footer.css">
    <link rel="stylesheet" href="../assets/css/my-bookings.css">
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
        <!-- My Bookings Content -->
        <div class="bookings-wrapper">
        <div class="container-fluid">
            
            <!-- Page Header -->
            <div class="page-header">
                <div class="d-flex justify-content-between align-items-center flex-wrap">
                    <div>
                        <h1 class="page-title">
                            <i class="fas fa-list-ul me-3"></i>My Bookings
                        </h1>
                        <p class="page-subtitle">View and manage all your courier shipments</p>
                    </div>
                    <a href="book-courier.php" class="btn btn-primary pulse-btn">
                        <i class="fas fa-plus me-2"></i>Book New Courier
                    </a>
                </div>
            </div>
            
            <!-- Statistics Cards -->
            <div class="row stats-row">
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="glass-card stat-card stat-primary">
                        <div class="stat-icon">
                            <i class="fas fa-boxes-stacked"></i>
                        </div>
                        <div class="stat-content">
                            <h2 class="stat-number" data-count="<?= $total_bookings ?>"><?= $total_bookings ?></h2>
                            <p class="stat-label">Total Bookings</p>
                        </div>
                        <div class="stat-footer">
                            <i class="fas fa-chart-line me-1"></i>All time shipments
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="glass-card stat-card stat-warning">
                        <div class="stat-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-content">
                            <h2 class="stat-number" data-count="<?= $pending ?>"><?= $pending ?></h2>
                            <p class="stat-label">Pending</p>
                        </div>
                        <div class="stat-footer">
                            <i class="fas fa-hourglass-half me-1"></i>Awaiting pickup
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="glass-card stat-card stat-info">
                        <div class="stat-icon">
                            <i class="fas fa-truck-fast"></i>
                        </div>
                        <div class="stat-content">
                            <h2 class="stat-number" data-count="<?= $active ?>"><?= $active ?></h2>
                            <p class="stat-label">Active</p>
                        </div>
                        <div class="stat-footer">
                            <i class="fas fa-location-dot me-1"></i>In transit
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="glass-card stat-card stat-success">
                        <div class="stat-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-content">
                            <h2 class="stat-number" data-count="<?= $delivered ?>"><?= $delivered ?></h2>
                            <p class="stat-label">Delivered</p>
                        </div>
                        <div class="stat-footer">
                            <i class="fas fa-calendar-check me-1"></i>Successfully completed
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Bookings Table Card -->
            <div class="glass-card table-card">
                <div class="card-header-custom">
                    <h4 class="card-title-custom">
                        <i class="fas fa-table me-2"></i>All Bookings
                    </h4>
                    <div class="header-actions">
                        <button class="btn btn-sm btn-outline-primary me-2" id="refreshBtn">
                            <i class="fas fa-sync-alt me-1"></i>Refresh
                        </button>
                        <button class="btn btn-sm btn-outline-secondary" id="exportBtn">
                            <i class="fas fa-download me-1"></i>Export
                        </button>
                    </div>
                </div>
                
                <div class="card-body-custom">
                    <?php if (empty($bookings)): ?>
                        <!-- Empty State -->
                        <div class="empty-state">
                            <i class="fas fa-inbox fa-5x mb-3"></i>
                            <h5>No Bookings Yet</h5>
                            <p>You haven't made any courier bookings. Start by booking your first shipment!</p>
                            <a href="book-courier.php" class="btn btn-primary mt-3">
                                <i class="fas fa-plus me-2"></i>Book Your First Courier
                            </a>
                        </div>
                    <?php else: ?>
                        <!-- DataTable -->
                        <div class="table-responsive">
                            <table id="bookingsTable" class="table table-hover booking-table">
                                <thead>
                                    <tr>
                                        <th>Tracking #</th>
                                        <th>Route</th>
                                        <th>Service</th>
                                        <th>Weight</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bookings as $booking): ?>
                                    <tr>
                                        <td>
                                            <span class="tracking-badge" onclick="copyTracking('<?= $booking['tracking_number'] ?>')" title="Click to copy">
                                                <i class="fas fa-barcode me-1"></i>
                                                <?= htmlspecialchars($booking['tracking_number']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="route-info">
                                                <strong><?= htmlspecialchars($booking['sender_city']) ?></strong>
                                                <i class="fas fa-arrow-right mx-2 text-primary"></i>
                                                <strong><?= htmlspecialchars($booking['receiver_city']) ?></strong>
                                                <br>
                                                <small class="text-muted"><?= htmlspecialchars($booking['receiver_name']) ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="service-badge">
                                                <i class="fas fa-<?= htmlspecialchars($booking['service_icon']) ?> me-1"></i>
                                                <?= htmlspecialchars($booking['service_name']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <strong><?= number_format($booking['weight'], 1) ?></strong> KG
                                        </td>
                                        <td>
                                            <strong class="text-primary">PKR <?= number_format($booking['total_amount'], 0) ?></strong>
                                            <br>
                                            <small class="text-muted"><?= ucfirst($booking['payment_method']) ?></small>
                                        </td>
                                        <td>
                                            <?php
                                            // Approval Status Badge
                                            $approvalStatus = $booking['approval_status'] ?? 'approved';
                                            if ($approvalStatus === 'pending_approval') {
                                                echo '<span class="badge bg-warning mb-2 d-block"><i class="fas fa-hourglass-half"></i> Awaiting Approval</span>';
                                            } else if ($approvalStatus === 'rejected') {
                                                echo '<span class="badge bg-danger mb-2 d-block"><i class="fas fa-times-circle"></i> Rejected</span>';
                                            }
                                            
                                            // Delivery Status Badge
                                            $status = $booking['current_status'];
                                            $statusClass = '';
                                            $statusIcon = '';
                                            
                                            switch($status) {
                                                case 'pending':
                                                    $statusClass = 'warning';
                                                    $statusIcon = 'clock';
                                                    break;
                                                case 'picked_up':
                                                    $statusClass = 'info';
                                                    $statusIcon = 'box';
                                                    break;
                                                case 'in_transit':
                                                    $statusClass = 'primary';
                                                    $statusIcon = 'truck-fast';
                                                    break;
                                                case 'out_for_delivery':
                                                    $statusClass = 'info';
                                                    $statusIcon = 'truck';
                                                    break;
                                                case 'delivered':
                                                    $statusClass = 'success';
                                                    $statusIcon = 'check-circle';
                                                    break;
                                                case 'cancelled':
                                                    $statusClass = 'danger';
                                                    $statusIcon = 'times-circle';
                                                    break;
                                                default:
                                                    $statusClass = 'secondary';
                                                    $statusIcon = 'question-circle';
                                            }
                                            ?>
                                            <span class="badge bg-<?= $statusClass ?> status-badge">
                                                <i class="fas fa-<?= $statusIcon ?> me-1"></i>
                                                <?= ucfirst(str_replace('_', ' ', $status)) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="date-info">
                                                <strong><?= date('d M Y', strtotime($booking['booking_date'])) ?></strong>
                                                <br>
                                                <small class="text-muted"><?= date('h:i A', strtotime($booking['booking_date'])) ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="invoice.php?id=<?= $booking['courier_id'] ?>" 
                                                   class="btn btn-sm btn-success" title="View Invoice">
                                                    <i class="fas fa-file-invoice"></i>
                                                </a>
                                                <a href="../track.php?tracking=<?= $booking['tracking_number'] ?>" 
                                                   class="btn btn-sm btn-primary" title="Track Shipment">
                                                    <i class="fas fa-location-dot"></i>
                                                </a>
                                                <!-- <button class="btn btn-sm btn-outline-secondary" 
                                                        onclick="viewDetails('<?= $booking['courier_id'] ?>')" 
                                                        title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </button> -->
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
    
    <?php include '../includes/footer.php'; ?>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>
    
    <!-- Custom JS -->
    <script src="../assets/js/my-bookings.js"></script>
    
    <!-- Include NLP Chat Widget -->
    <?php include '../includes/nlp-chat-widget.php'; ?>
    
</body>
</html>
