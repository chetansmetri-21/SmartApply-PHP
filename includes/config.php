<?php
/**
 * SmartApply – Online Student Registration Portal
 * Application & Database Configuration (Environment-Aware for Local & Cloud Hosting)
 */

declare(strict_types=1);

define('SMARTAPPLY_ROOT', dirname(__DIR__));
define('SMARTAPPLY_NAME', 'SmartApply');
define('SMARTAPPLY_TAGLINE', 'Online Student Registration Portal');
define('SMARTAPPLY_UNIVERSITY', 'SmartApply Institute of Technology');
define('SMARTAPPLY_ACADEMIC_YEAR', '2026-27');

const SMARTAPPLY_ALLOWED_GENDERS = ['Male', 'Female', 'Other'];
const SMARTAPPLY_ALLOWED_MODES = ['Regular', 'Lateral Entry', 'Scholarship Quota'];
const SMARTAPPLY_ALLOWED_STATUSES = ['Pending', 'Under Review', 'Approved', 'Rejected'];

const SMARTAPPLY_STATUS_BADGE_MAP = [
    'Pending'      => 'badge-pending',
    'Under Review' => 'badge-review',
    'Approved'     => 'badge-approved',
    'Rejected'     => 'badge-rejected',
];

/**
 * Load key=value pairs from an optional local .env file without overriding
 * real platform environment variables set by Docker, Render, Railway, or Apache.
 */
function smartapply_load_env(string $envPath): void
{
    if (!is_file($envPath) || !is_readable($envPath)) {
        return;
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }

        $eqPos = strpos($trimmed, '=');
        if ($eqPos === false) {
            continue;
        }

        $key = trim(substr($trimmed, 0, $eqPos));
        $val = trim(substr($trimmed, $eqPos + 1));

        if ($key === '' || getenv($key) !== false) {
            continue;
        }

        if (
            (str_starts_with($val, '"') && str_ends_with($val, '"')) ||
            (str_starts_with($val, "'") && str_ends_with($val, "'"))
        ) {
            $val = substr($val, 1, -1);
        }

        putenv($key . '=' . $val);
        $_ENV[$key] = $val;
    }
}

smartapply_load_env(SMARTAPPLY_ROOT . DIRECTORY_SEPARATOR . '.env');

/**
 * Read a configuration environment variable with fallback default.
 */
function smartapply_env(string $key, ?string $default = null): ?string
{
    $val = getenv($key);
    if ($val === false || $val === '') {
        return $default;
    }
    return (string) $val;
}

/**
 * Compute the web base path dynamically so URLs work at both domain root
 * (cloud platforms / `php -S`) and subdirectories (XAMPP / shared cPanel).
 */
function smartapply_base_url(): string
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $override = smartapply_env('APP_BASE_URL');
    if ($override !== null) {
        $trimmed = rtrim($override, '/');
        $cached = ($trimmed === '') ? '' : $trimmed;
        return $cached;
    }

    $docRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
    $realRoot = realpath(SMARTAPPLY_ROOT);
    $realDoc = ($docRoot !== '') ? realpath($docRoot) : false;

    if ($realRoot !== false && $realDoc !== false) {
        $normRoot = str_replace('\\', '/', $realRoot);
        $normDoc = rtrim(str_replace('\\', '/', $realDoc), '/');

        if (strcasecmp($normRoot, $normDoc) === 0) {
            $cached = '';
            return $cached;
        }

        if (stripos($normRoot, $normDoc . '/') === 0) {
            $subPath = substr($normRoot, strlen($normDoc));
            $cached = '/' . trim($subPath, '/');
            return $cached;
        }
    }

    $cached = '';
    return $cached;
}

/**
 * Resolve PDO database driver and connection configuration.
 * Supports SQLite (default zero-config) and MySQL/MariaDB via env vars or URL.
 *
 * @return array<string, mixed>
 */
function smartapply_db_config(): array
{
    $driver = strtolower((string) smartapply_env('DB_DRIVER', ''));
    $dbUrl = smartapply_env('MYSQL_URL') ?? smartapply_env('DATABASE_URL');

    if ($dbUrl !== null && str_starts_with(strtolower($dbUrl), 'mysql://')) {
        $parts = parse_url($dbUrl);
        if (is_array($parts)) {
            return [
                'driver'  => 'mysql',
                'host'    => $parts['host'] ?? '127.0.0.1',
                'port'    => (int) ($parts['port'] ?? 3306),
                'dbname'  => ltrim((string) ($parts['path'] ?? 'smartapply'), '/'),
                'user'    => isset($parts['user']) ? rawurldecode($parts['user']) : 'root',
                'pass'    => isset($parts['pass']) ? rawurldecode($parts['pass']) : '',
                'charset' => 'utf8mb4',
            ];
        }
    }

    if ($driver === 'mysql' || smartapply_env('DB_HOST') !== null) {
        return [
            'driver'  => 'mysql',
            'host'    => (string) smartapply_env('DB_HOST', '127.0.0.1'),
            'port'    => (int) smartapply_env('DB_PORT', '3306'),
            'dbname'  => (string) smartapply_env('DB_NAME', 'smartapply'),
            'user'    => (string) smartapply_env('DB_USER', 'root'),
            'pass'    => (string) smartapply_env('DB_PASS', ''),
            'charset' => 'utf8mb4',
        ];
    }

    $defaultSqlite = SMARTAPPLY_ROOT . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'smartapply.sqlite';

    return [
        'driver' => 'sqlite',
        'path'   => (string) smartapply_env('SQLITE_PATH', $defaultSqlite),
    ];
}
