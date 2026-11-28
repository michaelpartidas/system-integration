<?php
require __DIR__ . '/config.php';
method('POST');
$in = input();
$st = db()->prepare('SELECT * FROM users WHERE email = ?');
$st->execute([strtolower(trim($in['email'] ?? ''))]);
$u = $st->fetch();
if (!$u || !password_verify($in['password'] ?? '', $u['password'])) fail('Wrong email or password', 401);
session_regenerate_id(true);
$_SESSION['user_id'] = (int)$u['id'];
respond(['id' => $u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role']]);
