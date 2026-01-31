<?php
/**
 * Reset Password Page
 * Courier Management System
 * 
 * Allows users to reset their password using a secure token
 * Blue #007BFF Theme with Glassmorphism Design
 */

require_once 'includes/db.php';
require_once 'includes/config.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// If already logged in, redirect to dashboard
if (isLoggedIn()) {
    redirectToDashboard();
}

$error = '';
$success = '';
$token_valid = false;
$user_id = null;

// Get token from URL
$token = $_GET['token'] ?? '';

// Validate token
if (!empty($token)) {
    try {
        $stmt = $pdo->prepare("
            SELECT user_id, full_name, email 
            FROM users 
            WHERE reset_token = ? 
            AND reset_token_expiry > NOW() 
            AND status = 'active'
            LIMIT 1
        ");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if ($user) {
            $token_valid = true;
            $user_id = $user['user_id'];
        } else {
            $error = 'Invalid or expired reset token. Please request a new password reset.';
        }
    } catch (PDOException $e) {
        $error = 'An error occurred. Please try again later.';
        error_log('Reset password token validation error: ' . $e->getMessage());
    }
} else {
    $error = 'No reset token provided. Please use the link from your email.';
}

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password']) && $token_valid) {
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validate passwords
    if (empty($new_password)) {
        $error = 'Please enter a new password';
    } elseif (strlen($new_password) < 8) {
        $error = 'Password must be at least 8 characters long';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Passwords do not match';
    } else {
        try {
            // Hash the new password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update password and clear reset token
            $stmt = $pdo->prepare("
                UPDATE users 
                SET password = ?, reset_token = NULL, reset_token_expiry = NULL 
                WHERE user_id = ?
            ");
            $stmt->execute([$hashed_password, $user_id]);
            
            $success = 'Password has been reset successfully! You can now login with your new password.';
            $token_valid = false; // Hide the form
            
        } catch (PDOException $e) {
            $error = 'An error occurred while resetting your password. Please try again.';
            error_log('Password reset error: ' . $e->getMessage());
        }
    }
}

