<?php
// Staff C - Reports and Analytics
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

// Get date range from query parameters or default to today
$dateFrom = $_GET['date_from'] ?? date('Y-m-d');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');

// Get registration statistics
$registrationStats = getRegistrationQueueStats();

// Sample data - Replace with actual database queries
$dailyStats = [
    'total_processed' => $registrationStats['completed_today'],
    'average_wait_time' => $registrationStats['avg_wait_time'],
    'peak_hour' => '10:00 AM - 11:00 AM',
    'total_transfers' => 0
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics | PRC Queue Management</title>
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

        .report-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }

        .stat-box {
            background: linear-gradient(135deg, rgba(111, 66, 193, 0.1) 0%, rgba(142, 90, 216, 0.1) 100%);
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            border-left: 4px solid var(--registration-purple);
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--registration-purple);
        }

        .stat-label {
            color: #666;
            font-weight: 500;
            margin-top: 5px;
        }

        .chart-container {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            height: 400px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
        }

        .filter-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }

        .btn-export {
            background: linear-gradient(135deg, var(--registration-purple) 0%, var(--registration-accent) 100%);
            border: none;
            color: white;
            padding: 10px 25px;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-export:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(111, 66, 193, 0.4);
            color: white;
        }

        .performance-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .badge-excellent {
            background: #d4edda;
            color: #155724;
        }

        .badge-good {
            background: #d1ecf1;
            color: #0c5460;
        }

        .badge-average {
            background: #fff3cd;
            color: #856404;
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
                    <a href="transfer_c.php" class="nav-link">
                        <i class="fas fa-exchange-alt"></i>
                        Transfer Client
                    </a>
                </li>
                <li class="nav-item">
                    <a href="reports_c.php" class="nav-link active">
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
                    <h2><i class="fas fa-chart-bar me-2"></i>Reports & Analytics</h2>
                    <p class="mb-0 opacity-75">Registration processing statistics and performance metrics</p>
                </div>
                <div>
                    <button class="btn-export" onclick="exportReport()">
                        <i class="fas fa-download me-2"></i>
                        Export Report
                    </button>
                </div>
            </div>
        </div>

        <!-- Date Filter -->
        <div class="filter-card">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">
                        <i class="fas fa-calendar-alt me-2"></i>
                        From Date
                    </label>
                    <input type="date" class="form-control" name="date_from" value="<?php echo $dateFrom; ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">
                        <i class="fas fa-calendar-alt me-2"></i>
                        To Date
                    </label>
                    <input type="date" class="form-control" name="date_to" value="<?php echo $dateTo; ?>">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-filter me-2"></i>
                        Apply Filter
                    </button>
                </div>
            </form>
        </div>

        <!-- Statistics Row -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-box">
                    <div class="stat-value"><?php echo $dailyStats['total_processed']; ?></div>
                    <div class="stat-label">Total Processed</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-box">
                    <div class="stat-value"><?php echo $dailyStats['average_wait_time']; ?></div>
                    <div class="stat-label">Avg Wait Time (min)</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-box">
                    <div class="stat-value"><?php echo $registrationStats['total_waiting']; ?></div>
                    <div class="stat-label">Currently Waiting</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-box">
                    <div class="stat-value"><?php echo $dailyStats['total_transfers']; ?></div>
                    <div class="stat-label">Transfers</div>
                </div>
            </div>
        </div>

        <!-- Performance Metrics -->
        <div class="row">
            <div class="col-lg-6">
                <div class="report-card">
                    <h5 class="mb-4">
                        <i class="fas fa-tachometer-alt me-2"></i>
                        Performance Metrics
                    </h5>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span>Service Speed</span>
                            <span class="performance-badge badge-excellent">Excellent</span>
                        </div>
                        <div class="progress" style="height: 10px;">
                            <div class="progress-bar" style="width: 85%; background: var(--registration-purple);"></div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span>Client Satisfaction</span>
                            <span class="performance-badge badge-good">Good</span>
                        </div>
                        <div class="progress" style="height: 10px;">
                            <div class="progress-bar" style="width: 75%; background: var(--registration-purple);"></div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span>Queue Management</span>
                            <span class="performance-badge badge-excellent">Excellent</span>
                        </div>
                        <div class="progress" style="height: 10px;">
                            <div class="progress-bar" style="width: 90%; background: var(--registration-purple);"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="report-card">
                    <h5 class="mb-4">
                        <i class="fas fa-clock me-2"></i>
                        Peak Hours Analysis
                    </h5>

                    <div class="mb-3">
                        <strong>Busiest Time:</strong>
                        <p class="text-muted mb-0"><?php echo $dailyStats['peak_hour']; ?></p>
                    </div>

                    <div class="mb-3">
                        <strong>Average Processing Time:</strong>
                        <p class="text-muted mb-0">8-12 minutes per client</p>
                    </div>

                    <div class="mb-3">
                        <strong>Queue Efficiency:</strong>
                        <p class="text-muted mb-0">Minimal wait times, optimal flow</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Chart Placeholder -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="chart-container">
                    <div class="text-center">
                        <i class="fas fa-chart-line fa-5x mb-3" style="color: var(--registration-purple); opacity: 0.3;"></i>
                        <h5 class="text-muted">Daily Registration Activity Chart</h5>
                        <p class="text-muted">Chart visualization will be implemented with Chart.js or similar library</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="report-card">
            <h5 class="mb-4">
                <i class="fas fa-history me-2"></i>
                Recent Processing Activity
            </h5>

            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Client</th>
                            <th>Profession</th>
                            <th>Processing Time</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                No activity data available for the selected period
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        function exportReport() {
            alert('Export functionality will be implemented. This will generate a PDF or Excel report of the current statistics.');
        }
    </script>
</body>
</html>
