<?php
// Include report functions
require_once '../includes/report_functions.php';
require_once '../includes/ticket_functions.php';

// Get recent reports and services
$recentReports = getRecentReports(10);
$allServices = getAllServices();
?>

<!-- Reports Page -->
<div id="reports" class="page-content" style="display: none;">
    <div class="page-header">
        <h1><i class="bi bi-graph-up"></i> Reports</h1>
        <p class="mb-0">Generate and view comprehensive reports for all services</p>
    </div>

    <div class="page-content-body">
        <div class="row">
            <div class="col-md-4">
                <div class="content-card">
                    <h4>Report Generator</h4>
                    <form id="reportGeneratorForm" onsubmit="generateReport(event)">
                        <div class="mb-3">
                            <label class="form-label">Report Type</label>
                            <select class="form-select" id="reportType" name="type" required>
                                <option value="daily_summary">Daily Summary</option>
                                <option value="weekly_performance">Weekly Performance</option>
                                <option value="monthly_analytics">Monthly Analytics</option>
                                <option value="service_breakdown">Service Breakdown</option>
                                <option value="staff_performance">Staff Performance</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Date Range</label>
                            <input type="date" class="form-control mb-2" id="startDate" name="start_date" value="<?php echo date('Y-m-d', strtotime('-7 days')); ?>" required>
                            <input type="date" class="form-control" id="endDate" name="end_date" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Services</label>
                            <?php if (empty($allServices)): ?>
                                <p class="text-muted">No services configured</p>
                            <?php else: ?>
                                <?php foreach ($allServices as $service): ?>
                                <div class="form-check">
                                    <input class="form-check-input service-checkbox" type="checkbox" value="<?php echo $service['id']; ?>" id="service<?php echo $service['id']; ?>" checked>
                                    <label class="form-check-label" for="service<?php echo $service['id']; ?>">
                                        <?php echo htmlspecialchars($service['name']); ?>
                                    </label>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Generate Report</button>
                    </form>
                </div>
            </div>
            <div class="col-md-8">
                <div class="content-card">
                    <h4>Recent Reports</h4>
                    <div class="table-responsive">
                        <table class="table" id="reportsTable">
                            <thead>
                                <tr>
                                    <th>Report Name</th>
                                    <th>Type</th>
                                    <th>Generated</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recentReports)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted">
                                        <i class="fas fa-file-alt fa-2x mb-2"></i><br>
                                        No reports generated yet
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($recentReports as $report): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($report['name']); ?></td>
                                        <td><?php echo ucwords(str_replace('_', ' ', $report['type'])); ?></td>
                                        <td><?php echo timeAgo($report['created_at']); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary" onclick="viewReport(<?php echo $report['id']; ?>)">View</button>
                                            <button class="btn btn-sm btn-outline-secondary" onclick="downloadReport(<?php echo $report['id']; ?>)">Download</button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function generateReport(event) {
    event.preventDefault();

    const formData = new FormData(event.target);
    const selectedServices = Array.from(document.querySelectorAll('.service-checkbox:checked')).map(cb => cb.value);

    if (selectedServices.length === 0) {
        alert('Please select at least one service');
        return;
    }

    formData.append('services', JSON.stringify(selectedServices));

    // API call would go here
    alert('Report generation started. This may take a few moments...');
}

function viewReport(reportId) {
    alert('View report ' + reportId + ' - functionality to be implemented');
}

function downloadReport(reportId) {
    alert('Download report ' + reportId + ' - functionality to be implemented');
}
</script>
