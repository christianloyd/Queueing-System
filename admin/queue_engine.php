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
                                    <form>
                                        <div class="mb-3">
                                            <label class="form-label">Queue Algorithm</label>
                                            <select class="form-select">
                                                <option>First In First Out (FIFO)</option>
                                                <option>Priority Based</option>
                                                <option>Shortest Job First</option>
                                                <option>Round Robin</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Max Queue Length</label>
                                            <input type="number" class="form-control" value="100">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Auto-Assignment</label>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" checked>
                                                <label class="form-check-label">Enable automatic teller assignment</label>
                                            </div>
                                        </div>
                                        <button type="submit" class="btn btn-primary">Save Settings</button>
                                    </form>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="content-card">
                                    <h4>Service Routing Rules</h4>
                                    <div class="mb-3">
                                        <strong>General Service</strong>
                                        <p class="text-muted">Tellers 1-6, Priority: Normal</p>
                                        <button class="btn btn-sm btn-outline-primary">Edit</button>
                                    </div>
                                    <div class="mb-3">
                                        <strong>Premium Service</strong>
                                        <p class="text-muted">Tellers 7-9, Priority: High</p>
                                        <button class="btn btn-sm btn-outline-primary">Edit</button>
                                    </div>
                                    <div class="mb-3">
                                        <strong>Customer Support</strong>
                                        <p class="text-muted">Tellers 10-12, Priority: Normal</p>
                                        <button class="btn btn-sm btn-outline-primary">Edit</button>
                                    </div>
                                    <button class="btn btn-secondary">Add New Rule</button>
                                </div>
                            </div>
        </div>
    </div>
</div>
