<?php
// api/applications.php — CRUD + key feature (map, one approved/vendor, fee = size × days)
require __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;
$me     = require_login();

function compute_fee(PDO $pdo, int $stall_id, int $days): array {
    $stmt = $pdo->prepare('SELECT fee_per_day, status FROM stalls WHERE id = ?');
    $stmt->execute([$stall_id]);
    $stall = $stmt->fetch();
    if (!$stall) json_out(['error' => 'Stall not found'], 404);
    if ($stall['status'] !== 'open') json_out(['error' => 'Stall not open'], 409);
    if ($days < 1 || $days > 30)     json_out(['error' => 'Days must be 1-30'], 422);
    return [(float)$stall['fee_per_day'] * $days, $stall];
}

switch ($method) {
    case 'GET':
        if ($id) {
            $stmt = db()->prepare(
                'SELECT a.*, s.section, s.size, s.fee_per_day
                 FROM applications a JOIN stalls s ON s.id = a.stall_id
                 WHERE a.id = ?'
            );
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) json_out(['error' => 'Not found'], 404);
            if ($me['role'] === 'vendor' && (int)$row['vendor_id'] !== (int)$me['id']) {
                json_out(['error' => 'Forbidden'], 403);
            }
            json_out($row);
        }

        $page   = max(1, (int)($_GET['page'] ?? 1));
        $per    = min(50, max(1, (int)($_GET['per_page'] ?? 20)));
        $offset = ($page - 1) * $per;
        $status = trim((string)($_GET['status'] ?? ''));

        $where  = [];
        $params = [];
        if ($me['role'] === 'vendor') {
            $where[]  = 'a.vendor_id = ?';
            $params[] = $me['id'];
        }
        if ($status !== '') {
            $where[]  = 'a.status = ?';
            $params[] = $status;
        }

        $sql = 'SELECT a.*, u.name AS vendor_name, s.section, s.size
                FROM applications a
                JOIN users  u ON u.id = a.vendor_id
                JOIN stalls s ON s.id = a.stall_id';
        if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
        $sql .= ' ORDER BY a.applied_at DESC LIMIT ' . $per . ' OFFSET ' . $offset;

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        json_out($stmt->fetchAll());

    case 'POST':
        if ($me['role'] !== 'vendor') json_out(['error' => 'Only vendors can apply'], 403);

        $d        = body();
        $stall_id = (int)($d['stall_id'] ?? 0);
        $days     = (int)($d['days'] ?? 0);
        if (!$stall_id || !$days) json_out(['error' => 'stall_id and days required'], 422);

        $chk = db()->prepare('SELECT id FROM applications WHERE vendor_id = ? AND status = "approved"');
        $chk->execute([$me['id']]);
        if ($chk->fetch()) json_out(['error' => 'You already have an approved stall'], 409);

        [$total, $_] = compute_fee(db(), $stall_id, $days);

        try {
            $stmt = db()->prepare(
                'INSERT INTO applications (vendor_id, stall_id, days, total_fee, status)
                 VALUES (?,?,?,?,"pending")'
            );
            $stmt->execute([$me['id'], $stall_id, $days, $total]);
        } catch (PDOException $e) {
            json_out(['error' => 'You already have an application'], 409);
        }
        json_out(['id' => (int)db()->lastInsertId(), 'total_fee' => $total], 201);

    case 'PUT':
        if (!$id) json_out(['error' => 'id required'], 422);
        $d = body();

        // --- Vendor path: cancel own pending app ---
        if ($me['role'] === 'vendor') {
            $stmt = db()->prepare('SELECT vendor_id, status FROM applications WHERE id = ?');
            $stmt->execute([$id]);
            $app = $stmt->fetch();
            if (!$app || (int)$app['vendor_id'] !== (int)$me['id']) {
                json_out(['error' => 'Forbidden'], 403);
            }
            if ($app['status'] !== 'pending') {
                json_out(['error' => 'Cannot modify non-pending'], 409);
            }
            if (($d['action'] ?? '') === 'cancel') {
                $del = db()->prepare('DELETE FROM applications WHERE id = ?');
                $del->execute([$id]);
                json_out(['ok' => true, 'cancelled' => true]);
            }
            json_out(['error' => 'No allowed action'], 422);
        }

        // --- Market office path: approve / reject ---
        require_role('market_office');
        $newStatus = (string)($d['status'] ?? '');
        if (!in_array($newStatus, ['approved','rejected'], true)) {
            json_out(['error' => 'status must be approved or rejected'], 422);
        }

        $stmt = db()->prepare('SELECT * FROM applications WHERE id = ?');
        $stmt->execute([$id]);
        $app = $stmt->fetch();
        if (!$app)                         json_out(['error' => 'Not found'], 404);
        if ($app['status'] !== 'pending')  json_out(['error' => 'Already processed'], 409);

        if ($newStatus === 'approved') {
            // KEY FEATURE: one approved stall per vendor
            $chk = db()->prepare('SELECT id FROM applications WHERE vendor_id = ? AND status = "approved"');
            $chk->execute([$app['vendor_id']]);
            if ($chk->fetch()) {
                json_out(['error' => 'Vendor already has an approved stall'], 409);
            }

            // KEY FEATURE: recompute fee server-side
            [$total, $_] = compute_fee(db(), (int)$app['stall_id'], (int)$app['days']);

            db()->beginTransaction();
            try {
                $u = db()->prepare('UPDATE applications SET status = "approved", total_fee = ? WHERE id = ?');
                $u->execute([$total, $id]);
                $s = db()->prepare('UPDATE stalls SET status = "taken" WHERE id = ?');
                $s->execute([$app['stall_id']]);
                db()->commit();
            } catch (Throwable $e) {
                db()->rollBack();
                json_out(['error' => 'Approval failed'], 500);
            }
            json_out(['ok' => true, 'total_fee' => $total]);
        }

        $u = db()->prepare('UPDATE applications SET status = "rejected" WHERE id = ?');
        $u->execute([$id]);
        json_out(['ok' => true]);

    case 'DELETE':
        require_role('market_office');
        if (!$id) json_out(['error' => 'id required'], 422);
        $stmt = db()->prepare('DELETE FROM applications WHERE id = ?');
        $stmt->execute([$id]);
        json_out(['ok' => true]);

    default:
        json_out(['error' => 'Method not allowed'], 405);
}