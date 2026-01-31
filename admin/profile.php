<?php
/**
 * Admin Profile Page
 * Edit admin details, change password, and view system statistics
 */

// Suppress warnings and notices - only show fatal errors
error_reporting(0);
@ini_set('display_errors', '0');

// Include necessary files
require_once '../includes/db.php';
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/auth-check.php';

// Check if user is admin
requireAdmin();

$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// Fetch current admin data
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$admin) {
        die("Admin data not found.");
    }
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// Handle profile image upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_avatar'])) {
    $errors = [];
    if (!isset($_FILES['profile_image']) || $_FILES['profile_image']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Please select an image to upload.';
    } else {
        $file = $_FILES['profile_image'];
        $fileName = $file['name'];
        $fileTmp  = $file['tmp_name'];
        $fileSize = $file['size'];
        $fileExt  = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        // Validate size
        if ($fileSize > MAX_FILE_SIZE) {
            $errors[] = 'Image size exceeds the maximum allowed size (5 MB).';
        }

        // Validate type
        if (!in_array($fileExt, ALLOWED_IMAGE_TYPES)) {
            $errors[] = 'Only JPG, JPEG, PNG, and GIF images are allowed.';
        }

        // Validate actual image
        if (!@getimagesize($fileTmp)) {
            $errors[] = 'Invalid image file.';
        }

        if (empty($errors)) {
            // Ensure upload directory exists: uploads/avatars/
            $avatarsDir = UPLOADS_PATH . 'avatars/';
            if (!is_dir($avatarsDir)) {
                @mkdir($avatarsDir, 0775, true);
            }

            // Generate safe filename
            $safeBase = 'admin_' . $user_id . '_' . time();
            $newFileName = $safeBase . '.' . $fileExt;
            $destination = $avatarsDir . $newFileName;

            if (move_uploaded_file($fileTmp, $destination)) {
                // Store relative path for web usage
                $relativePath = 'uploads/avatars/' . $newFileName;

                try {
                    // Optionally delete old image if it was a custom upload
                    if (!empty($admin['profile_image']) && $admin['profile_image'] !== 'default-avatar.png') {
                        $oldPathFs = dirname(__DIR__) . '/' . $admin['profile_image'];
                        if (is_file($oldPathFs)) {
                            @unlink($oldPathFs);
                        }
                    }

                    // Update database
                    $stmt = $pdo->prepare("UPDATE users SET profile_image = ? WHERE user_id = ?");
                    $stmt->execute([$relativePath, $user_id]);

                    // Update session and in-memory admin data
                    $_SESSION['profile_image'] = $relativePath;
                    $admin['profile_image'] = $relativePath;

                    $success_message = 'Profile picture updated successfully!';
                } catch (PDOException $e) {
                    $error_message = 'Failed to save profile picture. Please try again.';
                }
            } else {
                $error_message = 'Failed to upload image. Please try again.';
            }
        } else {
            $error_message = implode('<br>', $errors);
        }
    }
}

// Get system statistics
$stats = [];

// Total users
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
$stats['total_users'] = $stmt->fetch()['total'] ?? 0;

// Total customers
$stmt = $pdo->query("SELECT COUNT(*) as total FROM customers");
$stats['total_customers'] = $stmt->fetch()['total'] ?? 0;

// Total agents
$stmt = $pdo->query("SELECT COUNT(*) as total FROM agents");
$stats['total_agents'] = $stmt->fetch()['total'] ?? 0;

// Total couriers
$stmt = $pdo->query("SELECT COUNT(*) as total FROM couriers");
$stats['total_couriers'] = $stmt->fetch()['total'] ?? 0;

// Active couriers
$stmt = $pdo->query("SELECT COUNT(*) as total FROM couriers WHERE current_status IN ('pending', 'picked_up', 'in_transit', 'out_for_delivery')");
$stats['active_couriers'] = $stmt->fetch()['total'] ?? 0;

