<?php
/**
 * Queue Engine API
 * Handles all queue management engine operations
 */

session_start();
define('QMS_ACCESS', true);
require_once '../config/db.php';
require_once '../includes/queue_functions.php';

// Set JSON header
header('Content-Type: application/json');

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Get action from query parameter
$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'save_settings':
            saveSettings();
            break;

        case 'get_rule':
            getRule();
            break;

        case 'save_rule':
            saveRule();
            break;

        case 'delete_rule':
            deleteRule();
            break;

        case 'get_performance_metrics':
            getPerformanceMetrics();
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Exception $e) {
    error_log("Queue Engine API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error occurred']);
}

/**
 * Save queue settings
 */
function saveSettings() {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid input data']);
        return;
    }

    // Validate required fields
    $requiredFields = ['algorithm', 'max_queue_length', 'auto_assignment', 'avg_service_time'];
    foreach ($requiredFields as $field) {
        if (!isset($input[$field])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
            return;
        }
    }

    // Validate values
    if (!in_array($input['algorithm'], ['fifo', 'priority', 'shortest_job', 'round_robin'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid algorithm']);
        return;
    }

    if ($input['max_queue_length'] < 10 || $input['max_queue_length'] > 500) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Max queue length must be between 10 and 500']);
        return;
    }

    if ($input['avg_service_time'] < 1 || $input['avg_service_time'] > 60) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Average service time must be between 1 and 60 minutes']);
        return;
    }

    $settings = [
        'algorithm' => $input['algorithm'],
        'max_queue_length' => (int)$input['max_queue_length'],
        'auto_assignment' => (int)$input['auto_assignment'],
        'avg_service_time' => (int)$input['avg_service_time']
    ];

    $result = saveQueueSettings($settings);

    if ($result['success']) {
        // Log the action
        logUserActivity(
            $_SESSION['user_id'],
            'queue_settings_update',
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? '',
            ['settings' => $settings]
        );

        echo json_encode($result);
    } else {
        http_response_code(500);
        echo json_encode($result);
    }
}

/**
 * Get routing rule by ID
 */
function getRule() {
    $ruleId = $_GET['id'] ?? '';

    if (empty($ruleId)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Rule ID is required']);
        return;
    }

    $rule = getRoutingRuleById($ruleId);

    if ($rule) {
        echo json_encode([
            'success' => true,
            'rule' => $rule
        ]);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Rule not found']);
    }
}

/**
 * Save routing rule (insert or update)
 */
function saveRule() {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid input data']);
        return;
    }

    // Validate required fields (excluding rule_id for new rules)
    if (empty($input['service_id']) || empty($input['priority'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Service and priority are required']);
        return;
    }

    // Validate priority
    if (!in_array($input['priority'], ['normal', 'high', 'urgent'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid priority level']);
        return;
    }

    $data = [
        'rule_id' => $input['rule_id'] ?? null,
        'service_id' => (int)$input['service_id'],
        'priority' => $input['priority'],
        'teller_assignments' => $input['teller_assignments'] ?? null
    ];

    $result = saveRoutingRule($data);

    if ($result['success']) {
        // Log the action
        logUserActivity(
            $_SESSION['user_id'],
            'routing_rule_save',
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? '',
            ['rule_data' => $data]
        );

        echo json_encode($result);
    } else {
        http_response_code(500);
        echo json_encode($result);
    }
}

/**
 * Delete routing rule
 */
function deleteRule() {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input || empty($input['rule_id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Rule ID is required']);
        return;
    }

    $result = deleteRoutingRule($input['rule_id']);

    if ($result['success']) {
        // Log the action
        logUserActivity(
            $_SESSION['user_id'],
            'routing_rule_delete',
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? '',
            ['rule_id' => $input['rule_id']]
        );

        echo json_encode($result);
    } else {
        http_response_code(500);
        echo json_encode($result);
    }
}

/**
 * Get performance metrics
 */
function getPerformanceMetrics() {
    $metrics = [
        'queue_efficiency' => getQueueEfficiency(),
        'avg_tickets_per_hour' => getAvgTicketsPerHour(),
        'peak_queue_time' => getPeakQueueTime(),
        'teller_utilization' => getTellerUtilization()
    ];

    echo json_encode([
        'success' => true,
        'metrics' => $metrics
    ]);
}
?>