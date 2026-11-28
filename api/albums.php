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
require_role('photographer');            // students can never create albums
$in = input();
$title = trim($in['title'] ?? ''); $date = $in['event_date'] ?? '';
if ($title === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) fail('Title and event date are required');
db()->prepare('INSERT INTO albums (title, event_date, photographer_id) VALUES (?,?,?)')->execute([$title, $date, $u['id']]);
respond(['id' => db()->lastInsertId()], 201);
