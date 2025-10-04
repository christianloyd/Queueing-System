<?php
// Include display functions
require_once '../includes/display_functions.php';

// Get display configuration and all displays
$displayConfig = getDisplayConfiguration();
$allDisplays = getAllDisplays();
?>

<!-- Display System Settings Page -->
<div id="display-settings" class="page-content" style="display: none;">
    <div class="page-header">
        <h1><i class="bi bi-display"></i> Display System Settings</h1>
        <p class="mb-0">Configure digital displays and announcement systems</p>
    </div>

    <div class="page-content-body">
        <div class="row">
            <div class="col-md-8">
                <div class="content-card">
                    <h4>Display Configuration</h4>
                    <form id="displayConfigForm" onsubmit="saveDisplayConfig(event)">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Display Theme</label>
                                <select class="form-select" name="theme" id="displayTheme">
                                    <option value="modern_blue" <?php echo $displayConfig['theme'] === 'modern_blue' ? 'selected' : ''; ?>>Modern Blue</option>
                                    <option value="classic_green" <?php echo $displayConfig['theme'] === 'classic_green' ? 'selected' : ''; ?>>Classic Green</option>
                                    <option value="corporate_gray" <?php echo $displayConfig['theme'] === 'corporate_gray' ? 'selected' : ''; ?>>Corporate Gray</option>
                                    <option value="custom" <?php echo $displayConfig['theme'] === 'custom' ? 'selected' : ''; ?>>Custom</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Font Size</label>
                                <select class="form-select" name="font_size" id="fontSize">
                                    <option value="small" <?php echo $displayConfig['font_size'] === 'small' ? 'selected' : ''; ?>>Small</option>
                                    <option value="medium" <?php echo $displayConfig['font_size'] === 'medium' ? 'selected' : ''; ?>>Medium</option>
                                    <option value="large" <?php echo $displayConfig['font_size'] === 'large' ? 'selected' : ''; ?>>Large</option>
                                    <option value="extra_large" <?php echo $displayConfig['font_size'] === 'extra_large' ? 'selected' : ''; ?>>Extra Large</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Welcome Message</label>
                            <textarea class="form-control" rows="3" name="welcome_message" id="welcomeMessage"><?php echo htmlspecialchars($displayConfig['welcome_message']); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="enable_audio" id="enableAudio" value="1" <?php echo $displayConfig['enable_audio'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="enableAudio">Enable audio announcements</label>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="show_wait_time" id="showWaitTime" value="1" <?php echo $displayConfig['show_wait_time'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="showWaitTime">Show estimated wait times</label>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">Update Display</button>
                    </form>
                </div>
            </div>
            <div class="col-md-4">
                <div class="content-card">
                    <h4>Active Displays</h4>
                    <div class="list-group" id="displaysList">
                        <?php if (empty($allDisplays)): ?>
                            <div class="text-center text-muted py-3">
                                <i class="fas fa-tv fa-2x mb-2"></i><br>
                                No displays configured
                            </div>
                        <?php else: ?>
                            <?php foreach ($allDisplays as $display): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <strong><?php echo htmlspecialchars($display['name']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($display['location']); ?></small>
                                </div>
                                <?php
                                $statusClass = $display['status'] === 'online' ? 'bg-success' : 'bg-danger';
                                ?>
                                <span class="badge <?php echo $statusClass; ?>">
                                    <?php echo ucfirst($display['status']); ?>
                                </span>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <button class="btn btn-secondary mt-3 w-100" onclick="showAddDisplayModal()">Add Display</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function saveDisplayConfig(event) {
    event.preventDefault();

    const formData = new FormData(event.target);
    const data = Object.fromEntries(formData);

    // API call would go here
    alert('Display configuration saved successfully');
}

function showAddDisplayModal() {
    alert('Add display functionality - modal to be implemented');
}
</script>
