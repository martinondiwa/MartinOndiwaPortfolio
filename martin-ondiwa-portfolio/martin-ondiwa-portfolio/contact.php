<?php
require __DIR__ . '/includes/bootstrap.php';

$wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

function respond(bool $ok, string $msg, bool $json): never
{
    if ($json) {
        header('Content-Type: application/json');
        http_response_code($ok ? 200 : 422);
        echo json_encode(['ok' => $ok, 'message' => $msg]);
        exit;
    }
    flash($ok ? 'success' : 'danger', $msg);
    header('Location: ' . url('index.php') . '#contact');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php#contact');
}

$sent = $_POST['csrf'] ?? '';
if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
    respond(false, 'Your session expired. Please refresh the page and try again.', $wantsJson);
}

// Honeypot: bots fill hidden fields. Pretend success.
if (!empty($_POST['website'])) {
    respond(true, 'Thanks! Your message has been sent.', $wantsJson);
}

// Simple rate limit: one message per 60 seconds per session.
if (isset($_SESSION['last_contact']) && time() - $_SESSION['last_contact'] < 60) {
    respond(false, 'Please wait a minute before sending another message.', $wantsJson);
}

$name    = trim((string)($_POST['name'] ?? ''));
$email   = trim((string)($_POST['email'] ?? ''));
$subject = trim((string)($_POST['subject'] ?? ''));
$message = trim((string)($_POST['message'] ?? ''));

if ($name === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(false, 'Please enter your name, a valid email address and a message.', $wantsJson);
}

db()->prepare('INSERT INTO messages (name, email, subject, message, ip) VALUES (?, ?, ?, ?, ?)')
    ->execute([
        mb_substr($name, 0, 100),
        mb_substr($email, 0, 150),
        mb_substr($subject, 0, 150),
        mb_substr($message, 0, 5000),
        client_ip(),
    ]);

$_SESSION['last_contact'] = time();
respond(true, 'Thanks, ' . $name . '! Your message has been sent. I\'ll get back to you soon.', $wantsJson);
