<?php
require __DIR__ . '/config.php';
method('POST');
$in = input();
$name = trim($in['name'] ?? ''); $email = strtolower(trim($in['email'] ?? '')); $pw = $in['password'] ?? '';
if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 6) fail('Valid name, email and a password of 6+ characters are required');
$st = db()->prepare('SELECT id FROM users WHERE email = ?'); $st->execute([$email]);
if ($st->fetch()) fail('Email already registered', 409);
// Self-registration can ONLY create students. Photographers are created by an admin/seed.
db()->prepare('INSERT INTO users (name,email,password,role) VALUES (?,?,?,"student")')
    ->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT)]);
respond(['ok' => true], 201);
