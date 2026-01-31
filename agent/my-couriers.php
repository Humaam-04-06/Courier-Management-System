<?php
/**
 * Agent My Couriers Page
 * View and manage all assigned couriers
 * Features: DataTables, filters, export, status updates
 */

session_start();
require_once '../includes/db.php';
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Check if user is logged in and is an agent
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'agent') {
    header('Location: ../login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$agent_name = $_SESSION['full_name'];
$agent_email = $_SESSION['email'];

// Get agent details and get the actual agent_id
$agent_query = "SELECT u.*, a.agent_id, a.employee_code, a.city_id, c.city_name 
                FROM users u 
                LEFT JOIN agents a ON u.user_id = a.user_id 
                LEFT JOIN cities c ON a.city_id = c.city_id 
                WHERE u.user_id = :user_id";
$stmt = $pdo->prepare($agent_query);
$stmt->execute(['user_id' => $user_id]);
$agent = $stmt->fetch(PDO::FETCH_ASSOC);
$agent_id = $agent['agent_id']; // This is the actual agent_id we need
$employee_code = $agent['employee_code'] ?? 'N/A';

// Check if agent profile exists
if (!$agent_id) {
    die("Agent profile not found. Please contact administrator.");
}

// Get filter parameters
$status_filter = $_GET['status'] ?? 'all';
$search_query = $_GET['search'] ?? '';

// Build WHERE clause for filters
$where_conditions = ["c.assigned_agent_id = :agent_id"];
$params = ['agent_id' => $agent_id];

if ($status_filter !== 'all') {
    $where_conditions[] = "c.current_status = :status";
    $params['status'] = $status_filter;
}

if (!empty($search_query)) {
    $where_conditions[] = "(c.tracking_number LIKE :search OR c.receiver_name LIKE :search OR c.receiver_phone LIKE :search)";
    $params['search'] = "%{$search_query}%";
}

$where_clause = implode(' AND ', $where_conditions);

// Get statistics
$stats_query = "SELECT 
                    COUNT(*) as total_assigned,
                    SUM(CASE WHEN c.current_status IN ('picked_up', 'in_transit', 'out_for_delivery') THEN 1 ELSE 0 END) as active,
                    SUM(CASE WHEN c.current_status = 'delivered' AND DATE(c.actual_delivery) = CURDATE() THEN 1 ELSE 0 END) as completed_today,
                    SUM(CASE WHEN c.current_status = 'pending' THEN 1 ELSE 0 END) as pending
                FROM couriers c
                WHERE c.assigned_agent_id = :agent_id";
$stmt = $pdo->prepare($stats_query);
$stmt->execute(['agent_id' => $agent_id]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get all assigned couriers
$couriers_query = "SELECT c.*, 
                    sender_city.city_name as sender_city_name,
                    receiver_city.city_name as receiver_city_name,
                    s.service_name,
                    ct.location as last_location,
                    ct.created_at as last_update
                   FROM couriers c
                   LEFT JOIN cities sender_city ON c.sender_city_id = sender_city.city_id
                   LEFT JOIN cities receiver_city ON c.receiver_city_id = receiver_city.city_id
                   LEFT JOIN services s ON c.service_id = s.service_id
                   LEFT JOIN (
                       SELECT courier_id, location, created_at 
                       FROM courier_tracking 
                       WHERE (courier_id, created_at) IN (
                           SELECT courier_id, MAX(created_at) 
                           FROM courier_tracking 
                           GROUP BY courier_id
                       )
                   ) ct ON c.courier_id = ct.courier_id
                   WHERE {$where_clause}
                   ORDER BY c.booking_date DESC";
$stmt = $pdo->prepare($couriers_query);
$stmt->execute($params);
$couriers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="my_couriers_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Tracking Number', 'Sender', 'Receiver', 'From', 'To', 'Status', 'Service', 'Weight', 'Price', 'Booking Date']);
    
    foreach ($couriers as $courier) {
        fputcsv($output, [
            $courier['tracking_number'],
            $courier['sender_name'],
            $courier['receiver_name'],
            $courier['sender_city_name'],
            $courier['receiver_city_name'],
            ucfirst(str_replace('_', ' ', $courier['current_status'])),
            $courier['service_name'],
            $courier['weight'] . ' kg',
            'PKR ' . number_format($courier['total_amount'], 2),
            date('d M Y', strtotime($courier['booking_date']))
        ]);
    }
    
    fclose($output);
    exit;
}

$page_title = "My Couriers";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Agent Portal</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/glassmorphism.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>navbar.css">
    <link rel="stylesheet" href="../assets/css/dashboard-layout.css">
    <link rel="stylesheet" href="../assets/css/footer.css">
    <link rel="stylesheet" href="../assets/css/agent-couriers.css">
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
        <div class="container-fluid my-couriers-page">
        <!-- Page Header -->
        <div class="page-header">
            <div class="header-content">
                <div class="header-left">
                    <h1><i class="fas fa-box-open me-2"></i><?php echo $page_title; ?></h1>
                    <p class="text-muted mb-0">View and manage your assigned deliveries</p>
                </div>
                <div class="header-right">
                    <span class="employee-badge">
                        <i class="fas fa-id-badge me-2"></i><?php echo htmlspecialchars($employee_code); ?>
                    </span>
                    <a href="dashboard.php" class="btn btn-outline-primary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                    </a>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row stats-cards mb-4">
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="stat-card glass-card" data-aos="fade-up">
                    <div class="stat-icon total">
                        <i class="fas fa-box-open"></i>
                    </div>
                    <div class="stat-details">
                        <h3 class="stat-number" data-target="<?php echo $stats['total_assigned']; ?>">0</h3>
                        <p class="stat-label">Total Assigned</p>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6 mb-3">
                <div class="stat-card glass-card" data-aos="fade-up" data-aos-delay="100">
                    <div class="stat-icon active">
                        <i class="fas fa-truck-fast"></i>
                    </div>
                    <div class="stat-details">
                        <h3 class="stat-number" data-target="<?php echo $stats['active']; ?>">0</h3>
                        <p class="stat-label">Active Deliveries</p>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6 mb-3">
                <div class="stat-card glass-card" data-aos="fade-up" data-aos-delay="200">
                    <div class="stat-icon completed">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-details">
                        <h3 class="stat-number" data-target="<?php echo $stats['completed_today']; ?>">0</h3>
                        <p class="stat-label">Completed Today</p>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6 mb-3">
                <div class="stat-card glass-card" data-aos="fade-up" data-aos-delay="300">
                    <div class="stat-icon pending">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-details">
                        <h3 class="stat-number" data-target="<?php echo $stats['pending']; ?>">0</h3>
                        <p class="stat-label">Pending Pickups</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters and Actions -->
        <div class="couriers-container glass-card">
            <div class="couriers-header">
                <div class="filters-section">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchInput" placeholder="Search tracking, receiver name, phone..." value="<?php echo htmlspecialchars($search_query); ?>">
                    </div>

                    <div class="filter-dropdown">
                        <select id="statusFilter" class="form-select">
                            <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Status</option>
                            <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="picked_up" <?php echo $status_filter === 'picked_up' ? 'selected' : ''; ?>>Picked Up</option>
                            <option value="in_transit" <?php echo $status_filter === 'in_transit' ? 'selected' : ''; ?>>In Transit</option>
                            <option value="out_for_delivery" <?php echo $status_filter === 'out_for_delivery' ? 'selected' : ''; ?>>Out for Delivery</option>
                            <option value="delivered" <?php echo $status_filter === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                            <option value="failed" <?php echo $status_filter === 'failed' ? 'selected' : ''; ?>>Failed</option>
                        </select>
                    </div>
                </div>

                <div class="actions-section">
                    <button id="refreshBtn" class="btn btn-outline-primary" title="Refresh (Ctrl+R)">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                    <button id="exportBtn" class="btn btn-primary" title="Export CSV (Ctrl+E)">
                        <i class="fas fa-download me-2"></i>Export
                    </button>
                </div>
            </div>

            <!-- Couriers Table -->
            <div class="table-responsive">
                <table id="couriersTable" class="table table-hover">
                    <thead>
                        <tr>
                            <th>Tracking #</th>
                            <th>Sender</th>
                            <th>Receiver</th>
                            <th>Route</th>
                            <th>Service</th>
                            <th>Weight</th>
                            <th>Status</th>
                            <th>Booking Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($couriers)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-5">
                                    <div class="empty-state">
                                        <i class="fas fa-box-open fa-4x text-muted mb-3"></i>
                                        <h4>No Couriers Assigned</h4>
                                        <p class="text-muted">You don't have any assigned couriers yet.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($couriers as $courier): ?>
                                <tr>
                                    <td>
                                        <span class="tracking-number" data-tracking="<?php echo htmlspecialchars($courier['tracking_number']); ?>" title="Click to copy">
                                            <?php echo htmlspecialchars($courier['tracking_number']); ?>
                                            <i class="fas fa-copy ms-1"></i>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="user-info">
                                            <strong><?php echo htmlspecialchars($courier['sender_name']); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($courier['sender_phone']); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="user-info">
                                            <strong><?php echo htmlspecialchars($courier['receiver_name']); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($courier['receiver_phone']); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="route-info">
                                            <span class="city-badge from"><?php echo htmlspecialchars($courier['sender_city_name']); ?></span>
                                            <i class="fas fa-arrow-right mx-1"></i>
                                            <span class="city-badge to"><?php echo htmlspecialchars($courier['receiver_city_name']); ?></span>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($courier['service_name']); ?></td>
                                    <td><?php echo htmlspecialchars($courier['weight']); ?> kg</td>
                                    <td>
                                        <?php
                                        $status = $courier['current_status'];
                                        $status_classes = [
                                            'pending' => 'warning',
                                            'picked_up' => 'info',
                                            'in_transit' => 'primary',
                                            'out_for_delivery' => 'success',
                                            'delivered' => 'success',
                                            'cancelled' => 'danger',
                                            'returned' => 'secondary'
                                        ];
                                        $badge_class = $status_classes[$status] ?? 'secondary';
                                        ?>
                                        <span class="badge bg-<?php echo $badge_class; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $status)); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d M Y', strtotime($courier['booking_date'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button type="button" class="btn btn-sm btn-primary view-details-btn" data-courier-id="<?php echo $courier['courier_id']; ?>" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="btn btn-sm btn-success update-status-btn" 
                                                    data-id="<?php echo $courier['courier_id']; ?>" 
                                                    data-tracking="<?php echo htmlspecialchars($courier['tracking_number']); ?>"
                                                    data-status="<?php echo htmlspecialchars($courier['current_status'] ?? ''); ?>"
                                                    title="Update Status">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <!-- <a href="tel:<?php echo htmlspecialchars($courier['receiver_phone']); ?>" class="btn btn-sm btn-info" title="Call Receiver">
                                                <i class="fas fa-phone"></i>
                                            </a> -->
                                            <a href="https://www.google.com/maps/search/?api=1&query=<?php echo urlencode($courier['receiver_address']); ?>" 
                                               target="_blank" class="btn btn-sm btn-warning" title="Navigate">
                                                <i class="fas fa-location-arrow"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Update Status Modal -->
    <div class="modal fade" id="updateStatusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content glass-card">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Update Courier Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="updateStatusForm">
                    <div class="modal-body">
                        <input type="hidden" id="courier_id" name="courier_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Tracking Number</label>
                            <input type="text" id="modal_tracking" class="form-control" readonly>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Current Status</label>
                            <input type="text" id="current_status" class="form-control" readonly>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">New Status <span class="text-danger">*</span></label>
                            <select id="new_status" name="status" class="form-select" required>
                                <option value="">Select Status</option>
                                <option value="picked_up">Picked Up</option>
                                <option value="in_transit">In Transit</option>
                                <option value="out_for_delivery">Out for Delivery</option>
                                <option value="delivered">Delivered</option>
                                <option value="cancelled">Cancelled</option>
                                <option value="returned">Returned</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Location <span class="text-danger">*</span></label>
                            <input type="text" id="location" name="location" class="form-control" placeholder="e.g., Karachi Hub" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Remarks</label>
                            <textarea id="remarks" name="remarks" class="form-control" rows="3" placeholder="Optional remarks..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check me-2"></i>Update Status
                        </button>
                    </div>
                </form>
            </div>
        </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    
    <!-- Custom JS -->
    <script src="../assets/js/agent-couriers.js"></script>
    
    <!-- Include NLP Chat Widget -->
    <?php include '../includes/nlp-chat-widget.php'; ?>
</body>
</html>
