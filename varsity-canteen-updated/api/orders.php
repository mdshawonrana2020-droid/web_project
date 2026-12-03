<?php
require __DIR__ . '/../includes/bootstrap.php';
$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];
$flow = ['Pending', 'Preparing', 'Ready', 'Completed'];

if ($method === 'GET') {
    $user = require_user();
    if ($user['role'] === 'staff') {
        $rows = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC, id DESC')->fetchAll();
    } else {
        $st = $pdo->prepare('SELECT * FROM orders WHERE student_id = ? ORDER BY created_at DESC, id DESC');
        $st->execute([$user['student_id']]);
        $rows = $st->fetchAll();
    }
    json_out($rows);
}

if ($method === 'POST') {
    $user = require_user('student');
    $items = body()['items'] ?? [];
    if (!is_array($items) || count($items) === 0) fail('Your cart is empty.');

    // Prices come from the database, never from the browser.
    $lookup = $pdo->prepare('SELECT name, price FROM menu_items WHERE id = ?');
    $lines = [];
    $parts = [];
    $total = 0.0;
    foreach ($items as $it) {
        $id = (int)($it['id'] ?? 0);
        $qty = (int)($it['qty'] ?? 0);
        if ($id <= 0 || $qty < 1 || $qty > 50) fail('Invalid item or quantity.');
        $lookup->execute([$id]);
        $row = $lookup->fetch();
        if (!$row) fail('An item in your cart is no longer on the menu.');
        $lines[] = [$row['name'], $qty, (float)$row['price']];
        $parts[] = $qty . ' x ' . $row['name'];
        $total += $row['price'] * $qty;
    }

    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare("INSERT INTO orders (student_name, student_id, items_summary, total_amount, status) VALUES (?, ?, ?, ?, 'Pending')");
        $st->execute([$user['name'], $user['student_id'], implode(', ', $parts), $total]);
        $orderId = (int)$pdo->lastInsertId();
        $li = $pdo->prepare('INSERT INTO order_items (order_id, item_name, qty, unit_price) VALUES (?, ?, ?, ?)');
        foreach ($lines as $l) $li->execute([$orderId, $l[0], $l[1], $l[2]]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    json_out(['id' => $orderId, 'status' => 'Pending', 'total_amount' => $total], 201);
}

if ($method === 'PATCH') {
    require_staff();
    $id = (int)($_GET['id'] ?? 0);
    $status = (string)(body()['status'] ?? '');
    if (!in_array($status, $flow, true)) fail('status must be Pending, Preparing, Ready or Completed.');

    $st = $pdo->prepare('SELECT status FROM orders WHERE id = ?');
    $st->execute([$id]);
    $order = $st->fetch();
    if (!$order) fail('Order not found.', 404);

    $next = $flow[array_search($order['status'], $flow, true) + 1] ?? null;
    if ($status !== $next) {
        fail('Invalid transition from ' . $order['status'] . '. Next allowed status: ' . ($next ?? 'none') . '.');
    }
    $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$status, $id]);
    json_out(['id' => $id, 'status' => $status]);
}

fail('Method not allowed.', 405);
