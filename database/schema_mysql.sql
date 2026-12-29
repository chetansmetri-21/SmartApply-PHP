-- SmartApply – Standalone MySQL / MariaDB Schema & Seed Script
-- Suitable for phpMyAdmin, InfinityFree, cPanel, Railway MySQL, or AWS RDS.
-- Note: includes/db.php also creates & seeds these tables automatically when DB_DRIVER=mysql.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS admins (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    username VARCHAR(80) NOT NULL UNIQUE,
    email VARCHAR(191) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(100) NOT NULL DEFAULT 'Admissions Administrator',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS courses (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(32) NOT NULL UNIQUE,
    course_name VARCHAR(191) NOT NULL UNIQUE,
    department VARCHAR(150) NOT NULL,
    category VARCHAR(80) NOT NULL,
    duration VARCHAR(80) NOT NULL,
    eligibility VARCHAR(255) NOT NULL,
    total_seats INT UNSIGNED NOT NULL DEFAULT 60,
    annual_fee VARCHAR(64) NOT NULL,
    description TEXT NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS students (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    application_id VARCHAR(32) NOT NULL UNIQUE,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(191) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    dob VARCHAR(16) NOT NULL,
    gender ENUM('Male', 'Female', 'Other') NOT NULL,
    address TEXT NOT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    pincode VARCHAR(12) NOT NULL,
    prev_school VARCHAR(200) NOT NULL,
    board_university VARCHAR(150) NOT NULL,
    passing_year INT NOT NULL,
    percentage DECIMAL(5,2) NOT NULL,
    course VARCHAR(191) NOT NULL,
    admission_mode ENUM('Regular', 'Lateral Entry', 'Scholarship Quota') NOT NULL DEFAULT 'Regular',
    password_hash VARCHAR(255) NOT NULL,
    status ENUM('Pending', 'Under Review', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
    admin_remarks VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_students_status (status),
    INDEX idx_students_course (course)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_messages (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(191) NOT NULL,
    subject VARCHAR(160) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_settings (
    setting_key VARCHAR(80) NOT NULL PRIMARY KEY,
    setting_value VARCHAR(255) NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Note: No default admin or student passwords are created in SQL.
-- Configure ADMIN_EMAIL + ADMIN_PASSWORD environment variables or complete /setup.php once.

INSERT IGNORE INTO courses (course_code, course_name, department, category, duration, eligibility, total_seats, annual_fee, description) VALUES
('BE-CSE', 'B.E. Computer Science & Engineering', 'Dept. of Computer Science', 'Computing & AI', '4 Years (8 Semesters)', '10+2 with Physics, Chemistry & Mathematics (Min 50%)', 120, '₹1,25,000 / year', 'Comprehensive foundation in algorithms, full-stack web engineering, operating systems, DBMS, cloud computing, and software architecture.'),
('BE-AIML', 'B.E. Artificial Intelligence & Machine Learning', 'Dept. of AI & Data Science', 'Computing & AI', '4 Years (8 Semesters)', '10+2 with PCM & Mathematics Proficiency (Min 55%)', 60, '₹1,35,000 / year', 'Specialized undergraduate program covering deep learning, natural language processing, computer vision, and statistical modeling.'),
('BE-ISE', 'B.E. Information Science & Engineering', 'Dept. of Information Science', 'Engineering', '4 Years (8 Semesters)', '10+2 with Physics, Chemistry & Mathematics (Min 50%)', 90, '₹1,20,000 / year', 'Focuses on enterprise information systems, cybersecurity, distributed networks, data engineering, and modern DevOps practices.'),
('BE-ECE', 'B.E. Electronics & Communication Engineering', 'Dept. of Electronics', 'Engineering', '4 Years (8 Semesters)', '10+2 with Physics, Chemistry & Mathematics (Min 50%)', 90, '₹1,15,000 / year', 'Blends embedded systems, VLSI design, IoT hardware prototyping, digital signal processing, and next-gen wireless networks.'),
('BCA-HONS', 'BCA (Hons.) Cloud & Web Technologies', 'School of Computer Applications', 'Computing & AI', '3 Years (6 Semesters)', '10+2 in any stream with Mathematics / CS (Min 45%)', 60, '₹85,000 / year', 'Industry-aligned undergraduate degree centered on web application development, database administration, and cloud platforms.'),
('BBA-BA', 'BBA Business Analytics & Management', 'School of Management', 'Management', '3 Years (6 Semesters)', '10+2 from a recognized board (Min 45%)', 60, '₹90,000 / year', 'Combines core management principles with business intelligence, financial modeling, and enterprise decision analytics.');

INSERT IGNORE INTO app_settings (setting_key, setting_value) VALUES ('courses_seeded', '1');
