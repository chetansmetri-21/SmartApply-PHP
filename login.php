<?php
/**
 * SmartApply – Student Portal Login (/login & /login.php)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (is_student_logged_in()) {
    redirect_to('dashboard.php');
}

$email = '';
$error = '';
$newAppId = trim((string) ($_GET['app_id'] ?? ''));

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!verify_csrf_token()) {
        $error = 'Security verification failed. Please reload the page and try again.';
    } elseif (!is_valid_email($email) || $password === '') {
        $error = 'Please enter a valid email address and password.';
    } else {
        $pdo = get_db();
        $stmt = $pdo->prepare(
            'SELECT id, application_id, full_name, email, password_hash FROM students WHERE LOWER(email) = LOWER(?) LIMIT 1'
        );
        $stmt->execute([$email]);
        $student = $stmt->fetch();

        if ($student && password_verify($password, (string) $student['password_hash'])) {
            login_student_session($student);
            set_flash("Welcome back, {$student['full_name']}!", 'success');
            redirect_to('dashboard.php');
        }

        $error = 'Invalid email address or password. Please check your credentials and try again.';
    }
}

$pageTitle = 'Student Login – SmartApply';
$activeNav = 'login';

require_once __DIR__ . '/includes/header.php';
?>
<main class="container auth-wrapper">
    <div class="card card-elevated animate-fade-up">
        <div class="text-center mb-24">
            <span class="section-eyebrow">Student Portal</span>
            <h1 class="section-title mb-0">Student Login</h1>
            <p class="text-muted mt-12 mb-0">Sign in to view your submitted application and admission status.</p>
        </div>

        <?php if ($newAppId !== ''): ?>
            <div class="alert alert-info">
                <span>Your generated Application ID is <strong><?= e($newAppId) ?></strong>. Log in using your registered email and password.</span>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error" role="alert">
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <form id="loginForm" action="<?= e(url_path('login.php')) ?>" method="POST" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="form-group">
                <label for="loginEmail" class="form-label">Registered Email Address <span class="required-star">*</span></label>
                <input type="email" id="loginEmail" name="email" data-required="true"
                       class="form-control" value="<?= e($email) ?>"
                       placeholder="Enter your registered email" required>
                <span class="field-error"></span>
            </div>

            <div class="form-group">
                <label for="loginPassword" class="form-label">Password <span class="required-star">*</span></label>
                <div class="input-password-wrap">
                    <input type="password" id="loginPassword" name="password" data-required="true"
                           class="form-control" placeholder="Enter your password" required>
                    <button type="button" class="toggle-password-btn js-toggle-password" data-target="#loginPassword">Show</button>
                </div>
                <span class="field-error"></span>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg mt-16">Log In to Dashboard</button>
        </form>

        <div class="mt-24 text-center">
            <p class="text-muted mb-16">New applicant? <a href="<?= e(url_path('register.php')) ?>"><strong>Register Online Now</strong></a></p>
            <p class="field-hint mb-0">Are you a university admissions officer? <a href="<?= e(url_path('admin/login.php')) ?>"><strong>Admin Login &rarr;</strong></a></p>
        </div>
    </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
