<?php
/**
 * SmartApply – Shared HTML5 Layout Header, Utility Bar, Navbar & Flash Alerts
 *
 * Expects optional view variables:
 *   $pageTitle  (string)
 *   $activeNav  (string: 'home'|'register'|'login'|'dashboard'|'admin')
 *   $isAdminNav (bool)
 */

declare(strict_types=1);

$resolvedTitle = $pageTitle ?? (SMARTAPPLY_NAME . ' – ' . SMARTAPPLY_TAGLINE);
$activeNav = $activeNav ?? '';
$isAdminNav = $isAdminNav ?? false;
$flashes = consume_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="SmartApply – Online Student Registration Portal for university admissions, course applications, and live application tracking.">
    <title><?= e($resolvedTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url_path('static/css/style.css')) ?>">
</head>
<body>
    <!-- Top University Utility Bar -->
    <div class="top-utility-bar">
        <div class="container top-utility-inner">
            <div class="utility-left">
                <span class="utility-badge">Admissions Open <?= e(SMARTAPPLY_ACADEMIC_YEAR) ?></span>
                <span class="utility-text">Admissions Helpline: +91 80 4123 8900 &bull; admissions@smartapply.edu</span>
            </div>
            <div class="utility-right">
                <?php if (is_admin_logged_in()): ?>
                    <a href="<?= e(url_path('admin/dashboard.php')) ?>" class="utility-link">Admin Dashboard</a>
                    <span class="utility-sep">|</span>
                    <a href="<?= e(url_path('admin/logout.php')) ?>" class="utility-link">Admin Logout</a>
                <?php else: ?>
                    <a href="<?= e(url_path('admin/login.php')) ?>" class="utility-link">Admin Portal</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Main Sticky Navigation -->
    <header class="site-header" id="siteHeader">
        <div class="container navbar-inner">
            <a href="<?= e(url_path('index.php')) ?>" class="brand-logo" aria-label="SmartApply Home">
                <span class="brand-mark" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                        <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                    </svg>
                </span>
                <span class="brand-text">
                    <strong><?= e(SMARTAPPLY_NAME) ?></strong>
                    <small>University Portal</small>
                </span>
            </a>

            <button type="button" class="nav-toggle" id="navToggle" aria-label="Toggle navigation menu" aria-expanded="false">
                <span></span>
                <span></span>
                <span></span>
            </button>

            <nav class="main-nav" id="mainNav" aria-label="Primary Navigation">
                <ul class="nav-list">
                    <li>
                        <a href="<?= e(url_path('index.php')) ?>" class="nav-link <?= $activeNav === 'home' ? 'active' : '' ?>">Home</a>
                    </li>
                    <li>
                        <a href="<?= e(url_path('index.php') . '#about') ?>" class="nav-link">About</a>
                    </li>
                    <li>
                        <a href="<?= e(url_path('index.php') . '#courses') ?>" class="nav-link">Courses</a>
                    </li>
                    <li>
                        <a href="<?= e(url_path('register.php')) ?>" class="nav-link <?= $activeNav === 'register' ? 'active' : '' ?>">Register</a>
                    </li>
                    <?php if (is_student_logged_in()): ?>
                        <li>
                            <a href="<?= e(url_path('dashboard.php')) ?>" class="nav-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
                        </li>
                    <?php else: ?>
                        <li>
                            <a href="<?= e(url_path('login.php')) ?>" class="nav-link <?= $activeNav === 'login' ? 'active' : '' ?>">Login</a>
                        </li>
                    <?php endif; ?>
                    <li>
                        <a href="<?= e(url_path('index.php') . '#contact') ?>" class="nav-link">Contact</a>
                    </li>
                </ul>

                <div class="nav-cta-group">
                    <?php if ($isAdminNav && is_admin_logged_in()): ?>
                        <a href="<?= e(url_path('admin/dashboard.php')) ?>" class="btn btn-outline btn-sm">Admin Panel</a>
                        <a href="<?= e(url_path('admin/logout.php')) ?>" class="btn btn-primary btn-sm">Logout</a>
                    <?php elseif (is_student_logged_in()): ?>
                        <a href="<?= e(url_path('dashboard.php')) ?>" class="btn btn-outline btn-sm">My Portal</a>
                        <a href="<?= e(url_path('logout.php')) ?>" class="btn btn-primary btn-sm">Logout</a>
                    <?php else: ?>
                        <a href="<?= e(url_path('login.php')) ?>" class="btn btn-outline btn-sm">Student Login</a>
                        <a href="<?= e(url_path('register.php')) ?>" class="btn btn-primary btn-sm">Apply Now</a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>

    <?php if (!empty($flashes)): ?>
        <div class="container mt-20 no-print">
            <?php foreach ($flashes as $flash): ?>
                <div class="alert alert-<?= e($flash['category']) ?> js-auto-dismiss" role="alert">
                    <span><?= e($flash['message']) ?></span>
                    <button type="button" class="alert-close" aria-label="Close notification">&times;</button>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
