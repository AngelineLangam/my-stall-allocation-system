<?php

declare(strict_types=1);

// ---------------------------------------------------------
// SESSION CONFIGURATION
// ---------------------------------------------------------

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== 'off',
    ]);

    session_start();
}


// ---------------------------------------------------------
// JSON RESPONSE
// ---------------------------------------------------------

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


// ---------------------------------------------------------
// DATABASE CONFIGURATION
// ---------------------------------------------------------

function load_config(): array
{
    /*
     * STAGING / PRODUCTION
     *
     * Follows the instructor's LockerLumina configuration.
     * The hosting environment should provide this file.
     */

    $serverConfig = __DIR__ . '/../../config.php';

    if (is_file($serverConfig)) {
        $config = require $serverConfig;

        if (is_array($config)) {
            return $config;
        }

        error_log('Server database config must return an array.');

        json_out([
            'error' => 'Invalid server database configuration.'
        ], 500);
    }


    /*
     * LOCAL DEVELOPMENT
     *
     * Copy config.local.example.php to config.local.php.
     */

    $localConfig = __DIR__ . '/config.local.php';

    if (is_file($localConfig)) {
        $config = require $localConfig;

        if (is_array($config)) {
            return $config;
        }

        // Backward compatibility with constant-based config files.
        if (
            defined('DB_HOST') &&
            defined('DB_NAME') &&
            defined('DB_USER') &&
            defined('DB_PASS')
        ) {
            return [
                'db_host' => DB_HOST,
                'db_name' => DB_NAME,
                'db_user' => DB_USER,
                'db_pass' => DB_PASS,
            ];
        }

        error_log('Local database config has an invalid format.');

        json_out([
            'error' => 'Invalid local database configuration.'
        ], 500);
    }


    /*
     * ENVIRONMENT VARIABLES
     *
     * Optional fallback.
     */

    $host = getenv('DB_HOST');
    $name = getenv('DB_NAME');
    $user = getenv('DB_USER');
    $pass = getenv('DB_PASS');

    if ($host !== false && $name !== false && $user !== false) {
        return [
            'db_host' => $host,
            'db_name' => $name,
            'db_user' => $user,
            'db_pass' => $pass !== false ? $pass : '',
        ];
    }

    error_log('Database configuration is missing.');

    json_out([
        'error' => 'Database configuration is missing.'
    ], 500);
}


// ---------------------------------------------------------
// MYSQL CONNECTION
// ---------------------------------------------------------

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = load_config();

    $host = $config['db_host'] ?? '';
    $name = $config['db_name'] ?? '';
    $user = $config['db_user'] ?? '';
    $pass = $config['db_pass'] ?? '';

    if (
        !is_string($host) ||
        !is_string($name) ||
        !is_string($user) ||
        !is_string($pass) ||
        $host === '' ||
        $name === '' ||
        $user === ''
    ) {
        error_log('Database configuration contains missing or invalid values.');

        json_out([
            'error' => 'Database configuration is incomplete.'
        ], 500);
    }

    try {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=utf8mb4',
            $host,
            $name
        );

        $pdo = new PDO(
            $dsn,
            $user,
            $pass,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );

        return $pdo;

    } catch (PDOException $e) {

        error_log(
            'Database connection failed: ' . $e->getMessage()
        );

        json_out([
            'error' => 'Database connection failed.'
        ], 500);
    }
}


// ---------------------------------------------------------
// JSON REQUEST INPUT
// ---------------------------------------------------------

function json_in(): array
{
    $raw = file_get_contents('php://input');

    if ($raw === false || $raw === '') {
        return [];
    }

    $data = json_decode($raw, true);

    return is_array($data) ? $data : [];
}


// Backward compatibility for existing API endpoints.
function body(): array
{
    return json_in();
}


// ---------------------------------------------------------
// AUTHENTICATION
// ---------------------------------------------------------

function require_login(): array
{
    if (empty($_SESSION['user'])) {
        json_out([
            'error' => 'Not authenticated'
        ], 401);
    }

    return $_SESSION['user'];
}


// ---------------------------------------------------------
// ROLE AUTHORIZATION
// ---------------------------------------------------------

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
