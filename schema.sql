-- Core schema for TMF3973_Project_Prototype (ZUS Coffee)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('member', 'admin') NOT NULL DEFAULT 'member',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category VARCHAR(30) NOT NULL,
    description VARCHAR(255) NOT NULL DEFAULT '',
    price DECIMAL(6,2) NOT NULL,
    image VARCHAR(255) NOT NULL DEFAULT 'spanish_latte.png'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_code VARCHAR(20) NOT NULL UNIQUE,
    customer_name VARCHAR(100) NOT NULL DEFAULT '',
    phone VARCHAR(20) NOT NULL DEFAULT '',
    email VARCHAR(190) NOT NULL DEFAULT '',
    method ENUM('delivery', 'pickup') NOT NULL DEFAULT 'pickup',
    address VARCHAR(255) NOT NULL DEFAULT '',
    city VARCHAR(60) NOT NULL DEFAULT '',
    postcode VARCHAR(10) NOT NULL DEFAULT '',
    notes VARCHAR(255) NOT NULL DEFAULT '',
    payment_method ENUM('card', 'fpx', 'ewallet', 'cash') NOT NULL DEFAULT 'cash',
    payment_detail VARCHAR(60) NOT NULL DEFAULT '',
    subtotal DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    delivery_fee DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    tax DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    total_amount DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    status ENUM('pending', 'completed', 'cancelled') NOT NULL DEFAULT 'completed',
    order_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    customization_notes VARCHAR(255) NOT NULL DEFAULT '',
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS php_sessions (
    id VARCHAR(128) NOT NULL,
    data MEDIUMBLOB NOT NULL,
    timestamp INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    KEY idx_php_sessions_timestamp (timestamp)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO products (name, category, description, price, image) VALUES
('Iced Spanish Latte', 'Coffee', 'Rich espresso layered with sweet condensed milk and fresh milk.', 12.90, 'spanish_latte.png'),
('Iced Americano', 'Coffee', 'Bold double-shot specialty espresso over crystal ice.', 8.90, 'americano.png'),
('Iced Matcha Latte', 'Matcha', 'Ceremonial-grade Japanese matcha whisked with creamy milk.', 13.90, 'matcha_latte.png'),
('Coco Espresso', 'Coconut', 'Tropical coconut water topped with smooth espresso crema.', 11.90, 'spanish_latte.png'),
('Belgian Chocolate', 'Chocolate', 'Velvety dark Belgian cocoa steamed with fresh milk.', 13.50, 'americano.png'),
('Iced Yuzu Honey Tea', 'Tea', 'Refreshing citrus yuzu peel infused with floral honey.', 10.90, 'matcha_latte.png');