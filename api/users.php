<?php
// Users: the photographer needs the list of students to tag them.
require_once __DIR__ . '/_rules.php';

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        require_role('photographer');
        respond(db()->query('SELECT id, name, email FROM users WHERE role = "student" ORDER BY name')->fetchAll());
    default:
        fail('Method not allowed', 405);
}
