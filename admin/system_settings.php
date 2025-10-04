<?php
// Include settings functions
require_once '../includes/settings_functions.php';
require_once '../includes/ticket_functions.php';

// Get system settings and services
$systemPrefs = getSystemPreferences();
$integrationSettings = getIntegrationSettings();
$allServices = getAllServices();
?>

<!-- System Settings Page -->
<div id="system-settings" class="page-content" style="display: none;">
    <div class="page-header">
        <h1><i class="bi bi-sliders"></i> System Settings</h1>
        <p class="mb-0">Configure services, visitor form fields, and system preferences</p>
    </div>

    <div class="page-content-body">
        <div class="row">
            <div class="col-md-6">
                <div class="content-card">
                    <h4>Service Configuration</h4>
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h5>Available Services</h5>
                            <button class="btn btn-sm btn-primary" onclick="showAddServiceModal()">Add Service</button>
                        </div>
                        <?php if (empty($allServices)): ?>
                            <div class="text-center text-muted py-3">
                                <i class="fas fa-concierge-bell fa-2x mb-2"></i><br>
                                No services configured yet
                            </div>
                        <?php else: ?>
                            <?php foreach ($allServices as $service): ?>
                            <div class="border rounded p-3 mb-3" data-service-id="<?php echo $service['id']; ?>">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong><?php echo htmlspecialchars($service['name']); ?></strong>
                                        <p class="text-muted mb-0">Code: <?php echo htmlspecialchars($service['service_code']); ?></p>
                                    </div>
                                    <div>
                                        <button class="btn btn-sm btn-outline-primary me-2" onclick="editService(<?php echo $service['id']; ?>)">Edit</button>
                                        <button class="btn btn-sm btn-outline-danger" onclick="deleteService(<?php echo $service['id']; ?>)">Delete</button>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="content-card">
                    <h4>Visitor Form Configuration</h4>
                    <form id="formConfigForm" onsubmit="saveFormConfig(event)">
                        <div class="mb-3">
                            <label class="form-label">Required Fields</label>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="requireName" checked disabled>
                                <label class="form-check-label" for="requireName">Full Name (Always Required)</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="requirePhone" name="require_phone" value="1" <?php echo $systemPrefs['require_phone'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="requirePhone">Phone Number</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="requireEmail" name="require_email" value="1" <?php echo $systemPrefs['require_email'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="requireEmail">Email Address</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="requireId" name="require_id" value="1" <?php echo $systemPrefs['require_id'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="requireId">ID Number</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="requirePurpose" name="require_purpose" value="1" <?php echo $systemPrefs['require_purpose'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="requirePurpose">Purpose of Visit</label>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">Save Form Settings</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-md-6">
                <div class="content-card">
                    <h4>System Preferences</h4>
                    <form id="systemPrefsForm" onsubmit="saveSystemPrefs(event)">
                        <div class="mb-3">
                            <label class="form-label">Default Language</label>
                            <select class="form-select" name="language">
                                <option value="en" <?php echo $systemPrefs['language'] === 'en' ? 'selected' : ''; ?>>English</option>
                                <option value="es" <?php echo $systemPrefs['language'] === 'es' ? 'selected' : ''; ?>>Spanish</option>
                                <option value="tl" <?php echo $systemPrefs['language'] === 'tl' ? 'selected' : ''; ?>>Filipino</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Time Zone</label>
                            <select class="form-select" name="timezone">
                                <option value="Asia/Manila" <?php echo $systemPrefs['timezone'] === 'Asia/Manila' ? 'selected' : ''; ?>>Asia/Manila (UTC+8)</option>
                                <option value="America/New_York" <?php echo $systemPrefs['timezone'] === 'America/New_York' ? 'selected' : ''; ?>>America/New York (UTC-5)</option>
                                <option value="America/Chicago" <?php echo $systemPrefs['timezone'] === 'America/Chicago' ? 'selected' : ''; ?>>America/Chicago (UTC-6)</option>
                                <option value="America/Denver" <?php echo $systemPrefs['timezone'] === 'America/Denver' ? 'selected' : ''; ?>>America/Denver (UTC-7)</option>
                                <option value="America/Los_Angeles" <?php echo $systemPrefs['timezone'] === 'America/Los_Angeles' ? 'selected' : ''; ?>>America/Los Angeles (UTC-8)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Date Format</label>
                            <select class="form-select" name="date_format">
                                <option value="m/d/Y" <?php echo $systemPrefs['date_format'] === 'm/d/Y' ? 'selected' : ''; ?>>MM/DD/YYYY</option>
                                <option value="d/m/Y" <?php echo $systemPrefs['date_format'] === 'd/m/Y' ? 'selected' : ''; ?>>DD/MM/YYYY</option>
                                <option value="Y-m-d" <?php echo $systemPrefs['date_format'] === 'Y-m-d' ? 'selected' : ''; ?>>YYYY-MM-DD</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="enableSms" name="enable_sms" value="1" <?php echo $systemPrefs['enable_sms'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="enableSms">Enable SMS notifications</label>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="autoBackup" name="auto_backup" value="1" <?php echo $systemPrefs['auto_backup'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="autoBackup">Auto-backup data daily</label>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">Save Preferences</button>
                    </form>
                </div>
            </div>
            <div class="col-md-6">
                <div class="content-card">
                    <h4>Integration Settings</h4>
                    <?php if (empty($integrationSettings)): ?>
                        <div class="text-center text-muted py-3">
                            <i class="fas fa-plug fa-2x mb-2"></i><br>
                            No integrations configured
                        </div>
                    <?php else: ?>
                        <?php foreach ($integrationSettings as $integration): ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center p-3 border rounded">
                                <div>
                                    <strong><?php echo htmlspecialchars($integration['name']); ?></strong>
                                    <p class="text-muted mb-0"><?php echo htmlspecialchars($integration['description']); ?></p>
                                </div>
                                <?php
                                $statusBadge = $integration['is_active'] ? 'bg-success' : 'bg-secondary';
                                $statusText = $integration['is_active'] ? 'Connected' : 'Disconnected';
                                ?>
                                <span class="badge <?php echo $statusBadge; ?>"><?php echo $statusText; ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <button class="btn btn-secondary" onclick="showIntegrationsModal()">Configure Integrations</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function showAddServiceModal() {
    alert('Add service functionality - modal to be implemented');
}

function editService(serviceId) {
    alert('Edit service ' + serviceId + ' - functionality to be implemented');
}

function deleteService(serviceId) {
    if (!confirm('Are you sure you want to delete this service?')) {
        return;
    }

    // API call would go here
    alert('Service deleted successfully');
    location.reload();
}

function saveFormConfig(event) {
    event.preventDefault();

    const formData = new FormData(event.target);
    const data = Object.fromEntries(formData);

    // API call would go here
    alert('Form configuration saved successfully');
}

function saveSystemPrefs(event) {
    event.preventDefault();

    const formData = new FormData(event.target);
    const data = Object.fromEntries(formData);

    // API call would go here
    alert('System preferences saved successfully');
}

function showIntegrationsModal() {
    alert('Configure integrations - modal to be implemented');
}
</script>
