<?php
// Run once: php api/seed.php  (creates demo accounts, then delete this file)
require __DIR__ . '/config.php';
$users = [
  ['Pat Photographer', 'photographer@lcc.edu', 'photo123', 'photographer'],
  ['Sam Student',      'student@lcc.edu',      'student123', 'student'],
];
$st = db()->prepare('INSERT IGNORE INTO users (name,email,password,role) VALUES (?,?,?,?)');
foreach ($users as [$n,$e,$p,$r]) $st->execute([$n,$e,password_hash($p, PASSWORD_DEFAULT),$r]);
echo "Seeded.\n";
