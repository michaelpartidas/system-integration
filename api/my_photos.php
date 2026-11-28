<?php
require __DIR__ . '/config.php';
$u = require_role('student');   // the "photos of me" page: student only
// The student id comes from the SESSION, never from the request.
$st = db()->prepare('SELECT p.id AS photo_id, p.caption, p.uploaded_at, a.title AS album, a.event_date,
                            t.id AS tag_id, t.removal_requested
    FROM tags t JOIN photos p ON p.id = t.photo_id JOIN albums a ON a.id = p.album_id
    WHERE t.student_id = ? ORDER BY a.event_date DESC, p.uploaded_at DESC');
$st->execute([$u['id']]);
respond($st->fetchAll());
