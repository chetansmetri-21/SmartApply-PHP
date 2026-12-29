<?php
/**
 * SmartApply – Shared HTML5 Institutional Footer & Client Scripts
 */

declare(strict_types=1);
?>
    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col footer-brand-col">
                    <a href="<?= e(url_path('index.php')) ?>" class="footer-logo">
                        <span class="brand-mark brand-mark-sm" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                                <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                            </svg>
                        </span>
                        <span><strong><?= e(SMARTAPPLY_NAME) ?></strong> &bull; Admissions Portal</span>
                    </a>
                    <p class="footer-desc">
                        Official online student registration and admissions management system for
                        <?= e(SMARTAPPLY_UNIVERSITY) ?>. Designed for transparent, paperless academic enrollment.
                    </p>
                </div>

                <div class="footer-col">
                    <h4>Portal Navigation</h4>
                    <ul class="footer-links">
                        <li><a href="<?= e(url_path('index.php')) ?>">Home</a></li>
                        <li><a href="<?= e(url_path('index.php') . '#about') ?>">About Admissions</a></li>
                        <li><a href="<?= e(url_path('index.php') . '#courses') ?>">Available Courses</a></li>
                        <li><a href="<?= e(url_path('index.php') . '#contact') ?>">Contact Helpdesk</a></li>
                    </ul>
                </div>

                <div class="footer-col">
                    <h4>Student &amp; Staff Access</h4>
                    <ul class="footer-links">
                        <li><a href="<?= e(url_path('register.php')) ?>">New Student Registration</a></li>
                        <li><a href="<?= e(url_path('login.php')) ?>">Student Login</a></li>
                        <li><a href="<?= e(url_path('dashboard.php')) ?>">Student Dashboard</a></li>
                        <li><a href="<?= e(url_path('admin/login.php')) ?>">Administrator Portal</a></li>
                    </ul>
                </div>

                <div class="footer-col">
                    <h4>Admissions Office</h4>
                    <ul class="footer-contact-list">
                        <li>Academic Block A, University Campus</li>
                        <li>Bengaluru - 560001, Karnataka</li>
                        <li>Phone: +91 80 4123 8900</li>
                        <li>Email: admissions@smartapply.edu</li>
                    </ul>
                </div>
            </div>

            <div class="footer-bottom">
                <p>&copy; <?= e(date('Y')) ?> <?= e(SMARTAPPLY_NAME) ?> &mdash; <?= e(SMARTAPPLY_UNIVERSITY) ?>. Web Technology Lab Project.</p>
                <p class="footer-tech">Built with HTML5, CSS3, JavaScript, jQuery, PHP &amp; SQL</p>
            </div>
        </div>
    </footer>

    <!-- Local jQuery 3.7.1 + Portal Interactive Scripts -->
    <script src="<?= e(url_path('static/js/jquery-3.7.1.min.js')) ?>"></script>
    <script src="<?= e(url_path('static/js/main.js')) ?>"></script>
</body>
</html>
