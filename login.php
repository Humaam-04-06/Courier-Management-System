<?php
/**
 * Login Page - Universal Login for Admin, Agent, and Customer
 * Modern Glassmorphism Design with Dynamic Authentication
 */

require_once 'includes/db.php';
require_once 'includes/config.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';
require_once 'includes/email-functions.php';

// If already logged in, redirect to appropriate dashboard
if (isLoggedIn()) {
    redirectToDashboard();
}

$error = '';
$success = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    // Validate inputs
    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address';
    } else {
        // Authenticate user
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND status = 'active' LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // Login successful
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['profile_image'] = $user['profile_image'];
                $_SESSION['logged_in'] = true;
                $_SESSION['last_activity'] = time();
                
                // Handle remember me
                if ($remember) {
                    $token = bin2hex(random_bytes(32));
                    setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/');
                    
                    // Store token in database (if remember_token column exists)
                    try {
                        $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE user_id = ?");
                        $stmt->execute([$user['user_id']]);
                    } catch (PDOException $e) {
                        // Column might not exist, skip
                    }
                }
                
                // Update last login
                $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE user_id = ?");
                $stmt->execute([$user['user_id']]);

                // Send login notification email (non-blocking best-effort)
                try {
                    $loginContent = '<h2>Login Notification</h2>'
                        . '<p>Dear ' . htmlspecialchars($user['full_name']) . ',</p>'
                        . '<p>Your account has just signed in to ' . SITE_NAME . '.</p>'
                        . '<div class="tracking-box">'
                        . '<div class="info-label">Login Details</div>'
                        . '<div class="info-value">Date: ' . date('Y-m-d H:i:s') . ' (server time)</div>'
                        . '<div class="info-value">IP: ' . htmlspecialchars($_SERVER['REMOTE_ADDR'] ?? 'N/A') . '</div>'
                        . '</div>'
                        . '<p>If this wasn\'t you, please reset your password immediately.</p>';
                    $loginHtml = getEmailTemplate($loginContent, 'Login Notification');
                    @sendEmail($user['email'], 'Login Notification - ' . SITE_NAME, $loginHtml, $user['full_name']);
                } catch (Throwable $e) {
                    // ignore email errors to not affect login
                }
                
                // Redirect to appropriate dashboard
                redirectToDashboard();
                exit;
            } else {
                $error = 'Invalid email or password';
            }
        } catch (PDOException $e) {
            $error = 'Login failed. Please try again.';
            error_log($e->getMessage());
        }
    }
}

