<?php
/**
 * NLP Analytics Dashboard
 * Admin page for analyzing NLP assistant usage and performance
 */

require_once '../includes/db.php';
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/auth-check.php';

// Check if user is admin
requireAdmin();

// Get analytics data
try {
    // Overall statistics
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_conversations,
            COUNT(DISTINCT user_id) as unique_users,
            AVG(confidence) as avg_confidence,
            COUNT(CASE WHEN is_response = 0 THEN 1 END) as user_queries,
            COUNT(CASE WHEN is_response = 1 THEN 1 END) as assistant_responses
        FROM nlp_conversations
    ");
    $overallStats = $stmt->fetch();
    
    // Role-based statistics
    $stmt = $pdo->query("
        SELECT 
            user_role,
            COUNT(*) as conversations,
            COUNT(DISTINCT user_id) as unique_users,
            AVG(confidence) as avg_confidence
        FROM nlp_conversations 
        GROUP BY user_role
        ORDER BY conversations DESC
    ");
    $roleStats = $stmt->fetchAll();
    
    // Intent analysis
    $stmt = $pdo->query("
        SELECT 
            intent,
            COUNT(*) as frequency,
            AVG(confidence) as avg_confidence,
            user_role
        FROM nlp_conversations 
        WHERE intent IS NOT NULL
        GROUP BY intent, user_role
        ORDER BY frequency DESC
        LIMIT 20
    ");
    $intentStats = $stmt->fetchAll();
    
    // Recent conversations
    $stmt = $pdo->query("
        SELECT 
            nc.*,
            u.full_name,
            u.role
        FROM nlp_conversations nc
        JOIN users u ON nc.user_id = u.user_id
        ORDER BY nc.created_at DESC
        LIMIT 50
    ");
    $recentConversations = $stmt->fetchAll();
    
    // Daily conversation trends (last 30 days)
    $stmt = $pdo->query("
        SELECT 
            DATE(created_at) as date,
            COUNT(*) as conversations,
            COUNT(DISTINCT user_id) as unique_users
        FROM nlp_conversations 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date DESC
    ");
    $dailyTrends = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = "Error loading analytics data: " . $e->getMessage();
}

$pageTitle = "NLP Analytics - " . SITE_NAME;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>style.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>glassmorphism.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>dashboard-layout.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>reports.css">
</head>
<body class="dashboard-layout">
    
    <!-- Include Sidebar -->
    <?php include '../includes/sidebar.php'; ?>
    
    <!-- Include Dashboard Header -->
    <?php include '../includes/dashboard-header.php'; ?>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid">
            
            <!-- Page Header -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="glass-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h1 class="h3 mb-1">🤖 NLP Assistant Analytics</h1>
                                <p class="text-muted mb-0">Monitor AI assistant usage and performance</p>
                            </div>
                            <div class="d-flex gap-2">
                                <button class="btn btn-outline-primary" onclick="refreshAnalytics()">
                                    <i class="fas fa-sync-alt"></i> Refresh
                                </button>
                                <button class="btn btn-primary" onclick="exportAnalytics()">
                                    <i class="fas fa-download"></i> Export
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                </div>
            <?php else: ?>
            
            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="glass-card text-center">
                        <div class="stat-icon">💬</div>
                        <h3 class="stat-number"><?php echo number_format($overallStats['total_conversations']); ?></h3>
                        <p class="stat-label">Total Conversations</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="glass-card text-center">
                        <div class="stat-icon">👥</div>
                        <h3 class="stat-number"><?php echo number_format($overallStats['unique_users']); ?></h3>
                        <p class="stat-label">Unique Users</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="glass-card text-center">
                        <div class="stat-icon">🎯</div>
                        <h3 class="stat-number"><?php echo number_format($overallStats['avg_confidence'], 2); ?>%</h3>
                        <p class="stat-label">Avg Confidence</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="glass-card text-center">
                        <div class="stat-icon">❓</div>
                        <h3 class="stat-number"><?php echo number_format($overallStats['user_queries']); ?></h3>
                        <p class="stat-label">User Queries</p>
                    </div>
                </div>
            </div>
            
            <!-- Charts Row -->
            <div class="row mb-4">
                <div class="col-md-8">
                    <div class="glass-card">
                        <h5 class="card-title">📈 Daily Conversation Trends</h5>
                        <canvas id="dailyTrendsChart" height="100"></canvas>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="glass-card">
                        <h5 class="card-title">👥 Usage by Role</h5>
                        <canvas id="roleUsageChart"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Role Statistics -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="glass-card">
                        <h5 class="card-title">📊 Role-Based Statistics</h5>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Role</th>
                                        <th>Conversations</th>
                                        <th>Unique Users</th>
                                        <th>Avg Confidence</th>
                                        <th>Engagement Rate</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($roleStats as $stat): ?>
                                    <tr>
                                        <td>
                                            <span class="badge bg-<?php echo $stat['user_role'] === 'admin' ? 'danger' : ($stat['user_role'] === 'agent' ? 'warning' : 'info'); ?>">
                                                <?php echo ucfirst($stat['user_role']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo number_format($stat['conversations']); ?></td>
                                        <td><?php echo number_format($stat['unique_users']); ?></td>
                                        <td><?php echo number_format($stat['avg_confidence'], 2); ?>%</td>
                                        <td>
                                            <?php 
                                            $engagementRate = $stat['unique_users'] > 0 ? ($stat['conversations'] / $stat['unique_users']) : 0;
                                            echo number_format($engagementRate, 1);
                                            ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Intent Analysis -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="glass-card">
                        <h5 class="card-title">🎯 Intent Analysis</h5>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Intent</th>
                                        <th>Role</th>
                                        <th>Frequency</th>
                                        <th>Avg Confidence</th>
                                        <th>Success Rate</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($intentStats as $intent): ?>
                                    <tr>
                                        <td>
                                            <code><?php echo $intent['intent']; ?></code>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary"><?php echo ucfirst($intent['user_role']); ?></span>
                                        </td>
                                        <td><?php echo number_format($intent['frequency']); ?></td>
                                        <td><?php echo number_format($intent['avg_confidence'], 2); ?>%</td>
                                        <td>
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar" style="width: <?php echo $intent['avg_confidence']; ?>%">
                                                    <?php echo number_format($intent['avg_confidence'], 1); ?>%
                                                </div>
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
            
            <!-- Recent Conversations -->
            <div class="row">
                <div class="col-12">
                    <div class="glass-card">
                        <h5 class="card-title">💬 Recent Conversations</h5>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Role</th>
                                        <th>Message</th>
                                        <th>Intent</th>
                                        <th>Confidence</th>
                                        <th>Time</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentConversations as $conv): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($conv['full_name']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $conv['user_role'] === 'admin' ? 'danger' : ($conv['user_role'] === 'agent' ? 'warning' : 'info'); ?>">
                                                <?php echo ucfirst($conv['user_role']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="message-preview">
                                                <?php echo htmlspecialchars(substr($conv['message'], 0, 100)); ?>
                                                <?php if (strlen($conv['message']) > 100): ?>...<?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($conv['intent']): ?>
                                                <code><?php echo $conv['intent']; ?></code>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($conv['confidence']): ?>
                                                <?php echo number_format($conv['confidence'], 2); ?>%
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                <?php echo date('M j, H:i', strtotime($conv['created_at'])); ?>
                                            </small>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php endif; ?>
            
        </div>
    </div>
    
    <!-- Include Footer -->
    <?php include '../includes/footer.php'; ?>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Font Awesome -->
    <script src="https://kit.fontawesome.com/your-fontawesome-kit.js" crossorigin="anonymous"></script>
    
    <script>
    // Daily Trends Chart
    const dailyTrendsData = <?php echo json_encode($dailyTrends); ?>;
    const dailyTrendsCtx = document.getElementById('dailyTrendsChart').getContext('2d');
    new Chart(dailyTrendsCtx, {
        type: 'line',
        data: {
            labels: dailyTrendsData.map(d => d.date).reverse(),
            datasets: [{
                label: 'Conversations',
                data: dailyTrendsData.map(d => d.conversations).reverse(),
                borderColor: '#007BFF',
                backgroundColor: 'rgba(0, 123, 255, 0.1)',
                tension: 0.4
            }, {
                label: 'Unique Users',
                data: dailyTrendsData.map(d => d.unique_users).reverse(),
                borderColor: '#28A745',
                backgroundColor: 'rgba(40, 167, 69, 0.1)',
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
    
    // Role Usage Chart
    const roleStatsData = <?php echo json_encode($roleStats); ?>;
    const roleUsageCtx = document.getElementById('roleUsageChart').getContext('2d');
    new Chart(roleUsageCtx, {
        type: 'doughnut',
        data: {
            labels: roleStatsData.map(r => r.user_role),
            datasets: [{
                data: roleStatsData.map(r => r.conversations),
                backgroundColor: [
                    '#DC3545', // Admin - Red
                    '#FFC107', // Agent - Yellow
                    '#17A2B8'  // Customer - Blue
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                }
            }
        }
    });
    
    function refreshAnalytics() {
        location.reload();
    }
    
    function exportAnalytics() {
        // Create CSV export
        const csvContent = generateCSV();
        const blob = new Blob([csvContent], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'nlp-analytics-' + new Date().toISOString().split('T')[0] + '.csv';
        a.click();
        window.URL.revokeObjectURL(url);
    }
    
    function generateCSV() {
        const roleStats = <?php echo json_encode($roleStats); ?>;
        const intentStats = <?php echo json_encode($intentStats); ?>;
        
        let csv = 'NLP Analytics Export\n\n';
        csv += 'Role Statistics\n';
        csv += 'Role,Conversations,Unique Users,Avg Confidence\n';
        roleStats.forEach(stat => {
            csv += `${stat.user_role},${stat.conversations},${stat.unique_users},${stat.avg_confidence}\n`;
        });
        
        csv += '\nIntent Analysis\n';
        csv += 'Intent,Role,Frequency,Avg Confidence\n';
        intentStats.forEach(intent => {
            csv += `${intent.intent},${intent.user_role},${intent.frequency},${intent.avg_confidence}\n`;
        });
        
        return csv;
    }
    </script>
    
</body>
</html>
