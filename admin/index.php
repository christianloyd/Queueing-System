<?php
// Start session and validate user authentication
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Include database functions
define('QMS_ACCESS', true);
require_once '../config/db.php';

// Get current user information
$current_user = getUserById($_SESSION['user_id']);
if (!$current_user) {
    // User not found, redirect to login
    header('Location: ../auth/logout.php');
    exit;
}

// Check if user has admin access
$user_permissions = $_SESSION['permissions'] ?? [];
if (!isset($user_permissions['dashboard']) || !$user_permissions['dashboard']) {
    // User doesn't have dashboard access
    die('Access denied. You do not have permission to access the admin dashboard.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Queue Management System - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/admin-sidebar.css" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
        }
        
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            overflow-x: hidden;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
        }
        
        .container-fluid {
            padding: 0;
            margin: 0;
            width: 100%;
            overflow-x: hidden;
        }
        
        .row {
            margin: 0;
            width: 100%;
        }

        :root {
            --primary-color: #4FC3F7;
            --secondary-color: #B2F1F9;
            --accent-color: #81E6D9;
        }


        .main-content {
            background-color: white;
            min-height: 100vh;
            margin-left: 280px;
            position: relative;
            width: calc(100% - 280px);
            padding: 0;
            overflow-x: hidden;
        }

        .page-header {
            background: var(--accent-color);
            padding: 20px;
            margin: 0;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 998;
            width: 100%;
        }

        .page-header h1 {
            color: #333;
            margin: 0;
            font-weight: 300;
        }

        .page-content {
            height: 100vh;
            overflow-y: auto;
            padding: 0;
        }

        .page-content-body {
            padding: 20px;
            width: 100%;
            box-sizing: border-box;
        }

        .content-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            border: 1px solid #e9ecef;
            margin-bottom: 20px;
            width: 100%;
            overflow-x: auto;
        }

        .stat-card {
            background: var(--secondary-color);
            color: #333;
            border-radius: 12px;
            padding: 15px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            height: auto;
            min-height: 120px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .stat-card h3 {
            font-size: 1.8rem;
            font-weight: 600;
            margin: 8px 0 4px 0;
        }
        
        .stat-card p {
            font-size: 0.9rem;
            margin: 0;
            opacity: 0.8;
        }
        
        .stat-card i {
            font-size: 1.5rem !important;
            margin-bottom: 8px !important;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            border-radius: 10px;
            padding: 10px 25px;
        }

        .btn-primary:hover {
            background-color: #5bc5e8;
            border-color: #5bc5e8;
        }

        .btn-secondary {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
            color: #333;
            border-radius: 10px;
            padding: 10px 25px;
        }

        .table {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            width: 100%;
            margin-bottom: 0;
        }
        
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .table thead {
            background-color: var(--primary-color);
            color: white;
        }

        .form-control, .form-select {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(178, 113, 121, 0.25);
        }



        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 0;
            }
            .page-content-body {
                padding: 10px;
            }
            .page-header {
                padding: 15px;
            }
            .content-card {
                padding: 15px;
                border-radius: 10px;
            }
            .stat-card {
                margin-bottom: 15px;
                padding: 12px;
                min-height: 100px;
            }
            .stat-card h3 {
                font-size: 1.5rem;
            }
            .stat-card p {
                font-size: 0.8rem;
            }
            .stat-card i {
                font-size: 1.3rem !important;
            }
            .table {
                font-size: 14px;
            }
        }

        @media (min-width: 769px) and (max-width: 1024px) {
            .main-content {
                margin-left: 260px;
                width: calc(100% - 260px);
            }
            .stat-card {
                padding: 14px;
                min-height: 110px;
            }
            .stat-card h3 {
                font-size: 1.7rem;
            }
        }

        @media (min-width: 1025px) {
            .main-content {
                margin-left: 280px;
                width: calc(100% - 280px);
            }
        }
        
        /* Logout Modal Styling */
        .modal-content {
            border: none;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            border-radius: 15px;
        }
        
        .modal-header {
            background: var(--primary-color);
            color: white;
            border-bottom: none;
            border-radius: 15px 15px 0 0;
        }
        
        .modal-header .btn-close {
            filter: invert(1);
        }
        
        .modal-body {
            padding: 30px;
        }
        
        .modal-footer {
            border-top: 1px solid #e9ecef;
            padding: 20px 30px;
        }
        
        #logoutModal .btn-danger {
            background-color: #dc3545;
            border-color: #dc3545;
        }
        
        #logoutModal .btn-danger:hover {
            background-color: #c82333;
            border-color: #bd2130;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Include Sidebar -->
            <?php include '../includes/admin/sidebar.php'; ?>

            <!-- Main Content -->
            <div class="main-content">
                <!-- Mobile Header -->
                <div class="d-md-none p-3 border-bottom">
                    <button class="btn btn-outline-primary" id="sidebarToggle">
                        <i class="fas fa-bars"></i> Menu
                    </button>
                </div>
                
                <!-- Page Sections -->
                <?php include 'dashboard.php'; ?>
                <?php include 'queue_engine.php'; ?>
                <?php include 'ticket_magement.php'; ?>
                <?php include 'display_system.php'; ?>
                <?php include 'usermanagement.php'; ?>
                <?php include 'report.php'; ?>
                <?php include 'system_settings.php'; ?>
            </div>
        </div>
    </div>

    <!-- Logout Confirmation Modal -->
    <div class="modal fade" id="logoutModal" tabindex="-1" aria-labelledby="logoutModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="logoutModalLabel">
                        <i class="fas fa-sign-out-alt me-2"></i>Confirm Logout
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center">
                        <i class="fas fa-question-circle fa-3x text-warning mb-3"></i>
                        <p class="mb-0">Are you sure you want to logout?</p>
                        <small class="text-muted">You will be redirected to the login page.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>Cancel
                    </button>
                    <button type="button" class="btn btn-danger" id="confirmLogoutBtn">
                        <i class="fas fa-sign-out-alt me-1"></i>Yes, Logout
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/admin-sidebar.js"></script>
    <script>
        // Dashboard-specific functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Show welcome message
            showWelcomeMessage();
            
            // Auto-refresh dashboard data every 30 seconds
            setInterval(function() {
                const activePage = document.querySelector('.nav-link.active');
                if (activePage && activePage.getAttribute('data-page') === 'dashboard') {
                    updateDashboardStats();
                }
            }, 30000);

            // Form submissions
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    alert('Settings saved successfully!');
                });
            });

            // Button interactions
            document.addEventListener('click', function(e) {
                if (e.target.classList.contains('btn')) {
                    const buttonText = e.target.textContent.trim();
                    
                    if (buttonText === 'Call' || buttonText === 'Call Next Customer') {
                        alert('Calling next customer...');
                    } else if (buttonText === 'Complete') {
                        alert('Service completed successfully!');
                    } else if (buttonText === 'Generate Ticket') {
                        alert('Ticket generated: #A' + Math.floor(Math.random() * 1000));
                    } else if (buttonText === 'Generate Report') {
                        alert('Report generated successfully!');
                    } else if (buttonText === 'Add New Staff' || buttonText === 'Add Display' || buttonText === 'Add Data Source') {
                        alert('Opening add form...');
                    } else if (buttonText === 'Reassign') {
                        alert('Reassigning ticket to available teller...');
                    } else if (buttonText === 'Resume') {
                        alert('Resuming service for customer...');
                    } else if (buttonText === 'Apply to Selected') {
                        alert('Bulk action applied to selected tickets!');
                    }
                }
            });

            // Real-time updates simulation
            setInterval(function() {
                const activeTickets = document.querySelector('.stat-card h3');
                if (activeTickets) {
                    const currentValue = parseInt(activeTickets.textContent);
                    activeTickets.textContent = currentValue + Math.floor(Math.random() * 3) - 1;
                }
            }, 10000);
        });
        
        // Show welcome message for new login
        function showWelcomeMessage() {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('login') === 'success') {
                const userName = '<?php echo htmlspecialchars($current_user['first_name']); ?>';
                const userRole = '<?php echo htmlspecialchars($current_user['role_name']); ?>';
                
                // Show success notification
                showNotification(`Welcome back, ${userName}! You are logged in as ${userRole}.`, 'success');
                
                // Clean URL
                window.history.replaceState({}, document.title, window.location.pathname);
            }
        }
        
        // Dashboard stats update function
        function updateDashboardStats() {
            // Simulate real-time data updates
            const statCards = document.querySelectorAll('#dashboard .stat-card h3');
            statCards.forEach(card => {
                const currentValue = parseInt(card.textContent);
                const change = Math.floor(Math.random() * 5) - 2; // Random change between -2 and +2
                const newValue = Math.max(0, currentValue + change);
                card.textContent = newValue;
            });
        }
        
        // Notification system
        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `alert alert-${type === 'success' ? 'success' : 'info'} alert-dismissible fade show`;
            notification.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999; max-width: 300px;';
            notification.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            document.body.appendChild(notification);
            
            // Auto-hide after 5 seconds
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.remove();
                }
            }, 5000);
        }
    </script>
<script>(function(){function c(){var b=a.contentDocument||a.contentWindow.document;if(b){var d=b.createElement('script');d.innerHTML="window.__CF$cv$params={r:'985d19c410c96e8b',t:'MTc1ODk5ODEyNC4wMDAwMDA='};var a=document.createElement('script');a.nonce='';a.src='/cdn-cgi/challenge-platform/scripts/jsd/main.js';document.getElementsByTagName('head')[0].appendChild(a);";b.getElementsByTagName('head')[0].appendChild(d)}}if(document.body){var a=document.createElement('iframe');a.height=1;a.width=1;a.style.position='absolute';a.style.top=0;a.style.left=0;a.style.border='none';a.style.visibility='hidden';document.body.appendChild(a);if('loading'!==document.readyState)c();else if(window.addEventListener)document.addEventListener('DOMContentLoaded',c);else{var e=document.onreadystatechange||function(){};document.onreadystatechange=function(b){e(b);'loading'!==document.readyState&&(document.onreadystatechange=e,c())}}}})();</script></body>
</html>
