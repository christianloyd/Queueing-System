<?php
// Visitor functions for queue management system

if (!defined('QMS_ACCESS')) {
    die('Direct access denied');
}

/**
 * Generate next ticket number for a service
 */
function generateTicketNumber($serviceType) {
    $db = getDB();
    
    // Service prefixes
    $prefixes = [
        'examination' => 'E',
        'renewal' => 'R',
        'registration' => 'N',
        'certificate' => 'C'
    ];
    
    $prefix = $prefixes[$serviceType] ?? 'X';
    $today = date('Y-m-d');
    
    try {
        // Get or create counter for today
        $stmt = $db->prepare("
            INSERT INTO daily_ticket_counters (service_type, counter_date, last_number) 
            VALUES (?, ?, 0) 
            ON DUPLICATE KEY UPDATE last_number = last_number + 1
        ");
        $stmt->execute([$serviceType, $today]);
        
        // Get the current counter
        $stmt = $db->prepare("
            SELECT last_number FROM daily_ticket_counters 
            WHERE service_type = ? AND counter_date = ?
        ");
        $stmt->execute([$serviceType, $today]);
        $counter = $stmt->fetchColumn();
        
        // If no counter exists, create it
        if ($counter === false) {
            $counter = 1;
            $stmt = $db->prepare("
                INSERT INTO daily_ticket_counters (service_type, counter_date, last_number) 
                VALUES (?, ?, 1)
            ");
            $stmt->execute([$serviceType, $today]);
        } else {
            $counter++;
            // Update counter
            $stmt = $db->prepare("
                UPDATE daily_ticket_counters 
                SET last_number = ? 
                WHERE service_type = ? AND counter_date = ?
            ");
            $stmt->execute([$counter, $serviceType, $today]);
        }
        
        return $prefix . str_pad($counter, 3, '0', STR_PAD_LEFT);
        
    } catch (PDOException $e) {
        error_log("Error generating ticket number: " . $e->getMessage());
        return false;
    }
}

/**
 * Check for duplicate registration today
 */
function checkDuplicateVisitor($email, $phone) {
    $db = getDB();
    
    try {
        $stmt = $db->prepare("
            SELECT COUNT(*) FROM visitors 
            WHERE (email = ? OR phone = ?) 
            AND DATE(created_at) = CURDATE()
        ");
        $stmt->execute([$email, $phone]);
        return $stmt->fetchColumn() > 0;
    } catch (PDOException $e) {
        error_log("Error checking duplicate visitor: " . $e->getMessage());
        return false;
    }
}

/**
 * Get current queue position for a service
 */
function getCurrentQueuePosition($serviceType) {
    $db = getDB();
    
    try {
        $stmt = $db->prepare("
            SELECT COUNT(*) FROM visitors 
            WHERE service_type = ? 
            AND status IN ('waiting', 'serving') 
            AND DATE(created_at) = CURDATE()
        ");
        $stmt->execute([$serviceType]);
        return $stmt->fetchColumn() + 1;
    } catch (PDOException $e) {
        error_log("Error getting queue position: " . $e->getMessage());
        return 1;
    }
}

/**
 * Calculate estimated wait time
 */
function calculateEstimatedWaitTime($serviceType, $queuePosition) {
    // Average service time in minutes per service type
    $avgServiceTime = [
        'examination' => 15,
        'renewal' => 10,
        'registration' => 20,
        'certificate' => 8
    ];
    
    $serviceTime = $avgServiceTime[$serviceType] ?? 12;
    
    // Estimated wait time = (queue position - 1) * average service time
    return max(0, ($queuePosition - 1) * $serviceTime);
}

/**
 * Register a new visitor
 */
function registerVisitor($data) {
    $db = getDB();
    
    try {
        // Check for duplicates
        if (checkDuplicateVisitor($data['email'], $data['phone'])) {
            return [
                'success' => false,
                'error' => 'You have already registered today. Please check your previous ticket or contact staff for assistance.'
            ];
        }
        
        // Generate ticket number
        $ticketNumber = generateTicketNumber($data['service']);
        if (!$ticketNumber) {
            return [
                'success' => false,
                'error' => 'Failed to generate ticket number. Please try again.'
            ];
        }
        
        // Get queue position and estimated wait time
        $queuePosition = getCurrentQueuePosition($data['service']);
        $estimatedWait = calculateEstimatedWaitTime($data['service'], $queuePosition);
        
        // Service names mapping
        $serviceNames = [
            'examination' => 'Application for Examination',
            'renewal' => 'License Renewal',
            'registration' => 'Initial Registration of New Profession',
            'certificate' => 'Certificate & Authentication of Documents'
        ];
        
        // Insert visitor record
        $stmt = $db->prepare("
            INSERT INTO visitors (
                ticket_number, full_name, email, phone, address, 
                profession, company, service_type, service_name, 
                queue_position, estimated_wait_time
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $result = $stmt->execute([
            $ticketNumber,
            $data['fullName'],
            $data['email'],
            $data['phone'],
            $data['address'],
            $data['profession'],
            $data['company'],
            $data['service'],
            $serviceNames[$data['service']],
            $queuePosition,
            $estimatedWait
        ]);
        
        if ($result) {
            return [
                'success' => true,
                'ticket_number' => $ticketNumber,
                'queue_position' => $queuePosition,
                'estimated_wait' => $estimatedWait,
                'service_name' => $serviceNames[$data['service']],
                'visitor_id' => $db->lastInsertId()
            ];
        } else {
            return [
                'success' => false,
                'error' => 'Failed to register visitor. Please try again.'
            ];
        }
        
    } catch (PDOException $e) {
        error_log("Error registering visitor: " . $e->getMessage());
        return [
            'success' => false,
            'error' => 'Database error occurred. Please try again later.'
        ];
    }
}

/**
 * Get visitor by ticket number
 */
function getVisitorByTicket($ticketNumber) {
    $db = getDB();
    
    try {
        $stmt = $db->prepare("
            SELECT * FROM visitors 
            WHERE ticket_number = ? 
            AND DATE(created_at) = CURDATE()
        ");
        $stmt->execute([$ticketNumber]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting visitor by ticket: " . $e->getMessage());
        return false;
    }
}

/**
 * Get today's queue for a specific service
 */
function getTodayQueue($serviceType = null) {
    $db = getDB();
    
    try {
        if ($serviceType) {
            $stmt = $db->prepare("
                SELECT * FROM visitors 
                WHERE service_type = ? 
                AND DATE(created_at) = CURDATE() 
                ORDER BY created_at ASC
            ");
            $stmt->execute([$serviceType]);
        } else {
            $stmt = $db->prepare("
                SELECT * FROM visitors 
                WHERE DATE(created_at) = CURDATE() 
                ORDER BY created_at ASC
            ");
            $stmt->execute();
        }
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting today's queue: " . $e->getMessage());
        return [];
    }
}

/**
 * Update visitor status
 */
function updateVisitorStatus($ticketNumber, $status) {
    $db = getDB();
    
    try {
        $timeField = '';
        if ($status === 'serving') {
            $timeField = ', served_at = NOW()';
        } elseif ($status === 'completed') {
            $timeField = ', completed_at = NOW()';
        }
        
        $stmt = $db->prepare("
            UPDATE visitors 
            SET status = ? $timeField
            WHERE ticket_number = ? 
            AND DATE(created_at) = CURDATE()
        ");
        
        return $stmt->execute([$status, $ticketNumber]);
        
    } catch (PDOException $e) {
        error_log("Error updating visitor status: " . $e->getMessage());
        return false;
    }
}

/**
 * Get queue statistics for today
 */
function getTodayQueueStats() {
    $db = getDB();
    
    try {
        $stmt = $db->prepare("
            SELECT 
                service_type,
                service_name,
                COUNT(*) as total,
                SUM(CASE WHEN status = 'waiting' THEN 1 ELSE 0 END) as waiting,
                SUM(CASE WHEN status = 'serving' THEN 1 ELSE 0 END) as serving,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                AVG(estimated_wait_time) as avg_wait_time
            FROM visitors 
            WHERE DATE(created_at) = CURDATE()
            GROUP BY service_type, service_name
            ORDER BY service_type
        ");
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        error_log("Error getting queue stats: " . $e->getMessage());
        return [];
    }
}
?>