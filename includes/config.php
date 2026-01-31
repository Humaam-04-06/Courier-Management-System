<?php
/**
 * Configuration File
 * Courier Management System
 * 
 * Contains all system-wide constants, paths, and settings
 */

// Prevent direct access
if (!defined('DB_HOST')) {
	require_once __DIR__ . '/db.php';
}

// ============================================
// SITE CONFIGURATION
// ============================================
define('SITE_NAME', 'Swift Courier Pakistan');
define('SITE_TAGLINE', 'Fast, Reliable & Secure Delivery Services');
define('SITE_EMAIL', 'info@swiftcourier.pk');
define('SITE_PHONE', '+92-300-1234567');
define('SITE_ADDRESS', 'Head Office: 123 Main Boulevard, Gulberg III, Lahore, Pakistan');

// ============================================
// URL CONFIGURATION
// ============================================
// Automatically detect base URL
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'];
// Get the base folder name - works from any subfolder
$scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
if (strpos($scriptPath, '/F_-CMS/') !== false) {
	define('BASE_URL', $protocol . $host . '/F_-CMS/');
} else {
	// Fallback: calculate from script path
	$script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
	// Remove admin, agent, customer subfolders if present
	$script = preg_replace('#/(admin|agent|customer)$#', '', $script);
	define('BASE_URL', $protocol . $host . rtrim($script, '/') . '/');
}

// URL paths
define('ASSETS_URL', BASE_URL . 'assets/');
define('CSS_URL', ASSETS_URL . 'css/');
define('JS_URL', ASSETS_URL . 'js/');
define('IMG_URL', ASSETS_URL . 'img/');
define('VENDOR_URL', ASSETS_URL . 'vendor/');
define('UPLOADS_URL', BASE_URL . 'uploads/');

// ============================================
// DIRECTORY PATHS
// ============================================
define('ROOT_PATH', dirname(__DIR__) . '/');
define('INCLUDES_PATH', ROOT_PATH . 'includes/');
define('UPLOADS_PATH', ROOT_PATH . 'uploads/');
define('INVOICES_PATH', UPLOADS_PATH . 'invoices/');
define('REPORTS_PATH', UPLOADS_PATH . 'reports/');
define('DOCUMENTS_PATH', UPLOADS_PATH . 'documents/');

// ============================================
// LOCALIZATION SETTINGS
// ============================================
define('CURRENCY', 'PKR');
define('CURRENCY_SYMBOL', 'Rs.');
define('TIMEZONE', 'Asia/Karachi');
define('DATE_FORMAT', 'd-m-Y');  // Day-Month-Year (Pakistani format)
define('TIME_FORMAT', 'h:i A');   // 12-hour format with AM/PM
define('DATETIME_FORMAT', 'd-m-Y h:i A');

// Set timezone
date_default_timezone_set(TIMEZONE);

// ============================================
// PAGINATION SETTINGS
// ============================================
define('RECORDS_PER_PAGE', 10);
define('ADMIN_RECORDS_PER_PAGE', 15);
define('SEARCH_RESULTS_PER_PAGE', 20);

// ============================================
// FILE UPLOAD SETTINGS
// ============================================
define('MAX_FILE_SIZE', 5242880); // 5MB in bytes
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif']);
define('ALLOWED_DOCUMENT_TYPES', ['pdf', 'doc', 'docx', 'xls', 'xlsx']);

// ============================================
// TRACKING NUMBER SETTINGS
// ============================================
define('TRACKING_PREFIX', 'CMS');
define('TRACKING_LENGTH', 13); // Total length including prefix (CMS2025001234)

// ============================================
// WEIGHT & PACKAGE SETTINGS
// ============================================
define('MIN_WEIGHT', 0.1);  // Minimum weight in KG
define('MAX_WEIGHT', 50.0);  // Maximum weight in KG
define('DEFAULT_WEIGHT_UNIT', 'KG');
define('DEFAULT_DIMENSION_UNIT', 'CM');

// ============================================
// PRICING SETTINGS
// ============================================
define('TAX_RATE', 0);  // 0% tax
define('INSURANCE_RATE', 0.02);  // 2% of declared value (legacy - not used with checkbox)
define('FRAGILE_CHARGE', 100.00);  // Extra PKR 100 for fragile items
define('INSURANCE_CHARGE', 200.00);  // Extra PKR 200 for insurance coverage

// ============================================
// SESSION SETTINGS
// ============================================
define('SESSION_TIMEOUT', 7200);  // 2 hours in seconds
define('REMEMBER_ME_DURATION', 2592000);  // 30 days in seconds

// ============================================
// USER ROLES
// ============================================
define('ROLE_ADMIN', 'admin');
define('ROLE_AGENT', 'agent');
define('ROLE_CUSTOMER', 'customer');

// ============================================
// COURIER STATUS
// ============================================
define('STATUS_PENDING', 'pending');
define('STATUS_PICKED_UP', 'picked_up');
define('STATUS_IN_TRANSIT', 'in_transit');
define('STATUS_OUT_FOR_DELIVERY', 'out_for_delivery');
define('STATUS_DELIVERED', 'delivered');
define('STATUS_CANCELLED', 'cancelled');
define('STATUS_RETURNED', 'returned');

