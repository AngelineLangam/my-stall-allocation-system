<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);

    session_start();
}

$serverConfig = __DIR__ . '/config.server.php';
$localConfig = __DIR__ . '/config.local.php';

if (file_exists($serverConfig)) {
    require_once $serverConfig;
} elseif (file_exists($localConfig)) {
    require_once $localConfig;
} else {
    define('DB_HOST', getenv('DB_HOST') ?: '');
    define('DB_NAME', getenv('DB_NAME') ?: '');
    define('DB_USER', getenv('DB_USER') ?: '');
    define('DB_PASS', getenv('DB_PASS') ?: '');
}

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (
        !defined('DB_HOST') ||
        !defined('DB_NAME') ||
        !defined('DB_USER') ||
        !defined('DB_PASS') ||
        DB_HOST === '' ||
        DB_NAME === '' ||
        DB_USER === ''
    ) {
        error_log('Database configuration is missing.');
        json_out(['error' => 'Database configuration is missing.'], 500);
    }

    try {
        $dsn = 'mysql:host=' . DB_HOST .
            ';dbname=' . DB_NAME .
            ';charset=utf8mb4';

        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        return $pdo;
    } catch (PDOException $e) {
        error_log('Database connection failed: ' . $e->getMessage());
        json_out(['error' => 'Database connection failed.'], 500);
    }
}

function json_out(mixed $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');

    $json = json_encode($data);

    if ($json === false) {
        error_log('JSON encoding failed: ' . json_last_error_msg());
        echo '{"error":"Response encoding failed"}';
        exit;
    }

    echo $json;
    exit;
}

function json_in(): array
{
    $raw = file_get_contents('php://input');

    if ($raw === false || $raw === '') {
        return [];
    }

    $data = json_decode($raw, true);

    return is_array($data) ? $data : [];
}

function body(): array
{
    return json_in();
}

function require_login(): array
{
    if (empty($_SESSION['user'])) {
        json_out(['error' => 'Not authenticated'], 401);
    }

    return $_SESSION['user'];
}

function require_role(string $role): array
{
    $user = require_login();

    if (($user['role'] ?? '') !== $role) {
        json_out([
            'error' => 'Forbidden: requires ' . $role
        ], 403);
    }

    return $user;
}
