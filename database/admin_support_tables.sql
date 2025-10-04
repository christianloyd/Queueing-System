-- Admin Support Tables
-- Additional tables needed for admin functionality

-- Displays Table
CREATE TABLE IF NOT EXISTS displays (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    location VARCHAR(255),
    type ENUM('main', 'waiting_area', 'counter') DEFAULT 'main',
    status ENUM('online', 'offline') DEFAULT 'online',
    last_active TIMESTAMP NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reports Table
CREATE TABLE IF NOT EXISTS reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    type ENUM('daily_summary', 'weekly_performance', 'monthly_analytics', 'service_breakdown', 'staff_performance', 'customer_satisfaction') NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    format ENUM('pdf', 'excel', 'csv') DEFAULT 'pdf',
    file_path VARCHAR(500),
    created_by INT,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_type (type),
    INDEX idx_created_by (created_by),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Integrations Table
CREATE TABLE IF NOT EXISTS integrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    type ENUM('sms', 'email', 'analytics', 'api') DEFAULT 'api',
    config JSON,
    is_active TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_is_active (is_active),
    INDEX idx_type (type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add transferred column to visitors table if not exists
ALTER TABLE visitors
ADD COLUMN IF NOT EXISTS transferred TINYINT(1) DEFAULT 0 COMMENT 'Was this ticket transferred';

-- Insert default integrations
INSERT INTO integrations (name, description, type, is_active) VALUES
('SMS Gateway', 'Send SMS notifications to customers', 'sms', 0),
('Email Service', 'Send email notifications and reports', 'email', 0),
('Analytics Dashboard', 'Connect to external analytics platform', 'analytics', 0)
ON DUPLICATE KEY UPDATE name = name;

-- Insert default display settings
INSERT INTO system_settings (setting_key, setting_value) VALUES
('display_theme', 'modern_blue'),
('display_font_size', 'medium'),
('display_welcome_message', 'Welcome to our service center. Please take a number and wait for your turn.'),
('display_enable_audio', '1'),
('display_show_wait_time', '1')
ON DUPLICATE KEY UPDATE setting_value = setting_value;

-- Insert default visitor form settings
INSERT INTO system_settings (setting_key, setting_value) VALUES
('require_name', '1'),
('require_phone', '1'),
('require_email', '0'),
('require_id', '0'),
('require_purpose', '0'),
('language', 'en'),
('timezone', 'Asia/Manila'),
('date_format', 'm/d/Y'),
('enable_sms', '0'),
('auto_backup', '1')
ON DUPLICATE KEY UPDATE setting_value = setting_value;

-- Verify tables
SELECT 'Admin Support Tables Created Successfully' AS status;
SELECT COUNT(*) as displays_count FROM displays;
SELECT COUNT(*) as reports_count FROM reports;
SELECT COUNT(*) as integrations_count FROM integrations;
