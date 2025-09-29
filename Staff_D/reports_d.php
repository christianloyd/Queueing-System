<?php
session_start();
define('QMS_ACCESS', true);

// Check if user is logged in and has correct role
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'Staff_D') {
    header('Location: ../login.php');
    exit;
}

require_once '../config/db.php';
require_once '../includes/queue_functions.php';

$user_name = $_SESSION['user_name'] ?? 'Staff D';

// Get reports data
try {
    $db = getDB();

    // Today's statistics
    $stmt = $db->prepare("
        SELECT
            COUNT(*) as total_visitors,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_services,
            COUNT(CASE WHEN status = 'serving' THEN 1 END) as currently_serving,
            COUNT(CASE WHEN status = 'waiting' THEN 1 END) as waiting_count,
            AVG(CASE WHEN status = 'completed' AND served_at IS NOT NULL
                THEN TIMESTAMPDIFF(MINUTE, created_at, served_at) END) as avg_wait_time
        FROM visitors
        WHERE service_type = 'certificate'
        AND DATE(created_at) = CURDATE()
    ");
    $stmt->execute();
    $today_stats = $stmt->fetch();

    // Weekly statistics
    $stmt = $db->prepare("
        SELECT
            DATE(created_at) as visit_date,
            COUNT(*) as daily_visitors,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as daily_completed
        FROM visitors
        WHERE service_type = 'certificate'
        AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY DATE(created_at)
        ORDER BY visit_date DESC
    ");
    $stmt->execute();
    $weekly_stats = $stmt->fetchAll();

    // Monthly summary
    $stmt = $db->prepare("
        SELECT
            COUNT(*) as monthly_visitors,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as monthly_completed,
            AVG(CASE WHEN status = 'completed' AND served_at IS NOT NULL
                THEN TIMESTAMPDIFF(MINUTE, created_at, served_at) END) as monthly_avg_wait
        FROM visitors
        WHERE service_type = 'certificate'
        AND MONTH(created_at) = MONTH(CURDATE())
        AND YEAR(created_at) = YEAR(CURDATE())
    ");
    $stmt->execute();
    $monthly_stats = $stmt->fetch();

    // Peak hours analysis
    $stmt = $db->prepare("
        SELECT
            HOUR(created_at) as hour_of_day,
            COUNT(*) as visitor_count
        FROM visitors
        WHERE service_type = 'certificate'
        AND DATE(created_at) = CURDATE()
        GROUP BY HOUR(created_at)
        ORDER BY visitor_count DESC
    ");
    $stmt->execute();
    $peak_hours = $stmt->fetchAll();

} catch (Exception $e) {
    $error_message = "Error loading reports: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Staff D (Certificate & Authentication)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #ff7b00;
            --primary-dark: #e66a00;
            --secondary-color: #ff9533;
            --accent-color: #ffab66;
        }

        body {
            background: linear-gradient(135deg, #fff5f0 0%, #ffe4d6 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }

        .navbar {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .navbar-brand {
            font-weight: bold;
            color: white !important;
        }

        .nav-link {
            color: rgba(255,255,255,0.9) !important;
            transition: all 0.3s ease;
        }

        .nav-link:hover, .nav-link.active {
            color: white !important;
            background-color: rgba(255,255,255,0.1);
            border-radius: 5px;
        }

        .container-fluid {
            padding: 2rem;
        }

        .page-header {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            text-align: center;
        }

        .page-header h1 {
            color: var(--primary-color);
            margin-bottom: 0.5rem;
            font-weight: bold;
        }

        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }

        .stats-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            font-size: 1.5rem;
            color: white;
        }

        .stat-primary { background: var(--primary-color); }
        .stat-success { background: #28a745; }
        .stat-warning { background: #ffc107; }
        .stat-info { background: #17a2b8; }

        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 0;
        }

        .chart-container {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }

        .chart-title {
            color: var(--primary-color);
            font-weight: bold;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--accent-color);
        }

        .table {
            margin-bottom: 0;
        }

        .table thead th {
            background: var(--primary-color);
            color: white;
            border: none;
            font-weight: 600;
        }

        .table tbody tr:hover {
            background-color: #fff5f0;
        }

        .progress {
            height: 10px;
            border-radius: 5px;
        }

        .progress-bar {
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
        }

        .alert-custom {
            background: linear-gradient(135deg, #fff5f0, #ffe4d6);
            border: 1px solid var(--accent-color);
            color: var(--primary-dark);
        }

        .btn-refresh {
            background: var(--primary-color);
            border: none;
            color: white;
            transition: all 0.3s ease;
        }

        .btn-refresh:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            color: white;
        }

        .metric-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid #eee;
        }

        .metric-row:last-child {
            border-bottom: none;
        }

        .metric-label {
            font-weight: 500;
            color: #666;
        }

        .metric-value {
            font-weight: bold;
            color: var(--primary-color);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard_d.php">
                <i class="fas fa-certificate me-2"></i>Staff D - Certificate & Authentication
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="dashboard_d.php">
                    <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                </a>
                <a class="nav-link" href="queue_d.php">
                    <i class="fas fa-list me-1"></i>Queue
                </a>
                <a class="nav-link" href="call_next_d.php">
                    <i class="fas fa-bullhorn me-1"></i>Call Next
                </a>
                <a class="nav-link" href="transfer_d.php">
                    <i class="fas fa-exchange-alt me-1"></i>Transfer
                </a>
                <a class="nav-link active" href="reports_d.php">
                    <i class="fas fa-chart-bar me-1"></i>Reports
                </a>
                <a class="nav-link" href="../logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <h1><i class="fas fa-chart-bar me-3"></i>Certificate & Authentication Reports</h1>
            <p class="mb-0">Analytics and statistics for certificate services</p>
            <button class="btn btn-refresh mt-3" onclick="location.reload()">
                <i class="fas fa-sync-alt me-2"></i>Refresh Data
            </button>
        </div>

        <?php if (isset($error_message)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error_message); ?>
        </div>
        <?php else: ?>

        <!-- Today's Statistics -->
        <div class="row">
            <div class="col-md-3">
                <div class="stats-card text-center">
                    <div class="stat-icon stat-primary mx-auto">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number"><?php echo $today_stats['total_visitors'] ?? 0; ?></div>
                    <p class="stat-label">Total Visitors Today</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card text-center">
                    <div class="stat-icon stat-success mx-auto">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo $today_stats['completed_services'] ?? 0; ?></div>
                    <p class="stat-label">Completed Services</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card text-center">
                    <div class="stat-icon stat-warning mx-auto">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-number"><?php echo $today_stats['waiting_count'] ?? 0; ?></div>
                    <p class="stat-label">Currently Waiting</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card text-center">
                    <div class="stat-icon stat-info mx-auto">
                        <i class="fas fa-stopwatch"></i>
                    </div>
                    <div class="stat-number"><?php echo round($today_stats['avg_wait_time'] ?? 0); ?></div>
                    <p class="stat-label">Avg Wait Time (min)</p>
                </div>
            </div>
        </div>

        <!-- Weekly Performance -->
        <div class="row">
            <div class="col-lg-8">
                <div class="chart-container">
                    <h3 class="chart-title">
                        <i class="fas fa-calendar-week me-2"></i>Weekly Performance
                    </h3>
                    <?php if (!empty($weekly_stats)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Total Visitors</th>
                                    <th>Completed</th>
                                    <th>Completion Rate</th>
                                    <th>Progress</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($weekly_stats as $day): ?>
                                <tr>
                                    <td><?php echo date('M j, Y', strtotime($day['visit_date'])); ?></td>
                                    <td><?php echo $day['daily_visitors']; ?></td>
                                    <td><?php echo $day['daily_completed']; ?></td>
                                    <td>
                                        <?php
                                        $rate = $day['daily_visitors'] > 0 ? round(($day['daily_completed'] / $day['daily_visitors']) * 100) : 0;
                                        echo $rate . '%';
                                        ?>
                                    </td>
                                    <td>
                                        <div class="progress">
                                            <div class="progress-bar" style="width: <?php echo $rate; ?>%"></div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="alert alert-custom">
                        <i class="fas fa-info-circle me-2"></i>No data available for the past week.
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-4">
                <!-- Monthly Summary -->
                <div class="chart-container">
                    <h3 class="chart-title">
                        <i class="fas fa-calendar-alt me-2"></i>Monthly Summary
                    </h3>
                    <div class="metric-row">
                        <span class="metric-label">Total Visitors</span>
                        <span class="metric-value"><?php echo $monthly_stats['monthly_visitors'] ?? 0; ?></span>
                    </div>
                    <div class="metric-row">
                        <span class="metric-label">Completed Services</span>
                        <span class="metric-value"><?php echo $monthly_stats['monthly_completed'] ?? 0; ?></span>
                    </div>
                    <div class="metric-row">
                        <span class="metric-label">Avg Wait Time</span>
                        <span class="metric-value"><?php echo round($monthly_stats['monthly_avg_wait'] ?? 0); ?> min</span>
                    </div>
                    <div class="metric-row">
                        <span class="metric-label">Success Rate</span>
                        <span class="metric-value">
                            <?php
                            $monthly_rate = $monthly_stats['monthly_visitors'] > 0 ?
                                round(($monthly_stats['monthly_completed'] / $monthly_stats['monthly_visitors']) * 100) : 0;
                            echo $monthly_rate . '%';
                            ?>
                        </span>
                    </div>
                </div>

                <!-- Peak Hours -->
                <div class="chart-container">
                    <h3 class="chart-title">
                        <i class="fas fa-chart-line me-2"></i>Peak Hours Today
                    </h3>
                    <?php if (!empty($peak_hours)): ?>
                    <?php foreach (array_slice($peak_hours, 0, 5) as $hour): ?>
                    <div class="metric-row">
                        <span class="metric-label">
                            <?php echo date('g:i A', strtotime($hour['hour_of_day'] . ':00')); ?>
                        </span>
                        <span class="metric-value"><?php echo $hour['visitor_count']; ?> visitors</span>
                    </div>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <div class="alert alert-custom">
                        <i class="fas fa-info-circle me-2"></i>No peak hour data available today.
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Service Efficiency Metrics -->
        <div class="chart-container">
            <h3 class="chart-title">
                <i class="fas fa-tachometer-alt me-2"></i>Service Efficiency Metrics
            </h3>
            <div class="row">
                <div class="col-md-4">
                    <div class="text-center">
                        <h4 class="text-primary">Service Quality</h4>
                        <?php
                        $completion_rate = $today_stats['total_visitors'] > 0 ?
                            round(($today_stats['completed_services'] / $today_stats['total_visitors']) * 100) : 0;
                        ?>
                        <div class="stat-number"><?php echo $completion_rate; ?>%</div>
                        <p class="stat-label">Completion Rate</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="text-center">
                        <h4 class="text-primary">Response Time</h4>
                        <div class="stat-number"><?php echo round($today_stats['avg_wait_time'] ?? 0); ?></div>
                        <p class="stat-label">Average Wait (minutes)</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="text-center">
                        <h4 class="text-primary">Workload</h4>
                        <div class="stat-number"><?php echo $today_stats['currently_serving'] ?? 0; ?></div>
                        <p class="stat-label">Currently Serving</p>
                    </div>
                </div>
            </div>
        </div>

        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-refresh every 5 minutes
        setTimeout(function() {
            location.reload();
        }, 300000);

        // Add loading animation to refresh button
        document.querySelector('.btn-refresh').addEventListener('click', function() {
            this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Refreshing...';
        });
    </script>
</body>
</html>