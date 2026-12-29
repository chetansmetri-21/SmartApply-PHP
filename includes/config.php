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
        if (isset($_ENV[$key]) && (string) $_ENV[$key] !== '') {
            return (string) $_ENV[$key];
        }
        if (!str_starts_with($key, 'HTTP_') && isset($_SERVER[$key]) && is_string($_SERVER[$key]) && $_SERVER[$key] !== '') {
            return $_SERVER[$key];
        }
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
 * Check whether a configured driver name refers to PostgreSQL.
 */
function smartapply_is_pgsql_driver(string $driver): bool
{
    return in_array($driver, ['pgsql', 'postgres', 'postgresql'], true);
}

/**
 * Determine PostgreSQL SSL mode from environment variables or Render host convention.
 */
function smartapply_resolve_pgsql_sslmode(string $host, array $query = []): string
{
    if (!empty($query['sslmode']) && is_string($query['sslmode'])) {
        return trim($query['sslmode']);
    }

    $envSslMode = smartapply_env('DB_SSLMODE') ?? smartapply_env('PGSSLMODE');
    if ($envSslMode !== null) {
        return trim($envSslMode);
    }

    return str_ends_with(strtolower($host), '.render.com') ? 'require' : 'prefer';
}

/**
 * Parse a Render / cloud PostgreSQL connection URL (postgresql:// or postgres://).
 *
 * @return array<string, mixed>
 */
function smartapply_parse_pgsql_url(string $dbUrl): array
{
    $parts = parse_url($dbUrl);
    $usedPlaceholderHost = false;
    if (!is_array($parts) && preg_match('#^(postgres(?:ql)?://[^/?\#]*)@(/.*)$#i', $dbUrl, $m) === 1) {
        $parts = parse_url($m[1] . '@localhost' . $m[2]);
        $usedPlaceholderHost = true;
    }

    $query = [];
    if (is_array($parts) && !empty($parts['query'])) {
        parse_str($parts['query'], $query);
    }

    $host = is_array($parts) && !$usedPlaceholderHost ? (string) ($parts['host'] ?? '') : '';
    if ($host === '' && !empty($query['host']) && is_string($query['host'])) {
        $host = trim($query['host']);
    }
    if (str_starts_with($host, '[') && str_ends_with($host, ']')) {
        $host = substr($host, 1, -1);
    }
    if (!is_array($parts) || $host === '') {
        throw new RuntimeException('Invalid PostgreSQL DATABASE_URL configuration.');
    }

    $dbname = ltrim((string) ($parts['path'] ?? ''), '/');
    if ($dbname === '') {
        $dbname = (string) (smartapply_env('DB_NAME') ?? smartapply_env('PGDATABASE') ?? 'smartapply');
    }

    return [
        'driver'  => 'pgsql',
        'host'    => $host,
        'port'    => isset($parts['port']) ? (int) $parts['port'] : 5432,
        'dbname'  => $dbname,
        'user'    => isset($parts['user']) ? rawurldecode($parts['user']) : 'postgres',
        'pass'    => isset($parts['pass']) ? rawurldecode($parts['pass']) : '',
        'sslmode' => smartapply_resolve_pgsql_sslmode($host, $query),
    ];
}

/**
 * Parse a MySQL/MariaDB connection URL (mysql://).
 *
 * @return array<string, mixed>|null
 */
function smartapply_parse_mysql_url(string $dbUrl): ?array
{
    $parts = parse_url($dbUrl);
    if (!is_array($parts) || empty($parts['host'])) {
        return null;
    }

    return [
        'driver'  => 'mysql',
        'host'    => $parts['host'],
        'port'    => (int) ($parts['port'] ?? 3306),
        'dbname'  => ltrim((string) ($parts['path'] ?? 'smartapply'), '/'),
        'user'    => isset($parts['user']) ? rawurldecode($parts['user']) : 'root',
        'pass'    => isset($parts['pass']) ? rawurldecode($parts['pass']) : '',
        'charset' => 'utf8mb4',
    ];
}

/**
 * Resolve PDO database driver and connection configuration.
 * Supports SQLite (default zero-config), MySQL/MariaDB, and Render PostgreSQL via env vars or URL.
 *
 * @return array<string, mixed>
 */
function smartapply_db_config(): array
{
    $driver = strtolower((string) smartapply_env('DB_DRIVER', ''));
    $defaultSqlite = SMARTAPPLY_ROOT . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'smartapply.sqlite';

    if ($driver === 'sqlite') {
        return [
            'driver' => 'sqlite',
            'path'   => (string) smartapply_env('SQLITE_PATH', $defaultSqlite),
        ];
    }

    $isPgsqlDriver = smartapply_is_pgsql_driver($driver);
    if ($driver !== '' && !$isPgsqlDriver && $driver !== 'mysql') {
        throw new RuntimeException(
            sprintf('Unsupported DB_DRIVER "%s". Expected sqlite, mysql, or pgsql.', $driver)
        );
    }
    $mysqlUrl = smartapply_env('MYSQL_URL');
    $databaseUrl = smartapply_env('DATABASE_URL') ?? smartapply_env('POSTGRES_URL') ?? smartapply_env('POSTGRESQL_URL');

    if (!$isPgsqlDriver && $mysqlUrl !== null && str_starts_with(strtolower($mysqlUrl), 'mysql://')) {
        $parsedMysql = smartapply_parse_mysql_url($mysqlUrl);
        if ($parsedMysql !== null) {
            return $parsedMysql;
        }
    }

    if ($databaseUrl !== null) {
        $lowerUrl = strtolower($databaseUrl);
        if (
            $driver !== 'mysql' &&
            (str_starts_with($lowerUrl, 'postgresql://') || str_starts_with($lowerUrl, 'postgres://'))
        ) {
            return smartapply_parse_pgsql_url($databaseUrl);
        }
        if (!$isPgsqlDriver && str_starts_with($lowerUrl, 'mysql://')) {
            $parsedMysql = smartapply_parse_mysql_url($databaseUrl);
            if ($parsedMysql !== null) {
                return $parsedMysql;
            }
        }
    }

    if ($isPgsqlDriver || ($driver === '' && smartapply_env('PGHOST') !== null)) {
        $host = (string) (smartapply_env('DB_HOST') ?? smartapply_env('PGHOST') ?? '127.0.0.1');
        return [
            'driver'  => 'pgsql',
            'host'    => $host,
            'port'    => (int) (smartapply_env('DB_PORT') ?? smartapply_env('PGPORT') ?? '5432'),
            'dbname'  => (string) (smartapply_env('DB_NAME') ?? smartapply_env('PGDATABASE') ?? 'smartapply'),
            'user'    => (string) (smartapply_env('DB_USER') ?? smartapply_env('PGUSER') ?? 'postgres'),
            'pass'    => (string) (smartapply_env('DB_PASS') ?? smartapply_env('PGPASSWORD') ?? ''),
            'sslmode' => smartapply_resolve_pgsql_sslmode($host),
        ];
    }

    if ($driver === 'mysql' || ($driver === '' && smartapply_env('DB_HOST') !== null)) {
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

    return [
        'driver' => 'sqlite',
        'path'   => (string) smartapply_env('SQLITE_PATH', $defaultSqlite),
    ];
}
