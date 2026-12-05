<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

switch ($method) {
    case 'GET':
        $me = require_login();

        if ($id) {
            if ($me['role'] === 'vendor' && (int)$me['id'] !== $id) {
                json_out(['error' => 'Forbidden'], 403);
            }

            if (!in_array($me['role'], ['vendor', 'market_office'], true)) {
                json_out(['error' => 'Forbidden'], 403);
            }

            $stmt = db()->prepare(
                'SELECT id, name, email, role, created_at
                 FROM users
                 WHERE id = ? AND role = ?'
            );

            $stmt->execute([$id, 'vendor']);
            $row = $stmt->fetch();

            if (!$row) {
                json_out(['error' => 'Not found'], 404);
            }

            json_out($row);
        }

        require_role('market_office');

        $page = max(1, (int)($_GET['page'] ?? 1));
        $per = min(50, max(1, (int)($_GET['per_page'] ?? 20)));
        $offset = ($page - 1) * $per;
        $q = trim((string)($_GET['q'] ?? ''));

        if ($q !== '') {
            $stmt = db()->prepare(
                'SELECT id, name, email, created_at
                 FROM users
                 WHERE role = ? AND (name LIKE ? OR email LIKE ?)
                 ORDER BY name
                 LIMIT ' . $per . ' OFFSET ' . $offset
            );

            $stmt->execute([
                'vendor',
                "%$q%",
                "%$q%"
            ]);
        } else {
            $stmt = db()->prepare(
                'SELECT id, name, email, created_at
                 FROM users
                 WHERE role = ?
                 ORDER BY name
                 LIMIT ' . $per . ' OFFSET ' . $offset
            );

            $stmt->execute(['vendor']);
        }

        json_out($stmt->fetchAll());

    case 'POST':
        require_role('market_office');

        $data = json_in();

        $name = trim((string)($data['name'] ?? ''));
        $email = trim((string)($data['email'] ?? ''));
        $password = (string)($data['password'] ?? '');

        if ($name === '' || $email === '' || $password === '') {
            json_out(['error' => 'Name, email and password required'], 422);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            json_out(['error' => 'Invalid email'], 422);
        }

        try {
            $stmt = db()->prepare(
                'INSERT INTO users (name, email, password_hash, role)
                 VALUES (?, ?, ?, ?)'
            );

            $stmt->execute([
                $name,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                'vendor'
            ]);

            json_out([
                'id' => (int)db()->lastInsertId()
            ], 201);

        } catch (PDOException $e) {
            error_log('VENDOR CREATE ERROR: ' . $e->getMessage());

            if (
                $e->getCode() === '23000' ||
                (int)($e->errorInfo[1] ?? 0) === 1062
            ) {
                json_out(['error' => 'Email already exists'], 409);
            }

            json_out(['error' => 'Unable to create vendor'], 500);
        }

    case 'PUT':
        require_role('market_office');

        if (!$id || $id < 1) {
            json_out(['error' => 'id required'], 422);
        }

        $data = json_in();
        $fields = [];
        $params = [];

        if (array_key_exists('name', $data)) {
            $name = trim((string)$data['name']);

            if ($name === '') {
                json_out(['error' => 'Invalid name'], 422);
            }

            $fields[] = 'name = ?';
            $params[] = $name;
        }

        if (array_key_exists('email', $data)) {
            $email = trim((string)$data['email']);

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                json_out(['error' => 'Invalid email'], 422);
            }

            $fields[] = 'email = ?';
            $params[] = $email;
        }

        if (!empty($data['password'])) {
            $fields[] = 'password_hash = ?';
            $params[] = password_hash((string)$data['password'], PASSWORD_DEFAULT);
        }

        if (!$fields) {
            json_out(['error' => 'Nothing to update'], 422);
        }

        $params[] = $id;

        try {
            $stmt = db()->prepare(
                'UPDATE users SET ' . implode(', ', $fields) . '
                 WHERE id = ? AND role = ?'
            );

            $params[] = 'vendor';
            $stmt->execute($params);

            $check = db()->prepare(
                'SELECT id FROM users WHERE id = ? AND role = ?'
            );

            $check->execute([$id, 'vendor']);

            if (!$check->fetch()) {
                json_out(['error' => 'Vendor not found'], 404);
            }

            json_out(['ok' => true]);

        } catch (PDOException $e) {
            error_log('VENDOR UPDATE ERROR: ' . $e->getMessage());

            if (
                $e->getCode() === '23000' ||
                (int)($e->errorInfo[1] ?? 0) === 1062
            ) {
                json_out(['error' => 'Email already exists'], 409);
            }

            json_out(['error' => 'Unable to update vendor'], 500);
        }

    case 'DELETE':
        require_role('market_office');

        if (!$id || $id < 1) {
            json_out(['error' => 'id required'], 422);
        }

        $stmt = db()->prepare(
            'DELETE FROM users WHERE id = ? AND role = ?'
        );

        $stmt->execute([$id, 'vendor']);

        if ($stmt->rowCount() !== 1) {
            json_out(['error' => 'Vendor not found'], 404);
        }

        json_out(['ok' => true]);

    default:
        json_out(['error' => 'Method not allowed'], 405);
}
