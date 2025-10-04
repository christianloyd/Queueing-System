<?php
// Display Management Functions
// Prevent direct access
if (!defined('QMS_ACCESS')) {
    die('Direct access not permitted.');
}

/**
 * Get display configuration settings
 */
function getDisplayConfiguration() {
    try {
        $db = getDB();

        $stmt = $db->query("
            SELECT setting_key, setting_value
            FROM system_settings
            WHERE setting_key IN ('display_theme', 'display_font_size', 'display_welcome_message', 'display_enable_audio', 'display_show_wait_time')
        ");

        $settings = [];
        while ($row = $stmt->fetch()) {
            $key = str_replace('display_', '', $row['setting_key']);
            $settings[$key] = $row['setting_value'];
        }

        return [
            'theme' => $settings['theme'] ?? 'modern_blue',
            'font_size' => $settings['font_size'] ?? 'medium',
            'welcome_message' => $settings['welcome_message'] ?? 'Welcome to our service center. Please take a number and wait for your turn.',
            'enable_audio' => (int)($settings['enable_audio'] ?? 1),
            'show_wait_time' => (int)($settings['show_wait_time'] ?? 1)
        ];

    } catch (Exception $e) {
        error_log("Error getting display configuration: " . $e->getMessage());
        return [
            'theme' => 'modern_blue',
            'font_size' => 'medium',
            'welcome_message' => 'Welcome to our service center. Please take a number and wait for your turn.',
            'enable_audio' => 1,
            'show_wait_time' => 1
        ];
    }
}

/**
 * Get all displays
 */
function getAllDisplays() {
    try {
        $db = getDB();

        $stmt = $db->query("
            SELECT
                id,
                name,
                location,
                type,
                status,
                last_active,
                created_at
            FROM displays
            WHERE is_active = 1
            ORDER BY name ASC
        ");

        return $stmt->fetchAll();

    } catch (Exception $e) {
        error_log("Error getting displays: " . $e->getMessage());
        return [];
    }
}

/**
 * Get display by ID
 */
function getDisplayById($displayId) {
    try {
        $db = getDB();

        $stmt = $db->prepare("
            SELECT
                id,
                name,
                location,
                type,
                status
            FROM displays
            WHERE id = ?
        ");
        $stmt->execute([$displayId]);

        return $stmt->fetch();

    } catch (Exception $e) {
        error_log("Error getting display: " . $e->getMessage());
        return null;
    }
}

/**
 * Save display configuration
 */
function saveDisplayConfiguration($config) {
    try {
        $db = getDB();
        $db->beginTransaction();

        $stmt = $db->prepare("
            INSERT INTO system_settings (setting_key, setting_value, updated_at)
            VALUES (?, ?, NOW())
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()
        ");

        $stmt->execute(['display_theme', $config['theme']]);
        $stmt->execute(['display_font_size', $config['font_size']]);
        $stmt->execute(['display_welcome_message', $config['welcome_message']]);
        $stmt->execute(['display_enable_audio', $config['enable_audio']]);
        $stmt->execute(['display_show_wait_time', $config['show_wait_time']]);

        $db->commit();
        return ['success' => true, 'message' => 'Display configuration saved successfully'];

    } catch (Exception $e) {
        $db->rollBack();
        error_log("Error saving display configuration: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to save display configuration'];
    }
}

/**
 * Save display (create or update)
 */
function saveDisplay($data) {
    try {
        $db = getDB();
        $db->beginTransaction();

        if (!empty($data['display_id'])) {
            // Update existing display
            $stmt = $db->prepare("
                UPDATE displays
                SET name = ?,
                    location = ?,
                    type = ?,
                    status = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([
                $data['name'],
                $data['location'],
                $data['type'],
                $data['status'],
                $data['display_id']
            ]);
        } else {
            // Insert new display
            $stmt = $db->prepare("
                INSERT INTO displays
                (name, location, type, status, is_active, created_at)
                VALUES (?, ?, ?, ?, 1, NOW())
            ");
            $stmt->execute([
                $data['name'],
                $data['location'],
                $data['type'],
                $data['status'] ?? 'online'
            ]);
        }

        $db->commit();
        return ['success' => true, 'message' => 'Display saved successfully'];

    } catch (Exception $e) {
        $db->rollBack();
        error_log("Error saving display: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to save display'];
    }
}

/**
 * Delete display
 */
function deleteDisplay($displayId) {
    try {
        $db = getDB();

        // Soft delete
        $stmt = $db->prepare("
            UPDATE displays
            SET is_active = 0, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$displayId]);

        return ['success' => true, 'message' => 'Display deleted successfully'];

    } catch (Exception $e) {
        error_log("Error deleting display: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to delete display'];
    }
}
?>
