<?php
// Staff A - Call Next Client Page
session_start();
define('QMS_ACCESS', true);
require_once '../config/db.php';
require_once '../includes/queue_functions.php';

// Check if user is logged in and has correct role
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'Staff_A') {
    header('Location: ../auth/login.php');
    exit;
}

// Get staff information from session
$staff_name = $_SESSION['full_name'] ?? 'Staff A';
$staff_id = $_SESSION['user_id'];

// Get queue data - filtered by THIS staff member
$currentQueue = getCurrentQueue('examination', $staff_id);
$nextTicket = getNextExamTicket();
$examStats = getExamQueueStats();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Call Next Client - Staff A | PRC Queue Management</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-blue: #4FC3F7;
            --secondary-blue: #B2F1F9;
            --accent-teal: #81E6D9;
            --sidebar-blue: #2196F3;
            --bg-light: #f8f9fa;
            --text-dark: #333;
            --border-light: #e9ecef;
        }

        body {
            background-color: var(--bg-light);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow-x: hidden;
        }

        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: 280px;
            background: linear-gradient(135deg, var(--sidebar-blue) 0%, var(--primary-blue) 100%);
            color: white;
            z-index: 1000;
            transition: transform 0.3s ease;
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }

        .sidebar-header img {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            margin-bottom: 10px;
        }

        .sidebar-nav {
            padding: 20px 0;
        }

        .nav-item {
            margin-bottom: 5px;
        }

        .nav-link {
            color: rgba(255,255,255,0.9);
            padding: 12px 25px;
            display: flex;
            align-items: center;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .nav-link:hover, .nav-link.active {
            background: rgba(255,255,255,0.1);
            color: white;
            border-left-color: white;
            transform: translateX(5px);
        }

        .nav-link i {
            width: 20px;
            margin-right: 12px;
        }

        .main-content {
            margin-left: 280px;
            padding: 20px;
            min-height: 100vh;
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--accent-teal) 100%);
            color: white;
            padding: 20px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .call-card {
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 20px;
            text-align: center;
        }

        .current-client {
            background: linear-gradient(135deg, var(--secondary-blue) 0%, rgba(79, 195, 247, 0.1) 100%);
            border-radius: 15px;
            padding: 40px;
            margin-bottom: 30px;
        }

        .ticket-display {
            font-size: 4rem;
            font-weight: bold;
            color: var(--primary-blue);
            margin-bottom: 15px;
        }

        .client-info {
            font-size: 1.2rem;
            margin-bottom: 20px;
        }

        .btn-call-large {
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--accent-teal) 100%);
            border: none;
            color: white;
            padding: 20px 40px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.3rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(79, 195, 247, 0.3);
            margin: 10px;
        }

        .btn-call-large:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(79, 195, 247, 0.4);
            color: white;
        }

        .btn-complete-large {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            color: white;
            padding: 15px 30px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            margin: 10px;
        }

        .btn-complete-large:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(40, 167, 69, 0.3);
            color: white;
        }

        .queue-status {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .status-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            border-left: 4px solid var(--primary-blue);
        }

        .status-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--primary-blue);
        }

        .status-label {
            color: #666;
            font-size: 0.9rem;
            margin-top: 5px;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.show {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .ticket-display {
                font-size: 2.5rem;
            }

            .btn-call-large {
                padding: 15px 30px;
                font-size: 1.1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <img src="../assets/images/logo.png" alt="PRC Logo">
            <h5 class="mb-0">Staff A - Examination</h5>
            <small><?php echo htmlspecialchars($staff_name); ?></small>
        </div>

        <nav class="sidebar-nav">
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a href="dashboard_a.php" class="nav-link">
                        <i class="fas fa-tachometer-alt"></i>
                        Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a href="queue_a.php" class="nav-link">
                        <i class="fas fa-users"></i>
                        Ticket Queue
                    </a>
                </li>
                <li class="nav-item">
                    <a href="call_next_a.php" class="nav-link active">
                        <i class="fas fa-bell"></i>
                        Call Next Client
                    </a>
                </li>
                <li class="nav-item">
                    <a href="transfer_a.php" class="nav-link">
                        <i class="fas fa-exchange-alt"></i>
                        Transfer Client
                    </a>
                </li>
                <li class="nav-item">
                    <a href="reports_a.php" class="nav-link">
                        <i class="fas fa-chart-bar"></i>
                        Reports
                    </a>
                </li>
                <li class="nav-item mt-auto">
                    <a href="../auth/logout.php" class="nav-link">
                        <i class="fas fa-sign-out-alt"></i>
                        Logout
                    </a>
                </li>
            </ul>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Page Header -->
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-1">
                        <i class="fas fa-bell me-2"></i>
                        Call Next Client - Examination
                    </h2>
                    <p class="mb-0 opacity-75">Manage client flow for examination applications</p>
                </div>
                <div class="text-end">
                    <small>Station A - Examination</small><br>
                    <small>Last updated: <span id="lastUpdate"><?php echo date('H:i:s'); ?></span></small>
                </div>
            </div>
        </div>

        <!-- Queue Status Cards -->
        <div class="queue-status">
            <div class="status-card">
                <div class="status-number"><?php echo $examStats['total_waiting']; ?></div>
                <div class="status-label">Clients Waiting</div>
            </div>
            <div class="status-card">
                <div class="status-number"><?php echo $examStats['serving']; ?></div>
                <div class="status-label">Currently Serving</div>
            </div>
            <div class="status-card">
                <div class="status-number"><?php echo $examStats['completed_today']; ?></div>
                <div class="status-label">Completed Today</div>
            </div>
            <div class="status-card">
                <div class="status-number"><?php echo $examStats['avg_wait_time']; ?></div>
                <div class="status-label">Avg Wait (min)</div>
            </div>
        </div>

        <div class="row">
            <!-- Current Client -->
            <div class="col-lg-6">
                <div class="call-card">
                    <h4 class="mb-4">
                        <i class="fas fa-user-circle me-2"></i>
                        Current Client
                    </h4>

                    <?php if ($currentQueue): ?>
                    <div class="current-client">
                        <div class="ticket-display">
                            <?php if (!empty($currentQueue['ticket_number'])): ?>
                                Ticket <?php echo htmlspecialchars(ltrim($currentQueue['ticket_number'], '#')); ?>
                            <?php elseif (isset($currentQueue['queue_position'])): ?>
                                Ticket <?php echo htmlspecialchars($currentQueue['queue_position']); ?>
                            <?php else: ?>
                                <span class="text-muted">---</span>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($currentQueue['ticket_number'])): ?>
                            <small class="text-muted">Ticket: <?php echo htmlspecialchars(ltrim($currentQueue['ticket_number'], '#')); ?></small>
                        <?php elseif (isset($currentQueue['queue_position'])): ?>
                            <small class="text-muted">Queue Position: <?php echo htmlspecialchars($currentQueue['queue_position']); ?></small>
                        <?php endif; ?>
                        <div class="client-info">
                            <strong><?php echo htmlspecialchars($currentQueue['visitor_name']); ?></strong><br>
                            <small class="text-muted">Application for Examination</small>
                        </div>
                        <div class="d-flex justify-content-center flex-wrap">
                            <button class="btn-complete-large" onclick="completeService()">
                                <i class="fas fa-check me-2"></i>
                                Complete Service
                            </button>
                            <button class="btn btn-warning" onclick="transferClient()" style="margin: 10px;">
                                <i class="fas fa-exchange-alt me-2"></i>
                                Transfer Client
                            </button>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="current-client">
                        <div class="text-muted">
                            <i class="fas fa-clock fa-4x mb-3" style="color: #ccc;"></i>
                            <h5>No Client Being Served</h5>
                            <p>Ready to call the next client</p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Next Client -->
            <div class="col-lg-6">
                <div class="call-card">
                    <h4 class="mb-4">
                        <i class="fas fa-forward me-2"></i>
                        Next in Queue
                    </h4>

                    <?php if ($nextTicket): ?>
                    <div class="current-client">
                        <div class="ticket-display text-secondary">
                            <?php if (!empty($nextTicket['ticket_number'])): ?>
                                Ticket <?php echo htmlspecialchars(ltrim($nextTicket['ticket_number'], '#')); ?>
                            <?php elseif (isset($nextTicket['queue_position'])): ?>
                                Ticket <?php echo htmlspecialchars($nextTicket['queue_position']); ?>
                            <?php else: ?>
                                <span class="text-muted">---</span>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($nextTicket['ticket_number'])): ?>
                            <small class="text-muted">Ticket: <?php echo htmlspecialchars(ltrim($nextTicket['ticket_number'], '#')); ?></small>
                        <?php elseif (isset($nextTicket['queue_position'])): ?>
                            <small class="text-muted">Queue Position: <?php echo htmlspecialchars($nextTicket['queue_position']); ?></small>
                        <?php endif; ?>
                        <div class="client-info">
                            <strong><?php echo htmlspecialchars($nextTicket['visitor_name']); ?></strong><br>
                            <small class="text-muted">Waiting: <?php echo $nextTicket['wait_time']; ?> minutes</small>
                        </div>
                        <button class="btn-call-large" onclick="callNextClient()">
                            <i class="fas fa-bell me-3"></i>
                            Call Next Client
                        </button>
                    </div>
                    <?php else: ?>
                    <div class="current-client">
                        <div class="text-muted">
                            <i class="fas fa-check-circle fa-4x mb-3" style="color: #28a745;"></i>
                            <h5>No Clients Waiting</h5>
                            <p>All examination applications are up to date!</p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="call-card">
            <h4 class="mb-4">
                <i class="fas fa-bolt me-2"></i>
                Quick Actions
            </h4>
            <div class="row text-center">
                <div class="col-md-3">
                    <button class="btn btn-outline-primary btn-lg mb-3" onclick="refreshPage()">
                        <i class="fas fa-sync-alt"></i><br>
                        <small>Refresh</small>
                    </button>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-outline-info btn-lg mb-3" onclick="viewQueue()">
                        <i class="fas fa-list"></i><br>
                        <small>View Queue</small>
                    </button>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-outline-warning btn-lg mb-3" onclick="transferMenu()">
                        <i class="fas fa-exchange-alt"></i><br>
                        <small>Transfer</small>
                    </button>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-outline-success btn-lg mb-3" onclick="viewReports()">
                        <i class="fas fa-chart-bar"></i><br>
                        <small>Reports</small>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile Menu Toggle -->
    <button class="btn btn-primary d-lg-none position-fixed" style="top: 20px; left: 20px; z-index: 1001;" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        function callNextClient() {
            if (confirm('Call the next client in examination queue?')) {
                const button = event.target.closest('button');
                const originalText = button.innerHTML;
                button.innerHTML = '<i class="fas fa-spinner fa-spin me-3"></i>Calling...';
                button.disabled = true;

                fetch('ajax/call_next_exam.php', { method: 'POST' })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showAlert('Client called successfully!', 'success');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            showAlert(data.message || 'Error calling next client', 'error');
                        }
                    })
                    .catch(error => {
                        showAlert('Network error occurred', 'error');
                        console.error('Error:', error);
                    })
                    .finally(() => {
                        button.innerHTML = originalText;
                        button.disabled = false;
                    });
            }
        }

        function completeService() {
            if (confirm('Mark current client as completed?')) {
                const button = event.target.closest('button');
                const originalText = button.innerHTML;
                button.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Completing...';
                button.disabled = true;

                fetch('ajax/complete_service.php', { method: 'POST' })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showAlert('Service completed successfully!', 'success');
                            setTimeout(() => location.reload(), 1500);
                        } else {
                            showAlert(data.message || 'Error completing service', 'error');
                        }
                    })
                    .catch(error => {
                        showAlert('Network error occurred', 'error');
                        console.error('Error:', error);
                    })
                    .finally(() => {
                        button.innerHTML = originalText;
                        button.disabled = false;
                    });
            }
        }

        function transferClient() {
            window.location.href = 'transfer_a.php';
        }

        function refreshPage() {
            location.reload();
        }

        function viewQueue() {
            window.location.href = 'queue_a.php';
        }

        function transferMenu() {
            window.location.href = 'transfer_a.php';
        }

        function viewReports() {
            window.location.href = 'reports_a.php';
        }

        function showAlert(message, type = 'info') {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type === 'error' ? 'danger' : type === 'success' ? 'success' : 'info'} alert-dismissible fade show position-fixed`;
            alertDiv.style.cssText = 'top: 20px; right: 20px; z-index: 9999; max-width: 400px;';
            alertDiv.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            document.body.appendChild(alertDiv);

            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.remove();
                }
            }, 5000);
        }

        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('show');
        }

        // Auto-refresh every 30 seconds
        setInterval(() => {
            document.getElementById('lastUpdate').textContent = new Date().toLocaleTimeString();
        }, 1000);

        setInterval(() => {
            location.reload();
        }, 30000);
    </script>
</body>
</html>