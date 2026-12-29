<?php
/**
 * SmartApply – PDO Database Layer & Schema Initializer
 *
 * Supports zero-configuration SQLite (default), MySQL/MariaDB, and Render PostgreSQL.
 * Never embeds hardcoded default passwords or user accounts.
 */

declare(strict_types=1);

const SMARTAPPLY_PG_INIT_LOCK_ID = 8452019;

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
    } elseif ($driver === 'pgsql') {
        if (!extension_loaded('pdo_pgsql')) {
            throw new RuntimeException(
                'The PHP pdo_pgsql extension is required for PostgreSQL connections.'
            );
        }
        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s',
            $cfg['host'],
            $cfg['port'],
            $cfg['dbname']
        );
        $sslmode = trim((string) ($cfg['sslmode'] ?? ''));
        if ($sslmode !== '') {
            $dsn .= ';sslmode=' . $sslmode;
        }
        $pdo = new PDO($dsn, (string) $cfg['user'], (string) $cfg['pass'], $options);
        $pdo->exec("SET NAMES 'UTF8'");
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
 * Return SQLite, MySQL, or PostgreSQL DDL statements matching the verified schema.
 *
 * @return array<int, string>
 */
function smartapply_schema_statements(string $driver): array
{
    if ($driver === 'pgsql') {
        return [
            "CREATE TABLE IF NOT EXISTS admins (
                id SERIAL PRIMARY KEY,
                full_name VARCHAR(150) NOT NULL,
                username VARCHAR(80) NOT NULL UNIQUE,
                email VARCHAR(191) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                role VARCHAR(100) NOT NULL DEFAULT 'Admissions Administrator',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            )",

            "CREATE TABLE IF NOT EXISTS courses (
                id SERIAL PRIMARY KEY,
                course_code VARCHAR(32) NOT NULL UNIQUE,
                course_name VARCHAR(191) NOT NULL UNIQUE,
                department VARCHAR(150) NOT NULL,
                category VARCHAR(80) NOT NULL,
                duration VARCHAR(80) NOT NULL,
                eligibility VARCHAR(255) NOT NULL,
                total_seats INTEGER NOT NULL DEFAULT 60,
                annual_fee VARCHAR(64) NOT NULL,
                description TEXT NOT NULL,
                is_active BOOLEAN NOT NULL DEFAULT TRUE,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            )",

            "CREATE TABLE IF NOT EXISTS students (
                id SERIAL PRIMARY KEY,
                application_id VARCHAR(32) NOT NULL UNIQUE,
                full_name VARCHAR(150) NOT NULL,
                email VARCHAR(191) NOT NULL UNIQUE,
                phone VARCHAR(20) NOT NULL,
                dob VARCHAR(16) NOT NULL,
                gender VARCHAR(16) NOT NULL CHECK (gender IN ('Male', 'Female', 'Other')),
                address TEXT NOT NULL,
                city VARCHAR(100) NOT NULL,
                state VARCHAR(100) NOT NULL,
                pincode VARCHAR(12) NOT NULL,
                prev_school VARCHAR(200) NOT NULL,
                board_university VARCHAR(150) NOT NULL,
                passing_year INTEGER NOT NULL,
                percentage NUMERIC(5,2) NOT NULL,
                course VARCHAR(191) NOT NULL,
                admission_mode VARCHAR(32) NOT NULL DEFAULT 'Regular'
                    CHECK (admission_mode IN ('Regular', 'Lateral Entry', 'Scholarship Quota')),
                password_hash VARCHAR(255) NOT NULL,
                status VARCHAR(32) NOT NULL DEFAULT 'Pending'
                    CHECK (status IN ('Pending', 'Under Review', 'Approved', 'Rejected')),
                admin_remarks VARCHAR(255) DEFAULT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            )",

            'CREATE INDEX IF NOT EXISTS idx_students_status ON students (status)',
            'CREATE INDEX IF NOT EXISTS idx_students_course ON students (course)',
            'CREATE UNIQUE INDEX IF NOT EXISTS idx_students_email_lower ON students (LOWER(email))',

            "CREATE TABLE IF NOT EXISTS contact_messages (
                id SERIAL PRIMARY KEY,
                name VARCHAR(120) NOT NULL,
                email VARCHAR(191) NOT NULL,
                subject VARCHAR(160) NOT NULL,
                message TEXT NOT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            )",

            "CREATE TABLE IF NOT EXISTS app_settings (
                setting_key VARCHAR(80) PRIMARY KEY,
                setting_value VARCHAR(255) NOT NULL,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            )",

            "CREATE OR REPLACE FUNCTION smartapply_set_updated_at()
            RETURNS TRIGGER AS \$\$
            BEGIN
                NEW.updated_at = CURRENT_TIMESTAMP;
                RETURN NEW;
            END;
            \$\$ LANGUAGE plpgsql",

            "DO \$\$
            BEGIN
                IF NOT EXISTS (
                    SELECT 1 FROM pg_trigger WHERE tgname = 'trg_students_updated_at'
                ) THEN
                    CREATE TRIGGER trg_students_updated_at
                        BEFORE UPDATE ON students
                        FOR EACH ROW
                        EXECUTE FUNCTION smartapply_set_updated_at();
                END IF;
            END
            \$\$",
        ];
    }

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

            "CREATE TABLE IF NOT EXISTS app_settings (
                setting_key VARCHAR(80) NOT NULL PRIMARY KEY,
                setting_value VARCHAR(255) NOT NULL,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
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
        'CREATE UNIQUE INDEX IF NOT EXISTS idx_students_email_lower ON students(LOWER(email))',

        "CREATE TABLE IF NOT EXISTS contact_messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL,
            subject TEXT NOT NULL,
            message TEXT NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        )",

        "CREATE TABLE IF NOT EXISTS app_settings (
            setting_key TEXT NOT NULL PRIMARY KEY,
            setting_value TEXT NOT NULL,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        )",
    ];
}

