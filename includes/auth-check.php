<?php
/**
 * Authentication Middleware
 * Protects pages from unauthorized access
 * Checks user role and redirects if needed
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is authenticated
 * Redirects to login if not logged in
 */
function requireAuth() {
    if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
        // Store current page to redirect after login
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
    
    // Check session timeout (2 hours = 7200 seconds)
    if (isset($_SESSION['last_activity'])) {
        $inactive = time() - $_SESSION['last_activity'];
        if ($inactive > 7200) {
            session_unset();
            session_destroy();
            header('Location: ' . BASE_URL . '/login.php?timeout=1');
            exit;
        }
    }
    
    // Update last activity time
    $_SESSION['last_activity'] = time();
}

/**
 * Check if user has required role
 * @param string|array $allowedRoles - Single role or array of allowed roles
 */
function requireRole($allowedRoles) {
    // Ensure user is authenticated first
    requireAuth();
    
    // Convert single role to array
    if (!is_array($allowedRoles)) {
        $allowedRoles = [$allowedRoles];
    }
    
    // Check if user's role is in allowed roles
    if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowedRoles)) {
        // Unauthorized - redirect to appropriate dashboard
        redirectToDashboard();
        exit;
    }
}

/**
 * Check if user is Admin
 */
function requireAdmin() {
    requireRole('admin');
}

/**
 * Check if user is Agent
 */
function requireAgent() {
    requireRole('agent');
}

/**
 * Check if user is Customer
 */
function requireCustomer() {
    requireRole('customer');
}

/**
 * Check if user is Admin or Agent (staff access)
 */
function requireStaff() {
    requireRole(['admin', 'agent']);
}

/**
 * Get current user's ID
 * @return int|null
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user's role
 * @return string|null
 */
function getCurrentUserRole() {
    return $_SESSION['role'] ?? null;
}

/**
 * Get current user's name
 * @return string|null
 */
function getCurrentUserName() {
    return $_SESSION['full_name'] ?? null;
}

/**
 * Get current user's email
 * @return string|null
 */
function getCurrentUserEmail() {
    return $_SESSION['email'] ?? null;
}

/**
 * Check if current user has specific role
 * @param string $role
 * @return bool
 */
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

// Note: isAdmin(), isAgent(), isCustomer() functions are now in functions.php
// to make them available to both public and protected pages

/**
 * Prevent logged-in users from accessing login/register pages
 */
function preventAuthAccess() {
    if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
        redirectToDashboard();
        exit;
    }
}

/**
 * Log user activity
 * @param string $action - Action performed
 * @param string $details - Additional details
 */
function logUserActivity($action, $details = '') {
    global $pdo;
    
    if (!isset($_SESSION['user_id'])) {
        return;
    }
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (user_id, action, details, ip_address, created_at) 
            VALUES (?, ?, ?, ?, NOW())
        ");
        
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        $stmt->execute([$_SESSION['user_id'], $action, $details, $ipAddress]);
    } catch (PDOException $e) {
        // Silently fail - don't break the application
        error_log('Activity log error: ' . $e->getMessage());
    }
}

/**
 * Generate CSRF token
 * @return string CSRF token
 */
function generateCsrfToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 * @return bool
 */
function verifyCsrfToken() {
    if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token'])) {
        return false;
    }
    
    return hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}

/**
 * Check if user account is active
 * @return bool
 */
function isAccountActive() {
    global $pdo;
    
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT status FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if ($user && $user['status'] === 'active') {
            return true;
        }
        
        // Account is not active - logout
        session_unset();
        session_destroy();
        header('Location: ' . BASE_URL . '/login.php?inactive=1');
        exit;
        
    } catch (PDOException $e) {
        error_log('Account check error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Refresh session data from database
 */
function refreshSessionData() {
    global $pdo;
    
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND status = 'active' LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if ($user) {
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['full_name'] = $user['full_name'];
            return true;
        }
        
        return false;
        
    } catch (PDOException $e) {
        error_log('Session refresh error: ' . $e->getMessage());
        return false;
    }
}
