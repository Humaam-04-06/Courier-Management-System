<?php
/**
 * NLP Handler Endpoint
 * AJAX endpoint for processing natural language queries
 * Returns JSON responses for the chat interface
 * Supports both logged-in and guest users
 */

// Set proper headers
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Include dependencies
require_once '../includes/db.php';
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/nlp-assistant.php';

// Initialize session properly
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Debug: Log session information
error_log("NLP Handler - Session Debug:");
error_log("Session ID: " . session_id());
error_log("Session Role: " . ($_SESSION['role'] ?? 'not set'));
error_log("Session User ID: " . ($_SESSION['user_id'] ?? 'not set'));

// Set default role for guest users only if not already set
if (!isset($_SESSION['role']) || empty($_SESSION['role'])) {
    $_SESSION['role'] = 'guest';
    $_SESSION['user_id'] = null;
    $_SESSION['full_name'] = 'Guest User';
}

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'reply' => 'Invalid request method.',
        'link' => null,
        'action' => 'error'
    ]);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['query'])) {
    echo json_encode([
        'success' => false,
        'reply' => 'No query provided.',
        'link' => null,
        'action' => 'error'
    ]);
    exit;
}

$query = trim($input['query']);

// Validate query length
if (empty($query) || strlen($query) > 500) {
    echo json_encode([
        'success' => false,
        'reply' => 'Please provide a valid query (max 500 characters).',
        'link' => null,
        'action' => 'error'
    ]);
    exit;
}

try {
    // Debug: Log query and user info
    error_log("NLP Handler - Processing query: " . $query);
    error_log("NLP Handler - User role: " . $_SESSION['role']);
    error_log("NLP Handler - User ID: " . ($_SESSION['user_id'] ?? 'null'));
    
    // Initialize NLP Assistant
    $nlpAssistant = new NLPAssistant();
    
    // Process the query
    $response = $nlpAssistant->processQuery($query);
    
    // Debug: Log response
    error_log("NLP Handler - Response: " . json_encode($response));
    
    // Add success flag and timestamp
    $response['success'] = true;
    $response['timestamp'] = date('Y-m-d H:i:s');
    $response['user_role'] = $_SESSION['role'];
    $response['user_id'] = $_SESSION['user_id'] ?? null;
    
    // Return JSON response
    echo json_encode($response);
    
} catch (Exception $e) {
    // Log detailed error
    error_log("NLP Handler Error: " . $e->getMessage());
    error_log("NLP Handler Stack Trace: " . $e->getTraceAsString());
    
    // Return error response
    echo json_encode([
        'success' => false,
        'reply' => 'Sorry, I encountered an error processing your request. Please try again.',
        'link' => null,
        'action' => 'error',
        'timestamp' => date('Y-m-d H:i:s'),
        'debug_info' => [
            'error' => $e->getMessage(),
            'user_role' => $_SESSION['role'] ?? 'not set',
            'user_id' => $_SESSION['user_id'] ?? 'not set'
        ]
    ]);
}
?>
