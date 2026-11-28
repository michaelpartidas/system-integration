<?php
// Helper: session, JSON helpers, login and role checks. Never called directly.
require_once __DIR__ . '/_db.php';

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, ['http://localhost:5173', 'http://127.0.0.1:5173'], true)) {
    header("Access-Control-Allow-Origin: $origin");
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Headers: Content-Type');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }

session_start();

function respond($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
// Status codes used: 400 bad request, 401 not logged in, 403 not allowed,
// 404 not found, 405 wrong method, 409 conflict (rule broken), 422 invalid data
function fail(string $msg, int $code = 400): void { respond(['error' => $msg], $code); }

function input(): array {
    $json = json_decode(file_get_contents('php://input'), true);
    return is_array($json) ? $json : $_POST;
}

// Always re-read the user and role from the database, never trust the client.
function current_user(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    $st = db()->prepare('SELECT id, name, email, role FROM users WHERE id = ?');
    $st->execute([$_SESSION['user_id']]);
    return $st->fetch() ?: null;
}

// Every endpoint calls this first. $role = null means any logged-in user.
function require_role(?string $role = null): array {
    $u = current_user();
    if (!$u) fail('Please log in', 401);
    if ($role !== null && $u['role'] !== $role) fail('Your role is not allowed to do this', 403);
    return $u;
}
