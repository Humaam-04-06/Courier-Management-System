<?php
/**
 * Common Functions File
 * Courier Management System
 * 
 * Contains reusable utility functions used throughout the application
 */

// Require dependencies
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/config.php';

// ============================================
// TRACKING NUMBER FUNCTIONS
// ============================================

/**
 * Generate unique tracking number
 * Format: CMS + YEAR + Sequential Number (e.g., CMS2025001234)
 * @return string Generated tracking number
 */
function generateTrackingNumber() {
    global $pdo;
    
    $year = date('Y');
    $prefix = TRACKING_PREFIX . $year;
    
    // Get the last tracking number for this year
    $stmt = $pdo->prepare("SELECT tracking_number FROM couriers WHERE tracking_number LIKE ? ORDER BY courier_id DESC LIMIT 1");
    $stmt->execute([$prefix . '%']);
    $lastTracking = $stmt->fetch();
    
    if ($lastTracking) {
        // Extract the number part and increment
        $lastNumber = (int)substr($lastTracking['tracking_number'], -6);
        $newNumber = $lastNumber + 1;
    } else {
        // Start from 1 for new year
        $newNumber = 1;
    }
    
    // Format: CMS + YEAR + 6-digit number
    return $prefix . str_pad($newNumber, 6, '0', STR_PAD_LEFT);
}

/**
 * Validate tracking number format
 * @param string $trackingNumber Tracking number to validate
 * @return bool True if valid
 */
function isValidTrackingNumber($trackingNumber) {
    $pattern = '/^' . TRACKING_PREFIX . '\d{10}$/';
    return preg_match($pattern, $trackingNumber);
}

// ============================================
// SECURITY & VALIDATION FUNCTIONS
// ============================================

/**
 * Sanitize input string
 * @param string $data Input data
 * @return string Sanitized data
 */
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Validate email address
 * @param string $email Email to validate
 * @return bool True if valid
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate Pakistani phone number
 * Accepts formats: +92-300-1234567, 0300-1234567, 03001234567
 * @param string $phone Phone number to validate
 * @return bool True if valid
 */
function isValidPhone($phone) {
    $phone = preg_replace('/[^0-9+]/', '', $phone);
    $patterns = [
        '/^\+92[0-9]{10}$/',     // +923001234567
        '/^0[0-9]{10}$/',         // 03001234567
        '/^[0-9]{11}$/'           // 03001234567
    ];
    
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $phone)) {
            return true;
        }
    }
    return false;
}

/**
 * Format Pakistani phone number
 * @param string $phone Phone number
 * @return string Formatted phone
 */
function formatPhone($phone) {
    $phone = preg_replace('/[^0-9+]/', '', $phone);
    if (substr($phone, 0, 3) == '+92') {
        return '+92-' . substr($phone, 3, 3) . '-' . substr($phone, 6);
    }
    if (substr($phone, 0, 1) == '0') {
        return '+92-' . substr($phone, 1, 3) . '-' . substr($phone, 4);
    }
    return $phone;
}

/**
 * Validate Pakistani CNIC
 * Format: 12345-1234567-1
 * @param string $cnic CNIC to validate
 * @return bool True if valid
 */
function isValidCNIC($cnic) {
    $pattern = '/^[0-9]{5}-[0-9]{7}-[0-9]{1}$/';
    return preg_match($pattern, $cnic);
}

/**
 * Hash password securely
 * @param string $password Plain password
 * @return string Hashed password
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Verify password against hash
 * @param string $password Plain password
 * @param string $hash Hashed password
 * @return bool True if match
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}


// ============================================
// PRICING & CALCULATION FUNCTIONS
// ============================================

/**
 * Calculate courier price based on cities, service, and weight
 * @param int $fromCityId Origin city ID
 * @param int $toCityId Destination city ID
 * @param int $serviceId Service type ID
 * @param float $weight Package weight in KG
 * @param bool $isFragile Is fragile item
 * @param bool $hasInsurance Has insurance coverage
 * @return array ['total', 'base_rate', 'weight_charge', 'fragile_charge', 'insurance_charge']
 */
