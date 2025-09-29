<?php
// AJAX endpoint to call next registration client
session_start();
header('Content-Type: application/json');

define('QMS_ACCESS', true);
require_once '../../config/db.php';
require_once '../../includes/queue_functions.php';

// Check if user is logged in and has correct role
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'Staff_C') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$staff_id = $_SESSION['user_id'];

try {
    $result = callNextRegistrationClient($staff_id);
    echo json_encode($result);
} catch (Exception $e) {
    error_log("Error in call_next_registration.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'System error occurred']);
}
?>