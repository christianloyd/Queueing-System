<!-- Sidebar -->
<div class="sidebar">
    <div class="sidebar-content">
        <div class="brand-logo">
            <img src="../assets/images/logo.png" alt="PRC Logo">
            <h3 class="brand-text">Professional Regulation Commission</h3>
        </div>
        
        <div class="sidebar-nav">
            <nav class="nav flex-column">
                <a class="nav-link active" href="#" data-page="dashboard">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
                <?php if (isset($user_permissions['queue_management']) && $user_permissions['queue_management']): ?>
                <a class="nav-link" href="#" data-page="queue-engine">
                    <i class="bi bi-gear"></i> Queue Management Engine
                </a>
                <?php endif; ?>
                <?php if (isset($user_permissions['tickets']) && $user_permissions['tickets']): ?>
                <a class="nav-link" href="#" data-page="ticket-management">
                    <i class="bi bi-ticket-perforated"></i> Ticket Management
                </a>
                <?php endif; ?>
                <?php if (isset($user_permissions['display_settings']) && $user_permissions['display_settings']): ?>
                <a class="nav-link" href="#" data-page="display-settings">
                    <i class="bi bi-display"></i> Display System
                </a>
                <?php endif; ?>
                <?php if (isset($user_permissions['user_management']) && $user_permissions['user_management']): ?>
                <a class="nav-link" href="#" data-page="staff-management">
                    <i class="bi bi-people"></i> Staff Accounts Management
                </a>
                <?php endif; ?>
                <?php if (isset($user_permissions['reports']) && $user_permissions['reports']): ?>
                <a class="nav-link" href="#" data-page="reports">
                    <i class="bi bi-graph-up"></i> Reports
                </a>
                <?php endif; ?>
                <?php if (isset($user_permissions['system_settings']) && $user_permissions['system_settings']): ?>
                <a class="nav-link" href="#" data-page="system-settings">
                    <i class="bi bi-sliders"></i> System Settings
                </a>
                <?php endif; ?>
            </nav>
        </div>
    </div>
    
    <!-- Logout Section at Bottom -->
    <div class="sidebar-footer">
        <button class="logout-btn btn" onclick="confirmLogout()">
            <i class="fas fa-sign-out-alt"></i> Logout
        </button>
    </div>
</div>
            