function calculateCourierPrice($fromCityId, $toCityId, $serviceId, $weight, $isFragile = false, $hasInsurance = false) {
    global $pdo;
    
    // Get pricing from database
    $stmt = $pdo->prepare("
        SELECT base_rate, per_kg_rate 
        FROM pricing 
        WHERE from_city_id = ? AND to_city_id = ? AND service_id = ? AND is_active = 1
    ");
    $stmt->execute([$fromCityId, $toCityId, $serviceId]);
    $pricing = $stmt->fetch();
    
    if (!$pricing) {
        // Fallback to service default rates if no specific pricing found
        $stmt = $pdo->prepare("SELECT base_rate, rate_per_kg FROM services WHERE service_id = ?");
        $stmt->execute([$serviceId]);
        $service = $stmt->fetch();
        
        $baseRate = $service['base_rate'];
        $perKgRate = $service['rate_per_kg'];
    } else {
        $baseRate = $pricing['base_rate'];
        $perKgRate = $pricing['per_kg_rate'];
    }
    
    // Calculate charges
    $weightCharge = $weight * $perKgRate;
    $fragileCharge = $isFragile ? FRAGILE_CHARGE : 0;
    $insuranceCharge = $hasInsurance ? INSURANCE_CHARGE : 0;
    $total = $baseRate + $weightCharge + $fragileCharge + $insuranceCharge;
    
    return [
        'total' => round($total, 2),
        'base_rate' => $baseRate,
        'weight_charge' => round($weightCharge, 2),
        'fragile_charge' => $fragileCharge,
        'insurance_charge' => $insuranceCharge
    ];
}

// ============================================
// DATABASE HELPER FUNCTIONS
// ============================================

/**
 * Get all active cities
 * @return array Array of cities
 */
function getAllCities() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM cities WHERE is_active = 1 ORDER BY city_name ASC");
    return $stmt->fetchAll();
}

/**
 * Get all active services
 * @return array Array of services
 */
function getAllServices() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM services WHERE is_active = 1 ORDER BY estimated_days ASC");
    return $stmt->fetchAll();
}

/**
 * Get courier by tracking number
 * @param string $trackingNumber Tracking number
 * @return array|false Courier data or false
 */
function getCourierByTracking($trackingNumber) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM couriers WHERE tracking_number = ?");
    $stmt->execute([$trackingNumber]);
    return $stmt->fetch();
}

/**
 * Get tracking history for a courier
 * @param int $courierId Courier ID
 * @return array Array of tracking records
 */
function getTrackingHistory($courierId) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT ct.*, u.full_name as updated_by_name 
        FROM courier_tracking ct
        LEFT JOIN users u ON ct.updated_by = u.user_id
        WHERE ct.courier_id = ?
        ORDER BY ct.created_at ASC
    ");
    $stmt->execute([$courierId]);
    return $stmt->fetchAll();
}

/**
 * Get user by email
 * @param string $email Email address
 * @return array|false User data or false
 */
function getUserByEmail($email) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    return $stmt->fetch();
}

/**
 * Get dashboard statistics
 * @param string $role User role
 * @param int $userId User ID
 * @return array Statistics array
 */
function getDashboardStats($role, $userId = null) {
    global $pdo;
    $stats = [];
    
    if ($role == 'admin') {
        // Total couriers
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM couriers");
        $stats['total_couriers'] = $stmt->fetch()['total'];
        
        // Delivered
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM couriers WHERE current_status = 'delivered'");
        $stats['delivered'] = $stmt->fetch()['total'];
        
        // In transit
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM couriers WHERE current_status = 'in_transit'");
        $stats['in_transit'] = $stmt->fetch()['total'];
        
        // Pending
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM couriers WHERE current_status = 'pending'");
        $stats['pending'] = $stmt->fetch()['total'];
        
        // Total revenue
        $stmt = $pdo->query("SELECT SUM(paid_amount) as total FROM couriers");
        $stats['total_revenue'] = $stmt->fetch()['total'] ?? 0;
        
    } else if ($role == 'agent' && $userId) {
        // Get agent_id from user_id
        $stmt = $pdo->prepare("SELECT agent_id FROM agents WHERE user_id = ?");
        $stmt->execute([$userId]);
        $agent = $stmt->fetch();
        $agentId = $agent['agent_id'];
        
        // Agent-specific stats
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM couriers WHERE assigned_agent_id = ?");
        $stmt->execute([$agentId]);
        $stats['total_assigned'] = $stmt->fetch()['total'];
        
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM couriers WHERE assigned_agent_id = ? AND current_status = 'delivered'");
        $stmt->execute([$agentId]);
        $stats['delivered'] = $stmt->fetch()['total'];
        
    } else if ($role == 'customer' && $userId) {
        // Get customer_id from user_id
        $stmt = $pdo->prepare("SELECT customer_id FROM customers WHERE user_id = ?");
        $stmt->execute([$userId]);
        $customer = $stmt->fetch();
        $customerId = $customer['customer_id'];
        
        // Customer-specific stats
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM couriers WHERE customer_id = ?");
        $stmt->execute([$customerId]);
        $stats['total_bookings'] = $stmt->fetch()['total'];
        
        $stmt = $pdo->prepare("SELECT SUM(total_amount) as total FROM couriers WHERE customer_id = ?");
        $stmt->execute([$customerId]);
        $stats['total_spent'] = $stmt->fetch()['total'] ?? 0;
    }
    
    return $stats;
}

