-- 1. Create Database (if it doesn't exist)
CREATE DATABASE IF NOT EXISTS smart_attendance;
USE smart_attendance;

-- 2. Create Users Table (For Admin & Lecturers)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fullname VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL, -- 255 chars to hold secure hash
    role ENUM('admin', 'lecturer') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Create Students Table (With Department & Level)
CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fullname VARCHAR(100) NOT NULL,
    matric_number VARCHAR(50) NOT NULL UNIQUE,
    department VARCHAR(100) NOT NULL,
    level VARCHAR(20) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 4. Create Attendance Table (Stores successful scans)
CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    matric_number VARCHAR(50) NOT NULL,
    course_code VARCHAR(50) NOT NULL,
    course_title VARCHAR(100) NOT NULL,
    date_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 5. Create Activity Logs Table (For System Monitoring)
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    action VARCHAR(50) NOT NULL,
    details VARCHAR(255),
    ip_address VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dept_name VARCHAR(100) NOT NULL UNIQUE
);

-- Insert some default Kwara Poly departments
INSERT IGNORE INTO departments (dept_name) VALUES 
('Computer Science'), 
('Electrical Engineering'), 
('Mass Communication'), 
('Science Lab Tech (SLT)'), 
('Accountancy');

ALTER TABLE attendance 
ADD COLUMN department VARCHAR(100) NOT NULL AFTER course_title;

-- 6. Insert Default Admin Account
-- Username: admin
-- Password: 123456
-- (The long string below is the secure hash for '123456')
INSERT IGNORE INTO users (id, fullname, username, password, role) 
VALUES (1, 'System Administrator', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');