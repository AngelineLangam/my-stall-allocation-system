<?php
// api/health.php
require __DIR__ . '/config.php';

try {
    db()->query('SELECT 1');
    json_out(['ok' => true, 'time' => date('c')]);
} catch (Throwable $e) {
    json_out(['ok' => false, 'error' => 'DB unreachable'], 500);
}