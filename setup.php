<?php
/**
 * SmartApply – One-Time Initial Administrator Setup (/setup & /setup.php)
 *
 * Permanently locks itself once an administrator has been created (via environment
 * variables or this one-time wizard) so initial accounts are never recreated on restarts.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pdo = get_db();
$setupCompleted = smartapply_is_initial_setup_completed($pdo);
$requiredToken = smartapply_env('SETUP_TOKEN');

$old = [
    'full_name' => '',
    'username'  => '',
    'email'     => '',
    'role'      => 'Chief Admissions Officer',
];
$errors = [];

if ($setupCompleted) {
    http_response_code(403);
} elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $old = [
        'full_name' => trim((string) ($_POST['full_name'] ?? '')),
        'username'  => trim((string) ($_POST['username'] ?? '')),
        'email'     => trim((string) ($_POST['email'] ?? '')),
        'role'      => trim((string) ($_POST['role'] ?? 'Chief Admissions Officer')),
    ];
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
    $submittedToken = (string) ($_POST['setup_token'] ?? '');

    if (!verify_csrf_token()) {
        $errors['general'] = 'Security verification failed. Please reload the page and try again.';
    } elseif ($requiredToken !== null && !hash_equals($requiredToken, $submittedToken)) {
        $errors['setup_token'] = 'Invalid setup verification token.';
    } elseif ($password !== $confirmPassword) {
        $errors['confirm_password'] = 'Password and Confirm Password do not match.';
    } else {
        try {
            $errors = smartapply_create_initial_admin(
                $pdo,
                $old['full_name'],
                $old['username'],
                $old['email'],
                $password,
                $old['role']
            );
        } catch (RuntimeException $ex) {
            $setupCompleted = true;
            http_response_code(403);
            $errors['general'] = $ex->getMessage();
        } catch (PDOException $ex) {
            if (is_unique_violation_exception($ex)) {
                $errors['general'] = 'An administrator with that username or email already exists.';
            } else {
                throw $ex;
            }
        }

        if (!$setupCompleted && empty($errors)) {
            session_regenerate_id(true);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            set_flash('Initial administrator account created. Setup is now locked; please sign in.', 'success');
            redirect_to('admin/login.php');
        }
    }
}

$pageTitle = 'Initial Administrator Setup – SmartApply';
$activeNav = 'admin';
$isAdminNav = true;

require_once __DIR__ . '/includes/header.php';
?>
<main class="container auth-wrapper">
    <div class="card card-elevated animate-fade-up">
        <div class="text-center mb-24">
            <span class="section-eyebrow">One-Time Setup</span>
            <h1 class="section-title mb-0">Initial Administrator Setup</h1>
            <p class="text-muted mt-12 mb-0">
                Configure the first admissions administrator account for <?= e(SMARTAPPLY_NAME) ?>.
            </p>
        </div>

        <?php if ($setupCompleted): ?>
            <div class="alert alert-warning" role="alert">
                <span>
                    Initial setup has already been completed and is permanently locked.
                    Existing administrator accounts are not recreated on restart.
                </span>
            </div>
            <div class="mt-24 text-center">
                <a href="<?= e(url_path('admin/login.php')) ?>" class="btn btn-primary btn-block">Go to Admin Login</a>
            </div>
        <?php else: ?>
            <?php if (!empty($errors['general'])): ?>
                <div class="alert alert-error" role="alert">
                    <span><?= e($errors['general']) ?></span>
                </div>
            <?php else: ?>
                <div class="alert alert-info mb-20">
                    <span>
                        No default passwords are installed. Once submitted, this page permanently locks itself.
                    </span>
                </div>
            <?php endif; ?>

            <form id="adminSetupForm" action="<?= e(url_path('setup.php')) ?>" method="POST" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                <?php if ($requiredToken !== null): ?>
                    <div class="form-group">
                        <label for="setupToken" class="form-label">Setup Verification Token <span class="required-star">*</span></label>
                        <input type="password" id="setupToken" name="setup_token"
                               class="form-control <?= isset($errors['setup_token']) ? 'is-invalid' : '' ?>"
                               autocomplete="off" placeholder="Enter configured SETUP_TOKEN" required>
                        <span class="field-error"><?= e($errors['setup_token'] ?? '') ?></span>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="setupFullName" class="form-label">Full Name <span class="required-star">*</span></label>
                    <input type="text" id="setupFullName" name="full_name"
                           class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>"
                           value="<?= e($old['full_name']) ?>" placeholder="Admissions Officer Name" required>
                    <span class="field-error"><?= e($errors['full_name'] ?? '') ?></span>
                </div>

                <div class="form-group">
                    <label for="setupUsername" class="form-label">Admin Username <span class="required-star">*</span></label>
                    <input type="text" id="setupUsername" name="username"
                           class="form-control <?= isset($errors['username']) ? 'is-invalid' : '' ?>"
                           value="<?= e($old['username']) ?>" placeholder="Choose administrator username" required>
                    <span class="field-error"><?= e($errors['username'] ?? '') ?></span>
                </div>

                <div class="form-group">
                    <label for="setupEmail" class="form-label">Admin Email <span class="required-star">*</span></label>
                    <input type="email" id="setupEmail" name="email"
                           class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                           value="<?= e($old['email']) ?>" placeholder="admin@institution.edu" required>
                    <span class="field-error"><?= e($errors['email'] ?? '') ?></span>
                </div>

                <div class="form-group">
                    <label for="setupRole" class="form-label">Role Title</label>
                    <input type="text" id="setupRole" name="role"
                           class="form-control" value="<?= e($old['role']) ?>"
                           placeholder="Chief Admissions Officer">
                </div>

                <div class="form-group">
                    <label for="setupPassword" class="form-label">Administrator Password <span class="required-star">*</span></label>
                    <div class="input-password-wrap">
                        <input type="password" id="setupPassword" name="password"
                               class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                               autocomplete="new-password" placeholder="Minimum 10 characters (letters + numbers)" required>
                        <button type="button" class="toggle-password-btn js-toggle-password" data-target="#setupPassword">Show</button>
                    </div>
                    <span class="field-error"><?= e($errors['password'] ?? '') ?></span>
                </div>

                <div class="form-group">
                    <label for="setupConfirmPassword" class="form-label">Confirm Password <span class="required-star">*</span></label>
                    <div class="input-password-wrap">
                        <input type="password" id="setupConfirmPassword" name="confirm_password"
                               class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                               autocomplete="new-password" placeholder="Re-enter administrator password" required>
                        <button type="button" class="toggle-password-btn js-toggle-password" data-target="#setupConfirmPassword">Show</button>
                    </div>
                    <span class="field-error"><?= e($errors['confirm_password'] ?? '') ?></span>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg mt-16">Create Administrator &amp; Lock Setup</button>
            </form>
        <?php endif; ?>
    </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
