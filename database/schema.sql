CREATE DATABASE student_portal;
USE student_portal;


CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(50) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('student','admin') DEFAULT 'student',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


CREATE TABLE password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL,
    token VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Student academic details
CREATE TABLE IF NOT EXISTS student_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    student_id VARCHAR(50) NOT NULL,
    course VARCHAR(100) NOT NULL,
    year_of_study INT NOT NULL,
    semester INT NOT NULL,
    academic_year VARCHAR(20) NOT NULL,
    status ENUM('active','suspended','graduated') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(student_id) ON DELETE CASCADE
);

-- Available units/courses
CREATE TABLE IF NOT EXISTS units (
    id INT AUTO_INCREMENT PRIMARY KEY,
    unit_code VARCHAR(20) UNIQUE NOT NULL,
    unit_name VARCHAR(150) NOT NULL,
    credit_hours INT NOT NULL,
    semester INT NOT NULL,
    year_level INT NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Student enrolled units (junction table)
CREATE TABLE IF NOT EXISTS student_units (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(50) NOT NULL,
    unit_id INT NOT NULL,
    semester INT NOT NULL,
    academic_year VARCHAR(20) NOT NULL,
    grade VARCHAR(5) DEFAULT NULL,
    status ENUM('enrolled','completed','failed','dropped') DEFAULT 'enrolled',
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(student_id) ON DELETE CASCADE,
    FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE CASCADE,
    UNIQUE KEY unique_enrollment (student_id, unit_id, semester, academic_year)
);

-- Chat messages (for future chatbot implementation)
CREATE TABLE IF NOT EXISTS chat_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    response TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Chatbot training data (optional - for storing Q&A pairs)
CREATE TABLE IF NOT EXISTS chatbot_training (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question TEXT NOT NULL,
    answer TEXT NOT NULL,
    category VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Sample data for testing
-- Insert sample units
INSERT INTO units (unit_code, unit_name, credit_hours, semester, year_level, description) VALUES
('CS101', 'Introduction to Programming', 4, 1, 1, 'Basic programming concepts using Python'),
('CS102', 'Data Structures', 4, 2, 1, 'Fundamental data structures and algorithms'),
('CS201', 'Database Systems', 3, 1, 2, 'Relational database design and SQL'),
('CS202', 'Web Development', 3, 2, 2, 'HTML, CSS, JavaScript and PHP'),
('MATH101', 'Calculus I', 3, 1, 1, 'Differential calculus'),
('MATH102', 'Linear Algebra', 3, 2, 1, 'Matrices, vectors and linear transformations');

-- Note: Admins will need to add student_details and student_units records
-- for students to see their information on the dashboard

-- Student Profile Schema
-- Add these tables to your existing database

-- Extended profile information
CREATE TABLE IF NOT EXISTS student_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    student_id VARCHAR(50) NOT NULL,
    profile_photo VARCHAR(255) DEFAULT 'default-avatar.png',
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(100),
    country VARCHAR(100) DEFAULT 'Kenya',
    date_of_birth DATE,
    gender ENUM('Male', 'Female', 'Other', 'Prefer not to say'),
    biography TEXT,
    interests TEXT,
    hobbies TEXT,
    academic_goals TEXT,
    career_aspirations TEXT,
    linkedin_url VARCHAR(255),
    github_url VARCHAR(255),
    twitter_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(student_id) ON DELETE CASCADE,
    UNIQUE KEY (user_id)
);

-- Emergency contacts
CREATE TABLE IF NOT EXISTS emergency_contacts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    contact_name VARCHAR(100) NOT NULL,
    relationship VARCHAR(50) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    alternative_phone VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    is_primary BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Create uploads directory structure
-- You'll need to manually create this folder:
-- C:\xampp\htdocs\college_portal\public\uploads\profiles\

-- Grade Prediction & Analytics Schema
-- Add these tables to your existing database

-- Grade scale configuration
CREATE TABLE IF NOT EXISTS grade_scale (
    id INT AUTO_INCREMENT PRIMARY KEY,
    grade VARCHAR(5) NOT NULL UNIQUE,
    min_score DECIMAL(5,2) NOT NULL,
    max_score DECIMAL(5,2) NOT NULL,
    grade_point DECIMAL(3,2) NOT NULL,
    description VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert standard grading scale
INSERT INTO grade_scale (grade, min_score, max_score, grade_point, description) VALUES
('A', 70.00, 100.00, 5.00, 'Excellent'),
('A-', 65.00, 69.99, 4.50, 'Very Good'),
('B+', 60.00, 64.99, 4.00, 'Good'),
('B', 55.00, 59.99, 3.50, 'Above Average'),
('B-', 50.00, 54.99, 3.00, 'Average'),
('C+', 45.00, 49.99, 2.50, 'Below Average'),
('C', 40.00, 44.99, 2.00, 'Pass'),
('D', 35.00, 39.99, 1.50, 'Marginal Pass'),
('E', 0.00, 34.99, 0.00, 'Fail');

-- Detailed assessment records (CATs, Assignments, Exams)
CREATE TABLE IF NOT EXISTS assessments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    unit_id INT NOT NULL,
    assessment_type ENUM('CAT', 'Assignment', 'Exam', 'Project') NOT NULL,
    assessment_name VARCHAR(100) NOT NULL,
    total_marks INT NOT NULL,
    weight_percentage DECIMAL(5,2) NOT NULL,
    assessment_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE CASCADE
);

-- Student assessment scores
CREATE TABLE IF NOT EXISTS student_assessments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(50) NOT NULL,
    assessment_id INT NOT NULL,
    score DECIMAL(5,2) NOT NULL,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    graded_at TIMESTAMP NULL,
    feedback TEXT,
    FOREIGN KEY (student_id) REFERENCES users(student_id) ON DELETE CASCADE,
    FOREIGN KEY (assessment_id) REFERENCES assessments(id) ON DELETE CASCADE,
    UNIQUE KEY unique_student_assessment (student_id, assessment_id)
);

