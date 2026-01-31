<?php
/**
 * Customer Registration Page
 * Professional registration with Pakistani cities, phone formatting, and strong validation
 */

require_once 'includes/db.php';
require_once 'includes/config.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'];
    if ($role === 'admin') {
        header('Location: admin/dashboard.php');
    } elseif ($role === 'agent') {
        header('Location: agent/dashboard.php');
    } else {
        header('Location: customer/dashboard.php');
    }
    exit;
}

// Initialize variables
$errors = [];
$success = false;

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Sanitize inputs
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $city_id = intval($_POST['city_id'] ?? 0);
    $address = trim($_POST['address'] ?? '');
    $postal_code = trim($_POST['postal_code'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $terms = isset($_POST['terms']);
    
    // Server-side validation
    if (empty($full_name) || strlen($full_name) < 3) {
        $errors[] = "Full name must be at least 3 characters long.";
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    
    // Check if email already exists
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = "This email is already registered. Please login instead.";
        }
    }
    
    // Pakistani phone validation (should be 11 digits after +92)
    $phone_cleaned = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($phone_cleaned) < 10 || strlen($phone_cleaned) > 11) {
        $errors[] = "Please enter a valid Pakistani phone number.";
    }
    
    if ($city_id <= 0) {
        $errors[] = "Please select a city.";
    }
    
    if (empty($address) || strlen($address) < 10) {
        $errors[] = "Address must be at least 10 characters long.";
    }
    
    if (empty($postal_code) || strlen($postal_code) < 5) {
        $errors[] = "Please enter a valid postal code.";
    }
    
    // Password strength validation
    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long.";
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter.";
    } elseif (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Password must contain at least one lowercase letter.";
    } elseif (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain at least one number.";
    } elseif (!preg_match('/[@$!%*?&#]/', $password)) {
        $errors[] = "Password must contain at least one special character (@$!%*?&#).";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }
    
    if (!$terms) {
        $errors[] = "You must accept the terms and conditions.";
    }
    
    // If no errors, register the user
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            
            // Insert into users table
            $stmt = $pdo->prepare("
                INSERT INTO users (full_name, email, phone, password, role, status, created_at) 
                VALUES (?, ?, ?, ?, 'customer', 'active', NOW())
            ");
            
            $stmt->execute([
                $full_name,
                $email,
                $phone,
                $hashed_password
            ]);
            
            $user_id = $pdo->lastInsertId();
            
            // Insert into customers table with address details
            $stmt = $pdo->prepare("
                INSERT INTO customers (user_id, address, city_id, postal_code, created_at) 
                VALUES (?, ?, ?, ?, NOW())
            ");
            
            $stmt->execute([
                $user_id,
                $address,
                $city_id,
                $postal_code
            ]);
            
            $pdo->commit();
            $success = true;
            
            // Auto-login after registration
            $_SESSION['user_id'] = $user_id;
            $_SESSION['email'] = $email;
            $_SESSION['full_name'] = $full_name;
            $_SESSION['role'] = 'customer';
            
            // Redirect to customer dashboard after 2 seconds
            header("refresh:2;url=customer/dashboard.php");
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Registration failed. Please try again.";
            error_log("Registration error: " . $e->getMessage());
        }
    }
}

// Get all Pakistani cities for dropdown
$cities = getAllCities();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - <?= SITE_NAME ?></title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/glassmorphism.css">
    <link rel="stylesheet" href="assets/css/navbar.css">
    <link rel="stylesheet" href="assets/css/footer.css">
    <link rel="stylesheet" href="assets/css/register.css">
