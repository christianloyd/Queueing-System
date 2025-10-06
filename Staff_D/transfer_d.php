<?php
// Staff D - Transfer Client Page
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

// Handle transfer request
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['transfer_client'])) {
    $visitor_id = $_POST['visitor_id'];
    $new_service = $_POST['new_service'];

    $result = transferClient($visitor_id, $new_service, null, $staff_id);

    if ($result['success']) {
        $message = $result['message'];
        $messageType = 'success';
    } else {
        $message = $result['message'];
        $messageType = 'error';
    }
}

// Get current and serving clients for certificate
$currentQueue = getCurrentQueue('certificate', $staff_id);
$servingClients = getCertificateQueueList(10);

// Filter only serving and completed clients for transfer
$transferableClients = array_filter($servingClients, function($client) {
    return in_array($client['status'], ['serving', 'completed']);
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transfer Client - Staff D | PRC Queue Management</title>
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

        .transfer-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }

        .client-card {
            background: white;
            border: 2px solid var(--border-light);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .client-card:hover {
            border-color: var(--certificate-orange);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .client-card.selected {
            border-color: var(--certificate-orange);
            background: rgba(255, 123, 0, 0.1);
        }

        .service-option {
            background: white;
            border: 2px solid var(--border-light);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .service-option:hover {
            border-color: var(--certificate-orange);
            transform: translateY(-2px);
        }

        .service-option.selected {
            border-color: var(--certificate-orange);
            background: rgba(255, 123, 0, 0.1);
        }

        .service-icon {
            font-size: 2rem;
            color: var(--certificate-orange);
            margin-bottom: 10px;
        }

        .btn-transfer {
            background: linear-gradient(135deg, var(--certificate-orange) 0%, var(--certificate-accent) 100%);
            border: none;
            color: white;
            padding: 15px 30px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            width: 100%;
        }

        .btn-transfer:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(255, 123, 0, 0.4);
            color: white;
        }

        .btn-transfer:disabled {
            background: #ccc;
            transform: none;
            box-shadow: none;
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
                    <a href="transfer_d.php" class="nav-link active">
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
                        <i class="fas fa-exchange-alt me-2"></i>
                        Transfer Client to Different Service
                    </h2>
                    <p class="mb-0 opacity-75">Move clients between different service queues</p>
                </div>
                <div class="text-end">
                    <small>Station D - Certificate & Authentication</small><br>
                    <small>Transfer available clients to other services</small>
                </div>
            </div>
        </div>

        <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show">
            <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
            <?php echo htmlspecialchars($message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <div class="row">
            <!-- Step 1: Select Client -->
            <div class="col-lg-6">
                <div class="transfer-card">
                    <h4 class="mb-4">
                        <i class="fas fa-user-check me-2"></i>
                        Step 1: Select Client to Transfer
                    </h4>

                    <?php if (empty($transferableClients)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-users fa-3x mb-3" style="color: #ccc;"></i>
                        <h5>No Clients Available for Transfer</h5>
                        <p>Only serving or completed clients can be transferred to other services.</p>
                    </div>
                    <?php else: ?>
                        <?php foreach ($transferableClients as $client): ?>
                        <div class="client-card" onclick="selectClient(<?php echo $client['id']; ?>, '<?php echo htmlspecialchars($client['queue_position']); ?>', '<?php echo htmlspecialchars($client['full_name']); ?>')">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">
                                        <strong>NUMBER <?php echo htmlspecialchars($client['queue_position']); ?></strong>
                                        - <?php echo htmlspecialchars($client['full_name']); ?>
                                    </h6>
                                    <small class="text-muted">Ticket: <?php echo htmlspecialchars($client['ticket_number']); ?></small>
                                    <small class="text-muted">
                                        <?php echo htmlspecialchars($client['profession']); ?> |
                                        Status: <?php echo htmlspecialchars($client['status_label']); ?>
                                    </small>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-<?php echo $client['status'] === 'serving' ? 'primary' : 'warning'; ?>">
                                        <?php echo ucfirst($client['status']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Step 2: Select Destination Service -->
            <div class="col-lg-6">
                <div class="transfer-card">
                    <h4 class="mb-4">
                        <i class="fas fa-arrow-right me-2"></i>
                        Step 2: Select Destination Service
                    </h4>

                    <form method="POST" id="transferForm">
                        <input type="hidden" name="visitor_id" id="selectedClientId">

                        <div class="service-option" onclick="selectService('examination')">
                            <input type="radio" name="new_service" value="examination" style="display: none;">
                            <div class="service-icon">
                                <i class="fas fa-graduation-cap"></i>
                            </div>
                            <h6>Application for Examination</h6>
                            <small class="text-muted">Transfer to Staff A - Examination Queue</small>
                        </div>

                        <div class="service-option" onclick="selectService('renewal')">
                            <input type="radio" name="new_service" value="renewal" style="display: none;">
                            <div class="service-icon">
                                <i class="fas fa-sync-alt"></i>
                            </div>
                            <h6>License Renewal</h6>
                            <small class="text-muted">Transfer to Staff B - License Renewal Queue</small>
                        </div>

                        <div class="service-option" onclick="selectService('registration')">
                            <input type="radio" name="new_service" value="registration" style="display: none;">
                            <div class="service-icon">
                                <i class="fas fa-user-plus"></i>
                            </div>
                            <h6>Initial Registration</h6>
                            <small class="text-muted">Transfer to Staff C - Initial Registration Queue</small>
                        </div>

                        <div class="mt-4">
                            <button type="submit" name="transfer_client" class="btn-transfer" id="transferBtn" disabled>
                                <i class="fas fa-exchange-alt me-2"></i>
                                Transfer Client
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Transfer Summary -->
                <div class="transfer-card" id="transferSummary" style="display: none;">
                    <h5 class="mb-3">
                        <i class="fas fa-clipboard-check me-2"></i>
                        Transfer Summary
                    </h5>
                    <div class="bg-light p-3 rounded">
                        <div class="row">
                            <div class="col-sm-6">
                                <strong>Client:</strong><br>
                                <span id="summaryClient">-</span>
                            </div>
                            <div class="col-sm-6">
                                <strong>Destination:</strong><br>
                                <span id="summaryDestination">-</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile Menu Toggle -->
    <button class="btn d-lg-none position-fixed" style="top: 20px; left: 20px; z-index: 1001; background: var(--certificate-orange); color: white;" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        let selectedClient = null;
        let selectedService = null;

        function selectClient(id, queueNumber, name) {
            // Remove previous selection
            document.querySelectorAll('.client-card').forEach(card => {
                card.classList.remove('selected');
            });

            // Select current client
            event.currentTarget.classList.add('selected');

            selectedClient = { id, queueNumber, name };
            document.getElementById('selectedClientId').value = id;

            updateTransferButton();
            updateSummary();
        }

        function selectService(service) {
            // Remove previous selection
            document.querySelectorAll('.service-option').forEach(option => {
                option.classList.remove('selected');
                option.querySelector('input').checked = false;
            });

            // Select current service
            event.currentTarget.classList.add('selected');
            event.currentTarget.querySelector('input').checked = true;

            selectedService = service;
            updateTransferButton();
            updateSummary();
        }

        function updateTransferButton() {
            const transferBtn = document.getElementById('transferBtn');
            if (selectedClient && selectedService) {
                transferBtn.disabled = false;
            } else {
                transferBtn.disabled = true;
            }
        }

        function updateSummary() {
            const summaryDiv = document.getElementById('transferSummary');
            const summaryClient = document.getElementById('summaryClient');
            const summaryDestination = document.getElementById('summaryDestination');

            if (selectedClient && selectedService) {
                summaryDiv.style.display = 'block';
                summaryClient.textContent = `NUMBER ${selectedClient.queueNumber} - ${selectedClient.name}`;

                const serviceNames = {
                    'examination': 'Application for Examination (Staff A)',
                    'renewal': 'License Renewal (Staff B)',
                    'registration': 'Initial Registration (Staff C)'
                };

                summaryDestination.textContent = serviceNames[selectedService] || selectedService;
            } else {
                summaryDiv.style.display = 'none';
            }
        }

        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('show');
        }

        // Form submission confirmation
        document.getElementById('transferForm').addEventListener('submit', function(e) {
            if (!confirm(`Are you sure you want to transfer NUMBER ${selectedClient.queueNumber} to ${selectedService} service?`)) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>