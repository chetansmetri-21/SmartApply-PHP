<?php
/**
 * SmartApply – Admin Student Detail View & Review (/admin/student/<id>)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

require_admin_login();

$studentId = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);
if ($studentId === false || $studentId <= 0) {
    set_flash('Student application record not found.', 'error');
    redirect_to('admin/dashboard.php');
}

$pdo = get_db();
$stmt = $pdo->prepare('SELECT * FROM students WHERE id = ? LIMIT 1');
$stmt->execute([$studentId]);
$student = $stmt->fetch();

if (!$student) {
    set_flash('Student application record not found.', 'error');
    redirect_to('admin/dashboard.php');
}

$pageTitle = 'Student Application Details – SmartApply Admin';
$activeNav = 'admin';
$isAdminNav = true;

require_once dirname(__DIR__) . '/includes/header.php';
?>
<main class="container dashboard-shell">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:20px;" class="no-print">
        <a href="<?= e(url_path('admin/dashboard.php')) ?>" class="btn btn-outline btn-sm">&larr; Back to Admin Dashboard</a>
        <div style="display:flex; gap:10px;">
            <button type="button" onclick="window.print()" class="btn btn-outline btn-sm">Print Record</button>
            <button type="button"
                    class="btn btn-soft-danger btn-sm js-open-delete-modal"
                    data-id="<?= e($student['id']) ?>"
                    data-app-id="<?= e($student['application_id']) ?>"
                    data-name="<?= e($student['full_name']) ?>">
                Delete Student
            </button>
        </div>
    </div>

    <!-- Header Banner -->
    <section class="dashboard-banner animate-fade-up">
        <div class="banner-user">
            <div class="avatar-circle" aria-hidden="true">
                <?= e(get_initials($student['full_name'])) ?>
            </div>
            <div>
                <h1><?= e($student['full_name']) ?></h1>
                <div class="banner-meta">
                    <span>Application ID: <strong><?= e($student['application_id']) ?></strong></span>
                    <span>&bull;</span>
                    <span>Submitted: <strong><?= e(format_datetime($student['created_at'])) ?></strong></span>
                    <span>&bull;</span>
                    <span class="status-badge <?= e(status_badge_class($student['status'])) ?>">
                        <?= e($student['status']) ?>
                    </span>
                </div>
            </div>
        </div>
    </section>

    <section class="dashboard-grid animate-fade-up">
        <div class="card">
            <h2 class="form-section-title">Personal &amp; Address Details</h2>
            <div class="info-list">
                <div class="info-row">
                    <span class="info-key">Full Name</span>
                    <span class="info-val"><?= e($student['full_name']) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-key">Email</span>
                    <span class="info-val"><?= e($student['email']) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-key">Mobile Number</span>
                    <span class="info-val"><?= e($student['phone']) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-key">Date of Birth</span>
                    <span class="info-val"><?= e(format_date($student['dob'])) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-key">Gender</span>
                    <span class="info-val"><?= e($student['gender']) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-key">Full Address</span>
                    <span class="info-val">
                        <?= e($student['address']) ?>, <?= e($student['city']) ?>, <?= e($student['state']) ?> - <?= e($student['pincode']) ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="card">
            <h2 class="form-section-title">Academic &amp; Course Details</h2>
            <div class="info-list">
                <div class="info-row">
                    <span class="info-key">Selected Course</span>
                    <span class="info-val"><?= e($student['course']) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-key">Admission Mode</span>
                    <span class="info-val"><?= e($student['admission_mode']) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-key">Previous Institution</span>
                    <span class="info-val"><?= e($student['prev_school']) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-key">Board / University</span>
                    <span class="info-val"><?= e($student['board_university']) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-key">Passing Year</span>
                    <span class="info-val"><?= e($student['passing_year']) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-key">Aggregate Percentage</span>
                    <span class="info-val"><?= e(number_format((float) $student['percentage'], 2)) ?>%</span>
                </div>
            </div>
        </div>
    </section>

    <!-- Status Update Form -->
    <section class="card mt-24 animate-fade-up no-print">
        <h2 class="form-section-title">Review &amp; Update Application Decision</h2>
        <form action="<?= e(url_path('admin/update_status.php')) ?>" method="POST">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="student_id" value="<?= e($student['id']) ?>">
            <input type="hidden" name="return_to" value="view">

            <div class="form-grid">
                <div class="form-group">
                    <label for="detailStatus" class="form-label">Application Status</label>
                    <select id="detailStatus" name="status" class="form-control" required>
                        <?php foreach (SMARTAPPLY_ALLOWED_STATUSES as $st): ?>
                            <option value="<?= e($st) ?>" <?= $student['status'] === $st ? 'selected' : '' ?>>
                                <?= e($st) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="detailRemarks" class="form-label">Admissions Officer Remarks</label>
                    <input type="text" id="detailRemarks" name="admin_remarks" class="form-control" maxlength="255"
                           value="<?= e($student['admin_remarks'] ?? '') ?>"
                           placeholder="Optional remarks shown on student dashboard">
                </div>
            </div>

            <div class="mt-20">
                <button type="submit" class="btn btn-primary">Update Application Status</button>
            </div>
        </form>
    </section>
</main>

<?php require_once dirname(__DIR__) . '/includes/admin_delete_modal.php'; ?>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
