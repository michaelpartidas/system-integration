<?php
// Database settings come from ONE of these (first one found):
//   1. ../../config.php     -> provided on the server (staging / production)
//   2. api/config.local.php -> your laptop (copy config.local.example.php; git-ignored)
//   3. XAMPP defaults below (database name from database.sql)
function db_settings(): array {
    foreach ([__DIR__ . '/../../config.php', __DIR__ . '/config.local.php'] as $file) {
        if (is_file($file)) { $c = require $file; if (is_array($c)) return $c; }
    }
    return ['db_host' => 'localhost', 'db_name' => 'litratolumina', 'db_user' => 'root', 'db_pass' => ''];
}
const UPLOAD_DIR = __DIR__ . '/uploads/';
const MAX_UPLOAD = 8 * 1024 * 1024; // 8 MB

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, ['http://localhost:5173', 'http://127.0.0.1:5173'], true)) {
    header("Access-Control-Allow-Origin: $origin");
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Headers: Content-Type');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }

session_start();

function db(): PDO {
    static $pdo = null;
    if (!$pdo) {
        $c = db_settings();
        $pdo = new PDO("mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4", $c['db_user'], $c['db_pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

function respond($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
function fail(string $msg, int $code = 400): void { respond(['error' => $msg], $code); }

function input(): array {
    $json = json_decode(file_get_contents('php://input'), true);
    return is_array($json) ? $json : $_POST;
}

function method(string $m): void {
    if ($_SERVER['REQUEST_METHOD'] !== $m) fail('Method not allowed', 405);
}

// Always re-read the user (and role) from the database, never trust the client.
function current_user(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    $st = db()->prepare('SELECT id, name, email, role FROM users WHERE id = ?');
    $st->execute([$_SESSION['user_id']]);
    return $st->fetch() ?: null;
}

// Every endpoint calls this first. $role = null means "any logged-in user".
function require_role(?string $role = null): array {
    $u = current_user();
    if (!$u) fail('Please log in', 401);
    if ($role !== null && $u['role'] !== $role) fail('Not allowed for your role', 403);
    return $u;
}

function owned_album(int $albumId, int $photographerId): array {
    $st = db()->prepare('SELECT * FROM albums WHERE id = ? AND photographer_id = ?');
    $st->execute([$albumId, $photographerId]);
    $a = $st->fetch();
    if (!$a) fail('Album not found or not assigned to you', 403);
    return $a;
}
