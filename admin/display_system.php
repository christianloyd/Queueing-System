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
                                    <form>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Display Theme</label>
                                                <select class="form-select">
                                                    <option>Modern Blue</option>
                                                    <option>Classic Green</option>
                                                    <option>Corporate Gray</option>
                                                    <option>Custom</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Font Size</label>
                                                <select class="form-select">
                                                    <option>Small</option>
                                                    <option>Medium</option>
                                                    <option>Large</option>
                                                    <option>Extra Large</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Welcome Message</label>
                                            <textarea class="form-control" rows="3">Welcome to our service center. Please take a number and wait for your turn.</textarea>
                                        </div>
                                        <div class="mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" checked>
                                                <label class="form-check-label">Enable audio announcements</label>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" checked>
                                                <label class="form-check-label">Show estimated wait times</label>
                                            </div>
                                        </div>
                                        <button type="submit" class="btn btn-primary">Update Display</button>
                                    </form>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="content-card">
                                    <h4>Active Displays</h4>
                                    <div class="list-group">
                                        <div class="list-group-item d-flex justify-content-between align-items-center">
                                            Main Lobby
                                            <span class="badge bg-success">Online</span>
                                        </div>
                                        <div class="list-group-item d-flex justify-content-between align-items-center">
                                            Waiting Area 1
                                            <span class="badge bg-success">Online</span>
                                        </div>
                                        <div class="list-group-item d-flex justify-content-between align-items-center">
                                            Waiting Area 2
                                            <span class="badge bg-danger">Offline</span>
                                        </div>
                                    </div>
                                    <button class="btn btn-secondary mt-3 w-100">Add Display</button>
                                </div>
                            </div>
        </div>
    </div>
</div>