// Completed couriers
$stmt = $pdo->query("SELECT COUNT(*) as total FROM couriers WHERE current_status = 'delivered'");
$stats['completed_couriers'] = $stmt->fetch()['total'] ?? 0;

// Total revenue
$stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM couriers WHERE payment_status IN ('paid', 'partial')");
$stats['total_revenue'] = $stmt->fetch()['total'] ?? 0;

// Pending payments
$stmt = $pdo->query("SELECT COALESCE(SUM(total_amount - paid_amount), 0) as total FROM couriers WHERE payment_status != 'paid'");
$stats['pending_payments'] = $stmt->fetch()['total'] ?? 0;

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    
    // Validation
    $errors = [];
    
    if (empty($full_name) || strlen($full_name) < 3) {
        $errors[] = "Full name must be at least 3 characters";
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    // Check if email is already taken by another user
    $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
    $stmt->execute([$email, $user_id]);
    if ($stmt->fetch()) {
        $errors[] = "Email is already taken";
    }
    
    if (empty($phone) || strlen($phone) < 11) {
        $errors[] = "Phone number must be at least 11 digits";
    }
    
    if (empty($errors)) {
        try {
            // Update users table
            $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ? WHERE user_id = ?");
            $stmt->execute([$full_name, $email, $phone, $user_id]);
            
            // Update session
            $_SESSION['full_name'] = $full_name;
            $_SESSION['email'] = $email;
            
            $success_message = "Profile updated successfully!";
            
            // Refresh admin data
            $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            $error_message = "Failed to update profile: " . $e->getMessage();
        }
    } else {
        $error_message = implode("<br>", $errors);
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    $errors = [];
    
    // Verify current password
    if (!password_verify($current_password, $admin['password'])) {
        $errors[] = "Current password is incorrect";
    }
    
    // Validate new password
    if (strlen($new_password) < 8) {
        $errors[] = "New password must be at least 8 characters";
    }
    
    if (!preg_match('/[A-Z]/', $new_password)) {
        $errors[] = "New password must contain at least one uppercase letter";
    }
    
    if (!preg_match('/[a-z]/', $new_password)) {
        $errors[] = "New password must contain at least one lowercase letter";
    }
    
    if (!preg_match('/[0-9]/', $new_password)) {
        $errors[] = "New password must contain at least one number";
    }
    
    if (!preg_match('/[^A-Za-z0-9]/', $new_password)) {
        $errors[] = "New password must contain at least one special character";
    }
    
    if ($new_password !== $confirm_password) {
        $errors[] = "New passwords do not match";
    }
    
    if (empty($errors)) {
        try {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?");
            $stmt->execute([$hashed_password, $user_id]);
            
            // Refresh admin password
            $admin['password'] = $hashed_password;
            
            $success_message = "Password changed successfully!";
        } catch (PDOException $e) {
            $error_message = "Failed to change password: " . $e->getMessage();
        }
    } else {
        $error_message = implode("<br>", $errors);
    }
}

$page_title = 'Admin Profile';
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
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>style.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>glassmorphism.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>navbar.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>dashboard-layout.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>footer.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>admin-profile.css">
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
        <div class="profile-container">
        <div class="container">
            
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-content">
                    <h1 class="page-title">
                        <i class="fas fa-user-shield"></i> Admin Profile
                    </h1>
                    <p class="page-subtitle">Manage your account and view system statistics</p>
                </div>
            </div>

            <!-- Alert Messages -->
            <?php if ($success_message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error_message): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Profile Header Card -->
            <div class="profile-header-card glass-card">
                <div class="profile-header-content">
                    <div class="profile-avatar-large">
                        <?php
                            $avatarPath = !empty($admin['profile_image']) ? $admin['profile_image'] : 'assets/img/avatars/default-avatar.png';
                            $isRelativeUploads = (strpos($avatarPath, 'uploads/') === 0);
                            $avatarUrl = $isRelativeUploads ? ('../' . $avatarPath) : ('../' . $avatarPath);
                        ?>
                        <?php if (!empty($admin['profile_image']) && file_exists(dirname(__DIR__) . '/' . $admin['profile_image'])): ?>
                            <img src="<?php echo htmlspecialchars($avatarUrl); ?>" alt="Profile" style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover;">
                        <?php else: ?>
                            <?php echo strtoupper(substr($admin['full_name'], 0, 2)); ?>
                        <?php endif; ?>
                    </div>
                    <div class="profile-info">
                        <h2><?php echo htmlspecialchars($admin['full_name']); ?></h2>
                        <p class="profile-role">
                            <i class="fas fa-shield-alt"></i> System Administrator
                        </p>
                        <p class="profile-email">
                            <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($admin['email']); ?>
                        </p>
                        <p class="profile-phone">
                            <i class="fas fa-phone"></i> <?php echo htmlspecialchars($admin['phone']); ?>
                        </p>
                    </div>
                    <div class="profile-badge">
                        <div class="badge-icon">
                            <i class="fas fa-crown"></i>
                        </div>
                        <div class="badge-text">Admin</div>
                    </div>
                </div>
            </div>

            <!-- System Statistics -->
            <div class="row g-4 mb-4">
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card glass-card stat-card-blue">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-info">
                            <h3 class="counter"><?php echo $stats['total_users']; ?></h3>
                            <p>Total Users</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card glass-card stat-card-green">
                        <div class="stat-icon">
                            <i class="fas fa-box"></i>
                        </div>
                        <div class="stat-info">
                            <h3 class="counter"><?php echo $stats['total_couriers']; ?></h3>
                            <p>Total Shipments</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card glass-card stat-card-purple">
                        <div class="stat-icon">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <div class="stat-info">
                            <h3 class="counter">PKR <?php echo number_format($stats['total_revenue'], 0); ?></h3>
                            <p>Total Revenue</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card glass-card stat-card-orange">
                        <div class="stat-icon">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        <div class="stat-info">
                            <h3 class="counter"><?php echo $stats['total_agents']; ?></h3>
                            <p>Active Agents</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Two Column Layout -->
            <div class="row g-4">
                <!-- Left Column - Edit Profile -->
                <div class="col-lg-6">
                    <div class="form-card glass-card">
                        <div class="form-card-header">
                            <h3><i class="fas fa-user-edit"></i> Edit Profile</h3>
                        </div>
                        <div class="form-card-body">
                            <form method="POST" id="profileForm">
                                <input type="hidden" name="update_profile" value="1">
                                
                                <div class="mb-4">
                                    <label class="form-label">
                                        <i class="fas fa-user"></i> Full Name <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" class="form-control glass-input" name="full_name" 
                                           value="<?php echo htmlspecialchars($admin['full_name']); ?>" required>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="form-label">
                                        <i class="fas fa-envelope"></i> Email <span class="text-danger">*</span>
                                    </label>
                                    <input type="email" class="form-control glass-input" name="email" 
                                           value="<?php echo htmlspecialchars($admin['email']); ?>" required>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="form-label">
                                        <i class="fas fa-phone"></i> Phone Number <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" class="form-control glass-input" name="phone" 
                                           value="<?php echo htmlspecialchars($admin['phone']); ?>" 
                                           placeholder="+92-XXX-XXXXXXX" required>
                                </div>
                                
                                <div class="form-actions">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Save Changes
                                    </button>
                                    <button type="button" class="btn btn-secondary" onclick="resetForm('profileForm')">
                                        <i class="fas fa-undo"></i> Reset
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Right Column - Change Password & Account Info -->
                <div class="col-lg-6">
                    <!-- Profile Image Upload -->
                    <div class="form-card glass-card mb-4">
                        <div class="form-card-header">
                            <h3><i class="fas fa-image"></i> Profile Picture</h3>
                        </div>
                        <div class="form-card-body">
                            <form method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="upload_avatar" value="1">
                                <div class="mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-upload"></i> Choose Image (JPG, PNG, GIF, max 5MB)
                                    </label>
                                    <input type="file" class="form-control glass-input" name="profile_image" accept="image/*" required>
                                </div>
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-upload"></i> Upload Image
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Change Password -->
                    <div class="form-card glass-card mb-4">
                        <div class="form-card-header">
                            <h3><i class="fas fa-lock"></i> Change Password</h3>
                        </div>
                        <div class="form-card-body">
                            <form method="POST" id="passwordForm">
                                <input type="hidden" name="change_password" value="1">
                                
                                <div class="mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-key"></i> Current Password <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <input type="password" class="form-control glass-input" name="current_password" 
                                               id="currentPassword" required>
                                        <button class="btn btn-outline-secondary" type="button" onclick="togglePasswordVisibility('currentPassword')">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-lock"></i> New Password <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <input type="password" class="form-control glass-input" name="new_password" 
                                               id="newPassword" required>
                                        <button class="btn btn-outline-secondary" type="button" onclick="togglePasswordVisibility('newPassword')">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div class="password-strength" id="passwordStrength"></div>
                                    <div class="password-requirements">
                                        <small class="requirement" id="req-length">
                                            <i class="fas fa-circle"></i> At least 8 characters
                                        </small>
                                        <small class="requirement" id="req-uppercase">
                                            <i class="fas fa-circle"></i> One uppercase letter
                                        </small>
                                        <small class="requirement" id="req-lowercase">
                                            <i class="fas fa-circle"></i> One lowercase letter
                                        </small>
                                        <small class="requirement" id="req-number">
                                            <i class="fas fa-circle"></i> One number
                                        </small>
                                        <small class="requirement" id="req-special">
                                            <i class="fas fa-circle"></i> One special character
                                        </small>
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="form-label">
                                        <i class="fas fa-check-double"></i> Confirm New Password <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <input type="password" class="form-control glass-input" name="confirm_password" 
                                               id="confirmPassword" required>
                                        <button class="btn btn-outline-secondary" type="button" onclick="togglePasswordVisibility('confirmPassword')">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div class="password-match" id="passwordMatch"></div>
                                </div>
                                
                                <div class="form-actions">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-shield-alt"></i> Update Password
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Account Information -->
                    <div class="info-card glass-card">
                        <div class="info-card-header">
                            <h3><i class="fas fa-info-circle"></i> Account Information</h3>
                        </div>
                        <div class="info-card-body">
                            <div class="info-item">
                                <div class="info-label">
                                    <i class="fas fa-calendar-alt"></i> Member Since
                                </div>
                                <div class="info-value">
                                    <?php echo date('F d, Y', strtotime($admin['created_at'])); ?>
                                </div>
                            </div>
                            
                            <div class="info-item">
                                <div class="info-label">
                                    <i class="fas fa-clock"></i> Last Login
                                </div>
                                <div class="info-value">
                                    <?php echo $admin['last_login'] ? date('F d, Y g:i A', strtotime($admin['last_login'])) : 'Never'; ?>
                                </div>
                            </div>
                            
                            <div class="info-item">
                                <div class="info-label">
                                    <i class="fas fa-shield-alt"></i> Role
                                </div>
                                <div class="info-value">
                                    <span class="role-badge">
                                        <i class="fas fa-crown"></i> Administrator
                                    </span>
                                </div>
                            </div>
                            
                            <div class="info-item">
                                <div class="info-label">
                                    <i class="fas fa-check-circle"></i> Account Status
                                </div>
                                <div class="info-value">
                                    <span class="status-badge status-active">
                                        <i class="fas fa-circle"></i> Active
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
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
    
    <!-- Custom JS -->
    <script src="<?php echo JS_URL; ?>admin-profile.js"></script>
</body>
</html>
