<?php
declare(strict_types=1);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

// Load environment-specific database settings
$localConfig = __DIR__ . '/config.local.php';
$serverConfig = __DIR__ . '/config.server.php';

if (file_exists($localConfig)) {
    require $localConfig;
} elseif (file_exists($serverConfig)) {
    require $serverConfig;
} else {
    define('DB_HOST', getenv('DB_HOST') ?: '');
    define('DB_NAME', getenv('DB_NAME') ?: '');
    define('DB_USER', getenv('DB_USER') ?: '');
    define('DB_PASS', getenv('DB_PASS') ?: '');
}

// Database connection
function db(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        if (!defined('DB_HOST') || !defined('DB_NAME') ||
            !defined('DB_USER') || !defined('DB_PASS') ||
            DB_HOST === '' || DB_NAME === '' || DB_USER === '') {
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

        } catch (PDOException $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            json_out(['error' => 'Database connection failed.'], 500);
        }
    }

    return $pdo;
}

// JSON response
function json_out($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// Read JSON request
function body(): array {
    $raw = file_get_contents('php://input');

    if (!$raw) {
        return [];
    }

    $data = json_decode($raw, true);

    return is_array($data) ? $data : [];
}

// Check authentication
function require_login(): array {
    if (empty($_SESSION['user'])) {
        json_out(['error' => 'Not authenticated'], 401);
    }

    return $_SESSION['user'];
}

// Check user role
function require_role(string $role): array {
    $user = require_login();

    if ($user['role'] !== $role) {
        json_out(['error' => 'Forbidden: requires ' . $role], 403);
    }

    return $user;
}
