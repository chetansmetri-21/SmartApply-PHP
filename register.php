<?php
/**
 * SmartApply – Online Student Registration (/register & /register.php)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (is_student_logged_in()) {
    redirect_to('dashboard.php');
}

$pdo = get_db();
$courses = get_active_courses($pdo);
$validCourseNames = array_column($courses, 'course_name');

$selectedCourse = trim((string) ($_GET['course'] ?? ''));
if (!in_array($selectedCourse, $validCourseNames, true)) {
    $selectedCourse = '';
}

$today = new DateTimeImmutable('today');
$maxDob = compute_max_dob($today);
$currentYear = (int) date('Y');

$old = [
    'full_name'        => '',
    'email'            => '',
    'phone'            => '',
    'dob'              => '',
    'gender'           => '',
    'address'          => '',
    'city'             => '',
    'state'            => '',
    'pincode'          => '',
    'prev_school'      => '',
    'board_university' => '',
    'passing_year'     => '',
    'percentage'       => '',
    'course'           => $selectedCourse,
    'admission_mode'   => 'Regular',
];
$errors = [];
$termsChecked = false;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf_token()) {
        [$old, , $termsChecked] = validate_student_registration($_POST, $validCourseNames, $today);
        $errors = [
            'general' => 'Session security token expired. Please refresh and submit again.',
        ];
    } else {
        [$old, $errors, $termsChecked, $parsed] = validate_student_registration($_POST, $validCourseNames, $today);

        if (empty($errors)) {
            $dupStmt = $pdo->prepare('SELECT id FROM students WHERE LOWER(email) = LOWER(?) LIMIT 1');
            $dupStmt->execute([$old['email']]);

            if ($dupStmt->fetch()) {
                $errors['email'] = 'An application with this email address already exists. Please log in instead.';
            } else {
                $passwordHash = password_hash($parsed['password'], PASSWORD_BCRYPT);
                $isPgsql = is_pgsql_pdo($pdo);
                $insertSql = "INSERT INTO students (
                        application_id, full_name, email, phone, dob, gender,
                        address, city, state, pincode,
                        prev_school, board_university, passing_year, percentage,
                        course, admission_mode, password_hash, status
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending')"
                    . ($isPgsql ? ' RETURNING id' : '');
                $insertStmt = $pdo->prepare($insertSql);

                for ($attempt = 0; $attempt < 3; $attempt++) {
                    $applicationId = generate_application_id($pdo);
                    try {
                        $insertStmt->execute([
                            $applicationId,
                            $old['full_name'],
                            $old['email'],
                            $old['phone'],
                            $old['dob'],
                            $old['gender'],
                            $old['address'],
                            $old['city'],
                            $old['state'],
                            $old['pincode'],
                            $old['prev_school'],
                            $old['board_university'],
                            $parsed['passing_year'],
                            $parsed['percentage'],
                            $old['course'],
                            $old['admission_mode'],
                            $passwordHash,
                        ]);

                        $studentId = $isPgsql
                            ? (int) $insertStmt->fetchColumn()
                            : (int) $pdo->lastInsertId();
                        login_student_session([
                            'id'             => $studentId,
                            'full_name'      => $old['full_name'],
                            'email'          => $old['email'],
                            'application_id' => $applicationId,
                        ]);

                        set_flash(
                            "Application submitted successfully! Your official Application ID is {$applicationId}. Review or print your submitted details below.",
                            'success'
                        );
                        redirect_to('dashboard.php', ['submitted' => '1']);
                    } catch (PDOException $ex) {
                        if (!is_unique_violation_exception($ex)) {
                            throw $ex;
                        }
                        $dupStmt->execute([$old['email']]);
                        if ($dupStmt->fetch()) {
                            $errors['email'] = 'An application with this email already exists.';
                            break;
                        }
                        if ($attempt === 2) {
                            $errors['general'] = 'Unable to allocate a unique Application ID due to high concurrency. Please try submitting again.';
                        }
                    }
                }
            }
        }
    }
}

$pageTitle = 'Student Registration – SmartApply';
$activeNav = 'register';

require_once __DIR__ . '/includes/header.php';
?>
<section class="page-hero-strip">
    <div class="container">
        <h1>Online Student Registration (<?= e(SMARTAPPLY_ACADEMIC_YEAR) ?>)</h1>
        <p>Complete all four sections carefully to generate your official SmartApply Application ID.</p>
    </div>
</section>

<main class="container register-wrapper">
    <div class="card card-elevated animate-fade-up">
        <?php if (!empty($errors['general'])): ?>
            <div class="alert alert-error" role="alert">
                <span><?= e($errors['general']) ?></span>
            </div>
        <?php endif; ?>

        <form id="registrationForm" action="<?= e(url_path('register.php')) ?>" method="POST" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <!-- Section 1: Personal Information -->
            <h2 class="form-section-title">1. Personal Information</h2>
            <div class="form-grid">
                <div class="form-group">
                    <label for="fullName" class="form-label">Full Name <span class="required-star">*</span></label>
                    <input type="text" id="fullName" name="full_name"
                           class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>"
                           value="<?= e($old['full_name']) ?>"
                           placeholder="Enter full name as per certificates" required>
                    <span class="field-error"><?= e($errors['full_name'] ?? '') ?></span>
                </div>

                <div class="form-group">
                    <label for="regEmail" class="form-label">Email Address <span class="required-star">*</span></label>
                    <input type="email" id="regEmail" name="email"
                           class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                           value="<?= e($old['email']) ?>"
                           placeholder="student@example.com" required>
                    <span class="field-error"><?= e($errors['email'] ?? '') ?></span>
                </div>

                <div class="form-group">
                    <label for="phone" class="form-label">Mobile Number <span class="required-star">*</span></label>
                    <input type="tel" id="phone" name="phone" maxlength="10"
                           class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>"
                           value="<?= e($old['phone']) ?>"
                           placeholder="10-digit mobile number" required>
                    <span class="field-error"><?= e($errors['phone'] ?? '') ?></span>
                </div>

                <div class="form-group">
                    <label for="dob" class="form-label">Date of Birth <span class="required-star">*</span></label>
                    <input type="date" id="dob" name="dob"
                           class="form-control <?= isset($errors['dob']) ? 'is-invalid' : '' ?>"
                           value="<?= e($old['dob']) ?>"
                           max="<?= e($maxDob) ?>" required>
                    <span class="field-error"><?= e($errors['dob'] ?? '') ?></span>
                </div>

                <div class="form-group">
                    <label for="gender" class="form-label">Gender <span class="required-star">*</span></label>
                    <select id="gender" name="gender"
                            class="form-control <?= isset($errors['gender']) ? 'is-invalid' : '' ?>" required>
                        <option value="">-- Select Gender --</option>
                        <?php foreach (SMARTAPPLY_ALLOWED_GENDERS as $gOpt): ?>
                            <option value="<?= e($gOpt) ?>" <?= $old['gender'] === $gOpt ? 'selected' : '' ?>>
                                <?= e($gOpt) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="field-error"><?= e($errors['gender'] ?? '') ?></span>
                </div>
            </div>

            <!-- Section 2: Address Details -->
            <h2 class="form-section-title">2. Residential Address</h2>
            <div class="form-grid">
                <div class="form-group full-width">
                    <label for="address" class="form-label">Street / House Address <span class="required-star">*</span></label>
                    <textarea id="address" name="address"
                              class="form-control <?= isset($errors['address']) ? 'is-invalid' : '' ?>"
                              placeholder="House No., Street Name, Locality" required><?= e($old['address']) ?></textarea>
                    <span class="field-error"><?= e($errors['address'] ?? '') ?></span>
                </div>
            </div>

            <div class="form-grid-3 mt-16">
                <div class="form-group">
                    <label for="city" class="form-label">City <span class="required-star">*</span></label>
                    <input type="text" id="city" name="city"
                           class="form-control <?= isset($errors['city']) ? 'is-invalid' : '' ?>"
                           value="<?= e($old['city']) ?>" placeholder="e.g., Bengaluru" required>
                    <span class="field-error"><?= e($errors['city'] ?? '') ?></span>
                </div>

                <div class="form-group">
                    <label for="state" class="form-label">State <span class="required-star">*</span></label>
                    <input type="text" id="state" name="state"
                           class="form-control <?= isset($errors['state']) ? 'is-invalid' : '' ?>"
                           value="<?= e($old['state']) ?>" placeholder="e.g., Karnataka" required>
                    <span class="field-error"><?= e($errors['state'] ?? '') ?></span>
                </div>

                <div class="form-group">
                    <label for="pincode" class="form-label">PIN Code <span class="required-star">*</span></label>
                    <input type="text" id="pincode" name="pincode" maxlength="6"
                           class="form-control <?= isset($errors['pincode']) ? 'is-invalid' : '' ?>"
                           value="<?= e($old['pincode']) ?>" placeholder="6-digit PIN" required>
                    <span class="field-error"><?= e($errors['pincode'] ?? '') ?></span>
                </div>
            </div>

            <!-- Section 3: Academic Details -->
            <h2 class="form-section-title">3. Academic Qualifications</h2>
            <div class="form-grid">
                <div class="form-group">
                    <label for="prevSchool" class="form-label">Previous School / College <span class="required-star">*</span></label>
                    <input type="text" id="prevSchool" name="prev_school"
                           class="form-control <?= isset($errors['prev_school']) ? 'is-invalid' : '' ?>"
                           value="<?= e($old['prev_school']) ?>" placeholder="Name of last institution attended" required>
                    <span class="field-error"><?= e($errors['prev_school'] ?? '') ?></span>
                </div>

                <div class="form-group">
                    <label for="boardUniversity" class="form-label">Board / University <span class="required-star">*</span></label>
                    <input type="text" id="boardUniversity" name="board_university"
                           class="form-control <?= isset($errors['board_university']) ? 'is-invalid' : '' ?>"
                           value="<?= e($old['board_university']) ?>" placeholder="e.g., CBSE / ISC / State Board" required>
                    <span class="field-error"><?= e($errors['board_university'] ?? '') ?></span>
                </div>

                <div class="form-group">
                    <label for="passingYear" class="form-label">Year of Passing <span class="required-star">*</span></label>
                    <input type="number" id="passingYear" name="passing_year" min="1995" max="<?= e((string) ($currentYear + 1)) ?>"
                           class="form-control <?= isset($errors['passing_year']) ? 'is-invalid' : '' ?>"
                           value="<?= e($old['passing_year']) ?>" placeholder="e.g., 2025" required>
                    <span class="field-error"><?= e($errors['passing_year'] ?? '') ?></span>
                </div>

                <div class="form-group">
                    <label for="percentage" class="form-label">Aggregate Percentage (%) <span class="required-star">*</span></label>
                    <input type="number" id="percentage" name="percentage" step="0.01" min="0" max="100"
                           class="form-control <?= isset($errors['percentage']) ? 'is-invalid' : '' ?>"
                           value="<?= e($old['percentage']) ?>" placeholder="e.g., 88.50" required>
                    <span class="field-error"><?= e($errors['percentage'] ?? '') ?></span>
                </div>
            </div>

            <!-- Section 4: Course Selection & Portal Password -->
            <h2 class="form-section-title">4. Course Selection &amp; Account Security</h2>
            <div class="form-grid">
                <div class="form-group">
                    <label for="course" class="form-label">Select Course / Program <span class="required-star">*</span></label>
                    <select id="course" name="course"
                            class="form-control <?= isset($errors['course']) ? 'is-invalid' : '' ?>" required>
                        <option value="">-- Choose Your Program --</option>
                        <?php foreach ($courses as $courseItem): ?>
                            <option value="<?= e($courseItem['course_name']) ?>"
                                <?= $old['course'] === $courseItem['course_name'] ? 'selected' : '' ?>>
                                <?= e($courseItem['course_code']) ?> &mdash; <?= e($courseItem['course_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="field-error"><?= e($errors['course'] ?? '') ?></span>
                </div>

                <div class="form-group">
                    <label for="admissionMode" class="form-label">Admission Category <span class="required-star">*</span></label>
                    <select id="admissionMode" name="admission_mode"
                            class="form-control <?= isset($errors['admission_mode']) ? 'is-invalid' : '' ?>" required>
                        <?php foreach (SMARTAPPLY_ALLOWED_MODES as $mode): ?>
                            <option value="<?= e($mode) ?>" <?= $old['admission_mode'] === $mode ? 'selected' : '' ?>>
                                <?= e($mode) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="field-error"><?= e($errors['admission_mode'] ?? '') ?></span>
                </div>

                <div class="form-group">
                    <label for="regPassword" class="form-label">Create Password <span class="required-star">*</span></label>
                    <div class="input-password-wrap">
                        <input type="password" id="regPassword" name="password"
                               class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                               placeholder="Minimum 8 characters (letters + numbers)" required>
                        <button type="button" class="toggle-password-btn js-toggle-password" data-target="#regPassword">Show</button>
                    </div>
                    <div class="password-strength-box">
                        <div class="strength-track"><div class="strength-fill" id="strengthFill"></div></div>
                        <span class="strength-label" id="strengthLabel">Password strength: Enter at least 8 characters</span>
                    </div>
                    <span class="field-error"><?= e($errors['password'] ?? '') ?></span>
                </div>

                <div class="form-group">
                    <label for="confirmPassword" class="form-label">Confirm Password <span class="required-star">*</span></label>
                    <div class="input-password-wrap">
                        <input type="password" id="confirmPassword" name="confirm_password"
                               class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                               placeholder="Re-enter your password" required>
                        <button type="button" class="toggle-password-btn js-toggle-password" data-target="#confirmPassword">Show</button>
                    </div>
                    <span class="field-error"><?= e($errors['confirm_password'] ?? '') ?></span>
                </div>
            </div>

            <div class="form-group mt-20">
                <label class="checkbox-label">
                    <input type="checkbox" id="termsCheck" name="terms" value="1" <?= $termsChecked ? 'checked' : '' ?>>
                    <span>
                        I hereby declare that all details entered above are true and accurate to the best of my knowledge.
                        I understand my admission is subject to verification by <?= e(SMARTAPPLY_UNIVERSITY) ?>.
                    </span>
                </label>
                <span class="field-error" id="termsError"><?= e($errors['terms'] ?? '') ?></span>
            </div>

            <div class="mt-24">
                <button type="submit" class="btn btn-primary btn-lg btn-block">Submit Application &amp; Register</button>
            </div>

            <p class="text-center text-muted mt-16 mb-0">
                Already submitted your application? <a href="<?= e(url_path('login.php')) ?>"><strong>Log in to your Student Dashboard</strong></a>
            </p>
        </form>
    </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
