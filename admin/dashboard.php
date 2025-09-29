<?php
// Include dashboard functions
require_once '../includes/dashboard_functions.php';

// Get dashboard data
$dashboardData = getDashboardSummary();
$nextInQueue = getNextInQueue();
?>

<!-- Dashboard Page -->
<div id="dashboard" class="page-content">
    <div class="page-header">
        <h2><i class="bi bi-speedometer2"></i> Dashboard Overview</h2>
        <p class="mb-0">Monitor your queue system performance in real-time - Last Updated: <span id="lastUpdated"><?php echo date('H:i:s'); ?></span></p>
    </div>
    
    <div class="page-content-body">
        <div class="alert alert-info" id="refreshIndicator" style="display: none;">
            <i class="fas fa-sync-alt fa-spin"></i> Refreshing dashboard data...
        </div>
        <div class="row mb-4" id="statsCards">
            <div class="col-lg-3 col-md-6 col-sm-6 mb-3">
                <div class="stat-card">
                    <i class="fas fa-ticket-alt fa-2x mb-2 text-primary"></i>
                    <h3 id="activeTickets"><?php echo $dashboardData['active_tickets']; ?></h3>
                    <p>Active Tickets</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 col-sm-6 mb-3">
                <div class="stat-card">
                    <i class="fas fa-user-tie fa-2x mb-2 text-success"></i>
                    <h3 id="availableTellers"><?php echo $dashboardData['available_tellers']; ?></h3>
                    <p>Available Tellers</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 col-sm-6 mb-3">
                <div class="stat-card">
                    <i class="fas fa-clock fa-2x mb-2 text-warning"></i>
                    <h3 id="avgWaitTime"><?php echo $dashboardData['average_wait_time']; ?></h3>
                    <p>Avg Wait Time (min)</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 col-sm-6 mb-3">
                <div class="stat-card">
                    <i class="fas fa-check-circle fa-2x mb-2 text-info"></i>
                    <h3 id="servedToday"><?php echo $dashboardData['served_today']; ?></h3>
                    <p>Served Today</p>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8 col-md-12 mb-3">
                <div class="content-card">
                    <h4>Current Queue Status</h4>
                    <div class="table-responsive">
                        <table class="table" id="queueStatusTable">
                            <thead>
                                <tr>
                                    <th>Service</th>
                                    <th>Waiting</th>
                                    <th>Serving</th>
                                    <th>Avg Wait</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($dashboardData['queue_status'])): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted">
                                        <i class="fas fa-inbox"></i><br>
                                        No queue data available for today
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($dashboardData['queue_status'] as $service): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($service['service_name']); ?></td>
                                        <td><span class="badge bg-warning"><?php echo $service['waiting']; ?></span></td>
                                        <td><span class="badge bg-success"><?php echo $service['serving']; ?></span></td>
                                        <td><?php echo $service['avg_wait_time'] ? round($service['avg_wait_time'], 1) . ' min' : 'N/A'; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-12 mb-3">
                <div class="content-card">
                    <h4>Next in Queue</h4>
                    <?php if (empty($nextInQueue)): ?>
                    <div class="text-center text-muted py-3">
                        <i class="fas fa-user-clock fa-2x mb-2"></i>
                        <p>No visitors waiting</p>
                    </div>
                    <?php else: ?>
                    <div id="nextInQueueList">
                        <?php foreach ($nextInQueue as $visitor): ?>
                        <div class="alert alert-light border-start border-primary border-4 mb-2">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <strong><?php echo htmlspecialchars($visitor['ticket_number']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($visitor['full_name']); ?></small><br>
                                    <small><?php echo htmlspecialchars($visitor['service_name']); ?></small>
                                </div>
                                <button class="btn btn-sm btn-success" onclick="callVisitor('<?php echo $visitor['ticket_number']; ?>')">
                                    <i class="fas fa-phone"></i> Call
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    
                    <hr>
                    <div class="d-grid gap-2">
                        <button class="btn btn-primary" onclick="location.href='../visitor/visitor.php'">
                            <i class="fas fa-plus"></i> Add New Ticket
                        </button>
                        <button class="btn btn-outline-primary" onclick="refreshDashboard()">
                            <i class="fas fa-sync-alt"></i> Refresh Data
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Dashboard auto-refresh functionality
let refreshInterval;
let isRefreshing = false;

// Start auto-refresh
function startAutoRefresh() {
    refreshInterval = setInterval(function() {
        if (!isRefreshing) {
            refreshDashboard();
        }
    }, 30000); // Refresh every 30 seconds
}

// Stop auto-refresh
function stopAutoRefresh() {
    if (refreshInterval) {
        clearInterval(refreshInterval);
    }
}

// Manual refresh function
function refreshDashboard() {
    if (isRefreshing) return;
    
    isRefreshing = true;
    const indicator = document.getElementById('refreshIndicator');
    indicator.style.display = 'block';
    
    // Fetch fresh data
    fetch('dashboard_api.php?action=refresh')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateDashboardElements(data.data);
                document.getElementById('lastUpdated').textContent = new Date().toLocaleTimeString();
            } else {
                console.error('Error refreshing dashboard:', data.message);
            }
        })
        .catch(error => {
            console.error('Network error:', error);
        })
        .finally(() => {
            isRefreshing = false;
            indicator.style.display = 'none';
        });
}

