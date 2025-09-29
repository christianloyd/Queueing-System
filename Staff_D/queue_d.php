<?php
// Staff D - Certificate Queue Management Page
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

// Get queue data
$queueList = getCertificateQueueList(50);
$certificateStats = getCertificateQueueStats();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate Queue Management - Staff D | PRC Queue Management</title>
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

        .queue-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 20px;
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

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .queue-filters {
            margin-bottom: 20px;
        }

        .filter-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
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
                    <a href="dashboard_d.php" class="nav-link">
                        <i class="fas fa-tachometer-alt"></i>
                        Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a href="queue_d.php" class="nav-link active">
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
                        <i class="fas fa-users me-2"></i>
                        Certificate & Authentication Queue Management
                    </h2>
                    <p class="mb-0 opacity-75">Manage certificate authentication and document processing queue</p>
                </div>
                <div class="text-end">
                    <small>Total Queue: <?php echo $certificateStats['total_waiting'] + $certificateStats['serving']; ?></small><br>
                    <small>Last updated: <span id="lastUpdate"><?php echo date('H:i:s'); ?></span></small>
                </div>
            </div>
        </div>

        <!-- Queue Filters -->
        <div class="queue-filters">
            <div class="filter-card">
                <div class="row align-items-center">
                    <div class="col-md-3">
                        <label for="statusFilter" class="form-label">Filter by Status:</label>
                        <select id="statusFilter" class="form-select">
                            <option value="">All Status</option>
                            <option value="waiting">Waiting</option>
                            <option value="serving">Serving</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="searchTicket" class="form-label">Search Queue/Ticket:</label>
                        <input type="text" id="searchTicket" class="form-control" placeholder="Enter queue or ticket number...">
                    </div>
                    <div class="col-md-3">
                        <label for="searchName" class="form-label">Search Name:</label>
                        <input type="text" id="searchName" class="form-control" placeholder="Enter client name...">
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="button" class="btn me-2" style="background: var(--certificate-orange); color: white;" onclick="refreshQueue()">
                            <i class="fas fa-sync-alt"></i> Refresh
                        </button>
                        <button type="button" class="btn" style="background: var(--certificate-accent); color: white;" onclick="callNextClient()">
                            <i class="fas fa-bell"></i> Call Next
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Queue Table -->
        <div class="queue-table">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Queue #</th>
                        <th>Client Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Profession</th>
                        <th>Wait Time</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="queueTableBody">
                    <?php if (empty($queueList)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">No clients in certificate queue today</td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($queueList as $ticket): ?>
                        <tr data-status="<?php echo $ticket['status']; ?>">
                            <td><strong>NUMBER <?php echo htmlspecialchars($ticket['queue_position']); ?></strong><br><small class="text-muted">Ticket: <?php echo htmlspecialchars($ticket['ticket_number']); ?></small></td>
                            <td><?php echo htmlspecialchars($ticket['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($ticket['email']); ?></td>
                            <td><?php echo htmlspecialchars($ticket['phone']); ?></td>
                            <td><?php echo htmlspecialchars($ticket['profession']); ?></td>
                            <td><?php echo $ticket['wait_time']; ?> min</td>
                            <td>
                                <span class="status-badge status-<?php echo strtolower($ticket['status']); ?>">
                                    <?php echo htmlspecialchars($ticket['status_label']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="btn-group" role="group">
                                    <?php if ($ticket['status'] === 'waiting'): ?>
                                    <button class="btn btn-sm" style="background: var(--certificate-orange); color: white;" onclick="callSpecificClient('<?php echo $ticket['id']; ?>', '<?php echo htmlspecialchars($ticket['queue_position']); ?>')">
                                        <i class="fas fa-bell"></i>
                                    </button>
                                    <?php endif; ?>

                                    <?php if ($ticket['status'] === 'serving'): ?>
                                    <button class="btn btn-sm btn-success" onclick="completeService('<?php echo $ticket['id']; ?>')">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <?php endif; ?>

                                    <button class="btn btn-sm btn-info" onclick="viewClientDetails('<?php echo $ticket['id']; ?>')">
                                        <i class="fas fa-eye"></i>
                                    </button>

                                    <?php if ($ticket['status'] === 'waiting' || $ticket['status'] === 'serving'): ?>
                                    <button class="btn btn-sm btn-warning" onclick="transferClient('<?php echo $ticket['id']; ?>')">
                                        <i class="fas fa-exchange-alt"></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Mobile Menu Toggle -->
    <button class="btn d-lg-none position-fixed" style="top: 20px; left: 20px; z-index: 1001; background: var(--certificate-orange); color: white;" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        // Queue management functions
        function refreshQueue() {
            location.reload();
        }

        function callNextClient() {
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

        function callSpecificClient(clientId, queueNumber) {
            if (confirm(`Call queue number ${queueNumber}?`)) {
                showAlert('Feature coming soon!', 'info');
            }
        }

        function completeService(clientId) {
            if (confirm('Mark this client as completed?')) {
                fetch('ajax/complete_certificate.php', { method: 'POST' })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showAlert('Service completed successfully!', 'success');
                            setTimeout(() => location.reload(), 1000);
                        } else {
                            showAlert(data.message || 'Error completing service', 'error');
                        }
                    })
                    .catch(error => {
                        showAlert('Network error occurred', 'error');
                        console.error('Error:', error);
                    });
            }
        }

        function viewClientDetails(clientId) {
            showAlert('Client details feature coming soon!', 'info');
        }

        function transferClient(clientId) {
            window.location.href = `transfer_d.php?client=${clientId}`;
        }

        // Filter functions
        document.getElementById('statusFilter').addEventListener('change', function() {
            const status = this.value.toLowerCase();
            const rows = document.querySelectorAll('#queueTableBody tr[data-status]');

            rows.forEach(row => {
                if (status === '' || row.dataset.status === status) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });

        document.getElementById('searchTicket').addEventListener('input', function() {
            const search = this.value.toLowerCase();
            const rows = document.querySelectorAll('#queueTableBody tr[data-status]');

            rows.forEach(row => {
                const ticketCell = row.cells[0].textContent.toLowerCase();
                if (search === '' || ticketCell.includes(search)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });

        document.getElementById('searchName').addEventListener('input', function() {
            const search = this.value.toLowerCase();
            const rows = document.querySelectorAll('#queueTableBody tr[data-status]');

            rows.forEach(row => {
                const nameCell = row.cells[1].textContent.toLowerCase();
                if (search === '' || nameCell.includes(search)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });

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

        // Update last updated time
        function updateLastUpdated() {
            document.getElementById('lastUpdate').textContent = new Date().toLocaleTimeString();
        }

        // Auto-refresh every 30 seconds
        setInterval(updateLastUpdated, 1000);
    </script>
</body>
</html>