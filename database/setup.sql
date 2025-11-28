-- School Event Calendar CMS Database Setup
-- Run this script to create the database and tables

CREATE DATABASE IF NOT EXISTS school_event_calendar;
USE school_event_calendar;

-- Create administrators table
CREATE TABLE IF NOT EXISTS administrators (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    is_active BOOLEAN DEFAULT TRUE
);

-- Create event categories table
CREATE TABLE IF NOT EXISTS event_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) UNIQUE NOT NULL,
    color VARCHAR(7) DEFAULT '#007bff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create events table
CREATE TABLE IF NOT EXISTS events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    event_date DATE NOT NULL,
    start_time TIME,
    end_time TIME,
    location VARCHAR(200),
    category_id INT,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (category_id) REFERENCES event_categories(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES administrators(id) ON DELETE CASCADE,
    INDEX idx_event_date (event_date),
    INDEX idx_category (category_id),
    INDEX idx_created_by (created_by)
);

-- Insert default event categories
INSERT INTO event_categories (name, color) VALUES
('Academic', '#007bff'),
('Sports', '#28a745'),
('Cultural', '#ffc107'),
('Meeting', '#dc3545'),
('Holiday', '#6f42c1'),
('Other', '#6c757d');

-- Insert default administrator (username: admin, password: admin123)
-- Password hash for 'admin123' using PHP password_hash()
INSERT INTO administrators (username, email, password_hash, full_name) VALUES
('admin', 'admin@school.edu', '$2y$10$Sm0VK2rVoVw2CrhMIhpEMe54ZpAqg9QZIbbky0CearNEt.2yTPxSq', 'System Administrator');

-- Create sessions table for session management
CREATE TABLE IF NOT EXISTS admin_sessions (
    id VARCHAR(128) PRIMARY KEY,
    admin_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP DEFAULT (CURRENT_TIMESTAMP + INTERVAL 24 HOUR),
    ip_address VARCHAR(45),
    user_agent TEXT,
    FOREIGN KEY (admin_id) REFERENCES administrators(id) ON DELETE CASCADE,
    INDEX idx_admin_id (admin_id),
    INDEX idx_expires (expires_at)
);

-- Sample events for testing
INSERT INTO events (title, description, event_date, start_time, end_time, location, category_id, created_by) VALUES
('Parent-Teacher Conference', 'Annual parent-teacher conference for all grades', '2025-08-15', '09:00:00', '17:00:00', 'Main Auditorium', 1, 1),
('Basketball Championship', 'Inter-school basketball championship finals', '2025-08-20', '14:00:00', '16:00:00', 'Sports Complex', 2, 1),
('Science Fair', 'Annual science fair exhibition by students', '2025-08-25', '10:00:00', '15:00:00', 'Science Building', 1, 1),
('Cultural Night', 'Annual cultural celebration with performances', '2025-09-01', '18:00:00', '21:00:00', 'Main Hall', 3, 1),
('Staff Meeting', 'Monthly staff meeting for all faculty', '2025-08-12', '15:00:00', '16:30:00', 'Conference Room', 4, 1);

