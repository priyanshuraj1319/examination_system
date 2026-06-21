-- ============================================
-- ONLINE EXAMINATION SYSTEM - DATABASE
-- ============================================
-- Import this file in phpMyAdmin (XAMPP)
-- ============================================

CREATE DATABASE IF NOT EXISTS online_exam_system;
USE online_exam_system;

-- ============================================
-- 1. ADMINS TABLE
-- ============================================
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- 2. STUDENTS TABLE
-- ============================================
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    roll_number VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- 3. SUBJECTS TABLE
-- ============================================
CREATE TABLE subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subject_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- 4. QUESTIONS TABLE
-- ============================================
CREATE TABLE questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subject_id INT NOT NULL,
    question_text TEXT NOT NULL,
    option_a VARCHAR(255) NOT NULL,
    option_b VARCHAR(255) NOT NULL,
    option_c VARCHAR(255) NOT NULL,
    option_d VARCHAR(255) NOT NULL,
    correct_option ENUM('A','B','C','D') NOT NULL,
    marks INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
);

-- ============================================
-- 5. EXAMS TABLE
-- ============================================
CREATE TABLE exams (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    subject_id INT NOT NULL,
    duration_minutes INT NOT NULL,
    total_marks INT NOT NULL,
    pass_marks INT NOT NULL,
    start_datetime DATETIME NOT NULL,
    status ENUM('upcoming','active','ended') DEFAULT 'upcoming',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
);

-- ============================================
-- 6. EXAM_QUESTIONS TABLE (which questions belong to which exam)
-- ============================================
CREATE TABLE exam_questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id INT NOT NULL,
    question_id INT NOT NULL,
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
    FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
);

-- ============================================
-- 7. RESULTS TABLE
-- ============================================
CREATE TABLE results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    exam_id INT NOT NULL,
    marks_obtained INT NOT NULL,
    total_marks INT NOT NULL,
    correct_count INT DEFAULT 0,
    wrong_count INT DEFAULT 0,
    skipped_count INT DEFAULT 0,
    time_taken INT DEFAULT 0,
    status ENUM('pass','fail') NOT NULL,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
);

-- ============================================
-- 8. STUDENT_ANSWERS TABLE (per-question answer log)
-- ============================================
CREATE TABLE student_answers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    result_id INT NOT NULL,
    question_id INT NOT NULL,
    selected_option ENUM('A','B','C','D','None') DEFAULT 'None',
    is_correct TINYINT(1) DEFAULT 0,
    FOREIGN KEY (result_id) REFERENCES results(id) ON DELETE CASCADE,
    FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
);

-- ============================================
-- SAMPLE DATA
-- ============================================

-- Sample Admin (password: admin123 - we'll hash this properly in PHP code)
INSERT INTO admins (name, email, password) VALUES
('Admin User', 'admin@examportal.com', '$2y$10$92IXUNpkjO0rOQ5byMi.YeYqDqJP9KdLqQbV.5G.0AcQGmFOnQfTm');

-- Sample Subjects
INSERT INTO subjects (subject_name) VALUES
('Mathematics'),
('Physics'),
('Computer Science');

-- Sample Student (password: student123 - hashed)
INSERT INTO students (name, roll_number, email, password) VALUES
('Priyanshu Kumar', '2021CS0042', 'priyanshu@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.YeYqDqJP9KdLqQbV.5G.0AcQGmFOnQfTm');

-- Sample Questions (Mathematics - subject_id = 1)
INSERT INTO questions (subject_id, question_text, option_a, option_b, option_c, option_d, correct_option, marks) VALUES
(1, 'What is the value of integral of x^2 dx from 0 to 3?', '6', '9', '12', '27', 'B', 5),
(1, 'What is the derivative of sin(x)?', 'cos(x)', '-cos(x)', 'tan(x)', '-sin(x)', 'A', 5),
(1, 'Solve: 5x + 3 = 18', 'x=2', 'x=3', 'x=4', 'x=5', 'B', 5);

-- Sample Exam (Mathematics, subject_id = 1)
INSERT INTO exams (title, subject_id, duration_minutes, total_marks, pass_marks, start_datetime, status) VALUES
('Mid Term Examination', 1, 60, 15, 6, '2026-06-20 14:00:00', 'upcoming');

-- Link questions to the exam
INSERT INTO exam_questions (exam_id, question_id) VALUES
(1, 1),
(1, 2),
(1, 3);

-- ============================================
-- DONE! Database structure ready.
-- ============================================
