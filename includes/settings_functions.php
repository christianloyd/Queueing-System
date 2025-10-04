<?php
// System Settings Functions
// Prevent direct access
if (!defined('QMS_ACCESS')) {
    die('Direct access not permitted.');
}

/**
 * Get system preferences
 */
function getSystemPreferences() {
    try {
        $db = getDB();

        $stmt = $db->query("
            SELECT setting_key, setting_value
            FROM system_settings
            WHERE setting_key IN (
                'require_name', 'require_phone', 'require_email', 'require_id', 'require_purpose',
                'language', 'timezone', 'date_format', 'enable_sms', 'auto_backup'
            )
        ");

        $settings = [];
        while ($row = $stmt->fetch()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }

        return [
            'require_name' => (int)($settings['require_name'] ?? 1),
            'require_phone' => (int)($settings['require_phone'] ?? 1),
            'require_email' => (int)($settings['require_email'] ?? 0),
            'require_id' => (int)($settings['require_id'] ?? 0),
            'require_purpose' => (int)($settings['require_purpose'] ?? 0),
            'language' => $settings['language'] ?? 'en',
            'timezone' => $settings['timezone'] ?? 'Asia/Manila',
            'date_format' => $settings['date_format'] ?? 'm/d/Y',
            'enable_sms' => (int)($settings['enable_sms'] ?? 0),
            'auto_backup' => (int)($settings['auto_backup'] ?? 1)
        ];

    } catch (Exception $e) {
        error_log("Error getting system preferences: " . $e->getMessage());
        return [
            'require_name' => 1,
            'require_phone' => 1,
            'require_email' => 0,
            'require_id' => 0,
            'require_purpose' => 0,
            'language' => 'en',
            'timezone' => 'Asia/Manila',
            'date_format' => 'm/d/Y',
            'enable_sms' => 0,
            'auto_backup' => 1
        ];
    }
}

/**
 * Get integration settings
 */
function getIntegrationSettings() {
    try {
        $db = getDB();

        $stmt = $db->query("
            SELECT
                id,
                name,
                description,
                is_active
            FROM integrations
            WHERE 1=1
            ORDER BY name ASC
        ");

        $integrations = $stmt->fetchAll();

        // If no integrations exist, return default placeholders
        if (empty($integrations)) {
            return [
                ['id' => 1, 'name' => 'SMS Gateway', 'description' => 'Send SMS notifications to customers', 'is_active' => 0],
                ['id' => 2, 'name' => 'Email Service', 'description' => 'Send email notifications', 'is_active' => 0],
                ['id' => 3, 'name' => 'Analytics Dashboard', 'description' => 'Connect to analytics platform', 'is_active' => 0]
            ];
        }

        return $integrations;

    } catch (Exception $e) {
        error_log("Error getting integration settings: " . $e->getMessage());
        return [
            ['id' => 1, 'name' => 'SMS Gateway', 'description' => 'Send SMS notifications to customers', 'is_active' => 0],
            ['id' => 2, 'name' => 'Email Service', 'description' => 'Send email notifications', 'is_active' => 0],
            ['id' => 3, 'name' => 'Analytics Dashboard', 'description' => 'Connect to analytics platform', 'is_active' => 0]
        ];
    }
}

/**
 * Get service by ID
 */
function getServiceById($serviceId) {
    try {
        $db = getDB();

        $stmt = $db->prepare("
            SELECT
                id,
                name,
                description,
                ticket_prefix,
                estimated_time
            FROM services
            WHERE id = ?
        ");
        $stmt->execute([$serviceId]);

        return $stmt->fetch();

    } catch (Exception $e) {
        error_log("Error getting service: " . $e->getMessage());
        return null;
    }
}

/**
 * Save form configuration
 */
function saveFormConfiguration($config) {
    try {
        $db = getDB();
        $db->beginTransaction();

        $stmt = $db->prepare("
            INSERT INTO system_settings (setting_key, setting_value, updated_at)
            VALUES (?, ?, NOW())
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()
        ");

        $stmt->execute(['require_phone', $config['require_phone']]);
        $stmt->execute(['require_email', $config['require_email']]);
        $stmt->execute(['require_id', $config['require_id']]);
        $stmt->execute(['require_purpose', $config['require_purpose']]);

        $db->commit();
        return ['success' => true, 'message' => 'Form configuration saved successfully'];

    } catch (Exception $e) {
        $db->rollBack();
        error_log("Error saving form configuration: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to save form configuration'];
    }
}

/**
 * Save system preferences
 */
function saveSystemPreferences($prefs) {
    try {
        $db = getDB();
        $db->beginTransaction();

        $stmt = $db->prepare("
            INSERT INTO system_settings (setting_key, setting_value, updated_at)
            VALUES (?, ?, NOW())
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()
        ");

        $stmt->execute(['language', $prefs['language']]);
        $stmt->execute(['timezone', $prefs['timezone']]);
        $stmt->execute(['date_format', $prefs['date_format']]);
        $stmt->execute(['enable_sms', $prefs['enable_sms']]);
        $stmt->execute(['auto_backup', $prefs['auto_backup']]);

        $db->commit();
        return ['success' => true, 'message' => 'System preferences saved successfully'];

    } catch (Exception $e) {
        $db->rollBack();
        error_log("Error saving system preferences: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to save system preferences'];
    }
}

/**
 * Save service (create or update)
 */
function saveService($data) {
    try {
        $db = getDB();
        $db->beginTransaction();

        if (!empty($data['service_id'])) {
            // Update existing service
            $stmt = $db->prepare("
                UPDATE services
                SET name = ?,
                    description = ?,
                    ticket_prefix = ?,
                    estimated_time = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([
                $data['name'],
                $data['description'],
                $data['ticket_prefix'],
                $data['estimated_time'],
                $data['service_id']
            ]);
        } else {
            // Insert new service
            $stmt = $db->prepare("
                INSERT INTO services
                (name, description, ticket_prefix, estimated_time, is_active, created_at)
                VALUES (?, ?, ?, ?, 1, NOW())
            ");
            $stmt->execute([
                $data['name'],
                $data['description'],
                $data['ticket_prefix'],
                $data['estimated_time']
            ]);
        }

        $db->commit();
        return ['success' => true, 'message' => 'Service saved successfully'];

    } catch (Exception $e) {
        $db->rollBack();
        error_log("Error saving service: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to save service'];
    }
}

/**
 * Delete service
 */
function deleteService($serviceId) {
    try {
        $db = getDB();

        // Check if service is being used
        $stmt = $db->prepare("
            SELECT COUNT(*) as count
            FROM visitors
            WHERE service_type = (SELECT LOWER(REPLACE(name, ' ', '_')) FROM services WHERE id = ?)
            AND DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        ");
        $stmt->execute([$serviceId]);
        $result = $stmt->fetch();

        if ($result['count'] > 0) {
            return [
                'success' => false,
                'message' => 'Cannot delete service that has been used in the last 30 days'
            ];
        }

        // Soft delete
        $stmt = $db->prepare("
            UPDATE services
            SET is_active = 0, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$serviceId]);

        return ['success' => true, 'message' => 'Service deleted successfully'];

    } catch (Exception $e) {
        error_log("Error deleting service: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to delete service'];
    }
}
?>
