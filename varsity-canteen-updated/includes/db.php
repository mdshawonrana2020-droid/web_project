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

    $pdo->exec("CREATE TABLE IF NOT EXISTS order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        item_name VARCHAR(100) NOT NULL,
        qty INT NOT NULL,
        unit_price DOUBLE NOT NULL,
        INDEX (order_id)
    ) CHARACTER SET utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        student_id VARCHAR(50) NOT NULL,
        email VARCHAR(150) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        role VARCHAR(10) NOT NULL DEFAULT 'student',
        verified TINYINT DEFAULT 0,
        code VARCHAR(10) NULL,
        code_expires BIGINT NULL
    ) CHARACTER SET utf8mb4");

    // Upgrade older installs that do not have the role column yet
    if (!$pdo->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch()) {
        $pdo->exec("ALTER TABLE users ADD COLUMN role VARCHAR(10) NOT NULL DEFAULT 'student'");
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS purchases (
        id INT AUTO_INCREMENT PRIMARY KEY,
        item_name VARCHAR(100) NOT NULL,
        quantity DOUBLE NOT NULL,
        unit VARCHAR(20) NOT NULL,
        total_cost DOUBLE NOT NULL,
        supplier VARCHAR(100),
        purchase_date DATE NOT NULL,
        created_by INT
    ) CHARACTER SET utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
        k VARCHAR(50) PRIMARY KEY,
        v TEXT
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

// ---------- Settings helpers (SMTP details saved from setup.html) ----------
function get_setting(string $key): ?string {
    $st = db()->prepare('SELECT v FROM settings WHERE k = ?');
    $st->execute([$key]);
    $v = $st->fetchColumn();
    return $v === false ? null : (string)$v;
}
function set_setting(string $key, string $value): void {
    db()->prepare('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)')
        ->execute([$key, $value]);
}
function smtp_user(): string {
    $v = get_setting('smtp_user');
    return trim($v !== null && $v !== '' ? $v : SMTP_USER);
}
function smtp_pass(): string {
    $v = get_setting('smtp_pass');
    return preg_replace('/\s+/', '', $v !== null && $v !== '' ? $v : SMTP_PASS);
}
function smtp_configured(): bool {
    return smtp_user() !== '' && smtp_pass() !== '';
}
