-- Drop existing database if exists
DROP DATABASE IF EXISTS eduschedule_db;

-- Create new database
CREATE DATABASE eduschedule_db;
USE eduschedule_db;

-- Create admins table
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default admin (username: admin, password: admin123)
INSERT INTO admins (username, password_hash)
VALUES (
    'admin', 
    -- Password: admin123
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'
);

-- Create teachers table
CREATE TABLE teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert a test teacher (password: 123)
INSERT INTO teachers (first_name, last_name, email, password_hash)
VALUES (
    'Teacher', 
    'One', 
    'teacher@test.com', 
    -- Password: 123
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'
);

-- Create sessions table
CREATE TABLE sessions (
    id VARCHAR(255) PRIMARY KEY,
    user_id INT NOT NULL,
    user_type ENUM('teacher', 'admin') NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES teachers(id) ON DELETE CASCADE
);

-- Create index for better performance
CREATE INDEX idx_teacher_email ON teachers(email);
CREATE INDEX idx_session_user ON sessions(user_id, user_type);
