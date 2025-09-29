<?php
// AJAX endpoint to get examination queue data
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
    // Get queue list
    $queueList = getExamQueueList(15);

    // Format the data for JavaScript
    $formattedQueue = [];
    foreach ($queueList as $ticket) {
        $formattedQueue[] = [
            'id' => $ticket['id'],
            'ticket_number' => $ticket['ticket_number'],
            'visitor_name' => $ticket['full_name'],
            'service' => 'Application for Examination',
            'wait_time' => $ticket['wait_time'],
            'status' => strtolower($ticket['status']),
            'status_label' => $ticket['status_label'],
            'can_call' => ($ticket['status'] === 'waiting')
        ];
    }

    echo json_encode($formattedQueue);

} catch (Exception $e) {
    error_log("AJAX Error getting exam queue: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Server error']);
}
?>