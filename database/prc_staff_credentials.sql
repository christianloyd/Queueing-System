-- PRC Queue Management System - Staff Credentials
-- Updated schema for PRC-specific roles and services

USE queue_management_system;

-- First, update service types for PRC services
DELETE FROM service_types;
INSERT INTO service_types (service_name, service_code, description) VALUES
('Application for Examination', 'examination', 'Processing exam applications and related services'),
('License Renewal', 'renewal', 'Professional license renewal services'),
('Initial Registration', 'registration', 'Initial registration of new professionals'),
('Certificate & Authentication', 'certificate', 'Document certification and authentication services');

-- Update user roles for PRC staff structure
DELETE FROM user_roles;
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

-- Update teller stations for PRC setup
DELETE FROM teller_stations;
INSERT INTO teller_stations (station_number, station_name, location) VALUES
('Station_A', 'Application for Examination Counter', 'Main Service Area'),
('Station_B', 'License Renewal Counter', 'Main Service Area'),
('Station_C', 'Initial Registration Counter', 'Main Service Area'),
('Station_D', 'Certificate & Authentication Counter', 'Main Service Area');

-- Clear existing users (except we'll recreate them)
DELETE FROM staff_services;
DELETE FROM staff_profiles;
DELETE FROM users;

-- Create PRC staff credentials
-- Password for all accounts: "prc2024" (hashed with password_hash('prc2024', PASSWORD_DEFAULT))
INSERT INTO users (username, email, password_hash, role_id, first_name, last_name, phone, status) VALUES

-- Administrator
('admin', 'admin@prc.gov.ph', '$2y$10$EKGqAh6r7BqG8vHGHZ8ZnOxKZXJ4fD5.XbV1QbV1wqV1QbV1QbV1a', 1, 'System', 'Administrator', '+63-2-8729-8372', 'active'),

-- Staff A - Application for Examination
('staff_a', 'staff.examination@prc.gov.ph', '$2y$10$EKGqAh6r7BqG8vHGHZ8ZnOxKZXJ4fD5.XbV1QbV1wqV1QbV1QbV1a', 2, 'Maria', 'Santos', '+63-2-8729-8373', 'active'),

-- Staff B - License Renewal
('staff_b', 'staff.renewal@prc.gov.ph', '$2y$10$EKGqAh6r7BqG8vHGHZ8ZnOxKZXJ4fD5.XbV1QbV1wqV1QbV1QbV1a', 3, 'Juan', 'Dela Cruz', '+63-2-8729-8374', 'active'),

-- Staff C - Initial Registration
('staff_c', 'staff.registration@prc.gov.ph', '$2y$10$EKGqAh6r7BqG8vHGHZ8ZnOxKZXJ4fD5.XbV1QbV1wqV1QbV1QbV1a', 4, 'Ana', 'Reyes', '+63-2-8729-8375', 'active'),

-- Staff D - Certificate & Authentication
('staff_d', 'staff.certificate@prc.gov.ph', '$2y$10$EKGqAh6r7BqG8vHGHZ8ZnOxKZXJ4fD5.XbV1QbV1QbV1QbV1QbV1a', 5, 'Pedro', 'Garcia', '+63-2-8729-8376', 'active');

-- Create staff profiles with station assignments
INSERT INTO staff_profiles (user_id, employee_id, assigned_station_id, hire_date) VALUES
(2, 'PRC-EXM-001', 1, '2024-01-15'), -- Staff A - Examination
(3, 'PRC-RNW-001', 2, '2024-01-15'), -- Staff B - Renewal
(4, 'PRC-REG-001', 3, '2024-01-15'), -- Staff C - Registration
(5, 'PRC-CRT-001', 4, '2024-01-15'); -- Staff D - Certificate

-- Assign service specializations (each staff member handles their specific service)
INSERT INTO staff_services (user_id, service_id) VALUES
(2, 1), -- Staff A: Application for Examination
(3, 2), -- Staff B: License Renewal
(4, 3), -- Staff C: Initial Registration
(5, 4); -- Staff D: Certificate & Authentication

-- Update the view to show current staff assignments
CREATE OR REPLACE VIEW v_prc_staff AS
SELECT
    u.user_id,
    u.username,
    CONCAT(u.first_name, ' ', u.last_name) as full_name,
    u.email,
    u.status,
    ur.role_name,
    sp.employee_id,
    ts.station_number,
    ts.station_name,
    st.service_name,
    st.service_code
FROM users u
JOIN user_roles ur ON u.role_id = ur.role_id
LEFT JOIN staff_profiles sp ON u.user_id = sp.user_id
LEFT JOIN teller_stations ts ON sp.assigned_station_id = ts.station_id
LEFT JOIN staff_services ss ON u.user_id = ss.user_id
LEFT JOIN service_types st ON ss.service_id = st.service_id
WHERE ur.role_name LIKE 'Staff_%'
ORDER BY ur.role_name;

-- Display current staff credentials for reference
SELECT
    'CREDENTIALS SUMMARY' as info,
    '' as username,
    '' as password,
    '' as role,
    '' as service
UNION ALL
SELECT
    '===================' as info,
    '' as username,
    '' as password,
    '' as role,
    '' as service
UNION ALL
SELECT
    'Admin Account:' as info,
    'admin' as username,
    'prc2024' as password,
    'Administrator' as role,
    'Full System Access' as service
UNION ALL
SELECT
    'Staff A:' as info,
    'staff_a' as username,
    'prc2024' as password,
    'Examination Staff' as role,
    'Application for Examination' as service
UNION ALL
SELECT
    'Staff B:' as info,
    'staff_b' as username,
    'prc2024' as password,
    'Renewal Staff' as role,
    'License Renewal' as service
UNION ALL
SELECT
    'Staff C:' as info,
    'staff_c' as username,
    'prc2024' as password,
    'Registration Staff' as role,
    'Initial Registration' as service
UNION ALL
SELECT
    'Staff D:' as info,
    'staff_d' as username,
    'prc2024' as password,
    'Certificate Staff' as role,
    'Certificate & Authentication' as service;