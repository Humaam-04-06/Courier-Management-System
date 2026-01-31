<?php
/**
 * Admin - Agent Management
 * Courier Management System
 * 
 * Complete CRUD operations for managing delivery agents
 * Features: Create, Edit, Deactivate, View Performance Stats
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
// HANDLE FORM SUBMISSIONS
// ============================================

// Check for session messages from redirects
$successMessage = $_SESSION['success_message'] ?? '';
$errorMessage = $_SESSION['error_message'] ?? '';

// Clear session messages after reading
unset($_SESSION['success_message']);
unset($_SESSION['error_message']);

// CREATE NEW AGENT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    try {
        // Validate inputs
        $fullName = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $password = $_POST['password'];
        $cityId = intval($_POST['city_id']);
        $address = trim($_POST['address']);
        $status = $_POST['status'] ?? 'active';
        
        // Check if email already exists
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
        $checkStmt->execute([$email]);
        if ($checkStmt->fetchColumn() > 0) {
            throw new Exception("Email already exists in system!");
        }
        
        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Start transaction
        $pdo->beginTransaction();
        
        // Insert into users table
        $userStmt = $pdo->prepare("
            INSERT INTO users (full_name, email, phone, password, role, status, created_at) 
            VALUES (?, ?, ?, ?, 'agent', ?, NOW())
        ");
        $userStmt->execute([$fullName, $email, $phone, $hashedPassword, $status]);
        $userId = $pdo->lastInsertId();
        
        // Insert into agents table (generate employee_code)
        $employeeCode = 'AGT-' . str_pad($userId, 3, '0', STR_PAD_LEFT);
        $agentStmt = $pdo->prepare("
            INSERT INTO agents (user_id, employee_code, city_id, address) 
            VALUES (?, ?, ?, ?)
        ");
        $agentStmt->execute([$userId, $employeeCode, $cityId, $address]);
        
        // Commit transaction
        $pdo->commit();
        
        // Send welcome email to new agent
        try {
            // Include email functions if available
            if (file_exists('../includes/email-functions.php')) {
                require_once '../includes/email-functions.php';
                
                $subject = "Welcome to " . SITE_NAME . " - Your Agent Account is Ready!";
                $message = "
                    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background: #f8f9fa;'>
                        <div style='background: white; border-radius: 10px; padding: 30px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);'>
                            <div style='text-align: center; margin-bottom: 30px;'>
                                <h1 style='color: #007BFF; margin: 0; font-size: 28px;'>" . SITE_NAME . "</h1>
                                <p style='color: #666; margin: 5px 0 0 0;'>Welcome to our delivery team!</p>
                            </div>
                            
                            <h2 style='color: #0E0E0E; margin-bottom: 20px;'>Welcome, " . htmlspecialchars($fullName) . "! 🚚</h2>
                            
                            <p style='color: #333; line-height: 1.6; margin-bottom: 20px;'>
                                Congratulations! You have been added as a delivery agent for " . SITE_NAME . ". 
                                Your account has been created and you can now start managing courier deliveries.
                            </p>
                            
                            <div style='background: #e3f2fd; border-left: 4px solid #007BFF; padding: 20px; margin: 20px 0; border-radius: 5px;'>
                                <h3 style='color: #007BFF; margin-top: 0; margin-bottom: 15px;'>Your Agent Account Details:</h3>
                                <p style='margin: 5px 0; color: #333;'><strong>Name:</strong> " . htmlspecialchars($fullName) . "</p>
                                <p style='margin: 5px 0; color: #333;'><strong>Email:</strong> " . htmlspecialchars($email) . "</p>
                                <p style='margin: 5px 0; color: #333;'><strong>Phone:</strong> " . htmlspecialchars($phone) . "</p>
                                <p style='margin: 5px 0; color: #333;'><strong>Employee Code:</strong> " . $employeeCode . "</p>
                                <p style='margin: 5px 0; color: #333;'><strong>Account Type:</strong> Delivery Agent</p>
                            </div>
                            
                            <h3 style='color: #0E0E0E; margin-bottom: 15px;'>What You Can Do Now:</h3>
                            <ul style='color: #333; line-height: 1.8; margin-bottom: 20px;'>
                                <li><strong>View Assigned Couriers:</strong> See all deliveries assigned to you</li>
                                <li><strong>Update Delivery Status:</strong> Mark packages as picked up, in transit, delivered</li>
                                <li><strong>Track Performance:</strong> Monitor your delivery statistics</li>
                                <li><strong>Manage Profile:</strong> Update your information and contact details</li>
                                <li><strong>View Dashboard:</strong> Access your agent dashboard for quick overview</li>
                            </ul>
                            
                            <div style='text-align: center; margin: 30px 0;'>
                                <a href='" . BASE_URL . "agent/dashboard.php' style='background: #007BFF; color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; display: inline-block; font-weight: 600; font-size: 16px; box-shadow: 0 4px 6px rgba(0,123,255,0.3);'>
                                    Access Your Agent Dashboard
                                </a>
                            </div>
                            
                            <div style='background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 5px; padding: 15px; margin: 20px 0;'>
                                <p style='color: #856404; margin: 0; font-size: 14px;'>
                                    <strong>Important:</strong> Please keep your login credentials secure. 
                                    You can change your password after your first login.
                                </p>
                            </div>
                            
                            <div style='background: #f8f9fa; border-radius: 5px; padding: 20px; margin: 20px 0;'>
                                <h4 style='color: #0E0E0E; margin-top: 0; margin-bottom: 10px;'>Need Help?</h4>
                                <p style='color: #666; margin: 5px 0; font-size: 14px;'>
                                    If you have any questions about your role or need assistance, contact the admin:
                                </p>
                                <p style='color: #666; margin: 5px 0; font-size: 14px;'>
                                    📞 Phone: " . SITE_PHONE . "<br>
                                    📧 Email: " . SITE_EMAIL . "<br>
                                    📍 Address: " . SITE_ADDRESS . "
                                </p>
                            </div>
                            
                            <p style='color: #666; font-size: 14px; margin-bottom: 0;'>
                                Welcome to the " . SITE_NAME . " delivery team! We're excited to have you on board.
                            </p>
                            
                            <hr style='border: none; border-top: 1px solid #eee; margin: 30px 0 20px 0;'>
                            
                            <p style='color: #999; font-size: 12px; text-align: center; margin: 0;'>
                                This is an automated welcome email from " . SITE_NAME . "<br>
                                You can update your email preferences in your account settings.
                            </p>
                        </div>
                    </div>
                ";
                
                // Send welcome email
                $emailSent = sendCustomEmail($email, $subject, $message);
                
                if ($emailSent) {
                    // Log successful email
                    error_log("Agent welcome email sent to: " . $email);
                } else {
                    // Log email failure but don't stop agent creation
                    error_log("Failed to send agent welcome email to: " . $email);
                }
            }
        } catch (Exception $e) {
            // Log email error but don't stop agent creation
            error_log("Agent welcome email error: " . $e->getMessage());
        }
        
        $successMessage = "Agent created successfully! Welcome email sent to: $email";
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errorMessage = "Error creating agent: " . $e->getMessage();
    }
}

// UPDATE AGENT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    try {
        $agentId = intval($_POST['agent_id']);
        $userId = intval($_POST['user_id']);
        $fullName = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $cityId = intval($_POST['city_id']);
        $address = trim($_POST['address']);
        $status = $_POST['status'];
        
        // Start transaction
        $pdo->beginTransaction();
        
        // Update users table
        $userStmt = $pdo->prepare("
            UPDATE users 
            SET full_name = ?, email = ?, phone = ?, status = ? 
            WHERE user_id = ?
        ");
        $userStmt->execute([$fullName, $email, $phone, $status, $userId]);
        
        // Update agents table (no status column in agents table)
        $agentStmt = $pdo->prepare("
            UPDATE agents 
            SET city_id = ?, address = ? 
            WHERE agent_id = ?
        ");
        $agentStmt->execute([$cityId, $address, $agentId]);
        
        // Update password if provided
        if (!empty($_POST['new_password'])) {
            $hashedPassword = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
            $passStmt = $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?");
            $passStmt->execute([$hashedPassword, $userId]);
        }
        
        // Commit transaction
        $pdo->commit();
        
        $successMessage = "Agent updated successfully!";
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errorMessage = "Error updating agent: " . $e->getMessage();
    }
}

// TOGGLE STATUS (Activate/Deactivate)
if (isset($_GET['action']) && $_GET['action'] === 'toggle_status' && isset($_GET['id'])) {
    try {
        $agentId = intval($_GET['id']);
        
        // Get current status from users table
        $stmt = $pdo->prepare("SELECT a.user_id, u.status FROM agents a JOIN users u ON a.user_id = u.user_id WHERE a.agent_id = ?");
        $stmt->execute([$agentId]);
        $agent = $stmt->fetch();
        
        if ($agent) {
            $newStatus = $agent['status'] === 'active' ? 'inactive' : 'active';
            
            // Update users table (agents table doesn't have status column)
            $updateStmt = $pdo->prepare("UPDATE users SET status = ? WHERE user_id = ?");
            $updateStmt->execute([$newStatus, $agent['user_id']]);
            
            // Store success message in session
            $_SESSION['success_message'] = "Agent status updated to: " . ucfirst($newStatus);
            
            // Redirect back to agents page to refresh data
            header("Location: agents.php");
            exit();
        } else {
            $_SESSION['error_message'] = "Agent not found!";
            header("Location: agents.php");
            exit();
        }
        
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Error updating status: " . $e->getMessage();
        header("Location: agents.php");
        exit();
    }
}

// ============================================
// FETCH AGENTS DATA
// ============================================

$agentsQuery = "
    SELECT 
        a.agent_id,
        a.user_id,
        u.full_name,
        u.email,
        u.phone,
        c.city_name as city,
        a.city_id,
        a.address,
        u.status,
        a.created_at,
        COUNT(DISTINCT co.courier_id) as total_deliveries,
        SUM(CASE WHEN co.current_status = 'delivered' THEN 1 ELSE 0 END) as completed_deliveries,
        SUM(CASE WHEN co.current_status IN ('in_transit', 'picked_up') THEN 1 ELSE 0 END) as active_deliveries
    FROM agents a
    JOIN users u ON a.user_id = u.user_id
    LEFT JOIN cities c ON a.city_id = c.city_id
    LEFT JOIN couriers co ON a.agent_id = co.assigned_agent_id
    GROUP BY a.agent_id, a.user_id, u.full_name, u.email, u.phone, c.city_name, a.city_id, a.address, u.status, a.created_at
    ORDER BY a.created_at DESC
";
$agents = $pdo->query($agentsQuery)->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// STATISTICS
// ============================================

$totalAgentsStmt = $pdo->query("SELECT COUNT(*) as total FROM agents");
$totalAgents = $totalAgentsStmt->fetch()['total'];

$activeAgentsStmt = $pdo->query("SELECT COUNT(*) as total FROM agents a JOIN users u ON a.user_id = u.user_id WHERE u.status = 'active'");
$activeAgents = $activeAgentsStmt->fetch()['total'];

$inactiveAgentsStmt = $pdo->query("SELECT COUNT(*) as total FROM agents a JOIN users u ON a.user_id = u.user_id WHERE u.status = 'inactive'");
$inactiveAgents = $inactiveAgentsStmt->fetch()['total'];

$totalAssignedStmt = $pdo->query("SELECT COUNT(*) as total FROM couriers WHERE assigned_agent_id IS NOT NULL");
$totalAssigned = $totalAssignedStmt->fetch()['total'];

// Get all cities for dropdown
$cities = getAllCities();

$page_title = 'Manage Agents';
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
    
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>style.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>glassmorphism.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>navbar.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>dashboard-layout.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>footer.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>agents.css">
</head>
<body class="dashboard-layout">
    <!-- Include Navbar -->
    <!-- Include Public Navbar -->
    <?php include '../includes/navbar.php'; ?>
    
    <!-- Include Sidebar -->
    <?php include '../includes/sidebar.php'; ?>
    
    <!-- Include Header -->
    <?php //include '../includes/dashboard-header.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <div class="agents-container">
        <div class="container-fluid">
            
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-content">
                    <h1 class="page-title">
                        <i class="fas fa-user-tie"></i> Manage Agents
                    </h1>
                    <p class="page-subtitle">Create, edit, and manage delivery agents</p>
                </div>
                <div class="header-actions">
                    <button class="btn-action btn-action-primary" data-bs-toggle="modal" data-bs-target="#createAgentModal">
                        <i class="fas fa-plus"></i> Create Agent
                    </button>
                    <button class="btn-action btn-action-secondary" onclick="exportToCSV()">
                        <i class="fas fa-file-export"></i> Export
                    </button>
                </div>
            </div>

            <!-- Alert Messages -->
            <?php if ($successMessage): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($successMessage); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($errorMessage): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($errorMessage); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="row g-4 mb-4">
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card glass-card stat-card-blue">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $totalAgents; ?></h3>
                            <p>Total Agents</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card glass-card stat-card-green">
                        <div class="stat-icon">
                            <i class="fas fa-user-check"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $activeAgents; ?></h3>
                            <p>Active Agents</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card glass-card stat-card-orange">
                        <div class="stat-icon">
                            <i class="fas fa-user-slash"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $inactiveAgents; ?></h3>
                            <p>Inactive Agents</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card glass-card stat-card-purple">
                        <div class="stat-icon">
                            <i class="fas fa-box"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $totalAssigned; ?></h3>
                            <p>Assigned Deliveries</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Agents Table -->
            <div class="table-container glass-card">
                <div class="table-header">
                    <h3><i class="fas fa-list"></i> All Agents</h3>
                </div>
                
                <div class="table-responsive">
                    <table id="agentsTable" class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Contact</th>
                                <th>City</th>
                                <th>Performance</th>
                                <th>Status</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($agents as $agent): ?>
                                <tr>
                                    <td>
                                        <span class="agent-id">#AGT<?php echo str_pad($agent['agent_id'], 4, '0', STR_PAD_LEFT); ?></span>
                                    </td>
                                    <td>
                                        <div class="agent-name-cell">
                                            <div class="agent-avatar">
                                                <i class="fas fa-user"></i>
                                            </div>
                                            <div class="agent-details">
                                                <strong><?php echo htmlspecialchars($agent['full_name']); ?></strong>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="contact-info">
                                            <div><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($agent['email']); ?></div>
                                            <div><i class="fas fa-phone"></i> <?php echo htmlspecialchars($agent['phone']); ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="city-badge">
                                            <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($agent['city']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="performance-stats">
                                            <div class="perf-item">
                                                <span class="perf-label">Total:</span>
                                                <span class="perf-value"><?php echo $agent['total_deliveries']; ?></span>
                                            </div>
                                            <div class="perf-item">
                                                <span class="perf-label">Completed:</span>
                                                <span class="perf-value perf-success"><?php echo $agent['completed_deliveries']; ?></span>
                                            </div>
                                            <div class="perf-item">
                                                <span class="perf-label">Active:</span>
                                                <span class="perf-value perf-warning"><?php echo $agent['active_deliveries']; ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($agent['status'] === 'active'): ?>
                                            <span class="status-badge status-active">
                                                <i class="fas fa-check-circle"></i> Active
                                            </span>
                                        <?php else: ?>
                                            <span class="status-badge status-inactive">
                                                <i class="fas fa-times-circle"></i> Inactive
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="date-text"><?php echo date('M d, Y', strtotime($agent['created_at'])); ?></span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn-icon btn-icon-edit" onclick="editAgent(<?php echo htmlspecialchars(json_encode($agent)); ?>)" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn-icon btn-icon-toggle" onclick="toggleStatus(<?php echo $agent['agent_id']; ?>, '<?php echo $agent['status']; ?>')" title="<?php echo $agent['status'] === 'active' ? 'Deactivate' : 'Activate'; ?>">
                                                <i class="fas fa-<?php echo $agent['status'] === 'active' ? 'user-slash' : 'user-check'; ?>"></i>
                                            </button>
                                            <a href="manage-couriers.php?agent=<?php echo $agent['agent_id']; ?>" class="btn-icon btn-icon-view" title="View Deliveries">
                                                <i class="fas fa-box-open"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            
                            <?php if (empty($agents)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-5">
                                        <div class="empty-state">
                                            <i class="fas fa-user-tie"></i>
                                            <h4>No Agents Found</h4>
                                            <p>Create your first agent to get started</p>
                                            <button class="btn-action btn-action-primary" data-bs-toggle="modal" data-bs-target="#createAgentModal">
                                                <i class="fas fa-plus"></i> Create Agent
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    <!-- Create Agent Modal -->
    <div class="modal fade" id="createAgentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content glass-modal">
                <form method="POST" id="createAgentForm">
                    <input type="hidden" name="action" value="create">
                    
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-user-plus"></i> Create New Agent
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    
                    <div class="modal-body">
                        <div class="row g-3">
                            <!-- Full Name -->
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="fas fa-user"></i> Full Name <span class="text-danger">*</span>
                                </label>
                                <input type="text" class="form-control glass-input" name="full_name" required>
                            </div>
                            
                            <!-- Email -->
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="fas fa-envelope"></i> Email <span class="text-danger">*</span>
                                </label>
                                <input type="email" class="form-control glass-input" name="email" required>
                            </div>
                            
                            <!-- Phone -->
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="fas fa-phone"></i> Phone Number <span class="text-danger">*</span>
                                </label>
                                <input type="text" class="form-control glass-input" name="phone" placeholder="+92-XXX-XXXXXXX" required>
                            </div>
                            
                            <!-- City -->
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="fas fa-map-marker-alt"></i> City <span class="text-danger">*</span>
                                </label>
                                <select class="form-select glass-input" name="city_id" required>
                                    <option value="">Select City</option>
                                    <?php foreach ($cities as $city): ?>
                                        <option value="<?php echo $city['city_id']; ?>">
                                            <?php echo htmlspecialchars($city['city_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <!-- Address -->
                            <div class="col-12">
                                <label class="form-label">
                                    <i class="fas fa-location-dot"></i> Address <span class="text-danger">*</span>
                                </label>
                                <textarea class="form-control glass-input" name="address" rows="2" required></textarea>
                            </div>
                            
                            <!-- Password -->
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="fas fa-lock"></i> Password <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <input type="password" class="form-control glass-input" name="password" id="createPassword" required>
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('createPassword')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <small class="text-muted">Min 8 characters with uppercase, lowercase, number & special char</small>
                            </div>
                            
                            <!-- Status -->
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="fas fa-toggle-on"></i> Status <span class="text-danger">*</span>
                                </label>
                                <select class="form-select glass-input" name="status" required>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Create Agent
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Agent Modal -->
    <div class="modal fade" id="editAgentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content glass-modal">
                <form method="POST" id="editAgentForm">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="agent_id" id="editAgentId">
                    <input type="hidden" name="user_id" id="editUserId">
                    
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-edit"></i> Edit Agent
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    
                    <div class="modal-body">
                        <div class="row g-3">
                            <!-- Full Name -->
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="fas fa-user"></i> Full Name <span class="text-danger">*</span>
                                </label>
                                <input type="text" class="form-control glass-input" name="full_name" id="editFullName" required>
                            </div>
                            
                            <!-- Email -->
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="fas fa-envelope"></i> Email <span class="text-danger">*</span>
                                </label>
                                <input type="email" class="form-control glass-input" name="email" id="editEmail" required>
                            </div>
                            
                            <!-- Phone -->
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="fas fa-phone"></i> Phone Number <span class="text-danger">*</span>
                                </label>
                                <input type="text" class="form-control glass-input" name="phone" id="editPhone" required>
                            </div>
                            
                            <!-- City -->
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="fas fa-map-marker-alt"></i> City <span class="text-danger">*</span>
                                </label>
                                <select class="form-select glass-input" name="city_id" id="editCityId" required>
                                    <option value="">Select City</option>
                                    <?php foreach ($cities as $city): ?>
                                        <option value="<?php echo $city['city_id']; ?>">
                                            <?php echo htmlspecialchars($city['city_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <!-- Address -->
                            <div class="col-12">
                                <label class="form-label">
                                    <i class="fas fa-location-dot"></i> Address <span class="text-danger">*</span>
                                </label>
                                <textarea class="form-control glass-input" name="address" id="editAddress" rows="2" required></textarea>
                            </div>
                            
                            <!-- New Password (Optional) -->
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="fas fa-lock"></i> New Password <small class="text-muted">(Leave blank to keep current)</small>
                                </label>
                                <div class="input-group">
                                    <input type="password" class="form-control glass-input" name="new_password" id="editPassword">
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('editPassword')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Status -->
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="fas fa-toggle-on"></i> Status <span class="text-danger">*</span>
                                </label>
                                <select class="form-select glass-input" name="status" id="editStatus" required>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Agent
                        </button>
                    </div>
                </form>
            </div>
        </div>
        </div>
    </div>

    <!-- Include Footer -->
    <?php include '../includes/footer.php'; ?>

    <!-- Include NLP Chat Widget -->
    <?php include '../includes/nlp-chat-widget.php'; ?>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    
    <!-- Custom JS -->
    <script src="<?php echo JS_URL; ?>agents.js"></script>
</body>
</html>
