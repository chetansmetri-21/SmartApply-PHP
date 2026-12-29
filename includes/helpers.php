<?php
/**
 * SmartApply – Helper Utilities, Validation & Output Escaping
 */

declare(strict_types=1);

const SMARTAPPLY_EMAIL_REGEX = '/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/';
const SMARTAPPLY_NAME_REGEX = "/^[A-Za-z\s.'-]+$/";
const SMARTAPPLY_PHONE_REGEX = '/^[6-9]\d{9}$/';
const SMARTAPPLY_PINCODE_REGEX = '/^\d{6}$/';

/**
 * HTML-escape output safely to prevent XSS across all templates.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Build an application URL prefixed cleanly for root or subdirectory hosting.
 */
function url_path(string $path = '', array $query = []): string
{
    $base = smartapply_base_url();
    $clean = ltrim($path, '/');
    $url = ($clean === '') ? ($base === '' ? '/' : $base . '/') : ($base . '/' . $clean);

    if (!empty($query)) {
        $sep = str_contains($url, '?') ? '&' : '?';
        $url .= $sep . http_build_query($query);
    }

    return $url;
}

/**
 * Redirect cleanly and terminate execution.
 */
function redirect_to(string $path = '', array $query = [], string $fragment = ''): never
{
    $target = url_path($path, $query);
    if ($fragment !== '') {
        $target .= '#' . ltrim($fragment, '#');
    }
    header('Location: ' . $target, true, 302);
    exit;
}

/**
 * Reject non-POST requests on mutation-only endpoints with HTTP 405.
 */
function enforce_post_method(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        echo 'Method Not Allowed';
        exit;
    }
}

/**
 * Check whether the current HTTP request uses XMLHttpRequest (jQuery AJAX).
 */
function is_ajax_request(): bool
{
    return strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
}

/**
 * Parse a positive 32-bit SQL integer ID safely (compatible with INT/SERIAL bounds).
 */
function parse_positive_int(mixed $raw): int
{
    $id = filter_var(trim((string) ($raw ?? '')), FILTER_VALIDATE_INT);
    if ($id === false || $id <= 0 || $id > 2147483647) {
        return 0;
    }
    return (int) $id;
}

/**
 * Send a JSON response cleanly and exit.
 */
function send_json(array $payload, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Return CSS badge class corresponding to an application status.
 */
function status_badge_class(string $status): string
{
    return SMARTAPPLY_STATUS_BADGE_MAP[$status] ?? 'badge-pending';
}

/**
 * Extract up to two uppercase initials for the dashboard avatar badge.
 */
function get_initials(?string $fullName): string
{
    $trimmed = trim((string) ($fullName ?? ''));
    if ($trimmed === '') {
        return 'SA';
    }
    $words = preg_split('/\s+/', $trimmed) ?: [];
    $initials = '';
    foreach (array_slice($words, 0, 2) as $word) {
        if ($word !== '') {
            $initials .= strtoupper(substr($word, 0, 1));
        }
    }
    return $initials !== '' ? $initials : 'SA';
}

/**
 * Parse database timestamp strings safely into DateTimeImmutable.
 */
function parse_timestamp(?string $value): ?DateTimeImmutable
{
    $text = trim((string) ($value ?? ''));
    if ($text === '') {
        return null;
    }

    $slice = substr($text, 0, 19);
    foreach (['Y-m-d H:i:s', 'Y-m-d', 'Y-m-d\TH:i:s'] as $fmt) {
        $dt = DateTimeImmutable::createFromFormat($fmt, $slice);
        if ($dt !== false) {
            return $dt;
        }
    }

    $ts = strtotime($text);
    return ($ts !== false) ? (new DateTimeImmutable())->setTimestamp($ts) : null;
}

function format_date(?string $value): string
{
    $dt = parse_timestamp($value);
    return $dt ? $dt->format('d M Y') : (string) ($value ?? '');
}

function format_datetime(?string $value): string
{
    $dt = parse_timestamp($value);
    return $dt ? $dt->format('d M Y, h:i A') : (string) ($value ?? '');
}

function is_valid_email(string $email): bool
{
    return preg_match(SMARTAPPLY_EMAIL_REGEX, $email) === 1;
}

/**
 * Verify minimum password length and presence of both letters and numbers.
 */
function is_strong_password(string $password, int $minLength = 8): bool
{
    return strlen($password) >= $minLength
        && preg_match('/[A-Za-z]/', $password) === 1
        && preg_match('/\d/', $password) === 1;
}

/**
 * Compute age in full calendar years and verify Y-m-d validity.
 */
function parse_valid_dob_and_age(string $dobStr, DateTimeImmutable $today): ?array
{
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dobStr) !== 1) {
        return null;
    }

    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $dobStr);
    $errors = DateTimeImmutable::getLastErrors();
    if (
        $dt === false ||
        ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
    ) {
        return null;
    }

    if ($dt > $today) {
        return null;
    }

    $age = $today->diff($dt)->y;
    return [$dt, $age];
}

