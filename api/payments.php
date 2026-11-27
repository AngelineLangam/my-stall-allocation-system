<?php
// api/payments.php
require __DIR__ . '/config.php';
require_role('market_office');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = db()->query(
        'SELECT p.*, a.vendor_id, u.name AS vendor_name, a.total_fee
         FROM payments p
         JOIN applications a ON a.id = p.application_id
         JOIN users u        ON u.id = a.vendor_id
         ORDER BY p.paid_at DESC'
    );
    json_out($stmt->fetchAll());
}

if ($method === 'POST') {
    $d     = body();
    $appId = (int)($d['application_id'] ?? 0);
    if (!$appId) json_out(['error' => 'application_id required'], 422);

    $stmt = db()->prepare('SELECT total_fee, status FROM applications WHERE id = ?');
    $stmt->execute([$appId]);
    $app = $stmt->fetch();
    if (!$app)                       json_out(['error' => 'Application not found'], 404);
    if ($app['status'] !== 'approved') json_out(['error' => 'Application not approved'], 409);

    $stmt = db()->prepare('INSERT INTO payments (application_id, amount) VALUES (?,?)');
    $stmt->execute([$appId, $app['total_fee']]);
    json_out(['id' => (int)db()->lastInsertId()], 201);
}

json_out(['error' => 'Method not allowed'], 405);