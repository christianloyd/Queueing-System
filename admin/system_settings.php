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
                                            <button class="btn btn-sm btn-primary">Add Service</button>
                                        </div>
                                        <div class="border rounded p-3 mb-3">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <strong>General Service</strong>
                                                    <p class="text-muted mb-0">Standard customer service</p>
                                                </div>
                                                <div>
                                                    <button class="btn btn-sm btn-outline-primary me-2">Edit</button>
                                                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="border rounded p-3 mb-3">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <strong>Premium Service</strong>
                                                    <p class="text-muted mb-0">Priority customer service</p>
                                                </div>
                                                <div>
                                                    <button class="btn btn-sm btn-outline-primary me-2">Edit</button>
                                                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="border rounded p-3 mb-3">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <strong>Customer Support</strong>
                                                    <p class="text-muted mb-0">Technical support and complaints</p>
                                                </div>
                                                <div>
                                                    <button class="btn btn-sm btn-outline-primary me-2">Edit</button>
                                                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="content-card">
                                    <h4>Visitor Form Configuration</h4>
                                    <form>
                                        <div class="mb-3">
                                            <label class="form-label">Required Fields</label>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" checked>
                                                <label class="form-check-label">Full Name</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" checked>
                                                <label class="form-check-label">Phone Number</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox">
                                                <label class="form-check-label">Email Address</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox">
                                                <label class="form-check-label">ID Number</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox">
                                                <label class="form-check-label">Purpose of Visit</label>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Custom Fields</label>
                                            <div class="input-group mb-2">
                                                <input type="text" class="form-control" placeholder="Field name">
                                                <select class="form-select" style="max-width: 120px;">
                                                    <option>Text</option>
                                                    <option>Number</option>
                                                    <option>Date</option>
                                                    <option>Dropdown</option>
                                                </select>
                                                <button class="btn btn-outline-secondary" type="button">Add</button>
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
                                    <form>
                                        <div class="mb-3">
                                            <label class="form-label">Default Language</label>
                                            <select class="form-select">
                                                <option>English</option>
                                                <option>Spanish</option>
                                                <option>French</option>
                                                <option>German</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Time Zone</label>
                                            <select class="form-select">
                                                <option>UTC-5 (Eastern)</option>
                                                <option>UTC-6 (Central)</option>
                                                <option>UTC-7 (Mountain)</option>
                                                <option>UTC-8 (Pacific)</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Date Format</label>
                                            <select class="form-select">
                                                <option>MM/DD/YYYY</option>
                                                <option>DD/MM/YYYY</option>
                                                <option>YYYY-MM-DD</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" checked>
                                                <label class="form-check-label">Enable SMS notifications</label>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" checked>
                                                <label class="form-check-label">Auto-backup data daily</label>
                                            </div>
                                        </div>
                                        <button type="submit" class="btn btn-primary">Save Preferences</button>
                                    </form>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="content-card">
                                    <h4>Integration Settings</h4>
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between align-items-center p-3 border rounded">
                                            <div>
                                                <strong>SMS Gateway</strong>
                                                <p class="text-muted mb-0">Twilio Integration</p>
                                            </div>
                                            <span class="badge bg-success">Connected</span>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between align-items-center p-3 border rounded">
                                            <div>
                                                <strong>Email Service</strong>
                                                <p class="text-muted mb-0">SendGrid Integration</p>
                                            </div>
                                            <span class="badge bg-warning">Disconnected</span>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between align-items-center p-3 border rounded">
                                            <div>
                                                <strong>Analytics</strong>
                                                <p class="text-muted mb-0">Google Analytics</p>
                                            </div>
                                            <span class="badge bg-success">Connected</span>
                                        </div>
                                    </div>
                                    <button class="btn btn-secondary">Configure Integrations</button>
                                </div>
                            </div>
        </div>
    </div>
</div>
