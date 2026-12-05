<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

$user = require_login();

json_out([
    'user' => $user
]);
