<?php
require __DIR__ . '/../includes/bootstrap.php';

// Only the computer running XAMPP can change email settings.
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true)) {
    fail('Setup is only available on the server computer (localhost).', 403);
}

$action = $_GET['action'] ?? 'status';

if ($action === 'status') {
    json_out(['configured' => smtp_configured(), 'user' => smtp_user()]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Use POST.', 405);
$d = body();

if ($action === 'save') {
    $user = trim((string)($d['user'] ?? ''));
    $pass = preg_replace('/\s+/', '', (string)($d['pass'] ?? ''));
    if (!filter_var($user, FILTER_VALIDATE_EMAIL)) fail('Enter a valid Gmail address.');
    if (strlen($pass) !== 16) fail('A Google App Password has exactly 16 characters (spaces are ignored).');
    set_setting('smtp_user', $user);
    set_setting('smtp_pass', $pass);
    json_out(['message' => 'Saved. Now click "Send test email" to confirm it works.']);
}

if ($action === 'test') {
    $to = trim((string)($d['to'] ?? ''));
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) fail('Enter a valid email address to send the test to.');
    try {
        smtp_send($to, 'Varsity Canteen - SMTP test', '<p>Success! Your Gmail SMTP settings work.</p>');
        json_out(['message' => 'Test email sent to ' . $to . '. Check the inbox (and spam).']);
    } catch (Throwable $e) {
        fail($e->getMessage(), 502);
    }
}

fail('Unknown action.', 404);
