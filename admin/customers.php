<?php
/**
 * Admin - Customer Management
 * Courier Management System
 * 
 * Complete customer management with statistics and booking history
 * Features: View, Edit, Activate/Deactivate, View Bookings, Export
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

$successMessage = '';
$errorMessage = '';

// UPDATE CUSTOMER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    try {
        $customerId = intval($_POST['customer_id']);
        $userId = intval($_POST['user_id']);
        $fullName = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $cityId = intval($_POST['city_id']);
        $address = trim($_POST['address']);
        $postalCode = trim($_POST['postal_code']);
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
        
        // Update customers table
        $customerStmt = $pdo->prepare("
            UPDATE customers 
            SET city_id = ?, address = ?, postal_code = ? 
            WHERE customer_id = ?
        ");
        $customerStmt->execute([$cityId, $address, $postalCode, $customerId]);
        
        // Update password if provided
        if (!empty($_POST['new_password'])) {
            $hashedPassword = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
            $passStmt = $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?");
            $passStmt->execute([$hashedPassword, $userId]);
        }
        
        // Commit transaction
        $pdo->commit();
        
        $successMessage = "Customer updated successfully!";
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errorMessage = "Error updating customer: " . $e->getMessage();
    }
}

// TOGGLE STATUS (Activate/Deactivate)
if (isset($_GET['action']) && $_GET['action'] === 'toggle_status' && isset($_GET['id'])) {
    try {
        $customerId = intval($_GET['id']);
        
        // Get current status from users table
        $stmt = $pdo->prepare("SELECT c.user_id, u.status FROM customers c JOIN users u ON c.user_id = u.user_id WHERE c.customer_id = ?");
        $stmt->execute([$customerId]);
        $customer = $stmt->fetch();
        
        if ($customer) {
            $newStatus = $customer['status'] === 'active' ? 'inactive' : 'active';
            
            // Update users table
            $pdo->prepare("UPDATE users SET status = ? WHERE user_id = ?")->execute([$newStatus, $customer['user_id']]);
            
            $successMessage = "Customer status updated to: " . ucfirst($newStatus);
        }
        
    } catch (Exception $e) {
        $errorMessage = "Error updating status: " . $e->getMessage();
    }
}

// ============================================
// FETCH CUSTOMERS DATA
// ============================================

$customersQuery = "
    SELECT 
        c.customer_id,
        c.user_id,
        u.full_name,
        u.email,
        u.phone,
        city.city_name as city,
        c.city_id,
        c.address,
        c.postal_code,
        u.status,
        u.created_at,
        c.total_bookings,
        c.total_spent,
        COUNT(DISTINCT co.courier_id) as actual_bookings,
        SUM(CASE WHEN co.current_status = 'delivered' THEN 1 ELSE 0 END) as completed_bookings,
        SUM(CASE WHEN co.current_status IN ('pending', 'picked_up', 'in_transit', 'out_for_delivery') THEN 1 ELSE 0 END) as active_bookings
    FROM customers c
    JOIN users u ON c.user_id = u.user_id
    LEFT JOIN cities city ON c.city_id = city.city_id
    LEFT JOIN couriers co ON c.customer_id = co.customer_id
    GROUP BY c.customer_id, c.user_id, u.full_name, u.email, u.phone, city.city_name, c.city_id, c.address, c.postal_code, u.status, u.created_at, c.total_bookings, c.total_spent
    ORDER BY u.created_at DESC
";
$customers = $pdo->query($customersQuery)->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// STATISTICS
// ============================================

$totalCustomersStmt = $pdo->query("SELECT COUNT(*) as total FROM customers");
$totalCustomers = $totalCustomersStmt->fetch()['total'];

$activeCustomersStmt = $pdo->query("SELECT COUNT(*) as total FROM customers c JOIN users u ON c.user_id = u.user_id WHERE u.status = 'active'");
$activeCustomers = $activeCustomersStmt->fetch()['total'];

$inactiveCustomersStmt = $pdo->query("SELECT COUNT(*) as total FROM customers c JOIN users u ON c.user_id = u.user_id WHERE u.status = 'inactive'");
$inactiveCustomers = $inactiveCustomersStmt->fetch()['total'];

$totalRevenueStmt = $pdo->query("SELECT COALESCE(SUM(total_spent), 0) as total FROM customers");
$totalRevenue = $totalRevenueStmt->fetch()['total'];

// Get all cities for dropdown
$cities = getAllCities();

$page_title = 'Manage Customers';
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
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>customers.css">
</head>
<body class="dashboard-layout">
    <!-- Include Navbar -->
    <!-- Include Public Navbar -->
    <?php include '../includes/navbar.php'; ?>
    
    <!-- Include Sidebar -->
    <?php include '../includes/sidebar.php'; ?>
    
    <!-- Include Header -->
    <?php // include '../includes/dashboard-header.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <div class="customers-container">
        <div class="container-fluid">
            
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-content">
                    <h1 class="page-title">
                        <i class="fas fa-users"></i> Manage Customers
                    </h1>
                    <p class="page-subtitle">View, edit, and manage customer accounts</p>
                </div>
                <div class="header-actions">
                    <button class="btn-action btn-action-secondary" onclick="exportToCSV()">
                        <i class="fas fa-file-export"></i> Export
                    </button>
                    <button class="btn-action btn-action-secondary" onclick="refreshPage()">
                        <i class="fas fa-sync-alt"></i> Refresh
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
                            <h3><?php echo $totalCustomers; ?></h3>
                            <p>Total Customers</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card glass-card stat-card-green">
                        <div class="stat-icon">
                            <i class="fas fa-user-check"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $activeCustomers; ?></h3>
                            <p>Active Customers</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card glass-card stat-card-orange">
                        <div class="stat-icon">
                            <i class="fas fa-user-slash"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $inactiveCustomers; ?></h3>
                            <p>Inactive Customers</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card glass-card stat-card-purple">
                        <div class="stat-icon">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <div class="stat-info">
                            <h3>PKR <?php echo number_format($totalRevenue, 0); ?></h3>
                            <p>Total Revenue</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Customers Table -->
            <div class="table-container glass-card">
                <div class="table-header">
                    <h3><i class="fas fa-list"></i> All Customers</h3>
                </div>
                
                <div class="table-responsive">
                    <table id="customersTable" class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Customer</th>
                                <th>Contact</th>
                                <th>City</th>
                                <th>Bookings</th>
                                <th>Total Spent</th>
                                <th>Status</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($customers as $customer): ?>
                                <tr>
                                    <td>
                                        <span class="customer-id">#CUS<?php echo str_pad($customer['customer_id'], 4, '0', STR_PAD_LEFT); ?></span>
                                    </td>
                                    <td>
                                        <div class="customer-name-cell">
                                            <div class="customer-avatar">
                                                <?php echo strtoupper(substr($customer['full_name'], 0, 2)); ?>
                                            </div>
                                            <div class="customer-details">
                                                <strong><?php echo htmlspecialchars($customer['full_name']); ?></strong>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="contact-info">
                                            <div><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($customer['email']); ?></div>
                                            <div><i class="fas fa-phone"></i> <?php echo htmlspecialchars($customer['phone']); ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="city-badge">
                                            <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($customer['city'] ?? 'N/A'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="booking-stats">
                                            <div class="booking-item">
                                                <span class="booking-label">Total:</span>
                                                <span class="booking-value"><?php echo $customer['actual_bookings']; ?></span>
                                            </div>
                                            <div class="booking-item">
                                                <span class="booking-label">Completed:</span>
                                                <span class="booking-value booking-success"><?php echo $customer['completed_bookings']; ?></span>
                                            </div>
                                            <div class="booking-item">
                                                <span class="booking-label">Active:</span>
                                                <span class="booking-value booking-warning"><?php echo $customer['active_bookings']; ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="revenue-badge">
                                            PKR <?php echo number_format($customer['total_spent'], 0); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($customer['status'] === 'active'): ?>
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
                                        <span class="date-text"><?php echo date('M d, Y', strtotime($customer['created_at'])); ?></span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn-icon btn-icon-edit" onclick="editCustomer(<?php echo htmlspecialchars(json_encode($customer)); ?>)" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <!-- <button class="btn-icon btn-icon-toggle" onclick="toggleStatus(<?php echo $customer['customer_id']; ?>, '<?php echo $customer['status']; ?>')" title="<?php echo $customer['status'] === 'active' ? 'Deactivate' : 'Activate'; ?>">
                                                <i class="fas fa-<?php echo $customer['status'] === 'active' ? 'user-slash' : 'user-check'; ?>"></i>
                                            </button> -->
                                            <a href="manage-couriers.php?customer=<?php echo $customer['customer_id']; ?>" class="btn-icon btn-icon-view" title="View Bookings">
                                                <i class="fas fa-box-open"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            
                            <?php if (empty($customers)): ?>
                                <tr>
                                    <td colspan="9" class="text-center py-5">
                                        <div class="empty-state">
                                            <i class="fas fa-users"></i>
                                            <h4>No Customers Found</h4>
                                            <p>No customers registered yet</p>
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

    <!-- Edit Customer Modal -->
    <div class="modal fade" id="editCustomerModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content glass-modal">
                <form method="POST" id="editCustomerForm">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="customer_id" id="editCustomerId">
                    <input type="hidden" name="user_id" id="editUserId">
                    
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-edit"></i> Edit Customer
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
                            
                            <!-- Postal Code -->
                            <div class="col-md-6">
                                <label class="form-label">
                                    <i class="fas fa-mail-bulk"></i> Postal Code
                                </label>
                                <input type="text" class="form-control glass-input" name="postal_code" id="editPostalCode" maxlength="10">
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
                            <i class="fas fa-save"></i> Update Customer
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
    <script src="<?php echo JS_URL; ?>customers.js"></script>
</body>
</html>
