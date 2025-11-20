<?php
// External Queue Monitor Display
define('QMS_ACCESS', true);
require_once '../config/db.php';
require_once '../includes/queue_functions.php';

// Get initial data for page load
$currentServing = getCurrentServingAll();
$queueCounts = getQueueCounts();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Queue Monitor - PRC</title>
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
            --success-green: #28a745;
            --warning-orange: #fd7e14;
            --danger-red: #dc3545;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--sidebar-blue) 100%);
            color: white;
            height: 100vh;
            overflow: hidden;
            position: relative;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background:
                radial-gradient(circle at 20% 20%, rgba(79, 195, 247, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(129, 230, 217, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 40% 60%, rgba(178, 241, 249, 0.05) 0%, transparent 50%);
            pointer-events: none;
            z-index: -1;
        }

        .monitor-container {
            height: 100vh;
            display: flex;
            flex-direction: column;
            padding: clamp(15px, 3vw, 40px);
            position: relative;
        }

        .control-bar {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            display: flex;
            gap: 10px;
        }

        .control-btn {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            padding: 12px 16px;
            border-radius: 12px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .control-btn:hover {
            background: var(--primary-blue);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(79, 195, 247, 0.3);
        }

        .header {
            text-align: center;
            margin-bottom: clamp(20px, 4vh, 30px);
            padding: clamp(20px, 3vh, 30px) 20px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
        }

        .header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-blue), var(--accent-teal));
        }

        .header-content {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .header-logo {
            width: clamp(60px, 8vw, 80px);
            height: clamp(60px, 8vw, 80px);
            border-radius: 50%;
            background: white;
            padding: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }

        .header-text {
            text-align: left;
        }

        .header h1 {
            font-size: clamp(2rem, 4vw, 3rem);
            font-weight: bold;
            margin-bottom: 10px;
            color: white;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            letter-spacing: -0.01em;
        }

        .header p {
            font-size: clamp(1rem, 2vw, 1.2rem);
            color: rgba(255, 255, 255, 0.9);
            font-weight: 500;
        }

        .queue-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: clamp(20px, 3vw, 30px);
            flex: 1;
            align-items: stretch;
        }

        .service-card {
            background: rgba(255, 255, 255, 0.95);
            color: var(--text-dark);
            border-radius: 25px;
            padding: clamp(25px, 4vw, 40px);
            text-align: center;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255,255,255,0.2);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: clamp(300px, 40vh, 400px);
        }

        .service-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, var(--primary-blue), var(--accent-teal));
        }

        .service-card.active {
            transform: scale(1.02);
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }

        .service-icon {
            font-size: clamp(2.5rem, 4vw, 3rem);
            color: var(--primary-blue);
            margin-bottom: 20px;
        }

        .service-title {
            font-size: clamp(1.1rem, 2vw, 1.5rem);
            font-weight: 600;
            margin-bottom: 15px;
            color: var(--text-dark);
        }

        .current-serving {
            margin: 20px 0;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .serving-label {
            font-size: 1rem;
            color: #666;
            margin-bottom: 10px;
        }

        .ticket-display {
            font-size: clamp(3rem, 6vw, 4rem);
            font-weight: bold;
            color: var(--primary-blue);
            text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 15px;
            min-height: clamp(80px, 10vh, 100px);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .no-serving {
            color: #999;
            font-size: clamp(1.5rem, 3vw, 2rem);
        }

        .queue-info {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 2px solid #eee;
        }

        .queue-stat {
            text-align: center;
        }

        .queue-stat-number {
            font-size: clamp(1.2rem, 2vw, 1.5rem);
            font-weight: bold;
            color: var(--primary-blue);
        }

        .queue-stat-label {
            font-size: clamp(0.8rem, 1vw, 0.9rem);
            color: #666;
        }

        .status-indicator {
            position: absolute;
            top: 20px;
            right: 20px;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: var(--success-green);
            animation: pulse 2s infinite;
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
        }

        .status-indicator.inactive {
            background: var(--text-muted);
            animation: none;
            box-shadow: none;
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            }
            70% {
                box-shadow: 0 0 0 10px rgba(16, 185, 129, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
            }
        }

        @keyframes slideIn {
            from {
                transform: translateY(-20px) scale(0.9);
                opacity: 0;
            }
            to {
                transform: translateY(0) scale(1);
                opacity: 1;
            }
        }

        @keyframes glow {
            0%, 100% {
                filter: drop-shadow(0 0 5px rgba(33, 150, 243, 0.5));
            }
            50% {
                filter: drop-shadow(0 0 20px rgba(33, 150, 243, 0.8));
            }
        }

        .ticket-change {
            animation: slideIn 0.6s cubic-bezier(0.4, 0, 0.2, 1), glow 2s ease-in-out;
        }

        .footer {
            text-align: center;
            margin-top: 20px;
            padding: 15px;
            background: rgba(255,255,255,0.1);
            border-radius: 15px;
            backdrop-filter: blur(10px);
        }

        .time-display {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        /* Fullscreen styles */
        .fullscreen {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            z-index: 9999;
            background: linear-gradient(135deg, var(--bg-dark) 0%, #1E293B 50%, var(--bg-dark) 100%);
        }

        .fullscreen .control-bar {
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .fullscreen:hover .control-bar {
            opacity: 1;
        }

        /* Responsive Design */
        @media (max-width: 1400px) {
            .queue-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .queue-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .monitor-container {
                padding: 15px;
            }

            .queue-info {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .service-card {
                min-height: 280px;
                padding: 20px;
            }

            .control-bar {
                position: static;
                justify-content: center;
                margin-bottom: 15px;
            }
        }

        @media (max-width: 480px) {
            .queue-info {
                grid-template-columns: 1fr;
            }
        }

        /* Ultra-wide and large displays */
        @media (min-width: 1920px) {
            .queue-grid {
                grid-template-columns: repeat(4, 1fr);
                gap: 40px;
            }

            .service-card {
                min-height: 500px;
            }
        }

        /* 4K displays */
        @media (min-width: 2560px) {
            .header h1 {
                font-size: 5rem;
            }

            .ticket-display {
                font-size: 8rem;
            }

            .service-card {
                min-height: 600px;
                padding: 60px;
            }
        }

        /* Print styles */
        @media print {
            .control-bar,
            .footer {
                display: none;
            }

            body {
                background: white;
                color: black;
            }
        }
    </style>
</head>
<body>
    <div class="monitor-container" id="monitorContainer">
        <!-- Control Bar -->
        <div class="control-bar">
            <button class="control-btn" onclick="toggleFullscreen()" id="fullscreenBtn">
                <i class="fas fa-expand"></i>
                <span>Fullscreen</span>
            </button>
            <button class="control-btn" onclick="toggleAutoRefresh()" id="refreshBtn">
                <i class="fas fa-sync-alt"></i>
                <span>Auto Refresh: ON</span>
            </button>
            <button class="control-btn" onclick="refreshNow()">
                <i class="fas fa-refresh"></i>
                <span>Refresh Now</span>
            </button>
        </div>

        <!-- Header -->
        <div class="header">
            <div class="header-content">
                <img src="../assets/images/logo.png" alt="PRC Logo" class="header-logo">
                <div class="header-text">
                    <h1>Professional Regulation Commission</h1>
                    <p>Queue Management System - Now Serving</p>
                </div>
            </div>
        </div>

        <!-- Service Cards Grid -->
        <div class="queue-grid">
            <!-- Staff A - Application for Examination -->
            <div class="service-card" id="service-examination">
                <div class="status-indicator <?php echo (isset($currentServing['examination']['serving_queue_number']) || ($queueCounts['examination']['waiting_count'] ?? 0) > 0) ? '' : 'inactive'; ?>" id="status-examination"></div>
                <div class="service-icon">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <div class="service-title">Application for Examination</div>
                <div class="current-serving">
                    <div class="serving-label">Now Serving</div>
                    <div class="ticket-display" id="serving-examination">
                        <?php if (!empty($currentServing['examination']['serving_ticket'])): ?>
                            <?php echo htmlspecialchars(ltrim($currentServing['examination']['serving_ticket'], '#')); ?>
                        <?php elseif (isset($currentServing['examination']['serving_queue_number'])): ?>
                            <?php echo htmlspecialchars($currentServing['examination']['serving_queue_number']); ?>
                        <?php else: ?>
                            <span class="no-serving">---</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="queue-info">
                    <div class="queue-stat">
                        <div class="queue-stat-number" id="waiting-examination"><?php echo $queueCounts['examination']['waiting_count'] ?? 0; ?></div>
                        <div class="queue-stat-label">Waiting</div>
                    </div>
                    <div class="queue-stat">
                        <div class="queue-stat-number" id="serving-count-examination"><?php echo $queueCounts['examination']['serving_count'] ?? 0; ?></div>
                        <div class="queue-stat-label">Serving</div>
                    </div>
                    <div class="queue-stat">
                        <div class="queue-stat-number" id="completed-examination"><?php echo $queueCounts['examination']['completed_today'] ?? 0; ?></div>
                        <div class="queue-stat-label">Completed</div>
                    </div>
                </div>
            </div>

            <!-- Staff B - License Renewal -->
            <div class="service-card" id="service-renewal">
                <div class="status-indicator <?php echo (isset($currentServing['renewal']['serving_queue_number']) || ($queueCounts['renewal']['waiting_count'] ?? 0) > 0) ? '' : 'inactive'; ?>" id="status-renewal"></div>
                <div class="service-icon">
                    <i class="fas fa-sync-alt"></i>
                </div>
                <div class="service-title">License Renewal</div>
                <div class="current-serving">
                    <div class="serving-label">Now Serving</div>
                    <div class="ticket-display" id="serving-renewal">
                        <?php if (!empty($currentServing['renewal']['serving_ticket'])): ?>
                            <?php echo htmlspecialchars(ltrim($currentServing['renewal']['serving_ticket'], '#')); ?>
                        <?php elseif (isset($currentServing['renewal']['serving_queue_number'])): ?>
                            <?php echo htmlspecialchars($currentServing['renewal']['serving_queue_number']); ?>
                        <?php else: ?>
                            <span class="no-serving">---</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="queue-info">
                    <div class="queue-stat">
                        <div class="queue-stat-number" id="waiting-renewal"><?php echo $queueCounts['renewal']['waiting_count'] ?? 0; ?></div>
                        <div class="queue-stat-label">Waiting</div>
                    </div>
                    <div class="queue-stat">
                        <div class="queue-stat-number" id="serving-count-renewal"><?php echo $queueCounts['renewal']['serving_count'] ?? 0; ?></div>
                        <div class="queue-stat-label">Serving</div>
                    </div>
                    <div class="queue-stat">
                        <div class="queue-stat-number" id="completed-renewal"><?php echo $queueCounts['renewal']['completed_today'] ?? 0; ?></div>
                        <div class="queue-stat-label">Completed</div>
                    </div>
                </div>
            </div>

            <!-- Staff C - Initial Registration -->
            <div class="service-card" id="service-registration">
                <div class="status-indicator <?php echo (isset($currentServing['registration']['serving_queue_number']) || ($queueCounts['registration']['waiting_count'] ?? 0) > 0) ? '' : 'inactive'; ?>" id="status-registration"></div>
                <div class="service-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
                <div class="service-title">Initial Registration</div>
                <div class="current-serving">
                    <div class="serving-label">Now Serving</div>
                    <div class="ticket-display" id="serving-registration">
                        <?php if (!empty($currentServing['registration']['serving_ticket'])): ?>
                            <?php echo htmlspecialchars(ltrim($currentServing['registration']['serving_ticket'], '#')); ?>
                        <?php elseif (isset($currentServing['registration']['serving_queue_number'])): ?>
                            <?php echo htmlspecialchars($currentServing['registration']['serving_queue_number']); ?>
                        <?php else: ?>
                            <span class="no-serving">---</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="queue-info">
                    <div class="queue-stat">
                        <div class="queue-stat-number" id="waiting-registration"><?php echo $queueCounts['registration']['waiting_count'] ?? 0; ?></div>
                        <div class="queue-stat-label">Waiting</div>
                    </div>
                    <div class="queue-stat">
                        <div class="queue-stat-number" id="serving-count-registration"><?php echo $queueCounts['registration']['serving_count'] ?? 0; ?></div>
                        <div class="queue-stat-label">Serving</div>
                    </div>
                    <div class="queue-stat">
                        <div class="queue-stat-number" id="completed-registration"><?php echo $queueCounts['registration']['completed_today'] ?? 0; ?></div>
                        <div class="queue-stat-label">Completed</div>
                    </div>
                </div>
            </div>

            <!-- Staff D - Certificate & Authentication -->
            <div class="service-card" id="service-certificate">
                <div class="status-indicator <?php echo (isset($currentServing['certificate']['serving_queue_number']) || ($queueCounts['certificate']['waiting_count'] ?? 0) > 0) ? '' : 'inactive'; ?>" id="status-certificate"></div>
                <div class="service-icon">
                    <i class="fas fa-certificate"></i>
                </div>
                <div class="service-title">Certificate & Authentication</div>
                <div class="current-serving">
                    <div class="serving-label">Now Serving</div>
                    <div class="ticket-display" id="serving-certificate">
                        <?php if (!empty($currentServing['certificate']['serving_ticket'])): ?>
                            <?php echo htmlspecialchars(ltrim($currentServing['certificate']['serving_ticket'], '#')); ?>
                        <?php elseif (isset($currentServing['certificate']['serving_queue_number'])): ?>
                            <?php echo htmlspecialchars($currentServing['certificate']['serving_queue_number']); ?>
                        <?php else: ?>
                            <span class="no-serving">---</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="queue-info">
                    <div class="queue-stat">
                        <div class="queue-stat-number" id="waiting-certificate"><?php echo $queueCounts['certificate']['waiting_count'] ?? 0; ?></div>
                        <div class="queue-stat-label">Waiting</div>
                    </div>
                    <div class="queue-stat">
                        <div class="queue-stat-number" id="serving-count-certificate"><?php echo $queueCounts['certificate']['serving_count'] ?? 0; ?></div>
                        <div class="queue-stat-label">Serving</div>
                    </div>
                    <div class="queue-stat">
                        <div class="queue-stat-number" id="completed-certificate"><?php echo $queueCounts['certificate']['completed_today'] ?? 0; ?></div>
                        <div class="queue-stat-label">Completed</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <div class="time-display">
                <i class="fas fa-clock me-2"></i>
                <span id="currentTime"></span>
                <span class="ms-4">|</span>
                <span class="ms-2">Last Updated: <span id="lastUpdate"></span></span>
            </div>
        </div>
    </div>

    <script>
        // Global variables
        let autoRefreshEnabled = true;
        let refreshInterval;
        let timeInterval;

        // Service type mapping
        const serviceTypes = {
            'examination': 'Application for Examination',
            'renewal': 'License Renewal',
            'registration': 'Initial Registration',
            'certificate': 'Certificate & Authentication'
        };

        // Fullscreen functionality
        function toggleFullscreen() {
            const container = document.getElementById('monitorContainer');
            const btn = document.getElementById('fullscreenBtn');

            if (!document.fullscreenElement) {
                container.requestFullscreen().then(() => {
                    container.classList.add('fullscreen');
                    btn.innerHTML = '<i class="fas fa-compress"></i><span>Exit Fullscreen</span>';
                }).catch(err => {
                    console.error('Error attempting to enable fullscreen:', err);
                });
            } else {
                document.exitFullscreen().then(() => {
                    container.classList.remove('fullscreen');
                    btn.innerHTML = '<i class="fas fa-expand"></i><span>Fullscreen</span>';
                }).catch(err => {
                    console.error('Error attempting to exit fullscreen:', err);
                });
            }
        }

        // Toggle auto refresh
        function toggleAutoRefresh() {
            const btn = document.getElementById('refreshBtn');
            autoRefreshEnabled = !autoRefreshEnabled;

            if (autoRefreshEnabled) {
                btn.innerHTML = '<i class="fas fa-sync-alt"></i><span>Auto Refresh: ON</span>';
                btn.style.background = 'rgba(76, 175, 80, 0.2)';
                startAutoRefresh();
            } else {
                btn.innerHTML = '<i class="fas fa-pause"></i><span>Auto Refresh: OFF</span>';
                btn.style.background = 'rgba(239, 68, 68, 0.2)';
                clearInterval(refreshInterval);
            }
        }

        // Manual refresh
        function refreshNow() {
            updateQueueData();

            // Visual feedback
            const btn = event.target.closest('.control-btn');
            const icon = btn.querySelector('i');
            icon.style.animation = 'spin 1s linear';
            setTimeout(() => {
                icon.style.animation = '';
            }, 1000);
        }

        // Start auto refresh
        function startAutoRefresh() {
            if (refreshInterval) clearInterval(refreshInterval);
            refreshInterval = setInterval(updateQueueData, 3000); // 3 seconds for better responsiveness
        }

        // Update time display
        function updateTime() {
            const now = new Date();
            const options = {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            };
            document.getElementById('currentTime').textContent = now.toLocaleDateString('en-US', options);
        }

        // Update queue data with error handling
        function updateQueueData() {
            if (!autoRefreshEnabled) return;

            fetch('../api/get_queue_monitor_data.php')
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    updateServiceCards(data);
                    updateLastUpdated();
                    // Update connection status
                    showConnectionStatus('connected');
                })
                .catch(error => {
                    console.error('Error fetching queue data:', error);
                    showConnectionStatus('error');
                });
        }

        // Show connection status
        function showConnectionStatus(status) {
            // Remove existing status indicators
            const existingStatus = document.querySelector('.connection-status');
            if (existingStatus) existingStatus.remove();

            if (status === 'error') {
                const statusDiv = document.createElement('div');
                statusDiv.className = 'connection-status';
                statusDiv.style.cssText = `
                    position: fixed;
                    top: 20px;
                    left: 50%;
                    transform: translateX(-50%);
                    background: rgba(239, 68, 68, 0.9);
                    color: white;
                    padding: 12px 24px;
                    border-radius: 8px;
                    font-weight: 600;
                    z-index: 10000;
                    backdrop-filter: blur(10px);
                `;
                statusDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Connection Error - Retrying...';
                document.body.appendChild(statusDiv);

                // Auto remove after 3 seconds
                setTimeout(() => statusDiv.remove(), 3000);
            }
        }

        function formatTicketLabel(servingTicket, queueNumber) {
            if (servingTicket) {
                const ticketValue = servingTicket.toString();
                return ticketValue.startsWith('#') ? ticketValue.slice(1) : ticketValue;
            }
            if (queueNumber !== null && queueNumber !== undefined && queueNumber !== '') {
                return queueNumber.toString();
            }
            return null;
        }

        // Update service cards with improved animations
        function updateServiceCards(data) {
            Object.keys(serviceTypes).forEach(serviceType => {
                const serviceData = data[serviceType] || {};

                // Update serving number
                const servingElement = document.getElementById(`serving-${serviceType}`);
                const statusElement = document.getElementById(`status-${serviceType}`);
                const cardElement = document.getElementById(`service-${serviceType}`);

                const ticketLabel = formatTicketLabel(serviceData.serving_ticket, serviceData.serving_queue_number);

                if (ticketLabel) {
                    // Someone is being served
                    const oldLabel = servingElement.textContent.trim();

                    if (oldLabel !== ticketLabel) {
                        servingElement.innerHTML = `<span class="ticket-change">${ticketLabel}</span>`;

                        // Add sound effect (optional - can be enabled if audio is desired)
                        // playNotificationSound();
                    }

                    statusElement.classList.remove('inactive');
                    cardElement.classList.add('active');
                } else {
                    // No one being served
                    servingElement.innerHTML = '<span class="no-serving">---</span>';

                    // Keep status active if there are people waiting
                    if ((serviceData.waiting_count || 0) > 0) {
                        statusElement.classList.remove('inactive');
                        cardElement.classList.add('active');
                    } else {
                        statusElement.classList.add('inactive');
                        cardElement.classList.remove('active');
                    }
                }

                // Update queue stats with animation
                updateStatWithAnimation(`waiting-${serviceType}`, serviceData.waiting_count || 0);
                updateStatWithAnimation(`serving-count-${serviceType}`, serviceData.serving_count || 0);
                updateStatWithAnimation(`completed-${serviceType}`, serviceData.completed_today || 0);
            });
        }

        // Update stat with animation
        function updateStatWithAnimation(elementId, newValue) {
            const element = document.getElementById(elementId);
            if (!element) return;

            const oldValue = element.textContent;
            if (oldValue !== newValue.toString()) {
                element.style.transform = 'scale(1.2)';
                element.style.transition = 'transform 0.2s ease';
                element.textContent = newValue;

                setTimeout(() => {
                    element.style.transform = 'scale(1)';
                }, 200);
            }
        }

        // Update last updated time
        function updateLastUpdated() {
            document.getElementById('lastUpdate').textContent =
                new Date().toLocaleTimeString();
        }

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.key === 'F11' || (e.key === 'f' && e.ctrlKey)) {
                e.preventDefault();
                toggleFullscreen();
            } else if (e.key === 'r' && e.ctrlKey) {
                e.preventDefault();
                refreshNow();
            } else if (e.key === ' ') {
                e.preventDefault();
                toggleAutoRefresh();
            }
        });

        // Handle fullscreen change events
        document.addEventListener('fullscreenchange', function() {
            const container = document.getElementById('monitorContainer');
            const btn = document.getElementById('fullscreenBtn');

            if (!document.fullscreenElement) {
                container.classList.remove('fullscreen');
                btn.innerHTML = '<i class="fas fa-expand"></i><span>Fullscreen</span>';
            }
        });

        // Initialize everything
        document.addEventListener('DOMContentLoaded', function() {
            updateTime();
            updateQueueData();

            // Update time every second
            timeInterval = setInterval(updateTime, 1000);

            // Start auto refresh
            startAutoRefresh();

            // Add CSS for spin animation
            const style = document.createElement('style');
            style.textContent = `
                @keyframes spin {
                    from { transform: rotate(0deg); }
                    to { transform: rotate(360deg); }
                }
            `;
            document.head.appendChild(style);
        });

        // Handle visibility change to pause/resume updates when screen is not visible
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) {
                // Screen became visible, update immediately
                updateQueueData();
            } else {
                // Screen hidden, clear intervals to save resources
                if (refreshInterval) clearInterval(refreshInterval);
            }
        });

        // Resume intervals when screen becomes visible
        window.addEventListener('focus', function() {
            if (autoRefreshEnabled) {
                startAutoRefresh();
            }
        });

        // Cleanup on page unload
        window.addEventListener('beforeunload', function() {
            if (refreshInterval) clearInterval(refreshInterval);
            if (timeInterval) clearInterval(timeInterval);
        });
    </script>
</body>
</html>