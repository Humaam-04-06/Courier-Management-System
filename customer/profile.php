<?php
/**
 * Customer Profile Page
 * Edit customer details and change password
 */

// Suppress warnings and notices - only show fatal errors
error_reporting(0);
@ini_set('display_errors', '0');

// Include necessary files
require_once '../includes/db.php';
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// Fetch current customer data
try {
    $stmt = $pdo->prepare("
        SELECT u.*, 
               COALESCE(c.address, '') as address, 
               COALESCE(c.postal_code, '') as postal_code, 
               COALESCE(c.city_id, 0) as city_id, 
               COALESCE(ci.city_name, '') as city_name, 
               COALESCE(ci.province, '') as province
        FROM users u
        LEFT JOIN customers c ON u.user_id = c.user_id
        LEFT JOIN cities ci ON c.city_id = ci.city_id
        WHERE u.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $customer = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$customer) {
        die("Customer data not found.");
    }
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// Fetch all cities for dropdown
// Assuming getAllCities() is defined in functions.php and returns an array of cities
$cities = getAllCities();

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
            $safeBase = 'user_' . $user_id . '_' . time();
            $newFileName = $safeBase . '.' . $fileExt;
            $destination = $avatarsDir . $newFileName;

            if (move_uploaded_file($fileTmp, $destination)) {
                // Store relative path for web usage
                $relativePath = 'uploads/avatars/' . $newFileName;

                try {
                    // Optionally delete old image if it was a custom upload
                    if (!empty($customer['profile_image']) && $customer['profile_image'] !== 'default-avatar.png') {
                        $oldPathFs = dirname(__DIR__) . '/' . $customer['profile_image'];
                        if (is_file($oldPathFs)) {
                            @unlink($oldPathFs);
                        }
                    }

                    // Update database
                    $stmt = $pdo->prepare("UPDATE users SET profile_image = ? WHERE user_id = ?");
                    $stmt->execute([$relativePath, $user_id]);

                    // Update session and in-memory customer data
                    $_SESSION['profile_image'] = $relativePath;
                    $customer['profile_image'] = $relativePath;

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

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $postal_code = trim($_POST['postal_code'] ?? '');
    $city_id = (int)($_POST['city_id'] ?? 0);
    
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
    
    if (empty($address) || strlen($address) < 10) {
        $errors[] = "Address must be at least 10 characters";
    }
    
    if (empty($postal_code) || strlen($postal_code) < 5) {
        $errors[] = "Postal code must be at least 5 digits";
    }
    
    if ($city_id <= 0) {
        $errors[] = "Please select a city";
    }
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Update users table
            $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ? WHERE user_id = ?");
            $stmt->execute([$full_name, $email, $phone, $user_id]);
            
            // Check if customer record exists
            $stmt = $pdo->prepare("SELECT customer_id FROM customers WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $customer_exists = $stmt->fetch();
            
            if ($customer_exists) {
                // Update existing customer record
                $stmt = $pdo->prepare("UPDATE customers SET address = ?, postal_code = ?, city_id = ? WHERE user_id = ?");
                $stmt->execute([$address, $postal_code, $city_id, $user_id]);
            } else {
                // Insert new customer record
                $stmt = $pdo->prepare("INSERT INTO customers (user_id, address, postal_code, city_id) VALUES (?, ?, ?, ?)");
                $stmt->execute([$user_id, $address, $postal_code, $city_id]);
            }
            
            $pdo->commit();
            
            // Update session
            $_SESSION['full_name'] = $full_name;
            $_SESSION['email'] = $email;
            
            $success_message = "Profile updated successfully!";
            
            // Refresh customer data
            $stmt = $pdo->prepare("
                SELECT u.*, 
                       COALESCE(c.address, '') as address, 
                       COALESCE(c.postal_code, '') as postal_code, 
                       COALESCE(c.city_id, 0) as city_id, 
                       COALESCE(ci.city_name, '') as city_name, 
                       COALESCE(ci.province, '') as province
                FROM users u
                LEFT JOIN customers c ON u.user_id = c.user_id
                LEFT JOIN cities ci ON c.city_id = ci.city_id
                WHERE u.user_id = ?
            ");
            $stmt->execute([$user_id]);
            $customer = $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            $pdo->rollBack();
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
    if (!password_verify($current_password, $customer['password'])) {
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
            
            $success_message = "Password changed successfully!";
        } catch (PDOException $e) {
            $error_message = "Failed to change password: " . $e->getMessage();
        }
    } else {
        $error_message = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Courier Management System</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/glassmorphism.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>navbar.css">
    <link rel="stylesheet" href="../assets/css/dashboard-layout.css">
    <link rel="stylesheet" href="../assets/css/footer.css">
    <link rel="stylesheet" href="../assets/css/profile.css">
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
        <div class="profile-container">
        <div class="container">
            <div class="profile-header">
                <div class="header-content">
                    <div class="avatar-section">
                        <div class="profile-avatar">
                            <?php
                                $avatarPath = !empty($customer['profile_image']) ? $customer['profile_image'] : 'assets/img/avatars/default-avatar.png';
                                $isRelativeUploads = (strpos($avatarPath, 'uploads/') === 0);
                                $avatarUrl = $isRelativeUploads ? ('../' . $avatarPath) : ('../' . $avatarPath);
                            ?>
                            <?php if (!empty($customer['profile_image']) && file_exists(dirname(__DIR__) . '/' . $customer['profile_image'])): ?>
                                <img src="<?php echo htmlspecialchars($avatarUrl); ?>" alt="Profile" style="width: 72px; height: 72px; border-radius: 50%; object-fit: cover;">
                            <?php else: ?>
                                <span><?php echo strtoupper(substr($customer['full_name'], 0, 2)); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="avatar-info">
                            <h2><?php echo htmlspecialchars($customer['full_name']); ?></h2>
                            <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($customer['email']); ?></p>
                            <span class="badge badge-customer"><i class="fas fa-user"></i> Customer</span>
                        </div>
                    </div>
                    <div class="header-actions">
                        <a href="dashboard.php" class="btn-secondary">
                            <i class="fas fa-arrow-left"></i> Back to Dashboard
                        </a>
                    </div>
                </div>
            </div>

            <?php if ($success_message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error_message): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-lg-8 mb-4">
                    <div class="profile-card">
                        <div class="card-header">
                            <h4><i class="fas fa-user-edit"></i> Edit Profile Information</h4>
                            <p>Update your personal details</p>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="" id="profileForm">
                                <input type="hidden" name="update_profile" value="1">
                                
                                <div class="form-section">
                                    <h5><i class="fas fa-user"></i> Personal Information</h5>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="full_name" class="form-label">
                                                Full Name <span class="text-danger">*</span>
                                            </label>
                                            <input type="text" class="form-control" id="full_name" name="full_name" 
                                                   value="<?php echo htmlspecialchars($customer['full_name']); ?>" required>
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label for="email" class="form-label">
                                                Email Address <span class="text-danger">*</span>
                                            </label>
                                            <input type="email" class="form-control" id="email" name="email" 
                                                   value="<?php echo htmlspecialchars($customer['email']); ?>" required>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="phone" class="form-label">
                                            Phone Number <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" class="form-control" id="phone" name="phone" 
                                               value="<?php echo htmlspecialchars($customer['phone']); ?>" 
                                               placeholder="+92-300-1234567" required>
                                        <small class="form-text">Format: +92-XXX-XXXXXXX</small>
                                    </div>
                                </div>

                                <div class="form-section">
                                    <h5><i class="fas fa-map-marker-alt"></i> Address Information</h5>
                                    
                                    <div class="mb-3">
                                        <label for="address" class="form-label">
                                            Street Address <span class="text-danger">*</span>
                                        </label>
                                        <textarea class="form-control" id="address" name="address" 
                                                  rows="2" required><?php echo htmlspecialchars($customer['address']); ?></textarea>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="city_id" class="form-label">
                                                City <span class="text-danger">*</span>
                                            </label>
                                            <select class="form-select" id="city_id" name="city_id" required>
                                                <option value="">Select City</option>
                                                <?php foreach ($cities as $city): ?>
                                                    <option value="<?php echo $city['city_id']; ?>" 
                                                            <?php echo ($city['city_id'] == $customer['city_id']) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($city['city_name'] . ', ' . $city['province']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label for="postal_code" class="form-label">
                                                Postal Code <span class="text-danger">*</span>
                                            </label>
                                            <input type="text" class="form-control" id="postal_code" name="postal_code" 
                                                   value="<?php echo htmlspecialchars($customer['postal_code']); ?>" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-actions">
                                    <button type="submit" class="btn-primary">
                                        <i class="fas fa-save"></i> Save Changes
                                    </button>
                                    <button type="reset" class="btn-secondary">
                                        <i class="fas fa-undo"></i> Reset
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="profile-card mb-4">
                        <div class="card-header">
                            <h4><i class="fas fa-image"></i> Profile Picture</h4>
                            <p>Upload or change your profile image</p>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="" enctype="multipart/form-data">
                                <input type="hidden" name="upload_avatar" value="1">
                                <div class="mb-3">
                                    <label for="profile_image" class="form-label">Choose Image (JPG, PNG, GIF, max 5MB)</label>
                                    <input type="file" class="form-control" id="profile_image" name="profile_image" accept="image/*" required>
                                </div>
                                <button type="submit" class="btn-primary w-100">
                                    <i class="fas fa-upload"></i> Upload Image
                                </button>
                            </form>
                        </div>
                    </div>
                    <div class="profile-card mb-4">
                        <div class="card-header">
                            <h4><i class="fas fa-lock"></i> Change Password</h4>
                            <p>Update your account password</p>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="" id="passwordForm">
                                <input type="hidden" name="change_password" value="1">
                                
                                <div class="mb-3">
                                    <label for="current_password" class="form-label">
                                        Current Password <span class="text-danger">*</span>
                                    </label>
                                    <div class="password-input">
                                        <input type="password" class="form-control" id="current_password" 
                                               name="current_password" required>
                                        <button type="button" class="toggle-password" data-target="current_password">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="new_password" class="form-label">
                                        New Password <span class="text-danger">*</span>
                                    </label>
                                    <div class="password-input">
                                        <input type="password" class="form-control" id="new_password" 
                                               name="new_password" required>
                                        <button type="button" class="toggle-password" data-target="new_password">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div class="password-strength" id="passwordStrength">
                                        <div class="strength-bar"></div>
                                        <span class="strength-text"></span>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">
                                        Confirm New Password <span class="text-danger">*</span>
                                    </label>
                                    <div class="password-input">
                                        <input type="password" class="form-control" id="confirm_password" 
                                               name="confirm_password" required>
                                        <button type="button" class="toggle-password" data-target="confirm_password">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="password-requirements">
                                    <p><strong>Requirements:</strong></p>
                                    <ul>
                                        <li id="req-length"><i class="fas fa-circle"></i> At least 8 characters</li>
                                        <li id="req-uppercase"><i class="fas fa-circle"></i> One uppercase letter</li>
                                        <li id="req-lowercase"><i class="fas fa-circle"></i> One lowercase letter</li>
                                        <li id="req-number"><i class="fas fa-circle"></i> One number</li>
                                        <li id="req-special"><i class="fas fa-circle"></i> One special character</li>
                                    </ul>
                                </div>

                                <button type="submit" class="btn-primary w-100">
                                    <i class="fas fa-key"></i> Change Password
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="profile-card">
                        <div class="card-header">
                            <h4><i class="fas fa-info-circle"></i> Account Information</h4>
                        </div>
                        <div class="card-body">
                            <div class="info-item">
                                <span class="info-label"><i class="fas fa-calendar-alt"></i> Member Since</span>
                                <span class="info-value"><?php echo date('F j, Y', strtotime($customer['created_at'])); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label"><i class="fas fa-id-card"></i> Customer ID</span>
                                <span class="info-value">#CUS<?php echo str_pad($customer['user_id'], 4, '0', STR_PAD_LEFT); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label"><i class="fas fa-map-marker-alt"></i> Location</span>
                                <span class="info-value"><?php echo !empty($customer['city_name']) ? htmlspecialchars($customer['city_name'] . ', ' . $customer['province']) : 'Not set'; ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label"><i class="fas fa-shield-alt"></i> Account Status</span>
                                <span class="badge badge-success"><i class="fas fa-check-circle"></i> Active</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script src="../assets/js/profile.js"></script>
    
    <!-- Include NLP Chat Widget -->
    <?php include '../includes/nlp-chat-widget.php'; ?>
</body>
</html>