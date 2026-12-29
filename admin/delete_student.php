<?php
/**
 * SmartApply – Admin Student Record Deletion Endpoint (POST)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

enforce_post_method();
require_admin_login();

if (!verify_csrf_token()) {
    set_flash('Security verification failed. Please try again.', 'error');
    redirect_to('admin/dashboard.php');
}

$studentId = filter_var(trim((string) ($_POST['student_id'] ?? '')), FILTER_VALIDATE_INT);
$studentId = ($studentId !== false && $studentId > 0) ? $studentId : 0;

if ($studentId <= 0) {
    set_flash('Invalid student record selected for deletion.', 'error');
    redirect_to('admin/dashboard.php');
}

$pdo = get_db();
$stmt = $pdo->prepare('DELETE FROM students WHERE id = ?');
$stmt->execute([$studentId]);

if ($stmt->rowCount() > 0) {
    set_flash('Student registration record deleted permanently.', 'success');
} else {
    set_flash('Student record was not found or already deleted.', 'warning');
}

redirect_to('admin/dashboard.php');
