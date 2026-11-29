-- OPTIONAL: the app creates all of this automatically on first load.
-- Import this in phpMyAdmin only if you prefer to set the database up by hand.
CREATE DATABASE IF NOT EXISTS varsity_canteen CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE varsity_canteen;

CREATE TABLE IF NOT EXISTS menu_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  category VARCHAR(20) NOT NULL,
  price DOUBLE NOT NULL,
  image_emoji VARCHAR(16)
) CHARACTER SET utf8mb4;

CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_name VARCHAR(100) NOT NULL,
  student_id VARCHAR(50) NOT NULL,
  items_summary TEXT NOT NULL,
  total_amount DOUBLE NOT NULL,
  status VARCHAR(20) DEFAULT 'Pending',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) CHARACTER SET utf8mb4;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  student_id VARCHAR(50) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  verified TINYINT DEFAULT 0,
  code VARCHAR(10) NULL,
  code_expires BIGINT NULL
) CHARACTER SET utf8mb4;
