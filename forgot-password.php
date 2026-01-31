<?php
/**
 * Forgot Password Page
 * Courier Management System
 * 
 * Allows users to reset their password via email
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
$email_sent = false;

// Handle password reset request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $email = sanitizeInput($_POST['email'] ?? '');
    
    // Validate email
    if (empty($email)) {
        $error = 'Please enter your email address';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address';
    } else {
        try {
            // Check if email exists
            $stmt = $pdo->prepare("SELECT user_id, full_name, email FROM users WHERE email = ? AND status = 'active' LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Generate reset token
                $reset_token = bin2hex(random_bytes(32));
                $token_expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // Store token in database
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET reset_token = ?, reset_token_expiry = ? 
                    WHERE user_id = ?
                ");
                $stmt->execute([$reset_token, $token_expiry, $user['user_id']]);
                
                // Build reset link
                $reset_link = BASE_URL . "reset-password.php?token=" . $reset_token;
                
                // Send password reset email
                try {
                    // Include email functions if available
                    if (file_exists('includes/email-functions.php')) {
                        require_once 'includes/email-functions.php';
                        
                        $subject = "Password Reset Request - " . SITE_NAME;
                        $message = "
                            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background: #f8f9fa;'>
                                <div style='background: white; border-radius: 10px; padding: 30px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);'>
                                    <div style='text-align: center; margin-bottom: 30px;'>
                                        <h1 style='color: #007BFF; margin: 0; font-size: 28px;'>" . SITE_NAME . "</h1>
                                        <p style='color: #666; margin: 5px 0 0 0;'>Password Reset Request</p>
                                    </div>
                                    
                                    <h2 style='color: #0E0E0E; margin-bottom: 20px;'>Reset Your Password</h2>
                                    
                                    <p style='color: #333; line-height: 1.6; margin-bottom: 20px;'>
                                        Hi <strong>{$user['full_name']}</strong>,
                                    </p>
                                    
                                    <p style='color: #333; line-height: 1.6; margin-bottom: 20px;'>
                                        We received a request to reset your password for your " . SITE_NAME . " account. 
                                        Click the button below to reset your password:
                                    </p>
                                    
                                    <div style='text-align: center; margin: 30px 0;'>
                                        <a href='{$reset_link}' style='background: #007BFF; color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; display: inline-block; font-weight: 600; font-size: 16px; box-shadow: 0 4px 6px rgba(0,123,255,0.3);'>
                                            Reset My Password
                                        </a>
                                    </div>
                                    
                                    <p style='color: #666; font-size: 14px; margin-bottom: 20px;'>
                                        Or copy and paste this link into your browser:<br>
                                        <a href='{$reset_link}' style='color: #007BFF; word-break: break-all;'>{$reset_link}</a>
                                    </p>
                                    
                                    <div style='background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 5px; padding: 15px; margin: 20px 0;'>
                                        <p style='color: #856404; margin: 0; font-size: 14px;'>
                                            <strong>Important:</strong> This link will expire in 1 hour for security reasons.
                                        </p>
                                    </div>
                                    
                                    <p style='color: #666; font-size: 14px; margin-bottom: 0;'>
                                        If you didn't request this password reset, please ignore this email. 
                                        Your password will remain unchanged.
                                    </p>
                                    
                                    <hr style='border: none; border-top: 1px solid #eee; margin: 30px 0 20px 0;'>
                                    
                                    <p style='color: #999; font-size: 12px; text-align: center; margin: 0;'>
                                        This is an automated email from " . SITE_NAME . "<br>
                                        " . SITE_ADDRESS . "
                                    </p>
                                </div>
                            </div>
                        ";
                        
                        // Send email using the email function
                        $emailSent = sendCustomEmail($user['email'], $subject, $message);
                        
                        if ($emailSent) {
                            $success = 'Password reset instructions have been sent to your email address.';
                        } else {
                            $success = 'Password reset link generated. Please check your email or contact support if you don\'t receive it.';
                        }
                    } else {
                        // Fallback: just show the reset link for development
                        $success = 'Password reset link generated. For development: <a href="' . $reset_link . '" target="_blank">Click here to reset</a>';
                    }
                    
                    $email_sent = true;
                    
                    // Log the reset token for development (remove in production)
                    error_log("Password reset token for {$email}: {$reset_token}");
                    error_log("Reset link: {$reset_link}");
                    
                } catch (Exception $e) {
                    $success = 'Password reset link generated. Please check your email or contact support if you don\'t receive it.';
                    $email_sent = true;
                    error_log("Email sending error: " . $e->getMessage());
                }
                
            } else {
                // Don't reveal if email exists or not (security best practice)
                $success = 'If this email is registered, you will receive password reset instructions.';
                $email_sent = true;
            }
        } catch (PDOException $e) {
            $error = 'An error occurred. Please try again later.';
            error_log('Forgot password error: ' . $e->getMessage());
        }
    }
}

$page_title = 'Forgot Password';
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
        .forgot-password-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #0E0E0E 0%, #1a1a1a 50%, #0E0E0E 100%);
            position: relative;
            overflow: hidden;
        }
        
        .forgot-password-container {
            max-width: 500px;
            width: 100%;
            padding: 20px;
            z-index: 10;
        }
        
        .forgot-password-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.37);
            border: 1px solid rgba(255, 255, 255, 0.18);
        }
        
        .forgot-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .forgot-header .icon-wrapper {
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
        
        .forgot-header .icon-wrapper i {
            font-size: 36px;
            color: white;
        }
        
        .forgot-header h2 {
            font-size: 28px;
            font-weight: 700;
            color: #0E0E0E;
            margin-bottom: 10px;
        }
        
        .forgot-header p {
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
            .forgot-password-card {
                padding: 30px 20px;
            }
            
            .forgot-header h2 {
                font-size: 24px;
            }
            
            .forgot-header .icon-wrapper {
                width: 60px;
                height: 60px;
            }
            
            .forgot-header .icon-wrapper i {
                font-size: 28px;
            }
        }
    </style>
</head>
<body class="forgot-password-page">
    
    <!-- Animated Background -->
    <div class="background-animation">
        <div class="floating-shape shape-1"></div>
        <div class="floating-shape shape-2"></div>
        <div class="floating-shape shape-3"></div>
        <div class="floating-shape shape-4"></div>
    </div>
    
    <div class="forgot-password-container">
        <div class="forgot-password-card">
            
            <?php if ($email_sent): ?>
                <!-- Success Message -->
                <div class="success-message">
                    <i class="fas fa-check-circle"></i>
                    <h4>Email Sent!</h4>
                    <p><?php echo $success; ?></p>
                </div>
                
                <div class="back-to-login">
                    <a href="login.php">
                        <i class="fas fa-arrow-left me-2"></i>Back to Login
                    </a>
                </div>
            <?php else: ?>
                <!-- Header -->
                <div class="forgot-header">
                    <div class="icon-wrapper">
                        <i class="fas fa-key"></i>
                    </div>
                    <h2>Forgot Password?</h2>
                    <p>No worries! Enter your email address and we'll send you instructions to reset your password.</p>
                </div>
                
                <!-- Error Alert -->
                <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <strong>Error!</strong> <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <!-- Reset Form -->
                <form method="POST" action="" id="forgotPasswordForm">
                    <input type="hidden" name="reset_password" value="1">
                    
                    <!-- Email Field -->
                    <div class="mb-4">
                        <label for="email" class="form-label">Email Address</label>
                        <input 
                            type="email" 
                            class="form-control" 
                            id="email" 
                            name="email" 
                            placeholder="Enter your registered email"
                            value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                            required
                            autofocus
                        >
                    </div>
                    
                    <!-- Submit Button -->
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-paper-plane me-2"></i>Send Reset Link
                    </button>
                </form>
                
                <!-- Back to Login -->
                <div class="back-to-login">
                    <a href="login.php">
                        <i class="fas fa-arrow-left me-2"></i>Back to Login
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
        document.getElementById('forgotPasswordForm')?.addEventListener('submit', function(e) {
            const email = document.getElementById('email').value;
            
            if (!email) {
                e.preventDefault();
                alert('Please enter your email address');
                return false;
            }
            
            // Basic email validation
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                e.preventDefault();
                alert('Please enter a valid email address');
                return false;
            }
        });
    </script>
</body>
</html>
