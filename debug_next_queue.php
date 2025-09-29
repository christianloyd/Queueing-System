<?php
// Debug next queue issue
define('QMS_ACCESS', true);
require_once 'config/db.php';
require_once 'includes/queue_functions.php';

echo "<h2>Debug Next Queue Issue</h2>";

try {
    $db = getDB();

    // Show all examination visitors today
    echo "<h3>All Examination Visitors Today:</h3>";
    $stmt = $db->query("
        SELECT id, ticket_number, full_name, queue_position, status, created_at,
               TIMESTAMPDIFF(MINUTE, created_at, NOW()) as wait_time
        FROM visitors
        WHERE service_type = 'examination'
        AND DATE(created_at) = CURDATE()
        ORDER BY queue_position ASC, created_at ASC
    ");
    $allVisitors = $stmt->fetchAll();

    if ($allVisitors) {
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>ID</th><th>Ticket</th><th>Name</th><th>Queue Pos</th><th>Status</th><th>Wait Time</th><th>Created</th></tr>";
        foreach ($allVisitors as $visitor) {
            echo "<tr>";
            echo "<td>" . $visitor['id'] . "</td>";
            echo "<td>" . $visitor['ticket_number'] . "</td>";
            echo "<td>" . $visitor['full_name'] . "</td>";
            echo "<td><strong>" . $visitor['queue_position'] . "</strong></td>";
            echo "<td>" . $visitor['status'] . "</td>";
            echo "<td>" . $visitor['wait_time'] . " min</td>";
            echo "<td>" . $visitor['created_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No examination visitors found for today</p>";
    }

    // Test getCurrentQueue function
    echo "<h3>Current Queue (being served):</h3>";
    $currentQueue = getCurrentQueue('examination');
    if ($currentQueue) {
        echo "<p><strong>Currently Serving:</strong> " . $currentQueue['visitor_name'] . " (Queue Position: " . ($currentQueue['queue_position'] ?? 'N/A') . ")</p>";
    } else {
        echo "<p>No one currently being served</p>";
    }

    // Test getNextExamTicket function
    echo "<h3>Next in Queue:</h3>";
    $nextTicket = getNextExamTicket();
    if ($nextTicket) {
        echo "<p><strong>Next:</strong> " . $nextTicket['visitor_name'] . " (Queue Position: " . $nextTicket['queue_position'] . ")</p>";
        echo "<p>Ticket: " . $nextTicket['ticket_number'] . "</p>";
        echo "<p>Wait Time: " . $nextTicket['wait_time'] . " minutes</p>";
    } else {
        echo "<p>No one waiting in queue</p>";
    }

    // Show waiting visitors only
    echo "<h3>Waiting Visitors Only:</h3>";
    $stmt = $db->query("
        SELECT ticket_number, full_name, queue_position,
               TIMESTAMPDIFF(MINUTE, created_at, NOW()) as wait_time
        FROM visitors
        WHERE service_type = 'examination'
        AND DATE(created_at) = CURDATE()
        AND status = 'waiting'
        ORDER BY queue_position ASC, created_at ASC
    ");
    $waitingVisitors = $stmt->fetchAll();

    if ($waitingVisitors) {
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>Ticket</th><th>Name</th><th>Queue Position</th><th>Wait Time</th></tr>";
        foreach ($waitingVisitors as $visitor) {
            echo "<tr>";
            echo "<td>" . $visitor['ticket_number'] . "</td>";
            echo "<td>" . $visitor['full_name'] . "</td>";
            echo "<td><strong>" . $visitor['queue_position'] . "</strong></td>";
            echo "<td>" . $visitor['wait_time'] . " min</td>";
            echo "</tr>";
        }
        echo "</table>";

        echo "<p><strong>Expected Next:</strong> " . $waitingVisitors[0]['full_name'] . " (Queue Position: " . $waitingVisitors[0]['queue_position'] . ")</p>";
    } else {
        echo "<p>No visitors currently waiting</p>";
    }

    // Test the queue position assignment
    echo "<h3>Test Current Queue Position Logic:</h3>";
    $stmt = $db->prepare("
        SELECT COUNT(*) as count FROM visitors
        WHERE service_type = 'examination'
        AND status IN ('waiting', 'serving')
        AND DATE(created_at) = CURDATE()
    ");
    $stmt->execute();
    $currentCount = $stmt->fetch()['count'];
    echo "<p>Current queue count (waiting + serving): <strong>" . $currentCount . "</strong></p>";
    echo "<p>Next new visitor would get queue position: <strong>" . ($currentCount + 1) . "</strong></p>";

} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>