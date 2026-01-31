<?php
/**
 * Database Connection File
 * Courier Management System
 * 
 * This file establishes a secure PDO connection to MySQL database
 * Uses prepared statements for security against SQL injection
 */

// Database configuration constants
define('DB_HOST', 'localhost');
define('DB_NAME', 'courier_management');
define('DB_USER', 'root');
define('DB_PASS', '');  // Default XAMPP password is empty
define('DB_CHARSET', 'utf8mb4');

// PDO options for security and performance
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,     // Throw exceptions on errors
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,           // Fetch associative arrays
    PDO::ATTR_EMULATE_PREPARES   => false,                       // Use real prepared statements
    PDO::ATTR_PERSISTENT         => false,                       // Don't use persistent connections
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET   // Set character encoding
];

// Initialize database connection
try {
    // Create DSN (Data Source Name)
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    
    // Create PDO instance
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
    // Connection successful (no message for production)
    // Uncomment below for debugging
    // echo "<!-- Database connected successfully -->";
    
} catch (PDOException $e) {
    // Log error to file instead of displaying it
    error_log("Database Connection Error: " . $e->getMessage());
    
    // Display user-friendly error message
    die("
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 100px auto; padding: 30px; background: #fff3cd; border: 2px solid #ffc107; border-radius: 10px;'>
            <h2 style='color: #856404; margin-top: 0;'>⚠️ Database Connection Failed</h2>
            <p style='color: #856404; line-height: 1.6;'>
                Unable to connect to the database server. Please check:
            </p>
            <ul style='color: #856404;'>
                <li>XAMPP/MySQL server is running</li>
                <li>Database credentials are correct</li>
                <li>Database '<strong>" . DB_NAME . "</strong>' exists</li>
            </ul>
            <p style='color: #856404;'>
                <strong>How to import database:</strong><br>
                1. Start XAMPP and run Apache + MySQL<br>
                2. Go to <a href='http://localhost/phpmyadmin' target='_blank'>phpMyAdmin</a><br>
                3. Create database: <code>courier_management</code><br>
                4. Import SQL file from: <code>database/courier_management.sql</code>
            </p>
            <p style='color: #856404; margin-bottom: 0;'>
                <em>For technical support, check the error log or contact your administrator.</em>
            </p>
        </div>
    ");
}

/**
 * Function to close database connection
 * Call this at the end of scripts if needed (optional with PDO)
 */
function closeConnection() {
    global $pdo;
    $pdo = null;
}

// Global variable to track if database is ready
$db_connected = true;
?>