$page_title = 'Reset Password';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - <?php echo SITE_NAME; ?></title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/glassmorphism.css">
    <link rel="stylesheet" href="assets/css/login.css">
    
    <style>
        .reset-password-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            position: relative;
            overflow: hidden;
        }
        
        .reset-password-container {
            max-width: 500px;
            width: 100%;
            padding: 20px;
            z-index: 10;
        }
        
        .reset-password-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.37);
            border: 1px solid rgba(255, 255, 255, 0.18);
        }
        
        .reset-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .reset-header .icon-wrapper {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #007BFF 0%, #0056b3 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 10px 30px rgba(0, 123, 255, 0.3);
        }
        
        .reset-header .icon-wrapper i {
            font-size: 36px;
            color: white;
        }
        
        .reset-header h2 {
            font-size: 28px;
            font-weight: 700;
            color: #0E0E0E;
            margin-bottom: 10px;
        }
        
        .reset-header p {
            color: #666;
            font-size: 14px;
            line-height: 1.6;
        }
        
        .form-control {
            height: 50px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 0 20px;
            font-size: 15px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: #007BFF;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.15);
        }
        
        .btn-primary {
            height: 50px;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            background: linear-gradient(135deg, #007BFF 0%, #0056b3 100%);
            border: none;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(0, 123, 255, 0.4);
        }
        
        .back-to-login {
            text-align: center;
            margin-top: 20px;
        }
        
        .back-to-login a {
            color: #007BFF;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .back-to-login a:hover {
            color: #0056b3;
        }
        
        .success-message {
            background: rgba(40, 167, 69, 0.1);
            border: 2px solid #28a745;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .success-message i {
            font-size: 48px;
            color: #28a745;
            margin-bottom: 15px;
        }
        
        .success-message h4 {
            color: #28a745;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .success-message p {
            color: #155724;
            margin-bottom: 0;
        }
        
        .password-strength {
            margin-top: 5px;
            font-size: 12px;
        }
        
        .strength-weak { color: #dc3545; }
        .strength-medium { color: #ffc107; }
        .strength-strong { color: #28a745; }
        
        /* Background Animation */
        .background-animation {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            z-index: 1;
        }
        
        .floating-shape {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            animation: float 20s infinite ease-in-out;
        }
        
        .shape-1 {
            width: 300px;
            height: 300px;
            top: -100px;
            left: -100px;
            animation-delay: 0s;
        }
        
        .shape-2 {
            width: 200px;
            height: 200px;
            bottom: -50px;
            right: -50px;
            animation-delay: 5s;
        }
        
        .shape-3 {
            width: 150px;
            height: 150px;
            top: 50%;
            right: 10%;
            animation-delay: 10s;
        }
        
        .shape-4 {
            width: 250px;
            height: 250px;
            bottom: 20%;
            left: 10%;
            animation-delay: 15s;
        }
        
        @keyframes float {
            0%, 100% {
                transform: translate(0, 0) rotate(0deg);
            }
            25% {
                transform: translate(20px, -20px) rotate(90deg);
            }
            50% {
                transform: translate(-20px, 20px) rotate(180deg);
            }
            75% {
                transform: translate(20px, 20px) rotate(270deg);
            }
        }
        
        @media (max-width: 576px) {
            .reset-password-card {
                padding: 30px 20px;
            }
            
            .reset-header h2 {
                font-size: 24px;
            }
            
            .reset-header .icon-wrapper {
                width: 60px;
                height: 60px;
            }
            
            .reset-header .icon-wrapper i {
                font-size: 28px;
            }
        }
    </style>
</head>
<body class="reset-password-page">
    
    <!-- Animated Background -->
    <div class="background-animation">
        <div class="floating-shape shape-1"></div>
        <div class="floating-shape shape-2"></div>
        <div class="floating-shape shape-3"></div>
        <div class="floating-shape shape-4"></div>
    </div>
    
    <div class="reset-password-container">
        <div class="reset-password-card">
            
            <?php if ($success): ?>
                <!-- Success Message -->
                <div class="success-message">
                    <i class="fas fa-check-circle"></i>
                    <h4>Password Reset Successfully!</h4>
                    <p><?php echo $success; ?></p>
                </div>
                
                <div class="back-to-login">
                    <a href="login.php">
                        <i class="fas fa-arrow-left me-2"></i>Back to Login
                    </a>
                </div>
            <?php elseif ($token_valid): ?>
                <!-- Reset Form -->
                <div class="reset-header">
                    <div class="icon-wrapper">
                        <i class="fas fa-lock"></i>
                    </div>
                    <h2>Reset Your Password</h2>
                    <p>Enter your new password below. Make sure it's strong and secure.</p>
                </div>
                
                <!-- Error Alert -->
                <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <strong>Error!</strong> <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="" id="resetPasswordForm">
                    <input type="hidden" name="reset_password" value="1">
                    
                    <!-- New Password Field -->
                    <div class="mb-4">
                        <label for="new_password" class="form-label">New Password</label>
                        <input 
                            type="password" 
                            class="form-control" 
                            id="new_password" 
                            name="new_password" 
                            placeholder="Enter your new password"
                            required
                            autofocus
                        >
                        <div class="password-strength" id="passwordStrength"></div>
                    </div>
                    
                    <!-- Confirm Password Field -->
                    <div class="mb-4">
                        <label for="confirm_password" class="form-label">Confirm New Password</label>
                        <input 
                            type="password" 
                            class="form-control" 
                            id="confirm_password" 
                            name="confirm_password" 
                            placeholder="Confirm your new password"
                            required
                        >
                        <div class="password-strength" id="passwordMatch"></div>
                    </div>
                    
                    <!-- Submit Button -->
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-save me-2"></i>Reset Password
                    </button>
                </form>
                
                <!-- Back to Login -->
                <div class="back-to-login">
                    <a href="login.php">
                        <i class="fas fa-arrow-left me-2"></i>Back to Login
                    </a>
                </div>
            <?php else: ?>
                <!-- Invalid Token -->
                <div class="reset-header">
                    <div class="icon-wrapper" style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <h2>Invalid Reset Link</h2>
                    <p><?php echo $error; ?></p>
                </div>
                
                <div class="back-to-login">
                    <a href="forgot-password.php">
                        <i class="fas fa-arrow-left me-2"></i>Request New Reset Link
                    </a>
                </div>
            <?php endif; ?>
            
        </div>
        
        <!-- Additional Help -->
        <div class="text-center mt-3">
            <p style="color: white; font-size: 14px;">
                Need help? <a href="contact.php" style="color: white; text-decoration: underline;">Contact Support</a>
            </p>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Form Validation -->
    <script>
        document.getElementById('resetPasswordForm')?.addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (!newPassword) {
                e.preventDefault();
                alert('Please enter a new password');
                return false;
            }
            
            if (newPassword.length < 8) {
                e.preventDefault();
                alert('Password must be at least 8 characters long');
                return false;
            }
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match');
                return false;
            }
        });
        
        // Password strength checker
        document.getElementById('new_password')?.addEventListener('input', function() {
            const password = this.value;
            const strengthDiv = document.getElementById('passwordStrength');
            
            let strength = 0;
            let strengthText = '';
            let strengthClass = '';
            
            if (password.length >= 8) strength++;
            if (/[a-z]/.test(password)) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            if (strength < 2) {
                strengthText = 'Weak password';
                strengthClass = 'strength-weak';
            } else if (strength < 4) {
                strengthText = 'Medium strength';
                strengthClass = 'strength-medium';
            } else {
                strengthText = 'Strong password';
                strengthClass = 'strength-strong';
            }
            
            strengthDiv.innerHTML = strengthText;
            strengthDiv.className = 'password-strength ' + strengthClass;
        });
        
        // Password match checker
        document.getElementById('confirm_password')?.addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            const matchDiv = document.getElementById('passwordMatch');
            
            if (confirmPassword && newPassword !== confirmPassword) {
                matchDiv.innerHTML = 'Passwords do not match';
                matchDiv.className = 'password-strength strength-weak';
            } else if (confirmPassword && newPassword === confirmPassword) {
                matchDiv.innerHTML = 'Passwords match';
                matchDiv.className = 'password-strength strength-strong';
            } else {
                matchDiv.innerHTML = '';
                matchDiv.className = 'password-strength';
            }
        });
    </script>
</body>
</html>
