<?php
// User/Staff Management Functions
// Prevent direct access
if (!defined('QMS_ACCESS')) {
    die('Direct access not permitted.');
}

/**
 * Get all staff members with details
 */
function getAllStaffMembers() {
    try {
        $db = getDB();

        $stmt = $db->query("
            SELECT
                u.user_id as id,
                u.first_name,
                u.last_name,
                u.email,
                u.username,
                ur.role_name,
                u.status,
                COALESCE(ts.station_name, 'No Station') as station_name,
                COALESCE(ts.station_number, 'N/A') as station_number,
                sp.employee_id,
                sp.total_customers_served,
                sp.average_service_time,
                CASE
                    WHEN EXISTS (
                        SELECT 1 FROM visitors v
                        WHERE v.assigned_staff_id = u.user_id
                        AND v.status = 'serving'
                        AND DATE(v.created_at) = CURDATE()
                    ) THEN 'serving'
                    WHEN u.status = 'active' THEN 'active'
                    WHEN u.status = 'break' THEN 'break'
                    ELSE 'offline'
                END as current_status,
                CASE
                    WHEN ur.role_name = 'Staff_A' THEN 'Application for Examination'
                    WHEN ur.role_name = 'Staff_B' THEN 'License Renewal'
                    WHEN ur.role_name = 'Staff_C' THEN 'Initial Registration'
                    WHEN ur.role_name = 'Staff_D' THEN 'Certificate & Authentication'
                    WHEN ur.role_name = 'Administrator' THEN 'All Services'
                    ELSE 'General Services'
                END as services,
                CASE u.status
                    WHEN 'active' THEN 1
                    ELSE 0
                END as is_active
            FROM users u
            INNER JOIN user_roles ur ON u.role_id = ur.role_id
            LEFT JOIN staff_profiles sp ON u.user_id = sp.user_id
            LEFT JOIN teller_stations ts ON sp.assigned_station_id = ts.station_id
            WHERE ur.role_name IN ('Staff_A', 'Staff_B', 'Staff_C', 'Staff_D', 'Administrator')
            ORDER BY ur.role_name ASC, u.first_name ASC
        ");

        return $stmt->fetchAll();

    } catch (Exception $e) {
        error_log("Error getting staff members: " . $e->getMessage());
        return [];
    }
}

/**
 * Get all roles
 */
function getAllRoles() {
    return [
        ['id' => 'Staff_A', 'name' => 'Staff A - Examination'],
        ['id' => 'Staff_B', 'name' => 'Staff B - Renewal'],
        ['id' => 'Staff_C', 'name' => 'Staff C - Registration'],
        ['id' => 'Staff_D', 'name' => 'Staff D - Certificate'],
        ['id' => 'admin', 'name' => 'Administrator']
    ];
}

/**
 * Get all stations
 */
function getAllStations() {
    try {
        $db = getDB();

        $stmt = $db->query("
            SELECT
                user_id as id,
                CONCAT('Station ', user_id) as name,
                role
            FROM users
            WHERE role IN ('Staff_A', 'Staff_B', 'Staff_C', 'Staff_D')
            AND is_active = 1
            ORDER BY user_id ASC
        ");

        return $stmt->fetchAll();

    } catch (Exception $e) {
        error_log("Error getting stations: " . $e->getMessage());
        return [];
    }
}

/**
 * Get staff by ID
 */
function getStaffById($staffId) {
    try {
        $db = getDB();

        $stmt = $db->prepare("
            SELECT
                user_id as id,
                first_name,
                last_name,
                email,
                role as role_id,
                is_active,
                'active' as status,
                user_id as station_id
            FROM users
            WHERE user_id = ?
        ");
        $stmt->execute([$staffId]);

        $staff = $stmt->fetch();

        if ($staff) {
            // Get assigned services (for now, return all services as placeholder)
            $servicesStmt = $db->query("SELECT id FROM services WHERE is_active = 1");
            $staff['service_ids'] = $servicesStmt->fetchAll(PDO::FETCH_COLUMN);
        }

        return $staff;

    } catch (Exception $e) {
        error_log("Error getting staff: " . $e->getMessage());
        return null;
    }
}

/**
 * Save staff (create or update)
 */
function saveStaff($data) {
    try {
        $db = getDB();
        $db->beginTransaction();

        if (!empty($data['staff_id'])) {
            // Update existing staff
            if (!empty($data['password'])) {
                // Update with password
                $stmt = $db->prepare("
                    UPDATE users
                    SET first_name = ?,
                        last_name = ?,
                        email = ?,
                        password = ?,
                        role = ?,
                        updated_at = NOW()
                    WHERE user_id = ?
                ");
                $stmt->execute([
                    $data['first_name'],
                    $data['last_name'],
                    $data['email'],
                    password_hash($data['password'], PASSWORD_DEFAULT),
                    $data['role_id'],
                    $data['staff_id']
                ]);
            } else {
                // Update without password
                $stmt = $db->prepare("
                    UPDATE users
                    SET first_name = ?,
                        last_name = ?,
                        email = ?,
                        role = ?,
                        updated_at = NOW()
                    WHERE user_id = ?
                ");
                $stmt->execute([
                    $data['first_name'],
                    $data['last_name'],
                    $data['email'],
                    $data['role_id'],
                    $data['staff_id']
                ]);
            }
        } else {
            // Insert new staff
            $stmt = $db->prepare("
                INSERT INTO users
                (first_name, last_name, email, password, role, is_active, created_at)
                VALUES (?, ?, ?, ?, ?, 1, NOW())
            ");
            $stmt->execute([
                $data['first_name'],
                $data['last_name'],
                $data['email'],
                password_hash($data['password'], PASSWORD_DEFAULT),
                $data['role_id']
            ]);
        }

        $db->commit();
        return ['success' => true, 'message' => 'Staff member saved successfully'];

    } catch (Exception $e) {
        $db->rollBack();
        error_log("Error saving staff: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to save staff member: ' . $e->getMessage()];
    }
}

/**
 * Toggle staff active status
 */
function toggleStaffStatus($staffId, $isActive) {
    try {
        $db = getDB();

        $stmt = $db->prepare("
            UPDATE users
            SET is_active = ?,
                updated_at = NOW()
            WHERE user_id = ?
        ");
        $stmt->execute([$isActive, $staffId]);

        return ['success' => true, 'message' => 'Staff status updated successfully'];

    } catch (Exception $e) {
        error_log("Error toggling staff status: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to update staff status'];
    }
}
?>
