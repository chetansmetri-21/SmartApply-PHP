<?php
/**
 * SmartApply – Session Security, Flash Messaging & Role Guards
 */

declare(strict_types=1);

function is_https_request(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    $forwardedProto = (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '');
    if ($forwardedProto !== '') {
        $firstProto = strtolower(trim(explode(',', $forwardedProto)[0]));
        if ($firstProto === 'https') {
            return true;
        }
    }
    if (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_SSL'] ?? '')) === 'on') {
        return true;
    }
    return ((int) ($_SERVER['SERVER_PORT'] ?? 80)) === 443;
}

/**
 * Start a hardened HTTP-only PHP session if one is not already active.
 */
function ensure_session_started(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => is_https_request(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function set_flash(string $message, string $category = 'info'): void
{
    $_SESSION['flash_messages'][] = [
        'category' => $category,
        'message'  => $message,
    ];
}

/**
 * @return array<int, array{category: string, message: string}>
 */
function consume_flashes(): array
{
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return is_array($messages) ? $messages : [];
}

function is_student_logged_in(): bool
{
    return !empty($_SESSION['student_id']);
}

function is_admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

function require_student_login(): void
{
    if (!is_student_logged_in()) {
        set_flash('Please log in with your student credentials to access your dashboard.', 'warning');
        redirect_to('login.php');
    }
}

function require_admin_login(): void
{
    if (!is_admin_logged_in()) {
        set_flash('Administrator authentication is required to access the Admin Dashboard.', 'warning');
        redirect_to('admin/login.php');
    }
}

/**
 * Populate authenticated student session state and rotate session ID against fixation.
 *
 * @param array<string, mixed> $student
 */
function login_student_session(array $student): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['student_id'] = (int) $student['id'];
    $_SESSION['student_name'] = (string) $student['full_name'];
    $_SESSION['student_email'] = (string) $student['email'];
    $_SESSION['application_id'] = (string) $student['application_id'];
}

function logout_student_session(): void
{
    unset(
        $_SESSION['student_id'],
        $_SESSION['student_name'],
        $_SESSION['student_email'],
        $_SESSION['application_id'],
        $_SESSION['csrf_token']
    );
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

/**
 * Populate authenticated admin session state and rotate session ID against fixation.
 *
 * @param array<string, mixed> $admin
 */
function login_admin_session(array $admin): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['admin_id'] = (int) $admin['id'];
    $_SESSION['admin_name'] = (string) $admin['full_name'];
    $_SESSION['admin_username'] = (string) $admin['username'];
    $_SESSION['admin_role'] = (string) $admin['role'];
}

function logout_admin_session(): void
{
    unset(
        $_SESSION['admin_id'],
        $_SESSION['admin_name'],
        $_SESSION['admin_username'],
        $_SESSION['admin_role'],
        $_SESSION['csrf_token']
    );
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}
