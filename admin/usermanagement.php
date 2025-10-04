<?php
// Include user management functions
require_once '../includes/user_functions.php';

// Get all staff members
$staffMembers = getAllStaffMembers();
?>

<!-- Staff Management Page -->
<div id="staff-management" class="page-content" style="display: none;">
    <div class="page-header">
        <h1><i class="bi bi-people"></i> Staff / Teller Accounts Management</h1>
        <p class="mb-0">Manage staff accounts and teller assignments</p>
    </div>

    <div class="page-content-body">
        <div class="content-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4>Staff Members</h4>
                <button class="btn btn-primary" onclick="showAddStaffModal()">Add New Staff</button>
            </div>
            <div class="table-responsive">
                <table class="table" id="staffTable">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Role</th>
                            <th>Teller Station</th>
                            <th>Status</th>
                            <th>Services</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($staffMembers)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">
                                <i class="fas fa-user-slash fa-2x mb-2"></i><br>
                                No staff members found
                            </td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($staffMembers as $staff): ?>
                            <tr data-staff-id="<?php echo $staff['id']; ?>">
                                <td><?php echo htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($staff['role_name']); ?></td>
                                <td><?php echo htmlspecialchars($staff['station_name']); ?></td>
                                <td>
                                    <?php
                                    $statusClass = match($staff['current_status']) {
                                        'serving' => 'bg-primary',
                                        'active' => 'bg-success',
                                        'break' => 'bg-warning',
                                        'offline' => 'bg-secondary',
                                        default => 'bg-secondary'
                                    };
                                    ?>
                                    <span class="badge <?php echo $statusClass; ?>">
                                        <?php echo ucfirst($staff['current_status']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($staff['services']); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" onclick="editStaff(<?php echo $staff['id']; ?>)">Edit</button>
                                    <?php if ($staff['is_active']): ?>
                                        <button class="btn btn-sm btn-outline-secondary" onclick="toggleStaff(<?php echo $staff['id']; ?>, 0)">Disable</button>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-outline-success" onclick="toggleStaff(<?php echo $staff['id']; ?>, 1)">Enable</button>
                                    <?php endif; ?>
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

<script>
function showAddStaffModal() {
    alert('Add staff functionality - modal to be implemented');
}

function editStaff(staffId) {
    alert('Edit staff ' + staffId + ' - modal to be implemented');
}

function toggleStaff(staffId, status) {
    const action = status ? 'enable' : 'disable';
    if (!confirm(`Are you sure you want to ${action} this staff member?`)) {
        return;
    }

    // API call would go here
    alert(`Staff ${action}d successfully`);
    location.reload();
}
</script>
