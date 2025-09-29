-- Queue Management System Database Schema
-- Focus: User Management & Authentication
-- Created: 2025-09-27

-- Create Database
CREATE DATABASE IF NOT EXISTS queue_management_system;
USE queue_management_system;

-- =============================================
-- 1. USER ROLES & PERMISSIONS TABLES
-- =============================================

-- User Roles lookup table
CREATE TABLE user_roles (
    role_id INT PRIMARY KEY AUTO_INCREMENT,
    role_name VARCHAR(50) NOT NULL UNIQUE,
    role_description TEXT,
    permissions JSON, -- Store permissions as JSON for flexibility
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default roles
INSERT INTO user_roles (role_name, role_description, permissions) VALUES 
('Administrator', 'Full system access and management', 
 '{"dashboard": true, "user_management": true, "queue_management": true, "tickets": true, "reports": true, "system_settings": true, "display_settings": true}'),
('Manager', 'Supervisory access with reporting capabilities', 
 '{"dashboard": true, "user_management": false, "queue_management": true, "tickets": true, "reports": true, "system_settings": false, "display_settings": false}'),
('Staff_Member', 'Standard teller operations', 
 '{"dashboard": false, "user_management": false, "queue_management": false, "tickets": true, "reports": false, "system_settings": false, "display_settings": false}'),
('Queue_Operator', 'Queue and display system operations', 
 '{"dashboard": true, "user_management": false, "queue_management": true, "tickets": true, "reports": false, "system_settings": false, "display_settings": true}');

-- =============================================
-- 2. MAIN USERS TABLE
-- =============================================

CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL, -- For bcrypt/password_hash()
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
    created_by INT NULL, -- References users.user_id
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (role_id) REFERENCES user_roles(role_id),
    FOREIGN KEY (created_by) REFERENCES users(user_id)
);

-- =============================================
-- 3. TELLER/STATION MANAGEMENT
-- =============================================

