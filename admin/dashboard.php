<?php
/**
 * SmartApply – Admissions Admin Dashboard (/admin/dashboard)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

require_admin_login();

$pdo = get_db();
$coursesList = get_active_courses($pdo);

$searchQuery = trim((string) ($_GET['q'] ?? ''));
$courseFilter = trim((string) ($_GET['course'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));
if (!in_array($statusFilter, SMARTAPPLY_ALLOWED_STATUSES, true)) {
    $statusFilter = '';
}

$stats = $pdo->query(
    "SELECT
        COUNT(*) AS total,
        COALESCE(SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END), 0) AS pending,
        COALESCE(SUM(CASE WHEN status = 'Under Review' THEN 1 ELSE 0 END), 0) AS under_review,
        COALESCE(SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END), 0) AS approved,
        COALESCE(SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END), 0) AS rejected
     FROM students"
)->fetch();

$sql = 'SELECT id, application_id, full_name, email, phone, city,
               percentage, course, admission_mode, status, admin_remarks, created_at
        FROM students
        WHERE 1=1';
$params = [];

if ($searchQuery !== '') {
    $likeOp = is_pgsql_pdo($pdo) ? 'ILIKE' : 'LIKE';
    $sql .= " AND (application_id {$likeOp} ? OR full_name {$likeOp} ? OR email {$likeOp} ? OR phone {$likeOp} ? OR city {$likeOp} ?)";
    $like = '%' . $searchQuery . '%';
    array_push($params, $like, $like, $like, $like, $like);
}
if ($courseFilter !== '') {
    $sql .= ' AND course = ?';
    $params[] = $courseFilter;
}
if ($statusFilter !== '') {
    $sql .= ' AND status = ?';
    $params[] = $statusFilter;
}

$sql .= ' ORDER BY created_at DESC, id DESC';

$stuStmt = $pdo->prepare($sql);
$stuStmt->execute($params);
$students = $stuStmt->fetchAll();

$inquiries = $pdo->query(
    'SELECT id, name, email, subject, message, created_at
     FROM contact_messages
     ORDER BY created_at DESC, id DESC
     LIMIT 10'
)->fetchAll();

$pageTitle = 'Admin Dashboard – SmartApply';
$activeNav = 'admin';
$isAdminNav = true;

require_once dirname(__DIR__) . '/includes/header.php';
?>
<main class="container dashboard-shell">
    <!-- Admin Header Banner -->
    <section class="dashboard-banner animate-fade-up">
        <div class="banner-user">
            <div class="avatar-circle" aria-hidden="true">
                <?= e(get_initials((string) ($_SESSION['admin_name'] ?? 'Admin'))) ?>
            </div>
            <div>
                <h1>Admissions Admin Dashboard</h1>
                <div class="banner-meta">
                    <span>Signed in as: <strong><?= e($_SESSION['admin_name'] ?? 'Administrator') ?></strong></span>
                    <span>&bull;</span>
                    <span><?= e($_SESSION['admin_role'] ?? 'Admissions Officer') ?></span>
                </div>
            </div>
        </div>

        <div class="banner-actions">
            <a href="<?= e(url_path('index.php')) ?>" class="btn btn-white btn-sm">View Public Portal</a>
            <a href="<?= e(url_path('admin/logout.php')) ?>" class="btn btn-ghost-white btn-sm">Admin Logout</a>
        </div>
    </section>

    <!-- KPI Cards -->
    <section class="kpi-grid animate-fade-up">
        <div class="kpi-card">
            <span class="kpi-label">Total Applications</span>
            <span class="kpi-value"><?= e($stats['total'] ?? 0) ?></span>
        </div>
        <div class="kpi-card kpi-pending">
            <span class="kpi-label">Pending</span>
            <span class="kpi-value"><?= e($stats['pending'] ?? 0) ?></span>
        </div>
        <div class="kpi-card kpi-review">
            <span class="kpi-label">Under Review</span>
            <span class="kpi-value"><?= e($stats['under_review'] ?? 0) ?></span>
        </div>
        <div class="kpi-card kpi-approved">
            <span class="kpi-label">Approved</span>
            <span class="kpi-value"><?= e($stats['approved'] ?? 0) ?></span>
        </div>
        <div class="kpi-card kpi-rejected">
            <span class="kpi-label">Rejected</span>
            <span class="kpi-value"><?= e($stats['rejected'] ?? 0) ?></span>
        </div>
    </section>

    <!-- Students Management Card -->
    <section class="card card-elevated animate-fade-up mb-24">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:20px;">
            <div>
                <h2 class="mb-0" style="font-size:1.3rem; color:var(--royal-900);">Registered Student Applications</h2>
                <p class="text-muted mb-0" style="font-size:0.88rem;">
                    Showing <strong id="liveFilterCount"><?= count($students) ?></strong> matching student record(s).
                </p>
            </div>
        </div>

        <!-- Search & Filter Form -->
        <form action="<?= e(url_path('admin/dashboard.php')) ?>" method="GET" class="filter-toolbar">
            <div class="form-group">
                <label for="adminSearchInput" class="form-label">Search Student</label>
                <input type="text" id="adminSearchInput" name="q" class="form-control"
                       value="<?= e($searchQuery) ?>"
                       placeholder="Search by Application ID, Name, Email, Phone, or City...">
            </div>

            <div class="form-group">
                <label for="filterCourse" class="form-label">Filter by Course</label>
                <select id="filterCourse" name="course" class="form-control">
                    <option value="">All Courses</option>
                    <?php foreach ($coursesList as $c): ?>
                        <option value="<?= e($c['course_name']) ?>" <?= $courseFilter === $c['course_name'] ? 'selected' : '' ?>>
                            <?= e($c['course_code']) ?> &mdash; <?= e($c['course_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="filterStatus" class="form-label">Filter by Status</label>
                <select id="filterStatus" name="status" class="form-control">
                    <option value="">All Statuses</option>
                    <?php foreach (SMARTAPPLY_ALLOWED_STATUSES as $st): ?>
                        <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>>
                            <?= e($st) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="display:flex; gap:8px;">
                <button type="submit" class="btn btn-primary">Apply Filter</button>
                <a href="<?= e(url_path('admin/dashboard.php')) ?>" class="btn btn-outline">Reset</a>
            </div>
        </form>

        <!-- Registered Students Table -->
        <div class="table-responsive">
            <table class="data-table" id="studentsTable">
                <thead>
                    <tr>
                        <th>Application ID</th>
                        <th>Student Details</th>
                        <th>Selected Course</th>
                        <th>Marks (%)</th>
                        <th>Submitted On</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted" style="padding:36px;">
                                No student applications match your current search or filter criteria.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($students as $student): ?>
                            <tr class="student-row">
                                <td>
                                    <span class="app-id-pill"><?= e($student['application_id']) ?></span>
                                </td>
                                <td>
                                    <strong><?= e($student['full_name']) ?></strong><br>
                                    <span class="text-muted" style="font-size:0.82rem;"><?= e($student['email']) ?></span><br>
                                    <span class="text-muted" style="font-size:0.8rem;"><?= e($student['phone']) ?> &bull; <?= e($student['city']) ?></span>
                                </td>
                                <td>
                                    <strong><?= e($student['course']) ?></strong><br>
                                    <span class="text-muted" style="font-size:0.8rem;"><?= e($student['admission_mode']) ?></span>
                                </td>
                                <td>
                                    <strong><?= e(number_format((float) $student['percentage'], 2)) ?>%</strong>
                                </td>
                                <td>
                                    <?= e(format_date($student['created_at'])) ?>
                                </td>
                                <td>
                                    <span class="status-badge <?= e(status_badge_class($student['status'])) ?>">
                                        <?= e($student['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="<?= e(url_path('admin/view_student.php', ['id' => $student['id']])) ?>" class="btn btn-outline btn-sm">
                                            View
                                        </a>
                                        <button type="button"
                                                class="btn btn-soft-blue btn-sm js-open-status-modal"
                                                data-id="<?= e($student['id']) ?>"
                                                data-app-id="<?= e($student['application_id']) ?>"
                                                data-name="<?= e($student['full_name']) ?>"
                                                data-status="<?= e($student['status']) ?>"
                                                data-remarks="<?= e($student['admin_remarks'] ?? '') ?>">
                                            Status
                                        </button>
                                        <button type="button"
                                                class="btn btn-soft-danger btn-sm js-open-delete-modal"
                                                data-id="<?= e($student['id']) ?>"
                                                data-app-id="<?= e($student['application_id']) ?>"
                                                data-name="<?= e($student['full_name']) ?>">
                                            Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Recent Contact Inquiries Section -->
    <section class="card animate-fade-up">
        <h2 class="mb-16" style="font-size:1.2rem; color:var(--royal-900);">Recent Contact Desk Inquiries</h2>
        <?php if (empty($inquiries)): ?>
            <p class="text-muted mb-0">No contact inquiries have been submitted yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Sender</th>
                            <th>Subject</th>
                            <th>Message</th>
                            <th>Received</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($inquiries as $inq): ?>
                            <tr>
                                <td>
                                    <strong><?= e($inq['name']) ?></strong><br>
                                    <span class="text-muted" style="font-size:0.82rem;"><?= e($inq['email']) ?></span>
                                </td>
                                <td><strong><?= e($inq['subject']) ?></strong></td>
                                <td><?= e($inq['message']) ?></td>
                                <td><?= e(format_datetime($inq['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>

<!-- Modal 1: Update Application Status -->
<div class="modal-backdrop" id="statusModal" role="dialog" aria-modal="true" aria-labelledby="statusModalTitle">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 id="statusModalTitle">Update Application Status</h3>
            <button type="button" class="modal-close js-close-modal" aria-label="Close modal">&times;</button>
        </div>

        <form action="<?= e(url_path('admin/update_status.php')) ?>" method="POST">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="student_id" id="modalStudentId" value="">
            <input type="hidden" name="return_to" value="dashboard">

            <div class="modal-body">
                <p class="mb-16">Applicant: <strong id="modalStudentLabel"></strong></p>

                <div class="form-group">
                    <label for="modalStatusSelect" class="form-label">Application Status</label>
                    <select id="modalStatusSelect" name="status" class="form-control" required>
                        <?php foreach (SMARTAPPLY_ALLOWED_STATUSES as $st): ?>
                            <option value="<?= e($st) ?>"><?= e($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="modalRemarksInput" class="form-label">Admissions Officer Remarks (Optional)</label>
                    <textarea id="modalRemarksInput" name="admin_remarks" class="form-control"
                              maxlength="255" placeholder="Add review notes or instructions visible to the student..."></textarea>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline js-close-modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Decision</button>
            </div>
        </form>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/admin_delete_modal.php'; ?>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
