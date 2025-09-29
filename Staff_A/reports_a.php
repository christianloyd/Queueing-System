<?php
// Staff A - Reports Page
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

// Get date range for reports (default to today)
$start_date = $_GET['start_date'] ?? date('Y-m-d');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Get examination reports data
function getExamReportsData($start_date, $end_date) {
    try {
        $db = getDB();

        // Daily statistics
        $stmt = $db->prepare("
            SELECT
                DATE(created_at) as report_date,
                COUNT(*) as total_tickets,
                COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed,
                COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled,
                AVG(estimated_wait_time) as avg_wait_time,
                AVG(CASE WHEN completed_at IS NOT NULL
                    THEN TIMESTAMPDIFF(MINUTE, created_at, completed_at) END) as avg_service_time
            FROM visitors
            WHERE service_type = 'examination'
            AND DATE(created_at) BETWEEN ? AND ?
            GROUP BY DATE(created_at)
            ORDER BY DATE(created_at) DESC
        ");
        $stmt->execute([$start_date, $end_date]);
        $daily_stats = $stmt->fetchAll();

        // Hourly distribution
        $stmt = $db->prepare("
            SELECT
                HOUR(created_at) as hour,
                COUNT(*) as ticket_count
            FROM visitors
            WHERE service_type = 'examination'
            AND DATE(created_at) BETWEEN ? AND ?
            GROUP BY HOUR(created_at)
            ORDER BY HOUR(created_at)
        ");
        $stmt->execute([$start_date, $end_date]);
        $hourly_stats = $stmt->fetchAll();

        // Profession breakdown
        $stmt = $db->prepare("
            SELECT
                profession,
                COUNT(*) as count,
                ROUND((COUNT(*) * 100.0 / (SELECT COUNT(*) FROM visitors
                    WHERE service_type = 'examination'
                    AND DATE(created_at) BETWEEN ? AND ?)), 2) as percentage
            FROM visitors
            WHERE service_type = 'examination'
            AND DATE(created_at) BETWEEN ? AND ?
            GROUP BY profession
            ORDER BY count DESC
        ");
        $stmt->execute([$start_date, $end_date, $start_date, $end_date]);
        $profession_stats = $stmt->fetchAll();

        // Overall summary
        $stmt = $db->prepare("
            SELECT
                COUNT(*) as total_applications,
                COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_applications,
                COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_applications,
                COUNT(CASE WHEN status IN ('waiting', 'serving') THEN 1 END) as pending_applications,
                AVG(estimated_wait_time) as overall_avg_wait,
                AVG(CASE WHEN completed_at IS NOT NULL
                    THEN TIMESTAMPDIFF(MINUTE, created_at, completed_at) END) as overall_avg_service
            FROM visitors
            WHERE service_type = 'examination'
            AND DATE(created_at) BETWEEN ? AND ?
        ");
        $stmt->execute([$start_date, $end_date]);
        $summary = $stmt->fetch();

        return [
            'daily_stats' => $daily_stats,
            'hourly_stats' => $hourly_stats,
            'profession_stats' => $profession_stats,
            'summary' => $summary
        ];

    } catch (Exception $e) {
        error_log("Error getting exam reports: " . $e->getMessage());
        return [
            'daily_stats' => [],
            'hourly_stats' => [],
            'profession_stats' => [],
            'summary' => []
        ];
    }
}

$reports_data = getExamReportsData($start_date, $end_date);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Staff A | PRC Queue Management</title>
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

        .report-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 20px;
            border-left: 4px solid var(--primary-blue);
        }

        .summary-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 20px;
            text-align: center;
        }

        .summary-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--primary-blue);
        }

        .summary-label {
            color: #666;
            font-size: 0.9rem;
            margin-top: 5px;
        }

        .chart-container {
            position: relative;
            height: 300px;
            margin: 20px 0;
        }

        .table-responsive {
            border-radius: 10px;
            overflow: hidden;
        }

        .table thead {
            background: var(--primary-blue);
            color: white;
        }

        .table th, .table td {
            border: none;
            padding: 12px 15px;
            vertical-align: middle;
        }

        .date-filter {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .progress-custom {
            height: 8px;
            border-radius: 10px;
            background: #f1f1f1;
            margin: 10px 0;
        }

        .progress-bar-custom {
            height: 100%;
            border-radius: 10px;
            background: linear-gradient(90deg, var(--primary-blue), var(--accent-teal));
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

            .summary-number {
                font-size: 2rem;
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
                    <a href="reports_a.php" class="nav-link active">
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
                        <i class="fas fa-chart-bar me-2"></i>
                        Examination Queue Reports
                    </h2>
                    <p class="mb-0 opacity-75">Analytics and statistics for examination applications</p>
                </div>
                <div class="text-end">
                    <small>Period: <?php echo date('M d, Y', strtotime($start_date)); ?> - <?php echo date('M d, Y', strtotime($end_date)); ?></small><br>
                    <small>Generated: <?php echo date('H:i:s'); ?></small>
                </div>
            </div>
        </div>

        <!-- Date Filter -->
        <div class="date-filter">
            <form method="GET" class="row align-items-end">
                <div class="col-md-3">
                    <label for="start_date" class="form-label">Start Date:</label>
                    <input type="date" id="start_date" name="start_date" class="form-control" value="<?php echo $start_date; ?>">
                </div>
                <div class="col-md-3">
                    <label for="end_date" class="form-label">End Date:</label>
                    <input type="date" id="end_date" name="end_date" class="form-control" value="<?php echo $end_date; ?>">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search me-2"></i>Generate Report
                    </button>
                </div>
                <div class="col-md-3 text-end">
                    <button type="button" class="btn btn-success" onclick="exportReport()">
                        <i class="fas fa-download me-2"></i>Export PDF
                    </button>
                </div>
            </form>
        </div>

        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6">
                <div class="summary-card">
                    <div class="summary-number"><?php echo $reports_data['summary']['total_applications'] ?? 0; ?></div>
                    <div class="summary-label">Total Applications</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="summary-card">
                    <div class="summary-number" style="color: #28a745;"><?php echo $reports_data['summary']['completed_applications'] ?? 0; ?></div>
                    <div class="summary-label">Completed</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="summary-card">
                    <div class="summary-number" style="color: #ffc107;"><?php echo $reports_data['summary']['pending_applications'] ?? 0; ?></div>
                    <div class="summary-label">Pending</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="summary-card">
                    <div class="summary-number" style="color: #17a2b8;"><?php echo round($reports_data['summary']['overall_avg_service'] ?? 0, 1); ?><small>min</small></div>
                    <div class="summary-label">Avg Service Time</div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Daily Statistics -->
            <div class="col-lg-8">
                <div class="report-card">
                    <h5 class="mb-4">
                        <i class="fas fa-calendar-day me-2"></i>
                        Daily Statistics
                    </h5>

                    <?php if (empty($reports_data['daily_stats'])): ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-chart-line fa-3x mb-3" style="color: #ccc;"></i>
                        <h6>No Data Available</h6>
                        <p>No examination applications found for the selected date range.</p>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Total</th>
                                    <th>Completed</th>
                                    <th>Cancelled</th>
                                    <th>Avg Wait</th>
                                    <th>Completion Rate</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reports_data['daily_stats'] as $day): ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($day['report_date'])); ?></td>
                                    <td><strong><?php echo $day['total_tickets']; ?></strong></td>
                                    <td><span class="text-success"><?php echo $day['completed']; ?></span></td>
                                    <td><span class="text-danger"><?php echo $day['cancelled']; ?></span></td>
                                    <td><?php echo round($day['avg_wait_time'], 1); ?> min</td>
                                    <td>
                                        <?php
                                        $completion_rate = $day['total_tickets'] > 0 ? ($day['completed'] / $day['total_tickets'] * 100) : 0;
                                        $rate_color = $completion_rate >= 80 ? 'success' : ($completion_rate >= 60 ? 'warning' : 'danger');
                                        ?>
                                        <div class="progress-custom">
                                            <div class="progress-bar-custom" style="width: <?php echo $completion_rate; ?>%"></div>
                                        </div>
                                        <small class="text-<?php echo $rate_color; ?>"><?php echo round($completion_rate, 1); ?>%</small>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Profession Breakdown -->
            <div class="col-lg-4">
                <div class="report-card">
                    <h5 class="mb-4">
                        <i class="fas fa-user-tie me-2"></i>
                        Profession Breakdown
                    </h5>

                    <?php if (empty($reports_data['profession_stats'])): ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-users fa-2x mb-3" style="color: #ccc;"></i>
                        <p>No profession data available.</p>
                    </div>
                    <?php else: ?>
                        <?php foreach ($reports_data['profession_stats'] as $profession): ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <span><?php echo ucfirst($profession['profession']); ?></span>
                                <span><strong><?php echo $profession['count']; ?></strong> (<?php echo $profession['percentage']; ?>%)</span>
                            </div>
                            <div class="progress-custom">
                                <div class="progress-bar-custom" style="width: <?php echo $profession['percentage']; ?>%"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Hourly Distribution -->
                <div class="report-card">
                    <h5 class="mb-4">
                        <i class="fas fa-clock me-2"></i>
                        Peak Hours
                    </h5>

                    <?php if (empty($reports_data['hourly_stats'])): ?>
                    <div class="text-center text-muted py-3">
                        <p>No hourly data available.</p>
                    </div>
                    <?php else: ?>
                        <?php
                        $max_hourly = max(array_column($reports_data['hourly_stats'], 'ticket_count'));
                        foreach ($reports_data['hourly_stats'] as $hour):
                            $percentage = $max_hourly > 0 ? ($hour['ticket_count'] / $max_hourly * 100) : 0;
                        ?>
                        <div class="mb-2">
                            <div class="d-flex justify-content-between">
                                <span><?php echo sprintf('%02d:00', $hour['hour']); ?></span>
                                <span><strong><?php echo $hour['ticket_count']; ?></strong></span>
                            </div>
                            <div class="progress-custom">
                                <div class="progress-bar-custom" style="width: <?php echo $percentage; ?>%"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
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
        function exportReport() {
            alert('PDF export feature coming soon!\n\nThis will generate a comprehensive report including:\n• Daily statistics\n• Profession breakdown\n• Hourly distribution\n• Summary analytics');
        }

        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('show');
        }

        // Set default dates
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date().toISOString().split('T')[0];
            const startDateInput = document.getElementById('start_date');
            const endDateInput = document.getElementById('end_date');

            if (!startDateInput.value) {
                startDateInput.value = today;
            }
            if (!endDateInput.value) {
                endDateInput.value = today;
            }
        });
    </script>
</body>
</html>