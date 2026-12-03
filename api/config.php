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

// 1. Check if we are on the live server (it will have its own config file)
// If not, fallback to the local XAMPP setup.
$localConfigPath = __DIR__ . '/config.local.php';

if (file_exists($localConfigPath)) {
    require $localConfigPath; // Loads local XAMPP credentials
} else {
    // THIS IS FOR THE LIVE SERVER
    // Your instructor's server likely uses these defaults, or you need to 
    // get the exact DB_NAME, DB_USER, DB_PASS from your hosting panel.
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'your_live_database_name'); // <-- UPDATE THIS if needed
    define('DB_USER', 'your_live_database_user'); // <-- UPDATE THIS if needed
    define('DB_PASS', 'your_live_database_pass'); // <-- UPDATE THIS if needed
}

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            // Log the real error so you can see it in the server logs
            error_log("Database connection failed: " . $e->getMessage());
            json_out(['error' => 'Database connection error. Please contact support.'], 500);
        }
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