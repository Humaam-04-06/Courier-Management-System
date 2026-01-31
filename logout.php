<?php
/**
 * Logout Page
 * Destroys user session and redirects to login
 */

// Start session first
session_start();

// Include database connection
require_once 'includes/db.php';
require_once 'includes/config.php';

// Clear remember me token if exists
if (isset($_SESSION['user_id']) && isset($_COOKIE['remember_token'])) {
    try {
        $stmt = $pdo->prepare("UPDATE users SET remember_token = NULL WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
    } catch (PDOException $e) {
        error_log('Logout error: ' . $e->getMessage());
    }
    
    // Delete remember me cookie
    setcookie('remember_token', '', time() - 3600, '/');
}

// Destroy all session data
session_unset();
session_destroy();

// Redirect to login page with success message
header('Location: login.php?logout=1');
exit;
