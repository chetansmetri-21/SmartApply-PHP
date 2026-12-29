<?php
/**
 * SmartApply – PDO Database Layer & Automatic Schema Initializer
 *
 * Supports zero-configuration SQLite (default) and MySQL/MariaDB via config/env vars.
 */

declare(strict_types=1);

const SMARTAPPLY_SEED_ADMIN_HASH = '$2y$10$oJPksgptTBxNfltOC0h.7eL/vEX7FuVDiWHPRzkQhQIqyKsHTpmEa';
const SMARTAPPLY_SEED_STUDENT_HASH = '$2y$10$iGdh64V6hT/TMogAb.D6HO0m3jDdtXBrN36h/A8uTlTc72D0Mnsna';

/**
 * Open or return the request's configured PDO connection and ensure schema/seed exist.
 */
function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = smartapply_db_config();
    $driver = (string) $cfg['driver'];

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    if ($driver === 'mysql') {
        if (defined('PDO::MYSQL_ATTR_FOUND_ROWS')) {
            $options[PDO::MYSQL_ATTR_FOUND_ROWS] = true;
        }
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $cfg['host'],
            $cfg['port'],
            $cfg['dbname'],
            $cfg['charset'] ?? 'utf8mb4'
        );
        $pdo = new PDO($dsn, (string) $cfg['user'], (string) $cfg['pass'], $options);
    } else {
        $sqlitePath = (string) $cfg['path'];
        $dir = dirname($sqlitePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $pdo = new PDO('sqlite:' . $sqlitePath, null, null, $options);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');
    }

    ensure_database_initialized($pdo, $driver);
    return $pdo;
}

/**
 * Return SQLite or MySQL DDL statements matching the verified schema.
 *
 * @return array<int, string>
 */
function smartapply_schema_statements(string $driver): array
{
    if ($driver === 'mysql') {
        return [
            "CREATE TABLE IF NOT EXISTS admins (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                full_name VARCHAR(150) NOT NULL,
                username VARCHAR(80) NOT NULL UNIQUE,
                email VARCHAR(191) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                role VARCHAR(100) NOT NULL DEFAULT 'Admissions Administrator',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS courses (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS students (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS contact_messages (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(120) NOT NULL,
                email VARCHAR(191) NOT NULL,
                subject VARCHAR(160) NOT NULL,
                message TEXT NOT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ];
    }

    return [
        "CREATE TABLE IF NOT EXISTS admins (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            full_name TEXT NOT NULL,
            username TEXT NOT NULL UNIQUE,
            email TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT 'Admissions Administrator',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        )",

        "CREATE TABLE IF NOT EXISTS courses (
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
        )",

        "CREATE TABLE IF NOT EXISTS students (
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
        )",

        'CREATE INDEX IF NOT EXISTS idx_students_status ON students(status)',
        'CREATE INDEX IF NOT EXISTS idx_students_course ON students(course)',

        "CREATE TABLE IF NOT EXISTS contact_messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL,
            subject TEXT NOT NULL,
            message TEXT NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        )",
    ];
}

/**
 * Create database tables and seed initial demo accounts/courses/students if empty.
 */
