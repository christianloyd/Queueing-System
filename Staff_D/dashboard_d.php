<?php
// Staff D - Certificate & Authentication Dashboard
session_start();
define('QMS_ACCESS', true);
require_once '../config/db.php';
require_once '../includes/queue_functions.php';

// Check if user is logged in and has correct role
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'Staff_D') {
    header('Location: ../auth/login.php');
    exit;
}

// Get staff information from session
$staff_name = $_SESSION['full_name'] ?? 'Staff D';
$staff_id = $_SESSION['user_id'];

// Get real queue data - filtered by THIS staff member
$currentQueue = getCurrentQueue('certificate', $staff_id);
$certificateStats = getCertificateQueueStats();
$nextTicket = getNextCertificateTicket();
$queueList = getCertificateQueueList(15);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff D - Certificate & Authentication | PRC Queue Management</title>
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
            --certificate-orange: #ff7b00;
            --certificate-accent: #ff9533;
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
            background: linear-gradient(135deg, var(--certificate-orange) 0%, var(--certificate-accent) 100%);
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
            background: linear-gradient(135deg, var(--certificate-orange) 0%, var(--certificate-accent) 100%);
            color: white;
            padding: 20px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .stats-row {
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            text-align: center;
            transition: transform 0.3s ease;
            border-left: 4px solid var(--certificate-orange);
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--certificate-orange);
            margin-bottom: 5px;
        }

        .stat-label {
            color: #666;
            font-weight: 500;
        }

        .queue-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }

        .current-client {
            text-align: center;
            padding: 30px;
            background: linear-gradient(135deg, var(--secondary-blue) 0%, rgba(177, 241, 249, 0.3) 100%);
            border-radius: 15px;
            margin-bottom: 20px;
        }

        .ticket-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--certificate-orange);
            margin-bottom: 10px;
        }

        .client-name {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 5px;
        }

        .service-type {
            color: #666;
            margin-bottom: 20px;
        }

        .btn-action {
            background: linear-gradient(135deg, var(--certificate-orange) 0%, var(--certificate-accent) 100%);
            border: none;
            color: white;
            padding: 12px 25px;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
            margin: 5px;
        }

        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(255, 123, 0, 0.4);
            color: white;
        }

        .queue-table {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .table thead {
            background: var(--certificate-orange);
            color: white;
        }

        .table th {
            border: none;
            padding: 15px;
            font-weight: 600;
        }

        .table td {
            border: none;
            padding: 12px 15px;
            vertical-align: middle;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .status-waiting {
            background: #fff3cd;
            color: #856404;
        }

        .status-serving {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-completed {
            background: #d4edda;
            color: #155724;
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
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <img src="../assets/images/logo.png" alt="PRC Logo">
            <h5 class="mb-0">Staff D - Certificate & Auth</h5>
            <small><?php echo htmlspecialchars($staff_name); ?></small>
        </div>

        <nav class="sidebar-nav">
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a href="dashboard_d.php" class="nav-link active">
                        <i class="fas fa-tachometer-alt"></i>
                        Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a href="queue_d.php" class="nav-link">
                        <i class="fas fa-users"></i>
                        Certificate Queue
                    </a>
                </li>
                <li class="nav-item">
                    <a href="call_next_d.php" class="nav-link">
                        <i class="fas fa-bell"></i>
                        Call Next Client
                    </a>
                </li>
                <li class="nav-item">
                    <a href="transfer_d.php" class="nav-link">
                        <i class="fas fa-exchange-alt"></i>
                        Transfer Client
                    </a>
                </li>
                <li class="nav-item">
                    <a href="reports_d.php" class="nav-link">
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
                        <i class="fas fa-certificate me-2"></i>
                        Certificate & Authentication Dashboard
                    </h2>
                    <p class="mb-0 opacity-75">Manage certificate authentication and document processing</p>
                </div>
                <div class="text-end">
                    <small>Station D - Certificate & Authentication</small><br>
                    <small>Welcome, <?php echo htmlspecialchars($staff_name); ?></small>
                </div>
            </div>
        </div>

        <!-- Stats Row -->
        <div class="row stats-row">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $certificateStats['total_waiting']; ?></div>
                    <div class="stat-label">Clients Waiting</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $certificateStats['serving']; ?></div>
                    <div class="stat-label">Currently Serving</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $certificateStats['completed_today']; ?></div>
                    <div class="stat-label">Completed Today</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $certificateStats['avg_wait_time']; ?></div>
                    <div class="stat-label">Avg Wait (min)</div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Current Client -->
            <div class="col-lg-6">
                <div class="queue-card">
                    <h4 class="mb-4">
                        <i class="fas fa-user-circle me-2"></i>
                        Current Client
                    </h4>

                    <?php if ($currentQueue): ?>
                    <div class="current-client">
                        <div class="ticket-number">NUMBER <?php echo htmlspecialchars($currentQueue['queue_position']); ?></div>
                        <small class="text-muted">Ticket: <?php echo htmlspecialchars($currentQueue['ticket_number']); ?></small>
                        <div class="client-name"><?php echo htmlspecialchars($currentQueue['visitor_name']); ?></div>
                        <div class="service-type">Certificate & Authentication of Documents</div>
                        <button class="btn-action" onclick="completeService()">
                            <i class="fas fa-check me-2"></i>
                            Complete Authentication
                        </button>
                        <button class="btn btn-warning btn-action" onclick="transferClient()">
                            <i class="fas fa-exchange-alt me-2"></i>
                            Transfer
                        </button>
                    </div>
                    <?php else: ?>
                    <div class="current-client">
                        <i class="fas fa-clock fa-4x mb-3" style="color: #ccc;"></i>
                        <h5>No Client Being Served</h5>
                        <p>Ready to call the next client</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Next in Queue -->
            <div class="col-lg-6">
                <div class="queue-card">
                    <h4 class="mb-4">
                        <i class="fas fa-forward me-2"></i>
                        Next in Queue
                    </h4>

                    <?php if ($nextTicket): ?>
                    <div class="current-client">
                        <div class="ticket-number text-secondary">NUMBER <?php echo htmlspecialchars($nextTicket['queue_position']); ?></div>
                        <small class="text-muted">Ticket: <?php echo htmlspecialchars($nextTicket['ticket_number']); ?></small>
                        <div class="client-name"><?php echo htmlspecialchars($nextTicket['visitor_name']); ?></div>
                        <div class="service-type">Waiting: <?php echo $nextTicket['wait_time']; ?> minutes</div>
                        <button class="btn-action" onclick="callNext()">
                            <i class="fas fa-bell me-2"></i>
                            Call Number <?php echo htmlspecialchars($nextTicket['queue_position']); ?>
                        </button>
                    </div>
                    <?php else: ?>
                    <div class="current-client">
                        <i class="fas fa-check-circle fa-4x mb-3" style="color: #ff7b00;"></i>
                        <h5>No Clients Waiting</h5>
                        <p>All certificate applications are up to date!</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent Queue -->
        <div class="queue-card">
            <h4 class="mb-4">
                <i class="fas fa-list me-2"></i>
                Certificate Queue Today
            </h4>

            <div class="queue-table">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Queue #</th>
                            <th>Client Name</th>
                            <th>Profession</th>
                            <th>Wait Time</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="queueTableBody">
                        <?php if (empty($queueList)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No certificate applications today</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($queueList as $ticket): ?>
                            <tr>
                                <td><strong>NUMBER <?php echo htmlspecialchars($ticket['queue_position']); ?></strong><br><small class="text-muted"><?php echo htmlspecialchars($ticket['ticket_number']); ?></small></td>
                                <td><?php echo htmlspecialchars($ticket['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($ticket['profession']); ?></td>
                                <td><?php echo $ticket['wait_time']; ?> min</td>
                                <td>
                                    <span class="status-badge status-<?php echo strtolower($ticket['status']); ?>">
                                        <?php echo htmlspecialchars($ticket['status_label']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($ticket['status'] === 'waiting'): ?>
                                    <button class="btn btn-sm btn-warning" onclick="callSpecificClient('<?php echo $ticket['id']; ?>', '<?php echo htmlspecialchars($ticket['queue_position']); ?>')">
                                        <i class="fas fa-bell"></i> Call #<?php echo $ticket['queue_position']; ?>
                                    </button>
                                    <?php elseif ($ticket['status'] === 'serving'): ?>
                                    <button class="btn btn-sm btn-success" onclick="completeSpecificClient('<?php echo $ticket['id']; ?>')">
                                        <i class="fas fa-check"></i> Complete
                                    </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Mobile Menu Toggle -->
    <button class="btn d-lg-none position-fixed" style="top: 20px; left: 20px; z-index: 1001; background: var(--certificate-orange); color: white;" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        function callNext() {
            if (confirm('Call the next client in certificate queue?')) {
                fetch('ajax/call_next_certificate.php', { method: 'POST' })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showAlert('Client called successfully!', 'success');
                            setTimeout(() => location.reload(), 1000);
                        } else {
                            showAlert(data.message || 'Error calling next client', 'error');
                        }
                    })
                    .catch(error => {
                        showAlert('Network error occurred', 'error');
                        console.error('Error:', error);
                    });
            }
        }

        function completeService() {
            if (confirm('Mark current client as completed?')) {
                fetch('ajax/complete_certificate.php', { method: 'POST' })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showAlert('Certificate authentication completed successfully!', 'success');
                            setTimeout(() => location.reload(), 1000);
                        } else {
                            showAlert(data.message || 'Error completing authentication', 'error');
                        }
                    })
                    .catch(error => {
                        showAlert('Network error occurred', 'error');
                        console.error('Error:', error);
                    });
            }
        }

        function callSpecificClient(clientId, queueNumber) {
            if (confirm(`Call queue number ${queueNumber}?`)) {
                showAlert('Feature coming soon!', 'info');
            }
        }

        function completeSpecificClient(clientId) {
            if (confirm('Mark this client as completed?')) {
                showAlert('Feature coming soon!', 'info');
            }
        }

        function transferClient() {
            window.location.href = 'transfer_d.php';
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

        // Auto-refresh queue data every 30 seconds
        setInterval(() => {
            location.reload();
        }, 30000);
    </script>
</body>
</html>