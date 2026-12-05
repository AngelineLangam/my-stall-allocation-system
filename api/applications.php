<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$me = require_login();

function compute_fee(PDO $pdo, int $stallId, int $days): float
{
    if ($days < 1 || $days > 30) {
        json_out(['error' => 'Days must be 1-30'], 422);
    }

    $stmt = $pdo->prepare(
        'SELECT fee_per_day, status FROM stalls WHERE id = ?'
    );

    $stmt->execute([$stallId]);
    $stall = $stmt->fetch();

    if (!$stall) {
        json_out(['error' => 'Stall not found'], 404);
    }

    if ($stall['status'] !== 'open') {
        json_out(['error' => 'Stall not open'], 409);
    }

    return (float)$stall['fee_per_day'] * $days;
}

switch ($method) {
    case 'GET':
        if ($id) {
            $stmt = db()->prepare(
                'SELECT a.*, s.section, s.size, s.fee_per_day
                 FROM applications a
                 JOIN stalls s ON s.id = a.stall_id
                 WHERE a.id = ?'
            );

            $stmt->execute([$id]);
            $row = $stmt->fetch();

            if (!$row) {
                json_out(['error' => 'Not found'], 404);
            }

            if (
                $me['role'] === 'vendor' &&
                (int)$row['vendor_id'] !== (int)$me['id']
            ) {
                json_out(['error' => 'Forbidden'], 403);
            }

            json_out($row);
        }

        $page = max(1, (int)($_GET['page'] ?? 1));
        $per = min(50, max(1, (int)($_GET['per_page'] ?? 20)));
        $offset = ($page - 1) * $per;
        $status = trim((string)($_GET['status'] ?? ''));

        $where = [];
        $params = [];

        if ($me['role'] === 'vendor') {
            $where[] = 'a.vendor_id = ?';
            $params[] = $me['id'];
        } elseif ($me['role'] !== 'market_office') {
            json_out(['error' => 'Forbidden'], 403);
        }

        if ($status !== '') {
            if (!in_array($status, ['pending', 'approved', 'rejected'], true)) {
                json_out(['error' => 'Invalid status'], 422);
            }

            $where[] = 'a.status = ?';
            $params[] = $status;
        }

        $sql = 'SELECT a.*, u.name AS vendor_name, s.section, s.size
                FROM applications a
                JOIN users u ON u.id = a.vendor_id
                JOIN stalls s ON s.id = a.stall_id';

        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY a.applied_at DESC LIMIT ' . $per . ' OFFSET ' . $offset;

        $stmt = db()->prepare($sql);
        $stmt->execute($params);

        json_out($stmt->fetchAll());

    case 'POST':
        if ($me['role'] !== 'vendor') {
            json_out(['error' => 'Only vendors can apply'], 403);
        }

        $data = json_in();

        $stallId = (int)($data['stall_id'] ?? 0);
        $days = (int)($data['days'] ?? 0);

        if ($stallId < 1 || $days < 1) {
            json_out(['error' => 'stall_id and days required'], 422);
        }

        if ($days > 30) {
            json_out(['error' => 'Days must be 1-30'], 422);
        }

        $pdo = db();

        $check = $pdo->prepare(
            'SELECT id FROM applications
             WHERE vendor_id = ? AND status = ?'
        );

        $check->execute([$me['id'], 'approved']);

        if ($check->fetch()) {
            json_out(['error' => 'You already have an approved stall'], 409);
        }

        $total = compute_fee($pdo, $stallId, $days);

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO applications
                 (vendor_id, stall_id, days, total_fee, status)
                 VALUES (?, ?, ?, ?, ?)'
            );

            $stmt->execute([
                $me['id'],
                $stallId,
                $days,
                $total,
                'pending'
            ]);

            json_out([
                'id' => (int)$pdo->lastInsertId(),
                'total_fee' => $total
            ], 201);

        } catch (PDOException $e) {
            error_log('APPLICATION CREATE ERROR: ' . $e->getMessage());

            if (
                $e->getCode() === '23000' ||
                (int)($e->errorInfo[1] ?? 0) === 1062
            ) {
                json_out(['error' => 'You already have an application'], 409);
            }

            json_out(['error' => 'Unable to create application'], 500);
        }

    case 'PUT':
        if (!$id || $id < 1) {
            json_out(['error' => 'id required'], 422);
        }

        $data = json_in();

        if ($me['role'] === 'vendor') {
            $stmt = db()->prepare(
                'SELECT vendor_id, status
                 FROM applications
                 WHERE id = ?'
            );

            $stmt->execute([$id]);
            $app = $stmt->fetch();

            if (!$app || (int)$app['vendor_id'] !== (int)$me['id']) {
                json_out(['error' => 'Forbidden'], 403);
            }

            if ($app['status'] !== 'pending') {
                json_out(['error' => 'Cannot modify non-pending'], 409);
            }

            if (($data['action'] ?? '') === 'cancel') {
                $delete = db()->prepare(
                    'DELETE FROM applications
                     WHERE id = ? AND vendor_id = ? AND status = ?'
                );

                $delete->execute([$id, $me['id'], 'pending']);

                if ($delete->rowCount() !== 1) {
                    json_out(['error' => 'Unable to cancel application'], 409);
                }

                json_out([
                    'ok' => true,
                    'cancelled' => true
                ]);
            }

            json_out(['error' => 'No allowed action'], 422);
        }

        if ($me['role'] !== 'market_office') {
            json_out(['error' => 'Forbidden'], 403);
        }

        $newStatus = (string)($data['status'] ?? '');

        if (!in_array($newStatus, ['approved', 'rejected'], true)) {
            json_out([
                'error' => 'status must be approved or rejected'
            ], 422);
        }

        $pdo = db();

        if ($newStatus === 'rejected') {
            $stmt = $pdo->prepare(
                'UPDATE applications
                 SET status = ?
                 WHERE id = ? AND status = ?'
            );

            $stmt->execute(['rejected', $id, 'pending']);

            if ($stmt->rowCount() !== 1) {
                json_out([
                    'error' => 'Application not found or already processed'
                ], 409);
            }

            json_out(['ok' => true]);
        }

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'SELECT *
                 FROM applications
                 WHERE id = ?
                 FOR UPDATE'
            );

            $stmt->execute([$id]);
            $app = $stmt->fetch();

            if (!$app) {
                $pdo->rollBack();
                json_out(['error' => 'Not found'], 404);
            }

            if ($app['status'] !== 'pending') {
                $pdo->rollBack();
                json_out(['error' => 'Already processed'], 409);
            }

            $check = $pdo->prepare(
                'SELECT id
                 FROM applications
                 WHERE vendor_id = ? AND status = ?
                 FOR UPDATE'
            );

            $check->execute([$app['vendor_id'], 'approved']);

            if ($check->fetch()) {
                $pdo->rollBack();

                json_out([
                    'error' => 'Vendor already has an approved stall'
                ], 409);
            }

            $stallStmt = $pdo->prepare(
                'SELECT id, fee_per_day, status
                 FROM stalls
                 WHERE id = ?
                 FOR UPDATE'
            );

            $stallStmt->execute([$app['stall_id']]);
            $stall = $stallStmt->fetch();

            if (!$stall) {
                $pdo->rollBack();
                json_out(['error' => 'Stall not found'], 404);
            }

            if ($stall['status'] !== 'open') {
                $pdo->rollBack();
                json_out(['error' => 'Stall not open'], 409);
            }

            $days = (int)$app['days'];

            if ($days < 1 || $days > 30) {
                $pdo->rollBack();
                json_out(['error' => 'Days must be 1-30'], 422);
            }

            $total = (float)$stall['fee_per_day'] * $days;

            $updateApplication = $pdo->prepare(
                'UPDATE applications
                 SET status = ?, total_fee = ?
                 WHERE id = ? AND status = ?'
            );

            $updateApplication->execute([
                'approved',
                $total,
                $id,
                'pending'
            ]);

            if ($updateApplication->rowCount() !== 1) {
                throw new RuntimeException('Application status update failed');
            }

            $updateStall = $pdo->prepare(
                'UPDATE stalls
                 SET status = ?
                 WHERE id = ? AND status = ?'
            );

            $updateStall->execute([
                'taken',
                $app['stall_id'],
                'open'
            ]);

            if ($updateStall->rowCount() !== 1) {
                throw new RuntimeException('Stall status update failed');
            }

            $pdo->commit();

            json_out([
                'ok' => true,
                'total_fee' => $total
            ]);

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('APPLICATION APPROVAL ERROR: ' . $e->getMessage());

            json_out([
                'error' => 'Approval failed'
            ], 500);
        }

    case 'DELETE':
        if ($me['role'] !== 'market_office') {
            json_out(['error' => 'Forbidden'], 403);
        }

        if (!$id || $id < 1) {
            json_out(['error' => 'id required'], 422);
        }

        $stmt = db()->prepare(
            'DELETE FROM applications WHERE id = ?'
        );

        $stmt->execute([$id]);

        if ($stmt->rowCount() !== 1) {
            json_out(['error' => 'Application not found'], 404);
        }

        json_out(['ok' => true]);

    default:
        json_out(['error' => 'Method not allowed'], 405);
}
