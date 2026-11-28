<?php
require __DIR__ . '/config.php';
$u = require_role();

// Photographer: list pending requests on their own albums
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    require_role('photographer');
    $st = db()->prepare('SELECT t.id AS tag_id, t.photo_id, s.name AS student, p.caption, a.title AS album
        FROM tags t JOIN photos p ON p.id = t.photo_id JOIN albums a ON a.id = p.album_id JOIN users s ON s.id = t.student_id
        WHERE t.removal_requested = "yes" AND a.photographer_id = ?');
    $st->execute([$u['id']]);
    respond($st->fetchAll());
}

method('POST');
$in = input();
$tagId = (int)($in['tag_id'] ?? 0);
$action = $in['action'] ?? '';

if ($action === 'request') {
    require_role('student');
    // The tag must belong to the logged-in student
    $st = db()->prepare('UPDATE tags SET removal_requested = "yes" WHERE id = ? AND student_id = ?');
    $st->execute([$tagId, $u['id']]);
    if (!$st->rowCount()) fail('Tag not found', 404);
    respond(['ok' => true]);
}

if ($action === 'approve' || $action === 'reject') {
    require_role('photographer');
    $st = db()->prepare('SELECT a.photographer_id FROM tags t JOIN photos p ON p.id = t.photo_id JOIN albums a ON a.id = p.album_id WHERE t.id = ? AND t.removal_requested = "yes"');
    $st->execute([$tagId]);
    $row = $st->fetch();
    if (!$row || (int)$row['photographer_id'] !== (int)$u['id']) fail('Request not found or not your album', 403);
    if ($action === 'approve') db()->prepare('DELETE FROM tags WHERE id = ?')->execute([$tagId]);
    else db()->prepare('UPDATE tags SET removal_requested = "no" WHERE id = ?')->execute([$tagId]);
    respond(['ok' => true]);
}
fail('Unknown action');
