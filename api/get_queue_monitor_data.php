<?php
// API endpoint for queue monitor data
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

define('QMS_ACCESS', true);
require_once '../config/db.php';
require_once '../includes/queue_functions.php';

try {
    // Get current serving tickets for all services
    $currentServing = getCurrentServingAll();

    // Get queue counts for all services
    $queueCounts = getQueueCounts();

    // Combine the data
    $response = [];
    $serviceTypes = ['examination', 'renewal', 'registration', 'certificate'];

    foreach ($serviceTypes as $serviceType) {
        $response[$serviceType] = [
            'serving_ticket' => $currentServing[$serviceType]['serving_ticket'] ?? null,
            'serving_queue_number' => $currentServing[$serviceType]['serving_queue_number'] ?? null,
            'waiting_count' => $queueCounts[$serviceType]['waiting_count'] ?? 0,
            'serving_count' => $queueCounts[$serviceType]['serving_count'] ?? 0,
            'completed_today' => $queueCounts[$serviceType]['completed_today'] ?? 0
        ];
    }

    echo json_encode($response);

} catch (Exception $e) {
    error_log("Error in queue monitor API: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}
?>