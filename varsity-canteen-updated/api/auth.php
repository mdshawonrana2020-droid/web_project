<?php
require __DIR__ . '/../includes/bootstrap.php';
$pdo = db();
$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// Creates a fresh 6-digit code and emails it. Returns ['ok' => bool, 'message' => string].
function issue_code(PDO $pdo, string $email, string $name): array {
    $code = (string)random_int(100000, 999999);
    $pdo->prepare('UPDATE users SET code = ?, code_expires = ? WHERE email = ?')
        ->execute([$code, time() + 600, $email]);
    try {
        return ['ok' => true, 'message' => send_verification_mail($email, $name, $code)];
    } catch (Throwable $e) {
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}

if ($action === 'me') {
    $u = current_user();
    if (!$u) fail('Not logged in.', 401);
    json_out($u);
}

if ($method !== 'POST') fail('Use POST for this action.', 405);
$d = body();

switch ($action) {
    case 'register':
        $role = (string)($d['role'] ?? 'student');
        $name = trim((string)($d['name'] ?? ''));
        $sid = trim((string)($d['student_id'] ?? ''));
        $email = strtolower(trim((string)($d['email'] ?? '')));
        $pw = (string)($d['password'] ?? '');

        if (!in_array($role, ['student', 'staff'], true)) fail('Please choose a role: Student or Staff.');
        if ($name === '' || $sid === '' || $email === '' || $pw === '') fail('All fields are required.');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fail('Enter a valid email address.');
        if (strlen($pw) < 6) fail('Password must be at least 6 characters.');
        if ($role === 'staff' && !hash_equals(STAFF_KEY, (string)($d['staff_key'] ?? ''))) {
            fail('Wrong Staff Access Key. Ask the canteen manager for the key.', 403);
        }
        if (!smtp_configured() && !DEV_MODE) {
            fail('The email service is not set up yet. On the server computer open setup.html and save the Gmail App Password.', 503);
        }

        $st = $pdo->prepare('SELECT id, verified FROM users WHERE email = ?');
        $st->execute([$email]);
        $existing = $st->fetch();
        if ($existing && $existing['verified']) fail('This email is already registered. Please log in.', 409);

        $st = $pdo->prepare('SELECT id FROM users WHERE student_id = ? AND role = ? AND verified = 1 AND email <> ?');
        $st->execute([$sid, $role, $email]);
        if ($st->fetch()) fail('This ' . ($role === 'staff' ? 'Staff' : 'Student') . ' ID is already registered.', 409);

        $hash = password_hash($pw, PASSWORD_DEFAULT);
        if ($existing) {
            $pdo->prepare('UPDATE users SET name = ?, student_id = ?, password_hash = ?, role = ? WHERE email = ?')
                ->execute([$name, $sid, $hash, $role, $email]);
        } else {
            $pdo->prepare('INSERT INTO users (name, student_id, email, password_hash, role) VALUES (?, ?, ?, ?, ?)')
                ->execute([$name, $sid, $email, $hash, $role]);
        }
        $r = issue_code($pdo, $email, $name);
        if (!$r['ok']) {
            fail('Account created, but the verification email could not be sent: ' . $r['message'], 502, ['accountCreated' => true]);
        }
        json_out(['message' => $r['message'], 'emailSent' => true], 201);

    case 'resend':
        $email = strtolower(trim((string)($d['email'] ?? '')));
        $st = $pdo->prepare('SELECT name, verified FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();
        if (!$u) fail('No account found for this email.', 404);
        if ($u['verified']) fail('This account is already verified.');
        $r = issue_code($pdo, $email, $u['name']);
        if (!$r['ok']) fail('Could not send the email: ' . $r['message'], 502);
        json_out(['message' => $r['message'], 'emailSent' => true]);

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
        $role = (string)($d['role'] ?? '');
        $email = strtolower(trim((string)($d['email'] ?? '')));
        $pw = (string)($d['password'] ?? '');
        if (!in_array($role, ['student', 'staff'], true)) fail('Please choose your role: Student or Staff.');

        $st = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();
        if (!$u || !password_verify($pw, $u['password_hash'])) fail('Incorrect email or password.', 401);
        if ($u['role'] !== $role) {
            fail('This is a ' . $u['role'] . ' account. Please select the "' . ucfirst($u['role']) . '" role and try again.', 403);
        }
        if (!$u['verified']) fail('Please verify your email first.', 403, ['needsVerification' => true]);

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$u['id'];
        json_out(['user' => ['id' => (int)$u['id'], 'name' => $u['name'], 'student_id' => $u['student_id'],
                             'email' => $u['email'], 'role' => $u['role']]]);

    case 'logout':
        $_SESSION = [];
        session_destroy();
        json_out(['message' => 'Logged out.']);

    default:
        fail('Unknown action.', 404);
}
