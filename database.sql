-- ESTI College Grading Management System
-- Database Setup

CREATE DATABASE IF NOT EXISTS esti_cgms;
USE esti_cgms;

-- Admin Table
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Departments Table
CREATE TABLE IF NOT EXISTS departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dept_code VARCHAR(20) NOT NULL UNIQUE,
    dept_name VARCHAR(100) NOT NULL,
    chairperson VARCHAR(100),
    status ENUM('Active','Inactive') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Faculty Table
CREATE TABLE IF NOT EXISTS faculty (
    id INT AUTO_INCREMENT PRIMARY KEY,
    faculty_id VARCHAR(10) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    department_id INT,
    position VARCHAR(50),
    email VARCHAR(100),
    status ENUM('Active','Inactive') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
);

-- Subjects Table
CREATE TABLE IF NOT EXISTS subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subject_code VARCHAR(20) NOT NULL UNIQUE,
    subject_desc VARCHAR(150) NOT NULL,
    units INT DEFAULT 3,
    type ENUM('Major','Minor','GE','PE','Elective') DEFAULT 'Major',
    status ENUM('Active','Inactive') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Students Table
CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(20) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    course VARCHAR(20),
    year_level VARCHAR(20),
    email VARCHAR(100),
    status ENUM('Active','Inactive') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Classes Table
CREATE TABLE IF NOT EXISTS classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_name VARCHAR(20) NOT NULL,
    section VARCHAR(10) NOT NULL,
    course VARCHAR(20),
    year_level VARCHAR(20),
    adviser_id INT,
    status ENUM('Active','Inactive') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (adviser_id) REFERENCES faculty(id) ON DELETE SET NULL
);

-- Grades Table
CREATE TABLE IF NOT EXISTS grades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT,
    subject_id INT,
    class_id INT,
    grade DECIMAL(5,2),
    remarks VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
);

-- Activity Log
CREATE TABLE IF NOT EXISTS activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    action VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Default Admin
INSERT INTO admins (username, password, full_name) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator');
-- Default password: 'password'

-- Sample Departments
INSERT INTO departments (dept_code, dept_name, chairperson, status) VALUES
('BSIT', 'Bachelor of Science in Information Technology', 'Prof. Alvin Santos', 'Active'),
('BSA', 'Bachelor of Science in Accountancy', 'Prof. Rochelle Tan', 'Active'),
('BEED', 'Bachelor of Elementary Education', 'Prof. Liza Hernandez', 'Active'),
('BSHM', 'Bachelor of Science in Hospitality Management', 'Prof. Mark Dionisio', 'Active'),
('BSCRIM', 'Bachelor of Science in Criminology', 'Prof. Michael Ramos', 'Active'),
('BSBA', 'Bachelor of Science in Business Administration', 'Prof. Carlo Reyes', 'Active');

-- Sample Faculty
INSERT INTO faculty (faculty_id, full_name, department_id, position, status) VALUES
('F0001', 'John Michael Cruz', 1, 'Instructor', 'Active'),
('F0002', 'Mary Ann Dela Torre', 1, 'Instructor', 'Active'),
('F0003', 'Alvin Santos', 1, 'Assistant Professor', 'Active'),
('F0004', 'Rochelle Tan', 2, 'Assistant Professor', 'Active'),
('F0005', 'Liza Hernandez', 3, 'Assistant Professor', 'Active'),
('F0006', 'Carlo Reyes', 2, 'Instructor', 'Active'),
('F0007', 'Grace Padilla', 3, 'Instructor', 'Active');

-- Sample Subjects
INSERT INTO subjects (subject_code, subject_desc, units, type, status) VALUES
('IT201', 'Data Structures and Algorithms', 3, 'Major', 'Active'),
('IT202', 'Database Management Systems', 3, 'Major', 'Active'),
('IT203', 'Web Systems and Technologies', 3, 'Major', 'Active'),
('IT204', 'Information Assurance and Security', 3, 'Major', 'Active'),
('GE202', 'Purposive Communication', 3, 'GE', 'Active'),
('PE204', 'Physical Fitness and Health', 2, 'PE', 'Active'),
('MATH201', 'Discrete Mathematics', 3, 'Major', 'Active'),
('IT205', 'Object-Oriented Programming', 3, 'Major', 'Active');

-- Sample Students
INSERT INTO students (student_id, full_name, course, year_level, status) VALUES
('20241001', 'Dela Cruz, Juan', 'BSIT', '2nd Year', 'Active'),
('20241002', 'Reyes, Maria', 'BSA', '1st Year', 'Active'),
('20241003', 'Santos, Ana', 'BEED', '3rd Year', 'Active'),
('20241004', 'Garcia, Paolo', 'BSIT', '2nd Year', 'Inactive'),
('20241005', 'Lopez, Kyle', 'BSA', '1st Year', 'Active'),
('20241006', 'Cruz, Danielle', 'BSIT', '2nd Year', 'Active'),
('20241007', 'Villanueva, James', 'BSA', '3rd Year', 'Active'),
('20241008', 'Torres, Andrea', 'BEED', '1st Year', 'Active');

-- Sample Classes
INSERT INTO classes (class_name, section, course, year_level, adviser_id, status) VALUES
('BSIT', '2A', 'BSIT', '2nd Year', 1, 'Active'),
('BSIT', '2B', 'BSIT', '2nd Year', 2, 'Active'),
('BSA', '1A', 'BSA', '1st Year', 6, 'Active'),
('BEED', '3A', 'BEED', '3rd Year', 5, 'Active'),
('BSIT', '3A', 'BSIT', '3rd Year', 3, 'Active'),
('BSA', '2A', 'BSA', '2nd Year', 4, 'Active'),
('BEED', '1A', 'BEED', '1st Year', 7, 'Active');

-- Sample Activity Log
INSERT INTO activity_log (action) VALUES
('New student registered: Juan Dela Cruz (20241001)'),
('Grades posted for BSIT 2A - Data Structures and Algorithms'),
('New subject added: Purposive Communication (GE202)'),
('Faculty account created: Prof. John Michael Cruz');