/**
 * Determine whether a PDOException represents a UNIQUE/PRIMARY KEY constraint violation
 * across SQLite/MySQL (SQLSTATE 23000) and PostgreSQL (SQLSTATE 23505).
 */
function is_unique_violation_exception(PDOException $ex): bool
{
    $sqlState = (string) ($ex->errorInfo[0] ?? $ex->getCode());
    return in_array($sqlState, ['23000', '23505'], true);
}

/**
 * Return SQL INSERT prefix and conflict clause compatible with SQLite, MySQL, and PostgreSQL.
 *
 * @return array{0: string, 1: string}
 */
function smartapply_ignore_insert_parts(PDO $pdo): array
{
    $driver = strtolower((string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
    return match ($driver) {
        'mysql' => ['INSERT IGNORE INTO', ''],
        'pgsql' => ['INSERT INTO', ' ON CONFLICT DO NOTHING'],
        default => ['INSERT OR IGNORE INTO', ''],
    };
}

function smartapply_get_setting(PDO $pdo, string $key): ?string
{
    $stmt = $pdo->prepare('SELECT setting_value FROM app_settings WHERE setting_key = ? LIMIT 1');
    $stmt->execute([$key]);
    $val = $stmt->fetchColumn();
    return ($val === false) ? null : (string) $val;
}

function smartapply_set_setting_if_absent(PDO $pdo, string $key, string $value): void
{
    [$insertVerb, $conflictClause] = smartapply_ignore_insert_parts($pdo);
    $stmt = $pdo->prepare(
        "{$insertVerb} app_settings (setting_key, setting_value) VALUES (?, ?)" . $conflictClause
    );
    $stmt->execute([$key, $value]);
}

/**
 * Determine whether initial one-time administrator setup has already completed.
 */
function smartapply_is_initial_setup_completed(PDO $pdo): bool
{
    if (smartapply_get_setting($pdo, 'initial_setup_completed') === '1') {
        return true;
    }

    if ((int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn() > 0) {
        smartapply_set_setting_if_absent($pdo, 'initial_setup_completed', '1');
        return true;
    }

    return false;
}

/**
 * Validate and create the initial administrator once, hashing the password with password_hash().
 *
 * @return array<string, string> Field-keyed validation errors (empty on success).
 */
function smartapply_create_initial_admin(
    PDO $pdo,
    string $fullName,
    string $username,
    string $email,
    string $password,
    string $role = 'Chief Admissions Officer',
    bool $acquirePgLock = true
): array {
    $fullName = trim($fullName);
    $username = trim($username);
    $email = trim($email);
    $role = trim($role) !== '' ? trim($role) : 'Chief Admissions Officer';

    $errors = [];
    if (strlen($fullName) < 2 || strlen($fullName) > 150) {
        $errors['full_name'] = 'Full name must be between 2 and 150 characters.';
    }
    if (strlen($username) < 3 || strlen($username) > 80 || preg_match('/^[A-Za-z0-9_.-]+$/', $username) !== 1) {
        $errors['username'] = 'Username must be 3-80 characters using letters, numbers, dots, hyphens, or underscores.';
    }
    if (!is_valid_email($email) || strlen($email) > 191) {
        $errors['email'] = 'Enter a valid administrator email address.';
    }
    if (!is_strong_password($password, 10)) {
        $errors['password'] = 'Administrator password must be at least 10 characters and include letters and numbers.';
    }

    if (!empty($errors)) {
        return $errors;
    }

    $passwordHash = password_hash($password, PASSWORD_BCRYPT);
    $usePgLock = $acquirePgLock && is_pgsql_pdo($pdo);

    if ($usePgLock) {
        $pdo->exec('SELECT pg_advisory_lock(' . SMARTAPPLY_PG_INIT_LOCK_ID . ')');
    }

    try {
        $startedTx = !$pdo->inTransaction() && $pdo->beginTransaction();
        try {
            if (smartapply_is_initial_setup_completed($pdo)) {
                if ($startedTx && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw new RuntimeException('Initial administrator setup has already been completed and is locked.');
            }

            $stmt = $pdo->prepare(
                'INSERT INTO admins (full_name, username, email, password_hash, role) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$fullName, $username, $email, $passwordHash, $role]);
            smartapply_set_setting_if_absent($pdo, 'initial_setup_completed', '1');

            if ($startedTx && $pdo->inTransaction()) {
                $pdo->commit();
            }
        } catch (Throwable $ex) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    } finally {
        if ($usePgLock) {
            try {
                $pdo->exec('SELECT pg_advisory_unlock(' . SMARTAPPLY_PG_INIT_LOCK_ID . ')');
            } catch (Throwable) {
                // Ignore unlock failure on broken connection
            }
        }
    }

    return [];
}

/**
 * Provision the initial administrator once from environment variables when provided.
 */
function smartapply_provision_admin_from_env(PDO $pdo): void
{
    if (smartapply_is_initial_setup_completed($pdo)) {
        return;
    }

    $envPassword = smartapply_env('ADMIN_PASSWORD');
    $envEmail = smartapply_env('ADMIN_EMAIL');
    $envUsername = smartapply_env('ADMIN_USERNAME');

    if ($envPassword === null && $envEmail === null && $envUsername === null) {
        return;
    }

    if ($envPassword === null || $envEmail === null) {
        error_log('[SmartApply] Both ADMIN_EMAIL and ADMIN_PASSWORD environment variables must be set for automatic admin setup.');
        throw new RuntimeException('Incomplete initial administrator environment configuration.');
    }

    $username = $envUsername ?? 'admin';
    $fullName = smartapply_env('ADMIN_FULL_NAME', 'Admissions Administrator') ?? 'Admissions Administrator';
    $role = smartapply_env('ADMIN_ROLE', 'Chief Admissions Officer') ?? 'Chief Admissions Officer';

    $errors = smartapply_create_initial_admin($pdo, $fullName, $username, $envEmail, $envPassword, $role, false);
    if (!empty($errors)) {
        error_log('[SmartApply] Invalid initial administrator environment configuration: ' . implode(' ', $errors));
        throw new RuntimeException('Invalid initial administrator environment configuration.');
    }
}

/**
 * Create database schema, seed the public course catalog once, and run one-time admin bootstrap if configured.
 */
function ensure_database_initialized(PDO $pdo, string $driver): void
{
    static $initializedConnections = [];
    $connKey = spl_object_id($pdo);
    if (isset($initializedConnections[$connKey])) {
        return;
    }

    $hasPgAdvisoryLock = false;
    if ($driver === 'pgsql') {
        $pdo->exec('SELECT pg_advisory_lock(' . SMARTAPPLY_PG_INIT_LOCK_ID . ')');
        $hasPgAdvisoryLock = true;
    }

    try {
        $needsSchema = true;
        if ($driver === 'pgsql') {
            $allExist = ((int) $pdo->query(
                "SELECT CASE
                    WHEN to_regclass('admins') IS NOT NULL
                     AND to_regclass('courses') IS NOT NULL
                     AND to_regclass('students') IS NOT NULL
                     AND to_regclass('contact_messages') IS NOT NULL
                     AND to_regclass('app_settings') IS NOT NULL
                     AND EXISTS (SELECT 1 FROM pg_trigger WHERE tgname = 'trg_students_updated_at')
                    THEN 1 ELSE 0
                 END"
            )->fetchColumn()) === 1;
            $needsSchema = !$allExist;
        }

        if ($needsSchema) {
            foreach (smartapply_schema_statements($driver) as $ddl) {
                $pdo->exec($ddl);
            }
        }

        [$insertVerb, $conflictClause] = smartapply_ignore_insert_parts($pdo);

        if (smartapply_get_setting($pdo, 'courses_seeded') !== '1') {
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
                    "{$insertVerb} courses (course_code, course_name, department, category, duration, eligibility, total_seats, annual_fee, description)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)" . $conflictClause
                );
                foreach ($seedCourses as $courseRow) {
                    $cStmt->execute($courseRow);
                }
            }
            smartapply_set_setting_if_absent($pdo, 'courses_seeded', '1');
        }

        smartapply_provision_admin_from_env($pdo);
    } finally {
        if ($hasPgAdvisoryLock) {
            try {
                $pdo->exec('SELECT pg_advisory_unlock(' . SMARTAPPLY_PG_INIT_LOCK_ID . ')');
            } catch (Throwable) {
                // Ignore unlock errors on broken connections
            }
        }
    }

    $initializedConnections[$connKey] = true;
}

/**
 * Determine whether a live PDO connection uses PostgreSQL.
 */
function is_pgsql_pdo(PDO $pdo): bool
{
    return strtolower((string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME)) === 'pgsql';
}

/**
 * Fetch all active courses ordered by ID.
 *
 * @return array<int, array<string, mixed>>
 */
function get_active_courses(PDO $pdo): array
{
    $activeFilter = is_pgsql_pdo($pdo) ? 'is_active = TRUE' : 'is_active = 1';

    return $pdo->query(
        "SELECT id, course_code, course_name, department, category,
                duration, eligibility, total_seats, annual_fee, description
         FROM courses
         WHERE {$activeFilter}
         ORDER BY id ASC"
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
