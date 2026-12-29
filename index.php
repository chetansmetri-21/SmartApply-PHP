<?php
/**
 * SmartApply – Public Landing Page (/)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pdo = get_db();
$courses = get_active_courses($pdo);
$totalStudents = (int) $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();

$categories = [];
foreach ($courses as $course) {
    if (!in_array($course['category'], $categories, true)) {
        $categories[] = $course['category'];
    }
}

$pageTitle = 'SmartApply – Online Student Registration Portal';
$activeNav = 'home';

require_once __DIR__ . '/includes/header.php';
?>
<main>
    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container hero-grid">
            <div class="animate-fade-up">
                <div class="hero-pill">
                    <span class="status-dot" aria-hidden="true"></span>
                    <span>Academic Admissions <?= e(SMARTAPPLY_ACADEMIC_YEAR) ?> Open Now</span>
                </div>

                <h1 class="hero-title">
                    Your Gateway to <span>Smart University Admissions</span>
                </h1>

                <p class="hero-subtitle">
                    Apply seamlessly online to undergraduate engineering, computing, and management
                    programs at <?= e(SMARTAPPLY_UNIVERSITY) ?>. Submit your academic profile, receive an
                    instant Application ID, and track your admission decision in real time.
                </p>

                <div class="hero-actions">
                    <?php if (is_student_logged_in()): ?>
                        <a href="<?= e(url_path('dashboard.php')) ?>" class="btn btn-white btn-lg">Go to Student Dashboard</a>
                        <a href="#courses" class="btn btn-ghost-white btn-lg">Explore Courses</a>
                    <?php else: ?>
                        <a href="<?= e(url_path('register.php')) ?>" class="btn btn-white btn-lg">Register for Admission &rarr;</a>
                        <a href="<?= e(url_path('login.php')) ?>" class="btn btn-ghost-white btn-lg">Student Login</a>
                    <?php endif; ?>
                </div>

                <div class="hero-highlights">
                    <div class="hero-highlight-item">
                        <strong><?= count($courses) ?>+</strong>
                        <span>Degree Programs</span>
                    </div>
                    <div class="hero-highlight-item">
                        <strong>100%</strong>
                        <span>Paperless Registration</span>
                    </div>
                    <div class="hero-highlight-item">
                        <strong><?= max($totalStudents, 4) ?>+</strong>
                        <span>Applications Submitted</span>
                    </div>
                    <div class="hero-highlight-item">
                        <strong>Live</strong>
                        <span>Status Tracking</span>
                    </div>
                </div>
            </div>

            <!-- Interactive Overview Card -->
            <div class="hero-card">
                <div class="hero-card-header">
                    <h3>Admissions Quick Overview</h3>
                    <span class="hero-card-tag"><?= e(SMARTAPPLY_ACADEMIC_YEAR) ?></span>
                </div>

                <ul class="hero-checklist">
                    <li>
                        <span class="check-icon">&#10003;</span>
                        <div>
                            <strong>Single-Form Online Registration</strong>
                            <span>Enter personal, residential, and academic details in minutes.</span>
                        </div>
                    </li>
                    <li>
                        <span class="check-icon">&#10003;</span>
                        <div>
                            <strong>Instant Application ID Generation</strong>
                            <span>Receive a unique tracking ID and printable summary immediately upon submission.</span>
                        </div>
                    </li>
                    <li>
                        <span class="check-icon">&#10003;</span>
                        <div>
                            <strong>Secure Student Portal &amp; Hashing</strong>
                            <span>Protected login with cryptographic password hashing and PHP sessions.</span>
                        </div>
                    </li>
                    <li>
                        <span class="check-icon">&#10003;</span>
                        <div>
                            <strong>Real-Time Admin Verification</strong>
                            <span>Track Pending, Under Review, Approved, or Remarks updates live.</span>
                        </div>
                    </li>
                </ul>

                <a href="<?= e(url_path('register.php')) ?>" class="btn btn-primary btn-block">Start Your Application</a>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section class="section section-white" id="about">
        <div class="container">
            <div class="section-header">
                <span class="section-eyebrow">About SmartApply</span>
                <h2 class="section-title">Modern Digital Admissions Built for Students</h2>
                <p class="section-subtitle">
                    SmartApply replaces manual paper forms with an organized, transparent, and
                    secure online enrollment workflow for prospective students and university administrators.
                </p>
            </div>

            <div class="features-grid">
                <article class="feature-card">
                    <div class="feature-icon" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                        </svg>
                    </div>
                    <h3>Guided Registration</h3>
                    <p>Smart client-side jQuery checks paired with strict server-side PHP validation prevent errors before submission.</p>
                </article>

                <article class="feature-card">
                    <div class="feature-icon" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                    </div>
                    <h3>Data Security</h3>
                    <p>Parameterized PDO SQL queries and CSRF protection safeguard every action while PHP bcrypt hashing protects passwords.</p>
                </article>

                <article class="feature-card">
                    <div class="feature-icon" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    </div>
                    <h3>Live Status &amp; Print</h3>
                    <p>View submitted application details immediately, print receipts cleanly in the browser, and check admissions officer remarks.</p>
                </article>

                <article class="feature-card">
                    <div class="feature-icon" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                    </div>
                    <h3>Admin Review Desk</h3>
                    <p>Dedicated administrative dashboard to search applicants, filter courses, update admission status, and manage records.</p>
                </article>
            </div>

            <!-- 4-Step Admission Process -->
            <div class="steps-strip">
                <div class="step-box">
                    <span class="step-num">1</span>
                    <div>
                        <h4>Choose Program</h4>
                        <p>Browse eligible undergraduate programs and intake capacity below.</p>
                    </div>
                </div>
                <div class="step-box">
                    <span class="step-num">2</span>
                    <div>
                        <h4>Register Online</h4>
                        <p>Complete your profile, academic scores, and create your account.</p>
                    </div>
                </div>
                <div class="step-box">
                    <span class="step-num">3</span>
                    <div>
                        <h4>Merit Review</h4>
                        <p>Admissions committee evaluates eligibility and academic records.</p>
                    </div>
                </div>
                <div class="step-box">
                    <span class="step-num">4</span>
                    <div>
                        <h4>Print &amp; Track</h4>
                        <p>Print your submitted application and track live status on your Student Dashboard.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Courses Section -->
    <section class="section section-soft" id="courses">
        <div class="container">
            <div class="section-header">
                <span class="section-eyebrow">Academic Programs</span>
                <h2 class="section-title">Explore Courses Open for <?= e(SMARTAPPLY_ACADEMIC_YEAR) ?></h2>
                <p class="section-subtitle">
                    Filter by discipline and select a course to pre-fill your online student registration form.
                </p>
            </div>

            <div class="filter-tabs" role="tablist" aria-label="Filter courses by category">
                <button type="button" class="filter-tab active" data-category="all">All Programs</button>
                <?php foreach ($categories as $cat): ?>
                    <button type="button" class="filter-tab" data-category="<?= e($cat) ?>"><?= e($cat) ?></button>
                <?php endforeach; ?>
            </div>

            <div class="courses-grid">
                <?php foreach ($courses as $course): ?>
                    <article class="course-card" data-category="<?= e($course['category']) ?>">
                        <div class="course-top">
                            <span class="course-code"><?= e($course['course_code']) ?></span>
                            <span class="course-dept"><?= e($course['department']) ?></span>
                        </div>
                        <h3><?= e($course['course_name']) ?></h3>
                        <p class="course-desc"><?= e($course['description']) ?></p>

                        <div class="course-meta">
                            <div>
                                <span>Duration</span>
                                <strong><?= e($course['duration']) ?></strong>
                            </div>
                            <div>
                                <span>Annual Fee</span>
                                <strong><?= e($course['annual_fee']) ?></strong>
                            </div>
                            <div>
                                <span>Intake Seats</span>
                                <strong><?= e($course['total_seats']) ?> Seats</strong>
                            </div>
                            <div>
                                <span>Category</span>
                                <strong><?= e($course['category']) ?></strong>
                            </div>
                        </div>

                        <p class="field-hint mb-16">
                            <strong>Eligibility:</strong> <?= e($course['eligibility']) ?>
                        </p>

                        <a href="<?= e(url_path('register.php', ['course' => $course['course_name']])) ?>" class="btn btn-primary btn-block">
                            Apply for This Course
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section class="section section-white" id="contact">
        <div class="container">
            <div class="section-header">
                <span class="section-eyebrow">Admissions Helpdesk</span>
                <h2 class="section-title">Have Questions? Get in Touch</h2>
                <p class="section-subtitle">
                    Reach out to our admissions counseling team for guidance on eligibility, course selection, or application status.
                </p>
            </div>

            <div class="contact-grid">
                <div class="contact-info-card">
                    <div>
                        <h3>University Admissions Office</h3>
                        <p>Our dedicated student support team responds to all admission inquiries within 1 business day.</p>

                        <div class="contact-details-list">
                            <div class="contact-detail-item">
                                <span class="contact-detail-icon" aria-hidden="true">&#128205;</span>
                                <div>
                                    <strong>Campus Address</strong>
                                    <span>Academic Block A, <?= e(SMARTAPPLY_UNIVERSITY) ?>, Bengaluru - 560001</span>
                                </div>
                            </div>
                            <div class="contact-detail-item">
                                <span class="contact-detail-icon" aria-hidden="true">&#128222;</span>
                                <div>
                                    <strong>Helpline Number</strong>
                                    <span>+91 80 4123 8900 / +91 98450 11223</span>
                                </div>
                            </div>
                            <div class="contact-detail-item">
                                <span class="contact-detail-icon" aria-hidden="true">&#9993;</span>
                                <div>
                                    <strong>Official Email</strong>
                                    <span>admissions@smartapply.edu</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="contact-office-hours">
                        <strong>Office Hours:</strong> Monday &ndash; Saturday, 9:00 AM to 5:30 PM IST
                    </div>
                </div>

                <div class="card card-elevated">
                    <h3 class="mb-16">Send an Inquiry</h3>
                    <div id="contactFeedback"></div>

                    <form id="contactForm" action="<?= e(url_path('contact.php')) ?>" method="POST" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                        <div class="form-grid">
                            <div class="form-group">
                                <label for="contactName" class="form-label">Your Name <span class="required-star">*</span></label>
                                <input type="text" id="contactName" name="name" class="form-control" placeholder="e.g., Rahul Deshmukh" required>
                                <span class="field-error"></span>
                            </div>

                            <div class="form-group">
                                <label for="contactEmail" class="form-label">Email Address <span class="required-star">*</span></label>
                                <input type="email" id="contactEmail" name="email" class="form-control" placeholder="e.g., rahul@example.com" required>
                                <span class="field-error"></span>
                            </div>
                        </div>

                        <div class="form-group mt-16">
                            <label for="contactSubject" class="form-label">Subject <span class="required-star">*</span></label>
                            <input type="text" id="contactSubject" name="subject" class="form-control" placeholder="e.g., Eligibility query for B.E. CSE" required>
                            <span class="field-error"></span>
                        </div>

                        <div class="form-group">
                            <label for="contactMessage" class="form-label">Message <span class="required-star">*</span></label>
                            <textarea id="contactMessage" name="message" class="form-control" placeholder="Write your question or inquiry here..." required></textarea>
                            <span class="field-error"></span>
                        </div>

                        <button type="submit" id="contactSubmitBtn" class="btn btn-primary btn-block">Send Inquiry</button>
                    </form>
                </div>
            </div>
        </div>
    </section>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
