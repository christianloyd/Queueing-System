<?php
// Queue Management Functions for PRC Queue System

// Prevent direct access
if (!defined('QMS_ACCESS')) {
    die('Direct access not permitted.');
}

/**
 * Get current queue statistics for examination service
 */
function getExamQueueStats() {
    try {
        $db = getDB();

        // Get total waiting in examination queue today
        $stmt = $db->prepare("
            SELECT COUNT(*) as total_waiting
            FROM visitors
            WHERE service_type = 'examination'
            AND DATE(created_at) = CURDATE()
            AND status = 'waiting'
        ");
        $stmt->execute();
        $total_waiting = $stmt->fetch()['total_waiting'];

        // Get currently serving
        $stmt = $db->prepare("
            SELECT COUNT(*) as serving
            FROM visitors
            WHERE service_type = 'examination'
            AND DATE(created_at) = CURDATE()
            AND status = 'serving'
        ");
        $stmt->execute();
        $serving = $stmt->fetch()['serving'];

        // Get completed today
        $stmt = $db->prepare("
            SELECT COUNT(*) as completed_today
            FROM visitors
            WHERE service_type = 'examination'
            AND DATE(created_at) = CURDATE()
            AND status = 'completed'
        ");
        $stmt->execute();
        $completed_today = $stmt->fetch()['completed_today'];

        // Calculate average wait time (simplified calculation)
        $stmt = $db->prepare("
            SELECT AVG(estimated_wait_time) as avg_wait_time
            FROM visitors
            WHERE service_type = 'examination'
            AND DATE(created_at) = CURDATE()
            AND status IN ('serving', 'completed')
        ");
        $stmt->execute();
        $avg_wait_time = $stmt->fetch()['avg_wait_time'] ?? 0;

        return [
            'total_waiting' => (int)$total_waiting,
            'serving' => (int)$serving,
            'completed_today' => (int)$completed_today,
            'avg_wait_time' => round($avg_wait_time, 0)
        ];

    } catch (Exception $e) {
        error_log("Error getting exam queue stats: " . $e->getMessage());
        return [
            'total_waiting' => 0,
            'serving' => 0,
            'completed_today' => 0,
            'avg_wait_time' => 0
        ];
    }
}

/**
 * Get current visitor being served by THIS staff member
 * Updated to filter by assigned staff ID
 */
function getCurrentQueue($service_type, $staff_id = null) {
    try {
        $db = getDB();

        // If staff_id is provided, only get THEIR current client
        // If not provided, get ANY serving client for that service (for monitors/displays)
        if ($staff_id) {
            $stmt = $db->prepare("
                SELECT v.*, u.first_name as staff_first_name, u.last_name as staff_last_name
                FROM visitors v
                LEFT JOIN users u ON v.assigned_staff_id = u.user_id
                WHERE v.service_type = ?
                AND v.assigned_staff_id = ?
                AND DATE(v.created_at) = CURDATE()
                AND v.status = 'serving'
                ORDER BY v.served_at DESC
                LIMIT 1
            ");
            $stmt->execute([$service_type, $staff_id]);
        } else {
            $stmt = $db->prepare("
                SELECT v.*, u.first_name as staff_first_name, u.last_name as staff_last_name
                FROM visitors v
                LEFT JOIN users u ON v.assigned_staff_id = u.user_id
                WHERE v.service_type = ?
                AND DATE(v.created_at) = CURDATE()
                AND v.status = 'serving'
                ORDER BY v.served_at DESC
                LIMIT 1
            ");
            $stmt->execute([$service_type]);
        }

        $result = $stmt->fetch();

        if ($result) {
            $result['visitor_name'] = $result['full_name'];
            $result['staff_name'] = trim($result['staff_first_name'] . ' ' . $result['staff_last_name']);
        }

        return $result;

    } catch (Exception $e) {
        error_log("Error getting current queue: " . $e->getMessage());
        return null;
    }
}

/**
 * Get next ticket in examination queue
 */
function getNextExamTicket() {
    try {
        $db = getDB();

        // Get the next waiting visitor (lowest queue position among waiting visitors)
        // This should exclude anyone currently being served
        $stmt = $db->prepare("
            SELECT v.*,
                   TIMESTAMPDIFF(MINUTE, v.created_at, NOW()) as wait_time,
                   v.full_name as visitor_name
            FROM visitors v
            WHERE v.service_type = 'examination'
            AND DATE(v.created_at) = CURDATE()
            AND v.status = 'waiting'
            ORDER BY v.queue_position ASC, v.created_at ASC
            LIMIT 1
        ");
        $stmt->execute();
        return $stmt->fetch();

    } catch (Exception $e) {
        error_log("Error getting next exam ticket: " . $e->getMessage());
        return null;
    }
}

/**
 * Get examination queue list for today
 */
function getExamQueueList($limit = 10) {
    try {
        $db = getDB();

        $stmt = $db->prepare("
            SELECT v.*,
                   TIMESTAMPDIFF(MINUTE, v.created_at, NOW()) as wait_time,
                   CASE
                       WHEN v.status = 'waiting' THEN 'Waiting'
                       WHEN v.status = 'serving' THEN 'Serving'
                       WHEN v.status = 'completed' THEN 'Completed'
                       WHEN v.status = 'cancelled' THEN 'Cancelled'
                   END as status_label
            FROM visitors v
            WHERE v.service_type = 'examination'
            AND DATE(v.created_at) = CURDATE()
            ORDER BY v.queue_position ASC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();

    } catch (Exception $e) {
        error_log("Error getting exam queue list: " . $e->getMessage());
        return [];
    }
}

/**
 * Call next client in examination queue
 * Auto-completes any current serving client before calling next
 */
function callNextExamClient($staff_id) {
    try {
        $db = getDB();
        $db->beginTransaction();

        // Step 1: Auto-complete any current serving client
        $stmt = $db->prepare("
            SELECT * FROM visitors
            WHERE service_type = 'examination'
            AND DATE(created_at) = CURDATE()
            AND status = 'serving'
            AND assigned_staff_id = ?
            LIMIT 1
        ");
        $stmt->execute([$staff_id]);
        $currentClient = $stmt->fetch();

        if ($currentClient) {
            // Mark current client as completed
            $stmt = $db->prepare("
                UPDATE visitors
                SET status = 'completed',
                    completed_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$currentClient['id']]);

            // Log completion
            logUserActivity($staff_id, 'queue_action', $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', [
                'action' => 'auto_complete_on_call_next',
                'ticket_number' => $currentClient['ticket_number'],
                'visitor_name' => $currentClient['full_name']
            ]);
        }

        // Step 2: Get the next waiting client
        $stmt = $db->prepare("
            SELECT * FROM visitors
            WHERE service_type = 'examination'
            AND DATE(created_at) = CURDATE()
            AND status = 'waiting'
            ORDER BY queue_position ASC
            LIMIT 1
        ");
        $stmt->execute();
        $nextClient = $stmt->fetch();

        if (!$nextClient) {
            $db->rollBack();
            return ['success' => false, 'message' => 'No clients waiting in queue'];
        }

        // Step 3: Update next client status to serving
        $stmt = $db->prepare("
            UPDATE visitors
            SET status = 'serving',
                served_at = NOW(),
                assigned_staff_id = ?
            WHERE id = ?
        ");
        $stmt->execute([$staff_id, $nextClient['id']]);

        // Log the action
        logUserActivity($staff_id, 'queue_action', $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', [
            'action' => 'call_next_client',
            'ticket_number' => $nextClient['ticket_number'],
            'visitor_name' => $nextClient['full_name']
        ]);

        $db->commit();
        return [
            'success' => true,
            'message' => 'Client called successfully',
            'ticket' => $nextClient,
            'previous_completed' => $currentClient ? true : false
        ];

    } catch (Exception $e) {
        $db->rollBack();
        error_log("Error calling next exam client: " . $e->getMessage());
        return ['success' => false, 'message' => 'System error occurred'];
    }
}

/**
 * Complete current service for examination
 */
function completeExamService($staff_id) {
    try {
        $db = getDB();
        $db->beginTransaction();

        // Get current serving client
        $stmt = $db->prepare("
            SELECT * FROM visitors
            WHERE service_type = 'examination'
            AND DATE(created_at) = CURDATE()
            AND status = 'serving'
            AND assigned_staff_id = ?
            LIMIT 1
        ");
        $stmt->execute([$staff_id]);
        $currentClient = $stmt->fetch();

        if (!$currentClient) {
            $db->rollBack();
            return ['success' => false, 'message' => 'No client currently being served'];
        }

        // Update client status to completed
        $stmt = $db->prepare("
            UPDATE visitors
            SET status = 'completed',
                completed_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$currentClient['id']]);

        // Log the action
        logUserActivity($staff_id, 'queue_action', $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', [
            'action' => 'complete_service',
            'ticket_number' => $currentClient['ticket_number'],
            'visitor_name' => $currentClient['full_name']
        ]);

        $db->commit();
        return [
            'success' => true,
            'message' => 'Service completed successfully',
            'ticket' => $currentClient
        ];

    } catch (Exception $e) {
        $db->rollBack();
        error_log("Error completing exam service: " . $e->getMessage());
        return ['success' => false, 'message' => 'System error occurred'];
    }
}

/**
 * Get queue counts for all services (for monitor display)
 */
function getQueueCounts() {
    try {
        $db = getDB();

        $stmt = $db->query("
            SELECT
                service_type,
                COUNT(CASE WHEN status = 'waiting' THEN 1 END) as waiting_count,
                COUNT(CASE WHEN status = 'serving' THEN 1 END) as serving_count,
                COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_today
            FROM visitors
            WHERE DATE(created_at) = CURDATE()
            GROUP BY service_type
        ");

        $results = [];
        while ($row = $stmt->fetch()) {
            $results[$row['service_type']] = [
                'waiting_count' => (int)$row['waiting_count'],
                'serving_count' => (int)$row['serving_count'],
                'completed_today' => (int)$row['completed_today']
            ];
        }

        return $results;

    } catch (Exception $e) {
        error_log("Error getting queue counts: " . $e->getMessage());
        return [];
    }
}

/**
 * Get currently serving tickets for all services
 */
function getCurrentServingAll() {
    try {
        $db = getDB();

        $stmt = $db->query("
            SELECT service_type, ticket_number, queue_position
            FROM visitors
            WHERE DATE(created_at) = CURDATE()
            AND status = 'serving'
            ORDER BY served_at DESC
        ");

        $results = [];
        while ($row = $stmt->fetch()) {
            $results[$row['service_type']] = [
                'serving_ticket' => $row['ticket_number'],
                'serving_queue_number' => $row['queue_position']
            ];
        }

        return $results;

    } catch (Exception $e) {
        error_log("Error getting currently serving: " . $e->getMessage());
        return [];
    }
}

/**
 * Transfer client to different service OR different staff
 *
 * Two types of transfers:
 * 1. SERVICE TRANSFER: Completed client → different service (gets new ticket)
 * 2. STAFF TRANSFER: Waiting/Serving client → same service, different staff (keeps ticket)
 */
function transferClient($visitor_id, $new_service_type, $new_staff_id, $current_staff_id) {
    try {
        $db = getDB();
        $db->beginTransaction();

        // Get current visitor
        $stmt = $db->prepare("SELECT * FROM visitors WHERE id = ?");
        $stmt->execute([$visitor_id]);
        $visitor = $stmt->fetch();

        if (!$visitor) {
            $db->rollBack();
            return ['success' => false, 'message' => 'Visitor not found'];
        }

        // Determine transfer type
        $isSameService = ($visitor['service_type'] === $new_service_type);

        // TYPE 1: STAFF TRANSFER (Same service, different staff)
        if ($isSameService && $new_staff_id) {
            // Can transfer waiting or serving clients to another staff
            if (!in_array($visitor['status'], ['waiting', 'serving'])) {
                $db->rollBack();
                return ['success' => false, 'message' => 'Can only transfer waiting or serving clients to another staff'];
            }

            // Simply reassign the staff
            $stmt = $db->prepare("
                UPDATE visitors
                SET assigned_staff_id = ?,
                    status = 'waiting'
                WHERE id = ?
            ");
            $stmt->execute([$new_staff_id, $visitor_id]);

            // Log the transfer
            logUserActivity($current_staff_id, 'queue_action', $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', [
                'action' => 'transfer_to_staff',
                'ticket_number' => $visitor['ticket_number'],
                'visitor_name' => $visitor['full_name'],
                'from_staff_id' => $current_staff_id,
                'to_staff_id' => $new_staff_id
            ]);

            $db->commit();
            return [
                'success' => true,
                'message' => 'Client transferred to another staff member',
                'transfer_type' => 'staff',
                'ticket_number' => $visitor['ticket_number']
            ];
        }

        // TYPE 2: SERVICE TRANSFER (Serving/Completed client → different service)
        if (!$isSameService) {
            // Can only transfer serving or completed clients to different service
            if (!in_array($visitor['status'], ['serving', 'completed'])) {
                $db->rollBack();
                return ['success' => false, 'message' => 'Can only transfer serving or completed clients to a different service'];
            }

            // Get new queue position for the new service
            $stmt = $db->prepare("
                SELECT COALESCE(MAX(queue_position), 0) + 1 as new_position
                FROM visitors
                WHERE service_type = ? AND DATE(created_at) = CURDATE()
            ");
            $stmt->execute([$new_service_type]);
            $new_position = $stmt->fetch()['new_position'];

            // Generate new ticket number for new service
            $servicePrefixes = [
                'examination' => 'E',
                'renewal' => 'R',
                'registration' => 'N',
                'certificate' => 'C'
            ];
            $prefix = $servicePrefixes[$new_service_type] ?? 'X';

            // Get next ticket number for new service
            $stmt = $db->prepare("
                SELECT COUNT(*) + 1 as next_num
                FROM visitors
                WHERE service_type = ? AND DATE(created_at) = CURDATE()
            ");
            $stmt->execute([$new_service_type]);
            $next_num = $stmt->fetchColumn();
            $new_ticket = $prefix . str_pad($next_num, 3, '0', STR_PAD_LEFT);

            // Service names mapping
            $serviceNames = [
                'examination' => 'Application for Examination',
                'renewal' => 'License Renewal',
                'registration' => 'Initial Registration',
                'certificate' => 'Certificate & Authentication'
            ];

            // Update visitor - transfer to new service and reset to waiting
            $stmt = $db->prepare("
                UPDATE visitors
                SET service_type = ?,
                    service_name = ?,
                    ticket_number = ?,
                    queue_position = ?,
                    status = 'waiting',
                    assigned_staff_id = NULL,
                    served_at = NULL,
                    completed_at = NULL
                WHERE id = ?
            ");
            $stmt->execute([
                $new_service_type,
                $serviceNames[$new_service_type],
                $new_ticket,
                $new_position,
                $visitor_id
            ]);

            // Log the transfer
            logUserActivity($current_staff_id, 'queue_action', $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', [
                'action' => 'transfer_to_service',
                'old_ticket_number' => $visitor['ticket_number'],
                'new_ticket_number' => $new_ticket,
                'visitor_name' => $visitor['full_name'],
                'from_service' => $visitor['service_type'],
                'to_service' => $new_service_type
            ]);

            $db->commit();
            return [
                'success' => true,
                'message' => 'Client transferred to different service',
                'transfer_type' => 'service',
                'new_ticket' => $new_ticket,
                'new_queue_position' => $new_position
            ];
        }

        // Invalid transfer request
        $db->rollBack();
        return ['success' => false, 'message' => 'Invalid transfer request'];

    } catch (Exception $e) {
        $db->rollBack();
        error_log("Error transferring client: " . $e->getMessage());
        return ['success' => false, 'message' => 'Transfer failed'];
    }
}

/**
 * RENEWAL SERVICE FUNCTIONS (Staff B)
 */

/**
 * Get current queue statistics for renewal service
 */
function getRenewalQueueStats() {
    try {
        $db = getDB();

        // Get total waiting in renewal queue today
        $stmt = $db->prepare("
            SELECT COUNT(*) as total_waiting
            FROM visitors
            WHERE service_type = 'renewal'
            AND DATE(created_at) = CURDATE()
            AND status = 'waiting'
        ");
        $stmt->execute();
        $total_waiting = $stmt->fetch()['total_waiting'];

        // Get currently serving
        $stmt = $db->prepare("
            SELECT COUNT(*) as serving
            FROM visitors
            WHERE service_type = 'renewal'
            AND DATE(created_at) = CURDATE()
            AND status = 'serving'
        ");
        $stmt->execute();
        $serving = $stmt->fetch()['serving'];

        // Get completed today
        $stmt = $db->prepare("
            SELECT COUNT(*) as completed_today
            FROM visitors
            WHERE service_type = 'renewal'
            AND DATE(created_at) = CURDATE()
            AND status = 'completed'
        ");
        $stmt->execute();
        $completed_today = $stmt->fetch()['completed_today'];

        // Calculate average wait time
        $stmt = $db->prepare("
            SELECT AVG(estimated_wait_time) as avg_wait_time
            FROM visitors
            WHERE service_type = 'renewal'
            AND DATE(created_at) = CURDATE()
            AND status IN ('serving', 'completed')
        ");
        $stmt->execute();
        $avg_wait_time = $stmt->fetch()['avg_wait_time'] ?? 0;

        return [
            'total_waiting' => (int)$total_waiting,
            'serving' => (int)$serving,
            'completed_today' => (int)$completed_today,
            'avg_wait_time' => round($avg_wait_time, 0)
        ];

    } catch (Exception $e) {
        error_log("Error getting renewal queue stats: " . $e->getMessage());
        return [
            'total_waiting' => 0,
            'serving' => 0,
            'completed_today' => 0,
            'avg_wait_time' => 0
        ];
    }
}

/**
 * Get next ticket in renewal queue
 */
function getNextRenewalTicket() {
    try {
        $db = getDB();

        $stmt = $db->prepare("
            SELECT v.*,
                   TIMESTAMPDIFF(MINUTE, v.created_at, NOW()) as wait_time,
                   v.full_name as visitor_name
            FROM visitors v
            WHERE v.service_type = 'renewal'
            AND DATE(v.created_at) = CURDATE()
            AND v.status = 'waiting'
            ORDER BY v.queue_position ASC, v.created_at ASC
            LIMIT 1
        ");
        $stmt->execute();
        return $stmt->fetch();

    } catch (Exception $e) {
        error_log("Error getting next renewal ticket: " . $e->getMessage());
        return null;
    }
}

/**
 * Get renewal queue list for today
 */
function getRenewalQueueList($limit = 10) {
    try {
        $db = getDB();

        $stmt = $db->prepare("
            SELECT v.id, v.ticket_number, v.full_name, v.email, v.phone, v.address, v.profession, v.company,
                   v.service_type, v.service_name, v.queue_position, v.status, v.created_at,
                   TIMESTAMPDIFF(MINUTE, v.created_at, NOW()) as wait_time,
                   CASE
                       WHEN v.status = 'waiting' THEN 'Waiting'
                       WHEN v.status = 'serving' THEN 'Serving'
                       WHEN v.status = 'completed' THEN 'Completed'
                       WHEN v.status = 'cancelled' THEN 'Cancelled'
                   END as status_label
            FROM visitors v
            WHERE v.service_type = 'renewal'
            AND DATE(v.created_at) = CURDATE()
            ORDER BY v.queue_position ASC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();

    } catch (Exception $e) {
        error_log("Error getting renewal queue list: " . $e->getMessage());
        return [];
    }
}

/**
 * Call next client in renewal queue
 */
function callNextRenewalClient($staff_id) {
    try {
        $db = getDB();
        $db->beginTransaction();

        // Step 1: Auto-complete any current serving client
        $stmt = $db->prepare("
            SELECT * FROM visitors
            WHERE service_type = 'renewal'
            AND DATE(created_at) = CURDATE()
            AND status = 'serving'
            AND assigned_staff_id = ?
            LIMIT 1
        ");
        $stmt->execute([$staff_id]);
        $currentClient = $stmt->fetch();

        if ($currentClient) {
            // Mark current client as completed
            $stmt = $db->prepare("
                UPDATE visitors
                SET status = 'completed',
                    completed_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$currentClient['id']]);

            // Log completion
            logUserActivity($staff_id, 'queue_action', $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', [
                'action' => 'auto_complete_on_call_next',
                'service_type' => 'renewal',
                'ticket_number' => $currentClient['ticket_number'],
                'visitor_name' => $currentClient['full_name']
            ]);
        }

        // Step 2: Get the next waiting client
        $stmt = $db->prepare("
            SELECT id, ticket_number, full_name, email, phone, address, profession, company,
                   service_type, service_name, queue_position, status, created_at
            FROM visitors
            WHERE service_type = 'renewal'
            AND DATE(created_at) = CURDATE()
            AND status = 'waiting'
            ORDER BY queue_position ASC
            LIMIT 1
        ");
        $stmt->execute();
        $nextClient = $stmt->fetch();

        if (!$nextClient) {
            $db->rollBack();
            return ['success' => false, 'message' => 'No clients waiting in renewal queue'];
        }

        // Step 3: Update client status to serving
        $stmt = $db->prepare("
            UPDATE visitors
            SET status = 'serving',
                served_at = NOW(),
                assigned_staff_id = ?
            WHERE id = ?
        ");
        $stmt->execute([$staff_id, $nextClient['id']]);

        // Log the action
        logUserActivity($staff_id, 'queue_action', $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', [
            'action' => 'call_next_client',
            'service_type' => 'renewal',
            'ticket_number' => $nextClient['ticket_number'],
            'visitor_name' => $nextClient['full_name']
        ]);

        $db->commit();
        return [
            'success' => true,
            'message' => 'Client called successfully',
            'ticket' => $nextClient,
            'previous_completed' => $currentClient ? true : false
        ];

    } catch (Exception $e) {
        $db->rollBack();
        error_log("Error calling next renewal client: " . $e->getMessage());
        return ['success' => false, 'message' => 'System error occurred'];
    }
}

/**
 * Complete current service for renewal
 */
function completeRenewalService($staff_id) {
    try {
        $db = getDB();
        $db->beginTransaction();

        // Get current serving client
        $stmt = $db->prepare("
            SELECT id, ticket_number, full_name, email, phone, address, profession, company,
                   service_type, service_name, queue_position, status, created_at
            FROM visitors
            WHERE service_type = 'renewal'
            AND DATE(created_at) = CURDATE()
            AND status = 'serving'
            AND assigned_staff_id = ?
            LIMIT 1
        ");
        $stmt->execute([$staff_id]);
        $currentClient = $stmt->fetch();

        if (!$currentClient) {
            $db->rollBack();
            return ['success' => false, 'message' => 'No client currently being served'];
        }

        // Update client status to completed
        $stmt = $db->prepare("
            UPDATE visitors
            SET status = 'completed',
                completed_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$currentClient['id']]);

        // Log the action
        logUserActivity($staff_id, 'queue_action', $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', [
            'action' => 'complete_service',
            'service_type' => 'renewal',
            'ticket_number' => $currentClient['ticket_number'],
            'visitor_name' => $currentClient['full_name']
        ]);

        $db->commit();
        return [
            'success' => true,
            'message' => 'Service completed successfully',
            'ticket' => $currentClient
        ];

    } catch (Exception $e) {
        $db->rollBack();
        error_log("Error completing renewal service: " . $e->getMessage());
        return ['success' => false, 'message' => 'System error occurred'];
    }
}

/**
 * REGISTRATION SERVICE FUNCTIONS (Staff C)
 */

/**
 * Get current queue statistics for registration service
 */
function getRegistrationQueueStats() {
    try {
        $db = getDB();

        // Get total waiting in registration queue today
        $stmt = $db->prepare("
            SELECT COUNT(*) as total_waiting
            FROM visitors
            WHERE service_type = 'registration'
            AND DATE(created_at) = CURDATE()
            AND status = 'waiting'
        ");
        $stmt->execute();
        $total_waiting = $stmt->fetch()['total_waiting'];

        // Get currently serving
        $stmt = $db->prepare("
            SELECT COUNT(*) as serving
            FROM visitors
            WHERE service_type = 'registration'
            AND DATE(created_at) = CURDATE()
            AND status = 'serving'
        ");
        $stmt->execute();
        $serving = $stmt->fetch()['serving'];

        // Get completed today
        $stmt = $db->prepare("
            SELECT COUNT(*) as completed_today
            FROM visitors
            WHERE service_type = 'registration'
            AND DATE(created_at) = CURDATE()
            AND status = 'completed'
        ");
        $stmt->execute();
        $completed_today = $stmt->fetch()['completed_today'];

        // Calculate average wait time
        $stmt = $db->prepare("
            SELECT AVG(estimated_wait_time) as avg_wait_time
            FROM visitors
            WHERE service_type = 'registration'
            AND DATE(created_at) = CURDATE()
            AND status IN ('serving', 'completed')
        ");
        $stmt->execute();
        $avg_wait_time = $stmt->fetch()['avg_wait_time'] ?? 0;

        return [
            'total_waiting' => (int)$total_waiting,
            'serving' => (int)$serving,
            'completed_today' => (int)$completed_today,
            'avg_wait_time' => round($avg_wait_time, 0)
        ];

    } catch (Exception $e) {
        error_log("Error getting registration queue stats: " . $e->getMessage());
        return [
            'total_waiting' => 0,
            'serving' => 0,
            'completed_today' => 0,
            'avg_wait_time' => 0
        ];
    }
}

/**
 * Get next ticket in registration queue
 */
function getNextRegistrationTicket() {
    try {
        $db = getDB();

        $stmt = $db->prepare("
            SELECT v.*,
                   TIMESTAMPDIFF(MINUTE, v.created_at, NOW()) as wait_time,
                   v.full_name as visitor_name
            FROM visitors v
            WHERE v.service_type = 'registration'
            AND DATE(v.created_at) = CURDATE()
            AND v.status = 'waiting'
            ORDER BY v.queue_position ASC, v.created_at ASC
            LIMIT 1
        ");
        $stmt->execute();
        return $stmt->fetch();

    } catch (Exception $e) {
        error_log("Error getting next registration ticket: " . $e->getMessage());
        return null;
    }
}

/**
 * Get registration queue list for today
 */
function getRegistrationQueueList($limit = 10) {
    try {
        $db = getDB();

        $stmt = $db->prepare("
            SELECT v.id, v.ticket_number, v.full_name, v.email, v.phone, v.address, v.profession, v.company,
                   v.service_type, v.service_name, v.queue_position, v.status, v.created_at,
                   TIMESTAMPDIFF(MINUTE, v.created_at, NOW()) as wait_time,
                   CASE
                       WHEN v.status = 'waiting' THEN 'Waiting'
                       WHEN v.status = 'serving' THEN 'Serving'
                       WHEN v.status = 'completed' THEN 'Completed'
                       WHEN v.status = 'cancelled' THEN 'Cancelled'
                   END as status_label
            FROM visitors v
            WHERE v.service_type = 'registration'
            AND DATE(v.created_at) = CURDATE()
            ORDER BY v.queue_position ASC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();

    } catch (Exception $e) {
        error_log("Error getting registration queue list: " . $e->getMessage());
        return [];
    }
}

/**
 * Call next client in registration queue
 */
function callNextRegistrationClient($staff_id) {
    try {
        $db = getDB();
        $db->beginTransaction();

        // Step 1: Auto-complete any current serving client
        $stmt = $db->prepare("
            SELECT * FROM visitors
            WHERE service_type = 'registration'
            AND DATE(created_at) = CURDATE()
            AND status = 'serving'
            AND assigned_staff_id = ?
            LIMIT 1
        ");
        $stmt->execute([$staff_id]);
        $currentClient = $stmt->fetch();

        if ($currentClient) {
            // Mark current client as completed
            $stmt = $db->prepare("
                UPDATE visitors
                SET status = 'completed',
                    completed_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$currentClient['id']]);

            // Log completion
            logUserActivity($staff_id, 'queue_action', $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', [
                'action' => 'auto_complete_on_call_next',
                'service_type' => 'registration',
                'ticket_number' => $currentClient['ticket_number'],
                'visitor_name' => $currentClient['full_name']
            ]);
        }

        // Step 2: Get the next waiting client
        $stmt = $db->prepare("
            SELECT id, ticket_number, full_name, email, phone, address, profession, company,
                   service_type, service_name, queue_position, status, created_at
            FROM visitors
            WHERE service_type = 'registration'
            AND DATE(created_at) = CURDATE()
            AND status = 'waiting'
            ORDER BY queue_position ASC
            LIMIT 1
        ");
        $stmt->execute();
        $nextClient = $stmt->fetch();

        if (!$nextClient) {
            $db->rollBack();
            return ['success' => false, 'message' => 'No clients waiting in registration queue'];
        }

        // Step 3: Update client status to serving
        $stmt = $db->prepare("
            UPDATE visitors
            SET status = 'serving',
                served_at = NOW(),
                assigned_staff_id = ?
            WHERE id = ?
        ");
        $stmt->execute([$staff_id, $nextClient['id']]);

        // Log the action
        logUserActivity($staff_id, 'queue_action', $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', [
            'action' => 'call_next_client',
            'service_type' => 'registration',
            'ticket_number' => $nextClient['ticket_number'],
            'visitor_name' => $nextClient['full_name']
        ]);

        $db->commit();
        return [
            'success' => true,
            'message' => 'Client called successfully',
            'ticket' => $nextClient,
            'previous_completed' => $currentClient ? true : false
        ];

    } catch (Exception $e) {
        $db->rollBack();
        error_log("Error calling next registration client: " . $e->getMessage());
        return ['success' => false, 'message' => 'System error occurred'];
    }
}

/**
 * Complete current service for registration
 */
function completeRegistrationService($staff_id) {
    try {
        $db = getDB();
        $db->beginTransaction();

        // Get current serving client
        $stmt = $db->prepare("
            SELECT id, ticket_number, full_name, email, phone, address, profession, company,
                   service_type, service_name, queue_position, status, created_at
            FROM visitors
            WHERE service_type = 'registration'
            AND DATE(created_at) = CURDATE()
            AND status = 'serving'
            AND assigned_staff_id = ?
            LIMIT 1
        ");
        $stmt->execute([$staff_id]);
        $currentClient = $stmt->fetch();

        if (!$currentClient) {
            $db->rollBack();
            return ['success' => false, 'message' => 'No client currently being served'];
        }

        // Update client status to completed
        $stmt = $db->prepare("
            UPDATE visitors
            SET status = 'completed',
                completed_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$currentClient['id']]);

        // Log the action
        logUserActivity($staff_id, 'queue_action', $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', [
            'action' => 'complete_service',
            'service_type' => 'registration',
            'ticket_number' => $currentClient['ticket_number'],
            'visitor_name' => $currentClient['full_name']
        ]);

        $db->commit();
        return [
            'success' => true,
            'message' => 'Registration completed successfully',
            'ticket' => $currentClient
        ];

    } catch (Exception $e) {
        $db->rollBack();
        error_log("Error completing registration service: " . $e->getMessage());
        return ['success' => false, 'message' => 'System error occurred'];
    }
}

/**
 * CERTIFICATE SERVICE FUNCTIONS (Staff D)
 */

/**
 * Get current queue statistics for certificate service
 */
function getCertificateQueueStats() {
    try {
        $db = getDB();

        // Get total waiting in certificate queue today
        $stmt = $db->prepare("
            SELECT COUNT(*) as total_waiting
            FROM visitors
            WHERE service_type = 'certificate'
            AND DATE(created_at) = CURDATE()
            AND status = 'waiting'
        ");
        $stmt->execute();
        $total_waiting = $stmt->fetch()['total_waiting'];

        // Get currently serving
        $stmt = $db->prepare("
            SELECT COUNT(*) as serving
            FROM visitors
            WHERE service_type = 'certificate'
            AND DATE(created_at) = CURDATE()
            AND status = 'serving'
        ");
        $stmt->execute();
        $serving = $stmt->fetch()['serving'];

        // Get completed today
        $stmt = $db->prepare("
            SELECT COUNT(*) as completed_today
            FROM visitors
            WHERE service_type = 'certificate'
            AND DATE(created_at) = CURDATE()
            AND status = 'completed'
        ");
        $stmt->execute();
        $completed_today = $stmt->fetch()['completed_today'];

        // Calculate average wait time
        $stmt = $db->prepare("
            SELECT AVG(estimated_wait_time) as avg_wait_time
            FROM visitors
            WHERE service_type = 'certificate'
            AND DATE(created_at) = CURDATE()
            AND status IN ('serving', 'completed')
        ");
        $stmt->execute();
        $avg_wait_time = $stmt->fetch()['avg_wait_time'] ?? 0;

        return [
            'total_waiting' => (int)$total_waiting,
            'serving' => (int)$serving,
            'completed_today' => (int)$completed_today,
            'avg_wait_time' => round($avg_wait_time, 0)
        ];

    } catch (Exception $e) {
        error_log("Error getting certificate queue stats: " . $e->getMessage());
        return [
            'total_waiting' => 0,
            'serving' => 0,
            'completed_today' => 0,
            'avg_wait_time' => 0
        ];
    }
}

/**
 * Get next ticket in certificate queue
 */
function getNextCertificateTicket() {
    try {
        $db = getDB();

        $stmt = $db->prepare("
            SELECT v.*,
                   TIMESTAMPDIFF(MINUTE, v.created_at, NOW()) as wait_time,
                   v.full_name as visitor_name
            FROM visitors v
            WHERE v.service_type = 'certificate'
            AND DATE(v.created_at) = CURDATE()
            AND v.status = 'waiting'
            ORDER BY v.queue_position ASC, v.created_at ASC
            LIMIT 1
        ");
        $stmt->execute();
        return $stmt->fetch();

    } catch (Exception $e) {
        error_log("Error getting next certificate ticket: " . $e->getMessage());
        return null;
    }
}

/**
 * Get certificate queue list for today
 */
function getCertificateQueueList($limit = 10) {
    try {
        $db = getDB();

        $stmt = $db->prepare("
            SELECT v.id, v.ticket_number, v.full_name, v.email, v.phone, v.address, v.profession, v.company,
                   v.service_type, v.service_name, v.queue_position, v.status, v.created_at,
                   TIMESTAMPDIFF(MINUTE, v.created_at, NOW()) as wait_time,
                   CASE
                       WHEN v.status = 'waiting' THEN 'Waiting'
                       WHEN v.status = 'serving' THEN 'Serving'
                       WHEN v.status = 'completed' THEN 'Completed'
                       WHEN v.status = 'cancelled' THEN 'Cancelled'
                   END as status_label
            FROM visitors v
            WHERE v.service_type = 'certificate'
            AND DATE(v.created_at) = CURDATE()
            ORDER BY v.queue_position ASC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();

    } catch (Exception $e) {
        error_log("Error getting certificate queue list: " . $e->getMessage());
        return [];
    }
}

/**
 * Call next client in certificate queue
 */
function callNextCertificateClient($staff_id) {
    try {
        $db = getDB();
        $db->beginTransaction();

        // Step 1: Auto-complete any current serving client
        $stmt = $db->prepare("
            SELECT * FROM visitors
            WHERE service_type = 'certificate'
            AND DATE(created_at) = CURDATE()
            AND status = 'serving'
            AND assigned_staff_id = ?
            LIMIT 1
        ");
        $stmt->execute([$staff_id]);
        $currentClient = $stmt->fetch();

        if ($currentClient) {
            // Mark current client as completed
            $stmt = $db->prepare("
                UPDATE visitors
                SET status = 'completed',
                    completed_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$currentClient['id']]);

            // Log completion
            logUserActivity($staff_id, 'queue_action', $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', [
                'action' => 'auto_complete_on_call_next',
                'service_type' => 'certificate',
                'ticket_number' => $currentClient['ticket_number'],
                'visitor_name' => $currentClient['full_name']
            ]);
        }

        // Step 2: Get the next waiting client
        $stmt = $db->prepare("
            SELECT id, ticket_number, full_name, email, phone, address, profession, company,
                   service_type, service_name, queue_position, status, created_at
            FROM visitors
            WHERE service_type = 'certificate'
            AND DATE(created_at) = CURDATE()
            AND status = 'waiting'
            ORDER BY queue_position ASC
            LIMIT 1
        ");
        $stmt->execute();
        $nextClient = $stmt->fetch();

        if (!$nextClient) {
            $db->rollBack();
            return ['success' => false, 'message' => 'No clients waiting in certificate queue'];
        }

        // Step 3: Update client status to serving
        $stmt = $db->prepare("
            UPDATE visitors
            SET status = 'serving',
                served_at = NOW(),
                assigned_staff_id = ?
            WHERE id = ?
        ");
        $stmt->execute([$staff_id, $nextClient['id']]);

        // Log the action
        logUserActivity($staff_id, 'queue_action', $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', [
            'action' => 'call_next_client',
            'service_type' => 'certificate',
            'ticket_number' => $nextClient['ticket_number'],
            'visitor_name' => $nextClient['full_name']
        ]);

        $db->commit();
        return [
            'success' => true,
            'message' => 'Client called successfully',
            'ticket' => $nextClient,
            'previous_completed' => $currentClient ? true : false
        ];

    } catch (Exception $e) {
        $db->rollBack();
        error_log("Error calling next certificate client: " . $e->getMessage());
        return ['success' => false, 'message' => 'System error occurred'];
    }
}

/**
 * Complete current service for certificate
 */
function completeCertificateService($staff_id) {
    try {
        $db = getDB();
        $db->beginTransaction();

        // Get current serving client
        $stmt = $db->prepare("
            SELECT id, ticket_number, full_name, email, phone, address, profession, company,
                   service_type, service_name, queue_position, status, created_at
            FROM visitors
            WHERE service_type = 'certificate'
            AND DATE(created_at) = CURDATE()
            AND status = 'serving'
            AND assigned_staff_id = ?
            LIMIT 1
        ");
        $stmt->execute([$staff_id]);
        $currentClient = $stmt->fetch();

        if (!$currentClient) {
            $db->rollBack();
            return ['success' => false, 'message' => 'No client currently being served'];
        }

        // Update client status to completed
        $stmt = $db->prepare("
            UPDATE visitors
            SET status = 'completed',
                completed_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$currentClient['id']]);

        // Log the action
        logUserActivity($staff_id, 'queue_action', $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', [
            'action' => 'complete_service',
            'service_type' => 'certificate',
            'ticket_number' => $currentClient['ticket_number'],
            'visitor_name' => $currentClient['full_name']
        ]);

        $db->commit();
        return [
            'success' => true,
            'message' => 'Certificate service completed successfully',
            'ticket' => $currentClient
        ];

    } catch (Exception $e) {
        $db->rollBack();
        error_log("Error completing certificate service: " . $e->getMessage());
        return ['success' => false, 'message' => 'System error occurred'];
    }
}

/**
 * QUEUE ENGINE MANAGEMENT FUNCTIONS
 */

/**
 * Get queue algorithm settings from database
 */
function getQueueSettings() {
    try {
        $db = getDB();

        $stmt = $db->query("
            SELECT setting_key, setting_value
            FROM system_settings
            WHERE setting_key IN ('queue_algorithm', 'max_queue_length', 'auto_assignment', 'avg_service_time')
        ");

        $settings = [];
        while ($row = $stmt->fetch()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }

        return [
            'algorithm' => $settings['queue_algorithm'] ?? 'fifo',
            'max_queue_length' => (int)($settings['max_queue_length'] ?? 100),
            'auto_assignment' => (bool)($settings['auto_assignment'] ?? true),
            'avg_service_time' => (int)($settings['avg_service_time'] ?? 5)
        ];

    } catch (Exception $e) {
        error_log("Error getting queue settings: " . $e->getMessage());
        return [
            'algorithm' => 'fifo',
            'max_queue_length' => 100,
            'auto_assignment' => true,
            'avg_service_time' => 5
        ];
    }
}

/**
 * Get service routing rules from database
 */
function getServiceRoutingRules() {
    try {
        $db = getDB();

        $stmt = $db->query("
            SELECT
                srr.id,
                srr.service_id,
                srr.priority,
                srr.teller_assignments,
                srr.is_active,
                s.name as service_name,
                s.ticket_prefix,
                s.description
            FROM service_routing_rules srr
            INNER JOIN services s ON srr.service_id = s.id
            WHERE srr.is_active = 1 AND s.is_active = 1
            ORDER BY s.name ASC
        ");

        return $stmt->fetchAll();

    } catch (Exception $e) {
        error_log("Error getting service routing rules: " . $e->getMessage());
        return [];
    }
}

/**
 * Get routing rule by ID
 */
function getRoutingRuleById($ruleId) {
    try {
        $db = getDB();

        $stmt = $db->prepare("
            SELECT
                srr.*,
                s.name as service_name
            FROM service_routing_rules srr
            INNER JOIN services s ON srr.service_id = s.id
            WHERE srr.id = ?
        ");
        $stmt->execute([$ruleId]);

        return $stmt->fetch();

    } catch (Exception $e) {
        error_log("Error getting routing rule: " . $e->getMessage());
        return null;
    }
}

/**
 * Save queue settings to database
 */
function saveQueueSettings($data) {
    try {
        $db = getDB();
        $db->beginTransaction();

        $stmt = $db->prepare("
            INSERT INTO system_settings (setting_key, setting_value, updated_at)
            VALUES (?, ?, NOW())
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()
        ");

        $stmt->execute(['queue_algorithm', $data['algorithm']]);
        $stmt->execute(['max_queue_length', $data['max_queue_length']]);
        $stmt->execute(['auto_assignment', !empty($data['auto_assignment']) ? '1' : '0']);
        $stmt->execute(['avg_service_time', $data['avg_service_time']]);

        $db->commit();
        return ['success' => true, 'message' => 'Queue settings saved successfully'];

    } catch (Exception $e) {
        $db->rollBack();
        error_log("Error saving queue settings: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to save queue settings'];
    }
}

/**
 * Save routing rule (create or update)
 */
function saveRoutingRule($data) {
    try {
        $db = getDB();

        if (!empty($data['id'])) {
            // Update existing rule
            $stmt = $db->prepare("
                UPDATE service_routing_rules
                SET priority = ?,
                    teller_assignments = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([
                $data['priority'],
                $data['teller_assignments'],
                $data['id']
            ]);
        } else {
            // Insert new rule
            $stmt = $db->prepare("
                INSERT INTO service_routing_rules
                (service_id, priority, teller_assignments, is_active, created_at)
                VALUES (?, ?, ?, 1, NOW())
            ");
            $stmt->execute([
                $data['service_id'],
                $data['priority'],
                $data['teller_assignments']
            ]);
        }

        return ['success' => true, 'message' => 'Routing rule saved successfully'];

    } catch (Exception $e) {
        error_log("Error saving routing rule: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to save routing rule'];
    }
}

/**
 * Delete routing rule
 */
function deleteRoutingRule($ruleId) {
    try {
        $db = getDB();

        // Soft delete
        $stmt = $db->prepare("
            UPDATE service_routing_rules
            SET is_active = 0, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$ruleId]);

        return ['success' => true, 'message' => 'Routing rule deleted successfully'];

    } catch (Exception $e) {
        error_log("Error deleting routing rule: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to delete routing rule'];
    }
}

/**
 * Get available algorithms
 */
function getAvailableAlgorithms() {
    return [
        'fifo' => 'First In First Out (FIFO)',
        'priority' => 'Priority Based',
        'shortest_job' => 'Shortest Job First',
        'round_robin' => 'Round Robin'
    ];
}
?>