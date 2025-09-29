<?php
// AJAX endpoint to get dashboard statistics
session_start();
define('QMS_ACCESS', true);
require_once '../../config/db.php';
require_once '../../includes/queue_functions.php';

// Set JSON header
header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'Staff_A') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

try {
    // Get all dashboard data
    $stats = getExamQueueStats();
    $currentQueue = getCurrentQueue('examination');
    $nextTicket = getNextExamTicket();

    $response = [
        'stats' => $stats,
        'current_queue' => $currentQueue,
        'next_ticket' => $nextTicket,
        'timestamp' => date('Y-m-d H:i:s')
    ];

    echo json_encode($response);

} catch (Exception $e) {
    error_log("AJAX Error getting dashboard stats: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Server error']);
}
?>