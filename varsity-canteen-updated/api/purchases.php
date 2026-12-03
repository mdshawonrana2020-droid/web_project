<?php
require __DIR__ . '/../includes/bootstrap.php';
$staff = require_staff();
$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    json_out($pdo->query('SELECT * FROM purchases ORDER BY purchase_date DESC, id DESC LIMIT 200')->fetchAll());
}

if ($method === 'POST') {
    $d = body();
    $item = trim((string)($d['item_name'] ?? ''));
    $qty = $d['quantity'] ?? '';
    $unit = (string)($d['unit'] ?? '');
    $cost = $d['total_cost'] ?? '';
    $supplier = trim((string)($d['supplier'] ?? ''));
    $date = (string)($d['purchase_date'] ?? '');

    if ($item === '' || $qty === '' || $unit === '' || $cost === '' || $date === '') {
        fail('Item, quantity, unit, total cost and date are required.');
    }
    if (!is_numeric($qty) || (float)$qty <= 0) fail('Quantity must be a positive number.');
    if (!is_numeric($cost) || (float)$cost <= 0) fail('Total cost must be a positive number.');
    if (!in_array($unit, ['kg', 'g', 'litre', 'ml', 'pcs', 'dozen', 'packet'], true)) fail('Invalid unit.');
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    if (!$dt || $dt->format('Y-m-d') !== $date) fail('Date must look like YYYY-MM-DD.');

    $st = $pdo->prepare('INSERT INTO purchases (item_name, quantity, unit, total_cost, supplier, purchase_date, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $st->execute([$item, (float)$qty, $unit, (float)$cost, $supplier, $date, $staff['id']]);
    json_out(['id' => (int)$pdo->lastInsertId()], 201);
}

if ($method === 'DELETE') {
    $st = $pdo->prepare('DELETE FROM purchases WHERE id = ?');
    $st->execute([(int)($_GET['id'] ?? 0)]);
    if ($st->rowCount() === 0) fail('Purchase record not found.', 404);
    json_out(['message' => 'Purchase deleted.']);
}

fail('Method not allowed.', 405);
