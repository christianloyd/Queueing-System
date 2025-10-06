<?php
/**
 * RESET QUEUE DATA - Admin Tool
 *
 * This script clears all visitor data and resets the queue system
 * Use with caution - this cannot be undone!
 *
 * Access: Admin only
 */

session_start();
define('QMS_ACCESS', true);
require_once '../config/db.php';

// Security check - only admin can access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Administrator') {
    die('Access denied. Admin only.');
}

$message = '';
$status = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_reset'])) {

    // Double check confirmation
    if ($_POST['confirm_text'] !== 'RESET') {
        $message = 'Confirmation text does not match. Please type "RESET" exactly.';
        $status = 'error';
    } else {
        try {
            $db = getDB();

            // Disable foreign key checks
            $db->exec('SET FOREIGN_KEY_CHECKS = 0');

            // Delete all visitor data
            $db->exec('TRUNCATE TABLE visitors');

            // Reset daily ticket counters
            $db->exec('TRUNCATE TABLE daily_ticket_counters');

            // Reset auto increment
            $db->exec('ALTER TABLE visitors AUTO_INCREMENT = 1');
            $db->exec('ALTER TABLE daily_ticket_counters AUTO_INCREMENT = 1');

            // Re-enable foreign key checks
            $db->exec('SET FOREIGN_KEY_CHECKS = 1');

            // Log the action
            $stmt = $db->prepare("
                INSERT INTO user_activity_logs (user_id, action_type, ip_address, user_agent, action_details, created_at)
                VALUES (?, 'system_reset', ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $_SESSION['user_id'],
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
                json_encode(['action' => 'reset_all_queue_data', 'admin' => $_SESSION['username']])
            ]);

            $message = 'Queue data reset successfully! All visitor records have been deleted.';
            $status = 'success';

        } catch (Exception $e) {
            $message = 'Error: ' . $e->getMessage();
            $status = 'error';
        }
    }
}

// Get current data counts
try {
    $db = getDB();
    $visitorsCount = $db->query("SELECT COUNT(*) FROM visitors")->fetchColumn();
    $countersCount = $db->query("SELECT COUNT(*) FROM daily_ticket_counters")->fetchColumn();
    $logsCount = $db->query("SELECT COUNT(*) FROM user_activity_logs WHERE DATE(created_at) = CURDATE()")->fetchColumn();
} catch (Exception $e) {
    $visitorsCount = 'Error';
    $countersCount = 'Error';
    $logsCount = 'Error';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Queue Data - Admin</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .reset-container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 600px;
            width: 100%;
        }
        .warning-box {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .danger-box {
            background: #f8d7da;
            border-left: 4px solid #dc3545;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .stats-card {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <div class="text-center mb-4">
            <i class="fas fa-exclamation-triangle fa-4x text-danger mb-3"></i>
            <h2>Reset Queue Data</h2>
            <p class="text-muted">Admin Tool - Use with Caution</p>
        </div>

        <?php if ($message): ?>
        <div class="alert alert-<?php echo $status === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show">
            <i class="fas fa-<?php echo $status === 'success' ? 'check-circle' : 'exclamation-circle'; ?> me-2"></i>
            <?php echo htmlspecialchars($message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <div class="danger-box">
            <h5><i class="fas fa-skull-crossbones me-2"></i>DANGER ZONE</h5>
            <p class="mb-0">This action will permanently delete:</p>
            <ul class="mb-0">
                <li>All visitor records</li>
                <li>All ticket numbers</li>
                <li>All queue positions</li>
                <li>Daily counters</li>
            </ul>
        </div>

        <div class="warning-box">
            <h6><i class="fas fa-info-circle me-2"></i>Current Data</h6>
            <div class="stats-card">
                <span><i class="fas fa-users me-2"></i>Total Visitors</span>
                <strong class="text-primary"><?php echo $visitorsCount; ?></strong>
            </div>
            <div class="stats-card">
                <span><i class="fas fa-ticket-alt me-2"></i>Ticket Counters</span>
                <strong class="text-info"><?php echo $countersCount; ?></strong>
            </div>
            <div class="stats-card">
                <span><i class="fas fa-history me-2"></i>Today's Activity Logs</span>
                <strong class="text-secondary"><?php echo $logsCount; ?></strong>
            </div>
        </div>

        <form method="POST" onsubmit="return confirmReset()">
            <div class="mb-3">
                <label class="form-label fw-bold">Type "RESET" to confirm:</label>
                <input type="text" class="form-control form-control-lg" name="confirm_text" id="confirmText" placeholder="Type RESET here" required autocomplete="off">
                <small class="text-muted">Must be uppercase</small>
            </div>

            <div class="d-grid gap-2">
                <button type="submit" name="confirm_reset" class="btn btn-danger btn-lg">
                    <i class="fas fa-trash-alt me-2"></i>
                    Reset All Queue Data
                </button>
                <a href="index.php" class="btn btn-secondary btn-lg">
                    <i class="fas fa-arrow-left me-2"></i>
                    Cancel & Go Back
                </a>
            </div>
        </form>

        <div class="mt-4 text-center">
            <small class="text-muted">
                <i class="fas fa-user-shield me-1"></i>
                Logged in as: <strong><?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?></strong>
            </small>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        function confirmReset() {
            const confirmText = document.getElementById('confirmText').value;

            if (confirmText !== 'RESET') {
                alert('Please type "RESET" exactly (uppercase) to confirm.');
                return false;
            }

            return confirm(
                '⚠️ FINAL CONFIRMATION ⚠️\n\n' +
                'This will DELETE ALL visitor data permanently!\n\n' +
                'This action CANNOT be undone.\n\n' +
                'Are you absolutely sure you want to continue?'
            );
        }
    </script>
</body>
</html>
