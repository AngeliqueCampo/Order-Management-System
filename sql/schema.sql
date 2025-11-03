CREATE DATABASE IF NOT EXISTS sugarpop_pos;
USE sugarpop_pos;

-- Users
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'superadmin') NOT NULL DEFAULT 'admin',
    status ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
    added_by INT NULL,
    date_added DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (added_by) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_username (username),
    INDEX idx_role (role),
    INDEX idx_status (status)
)

-- Products
CREATE TABLE products (
    product_id INT AUTO_INCREMENT PRIMARY KEY,
    product_name VARCHAR(100) NOT NULL,
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0),
    image_path VARCHAR(255) DEFAULT 'img/default.png',
    added_by INT NOT NULL,
    date_added DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (added_by) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_product_name (product_name),
    INDEX idx_date_added (date_added)
)

-- Orders
CREATE TABLE orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    total_amount DECIMAL(10, 2) NOT NULL CHECK (total_amount >= 0),
    cash_received DECIMAL(10, 2) NOT NULL CHECK (cash_received >= 0),
    change_amount DECIMAL(10, 2) NOT NULL CHECK (change_amount >= 0),
    added_by INT NOT NULL,
    date_added DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (added_by) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_date_added (date_added),
    INDEX idx_added_by (added_by)
)

-- Order Items Table (Transaction Details)
CREATE TABLE order_items (
    order_item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(100) NOT NULL,
    quantity INT NOT NULL CHECK (quantity > 0),
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0),
    subtotal DECIMAL(10, 2) NOT NULL CHECK (subtotal >= 0),
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
    INDEX idx_order_id (order_id),
    INDEX idx_product_id (product_id)
)

-- Super Admin
INSERT INTO users (username, password, full_name, role, status, added_by) 
VALUES (
    'superadmin', 
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 
    'Super Administrator', 
    'superadmin', 
    'active',
    NULL
);

-- Sample Products 
INSERT INTO products (product_name, price, image_path, added_by) VALUES
('Berry Bliss', 120.00, 'img/berry.png', 1),
('Choco Loco', 130.00, 'img/choco-loco.png', 1),
('Caramel Crunch', 125.00, 'img/caramel.png', 1),
('Strawberry Shortcake', 115.00, 'img/strawberry-shortcake.png', 1),
('Cookies & Cream', 110.00, 'img/cookies.png', 1),
('Red Velvet', 130.00, 'img/red-velvet.png', 1),
('Lemon Meringue', 120.00, 'img/lemon-meringue.png', 1),
('Matcha', 135.00, 'img/matcha.png', 1),
('Peanut Butter', 125.00, 'img/peanut.png', 1);
