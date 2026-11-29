<?php
require __DIR__ . '/../includes/bootstrap.php';
$pdo = db();
$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

function issue_code(PDO $pdo, string $email, string $name): array {
    $code = (string)random_int(100000, 999999);
    $pdo->prepare('UPDATE users SET code = ?, code_expires = ? WHERE email = ?')
        ->execute([$code, time() + 600, $email]);
    return send_verification_mail($email, $name, $code);
}

if ($action === 'me') {
    json_out(current_user() ?? ['error' => 'Not logged in.'], current_user() ? 200 : 401);
}

if ($action === 'staff_status') {
    json_out(['staff' => is_staff()]);
}

if ($method !== 'POST') fail('Use POST for this action.', 405);
$d = body();

switch ($action) {
    case 'register':
        $name = trim((string)($d['name'] ?? ''));
        $sid = trim((string)($d['student_id'] ?? ''));
        $email = strtolower(trim((string)($d['email'] ?? '')));
        $pw = (string)($d['password'] ?? '');

        if ($name === '' || $sid === '' || $email === '' || $pw === '') fail('All fields are required.');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fail('Enter a valid email address.');
        if (strlen($pw) < 6) fail('Password must be at least 6 characters.');

        $st = $pdo->prepare('SELECT id, verified FROM users WHERE email = ?');
        $st->execute([$email]);
        $existing = $st->fetch();
        if ($existing && $existing['verified']) fail('This email is already registered. Please log in.', 409);

        $st = $pdo->prepare('SELECT id FROM users WHERE student_id = ? AND verified = 1 AND email <> ?');
        $st->execute([$sid, $email]);
        if ($st->fetch()) fail('This Student ID is already registered.', 409);

        $hash = password_hash($pw, PASSWORD_DEFAULT);
        if ($existing) {
            $pdo->prepare('UPDATE users SET name = ?, student_id = ?, password_hash = ? WHERE email = ?')
                ->execute([$name, $sid, $hash, $email]);
        } else {
            $pdo->prepare('INSERT INTO users (name, student_id, email, password_hash) VALUES (?, ?, ?, ?)')
                ->execute([$name, $sid, $email, $hash]);
        }
        $r = issue_code($pdo, $email, $name);
        json_out(['message' => $r['message'], 'emailSent' => $r['sent']], 201);

    case 'resend':
        $email = strtolower(trim((string)($d['email'] ?? '')));
        $st = $pdo->prepare('SELECT name, verified FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();
        if (!$u) fail('No account found for this email.', 404);
        if ($u['verified']) fail('This account is already verified.');
        $r = issue_code($pdo, $email, $u['name']);
        json_out(['message' => $r['message'], 'emailSent' => $r['sent']]);

    case 'verify':
        $email = strtolower(trim((string)($d['email'] ?? '')));
        $code = trim((string)($d['code'] ?? ''));
        $st = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();
        if (!$u) fail('No account found for this email.', 404);
        if ($u['verified']) json_out(['message' => 'Already verified. You can log in.']);
        if (!$u['code'] || time() > (int)$u['code_expires']) fail('Code expired. Please request a new one.');
        if (!hash_equals((string)$u['code'], $code)) fail('Incorrect code.');
        $pdo->prepare('UPDATE users SET verified = 1, code = NULL, code_expires = NULL WHERE id = ?')->execute([$u['id']]);
        json_out(['message' => 'Email verified! You can now log in.']);

    case 'login':
        $email = strtolower(trim((string)($d['email'] ?? '')));
        $pw = (string)($d['password'] ?? '');
        $st = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();
        if (!$u || !password_verify($pw, $u['password_hash'])) fail('Incorrect email or password.', 401);
        if (!$u['verified']) fail('Please verify your email first.', 403, ['needsVerification' => true]);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$u['id'];
        json_out(['user' => ['id' => (int)$u['id'], 'name' => $u['name'], 'student_id' => $u['student_id'], 'email' => $u['email']]]);

    case 'logout':
        unset($_SESSION['user_id']);
        json_out(['message' => 'Logged out.']);

    case 'staff_login':
        if (!hash_equals(STAFF_PIN, (string)($d['pin'] ?? ''))) fail('Incorrect PIN.', 401);
        session_regenerate_id(true);
        $_SESSION['staff'] = true;
        json_out(['staff' => true]);

    case 'staff_logout':
        unset($_SESSION['staff']);
        json_out(['staff' => false]);

    default:
        fail('Unknown action.', 404);
}
