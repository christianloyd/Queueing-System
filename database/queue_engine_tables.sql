-- Queue Engine Database Tables
-- Tables for queue management settings and routing rules

-- System Settings Table (if not exists)
CREATE TABLE IF NOT EXISTS system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_setting_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Services Table (if not exists)
CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    ticket_prefix VARCHAR(10) NOT NULL,
    estimated_time INT DEFAULT 5 COMMENT 'Estimated service time in minutes',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Service Routing Rules Table
CREATE TABLE IF NOT EXISTS service_routing_rules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_id INT NOT NULL,
    priority ENUM('normal', 'high', 'urgent') DEFAULT 'normal',
    teller_assignments VARCHAR(255) COMMENT 'Comma-separated teller IDs or NULL for all',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
    INDEX idx_service_id (service_id),
    INDEX idx_is_active (is_active),
    INDEX idx_priority (priority)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default services if they don't exist
INSERT IGNORE INTO services (id, name, description, ticket_prefix, estimated_time, is_active) VALUES
(1, 'Application for Examination', 'Application for professional examination', 'A', 10, 1),
(2, 'License Renewal', 'Renewal of professional license', 'B', 8, 1),
(3, 'Initial Registration', 'Initial professional registration', 'C', 15, 1),
(4, 'Certificate & Authentication', 'Certificate issuance and authentication', 'D', 12, 1);

-- Insert default queue settings
INSERT INTO system_settings (setting_key, setting_value) VALUES
('queue_algorithm', 'fifo'),
('max_queue_length', '100'),
('auto_assignment', '1'),
('avg_service_time', '5')
ON DUPLICATE KEY UPDATE setting_value = setting_value;

-- Insert default routing rules for each service
INSERT INTO service_routing_rules (service_id, priority, teller_assignments, is_active) VALUES
(1, 'normal', NULL, 1),
(2, 'normal', NULL, 1),
(3, 'normal', NULL, 1),
(4, 'normal', NULL, 1)
ON DUPLICATE KEY UPDATE is_active = is_active;

-- Add indexes for performance optimization
ALTER TABLE visitors
ADD INDEX IF NOT EXISTS idx_service_status_date (service_type, status, created_at),
ADD INDEX IF NOT EXISTS idx_queue_position (queue_position),
ADD INDEX IF NOT EXISTS idx_assigned_staff (assigned_staff_id);

-- Verify tables
SELECT 'Queue Engine Tables Created Successfully' AS status;
SELECT COUNT(*) as services_count FROM services;
SELECT COUNT(*) as routing_rules_count FROM service_routing_rules;
SELECT COUNT(*) as settings_count FROM system_settings WHERE setting_key IN ('queue_algorithm', 'max_queue_length', 'auto_assignment', 'avg_service_time');
