<?php
// Include necessary functions
require_once '../includes/ticket_functions.php';

// Get ticket statistics
$ticketStats = getTicketStatistics();

// Get all active tickets
$activeTickets = getAllActiveTickets();
?>

<!-- Ticket Management Page -->
<div id="ticket-management" class="page-content" style="display: none;">
    <div class="page-header">
        <h1><i class="bi bi-ticket-perforated"></i> Ticket Management</h1>
        <p class="mb-0">View and reassign all tickets across different queues</p>
    </div>

    <div class="page-content-body">
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <i class="fas fa-list fa-2x mb-2 text-primary"></i>
                    <h3 id="totalActive"><?php echo $ticketStats['total_active']; ?></h3>
                    <p>Total Active</p>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <i class="fas fa-hourglass-half fa-2x mb-2 text-warning"></i>
                    <h3 id="totalWaiting"><?php echo $ticketStats['waiting']; ?></h3>
                    <p>Waiting</p>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <i class="fas fa-handshake fa-2x mb-2 text-success"></i>
                    <h3 id="totalServing"><?php echo $ticketStats['serving']; ?></h3>
                    <p>Being Served</p>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card">
                    <i class="fas fa-pause-circle fa-2x mb-2 text-info"></i>
                    <h3 id="totalOnHold"><?php echo $ticketStats['on_hold']; ?></h3>
                    <p>On Hold</p>
                </div>
            </div>
        </div>

        <div class="content-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4>All Tickets</h4>
                <div>
                    <select class="form-select d-inline-block w-auto me-2" id="filterService">
                        <option value="">All Services</option>
                        <?php
                        $services = getAllServices();
                        foreach ($services as $service) {
                            echo '<option value="' . $service['id'] . '">' . htmlspecialchars($service['name']) . '</option>';
                        }
                        ?>
                    </select>
                    <select class="form-select d-inline-block w-auto me-2" id="filterStatus">
                        <option value="">All Status</option>
                        <option value="waiting">Waiting</option>
                        <option value="serving">Serving</option>
                        <option value="on_hold">On Hold</option>
                    </select>
                    <button class="btn btn-primary" onclick="refreshTickets()">Refresh</button>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table" id="ticketsTable">
                    <thead>
                        <tr>
                            <th>Ticket #</th>
                            <th>Customer</th>
                            <th>Service</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Assigned Teller</th>
                            <th>Wait Time</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($activeTickets)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted">
                                <i class="fas fa-inbox fa-2x mb-2"></i><br>
                                No active tickets at the moment
                            </td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($activeTickets as $ticket): ?>
                            <tr data-ticket-id="<?php echo $ticket['id']; ?>">
                                <td><?php echo htmlspecialchars($ticket['ticket_number']); ?></td>
                                <td><?php echo htmlspecialchars($ticket['customer_name']); ?></td>
                                <td><?php echo htmlspecialchars($ticket['service_name']); ?></td>
                                <td>
                                    <?php
                                    $priorityClass = match($ticket['priority']) {
                                        'high' => 'bg-info',
                                        'vip' => 'bg-danger',
                                        default => 'bg-secondary'
                                    };
                                    ?>
                                    <span class="badge <?php echo $priorityClass; ?>"><?php echo ucfirst($ticket['priority']); ?></span>
                                </td>
                                <td>
                                    <?php
                                    $statusClass = match($ticket['status']) {
                                        'waiting' => 'bg-warning',
                                        'serving' => 'bg-success',
                                        'on_hold' => 'bg-info',
                                        default => 'bg-secondary'
                                    };
                                    ?>
                                    <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?></span>
                                </td>
                                <td><?php echo $ticket['teller_name'] ? htmlspecialchars($ticket['teller_name']) . ' (' . htmlspecialchars($ticket['station_name']) . ')' : '-'; ?></td>
                                <td><?php echo $ticket['wait_time'] ? $ticket['wait_time'] . ' min' : '-'; ?></td>
                                <td>
                                    <?php if ($ticket['status'] === 'waiting'): ?>
                                        <button class="btn btn-sm btn-primary" onclick="callTicket('<?php echo $ticket['ticket_number']; ?>')">Call</button>
                                        <button class="btn btn-sm btn-outline-secondary" onclick="reassignTicket('<?php echo $ticket['id']; ?>')">Reassign</button>
                                    <?php elseif ($ticket['status'] === 'serving'): ?>
                                        <button class="btn btn-sm btn-success" onclick="completeTicket('<?php echo $ticket['id']; ?>')">Complete</button>
                                        <button class="btn btn-sm btn-outline-secondary" onclick="reassignTicket('<?php echo $ticket['id']; ?>')">Reassign</button>
                                    <?php elseif ($ticket['status'] === 'on_hold'): ?>
                                        <button class="btn btn-sm btn-warning" onclick="resumeTicket('<?php echo $ticket['id']; ?>')">Resume</button>
                                        <button class="btn btn-sm btn-outline-secondary" onclick="reassignTicket('<?php echo $ticket['id']; ?>')">Reassign</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-md-6">
                <div class="content-card">
                    <h4>Bulk Actions</h4>
                    <div class="mb-3">
                        <label class="form-label">Select Action</label>
                        <select class="form-select" id="bulkAction">
                            <option value="">Choose action...</option>
                            <option value="reassign">Reassign Selected Tickets</option>
                            <option value="priority">Change Priority</option>
                            <option value="hold">Put on Hold</option>
                            <option value="cancel">Cancel Selected</option>
                        </select>
                    </div>
                    <div class="mb-3" id="bulkTargetContainer" style="display: none;">
                        <label class="form-label">Target Teller/Service</label>
                        <select class="form-select" id="bulkTarget">
                            <option value="">Select teller...</option>
                            <?php
                            $availableTellers = getAvailableTellers();
                            foreach ($availableTellers as $teller) {
                                echo '<option value="' . $teller['id'] . '">' . htmlspecialchars($teller['name']) . ' (' . htmlspecialchars($teller['station_name']) . ')</option>';
                            }
                            ?>
                            <option value="auto">Auto-assign</option>
                        </select>
                    </div>
                    <button class="btn btn-primary" onclick="applyBulkAction()">Apply to Selected</button>
                </div>
            </div>
            <div class="col-md-6">
                <div class="content-card">
                    <h4>Quick Stats</h4>
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <strong>Avg Wait Time</strong>
                            <p class="text-muted mb-0"><?php echo round($ticketStats['avg_wait_time'], 1); ?> minutes</p>
                        </div>
                        <div class="col-6 mb-3">
                            <strong>Longest Wait</strong>
                            <p class="text-muted mb-0"><?php echo $ticketStats['longest_wait']; ?> minutes</p>
                        </div>
                        <div class="col-6">
                            <strong>Completed Today</strong>
                            <p class="text-muted mb-0"><?php echo $ticketStats['completed_today']; ?> tickets</p>
                        </div>
                        <div class="col-6">
                            <strong>Reassignments</strong>
                            <p class="text-muted mb-0"><?php echo $ticketStats['reassignments_today']; ?> today</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Ticket management functions