// ============================================
// ALERT & NOTIFICATION FUNCTIONS
// ============================================

/**
 * Set success message in session
 * @param string $message Success message
 */
function setSuccessMessage($message) {
    $_SESSION['success_message'] = $message;
}

/**
 * Set error message in session
 * @param string $message Error message
 */
function setErrorMessage($message) {
    $_SESSION['error_message'] = $message;
}

/**
 * Get and clear success message
 * @return string|null Success message
 */
function getSuccessMessage() {
    if (isset($_SESSION['success_message'])) {
        $message = $_SESSION['success_message'];
        unset($_SESSION['success_message']);
        return $message;
    }
    return null;
}

/**
 * Get and clear error message
 * @return string|null Error message
 */
function getErrorMessage() {
    if (isset($_SESSION['error_message'])) {
        $message = $_SESSION['error_message'];
        unset($_SESSION['error_message']);
        return $message;
    }
    return null;
}

// ============================================
// REDIRECT & URL FUNCTIONS
// ============================================

/**
 * Redirect to a page
 * @param string $page Page URL
 */
function redirect($page) {
    header("Location: " . BASE_URL . $page);
    exit();
}

/**
 * Redirect with message
 * @param string $page Page URL
 * @param string $message Message
 * @param string $type Message type (success/error)
 */
function redirectWithMessage($page, $message, $type = 'success') {
    if ($type == 'success') {
        setSuccessMessage($message);
    } else {
        setErrorMessage($message);
    }
    redirect($page);
}

/**
 * Check if user is logged in
 * @return bool True if logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

/**
 * Redirect to appropriate dashboard based on user role
 */
function redirectToDashboard() {
    if (!isset($_SESSION['role'])) {
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
    
    switch ($_SESSION['role']) {
        case 'admin':
            header('Location: ' . BASE_URL . 'admin/dashboard.php');
            break;
        case 'agent':
            header('Location: ' . BASE_URL . 'agent/dashboard.php');
            break;
        case 'customer':
            header('Location: ' . BASE_URL . 'customer/dashboard.php');
            break;
        default:
            header('Location: ' . BASE_URL . 'login.php');
    }
    exit;
}

/**
 * Get dashboard URL based on user role
 * @return string Dashboard URL
 */
function getDashboardUrl() {
    if (!isset($_SESSION['role'])) {
        return BASE_URL . 'login.php';
    }
    
    switch ($_SESSION['role']) {
        case 'admin':
            return BASE_URL . 'admin/dashboard.php';
        case 'agent':
            return BASE_URL . 'agent/dashboard.php';
        case 'customer':
            return BASE_URL . 'customer/dashboard.php';
        default:
            return BASE_URL . 'login.php';
    }
}

/**
 * Check if current user is admin
 * @return bool True if admin
 */
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Check if current user is agent
 * @return bool True if agent
 */
function isAgent() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'agent';
}

/**
 * Check if current user is customer
 * @return bool True if customer
 */
function isCustomer() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'customer';
}

// ============================================
// FILE UPLOAD FUNCTIONS
// ============================================

/**
 * Upload file securely
 * @param array $file $_FILES array element
 * @param string $destination Destination directory
 * @param array $allowedTypes Allowed file extensions
 * @return array ['success' => bool, 'filename' => string, 'error' => string]
 */
function uploadFile($file, $destination, $allowedTypes = []) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Upload error occurred'];
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'error' => 'File size exceeds limit'];
    }
    
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!empty($allowedTypes) && !in_array($extension, $allowedTypes)) {
        return ['success' => false, 'error' => 'File type not allowed'];
    }
    
    $newFilename = uniqid() . '_' . time() . '.' . $extension;
    $targetPath = $destination . $newFilename;
    
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => true, 'filename' => $newFilename];
    }
    
    return ['success' => false, 'error' => 'Failed to move uploaded file'];
}

// ============================================
// MISCELLANEOUS FUNCTIONS
// ============================================

/**
 * Generate random string
 * @param int $length Length of string
 * @return string Random string
 */
function generateRandomString($length = 10) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Debug print (only in debug mode)
 * @param mixed $data Data to print
 */
function debug($data) {
    if (DEBUG_MODE) {
        echo '<pre>';
        print_r($data);
        echo '</pre>';
    }
}

/**
 * Log message to file
 * @param string $message Log message
 * @param string $file Log file name
 */
function logMessage($message, $file = 'app.log') {
    $logPath = ROOT_PATH . 'logs/' . $file;
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[{$timestamp}] {$message}" . PHP_EOL;
    file_put_contents($logPath, $logMessage, FILE_APPEND);
}

?>