// Status labels with colors for display
$STATUS_LABELS = [
	'pending'           => ['label' => 'Pending', 'color' => 'warning'],
	'picked_up'         => ['label' => 'Picked Up', 'color' => 'info'],
	'in_transit'        => ['label' => 'In Transit', 'color' => 'primary'],
	'out_for_delivery'  => ['label' => 'Out for Delivery', 'color' => 'secondary'],
	'delivered'         => ['label' => 'Delivered', 'color' => 'success'],
	'cancelled'         => ['label' => 'Cancelled', 'color' => 'danger'],
	'returned'          => ['label' => 'Returned', 'color' => 'dark']
];

// ============================================
// PAYMENT STATUS
// ============================================
define('PAYMENT_PENDING', 'pending');
define('PAYMENT_PARTIAL', 'partial');
define('PAYMENT_PAID', 'paid');

// Payment methods
$PAYMENT_METHODS = ['Cash', 'Card', 'Online', 'Bank Transfer'];

// ============================================
// SMS & EMAIL SETTINGS
// ============================================
define('SMS_ENABLED', true);
define('EMAIL_ENABLED', true);

// SMS API Settings (Configure your SMS provider)
define('SMS_API_KEY', '');  // Add your SMS API key
define('SMS_SENDER_ID', 'SwiftCourier');

// Email Settings (Configure your SMTP)
define('SMTP_ENABLED', true);  // Enable SMTP email sending
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'humaamahmed40@gmail.com');  // Your Gmail address
define('SMTP_PASSWORD', 'wfdhuhwsujapifar');  // Your Gmail App Password (16 characters)
define('SMTP_FROM_EMAIL', SITE_EMAIL);
define('SMTP_FROM_NAME', SITE_NAME);

// ============================================
// SECURITY SETTINGS
// ============================================
define('PASSWORD_MIN_LENGTH', 8);
define('ENABLE_CAPTCHA', false);  // Set to true when ready to use reCAPTCHA
define('RECAPTCHA_SITE_KEY', '');
define('RECAPTCHA_SECRET_KEY', '');

// ============================================
// FEATURE FLAGS
// ============================================
define('ENABLE_ONLINE_BOOKING', true);
define('ENABLE_CUSTOMER_REGISTRATION', true);
define('ENABLE_TRACKING_WITHOUT_LOGIN', true);
define('ENABLE_RATE_CALCULATOR', true);

// ============================================
// DEBUG MODE
// ============================================
define('DEBUG_MODE', true);  // Set to false in production

if (DEBUG_MODE) {
	error_reporting(E_ALL);
	ini_set('display_errors', 1);
} else {
	error_reporting(0);
	ini_set('display_errors', 0);
}

// ============================================
// HELPER FUNCTIONS
// ============================================

/**
 * Get site setting from database
 * @param string $key Setting key
 * @param string $default Default value if not found
 * @return string Setting value
 */
function getSetting($key, $default = '') {
	global $pdo;
	try {
		$stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
		$stmt->execute([$key]);
		$result = $stmt->fetch();
		return $result ? $result['setting_value'] : $default;
	} catch (PDOException $e) {
		return $default;
	}
}

/**
 * Update site setting in database
 * @param string $key Setting key
 * @param string $value Setting value
 * @return bool Success status
 */
function updateSetting($key, $value) {
	global $pdo;
	try {
		$stmt = $pdo->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
		return $stmt->execute([$value, $key]);
	} catch (PDOException $e) {
		return false;
	}
}

/**
 * Format currency amount
 * @param float $amount Amount to format
 * @return string Formatted amount
 */
function formatCurrency($amount) {
	return CURRENCY_SYMBOL . ' ' . number_format($amount, 2);
}

/**
 * Format date
 * @param string $date Date string
 * @param string $format Date format
 * @return string Formatted date
 */
function formatDate($date, $format = DATE_FORMAT) {
	if (empty($date) || $date == '0000-00-00 00:00:00') {
		return 'N/A';
	}
	return date($format, strtotime($date));
}

/**
 * Format datetime
 * @param string $datetime Datetime string
 * @return string Formatted datetime
 */
function formatDateTime($datetime) {
	return formatDate($datetime, DATETIME_FORMAT);
}

/**
 * Get time ago format
 * @param string $datetime Datetime string
 * @return string Time ago text
 */
function timeAgo($datetime) {
	$timestamp = strtotime($datetime);
	$diff = time() - $timestamp;
	
	if ($diff < 60) return $diff . ' seconds ago';
	if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
	if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
	if ($diff < 604800) return floor($diff / 86400) . ' days ago';
	
	return formatDate($datetime);
}

// ============================================
// PAGE TITLES
// ============================================
$PAGE_TITLES = [
	'index'         => 'Home - Fast & Reliable Courier Services',
	'about'         => 'About Us - ' . SITE_NAME,
	'services'      => 'Our Services',
	'pricing'       => 'Rate Calculator',
	'contact'       => 'Contact Us',
	'track'         => 'Track Your Package',
	'login'         => 'Login',
	'register'      => 'Register',
	'dashboard'     => 'Dashboard'
];

/**
 * Get page title
 * @param string $page Page identifier
 * @return string Page title
 */
function getPageTitle($page = 'index') {
	global $PAGE_TITLES;
	$title = isset($PAGE_TITLES[$page]) ? $PAGE_TITLES[$page] : SITE_NAME;
	return $title . ' | ' . SITE_NAME;
}

// ============================================
// CONFIGURATION LOADED
// ============================================
define('CONFIG_LOADED', true);
?>