function refreshTickets() {
    const serviceFilter = document.getElementById('filterService').value;
    const statusFilter = document.getElementById('filterStatus').value;

    fetch('ticket_management_api.php?action=get_tickets', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            service: serviceFilter,
            status: statusFilter
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateTicketsTable(data.tickets);
            updateTicketStats(data.stats);
        }
    })
    .catch(error => console.error('Error:', error));
}

function updateTicketsTable(tickets) {
    const tbody = document.querySelector('#ticketsTable tbody');
    if (tickets.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="8" class="text-center text-muted">
                    <i class="fas fa-inbox fa-2x mb-2"></i><br>
                    No active tickets at the moment
                </td>
            </tr>
        `;
        return;
    }

    tbody.innerHTML = tickets.map(ticket => {
        const priorityClass = ticket.priority === 'high' ? 'bg-info' : ticket.priority === 'vip' ? 'bg-danger' : 'bg-secondary';
        const statusClass = ticket.status === 'waiting' ? 'bg-warning' : ticket.status === 'serving' ? 'bg-success' : 'bg-info';

        let actionButtons = '';
        if (ticket.status === 'waiting') {
            actionButtons = `
                <button class="btn btn-sm btn-primary" onclick="callTicket('${ticket.ticket_number}')">Call</button>
                <button class="btn btn-sm btn-outline-secondary" onclick="reassignTicket('${ticket.id}')">Reassign</button>
            `;
        } else if (ticket.status === 'serving') {
            actionButtons = `
                <button class="btn btn-sm btn-success" onclick="completeTicket('${ticket.id}')">Complete</button>
                <button class="btn btn-sm btn-outline-secondary" onclick="reassignTicket('${ticket.id}')">Reassign</button>
            `;
        } else if (ticket.status === 'on_hold') {
            actionButtons = `
                <button class="btn btn-sm btn-warning" onclick="resumeTicket('${ticket.id}')">Resume</button>
                <button class="btn btn-sm btn-outline-secondary" onclick="reassignTicket('${ticket.id}')">Reassign</button>
            `;
        }

        return `
            <tr data-ticket-id="${ticket.id}">
                <td>${escapeHtml(ticket.ticket_number)}</td>
                <td>${escapeHtml(ticket.customer_name)}</td>
                <td>${escapeHtml(ticket.service_name)}</td>
                <td><span class="badge ${priorityClass}">${ticket.priority.charAt(0).toUpperCase() + ticket.priority.slice(1)}</span></td>
                <td><span class="badge ${statusClass}">${ticket.status.replace('_', ' ').charAt(0).toUpperCase() + ticket.status.replace('_', ' ').slice(1)}</span></td>
                <td>${ticket.teller_name ? escapeHtml(ticket.teller_name) + ' (' + escapeHtml(ticket.station_name) + ')' : '-'}</td>
                <td>${ticket.wait_time ? ticket.wait_time + ' min' : '-'}</td>
                <td>${actionButtons}</td>
            </tr>
        `;
    }).join('');
}

function updateTicketStats(stats) {
    document.getElementById('totalActive').textContent = stats.total_active;
    document.getElementById('totalWaiting').textContent = stats.waiting;
    document.getElementById('totalServing').textContent = stats.serving;
    document.getElementById('totalOnHold').textContent = stats.on_hold;
}

function callTicket(ticketNumber) {
    if (!confirm(`Call ticket ${ticketNumber}?`)) return;

    fetch('ticket_management_api.php?action=call_ticket', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ ticket_number: ticketNumber })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(`Ticket ${ticketNumber} has been called`);
            refreshTickets();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => console.error('Error:', error));
}

function completeTicket(ticketId) {
    if (!confirm('Mark this ticket as completed?')) return;

    fetch('ticket_management_api.php?action=complete_ticket', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ ticket_id: ticketId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Ticket completed successfully');
            refreshTickets();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => console.error('Error:', error));
}

function resumeTicket(ticketId) {
    if (!confirm('Resume this ticket?')) return;

    fetch('ticket_management_api.php?action=resume_ticket', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ ticket_id: ticketId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Ticket resumed');
            refreshTickets();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => console.error('Error:', error));
}

function reassignTicket(ticketId) {
    // Show modal or prompt for teller selection
    const teller = prompt('Enter teller ID to reassign to (or "auto" for automatic assignment):');
    if (!teller) return;

    fetch('ticket_management_api.php?action=reassign_ticket', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ ticket_id: ticketId, teller: teller })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Ticket reassigned successfully');
            refreshTickets();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => console.error('Error:', error));
}

function applyBulkAction() {
    const action = document.getElementById('bulkAction').value;
    if (!action) {
        alert('Please select an action');
        return;
    }

    // Get selected tickets (checkbox implementation needed)
    const selectedTickets = Array.from(document.querySelectorAll('input[name="ticket_select"]:checked')).map(cb => cb.value);

    if (selectedTickets.length === 0) {
        alert('Please select at least one ticket');
        return;
    }

    const target = document.getElementById('bulkTarget').value;

    fetch('ticket_management_api.php?action=bulk_action', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: action, tickets: selectedTickets, target: target })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Bulk action applied successfully');
            refreshTickets();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => console.error('Error:', error));
}

// Show/hide bulk target based on action
document.addEventListener('DOMContentLoaded', function() {
    const bulkAction = document.getElementById('bulkAction');
    if (bulkAction) {
        bulkAction.addEventListener('change', function() {
            const targetContainer = document.getElementById('bulkTargetContainer');
            if (this.value === 'reassign') {
                targetContainer.style.display = 'block';
            } else {
                targetContainer.style.display = 'none';
            }
        });
    }
});

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>
