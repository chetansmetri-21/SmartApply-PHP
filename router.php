<?php
/**
 * SmartApply – Development Router for PHP Built-In Server (`php -S`)
 *
 * Usage:
 *   php -S 127.0.0.1:8080 -t php php/router.php
 *
 * Mirrors Apache `.htaccess` rewrite rules and blocks direct HTTP access to
 * private `includes/`, `database/`, `.env`, `*.sql`, and `*.sqlite` files.
 */

declare(strict_types=1);

$uriPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$normalized = '/' . ltrim($uriPath, '/');
if ($normalized !== '/') {
    $normalized = rtrim($normalized, '/');
}

// 1. Block direct HTTP access to sensitive configuration, dotfiles, includes, or database files
if (
    preg_match('#^/(includes|database)(/|$)#', $normalized) === 1 ||
    preg_match('#(^|/)\.#', $normalized) === 1 ||
    preg_match('#^/(router\.php|Dockerfile|Procfile|composer\.(json|lock)|README.*\.md)$#i', $normalized) === 1 ||
    preg_match('#\.(sqlite|db|sql)$#i', $normalized) === 1
) {
    http_response_code(403);
    echo 'Forbidden';
    return true;
}

// 2. Serve existing static assets (CSS, JS, images) directly
$candidate = __DIR__ . $normalized;
if ($normalized !== '/' && is_file($candidate)) {
    $ext = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));
    if ($ext !== 'php') {
        return false; // Let PHP built-in server serve static file with MIME headers
    }
    require $candidate;
    return true;
}

// 3. Clean URL routing matching Flask URLs & Apache .htaccess
if ($normalized === '/' || $normalized === '/index' || $normalized === '/index.php') {
    require __DIR__ . '/index.php';
    return true;
}

$staticRouteMap = [
    '/setup'                => '/setup.php',
    '/contact'              => '/contact.php',
    '/register'             => '/register.php',
    '/login'                => '/login.php',
    '/dashboard'            => '/dashboard.php',
    '/logout'               => '/logout.php',
    '/admin'                => '/admin/index.php',
    '/admin/login'          => '/admin/login.php',
    '/admin/dashboard'      => '/admin/dashboard.php',
    '/admin/update-status'  => '/admin/update_status.php',
    '/admin/delete-student' => '/admin/delete_student.php',
    '/admin/logout'         => '/admin/logout.php',
];

if (isset($staticRouteMap[$normalized])) {
    require __DIR__ . $staticRouteMap[$normalized];
    return true;
}

if (preg_match('#^/admin/student/(\d+)/?$#', $normalized, $matches) === 1) {
    $_GET['id'] = $matches[1];
    require __DIR__ . '/admin/view_student.php';
    return true;
}

http_response_code(404);
echo 'Not Found';
return true;
