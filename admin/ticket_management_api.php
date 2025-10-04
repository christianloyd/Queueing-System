<?php
/**
 * Ticket Management API
 * Handles AJAX requests for ticket management operations
 */

session_start();
define('QMS_ACCESS', true);
require_once '../config/db.php';
require_once '../includes/ticket_functions.php';

// Set JSON header
header('Content-Type: application/json');

// Check if user is logged in and has permission
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Get action from query parameter
$action = $_GET['action'] ?? '';

// Get JSON input for POST requests
$input = json_decode(file_get_contents('php://input'), true);

try {
    switch ($action) {
        case 'get_tickets':
            getTickets($input);
            break;

        case 'call_ticket':
            callTicket($input);
            break;

        case 'complete_ticket':
            completeTicket($input);
            break;

        case 'resume_ticket':
            resumeTicket($input);
            break;

        case 'reassign_ticket':
            reassignTicket($input);
            break;

        case 'bulk_action':
            bulkAction($input);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}

/**
 * Get tickets with optional filters
 */
function getTickets($input) {
    try {
        $db = getDB();

        $serviceFilter = isset($input['service']) && $input['service'] !== '' ? $input['service'] : null;
        $statusFilter = isset($input['status']) && $input['status'] !== '' ? $input['status'] : null;

        $sql = "
            SELECT
                v.id,
                v.ticket_number,
                v.full_name as customer_name,
                v.service_name,
                v.queue_position,
                v.status,
                'normal' as priority,
                TIMESTAMPDIFF(MINUTE, v.created_at, NOW()) as wait_time,
                CONCAT(u.first_name, ' ', u.last_name) as teller_name,
                ts.station_name
            FROM visitors v
            LEFT JOIN users u ON v.assigned_staff_id = u.user_id
            LEFT JOIN staff_profiles sp ON u.user_id = sp.user_id
            LEFT JOIN teller_stations ts ON sp.assigned_station_id = ts.station_id
            WHERE DATE(v.created_at) = CURDATE()
            AND v.status IN ('waiting', 'serving')
        ";

        $params = [];

        if ($serviceFilter) {
            $sql .= " AND v.service_name = ?";
            $params[] = $serviceFilter;
        }

        if ($statusFilter) {
            $sql .= " AND v.status = ?";
            $params[] = $statusFilter;
        }

        $sql .= "
            ORDER BY
                CASE v.status
                    WHEN 'serving' THEN 1
                    WHEN 'waiting' THEN 2
                END,
                v.queue_position ASC
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $tickets = $stmt->fetchAll();

        // Get statistics
        $stats = getTicketStatistics();

        echo json_encode([
            'success' => true,
            'tickets' => $tickets,
            'stats' => $stats
        ]);

    } catch (Exception $e) {
        throw $e;
    }
}

/**
 * Call a ticket (change status from waiting to serving)
 */
function callTicket($input) {
    try {
        $db = getDB();
        $ticketNumber = $input['ticket_number'] ?? null;

        if (!$ticketNumber) {
            echo json_encode(['success' => false, 'message' => 'Ticket number is required']);
            return;
        }

        // Get the ticket
        $stmt = $db->prepare("SELECT * FROM visitors WHERE ticket_number = ? AND status = 'waiting'");
        $stmt->execute([$ticketNumber]);
        $ticket = $stmt->fetch();

        if (!$ticket) {
            echo json_encode(['success' => false, 'message' => 'Ticket not found or not in waiting status']);
            return;
        }

        // Update ticket status to serving
        $updateStmt = $db->prepare("
            UPDATE visitors
            SET status = 'serving',
                assigned_staff_id = ?,
                called_at = NOW()
            WHERE ticket_number = ?
        ");

        $updateStmt->execute([$_SESSION['user_id'], $ticketNumber]);

        echo json_encode([
            'success' => true,
            'message' => 'Ticket called successfully',
            'ticket_number' => $ticketNumber
        ]);

    } catch (Exception $e) {
        throw $e;
    }
}

/**
 * Complete a ticket (change status from serving to completed)
 */
function completeTicket($input) {
    try {
        $db = getDB();
        $ticketId = $input['ticket_id'] ?? null;

        if (!$ticketId) {
            echo json_encode(['success' => false, 'message' => 'Ticket ID is required']);
            return;
        }

        // Update ticket status to completed
        $stmt = $db->prepare("
            UPDATE visitors
            SET status = 'completed',
                completed_at = NOW()
            WHERE id = ? AND status = 'serving'
        ");

        $result = $stmt->execute([$ticketId]);

        if ($stmt->rowCount() === 0) {
            echo json_encode(['success' => false, 'message' => 'Ticket not found or not in serving status']);
            return;
        }

        echo json_encode([
            'success' => true,
            'message' => 'Ticket completed successfully'
        ]);

    } catch (Exception $e) {
        throw $e;
    }
}

/**
 * Resume a ticket (change status from on_hold to waiting)
 */
function resumeTicket($input) {
    try {
        $db = getDB();
        $ticketId = $input['ticket_id'] ?? null;

        if (!$ticketId) {
            echo json_encode(['success' => false, 'message' => 'Ticket ID is required']);
            return;
        }

        // Update ticket status to waiting
        $stmt = $db->prepare("
            UPDATE visitors
            SET status = 'waiting'
            WHERE id = ? AND status = 'on_hold'
        ");

        $result = $stmt->execute([$ticketId]);

        if ($stmt->rowCount() === 0) {
            echo json_encode(['success' => false, 'message' => 'Ticket not found or not on hold']);
            return;
        }

        echo json_encode([
            'success' => true,
            'message' => 'Ticket resumed successfully'
        ]);

    } catch (Exception $e) {
        throw $e;
    }
}

/**
 * Reassign a ticket to a different teller
 */
function reassignTicket($input) {
    try {
        $db = getDB();
        $ticketId = $input['ticket_id'] ?? null;
        $teller = $input['teller'] ?? null;

        if (!$ticketId) {
            echo json_encode(['success' => false, 'message' => 'Ticket ID is required']);
            return;
        }

        if (!$teller) {
            echo json_encode(['success' => false, 'message' => 'Teller is required']);
            return;
        }

        // If auto-assignment, find the least busy teller
        if ($teller === 'auto') {
            $tellers = getAvailableTellers();
            if (empty($tellers)) {
                echo json_encode(['success' => false, 'message' => 'No available tellers']);
                return;
            }
            $teller = $tellers[0]['id'];
        }

        // Update ticket assignment
        $stmt = $db->prepare("
            UPDATE visitors
            SET assigned_staff_id = ?,
                status = 'waiting'
            WHERE id = ?
        ");

        $result = $stmt->execute([$teller, $ticketId]);

        echo json_encode([
            'success' => true,
            'message' => 'Ticket reassigned successfully'
        ]);

    } catch (Exception $e) {
        throw $e;
    }
}

/**
 * Perform bulk action on multiple tickets
 */
function bulkAction($input) {
    try {
        $db = getDB();
        $action = $input['action'] ?? null;
        $tickets = $input['tickets'] ?? [];
        $target = $input['target'] ?? null;

        if (!$action || empty($tickets)) {
            echo json_encode(['success' => false, 'message' => 'Action and tickets are required']);
            return;
        }

        $placeholders = str_repeat('?,', count($tickets) - 1) . '?';

        switch ($action) {
            case 'reassign':
                if (!$target) {
                    echo json_encode(['success' => false, 'message' => 'Target teller is required']);
                    return;
                }

                // If auto-assignment, find the least busy teller
                if ($target === 'auto') {
                    $tellers = getAvailableTellers();
                    if (empty($tellers)) {
                        echo json_encode(['success' => false, 'message' => 'No available tellers']);
                        return;
                    }
                    $target = $tellers[0]['id'];
                }

                $stmt = $db->prepare("
                    UPDATE visitors
                    SET assigned_staff_id = ?,
                        status = 'waiting'
                    WHERE id IN ($placeholders)
                ");
                $stmt->execute(array_merge([$target], $tickets));
                break;

            case 'hold':
                $stmt = $db->prepare("
                    UPDATE visitors
                    SET status = 'on_hold'
                    WHERE id IN ($placeholders)
                ");
                $stmt->execute($tickets);
                break;

            case 'cancel':
                $stmt = $db->prepare("
                    UPDATE visitors
                    SET status = 'cancelled'
                    WHERE id IN ($placeholders)
                ");
                $stmt->execute($tickets);
                break;

            default:
                echo json_encode(['success' => false, 'message' => 'Invalid bulk action']);
                return;
        }

        echo json_encode([
            'success' => true,
            'message' => 'Bulk action applied successfully',
            'affected' => $stmt->rowCount()
        ]);

    } catch (Exception $e) {
        throw $e;
    }
}
?>
