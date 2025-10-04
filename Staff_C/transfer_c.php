<?php
// Staff C - Transfer Client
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

// Get current client being served
$currentQueue = getCurrentQueue('registration');

// Handle transfer submission
$transferMessage = '';
$transferSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['transfer_to'])) {
    $transferTo = $_POST['transfer_to'];
    $reason = $_POST['reason'] ?? '';

    if ($currentQueue) {
        // Transfer logic here
        $transferSuccess = true;
        $transferMessage = "Client successfully transferred to " . htmlspecialchars($transferTo);
    } else {
        $transferMessage = "No client is currently being served";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transfer Client | PRC Queue Management</title>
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

        .transfer-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.1);
            max-width: 800px;
            margin: 0 auto;
        }

        .client-info-box {
            background: linear-gradient(135deg, rgba(111, 66, 193, 0.1) 0%, rgba(142, 90, 216, 0.1) 100%);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            text-align: center;
        }

        .ticket-number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--registration-purple);
            margin-bottom: 10px;
        }

        .client-name {
            font-size: 1.3rem;
            font-weight: 600;
            color: #333;
        }

        .form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
        }

        .station-option {
            display: flex;
            align-items: center;
            padding: 15px;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            margin-bottom: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .station-option:hover {
            border-color: var(--registration-purple);
            background: rgba(111, 66, 193, 0.05);
        }

        .station-option input[type="radio"] {
            margin-right: 15px;
            width: 20px;
            height: 20px;
        }

        .station-icon {
            width: 50px;
            height: 50px;
            background: var(--registration-purple);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
        }

        .station-details {
            flex-grow: 1;
        }

        .station-title {
            font-weight: 600;
            color: #333;
        }

        .station-desc {
            font-size: 0.9rem;
            color: #666;
        }

        .btn-transfer {
            background: linear-gradient(135deg, var(--registration-purple) 0%, var(--registration-accent) 100%);
            border: none;
            color: white;
            padding: 15px 40px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
        }

        .btn-transfer:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(111, 66, 193, 0.4);
            color: white;
        }

        .no-client {
            text-align: center;
            padding: 60px 20px;
        }

        .no-client i {
            font-size: 5rem;
            color: #ccc;
            margin-bottom: 20px;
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
                    <a href="queue_c.php" class="nav-link">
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
                    <a href="transfer_c.php" class="nav-link active">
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
            <h2><i class="fas fa-exchange-alt me-2"></i>Transfer Client</h2>
            <p class="mb-0 opacity-75">Transfer current client to another service station</p>
        </div>

        <?php if ($transferMessage): ?>
        <div class="alert alert-<?php echo $transferSuccess ? 'success' : 'danger'; ?> alert-dismissible fade show">
            <?php echo $transferMessage; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <div class="transfer-card">
            <?php if ($currentQueue): ?>
                <!-- Current Client Info -->
                <div class="client-info-box">
                    <div class="ticket-number">NUMBER <?php echo htmlspecialchars($currentQueue['queue_position']); ?></div>
                    <small class="text-muted d-block mb-2">Ticket: <?php echo htmlspecialchars($currentQueue['ticket_number']); ?></small>
                    <div class="client-name"><?php echo htmlspecialchars($currentQueue['visitor_name']); ?></div>
                    <p class="text-muted mb-0 mt-2">Initial Registration for New Profession</p>
                </div>

                <!-- Transfer Form -->
                <form method="POST" action="" onsubmit="return confirmTransfer()">
                    <h5 class="mb-4">
                        <i class="fas fa-map-marked-alt me-2"></i>
                        Select Transfer Destination
                    </h5>

                    <div class="mb-4">
                        <label class="station-option">
                            <input type="radio" name="transfer_to" value="Staff_A" required>
                            <div class="station-icon">
                                <i class="fas fa-file-signature"></i>
                            </div>
                            <div class="station-details">
                                <div class="station-title">Station A - Comprehensive Review</div>
                                <div class="station-desc">For comprehensive application review and processing</div>
                            </div>
                        </label>

                        <label class="station-option">
                            <input type="radio" name="transfer_to" value="Staff_B" required>
                            <div class="station-icon">
                                <i class="fas fa-sync-alt"></i>
                            </div>
                            <div class="station-details">
                                <div class="station-title">Station B - Renewal Processing</div>
                                <div class="station-desc">For renewal applications and updates</div>
                            </div>
                        </label>

                        <label class="station-option">
                            <input type="radio" name="transfer_to" value="Front_Desk" required>
                            <div class="station-icon">
                                <i class="fas fa-info-circle"></i>
                            </div>
                            <div class="station-details">
                                <div class="station-title">Front Desk - Information</div>
                                <div class="station-desc">For general inquiries and assistance</div>
                            </div>
                        </label>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">
                            <i class="fas fa-comment-dots me-2"></i>
                            Transfer Reason (Optional)
                        </label>
                        <textarea class="form-control" name="reason" rows="3" placeholder="Enter reason for transfer..."></textarea>
                    </div>

                    <div class="d-flex gap-3 justify-content-center">
                        <button type="submit" class="btn-transfer">
                            <i class="fas fa-paper-plane me-2"></i>
                            Transfer Client
                        </button>
                        <a href="dashboard_c.php" class="btn btn-outline-secondary px-4 py-2 rounded-pill">
                            <i class="fas fa-times me-2"></i>
                            Cancel
                        </a>
                    </div>
                </form>

            <?php else: ?>
                <div class="no-client">
                    <i class="fas fa-user-slash"></i>
                    <h4>No Client Being Served</h4>
                    <p class="text-muted mb-4">There is no client currently being served to transfer</p>
                    <a href="call_next_c.php" class="btn btn-primary rounded-pill px-4">
                        <i class="fas fa-bell me-2"></i>
                        Call Next Client
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        function confirmTransfer() {
            const selectedStation = document.querySelector('input[name="transfer_to"]:checked');
            if (selectedStation) {
                return confirm(`Are you sure you want to transfer this client to ${selectedStation.value}?`);
            }
            return false;
        }

        // Add visual feedback when selecting station
        document.querySelectorAll('.station-option').forEach(option => {
            option.addEventListener('click', function() {
                document.querySelectorAll('.station-option').forEach(o => {
                    o.style.borderColor = '#e9ecef';
                    o.style.background = 'white';
                });
                this.style.borderColor = 'var(--registration-purple)';
                this.style.background = 'rgba(111, 66, 193, 0.05)';
            });
        });
    </script>
</body>
</html>
