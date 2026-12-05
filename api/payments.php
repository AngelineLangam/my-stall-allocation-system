<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

$me = require_role('market_office');
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = db()->query(
        'SELECT p.*, a.vendor_id, u.name AS vendor_name, a.total_fee
         FROM payments p
         JOIN applications a ON a.id = p.application_id
         JOIN users u ON u.id = a.vendor_id
         ORDER BY p.paid_at DESC'
    );

    json_out($stmt->fetchAll());
}

if ($method === 'POST') {
    $data = json_in();
    $appId = (int)($data['application_id'] ?? 0);

    if ($appId < 1) {
        json_out(['error' => 'application_id required'], 422);
    }

    try {
        $pdo = db();
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            'SELECT id, total_fee, status
             FROM applications
             WHERE id = ?
             FOR UPDATE'
        );

        $stmt->execute([$appId]);
        $app = $stmt->fetch();

        if (!$app) {
            $pdo->rollBack();
            json_out(['error' => 'Application not found'], 404);
        }

        if ($app['status'] !== 'approved') {
            $pdo->rollBack();
            json_out(['error' => 'Application not approved'], 409);
        }

        $payment = $pdo->prepare(
            'INSERT INTO payments (application_id, amount)
             VALUES (?, ?)'
        );

        $payment->execute([
            $appId,
            $app['total_fee']
        ]);

        $paymentId = (int)$pdo->lastInsertId();

        $pdo->commit();

        json_out([
            'id' => $paymentId
        ], 201);

    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log('PAYMENT CREATE ERROR: ' . $e->getMessage());

        json_out(['error' => 'Unable to record payment'], 500);
    }
}

json_out(['error' => 'Method not allowed'], 405);
