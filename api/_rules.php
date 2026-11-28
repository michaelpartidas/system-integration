<?php
// Helper: the business rules from the README. Never called directly.
require_once __DIR__ . '/_auth.php';

function find_album(int $id): array {
    $st = db()->prepare('SELECT * FROM albums WHERE id = ?'); $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) fail('Album not found', 404);
    return $row;
}

// RULE 2: a photographer can only work in albums assigned to them
function owned_album(int $albumId, array $user): array {
    $album = find_album($albumId);
    if ((int)$album['photographer_id'] !== (int)$user['id']) fail('This album is not assigned to you', 403);
    return $album;
}

function find_photo(int $id): array {
    $st = db()->prepare('SELECT p.*, a.photographer_id FROM photos p JOIN albums a ON a.id = p.album_id WHERE p.id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) fail('Photo not found', 404);
    return $row;
}

function owned_photo(int $photoId, array $user): array {
    $photo = find_photo($photoId);
    if ((int)$photo['photographer_id'] !== (int)$user['id']) fail('This photo is not in your album', 403);
    return $photo;
}

function find_tag(int $id): array {
    $st = db()->prepare('SELECT t.*, a.photographer_id FROM tags t
        JOIN photos p ON p.id = t.photo_id JOIN albums a ON a.id = p.album_id WHERE t.id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) fail('Tag not found', 404);
    return $row;
}

// RULE 4: a student may only download photos they are tagged in
function student_is_tagged(int $photoId, int $studentId): bool {
    $st = db()->prepare('SELECT 1 FROM tags WHERE photo_id = ? AND student_id = ?');
    $st->execute([$photoId, $studentId]);
    return (bool)$st->fetch();
}

function valid_date(string $d): bool {
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x && $x->format('Y-m-d') === $d;
}