-- Final unit grades (already exists in student_units, but we'll track more details)
ALTER TABLE student_units 
ADD COLUMN  final_score DECIMAL(5,2) DEFAULT NULL,
ADD COLUMN  grade_point DECIMAL(3,2) DEFAULT NULL,
ADD COLUMN  graded_at TIMESTAMP NULL;

-- Semester GPA records
CREATE TABLE IF NOT EXISTS semester_gpa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(50) NOT NULL,
    academic_year VARCHAR(20) NOT NULL,
    semester INT NOT NULL,
    gpa DECIMAL(3,2) NOT NULL,
    total_credits INT NOT NULL,
    calculated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(student_id) ON DELETE CASCADE,
    UNIQUE KEY unique_semester (student_id, academic_year, semester)
);

-- Cumulative GPA tracking
CREATE TABLE IF NOT EXISTS cumulative_gpa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(50) NOT NULL,
    cumulative_gpa DECIMAL(3,2) NOT NULL,
    total_credits INT NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(student_id) ON DELETE CASCADE,
    UNIQUE KEY (student_id)
);

-- Grade predictions (from ML model)
CREATE TABLE IF NOT EXISTS grade_predictions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(50) NOT NULL,
    unit_id INT NOT NULL,
    predicted_grade VARCHAR(5),
    predicted_score DECIMAL(5,2),
    confidence_level DECIMAL(5,2),
    risk_level ENUM('Low', 'Medium', 'High') DEFAULT 'Low',
    prediction_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_current BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (student_id) REFERENCES users(student_id) ON DELETE CASCADE,
    FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE CASCADE
);

-- Academic alerts/warnings
CREATE TABLE IF NOT EXISTS academic_alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(50) NOT NULL,
    alert_type ENUM('Low Performance', 'Failing Risk', 'Missing Assessment', 'GPA Warning', 'Improvement Needed') NOT NULL,
    severity ENUM('Info', 'Warning', 'Critical') DEFAULT 'Warning',
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    unit_id INT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(student_id) ON DELETE CASCADE,
    FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE SET NULL
);

-- Study recommendations (AI-generated)
CREATE TABLE IF NOT EXISTS study_recommendations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(50) NOT NULL,
    unit_id INT NULL,
    recommendation_type ENUM('Study Time', 'Resources', 'Tutoring', 'Practice', 'Revision') NOT NULL,
    recommendation TEXT NOT NULL,
    priority ENUM('Low', 'Medium', 'High') DEFAULT 'Medium',
    is_completed BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(student_id) ON DELETE CASCADE,
    FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE CASCADE
);

-- ============================================
-- SAMPLE DATA FOR TESTING
-- ============================================

-- Sample assessments for existing units
INSERT INTO assessments (unit_id, assessment_type, assessment_name, total_marks, weight_percentage, assessment_date) VALUES
-- CS101 assessments
(1, 'CAT', 'CAT 1', 30, 15.00, '2024-09-15'),
(1, 'CAT', 'CAT 2', 30, 15.00, '2024-10-20'),
(1, 'Assignment', 'Programming Assignment 1', 20, 10.00, '2024-09-30'),
(1, 'Exam', 'Final Exam', 100, 60.00, '2024-12-10'),

-- CS102 assessments
(2, 'CAT', 'CAT 1', 30, 15.00, '2024-09-18'),
(2, 'CAT', 'CAT 2', 30, 15.00, '2024-10-25'),
(2, 'Assignment', 'Data Structures Project', 30, 20.00, '2024-11-05'),
(2, 'Exam', 'Final Exam', 100, 50.00, '2024-12-12'),

-- CS201 assessments
(3, 'CAT', 'CAT 1', 30, 20.00, '2024-09-20'),
(3, 'Assignment', 'Database Design', 40, 20.00, '2024-10-15'),
(3, 'Exam', 'Final Exam', 100, 60.00, '2024-12-15'),

-- CS202 assessments
(4, 'CAT', 'CAT 1', 30, 15.00, '2024-09-22'),
(4, 'Assignment', 'Web Project', 50, 25.00, '2024-10-30'),
(4, 'Exam', 'Final Exam', 100, 60.00, '2024-12-18'),

-- MATH101 assessments
(5, 'CAT', 'CAT 1', 30, 20.00, '2024-09-16'),
(5, 'CAT', 'CAT 2', 30, 20.00, '2024-10-28'),
(5, 'Exam', 'Final Exam', 100, 60.00, '2024-12-08'),

-- MATH102 assessments
(6, 'CAT', 'CAT 1', 30, 20.00, '2024-09-19'),
(6, 'Assignment', 'Matrix Problems', 20, 10.00, '2024-10-10'),
(6, 'Exam', 'Final Exam', 100, 70.00, '2024-12-14');

-- Note: Sample student assessment scores will be added through PHP
-- to demonstrate the grade prediction system

-- Sample academic alerts
-- These will be generated automatically by the system based on performance