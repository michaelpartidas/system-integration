<?php
require __DIR__ . '/config.php';
$u = require_role();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $albumId = (int)($_GET['album_id'] ?? 0);
    $st = db()->prepare('SELECT * FROM albums WHERE id = ?'); $st->execute([$albumId]);
    $album = $st->fetch();
    if (!$album) fail('Album not found', 404);
    if ($u['role'] === 'photographer' && (int)$album['photographer_id'] !== (int)$u['id']) fail('Not your album', 403);

    $st = db()->prepare('SELECT id, album_id, caption, uploaded_at FROM photos WHERE album_id = ? ORDER BY uploaded_at DESC');
    $st->execute([$albumId]);
    $photos = $st->fetchAll();
    $tagSt = db()->prepare('SELECT t.id, t.student_id, u.name, t.removal_requested FROM tags t JOIN users u ON u.id = t.student_id WHERE t.photo_id = ?');
    foreach ($photos as &$p) {
        $tagSt->execute([$p['id']]);
        $tags = $tagSt->fetchAll();
        $p['tagged_me'] = (bool)array_filter($tags, fn($t) => (int)$t['student_id'] === (int)$u['id']);
        // Students only see the names of who is tagged; photographers get full tag info
        $p['tags'] = $u['role'] === 'photographer' ? $tags : array_map(fn($t) => ['name' => $t['name']], $tags);
    }
    respond(['album' => $album, 'photos' => $photos]);
}

method('POST');
require_role('photographer');
$albumId = (int)($_POST['album_id'] ?? 0);
owned_album($albumId, (int)$u['id']);     // only albums assigned to this photographer

if (empty($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) fail('No file uploaded');
$f = $_FILES['photo'];
if ($f['size'] > MAX_UPLOAD) fail('File too large (max 8 MB)');
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
$ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
if (!$ext || !getimagesize($f['tmp_name'])) fail('Only JPG, PNG or WEBP images are allowed');

$name = bin2hex(random_bytes(16)) . '.' . $ext;
if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . $name)) fail('Could not save file', 500);
db()->prepare('INSERT INTO photos (album_id, file_path, caption, uploaded_by) VALUES (?,?,?,?)')
    ->execute([$albumId, $name, trim($_POST['caption'] ?? ''), $u['id']]);
respond(['id' => db()->lastInsertId()], 201);
