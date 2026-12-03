<?php
require __DIR__ . '/config.php';
$u = require_role();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $sql = 'SELECT a.id, a.title, a.event_date, a.photographer_id, p.name AS photographer,
                   (SELECT COUNT(*) FROM photos WHERE album_id = a.id) AS photo_count
            FROM albums a JOIN users p ON p.id = a.photographer_id';
    if ($u['role'] === 'photographer') {
        $st = db()->prepare($sql . ' WHERE a.photographer_id = ? ORDER BY a.event_date DESC');
        $st->execute([$u['id']]);
    } else {
        $st = db()->query($sql . ' ORDER BY a.event_date DESC');
    }
    respond($st->fetchAll());
}

method('POST');
// any logged-in user can create an album; they become its owner
$in = input();
// Delete an album: POST JSON {action:'delete', album_id}. Only its owner may do this.
if (($in['action'] ?? '') === 'delete') {
    $aid = (int)($in['album_id'] ?? 0);
    $st = db()->prepare('SELECT id FROM albums WHERE id = ? AND photographer_id = ?'); $st->execute([$aid, $u['id']]);
    if (!$st->fetch()) fail('You can only delete your own albums', 403);
    $st = db()->prepare('SELECT file_path FROM photos WHERE album_id = ?'); $st->execute([$aid]);
    $files = $st->fetchAll(PDO::FETCH_COLUMN);
    db()->prepare('DELETE FROM albums WHERE id = ?')->execute([$aid]);        // photos and tags go with it (ON DELETE CASCADE)
    foreach ($files as $f) { $f = basename($f); if (strpos($f, 'sample_') !== 0) @unlink(UPLOAD_DIR . $f); }
    respond(['ok' => true]);
}
$title = trim($in['title'] ?? ''); $date = $in['event_date'] ?? '';
if ($title === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) fail('Title and event date are required');
db()->prepare('INSERT INTO albums (title, event_date, photographer_id) VALUES (?,?,?)')->execute([$title, $date, $u['id']]);
respond(['id' => db()->lastInsertId()], 201);