-- Service Types (for staff specialization)
CREATE TABLE service_types (
    service_id INT PRIMARY KEY AUTO_INCREMENT,
    service_name VARCHAR(100) NOT NULL,
    service_code VARCHAR(10) NOT NULL UNIQUE, -- A, P, C (General, Premium, Customer Support)
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default services
INSERT INTO service_types (service_name, service_code, description) VALUES 
('General Service', 'A', 'Standard customer service operations'),
('Premium Service', 'P', 'Priority service for premium customers'),
('Customer Support', 'C', 'Technical support and complaint handling');

-- Teller Stations
CREATE TABLE teller_stations (
    station_id INT PRIMARY KEY AUTO_INCREMENT,
    station_number VARCHAR(10) NOT NULL UNIQUE, -- Station 1, Station 2, etc.
    station_name VARCHAR(100),
    location VARCHAR(100),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default stations
INSERT INTO teller_stations (station_number, station_name, location) VALUES 
('Station 1', 'Main Service Counter 1', 'Front Lobby'),
('Station 2', 'Main Service Counter 2', 'Front Lobby'),
('Station 3', 'Main Service Counter 3', 'Front Lobby'),
('Station 10', 'Customer Support Desk', 'Side Area');

-- Staff Profile (extends users for teller-specific info)
CREATE TABLE staff_profiles (
    profile_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL UNIQUE,
    employee_id VARCHAR(20) UNIQUE,
    
    -- Station Assignment
    assigned_station_id INT NULL,
    
    -- Service Specialization (many-to-many relationship)
    hire_date DATE,
    supervisor_id INT NULL, -- References users.user_id
    
    -- Performance tracking
    total_customers_served INT DEFAULT 0,
    average_service_time DECIMAL(5,2) DEFAULT 0.00, -- in minutes
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_station_id) REFERENCES teller_stations(station_id),
    FOREIGN KEY (supervisor_id) REFERENCES users(user_id)
);

-- Staff Service Specializations (many-to-many)
CREATE TABLE staff_services (
    staff_service_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    service_id INT NOT NULL,
    assigned_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES service_types(service_id),
    UNIQUE KEY unique_staff_service (user_id, service_id)
);

-- =============================================
-- 4. SESSION MANAGEMENT
-- =============================================

CREATE TABLE user_sessions (
    session_id VARCHAR(128) PRIMARY KEY,
    user_id INT NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- =============================================
-- 5. AUDIT LOG FOR SECURITY
-- =============================================

CREATE TABLE user_activity_log (
    log_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NULL,
    action_type ENUM('login', 'logout', 'failed_login', 'password_change', 'profile_update', 'role_change') NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    details JSON,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
);

-- =============================================
-- 6. INSERT SAMPLE DATA
-- =============================================

-- Create sample users (passwords should be hashed in real implementation)
INSERT INTO users (username, email, password_hash, role_id, first_name, last_name, phone, status) VALUES 
('admin', 'admin@prc.gov.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 'System', 'Administrator', '+63-XXX-XXXX', 'active'),
('manager', 'manager@prc.gov.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, 'Queue', 'Manager', '+63-XXX-XXXX', 'active'),
('alice.johnson', 'alice.johnson@prc.gov.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, 'Alice', 'Johnson', '+63-XXX-XXXX', 'active'),
('bob.wilson', 'bob.wilson@prc.gov.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, 'Bob', 'Wilson', '+63-XXX-XXXX', 'break'),
('carol.davis', 'carol.davis@prc.gov.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, 'Carol', 'Davis', '+63-XXX-XXXX', 'active'),
('operator', 'operator@prc.gov.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 4, 'Queue', 'Operator', '+63-XXX-XXXX', 'active');

-- Create staff profiles
INSERT INTO staff_profiles (user_id, employee_id, assigned_station_id, hire_date) VALUES 
(3, 'EMP001', 1, '2023-01-15'), -- Alice Johnson
(4, 'EMP002', 2, '2023-02-01'), -- Bob Wilson  
(5, 'EMP003', 4, '2023-03-01'); -- Carol Davis

-- Assign service specializations
INSERT INTO staff_services (user_id, service_id) VALUES 
(3, 1), (3, 2), -- Alice: General + Premium
(4, 1),        -- Bob: General only
(5, 3);        -- Carol: Customer Support only

-- =============================================
-- 7. USEFUL VIEWS FOR APPLICATION
-- =============================================

-- Complete user information view
CREATE VIEW v_users_complete AS
SELECT 
    u.user_id,
    u.username,
    u.email,
    u.first_name,
    u.last_name,
    u.phone,
    u.status,
    u.last_login,
    ur.role_name,
    ur.role_description,
    ur.permissions,
    sp.employee_id,
    ts.station_number,
    ts.station_name,
    GROUP_CONCAT(st.service_name ORDER BY st.service_name) as services
FROM users u
JOIN user_roles ur ON u.role_id = ur.role_id
LEFT JOIN staff_profiles sp ON u.user_id = sp.user_id
LEFT JOIN teller_stations ts ON sp.assigned_station_id = ts.station_id
LEFT JOIN staff_services ss ON u.user_id = ss.user_id
LEFT JOIN service_types st ON ss.service_id = st.service_id
GROUP BY u.user_id;

-- Active staff view for teller management
CREATE VIEW v_active_staff AS
SELECT 
    u.user_id,
    u.username,
    CONCAT(u.first_name, ' ', u.last_name) as full_name,
    u.status,
    sp.employee_id,
    ts.station_number,
    ur.role_name,
    GROUP_CONCAT(st.service_name ORDER BY st.service_name) as services
FROM users u
JOIN user_roles ur ON u.role_id = ur.role_id
JOIN staff_profiles sp ON u.user_id = sp.user_id
LEFT JOIN teller_stations ts ON sp.assigned_station_id = ts.station_id
LEFT JOIN staff_services ss ON u.user_id = ss.user_id
LEFT JOIN service_types st ON ss.service_id = st.service_id
WHERE ur.role_name IN ('Staff_Member', 'Manager')
GROUP BY u.user_id
ORDER BY ts.station_number;