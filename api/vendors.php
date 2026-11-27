<?php
// api/vendors.php
require __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;

switch ($method) {
    case 'GET':
        $me = require_login();

        if ($id) {
            if ($me['role'] === 'vendor' && (int)$me['id'] !== $id) {
                json_out(['error' => 'Forbidden'], 403);
            }
            $stmt = db()->prepare('SELECT id, name, email, role, created_at FROM users WHERE id = ? AND role = "vendor"');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            $row ? json_out($row) : json_out(['error' => 'Not found'], 404);
        }

        require_role('market_office');

        $page   = max(1, (int)($_GET['page'] ?? 1));
        $per    = min(50, max(1, (int)($_GET['per_page'] ?? 20)));
        $offset = ($page - 1) * $per;
        $q      = trim((string)($_GET['q'] ?? ''));

        if ($q !== '') {
            $stmt = db()->prepare(
                'SELECT id, name, email, created_at FROM users
                 WHERE role = "vendor" AND (name LIKE ? OR email LIKE ?)
                 ORDER BY name LIMIT ' . $per . ' OFFSET ' . $offset
            );
            $stmt->execute(["%$q%", "%$q%"]);
        } else {
            $stmt = db()->query(
                'SELECT id, name, email, created_at FROM users
                 WHERE role = "vendor" ORDER BY name LIMIT ' . $per . ' OFFSET ' . $offset
            );
        }
        json_out($stmt->fetchAll());

    case 'POST':
        require_role('market_office');
        $d = body();
        foreach (['name','email','password'] as $f) {
            if (empty($d[$f])) json_out(['error' => "Missing $f"], 422);
        }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            json_out(['error' => 'Invalid email'], 422);
        }
        try {
            $stmt = db()->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?,?,?,"vendor")');
            $stmt->execute([$d['name'], $d['email'], password_hash($d['password'], PASSWORD_DEFAULT)]);
        } catch (PDOException $e) {
            json_out(['error' => 'Email already exists'], 409);
        }
        json_out(['id' => (int)db()->lastInsertId()], 201);

    case 'PUT':
        require_role('market_office');
        if (!$id) json_out(['error' => 'id required'], 422);
        $d = body();
        $fields = [];
        $params = [];
        if (isset($d['name']))                 { $fields[] = 'name = ?';          $params[] = $d['name']; }
        if (isset($d['email']))                { $fields[] = 'email = ?';         $params[] = $d['email']; }
        if (!empty($d['password']))            { $fields[] = 'password_hash = ?'; $params[] = password_hash($d['password'], PASSWORD_DEFAULT); }
        if (!$fields) json_out(['error' => 'Nothing to update'], 422);
        $params[] = $id;
        $stmt = db()->prepare('UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = ? AND role = "vendor"');
        $stmt->execute($params);
        json_out(['ok' => true]);

    case 'DELETE':
        require_role('market_office');
        if (!$id) json_out(['error' => 'id required'], 422);
        $stmt = db()->prepare('DELETE FROM users WHERE id = ? AND role = "vendor"');
        $stmt->execute([$id]);
        json_out(['ok' => true]);

    default:
        json_out(['error' => 'Method not allowed'], 405);
}