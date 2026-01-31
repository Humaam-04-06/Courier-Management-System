<?php
/**
 * Admin Dashboard
 * Courier Management System
 * 
 * Main admin dashboard with statistics, charts, and recent activity
 * 100% Dynamic Content from Database
 */

// Include dependencies
require_once '../includes/db.php';
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/auth-check.php';

// Check if user is admin
requireAdmin();

// ============================================
// FETCH DYNAMIC STATISTICS
// ============================================

// 1. Total Couriers Count
$stmt = $pdo->query("SELECT COUNT(*) as total FROM couriers");
$totalCouriers = $stmt->fetch()['total'];

// 2. Delivered Couriers
$stmt = $pdo->query("SELECT COUNT(*) as total FROM couriers WHERE current_status = 'delivered'");
$deliveredCouriers = $stmt->fetch()['total'];

// 3. In Transit Couriers
$stmt = $pdo->query("SELECT COUNT(*) as total FROM couriers WHERE current_status = 'in_transit'");
$inTransitCouriers = $stmt->fetch()['total'];

// 4. Pending Couriers
$stmt = $pdo->query("SELECT COUNT(*) as total FROM couriers WHERE current_status = 'pending'");
$pendingCouriers = $stmt->fetch()['total'];

// 4.5. Pending Approvals (NEW!)
$stmt = $pdo->query("SELECT COUNT(*) as total FROM couriers WHERE approval_status = 'pending_approval'");
$pendingApprovals = $stmt->fetch()['total'];

// 5. Total Revenue
$stmt = $pdo->query("SELECT SUM(total_amount) as revenue FROM couriers WHERE current_status = 'delivered' AND payment_status = 'paid'");
$totalRevenue = $stmt->fetch()['revenue'] ?? 0;

// 6. Today's Bookings
$stmt = $pdo->query("SELECT COUNT(*) as total FROM couriers WHERE DATE(booking_date) = CURDATE()");
$todayBookings = $stmt->fetch()['total'];

// 7. Total Customers
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'customer'");
$totalCustomers = $stmt->fetch()['total'];

// 8. Total Agents
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'agent'");
$totalAgents = $stmt->fetch()['total'];

// ============================================
// STATUS BREAKDOWN FOR CHART
// ============================================
$statusQuery = "
    SELECT 
        current_status as status,
        COUNT(*) as count
    FROM couriers
    GROUP BY current_status
    ORDER BY count DESC
";
$statusResult = $pdo->query($statusQuery);
$statusData = $statusResult->fetchAll(PDO::FETCH_ASSOC);

// Prepare data for Chart.js
$statusLabels = [];
$statusCounts = [];
foreach ($statusData as $row) {
    $statusLabels[] = ucwords(str_replace('_', ' ', $row['status']));
    $statusCounts[] = $row['count'];
}

// ============================================
// REVENUE CHART - Last 7 Days
// ============================================
$revenueQuery = "
    SELECT 
        DATE(booking_date) as date,
        SUM(total_amount) as revenue
    FROM couriers
    WHERE booking_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(booking_date)
    ORDER BY date ASC
";
$revenueResult = $pdo->query($revenueQuery);
$revenueData = $revenueResult->fetchAll(PDO::FETCH_ASSOC);

$revenueDates = [];
$revenueAmounts = [];
foreach ($revenueData as $row) {
    $revenueDates[] = date('d M', strtotime($row['date']));
    $revenueAmounts[] = $row['revenue'];
}

// ============================================
// RECENT COURIERS (Last 10)
// ============================================
$recentQuery = "
    SELECT 
        c.courier_id,
        c.tracking_number,
        c.sender_name,
        c.receiver_name,
        (SELECT city_name FROM cities WHERE city_id = c.receiver_city_id) as receiver_city,
        c.current_status as status,
        c.total_amount as price,
        c.booking_date as created_at,
        u.full_name as agent_name
    FROM couriers c
    LEFT JOIN agents a ON c.assigned_agent_id = a.agent_id
    LEFT JOIN users u ON a.user_id = u.user_id
    ORDER BY c.booking_date DESC
    LIMIT 10
";
$recentCouriers = $pdo->query($recentQuery)->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// TOP CITIES BY DELIVERY COUNT
// ============================================
$topCitiesQuery = "
    SELECT 
        ci.city_name as city,
        COUNT(*) as deliveries
    FROM couriers c
    JOIN cities ci ON c.receiver_city_id = ci.city_id
    WHERE c.current_status = 'delivered'
    GROUP BY ci.city_name
    ORDER BY deliveries DESC
    LIMIT 5
