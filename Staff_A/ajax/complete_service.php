<?php
// AJAX endpoint to complete current examination service
session_start();
define('QMS_ACCESS', true);
require_once '../../config/db.php';
require_once '../../includes/queue_functions.php';

// Set JSON header
header('Content-Type: application/json');

// Check authentication and method
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'Staff_A') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $staff_id = $_SESSION['user_id'];
    $result = completeExamService($staff_id);

    echo json_encode($result);

} catch (Exception $e) {
    error_log("AJAX Error completing exam service: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error occurred']);
}
?>