<?php
// Dashboard API for AJAX requests
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

define('QMS_ACCESS', true);
require_once '../config/db.php';
require_once '../includes/dashboard_functions.php';
require_once '../includes/visitor_functions.php';

// Set content type to JSON
header('Content-Type: application/json');

// Get request method and action
$method = $_SERVER['REQUEST_METHOD'];
$action = '';

if ($method === 'GET') {
    $action = $_GET['action'] ?? '';
} else if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
}

try {
    switch ($action) {
        case 'refresh':
            // Get fresh dashboard data
            $dashboardData = getDashboardSummary();
            $nextInQueue = getNextInQueue();
            
            echo json_encode([
                'success' => true,
                'data' => [
                    'active_tickets' => $dashboardData['active_tickets'],
                    'available_tellers' => $dashboardData['available_tellers'],
                    'average_wait_time' => $dashboardData['average_wait_time'],
                    'served_today' => $dashboardData['served_today'],
                    'queue_status' => $dashboardData['queue_status'],
                    'next_in_queue' => $nextInQueue
                ]
            ]);
            break;
            
        case 'call_visitor':
            if ($method !== 'POST') {
                throw new Exception('Method not allowed');
            }
            
            $ticketNumber = $input['ticket_number'] ?? '';
            if (empty($ticketNumber)) {
                throw new Exception('Ticket number is required');
            }
            
            // Get visitor info first
            $visitor = getVisitorByTicket($ticketNumber);
            if (!$visitor) {
                throw new Exception('Visitor not found');
            }
            
            // Update visitor status to serving
            $result = updateVisitorStatus($ticketNumber, 'serving');
            
            if ($result) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Visitor called successfully',
                    'visitor' => [
                        'ticket_number' => $visitor['ticket_number'],
                        'full_name' => $visitor['full_name'],
                        'service_name' => $visitor['service_name']
                    ]
                ]);
            } else {
                throw new Exception('Failed to call visitor');
            }
            break;
            
        case 'complete_visitor':
            if ($method !== 'POST') {
                throw new Exception('Method not allowed');
            }
            
            $ticketNumber = $input['ticket_number'] ?? '';
            if (empty($ticketNumber)) {
                throw new Exception('Ticket number is required');
            }
            
            $result = completeVisitor($ticketNumber);
            
            echo json_encode($result);
            break;
            
        case 'get_queue_stats':
            $queueStats = getQueueStatusByService();
            
            echo json_encode([
                'success' => true,
                'data' => $queueStats
            ]);
            break;
            
        case 'get_recent_activity':
            $limit = (int)($_GET['limit'] ?? 10);
            $recentActivity = getRecentActivity($limit);
            
            echo json_encode([
                'success' => true,
                'data' => $recentActivity
            ]);
            break;
            
        case 'get_hourly_stats':
            $hourlyStats = getHourlyStats();
            
            echo json_encode([
                'success' => true,
                'data' => $hourlyStats
            ]);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>