";
$topCities = $pdo->query($topCitiesQuery)->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Admin Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title . ' | ' . SITE_NAME; ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>style.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>glassmorphism.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>navbar.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>dashboard-layout.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>footer.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>dashboard.css">
</head>
<body class="dashboard-layout">
    <!-- Include Public Navbar -->
    <?php include '../includes/navbar.php'; ?>
    
    <!-- Include Sidebar -->
    <?php include '../includes/sidebar.php'; ?>
    
    <!-- Include Header -->
    <?php //include '../includes/dashboard-header.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <div class="dashboard-wrapper">
        <div class="container-fluid">
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-content">
                    <h1 class="page-title">
                        <i class="fas fa-chart-line"></i> Admin Dashboard
                    </h1>
                    <p class="page-subtitle">Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</p>
                </div>
                <div class="header-actions">
                    <a href="new-courier.php" class="btn-action btn-action-primary">
                        <i class="fas fa-plus"></i> New Courier
                    </a>
                    <a href="reports.php" class="btn-action btn-action-secondary">
                        <i class="fas fa-file-pdf"></i> Reports
                    </a>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <!-- Total Couriers -->
                <div class="custom-thing">
                <div class="stat-card glass-card h-100">
                    <div class="stat-icon stat-icon-blue">
                        <i class="fas fa-box-open"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-value" data-count="<?php echo $totalCouriers; ?>">0</h3>
                        <p class="stat-label">Total Couriers</p>
                    </div>
                </div>
                </div>

                <!-- Delivered -->
                <div class="custom-thing">
                <div class="stat-card glass-card h-100">
                    <div class="stat-icon stat-icon-green">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-value" data-count="<?php echo $deliveredCouriers; ?>">0</h3>
                        <p class="stat-label">Delivered</p>
                    </div>
                </div>
                </div>

                <!-- In Transit -->
                <div class="custom-thing">
                <div class="stat-card glass-card h-100">
                    <div class="stat-icon stat-icon-orange">
                        <i class="fas fa-truck-fast"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-value" data-count="<?php echo $inTransitCouriers; ?>">0</h3>
                        <p class="stat-label">In Transit</p>
                    </div>
                </div>
                </div>

                <!-- Pending -->
                <div class="custom-thing">
                <div class="stat-card glass-card h-100">
                    <div class="stat-icon stat-icon-yellow">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-value" data-count="<?php echo $pendingCouriers; ?>">0</h3>
                        <p class="stat-label">Pending</p>
                    </div>
                </div>
                </div>

                <!-- Total Revenue -->
                <div class="custom-thing">
                <div class="stat-card glass-card h-100">
                    <div class="stat-icon stat-icon-purple">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-value">Rs. <span data-count="<?php echo number_format($totalRevenue, 0); ?>">0</span></h3>
                        <p class="stat-label">Total Revenue</p>
                    </div>
                </div>
                </div>

                <!-- Today's Bookings -->
                <div class="custom-thing">
                <div class="stat-card glass-card h-100">
                    <div class="stat-icon stat-icon-cyan">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-value" data-count="<?php echo $todayBookings; ?>">0</h3>
                        <p class="stat-label">Today's Bookings</p>
                    </div>
                </div>
                </div>

                <!-- Pending Approvals -->
                <div class="custom-thing">
                <div class="stat-card glass-card h-100">
                    <div class="stat-icon stat-icon-red">
                        <i class="fas fa-gavel"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-value" data-count="<?php echo $pendingApprovals; ?>">0</h3>
                        <p class="stat-label">Pending Approvals</p>
                        <?php if ($pendingApprovals > 0): ?>
                            <a href="approve-couriers.php" class="btn btn-sm btn-warning mt-2">
                                <i class="fas fa-exclamation-circle"></i> Review Now
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                </div>

                <!-- Total Customers -->
                <div class="custom-thing">
                <div class="stat-card glass-card h-100">
                    <div class="stat-icon stat-icon-pink">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-value" data-count="<?php echo $totalCustomers; ?>">0</h3>
                        <p class="stat-label">Total Customers</p>
                    </div>
                </div>
                </div>

                <!-- Total Agents -->
                <div class="custom-thing">
                <div class="stat-card glass-card h-100">
                    <div class="stat-icon stat-icon-teal">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-value" data-count="<?php echo $totalAgents; ?>">0</h3>
                        <p class="stat-label">Total Agents</p>
                    </div>
                </div>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="row g-3 g-md-4 mb-4 custom-margin-1">
                <!-- Revenue Chart -->
                <div class="col-12 col-lg-6">
                <div class="chart-card glass-card h-100">
                    <div class="chart-header">
                        <h3 class="chart-title">
                            <i class="fas fa-chart-area"></i> Revenue Trend (Last 7 Days)
                        </h3>
                    </div>
                    <div class="chart-body">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>
                </div>

                <!-- Status Breakdown Chart -->
                <div class="col-12 col-lg-6">
                <div class="chart-card glass-card h-100">
                    <div class="chart-header">
                        <h3 class="chart-title">
                            <i class="fas fa-chart-pie"></i> Courier Status Breakdown
                        </h3>
                    </div>
                    <div class="chart-body">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>
                </div>
            </div>

            <!-- Recent Couriers Table -->
            <div class="table-card glass-card">
                <div class="table-header">
                    <h3 class="table-title">
                        <i class="fas fa-list"></i> Recent Couriers
                    </h3>
                    <a href="manage-couriers.php" class="btn-link">View All <i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="table-responsive">
                    <table class="table-modern">
                        <thead>
                            <tr>
                                <th>Tracking #</th>
                                <th class="d-none d-md-table-cell">Sender</th>
                                <th>Receiver</th>
                                <th class="d-none d-lg-table-cell">Destination</th>
                                <th>Status</th>
                                <th class="d-none d-lg-table-cell">Price</th>
                                <th class="d-none d-xl-table-cell">Agent</th>
                                <th class="d-none d-md-table-cell">Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentCouriers as $courier): ?>
                            <tr>
                                <td>
                                    <span class="tracking-number"><?php echo htmlspecialchars($courier['tracking_number']); ?></span>
                                </td>
                                <td><?php echo htmlspecialchars($courier['sender_name']); ?></td>
                                <td><?php echo htmlspecialchars($courier['receiver_name']); ?></td>
                                <td><?php echo htmlspecialchars($courier['receiver_city']); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $courier['status']; ?>">
                                        <?php echo ucwords(str_replace('_', ' ', $courier['status'])); ?>
                                    </span>
                                </td>
                                <td class="price-cell">Rs. <?php echo number_format($courier['price'], 2); ?></td>
                                <td><?php echo htmlspecialchars($courier['agent_name'] ?? 'N/A'); ?></td>
                                <td><?php echo date('d M, Y', strtotime($courier['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <!-- <a href="courier-details.php?id=<?php echo $courier['courier_id']; ?>" 
                                           class="btn-action-sm btn-action-view" 
                                           title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a> -->
                                        <a href="courier-details.php?id=<?php echo $courier['courier_id']; ?>" 
                                           class="btn-action-sm btn-action-edit" 
                                           title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Top Cities -->
            <div class="cities-card glass-card">
                <div class="cities-header">
                    <h3 class="cities-title">
                        <i class="fas fa-city"></i> Top Delivery Cities
                    </h3>
                </div>
                <div class="cities-list">
                    <?php foreach ($topCities as $index => $city): ?>
                    <div class="city-item">
                        <div class="city-rank">#<?php echo $index + 1; ?></div>
                        <div class="city-info">
                            <p class="city-name"><?php echo htmlspecialchars($city['city']); ?></p>
                            <div class="city-progress">
                                <div class="progress-bar" style="width: <?php echo ($city['deliveries'] / $topCities[0]['deliveries']) * 100; ?>%"></div>
                            </div>
                        </div>
                        <div class="city-count"><?php echo $city['deliveries']; ?> deliveries</div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    </div>

    <!-- Include Footer -->
    <?php include '../includes/footer.php'; ?>
    
    <!-- Include NLP Chat Widget -->
    <?php include '../includes/nlp-chat-widget.php'; ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom Dashboard JS -->
    <script>
        // Pass PHP data to JavaScript
        const revenueData = {
            labels: <?php echo json_encode($revenueDates); ?>,
            amounts: <?php echo json_encode($revenueAmounts); ?>
        };
        
        const statusData = {
            labels: <?php echo json_encode($statusLabels); ?>,
            counts: <?php echo json_encode($statusCounts); ?>
        };
    </script>
    <script src="<?php echo JS_URL; ?>admin-dashboard.js"></script>
</body>
</html>
