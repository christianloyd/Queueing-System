<?php
// Include queue management functions
require_once '../includes/queue_functions.php';
require_once '../includes/ticket_functions.php';

// Get queue settings and routing rules
$queueSettings = getQueueSettings();
$routingRules = getServiceRoutingRules();
$allServices = getAllServices();
$availableTellers = getAvailableTellers();
$availableAlgorithms = getAvailableAlgorithms();
?>

<!-- Queue Management Engine Page -->
<div id="queue-engine" class="page-content" style="display: none;">
    <div class="page-header">
        <h1><i class="bi bi-gear"></i> Queue Management Engine</h1>
        <p class="mb-0">Configure queue algorithms and routing rules</p>
    </div>

    <div class="page-content-body">
        <div class="row">
            <div class="col-md-6">
                <div class="content-card">
                    <h4>Queue Settings</h4>
                    <form id="queueSettingsForm" onsubmit="saveQueueSettings(event)">
                        <div class="mb-3">
                            <label class="form-label">Queue Algorithm</label>
                            <select class="form-select" name="algorithm" id="queueAlgorithm">
                                <?php foreach ($availableAlgorithms as $value => $label): ?>
                                <option value="<?php echo $value; ?>" <?php echo $queueSettings['algorithm'] === $value ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($label); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="form-text text-muted">
                                Current: <strong><?php echo htmlspecialchars($availableAlgorithms[$queueSettings['algorithm']] ?? 'FIFO'); ?></strong>
                            </small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Max Queue Length</label>
                            <input type="number" class="form-control" name="max_queue_length" id="maxQueueLength"
                                   value="<?php echo $queueSettings['max_queue_length']; ?>" min="10" max="500" required>
                            <small class="form-text text-muted">Maximum number of customers in queue (10-500)</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Average Service Time (minutes)</label>
                            <input type="number" class="form-control" name="avg_service_time" id="avgServiceTime"
                                   value="<?php echo $queueSettings['avg_service_time']; ?>" min="1" max="60" required>
                            <small class="form-text text-muted">Used for wait time estimation (1-60 minutes)</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Auto-Assignment</label>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="auto_assignment" id="autoAssignment"
                                       value="1" <?php echo $queueSettings['auto_assignment'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="autoAssignment">
                                    Enable automatic teller assignment
                                </label>
                            </div>
                            <small class="form-text text-muted">Automatically assign customers to available tellers</small>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Settings
                        </button>
                    </form>
                </div>
            </div>
            <div class="col-md-6">
                <div class="content-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4>Service Routing Rules</h4>
                        <button class="btn btn-sm btn-primary" onclick="showAddRuleModal()">
                            <i class="fas fa-plus"></i> Add Rule
                        </button>
                    </div>

                    <?php if (empty($routingRules)): ?>
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-route fa-3x mb-3"></i><br>
                            <p>No routing rules configured yet</p>
                            <button class="btn btn-secondary btn-sm" onclick="showAddRuleModal()">
                                Create First Rule
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="list-group">
                            <?php foreach ($routingRules as $rule): ?>
                            <div class="list-group-item" data-rule-id="<?php echo $rule['id']; ?>">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1">
                                            <span class="badge bg-primary me-2"><?php echo htmlspecialchars($rule['ticket_prefix']); ?></span>
                                            <?php echo htmlspecialchars($rule['service_name']); ?>
                                        </h6>
                                        <p class="mb-2 text-muted small"><?php echo htmlspecialchars($rule['description']); ?></p>
                                        <div>
                                            <span class="badge bg-<?php echo $rule['priority'] === 'high' ? 'warning' : ($rule['priority'] === 'urgent' ? 'danger' : 'secondary'); ?>">
                                                Priority: <?php echo ucfirst($rule['priority']); ?>
                                            </span>
                                            <?php if ($rule['teller_assignments']): ?>
                                                <span class="badge bg-info ms-1">
                                                    Tellers: <?php echo htmlspecialchars($rule['teller_assignments']); ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-success ms-1">
                                                    All Tellers
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="btn-group-vertical btn-group-sm ms-2">
                                        <button class="btn btn-outline-primary" onclick="editRule(<?php echo $rule['id']; ?>)">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <button class="btn btn-outline-danger" onclick="deleteRule(<?php echo $rule['id']; ?>)">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Performance Summary -->
                <div class="content-card mt-3">
                    <h5>Current Configuration Summary</h5>
                    <table class="table table-sm">
                        <tbody>
                            <tr>
                                <td><strong>Active Services:</strong></td>
                                <td><?php echo count($allServices); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Routing Rules:</strong></td>
                                <td><?php echo count($routingRules); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Available Tellers:</strong></td>
                                <td><?php echo count($availableTellers); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Queue Algorithm:</strong></td>
                                <td><?php echo htmlspecialchars($availableAlgorithms[$queueSettings['algorithm']]); ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function saveQueueSettings(event) {
    event.preventDefault();

    const formData = new FormData(event.target);
    const data = {
        algorithm: formData.get('algorithm'),
        max_queue_length: formData.get('max_queue_length'),
        avg_service_time: formData.get('avg_service_time'),
        auto_assignment: formData.get('auto_assignment') ? 1 : 0
    };

    // Make API call to save settings
    fetch('queue_engine_api.php?action=save_settings', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            alert('Queue settings saved successfully!');
            location.reload();
        } else {
            alert('Error: ' + result.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Failed to save queue settings');
    });
}

function showAddRuleModal() {
    alert('Add new routing rule - Modal to be implemented\n\nThis will allow you to:\n- Select a service\n- Set priority level\n- Assign specific tellers\n- Configure routing logic');
}

function editRule(ruleId) {
    alert('Edit routing rule ' + ruleId + ' - Modal to be implemented\n\nThis will allow you to modify:\n- Priority settings\n- Teller assignments\n- Routing parameters');
}

function deleteRule(ruleId) {
    if (!confirm('Are you sure you want to delete this routing rule?\n\nThis action cannot be undone.')) {
        return;
    }

    // Make API call to delete rule
    fetch('queue_engine_api.php?action=delete_rule', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ rule_id: ruleId })
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            alert('Routing rule deleted successfully');
            location.reload();
        } else {
            alert('Error: ' + result.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Failed to delete routing rule');
    });
}
</script>
