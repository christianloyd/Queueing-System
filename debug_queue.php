<?php
// Debug script to test queue functions
session_start();
define('QMS_ACCESS', true);
require_once 'config/db.php';
require_once 'includes/queue_functions.php';

echo "<h2>Debug Queue Functions</h2>";

// Test database connection
try {
    $db = getDB();
    echo "<p style='color: green;'>✓ Database connection successful</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Database connection failed: " . $e->getMessage() . "</p>";
    exit;
}

// Check if visitors table exists and has data
try {
    $stmt = $db->query("SELECT COUNT(*) as total FROM visitors WHERE DATE(created_at) = CURDATE()");
    $total = $stmt->fetch()['total'];
    echo "<p>Total visitors today: <strong>$total</strong></p>";

    $stmt = $db->query("SELECT COUNT(*) as exam_total FROM visitors WHERE service_type = 'examination' AND DATE(created_at) = CURDATE()");
    $exam_total = $stmt->fetch()['exam_total'];
    echo "<p>Examination visitors today: <strong>$exam_total</strong></p>";

} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error checking visitors table: " . $e->getMessage() . "</p>";
}

// Test getNextExamTicket function
echo "<h3>Testing getNextExamTicket():</h3>";
$nextTicket = getNextExamTicket();
if ($nextTicket) {
    echo "<pre>";
    print_r($nextTicket);
    echo "</pre>";
} else {
    echo "<p>No next ticket found</p>";
}

// Test getCurrentQueue function
echo "<h3>Testing getCurrentQueue('examination'):</h3>";
$currentQueue = getCurrentQueue('examination');
if ($currentQueue) {
    echo "<pre>";
    print_r($currentQueue);
    echo "</pre>";
} else {
    echo "<p>No current queue found</p>";
}

// Test getExamQueueStats function
echo "<h3>Testing getExamQueueStats():</h3>";
$examStats = getExamQueueStats();
echo "<pre>";
print_r($examStats);
echo "</pre>";

// Show raw data from visitors table
echo "<h3>Raw visitors data (examination, today):</h3>";
try {
    $stmt = $db->query("
        SELECT id, ticket_number, full_name, queue_position, status, created_at
        FROM visitors
        WHERE service_type = 'examination'
        AND DATE(created_at) = CURDATE()
        ORDER BY queue_position ASC
        LIMIT 10
    ");
    $visitors = $stmt->fetchAll();

    if ($visitors) {
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>ID</th><th>Ticket</th><th>Name</th><th>Queue Pos</th><th>Status</th><th>Created</th></tr>";
        foreach ($visitors as $visitor) {
            echo "<tr>";
            echo "<td>" . $visitor['id'] . "</td>";
            echo "<td>" . $visitor['ticket_number'] . "</td>";
            echo "<td>" . $visitor['full_name'] . "</td>";
            echo "<td>" . $visitor['queue_position'] . "</td>";
            echo "<td>" . $visitor['status'] . "</td>";
            echo "<td>" . $visitor['created_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No examination visitors found for today</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error getting raw data: " . $e->getMessage() . "</p>";
}
?>