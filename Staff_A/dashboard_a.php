<?php
// Staff A Dashboard - Application for Examination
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

// Get real queue data - filtered by THIS staff member
$currentQueue = getCurrentQueue('examination', $staff_id);
$examStats = getExamQueueStats();
$nextTicket = getNextExamTicket();
$queueList = getExamQueueList(15);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff A - Application for Examination | PRC Queue Management</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/staff-interface.css" rel="stylesheet">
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

        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 20px;
            border-left: 4px solid var(--primary-blue);
        }

        .stats-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--primary-blue);
        }

        .queue-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }

        .current-ticket {
            text-align: center;
            padding: 40px;
            background: linear-gradient(135deg, var(--secondary-blue) 0%, rgba(79, 195, 247, 0.1) 100%);
            border-radius: 15px;
            margin-bottom: 30px;
        }

        .ticket-number {
            font-size: 4rem;
            font-weight: bold;
            color: var(--primary-blue);
            margin-bottom: 10px;
        }

        .btn-call-next {
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--accent-teal) 100%);
            border: none;
            color: white;
            padding: 15px 30px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(79, 195, 247, 0.3);
        }

        .btn-call-next:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(79, 195, 247, 0.4);
            color: white;
        }

        .queue-table {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .table thead {
            background: var(--primary-blue);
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
            <h5 class="mb-0">Staff A - Examination</h5>
            <small><?php echo htmlspecialchars($staff_name); ?></small>
        </div>

        <nav class="sidebar-nav">
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a href="dashboard_a.php" class="nav-link active">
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
                    <a href="call_next_a.php" class="nav-link">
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
                        <i class="fas fa-graduation-cap me-2"></i>
                        Application for Examination - Dashboard
                    </h2>
                    <p class="mb-0 opacity-75">Manage examination application queue</p>
                </div>
                <div class="text-end">
                    <small>Last updated: <span id="lastUpdate"><?php echo date('H:i:s'); ?></span></small>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Total in Queue</h6>
                            <div class="stats-number"><?php echo $examStats['total_waiting'] ?? 0; ?></div>
                        </div>
                        <div class="text-primary">
                            <i class="fas fa-users fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Currently Serving</h6>
                            <div class="stats-number"><?php echo $examStats['serving'] ?? 0; ?></div>
                        </div>
                        <div class="text-success">
                            <i class="fas fa-user-check fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Completed Today</h6>
                            <div class="stats-number"><?php echo $examStats['completed_today'] ?? 0; ?></div>
                        </div>
                        <div class="text-info">
                            <i class="fas fa-check-circle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Avg. Wait Time</h6>
                            <div class="stats-number"><?php echo $examStats['avg_wait_time'] ?? '0'; ?><small>min</small></div>
                        </div>
                        <div class="text-warning">
                            <i class="fas fa-clock fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Current Client Section -->
        <div class="row mb-4">
            <div class="col-lg-6">
                <div class="queue-card">
                    <h5 class="mb-3">
                        <i class="fas fa-user-circle me-2"></i>
                        Current Client
                    </h5>

                    <?php if ($currentQueue): ?>
                    <div class="current-ticket">
                        <div class="ticket-number">NUMBER <?php echo htmlspecialchars($currentQueue['queue_position']); ?></div>
                        <h6 class="text-muted mb-2"><?php echo htmlspecialchars($currentQueue['visitor_name']); ?></h6>
                        <p class="mb-3">Application for Examination</p>
                        <small class="text-muted">Ticket: <?php echo htmlspecialchars($currentQueue['ticket_number']); ?></small>
                        <div class="d-flex gap-2 justify-content-center mt-3">
                            <button class="btn btn-success btn-sm" onclick="completeService()">
                                <i class="fas fa-check"></i> Complete
                            </button>
                            <button class="btn btn-warning btn-sm" onclick="transferClient()">
                                <i class="fas fa-exchange-alt"></i> Transfer
                            </button>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="current-ticket">
                        <div class="text-muted">
                            <i class="fas fa-clock fa-3x mb-3"></i>
                            <h6>No client currently being served</h6>
                            <p class="small">Click "Call Next" to serve the next client</p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="queue-card">
                    <h5 class="mb-3">
                        <i class="fas fa-forward me-2"></i>
                        Next in Queue
                    </h5>

                    <?php if ($nextTicket): ?>
                    <div class="current-ticket">
                        <div class="ticket-number text-secondary">NUMBER <?php echo htmlspecialchars($nextTicket['queue_position']); ?></div>
                        <h6 class="text-muted mb-2"><?php echo htmlspecialchars($nextTicket['visitor_name']); ?></h6>
                        <p class="mb-3">Waiting for: <?php echo $nextTicket['wait_time']; ?> minutes</p>
                        <small class="text-muted">Ticket: <?php echo htmlspecialchars($nextTicket['ticket_number']); ?></small>
                        <button class="btn-call-next mt-3" onclick="callNextClient()">
                            <i class="fas fa-bell me-2"></i>
                            Call Number <?php echo htmlspecialchars($nextTicket['queue_position']); ?>
                        </button>
                    </div>
                    <?php else: ?>
                    <div class="current-ticket">
                        <div class="text-muted">
                            <i class="fas fa-check-circle fa-3x mb-3"></i>
                            <h6>No clients waiting</h6>
                            <p class="small">All examination applications are up to date!</p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Queue Table -->
        <div class="queue-table">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Ticket #</th>
                        <th>Client Name</th>
                        <th>Service</th>
                        <th>Wait Time</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="queueTableBody">
                    <?php if (empty($queueList)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted">No clients in examination queue today</td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($queueList as $ticket): ?>
                        <tr>
                            <td><strong>NUMBER <?php echo htmlspecialchars($ticket['queue_position']); ?></strong><br><small class="text-muted"><?php echo htmlspecialchars($ticket['ticket_number']); ?></small></td>
                            <td><?php echo htmlspecialchars($ticket['full_name']); ?></td>
                            <td>Application for Examination</td>
                            <td><?php echo $ticket['wait_time']; ?> min</td>
                            <td>
                                <span class="status-badge status-<?php echo strtolower($ticket['status']); ?>">
                                    <?php echo htmlspecialchars($ticket['status_label']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($ticket['status'] === 'waiting'): ?>
                                <button class="btn btn-sm btn-primary" onclick="callSpecificClient('<?php echo $ticket['id']; ?>')">
                                    <i class="fas fa-bell"></i> Call #<?php echo $ticket['queue_position']; ?>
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

    <!-- Mobile Menu Toggle -->
    <button class="btn btn-primary d-lg-none position-fixed" style="top: 20px; left: 20px; z-index: 1001;" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-refresh functionality for real-time updates
        function refreshDashboard() {
            // Update queue table
            fetch('ajax/get_exam_queue.php')
                .then(response => response.json())
                .then(data => {
                    updateQueueTable(data);
                })
                .catch(error => console.error('Error fetching queue:', error));

            // Update dashboard statistics
            fetch('ajax/get_dashboard_stats.php')
                .then(response => response.json())
                .then(data => {
                    updateDashboardStats(data);
                    updateLastUpdated();
                })
                .catch(error => console.error('Error fetching stats:', error));
        }

        function updateQueueTable(queueData) {
            const tbody = document.getElementById('queueTableBody');

            if (queueData.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">No clients in examination queue today</td></tr>';
                return;
            }

            tbody.innerHTML = queueData.map(ticket => `
                <tr>
                    <td><strong>NUMBER ${ticket.queue_position}</strong><br><small class="text-muted">${ticket.ticket_number}</small></td>
                    <td>${ticket.visitor_name}</td>
                    <td>Application for Examination</td>
                    <td>${ticket.wait_time} min</td>
                    <td><span class="status-badge status-${ticket.status}">${ticket.status_label}</span></td>
                    <td>
                        ${ticket.can_call ? `<button class="btn btn-sm btn-primary" onclick="callSpecificClient('${ticket.id}')">
                            <i class="fas fa-bell"></i> Call #${ticket.queue_position}
                        </button>` : ''}
                    </td>
                </tr>
            `).join('');
        }

        function updateDashboardStats(data) {
            if (data.stats) {
                // Update statistics cards
                const elements = {
                    'total_waiting': data.stats.total_waiting,
                    'serving': data.stats.serving,
                    'completed_today': data.stats.completed_today,
                    'avg_wait_time': data.stats.avg_wait_time
                };

                Object.keys(elements).forEach(key => {
                    const element = document.querySelector(`[data-stat="${key}"]`);
                    if (element) {
                        element.textContent = elements[key];
                    }
                });
            }

            // Update current client section
            updateCurrentClient(data.current_queue);
            updateNextClient(data.next_ticket);
        }

        function updateCurrentClient(currentQueue) {
            const currentSection = document.querySelector('.current-ticket');
            if (currentQueue) {
                currentSection.innerHTML = `
                    <div class="ticket-number">#${currentQueue.ticket_number}</div>
                    <h6 class="text-muted mb-2">${currentQueue.visitor_name}</h6>
                    <p class="mb-3">Application for Examination</p>
                    <div class="d-flex gap-2 justify-content-center">
                        <button class="btn btn-success btn-sm" onclick="completeService()">
                            <i class="fas fa-check"></i> Complete
                        </button>
                        <button class="btn btn-warning btn-sm" onclick="transferClient()">
                            <i class="fas fa-exchange-alt"></i> Transfer
                        </button>
                    </div>
                `;
            } else {
                currentSection.innerHTML = `
                    <div class="text-muted">
                        <i class="fas fa-clock fa-3x mb-3"></i>
                        <h6>No client currently being served</h6>
                        <p class="small">Click "Call Next" to serve the next client</p>
                    </div>
                `;
            }
        }

        function updateNextClient(nextTicket) {
            const nextSection = document.querySelector('.current-ticket:last-of-type');
            if (nextTicket) {
                nextSection.innerHTML = `
                    <div class="ticket-number text-secondary">#${nextTicket.ticket_number}</div>
                    <h6 class="text-muted mb-2">${nextTicket.visitor_name}</h6>
                    <p class="mb-3">Waiting for: ${nextTicket.wait_time} minutes</p>
                    <button class="btn-call-next" onclick="callNextClient()">
                        <i class="fas fa-bell me-2"></i>
                        Call Next Client
                    </button>
                `;
            } else {
                nextSection.innerHTML = `
                    <div class="text-muted">
                        <i class="fas fa-check-circle fa-3x mb-3"></i>
                        <h6>No clients waiting</h6>
                        <p class="small">All examination applications are up to date!</p>
                    </div>
                `;
            }
        }

        function updateLastUpdated() {
            document.getElementById('lastUpdate').textContent = new Date().toLocaleTimeString();
        }

        function callNextClient() {
            if (confirm('Call the next client in queue?')) {
                const button = event.target.closest('button');
                const originalText = button.innerHTML;
                button.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Calling...';
                button.disabled = true;

                fetch('ajax/call_next_exam.php', { method: 'POST' })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showAlert('Client called successfully!', 'success');
                            refreshDashboard();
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
                            refreshDashboard();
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

        function callSpecificClient(clientId) {
            if (confirm('Call this specific client?')) {
                // Implementation for calling specific client
                showAlert('Feature coming soon!', 'info');
            }
        }

        function transferClient() {
            showAlert('Transfer feature coming soon!', 'info');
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

            // Auto remove after 5 seconds
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.remove();
                }
            }, 5000);
        }

        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('show');
        }

        // Auto-refresh every 15 seconds for real-time updates
        setInterval(refreshDashboard, 15000);

        // Initial load
        document.addEventListener('DOMContentLoaded', function() {
            refreshDashboard();

            // Add data attributes to stat elements for easier updating
            const statElements = document.querySelectorAll('.stats-number');
            statElements.forEach((el, index) => {
                const statNames = ['total_waiting', 'serving', 'completed_today', 'avg_wait_time'];
                if (statNames[index]) {
                    el.setAttribute('data-stat', statNames[index]);
                }
            });
        });
    </script>
</body>
</html>