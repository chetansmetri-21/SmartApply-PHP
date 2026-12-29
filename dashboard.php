<?php
/**
 * SmartApply – Protected Student Dashboard & Submitted Application Summary (/dashboard)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_student_login();

$pdo = get_db();
$stmt = $pdo->prepare('SELECT * FROM students WHERE id = ? LIMIT 1');
$stmt->execute([(int) $_SESSION['student_id']]);
$student = $stmt->fetch();

if (!$student) {
    logout_student_session();
    set_flash('Unable to locate your student record. Please log in again.', 'error');
    redirect_to('login.php');
}

$courseStmt = $pdo->prepare('SELECT * FROM courses WHERE course_name = ? LIMIT 1');
$courseStmt->execute([$student['course']]);
$courseDetails = $courseStmt->fetch();

$justSubmitted = (($_GET['submitted'] ?? '') === '1');
$isReviewOrDone = in_array($student['status'], ['Under Review', 'Approved', 'Rejected'], true);

$pageTitle = 'Student Dashboard – SmartApply';
$activeNav = 'dashboard';

require_once __DIR__ . '/includes/header.php';
?>
<main class="container dashboard-shell">
    <!-- Student Welcome Banner -->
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
                    <span>Applied: <strong><?= e(format_date($student['created_at'])) ?></strong></span>
                    <span>&bull;</span>
                    <span class="status-badge <?= e(status_badge_class($student['status'])) ?>">
                        Status: <?= e($student['status']) ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="banner-actions no-print">
            <button type="button" onclick="window.print()" class="btn btn-white btn-sm" id="printApplicationBtn">Print Application</button>
            <a href="<?= e(url_path('logout.php')) ?>" class="btn btn-ghost-white btn-sm">Logout</a>
        </div>
    </section>

    <?php if ($justSubmitted): ?>
        <section class="card mb-24 animate-fade-up" id="submittedConfirmationBanner" style="border-left: 5px solid var(--royal-600);">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px;">
                <div>
                    <h2 class="mb-0" style="font-size:1.18rem; color:var(--royal-900);">Submitted Application Summary</h2>
                    <p class="text-muted mb-0" style="font-size:0.92rem; margin-top:4px;">
                        Your online registration has been recorded under Application ID
                        <strong><?= e($student['application_id']) ?></strong>. Verify your submitted details below or print this page for your records.
                    </p>
                </div>
                <button type="button" onclick="window.print()" class="btn btn-primary btn-sm no-print">Print Submitted Application</button>
            </div>
        </section>
    <?php endif; ?>

    <!-- Application Status Tracker -->
    <section class="card tracker-card animate-fade-up">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
            <div>
                <h2 class="mb-0" style="font-size:1.2rem; color:var(--royal-900);">Application Progress Tracker</h2>
                <p class="text-muted mb-0" style="font-size:0.9rem;">Live verification status from the Admissions Cell</p>
            </div>
            <span class="status-badge <?= e(status_badge_class($student['status'])) ?>">
                Current Status: <?= e($student['status']) ?>
            </span>
        </div>

        <div class="tracker-steps">
            <div class="tracker-step is-complete">
                <div class="tracker-step-title">1. Application Submitted</div>
                <p class="tracker-step-desc">Received on <?= e(format_datetime($student['created_at'])) ?>.</p>
            </div>

            <div class="tracker-step <?= $isReviewOrDone ? 'is-complete' : '' ?>">
                <div class="tracker-step-title">2. Academic Verification</div>
                <p class="tracker-step-desc">
                    <?php if ($isReviewOrDone): ?>
                        Application reviewed by the admissions officer.
                    <?php else: ?>
                        Queued for admissions verification.
                    <?php endif; ?>
                </p>
            </div>

            <?php
            $step3Class = '';
            if ($student['status'] === 'Approved') {
                $step3Class = 'is-complete';
            } elseif ($student['status'] === 'Rejected') {
                $step3Class = 'is-rejected';
            }
            ?>
            <div class="tracker-step <?= e($step3Class) ?>">
                <div class="tracker-step-title">3. Final Admission Decision</div>
                <p class="tracker-step-desc">
                    <?php if ($student['status'] === 'Approved'): ?>
                        Congratulations! Your application has been approved for enrollment.
                    <?php elseif ($student['status'] === 'Rejected'): ?>
                        Your application was not approved in this cycle. See remarks below.
                    <?php else: ?>
                        Pending final approval from the Admissions Committee.
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <?php if (!empty($student['admin_remarks'])): ?>
            <div class="alert <?= $student['status'] === 'Rejected' ? 'alert-error' : 'alert-info' ?> mt-20 mb-0">
                <div>
                    <strong>Admissions Officer Remarks:</strong>
                    <span><?= e($student['admin_remarks']) ?></span>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <!-- Detailed Information Grid -->
    <section class="dashboard-grid animate-fade-up">
        <!-- Profile & Contact Card -->
        <div class="card">
            <h3 class="form-section-title">Student Profile &amp; Contact</h3>
            <div class="info-list">
                <div class="info-row">
                    <span class="info-key">Full Name</span>
                    <span class="info-val"><?= e($student['full_name']) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-key">Email Address</span>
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
                    <span class="info-key">Residential Address</span>
                    <span class="info-val">
                        <?= e($student['address']) ?>, <?= e($student['city']) ?>, <?= e($student['state']) ?> - <?= e($student['pincode']) ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Academic & Course Card -->
        <div class="card">
            <h3 class="form-section-title">Course &amp; Academic Details</h3>
            <div class="info-list">
                <div class="info-row">
                    <span class="info-key">Selected Program</span>
                    <span class="info-val"><?= e($student['course']) ?></span>
                </div>
                <?php if ($courseDetails): ?>
                    <div class="info-row">
                        <span class="info-key">Course Code / Duration</span>
                        <span class="info-val"><?= e($courseDetails['course_code']) ?> &bull; <?= e($courseDetails['duration']) ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-key">Annual Program Fee</span>
                        <span class="info-val"><?= e($courseDetails['annual_fee']) ?></span>
                    </div>
                <?php endif; ?>
                <div class="info-row">
                    <span class="info-key">Admission Category</span>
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
                    <span class="info-key">Passing Year &amp; Marks</span>
                    <span class="info-val"><?= e($student['passing_year']) ?> &bull; <?= e(number_format((float) $student['percentage'], 2)) ?>%</span>
                </div>
            </div>
        </div>
    </section>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
