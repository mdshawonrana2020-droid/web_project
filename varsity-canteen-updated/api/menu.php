<?php
require __DIR__ . '/../includes/bootstrap.php';
$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    require_user(); // any logged-in student or staff
    json_out($pdo->query('SELECT * FROM menu_items ORDER BY id')->fetchAll());
}

if ($method === 'POST') {
    require_staff();
    $d = body();
    $name = trim((string)($d['name'] ?? ''));
    $category = (string)($d['category'] ?? '');
    $emoji = trim((string)($d['image_emoji'] ?? ''));
    $price = $d['price'] ?? '';

    if ($name === '' || $category === '' || $emoji === '' || $price === '') {
        fail('name, category, price and image_emoji are required.');
    }
    if (!in_array($category, ['Snacks', 'Meals', 'Drinks'], true)) fail('category must be Snacks, Meals or Drinks.');
    if (!is_numeric($price) || (float)$price <= 0) fail('price must be a positive number.');

    $st = $pdo->prepare('INSERT INTO menu_items (name, category, price, image_emoji) VALUES (?, ?, ?, ?)');
    $st->execute([$name, $category, (float)$price, $emoji]);
    json_out(['id' => (int)$pdo->lastInsertId(), 'name' => $name], 201);
}

if ($method === 'DELETE') {
    require_staff();
    $id = (int)($_GET['id'] ?? 0);
    $st = $pdo->prepare('DELETE FROM menu_items WHERE id = ?');
    $st->execute([$id]);
    if ($st->rowCount() === 0) fail('Menu item not found.', 404);
    json_out(['message' => 'Menu item deleted.']);
}

fail('Method not allowed.', 405);
