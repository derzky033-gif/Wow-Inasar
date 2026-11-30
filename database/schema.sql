CREATE DATABASE IF NOT EXISTS wow_inasal_kiosk CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE wow_inasal_kiosk;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'cashier', 'kitchen') NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS menu_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    code VARCHAR(20) DEFAULT '',
    name VARCHAR(120) NOT NULL,
    description VARCHAR(255) DEFAULT '',
    price DECIMAL(10, 2) NOT NULL,
    image_path VARCHAR(255) DEFAULT '',
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_menu_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ingredients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    unit VARCHAR(30) NOT NULL,
    stock_qty DECIMAL(10, 2) NOT NULL DEFAULT 0,
    min_stock_qty DECIMAL(10, 2) NOT NULL DEFAULT 10,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS menu_ingredients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    menu_item_id INT NOT NULL,
    ingredient_id INT NOT NULL,
    qty_required DECIMAL(10, 2) NOT NULL DEFAULT 1,
    CONSTRAINT fk_mi_menu FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE CASCADE,
    CONSTRAINT fk_mi_ingredient FOREIGN KEY (ingredient_id) REFERENCES ingredients(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    queue_number VARCHAR(20) NOT NULL,
    order_type ENUM('dine_in', 'take_out') NOT NULL DEFAULT 'dine_in',
    total_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    payment_status ENUM('pending', 'paid', 'cancelled') NOT NULL DEFAULT 'pending',
    payment_method ENUM('cash', 'ewallet') DEFAULT NULL,
    payment_reference VARCHAR(100) DEFAULT '',
    ewallet_account VARCHAR(150) DEFAULT '',
    amount_tendered DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    change_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    order_status ENUM('pending_payment', 'prepare', 'cooking', 'ready', 'claimed', 'cancelled') NOT NULL DEFAULT 'pending_payment',
    cashier_id INT DEFAULT NULL,
    last_rung_at DATETIME DEFAULT NULL,
    paid_at DATETIME DEFAULT NULL,
    claimed_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_order_cashier FOREIGN KEY (cashier_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    menu_item_id INT DEFAULT NULL,
    item_name VARCHAR(120) NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    subtotal DECIMAL(10, 2) NOT NULL,
    CONSTRAINT fk_oi_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_oi_menu FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payment_settings (
    id INT PRIMARY KEY,
    ewallet_provider VARCHAR(60) NOT NULL DEFAULT 'GCash',
    account_name VARCHAR(120) NOT NULL,
    account_number VARCHAR(40) NOT NULL,
    qr_image_path VARCHAR(255) DEFAULT '',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO payment_settings (id, ewallet_provider, account_name, account_number, qr_image_path) VALUES
(1, 'GCash', 'Eves Food House - WOW INASAL', '09155813239', '');

INSERT IGNORE INTO users (username, password_hash, full_name, role) VALUES
('admin', '$2y$10$TEl4YAb6/L07m7qbk94/tubj9PNgFOQAYvXxiftBHxXnKQcjAyMXe', 'System Administrator', 'admin'),
('cashier1', '$2y$10$nsPcJLIUAStOIFGvImA2purTbeMjGx.Y2TXUTRejmtckMFGIr218W', 'Front Counter Cashier', 'cashier'),
('kitchen1', '$2y$10$moGuB9wRmI3JzaxH6Bjq4eMxrKVDPqu1yYdI4vloNSu917iwYrV1e', 'Kitchen Grill Staff', 'kitchen');

INSERT IGNORE INTO categories (id, name, sort_order) VALUES
(1, 'Savers Meal', 1),
(2, 'Unli Rice & Soup', 2),
(3, 'Buy 1 Take 1', 3),
(4, 'Ala Carte & Take Out', 4),
(5, 'Vegetables', 5),
(6, 'Refreshments', 6),
(7, 'Desserts', 7);

INSERT IGNORE INTO menu_items (id, category_id, code, name, description, price) VALUES
(1, 1, 'S1', 'Wow Chicken Inasal', 'With Rice & Soup', 160.00),
(2, 1, 'S2', 'Wow Liempo Inasal', 'With Rice & Soup', 180.00),
(3, 1, 'S3', '2 Pcs Pork BBQ', 'With Rice & Soup', 130.00),
(4, 2, 'U1', 'Wow Chicken Inasal (Unli)', 'With Unlimited Rice & Soup', 280.00),
(5, 2, 'U2', 'Wow Liempo Inasal (Unli)', 'With Unlimited Rice & Soup', 290.00),
(6, 3, 'B1', 'Buy 1 Take 1 Chicken Inasal', '2 Pcs Chicken Inasal with Rice & Soup', 260.00),
(7, 3, 'B2', 'Buy 1 Take 1 Liempo Inasal', '2 Pcs Liempo Inasal with Rice & Soup', 280.00),
(8, 4, 'A1', '1 Pc Chicken Inasal (No Rice)', 'Take Out / Without Rice', 150.00),
(9, 4, 'A2', '1 Pc Liempo Inasal (No Rice)', 'Take Out / Without Rice', 150.00),
(10, 4, 'A3', 'Pork Barbeque (On Stick)', '1 Pc Pork BBQ Stick', 50.00),
(11, 5, 'V1', 'Laing (Small)', 'Taro Leaves in Coconut Milk - Small Tub', 150.00),
(12, 5, 'V2', 'Laing (Medium)', 'Taro Leaves in Coconut Milk - Medium Tub', 250.00),
(13, 5, 'V3', 'Laing (Large)', 'Taro Leaves in Coconut Milk - Large Tub', 250.00),
(14, 5, 'V4', 'Kinunot', 'Ginataang Malunggay with Fish', 100.00),
(15, 6, 'R1', 'Coke (Bottle)', '1 Bottle Softdrink', 35.00),
(16, 6, 'R2', 'Mountain Dew (Bottle)', '1 Bottle Softdrink', 35.00),
(17, 6, 'R3', 'Sprite (Bottle)', '1 Bottle Softdrink', 35.00),
(18, 7, 'D1', 'Mais Con Yelo', 'Per Glass (16oz)', 45.00),
(19, 7, 'D2', 'Saging Con Yelo', 'Per Glass (16oz)', 45.00),
(20, 7, 'D3', 'Halo Halo', 'Per Glass (16oz)', 70.00),
(21, 7, 'D4', 'Leche Flan', 'Small Tub', 150.00);

INSERT IGNORE INTO ingredients (id, name, unit, stock_qty, min_stock_qty) VALUES
(1, 'Marinated Chicken Quarter', 'pcs', 80.00, 15.00),
(2, 'Marinated Pork Liempo Slice', 'pcs', 65.00, 15.00),
(3, 'Pork BBQ Skewer', 'sticks', 100.00, 20.00),
(4, 'Steamed Rice', 'servings', 180.00, 30.00),
(5, 'Sinigang / Chicken Soup Base', 'servings', 150.00, 25.00),
(6, 'Laing (Prepared Taro Leaves)', 'tubs', 18.00, 5.00),
(8, 'Softdrinks Bottle Assorted', 'bottles', 72.00, 18.00),
(9, 'Halo-Halo & Ice Dessert Mix', 'servings', 35.00, 10.00),
(10, 'Leche Flan Tub', 'tubs', 12.00, 4.00);
