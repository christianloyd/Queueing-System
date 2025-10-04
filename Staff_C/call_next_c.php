<?php
// Staff C - Call Next Client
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

// Get current and next client data
$currentQueue = getCurrentQueue('registration');
$nextTicket = getNextRegistrationTicket();
$registrationStats = getRegistrationQueueStats();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Call Next Client | PRC Queue Management</title>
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

        .client-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.1);
            text-align: center;
            margin-bottom: 30px;
        }

        .ticket-display {
            font-size: 4rem;
            font-weight: bold;
            color: var(--registration-purple);
            margin: 20px 0;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
        }

        .client-info {
            font-size: 1.5rem;
            color: #333;
            margin: 15px 0;
        }

        .btn-call {
            background: linear-gradient(135deg, var(--registration-purple) 0%, var(--registration-accent) 100%);
            border: none;
            color: white;
            padding: 20px 60px;
            border-radius: 50px;
            font-size: 1.3rem;
            font-weight: 600;
            transition: all 0.3s ease;
            margin-top: 20px;
        }

        .btn-call:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(111, 66, 193, 0.4);
            color: white;
        }

        .btn-call i {
            margin-right: 10px;
            font-size: 1.5rem;
        }

        .stat-box {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            text-align: center;
            border-left: 4px solid var(--registration-purple);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--registration-purple);
        }

        .current-client-section {
            background: linear-gradient(135deg, rgba(111, 66, 193, 0.1) 0%, rgba(142, 90, 216, 0.1) 100%);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
        }

        .waiting-icon {
            font-size: 5rem;
            color: #ccc;
            margin: 30px 0;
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
            .btn-call {
                padding: 15px 40px;
                font-size: 1.1rem;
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
                    <a href="queue_c.php" class="nav-link">
                        <i class="fas fa-users"></i>
                        Registration Queue
                    </a>
                </li>
                <li class="nav-item">
                    <a href="call_next_c.php" class="nav-link active">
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
            <h2><i class="fas fa-bell me-2"></i>Call Next Client</h2>
            <p class="mb-0 opacity-75">Call the next client from the registration queue</p>
        </div>

        <!-- Stats Row -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="stat-box">
                    <div class="stat-number"><?php echo $registrationStats['total_waiting']; ?></div>
                    <div class="stat-label">Clients Waiting</div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stat-box">
                    <div class="stat-number"><?php echo $registrationStats['serving']; ?></div>
                    <div class="stat-label">Currently Serving</div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stat-box">
                    <div class="stat-number"><?php echo $registrationStats['completed_today']; ?></div>
                    <div class="stat-label">Completed Today</div>
                </div>
            </div>
        </div>

        <!-- Current Client Section -->
        <?php if ($currentQueue): ?>
        <div class="current-client-section">
            <h4 class="text-center mb-3">
                <i class="fas fa-user-check me-2"></i>
                Currently Serving
            </h4>
            <div class="client-card">
                <div class="ticket-display">NUMBER <?php echo htmlspecialchars($currentQueue['queue_position']); ?></div>
                <div class="client-info"><?php echo htmlspecialchars($currentQueue['visitor_name']); ?></div>
                <p class="text-muted">Initial Registration for New Profession</p>
                <button class="btn btn-success btn-call" onclick="completeService()">
                    <i class="fas fa-check"></i>
                    Complete Registration
                </button>
                <button class="btn btn-warning btn-call" onclick="window.location.href='transfer_c.php'">
                    <i class="fas fa-exchange-alt"></i>
                    Transfer Client
                </button>
            </div>
        </div>
        <?php endif; ?>

        <!-- Next Client Section -->
        <div class="client-card">
            <h4 class="mb-4">
                <i class="fas fa-forward me-2"></i>
                Next in Queue
            </h4>

            <?php if ($nextTicket): ?>
                <div class="ticket-display">NUMBER <?php echo htmlspecialchars($nextTicket['queue_position']); ?></div>
                <small class="text-muted d-block mb-2">Ticket: <?php echo htmlspecialchars($nextTicket['ticket_number']); ?></small>
                <div class="client-info"><?php echo htmlspecialchars($nextTicket['visitor_name']); ?></div>
                <p class="text-muted mb-3">
                    <i class="fas fa-clock me-2"></i>
                    Waiting: <?php echo $nextTicket['wait_time']; ?> minutes
                </p>

                <button class="btn-call" onclick="callNext()" id="callButton">
                    <i class="fas fa-bell"></i>
                    Call Number <?php echo htmlspecialchars($nextTicket['queue_position']); ?>
                </button>

                <div class="mt-4">
                    <a href="queue_c.php" class="btn btn-outline-secondary">
                        <i class="fas fa-list me-2"></i>
                        View Full Queue
                    </a>
                </div>
            <?php else: ?>
                <i class="fas fa-check-circle waiting-icon"></i>
                <h4>No Clients Waiting</h4>
                <p class="text-muted">All registration applications are up to date!</p>
                <div class="mt-4">
                    <a href="dashboard_c.php" class="btn btn-outline-primary">
                        <i class="fas fa-arrow-left me-2"></i>
                        Back to Dashboard
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        function callNext() {
            const btn = document.getElementById('callButton');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Calling...';
            }

            fetch('ajax/call_next_registration.php', { method: 'POST' })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAlert('Client called successfully!', 'success');
                        setTimeout(() => {
                            window.location.href = 'dashboard_c.php';
                        }, 1000);
                    } else {
                        showAlert(data.message || 'Error calling next client', 'error');
                        if (btn) {
                            btn.disabled = false;
                            btn.innerHTML = '<i class="fas fa-bell"></i> Call Next Client';
                        }
                    }
                })
                .catch(error => {
                    showAlert('Network error occurred', 'error');
                    console.error('Error:', error);
                    if (btn) {
                        btn.disabled = false;
                        btn.innerHTML = '<i class="fas fa-bell"></i> Call Next Client';
                    }
                });
        }

        function completeService() {
            if (confirm('Mark current client as completed?')) {
                fetch('ajax/complete_registration.php', { method: 'POST' })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showAlert('Registration completed successfully!', 'success');
                            setTimeout(() => location.reload(), 1000);
                        } else {
                            showAlert(data.message || 'Error completing registration', 'error');
                        }
                    })
                    .catch(error => {
                        showAlert('Network error occurred', 'error');
                        console.error('Error:', error);
                    });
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
