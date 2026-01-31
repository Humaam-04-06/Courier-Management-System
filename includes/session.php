<?php
/**
 * Session Management File
 * Courier Management System
 * 
 * Handles secure session initialization and management
 */

// Prevent direct access
if (!defined('CONFIG_LOADED')) {
    die('Direct access not permitted');
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    // Session configuration for security
    ini_set('session.cookie_httponly', 1);  // Prevent JavaScript access to cookies
    ini_set('session.cookie_secure', 0);     // Set to 1 if using HTTPS
    ini_set('session.use_strict_mode', 1);   // Prevent session fixation
    ini_set('session.use_only_cookies', 1);  // Only use cookies, not URL parameters
    
    // Start the session
    session_start();
    
    // Regenerate session ID periodically (every 30 minutes)
    if (!isset($_SESSION['created'])) {
        $_SESSION['created'] = time();
    } else if (time() - $_SESSION['created'] > 1800) {
        // Session started more than 30 minutes ago
        session_regenerate_id(true);
        $_SESSION['created'] = time();
    }
    
    // Check session timeout
    if (isset($_SESSION['last_activity'])) {
        $elapsed = time() - $_SESSION['last_activity'];
        
        if ($elapsed > SESSION_TIMEOUT) {
            // Session expired
            session_unset();
            session_destroy();
            
            // Redirect to login with message
            if (!isset($_SESSION)) {
                session_start();
            }
            $_SESSION['error_message'] = 'Your session has expired. Please login again.';
            header('Location: ' . BASE_URL . 'login.php');
            exit();
        }
    }
    
    // Update last activity time
    $_SESSION['last_activity'] = time();
}

/**
 * Check if user session is valid
 * @return bool True if valid session
 */
function isValidSession() {
    return isset($_SESSION['user_id']) && 
           isset($_SESSION['role']) && 
           isset($_SESSION['email']);
}

/**
 * Destroy current session
 */
function destroySession() {
    $_SESSION = array();
    
    // Delete session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
}

/**
 * Login user and create session
 * @param array $user User data from database
 * @param bool $rememberMe Remember me checkbox
 */
function loginUser($user, $rememberMe = false) {
    // Regenerate session ID for security
    session_regenerate_id(true);
    
    // Store user data in session
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['profile_image'] = $user['profile_image'];
    $_SESSION['logged_in'] = true;
    $_SESSION['login_time'] = time();
    $_SESSION['last_activity'] = time();
    $_SESSION['created'] = time();
    
    // Update last login in database
    global $pdo;
    $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE user_id = ?");
    $stmt->execute([$user['user_id']]);
    
    // Handle remember me
    if ($rememberMe) {
        $token = bin2hex(random_bytes(32));
        $expiry = time() + REMEMBER_ME_DURATION;
        
        setcookie('remember_token', $token, $expiry, '/', '', false, true);
        setcookie('remember_user', $user['user_id'], $expiry, '/', '', false, true);
        
        // Store token in database (you can create a remember_tokens table for production)
        $_SESSION['remember_token'] = $token;
    }
}

/**
 * Logout user
 */
function logoutUser() {
    // Clear remember me cookies
    if (isset($_COOKIE['remember_token'])) {
        setcookie('remember_token', '', time() - 3600, '/');
        setcookie('remember_user', '', time() - 3600, '/');
    }
    
    // Destroy session
    destroySession();
}

/**
 * Check remember me and auto-login
 */
/*
function checkRememberMe() {
    if (!isLoggedIn() && isset($_COOKIE['remember_token']) && isset($_COOKIE['remember_user'])) {
        global $pdo;
        
        $userId = $_COOKIE['remember_user'];
        $token = $_COOKIE['remember_token'];
        
        // Fetch user from database
        $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ? AND status = 'active'");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Auto-login user
            loginUser($user, false);
            return true;
        }
    }
    return false;
}
    */

// Check remember me on every page load
// checkRememberMe();
?>
