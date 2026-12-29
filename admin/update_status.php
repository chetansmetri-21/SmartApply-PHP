<?php
/**
 * SmartApply – Admin Status & Remarks Update Endpoint (POST)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

enforce_post_method();
require_admin_login();

$rawId = trim((string) ($_POST['student_id'] ?? ''));
$studentId = filter_var($rawId, FILTER_VALIDATE_INT);
$studentId = ($studentId !== false && $studentId > 0) ? $studentId : 0;

$status = trim((string) ($_POST['status'] ?? ''));
$remarks = trim((string) ($_POST['admin_remarks'] ?? ''));
if (function_exists('mb_substr')) {
    $remarks = mb_substr($remarks, 0, 255, 'UTF-8');
} else {
    $remarks = substr($remarks, 0, 255);
}
$returnTo = trim((string) ($_POST['return_to'] ?? 'dashboard'));

$redirectNext = static function () use ($returnTo, $studentId): never {
    if ($returnTo === 'view' && $studentId > 0) {
        redirect_to('admin/view_student.php', ['id' => $studentId]);
    }
    redirect_to('admin/dashboard.php');
};

if (!verify_csrf_token()) {
    set_flash('Security verification failed. Please try again.', 'error');
    $redirectNext();
}

if ($studentId <= 0 || !in_array($status, SMARTAPPLY_ALLOWED_STATUSES, true)) {
    set_flash('Invalid student ID or application status selected.', 'error');
    $redirectNext();
}

$pdo = get_db();
$stmt = $pdo->prepare(
    'UPDATE students
     SET status = ?, admin_remarks = ?, updated_at = CURRENT_TIMESTAMP
     WHERE id = ?'
);
$stmt->execute([$status, $remarks !== '' ? $remarks : null, $studentId]);

if ($stmt->rowCount() > 0) {
    set_flash("Application status updated to \"{$status}\" successfully.", 'success');
    $redirectNext();
}

set_flash('Student application record was not found.', 'warning');
redirect_to('admin/dashboard.php');