// Update dashboard elements with fresh data
function updateDashboardElements(data) {
    // Update stat cards
    document.getElementById('activeTickets').textContent = data.active_tickets;
    document.getElementById('availableTellers').textContent = data.available_tellers;
    document.getElementById('avgWaitTime').textContent = data.average_wait_time;
    document.getElementById('servedToday').textContent = data.served_today;
    
    // Update queue status table
    updateQueueStatusTable(data.queue_status);
    
    // Update next in queue
    updateNextInQueue(data.next_in_queue);
}

// Update queue status table
function updateQueueStatusTable(queueStatus) {
    const tbody = document.querySelector('#queueStatusTable tbody');
    
    if (queueStatus.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="4" class="text-center text-muted">
                    <i class="fas fa-inbox"></i><br>
                    No queue data available for today
                </td>
            </tr>
        `;
    } else {
        tbody.innerHTML = queueStatus.map(service => `
            <tr>
                <td>${escapeHtml(service.service_name)}</td>
                <td><span class="badge bg-warning">${service.waiting}</span></td>
                <td><span class="badge bg-success">${service.serving}</span></td>
                <td>${service.avg_wait_time ? Math.round(service.avg_wait_time * 10) / 10 + ' min' : 'N/A'}</td>
            </tr>
        `).join('');
    }
}

// Update next in queue section
function updateNextInQueue(nextInQueue) {
    const container = document.getElementById('nextInQueueList');
    if (!container) return;
    
    if (nextInQueue.length === 0) {
        container.innerHTML = `
            <div class="text-center text-muted py-3">
                <i class="fas fa-user-clock fa-2x mb-2"></i>
                <p>No visitors waiting</p>
            </div>
        `;
    } else {
        container.innerHTML = nextInQueue.map(visitor => `
            <div class="alert alert-light border-start border-primary border-4 mb-2">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <strong>${escapeHtml(visitor.ticket_number)}</strong><br>
                        <small class="text-muted">${escapeHtml(visitor.full_name)}</small><br>
                        <small>${escapeHtml(visitor.service_name)}</small>
                    </div>
                    <button class="btn btn-sm btn-success" onclick="callVisitor('${visitor.ticket_number}')">
                        <i class="fas fa-phone"></i> Call
                    </button>
                </div>
            </div>
        `).join('');
    }
}

// Call visitor function
function callVisitor(ticketNumber) {
    if (!confirm(`Call visitor ${ticketNumber}?`)) {
        return;
    }
    
    fetch('dashboard_api.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'call_visitor',
            ticket_number: ticketNumber
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(`Called: ${data.visitor.full_name} (${ticketNumber})`);
            refreshDashboard();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Network error occurred');
    });
}

// Utility function to escape HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Initialize dashboard
document.addEventListener('DOMContentLoaded', function() {
    // Start auto-refresh
    startAutoRefresh();
    
    // Stop auto-refresh when page is hidden
    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            stopAutoRefresh();
        } else {
            startAutoRefresh();
        }
    });
    
    // Manual refresh on F5
    document.addEventListener('keydown', function(e) {
        if (e.key === 'F5') {
            e.preventDefault();
            refreshDashboard();
        }
    });
});
</script>
