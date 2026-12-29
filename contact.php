<?php
/**
 * SmartApply – Contact Helpdesk Submission Endpoint (POST)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

enforce_post_method();

$respond = static function (bool $success, string $message): never {
    if (is_ajax_request()) {
        send_json(['success' => $success, 'message' => $message]);
    }
    set_flash($message, $success ? 'success' : 'error');
    redirect_to('index.php', [], 'contact');
};

if (!verify_csrf_token()) {
    $respond(false, 'Security verification failed. Please reload the page and try again.');
}

$name = trim((string) ($_POST['name'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$subject = trim((string) ($_POST['subject'] ?? ''));
$message = trim((string) ($_POST['message'] ?? ''));

if (strlen($name) < 2 || strlen($name) > 100) {
    $respond(false, 'Please enter a valid name (2-100 characters).');
}
if (!is_valid_email($email) || strlen($email) > 120) {
    $respond(false, 'Please enter a valid email address.');
}
if (strlen($subject) < 3 || strlen($subject) > 150) {
    $respond(false, 'Please enter a subject between 3 and 150 characters.');
}
if (strlen($message) < 10) {
    $respond(false, 'Your message must be at least 10 characters long.');
}

$pdo = get_db();
$stmt = $pdo->prepare(
    'INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)'
);
$stmt->execute([$name, $email, $subject, $message]);

$respond(true, 'Thank you! Your inquiry has been received by the Admissions Office.');