// Check for messages from URL
if (isset($_GET['registered'])) {
    $success = 'Registration successful! Please login to continue.';
}
if (isset($_GET['logout'])) {
    $success = 'You have been logged out successfully.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo SITE_NAME; ?></title>
    
    <!-- CSS Files -->
     <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/glassmorphism.css">
    <link rel="stylesheet" href="assets/css/login.css">
</head>
<body class="login-page">
    
    <!-- Animated Background -->
    <div class="background-animation">
        <div class="floating-shape shape-1"></div>
        <div class="floating-shape shape-2"></div>
        <div class="floating-shape shape-3"></div>
        <div class="floating-shape shape-4"></div>
    </div>
    
    <div class="login-container">
        <div class="login-wrapper">
            
            <!-- Left Side - Branding -->
            <div class="login-brand">
                <div class="brand-content">
                    <div class="logo-section">
                        <h1 class="brand-logo"><?php echo SITE_NAME; ?></h1>
                        <p class="brand-tagline">Fast, Secure & Reliable Courier Services</p>
                    </div>
                    
                    <div class="features-list">
                        <div class="feature-item">
                            <div class="feature-icon">✓</div>
                            <div class="feature-text">
                                <h4>Real-Time Tracking</h4>
                                <p>Track your packages 24/7</p>
                            </div>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon">✓</div>
                            <div class="feature-text">
                                <h4>Nationwide Coverage</h4>
                                <p>Service across Pakistan</p>
                            </div>
                        </div>
                        <div class="feature-item">
                            <div class="feature-icon">✓</div>
                            <div class="feature-text">
                                <h4>Secure Delivery</h4>
                                <p>Your packages are safe with us</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Right Side - Login Form -->
            <div class="login-form-section">
                <div class="glass-card login-card">
                    <div class="login-header">
                        <h2>Welcome Back</h2>
                        <p>Sign in to access your account</p>
                    </div>
                    
                    <!-- Alert Messages -->
                    <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong>Error!</strong> <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <strong>Success!</strong> <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Login Form -->
                    <form method="POST" action="" id="loginForm" class="needs-validation" novalidate>
                        <input type="hidden" name="login" value="1">
                        
                        <!-- Email Field -->
                        <div class="form-group mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <input 
                                type="email" 
                                class="form-control glass-input" 
                                id="email" 
                                name="email" 
                                placeholder="Enter your email"
                                value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                                required
                            >
                            <div class="invalid-feedback">Please enter a valid email address.</div>
                        </div>
                        
                        <!-- Password Field -->
                        <div class="form-group mb-3">
                            <label for="password" class="form-label">Password</label>
                            <div class="password-wrapper">
                                <input 
                                    type="password" 
                                    class="form-control glass-input" 
                                    id="password" 
                                    name="password" 
                                    placeholder="Enter your password"
                                    required
                                >
                                <button type="button" class="password-toggle" id="togglePassword">
                                    <i class="fas fa-eye" id="eyeIcon"></i>
                                </button>

                            </div>
                            <div class="invalid-feedback">Please enter your password.</div>
                        </div>
                        
                        <!-- Remember Me & Forgot Password -->
                        <div class="form-options mb-4">
                            <div class="form-check">
                                <input 
                                    type="checkbox" 
                                    class="form-check-input" 
                                    id="remember" 
                                    name="remember"
                                require>
                                <label class="form-check-label" for="remember" required>
                                    Remember me
                                </label>
                            </div>
                            <a href="forgot-password.php" class="forgot-link">Forgot Password?</a>
                        </div>
                        
                        <!-- Submit Button -->
                        <button type="submit" class="btn btn-primary btn-login w-100">
                            <span class="btn-text">Sign In</span>
                            <span class="btn-loader" style="display: none;">
                                <span class="spinner-border spinner-border-sm"></span> Signing in...
                            </span>
                        </button>
                    </form>
                    
                    <!-- Divider -->
                    <div class="divider my-4">
                        <span>OR</span>
                    </div>
                    
                    <!-- Quick Login Demos -->
                    <!-- <div class="quick-login-section">
                        <p class="quick-login-title">Quick Login (Demo)</p>
                        <div class="quick-login-buttons">
                            <button type="button" class="btn btn-outline-primary btn-sm quick-login-btn" data-email="admin@cms.com" data-role="Admin">
                                Login as Admin
                            </button>
                            <button type="button" class="btn btn-outline-primary btn-sm quick-login-btn" data-email="asif.khan@cms.com" data-role="Agent">
                                Login as Agent
                            </button>
                            <button type="button" class="btn btn-outline-primary btn-sm quick-login-btn" data-email="ahmad.hassan@gmail.com" data-role="Customer">
                                Login as Customer
                            </button>
                        </div>
                        <p class="demo-note">All demo passwords: <code>Admin@123</code></p>
                    </div> -->
                    
                    <!-- Register Link -->
                    <div class="register-link text-center mt-4">
                        <p>Don't have an account? <a href="register.php" class="link-primary">Register here</a></p>
                    </div>
                    
                    <!-- Back to Home -->
                    <div class="back-home text-center mt-3">
                        <a href="index.php" class="text-muted">← Back to Home</a>
                    </div>
                </div>
            </div>
            
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/login.js"></script>
</body>
</html>
