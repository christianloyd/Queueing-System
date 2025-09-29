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
                                    <form>
                                        <div class="mb-3">
                                            <label class="form-label">Report Type</label>
                                            <select class="form-select">
                                                <option>Daily Summary</option>
                                                <option>Weekly Performance</option>
                                                <option>Monthly Analytics</option>
                                                <option>Service Breakdown</option>
                                                <option>Staff Performance</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Date Range</label>
                                            <input type="date" class="form-control mb-2">
                                            <input type="date" class="form-control">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Services</label>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" checked>
                                                <label class="form-check-label">General Service</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" checked>
                                                <label class="form-check-label">Premium Service</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" checked>
                                                <label class="form-check-label">Customer Support</label>
                                            </div>
                                        </div>
                                        <button type="submit" class="btn btn-primary w-100">Generate Report</button>
                                    </form>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="content-card">
                                    <h4>Recent Reports</h4>
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Report Name</th>
                                                <th>Type</th>
                                                <th>Generated</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>Daily Summary - Dec 15</td>
                                                <td>Daily Summary</td>
                                                <td>2 hours ago</td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-primary">View</button>
                                                    <button class="btn btn-sm btn-outline-secondary">Download</button>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>Weekly Performance - Week 50</td>
                                                <td>Weekly Performance</td>
                                                <td>1 day ago</td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-primary">View</button>
                                                    <button class="btn btn-sm btn-outline-secondary">Download</button>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td>Staff Performance - November</td>
                                                <td>Staff Performance</td>
                                                <td>3 days ago</td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-primary">View</button>
                                                    <button class="btn btn-sm btn-outline-secondary">Download</button>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
        </div>
    </div>
</div>
