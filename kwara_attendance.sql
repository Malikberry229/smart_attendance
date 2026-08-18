CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    matric_number VARCHAR(50) UNIQUE NOT NULL,
    fullname VARCHAR(100),
    level VARCHAR(20),
    face_encoding TEXT, -- Stores the path to the image
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE attendance_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(50),
    matric_number VARCHAR(50),
    timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
    method VARCHAR(20)
);

-- Insert a test student (Make sure you actually put a photo named 'test.jpg' in uploads folder!)
INSERT INTO students (matric_number, fullname, level, face_encoding) 
VALUES ('TEST/001', 'Test Student', 'HND 2', 'uploads/test.jpg');