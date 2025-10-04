<?php
// Report Management Functions
// Prevent direct access
if (!defined('QMS_ACCESS')) {
    die('Direct access not permitted.');
}

/**
 * Get recent reports
 */
function getRecentReports($limit = 10) {
    try {
        $db = getDB();

        $stmt = $db->prepare("
            SELECT
                id,
                name,
                description,
                type,
                start_date,
                end_date,
                format,
                file_path,
                created_at,
                created_by
            FROM reports
            WHERE is_active = 1
            ORDER BY created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);

        return $stmt->fetchAll();

    } catch (Exception $e) {
        error_log("Error getting recent reports: " . $e->getMessage());
        return [];
    }
}

/**
 * Get today's statistics for summary
 */
function getTodayStats() {
    try {
        $db = getDB();

        $stmt = $db->query("
            SELECT
                COUNT(*) as total_tickets,
                COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed,
                AVG(CASE WHEN status IN ('serving', 'completed') THEN estimated_wait_time END) as avg_wait_time,
                AVG(CASE WHEN status = 'completed' THEN TIMESTAMPDIFF(MINUTE, served_at, completed_at) END) as avg_service_time
            FROM visitors
            WHERE DATE(created_at) = CURDATE()
        ");

        $result = $stmt->fetch();

        return [
            'total_tickets' => (int)$result['total_tickets'],
            'completed' => (int)$result['completed'],
            'avg_wait_time' => round($result['avg_wait_time'] ?? 0, 1),
            'avg_service_time' => round($result['avg_service_time'] ?? 0, 1)
        ];

    } catch (Exception $e) {
        error_log("Error getting today stats: " . $e->getMessage());
        return [
            'total_tickets' => 0,
            'completed' => 0,
            'avg_wait_time' => 0,
            'avg_service_time' => 0
        ];
    }
}

/**
 * Generate report data
 */
function generateReportData($type, $startDate, $endDate, $services = []) {
    try {
        $db = getDB();

        $servicesFilter = '';
        $params = [$startDate, $endDate];

        if (!empty($services)) {
            $placeholders = str_repeat('?,', count($services) - 1) . '?';
            $servicesFilter = "AND service_type IN ($placeholders)";
            $params = array_merge($params, $services);
        }

        switch ($type) {
            case 'daily_summary':
                $stmt = $db->prepare("
                    SELECT
                        DATE(created_at) as date,
                        COUNT(*) as total_tickets,
                        COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed,
                        AVG(estimated_wait_time) as avg_wait_time
                    FROM visitors
                    WHERE DATE(created_at) BETWEEN ? AND ?
                    $servicesFilter
                    GROUP BY DATE(created_at)
                    ORDER BY date ASC
                ");
                break;

            case 'service_breakdown':
                $stmt = $db->prepare("
                    SELECT
                        service_type,
                        service_name,
                        COUNT(*) as total_tickets,
                        COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed,
                        AVG(estimated_wait_time) as avg_wait_time
                    FROM visitors
                    WHERE DATE(created_at) BETWEEN ? AND ?
                    $servicesFilter
                    GROUP BY service_type, service_name
                    ORDER BY total_tickets DESC
                ");
                break;

            case 'staff_performance':
                $stmt = $db->prepare("
                    SELECT
                        CONCAT(u.first_name, ' ', u.last_name) as staff_name,
                        u.role,
                        COUNT(v.id) as tickets_served,
                        AVG(TIMESTAMPDIFF(MINUTE, v.served_at, v.completed_at)) as avg_service_time
                    FROM users u
                    LEFT JOIN visitors v ON v.assigned_staff_id = u.user_id
                        AND DATE(v.created_at) BETWEEN ? AND ?
                        AND v.status = 'completed'
                    WHERE u.role IN ('Staff_A', 'Staff_B', 'Staff_C', 'Staff_D')
                    GROUP BY u.user_id
                    ORDER BY tickets_served DESC
                ");
                break;

            default:
                $stmt = $db->prepare("
                    SELECT
                        COUNT(*) as total_tickets,
                        COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed,
                        AVG(estimated_wait_time) as avg_wait_time
                    FROM visitors
                    WHERE DATE(created_at) BETWEEN ? AND ?
                    $servicesFilter
                ");
                break;
        }

        $stmt->execute($params);
        return $stmt->fetchAll();

    } catch (Exception $e) {
        error_log("Error generating report data: " . $e->getMessage());
        return [];
    }
}

/**
 * Save report metadata
 */
function saveReport($data) {
    try {
        $db = getDB();

        $stmt = $db->prepare("
            INSERT INTO reports
            (name, description, type, start_date, end_date, format, file_path, created_by, created_at, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), 1)
        ");

        $stmt->execute([
            $data['name'],
            $data['description'] ?? '',
            $data['type'],
            $data['start_date'],
            $data['end_date'],
            $data['format'],
            $data['file_path'] ?? '',
            $data['created_by']
        ]);

        return [
            'success' => true,
            'report_id' => $db->lastInsertId(),
            'message' => 'Report saved successfully'
        ];

    } catch (Exception $e) {
        error_log("Error saving report: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to save report'];
    }
}

/**
 * Delete report
 */
function deleteReport($reportId) {
    try {
        $db = getDB();

        // Soft delete
        $stmt = $db->prepare("
            UPDATE reports
            SET is_active = 0, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$reportId]);

        return ['success' => true, 'message' => 'Report deleted successfully'];

    } catch (Exception $e) {
        error_log("Error deleting report: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to delete report'];
    }
}

/**
 * Helper function to format time ago
 */
function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;

    if ($diff < 60) {
        return 'Just now';
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        return date('M d, Y', $timestamp);
    }
}
?>
