<?php
/**
 * AJAX Handler - Update Courier Status
 * Agent updates courier status with location and remarks
 */

session_start();
require_once '../includes/db.php';
require_once '../includes/email-functions.php';

header('Content-Type: application/json');

// Check if user is logged in and is an agent
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'agent') {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access'
    ]);
    exit;
}

// Get agent ID - need to get actual agent_id from database
$user_id = $_SESSION['user_id'];

// Get the actual agent_id from the agents table
$stmt = $pdo->prepare("SELECT agent_id FROM agents WHERE user_id = ?");
$stmt->execute([$user_id]);
$agent = $stmt->fetch();
$agent_id = $agent['agent_id'] ?? null;

if (!$agent_id) {
    echo json_encode([
        'success' => false,
        'message' => 'Agent profile not found'
    ]);
    exit;
}

// Validate POST data
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
    exit;
}

// Get form data
$courier_id = $_POST['courier_id'] ?? null;
$new_status = $_POST['status'] ?? null;
$location = $_POST['location'] ?? null;
$remarks = $_POST['remarks'] ?? '';

// Validate required fields
if (!$courier_id || !$new_status || !$location) {
    echo json_encode([
        'success' => false,
        'message' => 'Missing required fields'
    ]);
    exit;
}

// Validate status values
$valid_statuses = ['pending', 'picked_up', 'in_transit', 'out_for_delivery', 'delivered', 'cancelled', 'returned'];
if (!in_array($new_status, $valid_statuses)) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid status value'
    ]);
    exit;
}

try {
    // Check if courier belongs to this agent
    $check_query = "SELECT courier_id FROM couriers WHERE courier_id = :courier_id AND assigned_agent_id = :agent_id";
    $stmt = $pdo->prepare($check_query);
    $stmt->execute([
        'courier_id' => $courier_id,
        'agent_id' => $agent_id
    ]);
    
    if ($stmt->rowCount() === 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Courier not found or not assigned to you'
        ]);
        exit;
    }
    
    // Begin transaction
    $pdo->beginTransaction();
    
    // Update courier status
    $update_query = "UPDATE couriers SET current_status = :status";
    
    // If delivered, set delivery date
    if ($new_status === 'delivered') {
        $update_query .= ", actual_delivery = NOW()";
    }
    
    $update_query .= " WHERE courier_id = :courier_id";
    
    $stmt = $pdo->prepare($update_query);
    $stmt->execute([
        'status' => $new_status,
        'courier_id' => $courier_id
    ]);
    
    // Insert tracking history (using created_at, not updated_at)
    $tracking_query = "INSERT INTO courier_tracking (courier_id, status, location, remarks, updated_by, created_at) 
                       VALUES (:courier_id, :status, :location, :remarks, :updated_by, NOW())";
    $stmt = $pdo->prepare($tracking_query);
    $stmt->execute([
        'courier_id' => $courier_id,
        'status' => $new_status,
        'location' => $location,
        'remarks' => $remarks,
        'updated_by' => $agent_id
    ]);
    
    // Commit transaction
    $pdo->commit();
    
    // Send status update email (best-effort)
    try {
        @sendStatusUpdateEmail((int)$courier_id, (string)$new_status, (string)$location, (string)$remarks);
    } catch (Throwable $e) {
        // ignore email failure
    }

    echo json_encode([
        'success' => true,
        'message' => 'Status updated successfully',
        'data' => [
            'courier_id' => $courier_id,
            'new_status' => $new_status,
            'location' => $location
        ]
    ]);
    
} catch (PDOException $e) {
    // Rollback transaction on error
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    // Log detailed error information
    error_log("Error updating courier status: " . $e->getMessage());
    error_log("Error code: " . $e->getCode());
    error_log("Courier ID: " . $courier_id);
    error_log("Agent ID: " . $agent_id);
    error_log("New Status: " . $new_status);
    
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred: ' . $e->getMessage()
    ]);
}
