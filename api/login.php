<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['error' => 'POST required'], 405);
}

$data = json_in();

$email = trim((string)($data['email'] ?? ''));
$password = (string)($data['password'] ?? '');

if ($email === '' || $password === '') {
    json_out(['error' => 'Email and password required'], 422);
}

try {
    $stmt = db()->prepare(
        'SELECT id, name, email, password_hash, role
         FROM users
         WHERE email = ?
         LIMIT 1'
    );

    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        json_out(['error' => 'Invalid credentials'], 401);
    }

    session_regenerate_id(true);

    $_SESSION['user'] = [
        'id' => (int)$user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role']
    ];

    json_out([
        'user' => $_SESSION['user']
    ]);
} catch (Throwable $e) {
    error_log('LOGIN ERROR: ' . $e->getMessage());

    json_out(['error' => 'Login failed'], 500);
}
