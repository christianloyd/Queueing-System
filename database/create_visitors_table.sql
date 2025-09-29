-- Create visitors table for queue management system
CREATE TABLE IF NOT EXISTS visitors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_number VARCHAR(10) NOT NULL UNIQUE,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    address TEXT,
    profession VARCHAR(100) NOT NULL,
    company VARCHAR(255),
    service_type ENUM('examination', 'renewal', 'registration', 'certificate') NOT NULL,
    service_name VARCHAR(255) NOT NULL,
    status ENUM('waiting', 'serving', 'completed', 'cancelled') DEFAULT 'waiting',
    queue_position INT NOT NULL,
    estimated_wait_time INT DEFAULT 0, -- in minutes
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    served_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    INDEX idx_date_service (service_type),
    INDEX idx_status (status),
    INDEX idx_email_phone (email, phone)
);

-- Create a table to track daily ticket counters
CREATE TABLE IF NOT EXISTS daily_ticket_counters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_type VARCHAR(20) NOT NULL,
    counter_date DATE NOT NULL,
    last_number INT DEFAULT 0,
    UNIQUE KEY unique_service_date (service_type, counter_date)
);

-- Insert initial counters for current date
INSERT IGNORE INTO daily_ticket_counters (service_type, counter_date, last_number) 
VALUES 
    ('examination', CURDATE(), 0),
    ('renewal', CURDATE(), 0),
    ('registration', CURDATE(), 0),
    ('certificate', CURDATE(), 0);