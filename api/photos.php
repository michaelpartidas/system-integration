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
// Delete a photo: POST JSON {action:'delete', photo_id}. Only the owner of the album may do this.
$json = json_decode(file_get_contents('php://input'), true);
if (is_array($json) && ($json['action'] ?? '') === 'delete') {
    $st = db()->prepare('SELECT p.id, p.file_path, a.photographer_id FROM photos p JOIN albums a ON a.id = p.album_id WHERE p.id = ?');
    $st->execute([(int)($json['photo_id'] ?? 0)]);
    $p = $st->fetch();
    if (!$p) fail('Photo not found', 404);
    if ((int)$p['photographer_id'] !== (int)$u['id']) fail('You can only delete photos in your own albums', 403);
    db()->prepare('DELETE FROM photos WHERE id = ?')->execute([$p['id']]);   // its tags are removed by ON DELETE CASCADE
    $file = basename($p['file_path']);
    if (strpos($file, 'sample_') !== 0) @unlink(UPLOAD_DIR . $file);          // keep the demo sample images
    respond(['ok' => true]);
}
// If the file is bigger than PHP's post_max_size, PHP throws away $_POST and $_FILES completely.
if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0)
    fail('That photo is larger than the server allows (' . ini_get('post_max_size') . '). Try a smaller one.', 413);
$albumId = (int)($_POST['album_id'] ?? 0);
owned_album($albumId, (int)$u['id']);     // only albums this user owns

$f = $_FILES['photo'] ?? null;
if (!$f) fail('Choose a photo to upload');
if ($f['error'] !== UPLOAD_ERR_OK) {
    $msg = [
        UPLOAD_ERR_INI_SIZE   => 'That photo is larger than the server limit (' . ini_get('upload_max_filesize') . '). Try a smaller one.',
        UPLOAD_ERR_FORM_SIZE  => 'That photo is too large.',
        UPLOAD_ERR_PARTIAL    => 'The upload was interrupted. Please try again.',
        UPLOAD_ERR_NO_FILE    => 'Choose a photo to upload',
        UPLOAD_ERR_NO_TMP_DIR => 'Server problem: PHP has no temporary folder for uploads.',
        UPLOAD_ERR_CANT_WRITE => 'Server problem: PHP could not write the upload to disk.',
    ][$f['error']] ?? 'Upload failed (code ' . $f['error'] . ')';
    fail($msg, $f['error'] === UPLOAD_ERR_INI_SIZE ? 413 : 400);
}
if ($f['size'] > MAX_UPLOAD) fail('File too large (max 8 MB)', 413);
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
$ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
if (!$ext || !getimagesize($f['tmp_name'])) fail('Only JPG, PNG or WEBP images are allowed');

if (!is_dir(UPLOAD_DIR) && !@mkdir(UPLOAD_DIR, 0775, true)) fail('The api/uploads folder is missing and could not be created', 500);
if (!is_writable(UPLOAD_DIR)) fail('The server cannot write to api/uploads (folder permissions)', 500);

$name = bin2hex(random_bytes(16)) . '.' . $ext;
if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . $name)) fail('Could not save file', 500);
db()->prepare('INSERT INTO photos (album_id, file_path, caption, uploaded_by) VALUES (?,?,?,?)')
    ->execute([$albumId, $name, trim($_POST['caption'] ?? ''), $u['id']]);
respond(['id' => db()->lastInsertId()], 201);
