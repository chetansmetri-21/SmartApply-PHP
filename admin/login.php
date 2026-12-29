<?php
/**
 * SmartApply – Administrator Portal Login (/admin/login)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (is_admin_logged_in()) {
    redirect_to('admin/dashboard.php');
}

$pdo = get_db();
$needsInitialSetup = !smartapply_is_initial_setup_completed($pdo);
$identifier = '';
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $identifier = trim((string) ($_POST['identifier'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($needsInitialSetup) {
        $error = 'No administrator account is configured yet. Complete initial setup before signing in.';
    } elseif (!verify_csrf_token()) {
        $error = 'Security verification failed. Please reload the page and try again.';
    } elseif ($identifier === '' || $password === '') {
        $error = 'Please enter both username/email and password.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT id, full_name, username, email, password_hash, role
             FROM admins
             WHERE username = ? OR LOWER(email) = LOWER(?)
             LIMIT 1'
        );
        $stmt->execute([$identifier, $identifier]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, (string) $admin['password_hash'])) {
            login_admin_session($admin);
            set_flash("Signed in as {$admin['full_name']} ({$admin['role']}).", 'success');
            redirect_to('admin/dashboard.php');
        }

        $error = 'Invalid administrator credentials.';
    }
}

$pageTitle = 'Admin Login – SmartApply';
$activeNav = 'admin';
$isAdminNav = true;

require_once dirname(__DIR__) . '/includes/header.php';
?>
<main class="container auth-wrapper">
    <div class="card card-elevated animate-fade-up">
        <div class="text-center mb-24">
            <span class="section-eyebrow">University Administration</span>
            <h1 class="section-title mb-0">Admin Portal Login</h1>
            <p class="text-muted mt-12 mb-0">Authorized admissions staff only.</p>
        </div>

        <?php if ($needsInitialSetup): ?>
            <div class="alert alert-warning" role="alert">
                <div>
                    <strong>Initial Administrator Setup Required:</strong>
                    <span>No administrator account exists yet. Configure <code>ADMIN_EMAIL</code> / <code>ADMIN_PASSWORD</code> environment variables or run the one-time setup wizard.</span>
                    <div class="mt-12">
                        <a href="<?= e(url_path('setup.php')) ?>" class="btn btn-primary btn-sm">Complete One-Time Setup &rarr;</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error" role="alert">
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <form id="adminLoginForm" action="<?= e(url_path('admin/login.php')) ?>" method="POST" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="form-group">
                <label for="adminIdentifier" class="form-label">Admin Username or Email <span class="required-star">*</span></label>
                <input type="text" id="adminIdentifier" name="identifier" data-required="true"
                       class="form-control" value="<?= e($identifier) ?>"
                       placeholder="Enter admin username or email" required>
                <span class="field-error"></span>
            </div>

            <div class="form-group">
                <label for="adminPassword" class="form-label">Password <span class="required-star">*</span></label>
                <div class="input-password-wrap">
                    <input type="password" id="adminPassword" name="password" data-required="true"
                           class="form-control" placeholder="Enter administrator password" required>
                    <button type="button" class="toggle-password-btn js-toggle-password" data-target="#adminPassword">Show</button>
                </div>
                <span class="field-error"></span>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg mt-16">Access Admin Dashboard</button>
        </form>

        <div class="mt-24 text-center">
            <p class="field-hint mb-16">Administrator accounts are provisioned via environment variables or one-time setup.</p>
            <a href="<?= e(url_path('login.php')) ?>" class="btn btn-outline btn-sm">&larr; Back to Student Login</a>
        </div>
    </div>
</main>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
