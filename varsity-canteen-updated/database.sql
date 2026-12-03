-- OPTIONAL: the app creates and upgrades all of this automatically on first load.
-- Import in phpMyAdmin only if you prefer manual setup.
CREATE DATABASE IF NOT EXISTS varsity_canteen CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE varsity_canteen;

CREATE TABLE IF NOT EXISTS menu_items (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, category VARCHAR(20) NOT NULL,
  price DOUBLE NOT NULL, image_emoji VARCHAR(16)
) CHARACTER SET utf8mb4;

CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY, student_name VARCHAR(100) NOT NULL, student_id VARCHAR(50) NOT NULL,
  items_summary TEXT NOT NULL, total_amount DOUBLE NOT NULL, status VARCHAR(20) DEFAULT 'Pending',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) CHARACTER SET utf8mb4;

CREATE TABLE IF NOT EXISTS order_items (
  id INT AUTO_INCREMENT PRIMARY KEY, order_id INT NOT NULL, item_name VARCHAR(100) NOT NULL,
  qty INT NOT NULL, unit_price DOUBLE NOT NULL, INDEX (order_id)
) CHARACTER SET utf8mb4;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, student_id VARCHAR(50) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(10) NOT NULL DEFAULT 'student', verified TINYINT DEFAULT 0,
  code VARCHAR(10) NULL, code_expires BIGINT NULL
) CHARACTER SET utf8mb4;

CREATE TABLE IF NOT EXISTS purchases (
  id INT AUTO_INCREMENT PRIMARY KEY, item_name VARCHAR(100) NOT NULL, quantity DOUBLE NOT NULL,
  unit VARCHAR(20) NOT NULL, total_cost DOUBLE NOT NULL, supplier VARCHAR(100),
  purchase_date DATE NOT NULL, created_by INT
) CHARACTER SET utf8mb4;

CREATE TABLE IF NOT EXISTS settings (k VARCHAR(50) PRIMARY KEY, v TEXT) CHARACTER SET utf8mb4;