/**
 * Compute maximum allowed DOB (at least 15 years old today).
 */
function compute_max_dob(DateTimeImmutable $today): string
{
    return $today->modify('-15 years')->format('Y-m-d');
}

/**
 * Validate all 16 student registration inputs and declaration checkbox.
 * Returns normalized `$old`, field-keyed `$errors`, `$termsChecked`, and parsed numeric fields.
 *
 * @param array<string, mixed> $input
 * @param array<int, string>   $validCourseNames
 * @return array{0: array<string, string>, 1: array<string, string>, 2: bool, 3: array<string, mixed>}
 */
function validate_student_registration(array $input, array $validCourseNames, DateTimeImmutable $today): array
{
    $keys = [
        'full_name', 'email', 'phone', 'dob', 'gender',
        'address', 'city', 'state', 'pincode',
        'prev_school', 'board_university', 'passing_year', 'percentage',
        'course', 'admission_mode',
    ];

    $old = [];
    foreach ($keys as $key) {
        $old[$key] = trim((string) ($input[$key] ?? ''));
    }

    $password = (string) ($input['password'] ?? '');
    $confirmPassword = (string) ($input['confirm_password'] ?? '');
    $termsChecked = isset($input['terms']) && (string) $input['terms'] !== '';
    $errors = [];

    // 1. Personal Details
    if (strlen($old['full_name']) < 3 || preg_match(SMARTAPPLY_NAME_REGEX, $old['full_name']) !== 1) {
        $errors['full_name'] = 'Enter a valid full name (at least 3 alphabetic characters).';
    }
    if (!is_valid_email($old['email'])) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if (preg_match(SMARTAPPLY_PHONE_REGEX, $old['phone']) !== 1) {
        $errors['phone'] = 'Enter a valid 10-digit mobile number.';
    }
    if ($old['dob'] === '') {
        $errors['dob'] = 'Date of birth is required.';
    } else {
        $dobParsed = parse_valid_dob_and_age($old['dob'], $today);
        if ($dobParsed === null) {
            $errors['dob'] = 'Invalid date format or applicant age outside valid range.';
        } else {
            [, $age] = $dobParsed;
            if ($age < 15 || $age > 65) {
                $errors['dob'] = 'Applicant age must be between 15 and 65 years.';
            }
        }
    }
    if (!in_array($old['gender'], SMARTAPPLY_ALLOWED_GENDERS, true)) {
        $errors['gender'] = 'Please select a valid gender option.';
    }

    // 2. Residential Address
    if (strlen($old['address']) < 8) {
        $errors['address'] = 'Enter your complete street / residential address.';
    }
    if (strlen($old['city']) < 2) {
        $errors['city'] = 'City is required.';
    }
    if (strlen($old['state']) < 2) {
        $errors['state'] = 'State is required.';
    }
    if (preg_match(SMARTAPPLY_PINCODE_REGEX, $old['pincode']) !== 1) {
        $errors['pincode'] = 'Enter a valid 6-digit PIN code.';
    }

    // 3. Academic Details
    if (strlen($old['prev_school']) < 2) {
        $errors['prev_school'] = 'Previous school or college name is required.';
    }
    if (strlen($old['board_university']) < 2) {
        $errors['board_university'] = 'Board or university name is required.';
    }

    $maxYear = (int) $today->format('Y') + 1;
    $passingYear = filter_var($old['passing_year'], FILTER_VALIDATE_INT);
    if ($passingYear === false || $passingYear < 1995 || $passingYear > $maxYear) {
        $errors['passing_year'] = 'Enter a valid passing year (1995 - ' . $maxYear . ').';
        $passingYear = null;
    }

    $percentage = is_numeric($old['percentage']) ? (float) $old['percentage'] : null;
    if ($percentage === null || $percentage < 0.0 || $percentage > 100.0) {
        $errors['percentage'] = 'Enter a percentage between 0 and 100.';
        $percentage = null;
    }

    // 4. Course & Security
    if (!in_array($old['course'], $validCourseNames, true)) {
        $errors['course'] = 'Please choose a valid course from the list.';
    }
    if (!in_array($old['admission_mode'], SMARTAPPLY_ALLOWED_MODES, true)) {
        $errors['admission_mode'] = 'Please choose a valid admission mode.';
    }

    if (!is_strong_password($password, 8)) {
        $errors['password'] = 'Password must be at least 8 characters and include letters and numbers.';
    }
    if ($password !== $confirmPassword) {
        $errors['confirm_password'] = 'Password and Confirm Password do not match.';
    }
    if (!$termsChecked) {
        $errors['terms'] = 'You must agree to the applicant declaration before submitting.';
    }

    $parsed = [
        'passing_year' => $passingYear,
        'percentage'   => $percentage !== null ? round($percentage, 2) : null,
        'password'     => $password,
    ];

    return [$old, $errors, $termsChecked, $parsed];
}
