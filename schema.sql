-- Core authentication schema for TMF3973_Project_Prototype
-- Import into MySQL (phpMyAdmin / XAMPP / InfinityFree) before running auth.

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('member', 'admin') NOT NULL DEFAULT 'member',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL,
  category    VARCHAR(30)  NOT NULL,
  description VARCHAR(255) NOT NULL DEFAULT '',
  price       DECIMAL(6,2) NOT NULL,
  image       VARCHAR(255) NOT NULL DEFAULT ''
);

CREATE TABLE IF NOT EXISTS orders (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  user_id      INT NOT NULL,
  order_code   VARCHAR(20) NOT NULL UNIQUE,
  order_date   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  total_amount DECIMAL(8,2) NOT NULL DEFAULT 0,
  status       ENUM('pending','completed','cancelled') NOT NULL DEFAULT 'completed',
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS order_items (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  order_id   INT NOT NULL,
  product_id INT NOT NULL,
  quantity   INT NOT NULL DEFAULT 1,
  unit_price DECIMAL(6,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- To create an admin account:
-- 1. Register normally via public_user/register/register.php (so password_hash uses PHP password_hash()).
-- 2. Run the query below in phpMyAdmin with that account's email:
-- UPDATE users SET role = 'admin' WHERE email = 'admin@zuscoffee.local';
