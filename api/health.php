<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

try {
    db()->query('SELECT 1');

    json_out([
        'ok' => true,
        'database' => 'connected',
        'time' => date('c')
    ]);
} catch (Throwable $e) {
    error_log('Health check failed: ' . $e->getMessage());

    json_out([
        'ok' => false,
        'error' => 'Database unreachable'
    ], 500);
}
