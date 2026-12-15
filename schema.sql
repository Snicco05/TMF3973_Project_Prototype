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

-- To create an admin account:
-- 1. Register normally via public_user/register/register.php (so password_hash uses PHP password_hash()).
-- 2. Run the query below in phpMyAdmin with that account's email:
-- UPDATE users SET role = 'admin' WHERE email = 'admin@zuscoffee.local';