</head>
<body class="register-page">
    
    <!-- Animated Background -->
    <div class="background-animation">
        <div class="floating-shape shape-1"></div>
        <div class="floating-shape shape-2"></div>
        <div class="floating-shape shape-3"></div>
        <div class="floating-shape shape-4"></div>
    </div>
    
    <div class="register-container">
        <div class="register-wrapper">
            
            <!-- Left Side - Registration Form -->
            <div class="register-form-section">
                <div class="glass-card register-card">
                    <div class="register-header">
                        <h2>Join Us Today</h2>
                        <p>Create your account to get started</p>
                    </div>
                        
                        <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= htmlspecialchars($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                        <div class="alert alert-success" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            Registration successful! Redirecting to dashboard...
                        </div>
                        <?php endif; ?>
                        
                        <form id="registerForm" method="POST" action="" novalidate>
                            <!-- Personal Information -->
                            <div class="form-section">
                                <h6 class="section-title">
                                    <i class="fas fa-user me-2"></i>Personal Information
                                </h6>
                                
                                <div class="mb-1">
                                    <label for="full_name" class="form-label">
                                        Full Name <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text glass-input">
                                            <i class="fas fa-user"></i>
                                        </span>
                                        <input type="text" class="form-control glass-input" id="full_name" name="full_name" 
                                               placeholder="Enter your full name" required value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
                                    </div>
                                    <div class="invalid-feedback"></div>
                                </div>
                                
                                <div class="mb-1">
                                    <label for="email" class="form-label">
                                        Email Address <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text glass-input">
                                            <i class="fas fa-envelope"></i>
                                        </span>
                                        <input type="email" class="form-control glass-input" id="email" name="email" 
                                               placeholder="your.email@example.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                                    </div>
                                    <div class="invalid-feedback"></div>
                                </div>
                                
                                <div class="mb-1">
                                    <label for="phone" class="form-label">
                                        Phone Number <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text glass-input">
                                            <i class="fas fa-phone"></i>
                                        </span>
                                        <input type="text" class="form-control glass-input" id="phone" name="phone" 
                                               placeholder="+92-XXX-XXXXXXX" required value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                                    </div>
                                    <small class="form-text text-muted">Format: +92-XXX-XXXXXXX</small>
                                    <div class="invalid-feedback"></div>
                                </div>
                            </div>
                            
                            <!-- Address Information -->
                            <div class="form-section">
                                <h6 class="section-title">
                                    <i class="fas fa-location-dot me-2"></i>Address Details
                                </h6>
                                
                                <div class="mb-1">
                                    <label for="city_id" class="form-label">
                                        City <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text glass-input">
                                            <i class="fas fa-city"></i>
                                        </span>
                                        <select class="form-select glass-input" id="city_id" name="city_id" required>
                                            <option value="">Select your city</option>
                                            <?php foreach ($cities as $city): ?>
                                                <option value="<?= $city['city_id'] ?>" <?= (isset($_POST['city_id']) && $_POST['city_id'] == $city['city_id']) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($city['city_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="invalid-feedback"></div>
                                </div>
                                
                                <div class="mb-1">
                                    <label for="address" class="form-label">
                                        Complete Address <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text glass-input">
                                            <i class="fas fa-map-marker-alt"></i>
                                        </span>
                                        <textarea class="form-control glass-input" id="address" name="address" rows="2" 
                                                  placeholder="House/Flat No, Street, Area" required><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
                                    </div>
                                    <div class="invalid-feedback"></div>
                                </div>
                                
                                <div class="mb-1">
                                    <label for="postal_code" class="form-label">
                                        Postal Code <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text glass-input">
                                            <i class="fas fa-mailbox"></i>
                                        </span>
                                        <input type="text" class="form-control glass-input" id="postal_code" name="postal_code" 
                                               placeholder="e.g., 75500" required value="<?= htmlspecialchars($_POST['postal_code'] ?? '') ?>">
                                    </div>
                                    <div class="invalid-feedback"></div>
                                </div>
                            </div>
                            
                            <!-- Security -->
                            <div class="form-section">
                                <h6 class="section-title">
                                    <i class="fas fa-lock me-2"></i>Security
                                </h6>
                                
                                <div class="mb-1">
                                    <label for="password" class="form-label">
                                        Password <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text glass-input">
                                            <i class="fas fa-lock"></i>
                                        </span>
                                        <input type="password" class="form-control glass-input" id="password" name="password" 
                                               placeholder="Create strong password" required>
                                        <button class="btn glass-input" type="button" id="togglePassword">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div class="password-strength mt-2">
                                        <div class="strength-bar">
                                            <div class="strength-fill" id="strengthFill"></div>
                                        </div>
                                        <small class="strength-text" id="strengthText">Password strength</small>
                                    </div>
                                    <small class="form-text text-muted">
                                        Must contain: 8+ characters, uppercase, lowercase, number, special char (@$!%*?&#)
                                    </small>
                                    <div class="invalid-feedback"></div>
                                </div>
                                
                                <div class="mb-1">
                                    <label for="confirm_password" class="form-label">
                                        Confirm Password <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text glass-input">
                                            <i class="fas fa-lock"></i>
                                        </span>
                                        <input type="password" class="form-control glass-input" id="confirm_password" name="confirm_password" 
                                               placeholder="Re-enter password" required>
                                        <button class="btn glass-input" type="button" id="toggleConfirmPassword">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div class="invalid-feedback"></div>
                                </div>
                            </div>
                            
                            <!-- Terms & Conditions -->
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="terms" name="terms" required>
                                <label class="form-check-label" for="terms">
                                    I agree to the <a href="#" class="text-primary">Terms & Conditions</a> 
                                    and <a href="#" class="text-primary">Privacy Policy</a>
                                </label>
                                <div class="invalid-feedback"></div>
                            </div>
                            
                            <!-- Submit Button -->
                            <button type="submit" class="btn btn-primary w-100 btn-lg glass-btn" id="submitBtn">
                                <i class="fas fa-user-plus me-2"></i>Create Account
                            </button>
                        </form>
                        
                        <div class="register-footer">
                            <p>Already have an account? <a href="login.php" class="text-primary">Login here</a></p>
                        </div>
                    </div>
                </div>
            
            <!-- Right Side - Branding -->
            <div class="register-brand">
                <div class="brand-content">
                    <div class="logo-section">
                        <h1 class="brand-logo">Swift Courier</h1>
                        <p class="brand-tagline">Start Your Journey with Pakistan's Trusted Courier Service</p>
                    </div>
                    
                    <div class="benefits-list">
                        <div class="benefit-item">
                            <div class="benefit-icon">
                                <i class="fas fa-user-check"></i>
                            </div>
                            <div class="benefit-text">
                                <h4>Easy Registration</h4>
                                <p>Quick and simple signup process</p>
                            </div>
                        </div>
                        <div class="benefit-item">
                            <div class="benefit-icon">
                                <i class="fas fa-box-open"></i>
                            </div>
                            <div class="benefit-text">
                                <h4>Book Instantly</h4>
                                <p>Send packages anywhere in Pakistan</p>
                            </div>
                        </div>
                        <div class="benefit-item">
                            <div class="benefit-icon">
                                <i class="fas fa-chart-line"></i>
                            </div>
                            <div class="benefit-text">
                                <h4>Track in Real-Time</h4>
                                <p>Monitor your shipments 24/7</p>
                            </div>
                        </div>
                        <div class="benefit-item">
                            <div class="benefit-icon">
                                <i class="fas fa-headset"></i>
                            </div>
                            <div class="benefit-text">
                                <h4>24/7 Support</h4>
                                <p>We're here to help anytime</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="trust-badges">
                        <div class="badge-item">
                            <i class="fas fa-shield-alt"></i>
                            <span>Secure Platform</span>
                        </div>
                        <div class="badge-item">
                            <i class="fas fa-users"></i>
                            <span>10,000+ Customers</span>
                        </div>
                    </div>
                </div>
            </div>
            
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script src="assets/js/register.js"></script>
</body>
</html>
