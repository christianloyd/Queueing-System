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
                                    <h3>46</h3>
                                    <p>Total Active</p>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="stat-card">
                                    <i class="fas fa-hourglass-half fa-2x mb-2 text-warning"></i>
                                    <h3>23</h3>
                                    <p>Waiting</p>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="stat-card">
                                    <i class="fas fa-handshake fa-2x mb-2 text-success"></i>
                                    <h3>12</h3>
                                    <p>Being Served</p>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="stat-card">
                                    <i class="fas fa-pause-circle fa-2x mb-2 text-info"></i>
                                    <h3>11</h3>
                                    <p>On Hold</p>
                                </div>
                            </div>
                        </div>

                        <div class="content-card">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h4>All Tickets</h4>
                                <div>
                                    <select class="form-select d-inline-block w-auto me-2">
                                        <option>All Services</option>
                                        <option>General Service</option>
                                        <option>Premium Service</option>
                                        <option>Customer Support</option>
                                    </select>
                                    <select class="form-select d-inline-block w-auto me-2">
                                        <option>All Status</option>
                                        <option>Waiting</option>
                                        <option>Serving</option>
                                        <option>On Hold</option>
                                    </select>
                                    <button class="btn btn-primary">Refresh</button>
                                </div>
                            </div>
                            <table class="table">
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
                                    <tr>
                                        <td>A247</td>
                                        <td>John Smith</td>
                                        <td>General Service</td>
                                        <td><span class="badge bg-secondary">Normal</span></td>
                                        <td><span class="badge bg-warning">Waiting</span></td>
                                        <td>-</td>
                                        <td>12 min</td>
                                        <td>
                                            <button class="btn btn-sm btn-primary">Call</button>
                                            <button class="btn btn-sm btn-outline-secondary">Reassign</button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>P108</td>
                                        <td>Sarah Johnson</td>
                                        <td>Premium Service</td>
                                        <td><span class="badge bg-info">High</span></td>
                                        <td><span class="badge bg-success">Serving</span></td>
                                        <td>Alice Johnson (Station 1)</td>
                                        <td>-</td>
                                        <td>
                                            <button class="btn btn-sm btn-success">Complete</button>
                                            <button class="btn btn-sm btn-outline-secondary">Reassign</button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>C089</td>
                                        <td>Mike Davis</td>
                                        <td>Customer Support</td>
                                        <td><span class="badge bg-secondary">Normal</span></td>
                                        <td><span class="badge bg-warning">Waiting</span></td>
                                        <td>-</td>
                                        <td>8 min</td>
                                        <td>
                                            <button class="btn btn-sm btn-primary">Call</button>
                                            <button class="btn btn-sm btn-outline-secondary">Reassign</button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>V205</td>
                                        <td>Emma Wilson</td>
                                        <td>Premium Service</td>
                                        <td><span class="badge bg-danger">VIP</span></td>
                                        <td><span class="badge bg-info">On Hold</span></td>
                                        <td>Bob Wilson (Station 2)</td>
                                        <td>15 min</td>
                                        <td>
                                            <button class="btn btn-sm btn-warning">Resume</button>
                                            <button class="btn btn-sm btn-outline-secondary">Reassign</button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>A248</td>
                                        <td>David Brown</td>
                                        <td>General Service</td>
                                        <td><span class="badge bg-secondary">Normal</span></td>
                                        <td><span class="badge bg-success">Serving</span></td>
                                        <td>Carol Davis (Station 3)</td>
                                        <td>-</td>
                                        <td>
                                            <button class="btn btn-sm btn-success">Complete</button>
                                            <button class="btn btn-sm btn-outline-secondary">Reassign</button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>C090</td>
                                        <td>Lisa Garcia</td>
                                        <td>Customer Support</td>
                                        <td><span class="badge bg-info">High</span></td>
                                        <td><span class="badge bg-warning">Waiting</span></td>
                                        <td>-</td>
                                        <td>5 min</td>
                                        <td>
                                            <button class="btn btn-sm btn-primary">Call</button>
                                            <button class="btn btn-sm btn-outline-secondary">Reassign</button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="row mt-4">
                            <div class="col-md-6">
                                <div class="content-card">
                                    <h4>Bulk Actions</h4>
                                    <div class="mb-3">
                                        <label class="form-label">Select Action</label>
                                        <select class="form-select">
                                            <option>Reassign Selected Tickets</option>
                                            <option>Change Priority</option>
                                            <option>Move to Different Service</option>
                                            <option>Put on Hold</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Target Teller/Service</label>
                                        <select class="form-select">
                                            <option>Alice Johnson (Station 1)</option>
                                            <option>Bob Wilson (Station 2)</option>
                                            <option>Carol Davis (Station 3)</option>
                                            <option>Auto-assign</option>
                                        </select>
                                    </div>
                                    <button class="btn btn-primary">Apply to Selected</button>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="content-card">
                                    <h4>Quick Stats</h4>
                                    <div class="row text-center">
                                        <div class="col-6 mb-3">
                                            <strong>Avg Wait Time</strong>
                                            <p class="text-muted mb-0">8.5 minutes</p>
                                        </div>
                                        <div class="col-6 mb-3">
                                            <strong>Longest Wait</strong>
                                            <p class="text-muted mb-0">15 minutes</p>
                                        </div>
                                        <div class="col-6">
                                            <strong>Completed Today</strong>
                                            <p class="text-muted mb-0">156 tickets</p>
                                        </div>
                                        <div class="col-6">
                                            <strong>Reassignments</strong>
                                            <p class="text-muted mb-0">12 today</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
        </div>
    </div>
</div>
