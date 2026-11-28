<?php
require __DIR__ . '/config.php';
require_role('photographer');
respond(db()->query('SELECT id, name, email FROM users WHERE role = "student" ORDER BY name')->fetchAll());
