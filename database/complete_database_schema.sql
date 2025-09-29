-- =============================================
-- PRC QUEUE MANAGEMENT SYSTEM - COMPLETE DATABASE SCHEMA
-- Version: 1.0
-- Created: 2025-09-28
-- Purpose: Single import file for complete system setup
-- =============================================

-- Drop database if exists and create fresh
DROP DATABASE IF EXISTS queue_management_system;
CREATE DATABASE queue_management_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE queue_management_system;

-- =============================================
-- 1. SERVICE TYPES TABLE
-- =============================================
CREATE TABLE service_types (
    service_id INT PRIMARY KEY AUTO_INCREMENT,
    service_name VARCHAR(100) NOT NULL,
    service_code VARCHAR(20) NOT NULL UNIQUE,
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert PRC-specific services
INSERT INTO service_types (service_name, service_code, description) VALUES
('Application for Examination', 'examination', 'Processing professional examination applications and related services'),
('License Renewal', 'renewal', 'Professional license renewal and update services'),
('Initial Registration', 'registration', 'Initial registration of new professionals and certification'),
('Certificate & Authentication', 'certificate', 'Document certification, authentication, and verification services');

-- =============================================
-- 2. USER ROLES TABLE
-- =============================================
CREATE TABLE user_roles (
    role_id INT PRIMARY KEY AUTO_INCREMENT,
    role_name VARCHAR(50) NOT NULL UNIQUE,
    role_description TEXT,
    permissions JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert PRC staff roles
INSERT INTO user_roles (role_name, role_description, permissions) VALUES
('Administrator', 'Full system access and management',
 '{"dashboard": true, "user_management": true, "queue_management": true, "tickets": true, "reports": true, "system_settings": true, "display_settings": true}'),

('Staff_A', 'Application for Examination specialist',
 '{"dashboard": true, "queue_management": true, "tickets": true, "reports": true, "service": "examination"}'),

('Staff_B', 'License Renewal specialist',
 '{"dashboard": true, "queue_management": true, "tickets": true, "reports": true, "service": "renewal"}'),

('Staff_C', 'Initial Registration specialist',
 '{"dashboard": true, "queue_management": true, "tickets": true, "reports": true, "service": "registration"}'),

('Staff_D', 'Certificate & Authentication specialist',
 '{"dashboard": true, "queue_management": true, "tickets": true, "reports": true, "service": "certificate"}');

-- =============================================
-- 3. USERS TABLE
-- =============================================
CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role_id INT NOT NULL,

    -- Personal Information
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    phone VARCHAR(20),

    -- System Status
    status ENUM('active', 'inactive', 'suspended', 'break') DEFAULT 'active',
    last_login TIMESTAMP NULL,
    login_attempts INT DEFAULT 0,
    locked_until TIMESTAMP NULL,

    -- Audit Fields
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    -- Foreign Keys
    FOREIGN KEY (role_id) REFERENCES user_roles(role_id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL,

    -- Indexes
    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_status (status),
    INDEX idx_role (role_id)
);

-- =============================================
-- 4. TELLER STATIONS TABLE
-- =============================================
CREATE TABLE teller_stations (
    station_id INT PRIMARY KEY AUTO_INCREMENT,
    station_number VARCHAR(10) NOT NULL UNIQUE,
    station_name VARCHAR(100),
    location VARCHAR(100),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert PRC service stations
INSERT INTO teller_stations (station_number, station_name, location) VALUES
('Station_A', 'Application for Examination Counter', 'Main Service Area'),
('Station_B', 'License Renewal Counter', 'Main Service Area'),
('Station_C', 'Initial Registration Counter', 'Main Service Area'),
('Station_D', 'Certificate & Authentication Counter', 'Main Service Area');

-- =============================================
-- 5. STAFF PROFILES TABLE
-- =============================================
CREATE TABLE staff_profiles (
    profile_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL UNIQUE,
    employee_id VARCHAR(20) UNIQUE,

    -- Station Assignment
    assigned_station_id INT NULL,

    -- Employment Information
    hire_date DATE,
    supervisor_id INT NULL,

    -- Performance Tracking
    total_customers_served INT DEFAULT 0,
    average_service_time DECIMAL(5,2) DEFAULT 0.00,

    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    -- Foreign Keys
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_station_id) REFERENCES teller_stations(station_id) ON DELETE SET NULL,
    FOREIGN KEY (supervisor_id) REFERENCES users(user_id) ON DELETE SET NULL
);

-- =============================================
-- 6. STAFF SERVICES TABLE (Many-to-Many)
-- =============================================
CREATE TABLE staff_services (
    staff_service_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    service_id INT NOT NULL,
    assigned_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    -- Foreign Keys
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES service_types(service_id) ON DELETE CASCADE,

    -- Unique Constraint
    UNIQUE KEY unique_staff_service (user_id, service_id)
);

-- =============================================
-- 7. VISITORS/QUEUE TABLE
-- =============================================
CREATE TABLE visitors (
    id INT PRIMARY KEY AUTO_INCREMENT,
    ticket_number VARCHAR(10) NOT NULL UNIQUE,

    -- Visitor Information
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    address TEXT,
    profession VARCHAR(100) NOT NULL,
    company VARCHAR(255),

    -- Service Information
    service_type ENUM('examination', 'renewal', 'registration', 'certificate') NOT NULL,
    service_name VARCHAR(255) NOT NULL,

    -- Queue Management
    status ENUM('waiting', 'serving', 'completed', 'cancelled') DEFAULT 'waiting',
    queue_position INT NOT NULL,
    estimated_wait_time INT DEFAULT 0, -- in minutes

    -- Staff Assignment
    assigned_staff_id INT NULL,

    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    served_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,

    -- Foreign Keys
    FOREIGN KEY (assigned_staff_id) REFERENCES users(user_id) ON DELETE SET NULL,

    -- Indexes
    INDEX idx_service_type (service_type),
    INDEX idx_status (status),
    INDEX idx_email_phone (email, phone),
    INDEX idx_ticket_number (ticket_number),
    INDEX idx_created_date (created_at),
    INDEX idx_queue_position (queue_position, service_type)
);

-- =============================================
-- 8. DAILY TICKET COUNTERS TABLE
-- =============================================
CREATE TABLE daily_ticket_counters (
    id INT PRIMARY KEY AUTO_INCREMENT,
    service_type VARCHAR(20) NOT NULL,
    counter_date DATE NOT NULL,
    last_number INT DEFAULT 0,

    -- Unique Constraint
    UNIQUE KEY unique_service_date (service_type, counter_date),

    -- Index
    INDEX idx_date (counter_date)
);

-- =============================================
-- 9. USER SESSIONS TABLE
-- =============================================
CREATE TABLE user_sessions (
    session_id VARCHAR(128) PRIMARY KEY,
    user_id INT NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,

    -- Foreign Key
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,

    -- Indexes
    INDEX idx_user_id (user_id),
    INDEX idx_expires (expires_at),
    INDEX idx_active (is_active)
);

-- =============================================
-- 10. USER ACTIVITY LOG TABLE
-- =============================================
CREATE TABLE user_activity_log (
    log_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NULL,
    action_type ENUM('login', 'logout', 'failed_login', 'password_change', 'profile_update', 'role_change', 'queue_action') NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    details JSON,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    -- Foreign Key
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL,

    -- Indexes
    INDEX idx_user_id (user_id),
    INDEX idx_action_type (action_type),
    INDEX idx_timestamp (timestamp)
);

-- =============================================
-- 11. INSERT SAMPLE USERS AND STAFF
-- =============================================

-- Create PRC staff accounts
-- Password for all accounts: "prc2024"
-- NOTE: Run fix_passwords.php after import to generate proper password hashes
INSERT INTO users (username, email, password_hash, role_id, first_name, last_name, phone, status) VALUES
-- Administrator
('admin', 'admin@prc.gov.ph', 'TEMP_HASH_TO_BE_UPDATED', 1, 'System', 'Administrator', '+63-2-8729-8372', 'active'),

-- Staff A - Application for Examination
('staff_a', 'staff.examination@prc.gov.ph', 'TEMP_HASH_TO_BE_UPDATED', 2, 'Maria', 'Santos', '+63-2-8729-8373', 'active'),

-- Staff B - License Renewal
('staff_b', 'staff.renewal@prc.gov.ph', 'TEMP_HASH_TO_BE_UPDATED', 3, 'Juan', 'Dela Cruz', '+63-2-8729-8374', 'active'),

-- Staff C - Initial Registration
('staff_c', 'staff.registration@prc.gov.ph', 'TEMP_HASH_TO_BE_UPDATED', 4, 'Ana', 'Reyes', '+63-2-8729-8375', 'active'),

-- Staff D - Certificate & Authentication
('staff_d', 'staff.certificate@prc.gov.ph', 'TEMP_HASH_TO_BE_UPDATED', 5, 'Pedro', 'Garcia', '+63-2-8729-8376', 'active');

-- Create staff profiles with station assignments
INSERT INTO staff_profiles (user_id, employee_id, assigned_station_id, hire_date) VALUES
(2, 'PRC-EXM-001', 1, '2024-01-15'), -- Staff A - Examination
(3, 'PRC-RNW-001', 2, '2024-01-15'), -- Staff B - Renewal
(4, 'PRC-REG-001', 3, '2024-01-15'), -- Staff C - Registration
(5, 'PRC-CRT-001', 4, '2024-01-15'); -- Staff D - Certificate

-- Assign service specializations (each staff handles their specific service)
INSERT INTO staff_services (user_id, service_id) VALUES
(2, 1), -- Staff A: Application for Examination
(3, 2), -- Staff B: License Renewal
(4, 3), -- Staff C: Initial Registration
(5, 4); -- Staff D: Certificate & Authentication

-- Initialize daily ticket counters for current date
INSERT INTO daily_ticket_counters (service_type, counter_date, last_number) VALUES
('examination', CURDATE(), 0),
('renewal', CURDATE(), 0),
('registration', CURDATE(), 0),
('certificate', CURDATE(), 0);

-- =============================================
-- 12. CREATE USEFUL VIEWS
-- =============================================

-- Complete user information view
CREATE VIEW v_users_complete AS
SELECT
    u.user_id,
    u.username,
    u.email,
    u.first_name,
    u.last_name,
    CONCAT(u.first_name, ' ', u.last_name) as full_name,
    u.phone,
    u.status,
    u.last_login,
    ur.role_name,
    ur.role_description,
    ur.permissions,
    sp.employee_id,
    ts.station_number,
    ts.station_name,
    GROUP_CONCAT(st.service_name ORDER BY st.service_name) as services,
    GROUP_CONCAT(st.service_code ORDER BY st.service_code) as service_codes
FROM users u
JOIN user_roles ur ON u.role_id = ur.role_id
LEFT JOIN staff_profiles sp ON u.user_id = sp.user_id
LEFT JOIN teller_stations ts ON sp.assigned_station_id = ts.station_id
LEFT JOIN staff_services ss ON u.user_id = ss.user_id
LEFT JOIN service_types st ON ss.service_id = st.service_id
GROUP BY u.user_id;

-- Active staff view for queue management
CREATE VIEW v_active_staff AS
SELECT
    u.user_id,
    u.username,
    CONCAT(u.first_name, ' ', u.last_name) as full_name,
    u.status,
    sp.employee_id,
    ts.station_number,
    ts.station_name,
    ur.role_name,
    st.service_name,
    st.service_code
FROM users u
JOIN user_roles ur ON u.role_id = ur.role_id
JOIN staff_profiles sp ON u.user_id = sp.user_id
LEFT JOIN teller_stations ts ON sp.assigned_station_id = ts.station_id
LEFT JOIN staff_services ss ON u.user_id = ss.user_id
LEFT JOIN service_types st ON ss.service_id = st.service_id
WHERE ur.role_name LIKE 'Staff_%'
  AND u.status = 'active'
ORDER BY ts.station_number;

-- Current queue status view
CREATE VIEW v_current_queue AS
SELECT
    v.id,
    v.ticket_number,
    v.full_name,
    v.service_type,
    v.service_name,
    v.status,
    v.queue_position,
    v.estimated_wait_time,
    v.created_at,
    v.served_at,
    u.first_name as staff_first_name,
    u.last_name as staff_last_name,
    ts.station_name
FROM visitors v
LEFT JOIN users u ON v.assigned_staff_id = u.user_id
LEFT JOIN staff_profiles sp ON u.user_id = sp.user_id
LEFT JOIN teller_stations ts ON sp.assigned_station_id = ts.station_id
WHERE DATE(v.created_at) = CURDATE()
ORDER BY v.service_type, v.queue_position;

-- =============================================
-- 13. CREATE STORED PROCEDURES
-- =============================================

DELIMITER //

-- Procedure to generate next ticket number
CREATE PROCEDURE GetNextTicketNumber(
    IN p_service_type VARCHAR(20),
    OUT p_ticket_number VARCHAR(10)
)
BEGIN
    DECLARE next_number INT DEFAULT 1;
    DECLARE service_prefix VARCHAR(1);

    -- Get service prefix
    CASE p_service_type
        WHEN 'examination' THEN SET service_prefix = 'E';
        WHEN 'renewal' THEN SET service_prefix = 'R';
        WHEN 'registration' THEN SET service_prefix = 'N';
        WHEN 'certificate' THEN SET service_prefix = 'C';
        ELSE SET service_prefix = 'X';
    END CASE;

    -- Get and update counter
    INSERT INTO daily_ticket_counters (service_type, counter_date, last_number)
    VALUES (p_service_type, CURDATE(), 1)
    ON DUPLICATE KEY UPDATE last_number = last_number + 1;

    -- Get the current number
    SELECT last_number INTO next_number
    FROM daily_ticket_counters
    WHERE service_type = p_service_type AND counter_date = CURDATE();

    -- Format ticket number
    SET p_ticket_number = CONCAT(service_prefix, LPAD(next_number, 3, '0'));
END //

-- Procedure to calculate queue position
CREATE PROCEDURE GetQueuePosition(
    IN p_service_type VARCHAR(20),
    OUT p_position INT
)
BEGIN
    SELECT COALESCE(MAX(queue_position), 0) + 1 INTO p_position
    FROM visitors
    WHERE service_type = p_service_type
      AND DATE(created_at) = CURDATE()
      AND status IN ('waiting', 'serving');
END //

-- Procedure to estimate wait time
CREATE PROCEDURE EstimateWaitTime(
    IN p_service_type VARCHAR(20),
    IN p_queue_position INT,
    OUT p_wait_time INT
)
BEGIN
    DECLARE avg_service_time DECIMAL(5,2) DEFAULT 15.00;

    -- Get average service time for the service type (placeholder)
    -- In real implementation, this would calculate based on historical data
    SET p_wait_time = (p_queue_position - 1) * avg_service_time;

    -- Minimum wait time of 5 minutes
    IF p_wait_time < 5 THEN
        SET p_wait_time = 5;
    END IF;
END //

DELIMITER ;

-- =============================================
-- 14. CREATE TRIGGERS
-- =============================================

DELIMITER //

-- Trigger to automatically set admin as creator for first user
CREATE TRIGGER before_user_insert
BEFORE INSERT ON users
FOR EACH ROW
BEGIN
    IF NEW.created_by IS NULL AND NEW.user_id > 1 THEN
        SET NEW.created_by = 1; -- Set admin as creator
    END IF;
END //

-- Trigger to log user changes
CREATE TRIGGER after_user_update
AFTER UPDATE ON users
FOR EACH ROW
BEGIN
    IF OLD.status != NEW.status THEN
        INSERT INTO user_activity_log (user_id, action_type, details)
        VALUES (NEW.user_id, 'profile_update',
                JSON_OBJECT('field', 'status', 'old_value', OLD.status, 'new_value', NEW.status));
    END IF;
END //

DELIMITER ;

-- =============================================
-- 15. SAMPLE DATA FOR TESTING (OPTIONAL)
-- =============================================

-- Insert some sample visitors for testing
INSERT INTO visitors (ticket_number, full_name, email, phone, address, profession, company, service_type, service_name, queue_position, estimated_wait_time) VALUES
('E001', 'John Doe', 'john.doe@email.com', '+63-912-345-6789', '123 Main St, Manila', 'Engineer', 'ABC Company', 'examination', 'Application for Examination', 1, 15),
('R001', 'Jane Smith', 'jane.smith@email.com', '+63-922-345-6789', '456 Oak Ave, Quezon City', 'Architect', 'XYZ Firm', 'renewal', 'License Renewal', 1, 10),
('N001', 'Bob Johnson', 'bob.johnson@email.com', '+63-932-345-6789', '789 Pine St, Makati', 'Doctor', 'City Hospital', 'registration', 'Initial Registration', 1, 20);

-- Update daily counters to match sample data
UPDATE daily_ticket_counters SET last_number = 1 WHERE service_type = 'examination' AND counter_date = CURDATE();
UPDATE daily_ticket_counters SET last_number = 1 WHERE service_type = 'renewal' AND counter_date = CURDATE();
UPDATE daily_ticket_counters SET last_number = 1 WHERE service_type = 'registration' AND counter_date = CURDATE();

-- =============================================
-- 16. SHOW SETUP SUMMARY
-- =============================================

SELECT '=== PRC QUEUE MANAGEMENT SYSTEM - DATABASE SETUP COMPLETE ===' as message;

SELECT
    'STAFF CREDENTIALS' as info,
    '' as username,
    '' as password,
    '' as role,
    '' as service
UNION ALL
SELECT '================================' as info, '' as username, '' as password, '' as role, '' as service
UNION ALL
SELECT 'Administrator' as info, 'admin' as username, 'prc2024' as password, 'Full Access' as role, 'All Services' as service
UNION ALL
SELECT 'Staff A' as info, 'staff_a' as username, 'prc2024' as password, 'Examination' as role, 'Application for Examination' as service
UNION ALL
SELECT 'Staff B' as info, 'staff_b' as username, 'prc2024' as password, 'Renewal' as role, 'License Renewal' as service
UNION ALL
SELECT 'Staff C' as info, 'staff_c' as username, 'prc2024' as password, 'Registration' as role, 'Initial Registration' as service
UNION ALL
SELECT 'Staff D' as info, 'staff_d' as username, 'prc2024' as password, 'Certificate' as role, 'Certificate & Authentication' as service;

SELECT
    'DATABASE TABLES CREATED' as info,
    COUNT(*) as table_count
FROM information_schema.tables
WHERE table_schema = 'queue_management_system';

SELECT 'Setup completed successfully! You can now import this file into MySQL.' as final_message;

SELECT '⚠️  IMPORTANT: After importing, run fix_passwords.php to set proper password hashes!' as password_notice;