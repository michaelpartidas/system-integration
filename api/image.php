<?php
require __DIR__ . '/config.php';
$u = require_role();
$id = (int)($_GET['id'] ?? 0);
$download = isset($_GET['download']);

$st = db()->prepare('SELECT p.file_path, p.caption, a.photographer_id FROM photos p JOIN albums a ON a.id = p.album_id WHERE p.id = ?');
$st->execute([$id]);
$p = $st->fetch();
if (!$p) fail('Photo not found', 404);

if ($u['role'] === 'photographer') {
    if ((int)$p['photographer_id'] !== (int)$u['id']) fail('Not your album', 403);
} elseif ($download && (int)$p['photographer_id'] !== (int)$u['id']) {
    // Students may only DOWNLOAD photos they are tagged in (enforced here on the server)
    $st = db()->prepare('SELECT 1 FROM tags WHERE photo_id = ? AND student_id = ?');
    $st->execute([$id, $u['id']]);
    if (!$st->fetch()) fail('You are not tagged in this photo', 403);
}

$path = UPLOAD_DIR . basename($p['file_path']);
if (!is_file($path)) fail('File missing', 404);
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
if ($download) header('Content-Disposition: attachment; filename="litratolumina-' . $id . '.' . pathinfo($path, PATHINFO_EXTENSION) . '"');
readfile($path);
