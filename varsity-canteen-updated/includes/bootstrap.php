<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/smtp.php';

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

function json_out($data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function fail(string $msg, int $code = 400, array $extra = []): void {
    json_out(array_merge(['error' => $msg], $extra), $code);
}
function body(): array {
    $d = json_decode(file_get_contents('php://input'), true);
    return is_array($d) ? $d : [];
}
function current_user(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    $st = db()->prepare('SELECT id, name, student_id, email, role FROM users WHERE id = ? AND verified = 1');
    $st->execute([$_SESSION['user_id']]);
    $u = $st->fetch();
    if (!$u) return null;
    $u['id'] = (int)$u['id'];
    return $u;
}
// Requires a logged-in user; optionally of one role ('student' or 'staff').
function require_user(?string $role = null): array {
    $u = current_user();
    if (!$u) fail('Please log in first.', 401);
    if ($role !== null && $u['role'] !== $role) fail('This action is only for ' . $role . ' accounts.', 403);
    return $u;
}
function require_staff(): array { return require_user('staff'); }

set_exception_handler(function (Throwable $e) {
    $hint = ($e instanceof PDOException) ? ' Make sure MySQL is started in the XAMPP Control Panel.' : '';
    fail('Server error: ' . $e->getMessage() . $hint, 500);
});
