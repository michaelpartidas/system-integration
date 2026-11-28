<?php
require __DIR__ . '/config.php';
method('POST');
$u = require_role('photographer');
$in = input();
$action = $in['action'] ?? '';

if ($action === 'add') {
    $photoId = (int)($in['photo_id'] ?? 0); $studentId = (int)($in['student_id'] ?? 0);
    $st = db()->prepare('SELECT album_id FROM photos WHERE id = ?'); $st->execute([$photoId]);
    $photo = $st->fetch();
    if (!$photo) fail('Photo not found', 404);
    owned_album((int)$photo['album_id'], (int)$u['id']);
    $st = db()->prepare('SELECT id FROM users WHERE id = ? AND role = "student"'); $st->execute([$studentId]);
    if (!$st->fetch()) fail('Student not found', 404);
    db()->prepare('INSERT IGNORE INTO tags (photo_id, student_id) VALUES (?,?)')->execute([$photoId, $studentId]);
    respond(['ok' => true], 201);
}

if ($action === 'remove') {
    $tagId = (int)($in['tag_id'] ?? 0);
    $st = db()->prepare('SELECT a.photographer_id FROM tags t JOIN photos p ON p.id = t.photo_id JOIN albums a ON a.id = p.album_id WHERE t.id = ?');
    $st->execute([$tagId]);
    $row = $st->fetch();
    if (!$row || (int)$row['photographer_id'] !== (int)$u['id']) fail('Tag not found or not your album', 403);
    db()->prepare('DELETE FROM tags WHERE id = ?')->execute([$tagId]);
    respond(['ok' => true]);
}
fail('Unknown action');