function ensure_database_initialized(PDO $pdo, string $driver): void
{
    static $initialized = false;
    if ($initialized) {
        return;
    }

    foreach (smartapply_schema_statements($driver) as $ddl) {
        $pdo->exec($ddl);
    }

    if ((int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn() === 0) {
        $stmt = $pdo->prepare(
            'INSERT INTO admins (full_name, username, email, password_hash, role) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            'Dr. Rajesh Kulkarni',
            'admin',
            'admin@smartapply.edu',
            SMARTAPPLY_SEED_ADMIN_HASH,
            'Chief Admissions Officer',
        ]);
    }

    if ((int) $pdo->query('SELECT COUNT(*) FROM courses')->fetchColumn() === 0) {
        $seedCourses = [
            [
                'BE-CSE', 'B.E. Computer Science & Engineering', 'Dept. of Computer Science', 'Computing & AI',
                '4 Years (8 Semesters)', '10+2 with Physics, Chemistry & Mathematics (Min 50%)', 120, '₹1,25,000 / year',
                'Comprehensive foundation in algorithms, full-stack web engineering, operating systems, DBMS, cloud computing, and software architecture.',
            ],
            [
                'BE-AIML', 'B.E. Artificial Intelligence & Machine Learning', 'Dept. of AI & Data Science', 'Computing & AI',
                '4 Years (8 Semesters)', '10+2 with PCM & Mathematics Proficiency (Min 55%)', 60, '₹1,35,000 / year',
                'Specialized undergraduate program covering deep learning, natural language processing, computer vision, and statistical modeling.',
            ],
            [
                'BE-ISE', 'B.E. Information Science & Engineering', 'Dept. of Information Science', 'Engineering',
                '4 Years (8 Semesters)', '10+2 with Physics, Chemistry & Mathematics (Min 50%)', 90, '₹1,20,000 / year',
                'Focuses on enterprise information systems, cybersecurity, distributed networks, data engineering, and modern DevOps practices.',
            ],
            [
                'BE-ECE', 'B.E. Electronics & Communication Engineering', 'Dept. of Electronics', 'Engineering',
                '4 Years (8 Semesters)', '10+2 with Physics, Chemistry & Mathematics (Min 50%)', 90, '₹1,15,000 / year',
                'Blends embedded systems, VLSI design, IoT hardware prototyping, digital signal processing, and next-gen wireless networks.',
            ],
            [
                'BCA-HONS', 'BCA (Hons.) Cloud & Web Technologies', 'School of Computer Applications', 'Computing & AI',
                '3 Years (6 Semesters)', '10+2 in any stream with Mathematics / CS (Min 45%)', 60, '₹85,000 / year',
                'Industry-aligned undergraduate degree centered on web application development, database administration, and cloud platforms.',
            ],
            [
                'BBA-BA', 'BBA Business Analytics & Management', 'School of Management', 'Management',
                '3 Years (6 Semesters)', '10+2 from a recognized board (Min 45%)', 60, '₹90,000 / year',
                'Combines core management principles with business intelligence, financial modeling, and enterprise decision analytics.',
            ],
        ];

        $cStmt = $pdo->prepare(
            'INSERT INTO courses (course_code, course_name, department, category, duration, eligibility, total_seats, annual_fee, description)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($seedCourses as $courseRow) {
            $cStmt->execute($courseRow);
        }
    }

    if ((int) $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn() === 0) {
        $seedStudents = [
            [
                'SA-2026-1001', 'Aarav Sharma', 'aarav.sharma@student.edu', '9876543210', '2007-05-14', 'Male',
                '42 Residency Road, Indiranagar', 'Bengaluru', 'Karnataka', '560038',
                'National Public School', 'CBSE', 2025, 92.40,
                'B.E. Computer Science & Engineering', 'Regular', SMARTAPPLY_SEED_STUDENT_HASH,
                'Approved', 'Merit criteria verified. Eligible for seat allotment round 1.',
            ],
            [
                'SA-2026-1002', 'Priya Nair', 'priya.nair@student.edu', '9845123456', '2007-08-22', 'Female',
                '18 MG Road, Shivajinagar', 'Pune', 'Maharashtra', '411005',
                'Fergusson Junior College', 'Maharashtra State Board', 2025, 88.75,
                'B.E. Artificial Intelligence & Machine Learning', 'Scholarship Quota', SMARTAPPLY_SEED_STUDENT_HASH,
                'Under Review', 'Academic transcripts received; scholarship panel review in progress.',
            ],
            [
                'SA-2026-1003', 'Rohan Verma', 'rohan.verma@student.edu', '9712345678', '2006-11-09', 'Male',
                '75 Civil Lines, Sector 4', 'Jaipur', 'Rajasthan', '302006',
                'St. Xavier Senior Secondary School', 'CBSE', 2025, 79.20,
                'B.E. Information Science & Engineering', 'Regular', SMARTAPPLY_SEED_STUDENT_HASH,
                'Pending', null,
            ],
            [
                'SA-2026-1004', 'Ananya Iyer', 'ananya.iyer@student.edu', '9900112233', '2007-02-17', 'Female',
                '104 Anna Nagar West', 'Chennai', 'Tamil Nadu', '600040',
                'DAV Senior Secondary School', 'CBSE', 2025, 85.60,
                'BCA (Hons.) Cloud & Web Technologies', 'Regular', SMARTAPPLY_SEED_STUDENT_HASH,
                'Approved', 'Application approved. Please report for orientation schedule.',
            ],
        ];

        $sStmt = $pdo->prepare(
            'INSERT INTO students (
                application_id, full_name, email, phone, dob, gender,
                address, city, state, pincode,
                prev_school, board_university, passing_year, percentage,
                course, admission_mode, password_hash, status, admin_remarks
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($seedStudents as $studentRow) {
            $sStmt->execute($studentRow);
        }
    }

    $initialized = true;
}

/**
 * Fetch all active courses ordered by ID.
 *
 * @return array<int, array<string, mixed>>
 */
function get_active_courses(PDO $pdo): array
{
    return $pdo->query(
        'SELECT id, course_code, course_name, department, category,
                duration, eligibility, total_seats, annual_fee, description
         FROM courses
         WHERE is_active = 1
         ORDER BY id ASC'
    )->fetchAll();
}

/**
 * Generate the next sequential Application ID (e.g., SA-2026-1005).
 */
function generate_application_id(PDO $pdo): string
{
    $year = date('Y');
    $prefix = "SA-{$year}-";

    $stmt = $pdo->prepare(
        'SELECT application_id FROM students WHERE application_id LIKE ? ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute([$prefix . '%']);
    $row = $stmt->fetch();

    $nextNumber = 1001;
    if ($row && !empty($row['application_id'])) {
        $parts = explode('-', (string) $row['application_id']);
        $lastStr = end($parts);
        if (is_string($lastStr) && ctype_digit($lastStr)) {
            $lastSeq = (int) $lastStr;
            if ($lastSeq >= 1001) {
                $nextNumber = $lastSeq + 1;
            }
        }
    }

    return $prefix . $nextNumber;
}
