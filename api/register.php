<?php
// Sign-up is turned off: accounts are created by the administrator (database.sql / seed.php).
require __DIR__ . '/config.php';
fail('Sign-up is disabled. Use a demo account or ask the administrator for an account.', 403);
