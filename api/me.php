<?php
// api/me.php
require __DIR__ . '/config.php';
$u = require_login();
json_out(['user' => $u]);