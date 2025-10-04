<?php
// Ticket Management Functions
// Prevent direct access
if (!defined('QMS_ACCESS')) {
    die('Direct access not permitted.');
}

/**
 * Get ticket statistics
 */
function getTicketStatistics() {
    try {
        $db = getDB();

        $stmt = $db->query("
            SELECT
                COUNT(*) as total_active,
                COUNT(CASE WHEN status = 'waiting' THEN 1 END) as waiting,
                COUNT(CASE WHEN status = 'serving' THEN 1 END) as serving,
                AVG(CASE WHEN status IN ('serving', 'completed') THEN estimated_wait_time END) as avg_wait_time,
                MAX(CASE WHEN status = 'waiting' THEN TIMESTAMPDIFF(MINUTE, created_at, NOW()) END) as longest_wait
            FROM visitors
            WHERE DATE(created_at) = CURDATE()
            AND status IN ('waiting', 'serving')
        ");

        $result = $stmt->fetch();

        // Get completed count separately
        $completedStmt = $db->query("
            SELECT COUNT(*) as completed_today
            FROM visitors
            WHERE status = 'completed'
            AND DATE(completed_at) = CURDATE()
        ");
        $completed = $completedStmt->fetch();

        return [
            'total_active' => (int)$result['total_active'],
            'waiting' => (int)$result['waiting'],
            'serving' => (int)$result['serving'],
            'on_hold' => 0,
            'avg_wait_time' => round($result['avg_wait_time'] ?? 0, 1),
            'longest_wait' => (int)($result['longest_wait'] ?? 0),
            'completed_today' => (int)($completed['completed_today'] ?? 0),
            'reassignments_today' => 0
        ];

    } catch (Exception $e) {
        error_log("Error getting ticket statistics: " . $e->getMessage());
        return [
            'total_active' => 0,
            'waiting' => 0,
            'serving' => 0,
            'on_hold' => 0,
            'avg_wait_time' => 0,
            'longest_wait' => 0,
            'completed_today' => 0,
            'reassignments_today' => 0
        ];
    }
}

/**
 * Get all active tickets with details
 */
function getAllActiveTickets() {
    try {
        $db = getDB();

        $stmt = $db->query("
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
            ORDER BY
                CASE v.status
                    WHEN 'serving' THEN 1
                    WHEN 'waiting' THEN 2
                END,
                v.queue_position ASC
        ");

        return $stmt->fetchAll();

    } catch (Exception $e) {
        error_log("Error getting active tickets: " . $e->getMessage());
        return [];
    }
}

/**
 * Get available tellers for assignment
 */
function getAvailableTellers() {
    try {
        $db = getDB();

        $stmt = $db->query("
            SELECT
                u.user_id as id,
                CONCAT(u.first_name, ' ', u.last_name) as name,
                ur.role_name,
                ts.station_name,
                COUNT(v.id) as current_serving
            FROM users u
            JOIN user_roles ur ON u.role_id = ur.role_id
            LEFT JOIN staff_profiles sp ON u.user_id = sp.user_id
            LEFT JOIN teller_stations ts ON sp.assigned_station_id = ts.station_id
            LEFT JOIN visitors v ON v.assigned_staff_id = u.user_id
                AND v.status = 'serving'
                AND DATE(v.created_at) = CURDATE()
            WHERE ur.role_name IN ('Staff_A', 'Staff_B', 'Staff_C', 'Staff_D')
            AND u.status = 'active'
            GROUP BY u.user_id
            ORDER BY current_serving ASC, u.first_name ASC
        ");

        return $stmt->fetchAll();

    } catch (Exception $e) {
        error_log("Error getting available tellers: " . $e->getMessage());
        return [];
    }
}

/**
 * Get all services
 */
function getAllServices() {
    try {
        $db = getDB();

        $stmt = $db->query("
            SELECT
                service_id as id,
                service_name as name,
                service_code
            FROM service_types
            WHERE is_active = 1
            ORDER BY service_name ASC
        ");

        return $stmt->fetchAll();

    } catch (Exception $e) {
        error_log("Error getting services: " . $e->getMessage());
        return [];
    }
}
?>
