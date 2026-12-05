<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

switch ($method) {
    case 'GET':
        if ($id) {
            $stmt = db()->prepare(
                'SELECT * FROM stalls WHERE id = ?'
            );

            $stmt->execute([$id]);
            $row = $stmt->fetch();

            if (!$row) {
                json_out(['error' => 'Not found'], 404);
            }

            json_out($row);
        }

        $page = max(1, (int)($_GET['page'] ?? 1));
        $per = min(50, max(1, (int)($_GET['per_page'] ?? 20)));
        $offset = ($page - 1) * $per;

        $q = trim((string)($_GET['q'] ?? ''));
        $status = trim((string)($_GET['status'] ?? ''));

        $where = [];
        $params = [];

        if ($q !== '') {
            $where[] = '(section LIKE ? OR size LIKE ?)';
            $params[] = "%$q%";
            $params[] = "%$q%";
        }

        if ($status !== '') {
            if (!in_array($status, ['open', 'taken', 'maintenance'], true)) {
                json_out(['error' => 'Invalid status'], 422);
            }

            $where[] = 'status = ?';
            $params[] = $status;
        }

        $sql = 'SELECT * FROM stalls';

        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY section, size, id LIMIT ' . $per . ' OFFSET ' . $offset;

        $stmt = db()->prepare($sql);
        $stmt->execute($params);

        json_out($stmt->fetchAll());

    case 'POST':
        require_role('market_office');

        $data = json_in();

        $section = trim((string)($data['section'] ?? ''));
        $size = (string)($data['size'] ?? '');
        $fee = $data['fee_per_day'] ?? null;
        $status = (string)($data['status'] ?? 'open');

        if ($section === '' || $size === '' || $fee === null || $fee === '') {
            json_out(['error' => 'Missing required fields'], 422);
        }

        if (!in_array($size, ['small', 'medium', 'large'], true)) {
            json_out(['error' => 'Invalid size'], 422);
        }

        if (!is_numeric($fee) || (float)$fee <= 0) {
            json_out(['error' => 'Invalid fee_per_day'], 422);
        }

        if (!in_array($status, ['open', 'taken', 'maintenance'], true)) {
            json_out(['error' => 'Invalid status'], 422);
        }

        $stmt = db()->prepare(
            'INSERT INTO stalls (section, size, fee_per_day, status)
             VALUES (?, ?, ?, ?)'
        );

        $stmt->execute([
            $section,
            $size,
            (float)$fee,
            $status
        ]);

        json_out([
            'id' => (int)db()->lastInsertId()
        ], 201);

    case 'PUT':
        require_role('market_office');

        if (!$id || $id < 1) {
            json_out(['error' => 'id required'], 422);
        }

        $data = json_in();
        $fields = [];
        $params = [];

        if (array_key_exists('section', $data)) {
            $section = trim((string)$data['section']);

            if ($section === '') {
                json_out(['error' => 'Invalid section'], 422);
            }

            $fields[] = 'section = ?';
            $params[] = $section;
        }

        if (array_key_exists('size', $data)) {
            if (!in_array($data['size'], ['small', 'medium', 'large'], true)) {
                json_out(['error' => 'Invalid size'], 422);
            }

            $fields[] = 'size = ?';
            $params[] = $data['size'];
        }

        if (array_key_exists('fee_per_day', $data)) {
            if (!is_numeric($data['fee_per_day']) || (float)$data['fee_per_day'] <= 0) {
                json_out(['error' => 'Invalid fee_per_day'], 422);
            }

            $fields[] = 'fee_per_day = ?';
            $params[] = (float)$data['fee_per_day'];
        }

        if (array_key_exists('status', $data)) {
            if (!in_array($data['status'], ['open', 'taken', 'maintenance'], true)) {
                json_out(['error' => 'Invalid status'], 422);
            }

            $fields[] = 'status = ?';
            $params[] = $data['status'];
        }

        if (!$fields) {
            json_out(['error' => 'Nothing to update'], 422);
        }

        $params[] = $id;

        $stmt = db()->prepare(
            'UPDATE stalls SET ' . implode(', ', $fields) . ' WHERE id = ?'
        );

        $stmt->execute($params);

        if ($stmt->rowCount() === 0) {
            $check = db()->prepare('SELECT id FROM stalls WHERE id = ?');
            $check->execute([$id]);

            if (!$check->fetch()) {
                json_out(['error' => 'Stall not found'], 404);
            }
        }

        json_out(['ok' => true]);

    case 'DELETE':
        require_role('market_office');

        if (!$id || $id < 1) {
            json_out(['error' => 'id required'], 422);
        }

        $stmt = db()->prepare(
            'DELETE FROM stalls WHERE id = ?'
        );

        try {
            $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log('STALL DELETE ERROR: ' . $e->getMessage());

            json_out([
                'error' => 'Unable to delete stall. It may have existing applications.'
            ], 409);
        }

        if ($stmt->rowCount() !== 1) {
            json_out(['error' => 'Stall not found'], 404);
        }

        json_out(['ok' => true]);

    default:
        json_out(['error' => 'Method not allowed'], 405);
}
