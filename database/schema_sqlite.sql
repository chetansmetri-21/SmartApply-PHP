-- SmartApply – Standalone SQLite Schema & Seed Script
-- Automatically initialized by includes/db.php; kept here for reference/manual import.

PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS admins (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name TEXT NOT NULL,
    username TEXT NOT NULL UNIQUE,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'Admissions Administrator',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS courses (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    course_code TEXT NOT NULL UNIQUE,
    course_name TEXT NOT NULL UNIQUE,
    department TEXT NOT NULL,
    category TEXT NOT NULL,
    duration TEXT NOT NULL,
    eligibility TEXT NOT NULL,
    total_seats INTEGER NOT NULL DEFAULT 60,
    annual_fee TEXT NOT NULL,
    description TEXT NOT NULL,
    is_active INTEGER NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS students (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    application_id TEXT NOT NULL UNIQUE,
    full_name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    phone TEXT NOT NULL,
    dob TEXT NOT NULL,
    gender TEXT NOT NULL CHECK (gender IN ('Male', 'Female', 'Other')),
    address TEXT NOT NULL,
    city TEXT NOT NULL,
    state TEXT NOT NULL,
    pincode TEXT NOT NULL,
    prev_school TEXT NOT NULL,
    board_university TEXT NOT NULL,
    passing_year INTEGER NOT NULL,
    percentage REAL NOT NULL,
    course TEXT NOT NULL,
    admission_mode TEXT NOT NULL DEFAULT 'Regular'
        CHECK (admission_mode IN ('Regular', 'Lateral Entry', 'Scholarship Quota')),
    password_hash TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'Pending'
        CHECK (status IN ('Pending', 'Under Review', 'Approved', 'Rejected')),
    admin_remarks TEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_students_status ON students(status);
CREATE INDEX IF NOT EXISTS idx_students_course ON students(course);
CREATE UNIQUE INDEX IF NOT EXISTS idx_students_email_lower ON students(LOWER(email));

CREATE TABLE IF NOT EXISTS contact_messages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL,
    subject TEXT NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS app_settings (
    setting_key TEXT NOT NULL PRIMARY KEY,
    setting_value TEXT NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Note: No default admin or student passwords are created in SQL.
-- Configure ADMIN_EMAIL + ADMIN_PASSWORD environment variables or complete /setup.php once.

INSERT OR IGNORE INTO courses (course_code, course_name, department, category, duration, eligibility, total_seats, annual_fee, description) VALUES
('BE-CSE', 'B.E. Computer Science & Engineering', 'Dept. of Computer Science', 'Computing & AI', '4 Years (8 Semesters)', '10+2 with Physics, Chemistry & Mathematics (Min 50%)', 120, '₹1,25,000 / year', 'Comprehensive foundation in algorithms, full-stack web engineering, operating systems, DBMS, cloud computing, and software architecture.'),
('BE-AIML', 'B.E. Artificial Intelligence & Machine Learning', 'Dept. of AI & Data Science', 'Computing & AI', '4 Years (8 Semesters)', '10+2 with PCM & Mathematics Proficiency (Min 55%)', 60, '₹1,35,000 / year', 'Specialized undergraduate program covering deep learning, natural language processing, computer vision, and statistical modeling.'),
('BE-ISE', 'B.E. Information Science & Engineering', 'Dept. of Information Science', 'Engineering', '4 Years (8 Semesters)', '10+2 with Physics, Chemistry & Mathematics (Min 50%)', 90, '₹1,20,000 / year', 'Focuses on enterprise information systems, cybersecurity, distributed networks, data engineering, and modern DevOps practices.'),
('BE-ECE', 'B.E. Electronics & Communication Engineering', 'Dept. of Electronics', 'Engineering', '4 Years (8 Semesters)', '10+2 with Physics, Chemistry & Mathematics (Min 50%)', 90, '₹1,15,000 / year', 'Blends embedded systems, VLSI design, IoT hardware prototyping, digital signal processing, and next-gen wireless networks.'),
('BCA-HONS', 'BCA (Hons.) Cloud & Web Technologies', 'School of Computer Applications', 'Computing & AI', '3 Years (6 Semesters)', '10+2 in any stream with Mathematics / CS (Min 45%)', 60, '₹85,000 / year', 'Industry-aligned undergraduate degree centered on web application development, database administration, and cloud platforms.'),
('BBA-BA', 'BBA Business Analytics & Management', 'School of Management', 'Management', '3 Years (6 Semesters)', '10+2 from a recognized board (Min 45%)', 60, '₹90,000 / year', 'Combines core management principles with business intelligence, financial modeling, and enterprise decision analytics.');

INSERT OR IGNORE INTO app_settings (setting_key, setting_value) VALUES ('courses_seeded', '1');
