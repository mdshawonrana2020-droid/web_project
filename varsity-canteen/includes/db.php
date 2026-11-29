<?php
function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;

    $opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
    $root = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, $opts);
    $root->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, $opts + [
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $pdo->exec("CREATE TABLE IF NOT EXISTS menu_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        category VARCHAR(20) NOT NULL,
        price DOUBLE NOT NULL,
        image_emoji VARCHAR(16)
    ) CHARACTER SET utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_name VARCHAR(100) NOT NULL,
        student_id VARCHAR(50) NOT NULL,
        items_summary TEXT NOT NULL,
        total_amount DOUBLE NOT NULL,
        status VARCHAR(20) DEFAULT 'Pending',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) CHARACTER SET utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        student_id VARCHAR(50) NOT NULL,
        email VARCHAR(150) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        verified TINYINT DEFAULT 0,
        code VARCHAR(10) NULL,
        code_expires BIGINT NULL
    ) CHARACTER SET utf8mb4");

    if ((int)$pdo->query('SELECT COUNT(*) FROM menu_items')->fetchColumn() === 0) {
        $seed = [
            ['Chicken Biryani', 'Meals', 120, '🍛'],
            ['Beef Tehari', 'Meals', 140, '🍚'],
            ['Singara (2 pcs)', 'Snacks', 20, '🥟'],
            ['Vegetable Samosa', 'Snacks', 15, '🔺'],
            ['Chicken Roll', 'Snacks', 45, '🌯'],
            ['Milk Tea', 'Drinks', 15, '🍵'],
            ['Cold Coffee', 'Drinks', 60, '🥤'],
            ['Lemon Juice', 'Drinks', 30, '🍋'],
        ];
        $st = $pdo->prepare('INSERT INTO menu_items (name, category, price, image_emoji) VALUES (?, ?, ?, ?)');
        foreach ($seed as $row) $st->execute($row);
    }
    return $pdo;
}
