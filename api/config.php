<?php
// api/config.php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// 1. Check if the live server provided a local config file
$localConfigPath = __DIR__ . '/config.local.php';

if (file_exists($localConfigPath)) {
    // The server environment (AWS/Instructor's server)
    require $localConfigPath;
} else {
    // 2. Local XAMPP environment fallback
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'tiangelumina'); // Make sure this matches your local DB name
    define('DB_USER', 'root');
    define('DB_PASS', '');
}

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

function json_out($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function body(): array {
    $raw = file_get_contents('php://input');
    if ($raw === '' || $raw === false) return [];
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function require_login(): array {
    if (empty($_SESSION['user'])) {
        json_out(['error' => 'Not authenticated'], 401);
    }
    return $_SESSION['user'];
}

function require_role(string $role): array {
    $u = require_login();
    if ($u['role'] !== $role) {
        json_out(['error' => 'Forbidden: requires ' . $role], 403);
    }
    return $u;
}