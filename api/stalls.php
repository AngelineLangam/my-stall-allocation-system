<?php
// api/stalls.php
require __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;

switch ($method) {
    case 'GET':
        if ($id) {
            $stmt = db()->prepare('SELECT * FROM stalls WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            $row ? json_out($row) : json_out(['error' => 'Not found'], 404);
        }

        $page = max(1, (int)($_GET['page'] ?? 1));
        $per  = min(50, max(1, (int)($_GET['per_page'] ?? 20)));
        $offset = ($page - 1) * $per;

        $q      = trim((string)($_GET['q'] ?? ''));
        $status = trim((string)($_GET['status'] ?? ''));

        $where  = [];
        $params = [];
        if ($q !== '') {
            $where[]  = '(section LIKE ? OR size LIKE ?)';
            $params[] = "%$q%";
            $params[] = "%$q%";
        }
        if ($status !== '') {
            $where[]  = 'status = ?';
            $params[] = $status;
        }

        $sql = 'SELECT * FROM stalls';
        if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
        $sql .= ' ORDER BY section, size, id LIMIT ' . $per . ' OFFSET ' . $offset;

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        json_out($stmt->fetchAll());

    case 'POST':
        require_role('market_office');
        $d = body();
        foreach (['section','size','fee_per_day'] as $f) {
            if (!isset($d[$f]) || $d[$f] === '') json_out(['error' => "Missing $f"], 422);
        }
        if (!in_array($d['size'], ['small','medium','large'], true)) {
            json_out(['error' => 'Invalid size'], 422);
        }
        $status = $d['status'] ?? 'open';
        if (!in_array($status, ['open','taken','maintenance'], true)) {
            json_out(['error' => 'Invalid status'], 422);
        }
        $stmt = db()->prepare('INSERT INTO stalls (section, size, fee_per_day, status) VALUES (?,?,?,?)');
        $stmt->execute([$d['section'], $d['size'], (float)$d['fee_per_day'], $status]);
        json_out(['id' => (int)db()->lastInsertId()], 201);

    case 'PUT':
        require_role('market_office');
        if (!$id) json_out(['error' => 'id required'], 422);
        $d = body();
        $fields = [];
        $params = [];
        foreach (['section','size','fee_per_day','status'] as $f) {
            if (array_key_exists($f, $d)) {
                $fields[] = "$f = ?";
                $params[] = $d[$f];
            }
        }
        if (!$fields) json_out(['error' => 'Nothing to update'], 422);
        $params[] = $id;
        $stmt = db()->prepare('UPDATE stalls SET ' . implode(', ', $fields) . ' WHERE id = ?');
        $stmt->execute($params);
        json_out(['ok' => true]);

    case 'DELETE':
        require_role('market_office');
        if (!$id) json_out(['error' => 'id required'], 422);
        $stmt = db()->prepare('DELETE FROM stalls WHERE id = ?');
        $stmt->execute([$id]);
        json_out(['ok' => true]);

    default:
        json_out(['error' => 'Method not allowed'], 405);
}