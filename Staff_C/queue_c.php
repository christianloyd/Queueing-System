<?php
// Staff C - Registration Queue Management
session_start();
define('QMS_ACCESS', true);
require_once '../config/db.php';
require_once '../includes/queue_functions.php';

// Check if user is logged in and has correct role
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'Staff_C') {
    header('Location: ../auth/login.php');
    exit;
}

// Get staff information from session
$staff_name = $_SESSION['full_name'] ?? 'Staff C';
$staff_id = $_SESSION['user_id'];

// Get registration queue data
$queueList = getRegistrationQueueList(50); // Get up to 50 items
$registrationStats = getRegistrationQueueStats();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Queue | PRC Queue Management</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --registration-purple: #6f42c1;
            --registration-accent: #8e5ad8;
            --bg-light: #f8f9fa;
        }

        body {
            background-color: var(--bg-light);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: 280px;
            background: linear-gradient(135deg, var(--registration-purple) 0%, var(--registration-accent) 100%);
            color: white;
            z-index: 1000;
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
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
            background: linear-gradient(135deg, var(--registration-purple) 0%, var(--registration-accent) 100%);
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
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            text-align: center;
            border-left: 4px solid var(--registration-purple);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--registration-purple);
        }

        .table thead {
            background: var(--registration-purple);
            color: white;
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

        .filter-section {
            background: white;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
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
            <h5 class="mb-0">Staff C - Initial Registration</h5>
            <small><?php echo htmlspecialchars($staff_name); ?></small>
        </div>

        <nav class="sidebar-nav">
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a href="dashboard_c.php" class="nav-link">
                        <i class="fas fa-tachometer-alt"></i>
                        Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a href="queue_c.php" class="nav-link active">
                        <i class="fas fa-users"></i>
                        Registration Queue
                    </a>
                </li>
                <li class="nav-item">
                    <a href="call_next_c.php" class="nav-link">
                        <i class="fas fa-bell"></i>
                        Call Next Client
                    </a>
                </li>
                <li class="nav-item">
                    <a href="transfer_c.php" class="nav-link">
                        <i class="fas fa-exchange-alt"></i>
                        Transfer Client
                    </a>
                </li>
                <li class="nav-item">
                    <a href="reports_c.php" class="nav-link">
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
            <h2><i class="fas fa-users me-2"></i>Registration Queue</h2>
            <p class="mb-0 opacity-75">View and manage all registration applications</p>
        </div>

        <!-- Stats Row -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $registrationStats['total_waiting']; ?></div>
                    <div class="stat-label">Waiting</div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $registrationStats['serving']; ?></div>
                    <div class="stat-label">Serving</div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $registrationStats['completed_today']; ?></div>
                    <div class="stat-label">Completed</div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $registrationStats['avg_wait_time']; ?></div>
                    <div class="stat-label">Avg Wait (min)</div>
                </div>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-section">
            <div class="row">
                <div class="col-md-4">
                    <label>Filter by Status:</label>
                    <select class="form-select" id="statusFilter" onchange="filterQueue()">
                        <option value="all">All Statuses</option>
                        <option value="waiting">Waiting</option>
                        <option value="serving">Currently Serving</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label>Search Client:</label>
                    <input type="text" class="form-control" id="searchInput" placeholder="Search by name or ticket..." onkeyup="filterQueue()">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button class="btn btn-primary w-100" onclick="location.reload()">
                        <i class="fas fa-sync-alt me-2"></i>Refresh Queue
                    </button>
                </div>
            </div>
        </div>

        <!-- Queue Table -->
        <div class="queue-card">
            <h4 class="mb-4">
                <i class="fas fa-list me-2"></i>
                All Registration Applications Today
            </h4>

            <div class="table-responsive">
                <table class="table table-hover" id="queueTable">
                    <thead>
                        <tr>
                            <th>Queue #</th>
                            <th>Ticket Number</th>
                            <th>Client Name</th>
                            <th>Profession</th>
                            <th>Time Arrived</th>
                            <th>Wait Time</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($queueList)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No registration applications today</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($queueList as $ticket): ?>
                            <tr data-status="<?php echo strtolower($ticket['status']); ?>">
                                <td><strong>NUMBER <?php echo htmlspecialchars($ticket['queue_position']); ?></strong></td>
                                <td><small class="text-muted"><?php echo htmlspecialchars($ticket['ticket_number']); ?></small></td>
                                <td><?php echo htmlspecialchars($ticket['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($ticket['profession']); ?></td>
                                <td><?php echo isset($ticket['created_at']) ? date('h:i A', strtotime($ticket['created_at'])) : 'N/A'; ?></td>
                                <td><?php echo $ticket['wait_time']; ?> min</td>
                                <td>
                                    <span class="status-badge status-<?php echo strtolower($ticket['status']); ?>">
                                        <?php echo htmlspecialchars($ticket['status_label']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($ticket['status'] === 'waiting'): ?>
                                    <button class="btn btn-sm btn-primary" onclick="callClient('<?php echo $ticket['id']; ?>', '<?php echo htmlspecialchars($ticket['queue_position']); ?>')">
                                        <i class="fas fa-bell"></i> Call
                                    </button>
                                    <?php elseif ($ticket['status'] === 'serving'): ?>
                                    <button class="btn btn-sm btn-success" onclick="completeClient('<?php echo $ticket['id']; ?>')">
                                        <i class="fas fa-check"></i> Complete
                                    </button>
                                    <?php else: ?>
                                    <span class="text-muted">—</span>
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

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        function filterQueue() {
            const statusFilter = document.getElementById('statusFilter').value;
            const searchInput = document.getElementById('searchInput').value.toLowerCase();
            const rows = document.querySelectorAll('#queueTable tbody tr');

            rows.forEach(row => {
                const status = row.getAttribute('data-status');
                const text = row.textContent.toLowerCase();

                const statusMatch = statusFilter === 'all' || status === statusFilter;
                const searchMatch = searchInput === '' || text.includes(searchInput);

                if (statusMatch && searchMatch) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        function callClient(clientId, queueNumber) {
            if (confirm(`Call queue number ${queueNumber}?`)) {
                showAlert('Feature coming soon!', 'info');
            }
        }

        function completeClient(clientId) {
            if (confirm('Mark this client as completed?')) {
                showAlert('Feature coming soon!', 'info');
            }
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
    </script>
</body>
</html>
