<?php
// Dashboard functions for admin panel

if (!defined('QMS_ACCESS')) {
    die('Direct access denied');
}

/**
 * Get total active tickets for today
 */
function getActiveTicketsCount() {
    $db = getDB();
    
    try {
        $stmt = $db->prepare("
            SELECT COUNT(*) FROM visitors 
            WHERE status IN ('waiting', 'serving') 
            AND DATE(created_at) = CURDATE()
        ");
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Error getting active tickets: " . $e->getMessage());
        return 0;
    }
}

/**
 * Get number of available tellers (staff members)
 */
function getAvailableTellersCount() {
    $db = getDB();
    
    try {
        // Count active staff members who are currently available
        $stmt = $db->prepare("
            SELECT COUNT(*) FROM users u
            JOIN user_roles ur ON u.role_id = ur.role_id
            WHERE u.status = 'active' 
            AND ur.role_name IN ('teller', 'admin')
            AND u.last_login >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ");
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Error getting available tellers: " . $e->getMessage());
        return 0;
    }
}

/**
 * Get average wait time for today
 */
function getAverageWaitTime() {
    $db = getDB();
    
    try {
        $stmt = $db->prepare("
            SELECT AVG(TIMESTAMPDIFF(MINUTE, created_at, served_at)) as avg_wait
            FROM visitors 
            WHERE status IN ('serving', 'completed')
            AND served_at IS NOT NULL
            AND DATE(created_at) = CURDATE()
        ");
        $stmt->execute();
        $result = $stmt->fetchColumn();
        return $result ? round($result, 1) : 0;
    } catch (PDOException $e) {
        error_log("Error getting average wait time: " . $e->getMessage());
        return 0;
    }
}

/**
 * Get total served tickets for today
 */
function getServedTodayCount() {
    $db = getDB();
    
    try {
        $stmt = $db->prepare("
            SELECT COUNT(*) FROM visitors 
            WHERE status = 'completed'
            AND DATE(created_at) = CURDATE()
        ");
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Error getting served count: " . $e->getMessage());
        return 0;
    }
}

/**
 * Get queue status by service type
 */
function getQueueStatusByService() {
    $db = getDB();
    
    try {
        $stmt = $db->prepare("
            SELECT 
                service_name,
                service_type,
                SUM(CASE WHEN status = 'waiting' THEN 1 ELSE 0 END) as waiting,
                SUM(CASE WHEN status = 'serving' THEN 1 ELSE 0 END) as serving,
                AVG(CASE WHEN status IN ('serving', 'completed') AND served_at IS NOT NULL 
                    THEN TIMESTAMPDIFF(MINUTE, created_at, served_at) ELSE NULL END) as avg_wait_time
            FROM visitors 
            WHERE DATE(created_at) = CURDATE()
            GROUP BY service_type, service_name
            ORDER BY service_type
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting queue status: " . $e->getMessage());
        return [];
    }
}

/**
 * Get recent activity (last 10 visitors)
 */
function getRecentActivity($limit = 10) {
    $db = getDB();
    
    try {
        $stmt = $db->prepare("
            SELECT 
                ticket_number,
                full_name,
                service_name,
                status,
                created_at,
                served_at,
                completed_at
            FROM visitors 
            WHERE DATE(created_at) = CURDATE()
            ORDER BY created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting recent activity: " . $e->getMessage());
        return [];
    }
}

/**
 * Get dashboard summary data
 */
function getDashboardSummary() {
    return [
        'active_tickets' => getActiveTicketsCount(),
        'available_tellers' => getAvailableTellersCount(),
        'average_wait_time' => getAverageWaitTime(),
        'served_today' => getServedTodayCount(),
        'queue_status' => getQueueStatusByService(),
        'recent_activity' => getRecentActivity()
    ];
}

/**
 * Get hourly statistics for today
 */
function getHourlyStats() {
    $db = getDB();
    
    try {
        $stmt = $db->prepare("
            SELECT 
                HOUR(created_at) as hour,
                COUNT(*) as total_visitors,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
            FROM visitors 
            WHERE DATE(created_at) = CURDATE()
            GROUP BY HOUR(created_at)
            ORDER BY hour
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting hourly stats: " . $e->getMessage());
        return [];
    }
}

/**
 * Get next visitors in queue for each service
 */
function getNextInQueue() {
    $db = getDB();
    
    try {
        $stmt = $db->prepare("
            SELECT 
                v.ticket_number,
                v.full_name,
                v.service_name,
                v.created_at,
                v.estimated_wait_time
            FROM visitors v
            WHERE v.status = 'waiting'
            AND DATE(v.created_at) = CURDATE()
            AND v.visitor_id IN (
                SELECT MIN(v2.visitor_id)
                FROM visitors v2
                WHERE v2.service_type = v.service_type
                AND v2.status = 'waiting'
                AND DATE(v2.created_at) = CURDATE()
                GROUP BY v2.service_type
            )
            ORDER BY v.created_at ASC
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting next in queue: " . $e->getMessage());
        return [];
    }
}

/**
 * Call next visitor for a specific service
 */
function callNextVisitor($serviceType) {
    $db = getDB();
    
    try {
        $db->beginTransaction();
        
        // Get the next visitor in queue for this service
        $stmt = $db->prepare("
            SELECT visitor_id, ticket_number, full_name 
            FROM visitors 
            WHERE service_type = ? 
            AND status = 'waiting'
            AND DATE(created_at) = CURDATE()
            ORDER BY created_at ASC
            LIMIT 1
        ");
        $stmt->execute([$serviceType]);
        $nextVisitor = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($nextVisitor) {
            // Update visitor status to serving
            $stmt = $db->prepare("
                UPDATE visitors 
                SET status = 'serving', served_at = NOW()
                WHERE visitor_id = ?
            ");
            $stmt->execute([$nextVisitor['visitor_id']]);
            
            $db->commit();
            
            return [
                'success' => true,
                'visitor' => $nextVisitor
            ];
        } else {
            $db->rollBack();
            return [
                'success' => false,
                'message' => 'No visitors waiting for this service'
            ];
        }
        
    } catch (PDOException $e) {
        $db->rollBack();
        error_log("Error calling next visitor: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Database error occurred'
        ];
    }
}

/**
 * Complete a visitor's service
 */
function completeVisitor($ticketNumber) {
    $db = getDB();
    
    try {
        $stmt = $db->prepare("
            UPDATE visitors 
            SET status = 'completed', completed_at = NOW()
            WHERE ticket_number = ?
            AND status = 'serving'
            AND DATE(created_at) = CURDATE()
        ");
        
        $result = $stmt->execute([$ticketNumber]);
        
        return [
            'success' => $result && $stmt->rowCount() > 0,
            'message' => $result ? 'Visitor service completed' : 'Visitor not found or not currently being served'
        ];
        
    } catch (PDOException $e) {
        error_log("Error completing visitor service: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Database error occurred'
        ];
    }
}
?>