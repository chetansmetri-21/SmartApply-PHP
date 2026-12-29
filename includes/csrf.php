<?php
/**
 * SmartApply – Session-Bound CSRF Token Utilities
 */

declare(strict_types=1);

/**
 * Return the session's CSRF token, generating one on first access.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify a submitted CSRF token in constant time using hash_equals().
 */
function verify_csrf_token(?string $submitted = null): bool
{
    $expected = (string) ($_SESSION['csrf_token'] ?? '');
    $candidate = $submitted ?? (string) ($_POST['csrf_token'] ?? '');

    if ($expected === '' || $candidate === '') {
        return false;
    }

    return hash_equals($expected, $candidate);
}
