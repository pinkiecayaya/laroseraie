-- La Roseraie Database Schema
-- Run this in phpMyAdmin to create the database

-- Create Database
CREATE DATABASE IF NOT EXISTS la_roseraie;
USE la_roseraie;

-- Table: admin
CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default admin account
-- Username: admin
-- Password: admin123
INSERT INTO admin (username, password, email) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@laroseraie.com');
-- Note: Password is hashed using PHP password_hash()
-- To login: username = admin, password = admin123

-- Table: orders
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(20) NOT NULL UNIQUE,
    customer_name VARCHAR(100),
    customer_phone VARCHAR(20),
    customer_email VARCHAR(100),
    delivery_address TEXT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'processing', 'completed', 'cancelled') DEFAULT 'pending',
    payment_method VARCHAR(50) DEFAULT 'Cash',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Table: order_items
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    flower_name VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

-- Table: flowers (for product management)
CREATE TABLE IF NOT EXISTS flowers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    stock INT DEFAULT 0,
    image VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default flowers
INSERT INTO flowers (name, description, price, stock, image) VALUES
('Rose', 'Symbol of love and romance. Perfect for expressing your feelings.', 15000, 100, 'images/rose.jpg'),
('Tulip', 'Elegant and graceful. Represents perfect love.', 15000, 80, 'images/tulip.jpg'),
('Orchid', 'Exotic beauty and luxury. Long-lasting and sophisticated.', 12000, 60, 'images/orchid.jpg'),
('Lily', 'Pure and devoted. Perfect for weddings and special occasions.', 20000, 50, 'images/lily.jpg'),
('Carnation', 'Fascination and love. Budget-friendly with long vase life.', 12000, 90, 'images/carnation.jpg'),
('Baby\'s Breath', 'Everlasting love and purity. Perfect filler flower.', 10000, 120, 'images/baby-breath.jpg');

-- View: Order Summary (for easy reporting)
CREATE OR REPLACE VIEW order_summary AS
SELECT 
    o.id,
    o.order_number,
    o.customer_name,
    o.customer_phone,
    o.delivery_address,
    o.total_amount,
    o.status,
    o.created_at,
    COUNT(oi.id) as total_items,
    GROUP_CONCAT(CONCAT(oi.flower_name, ' (', oi.quantity, ')') SEPARATOR ', ') as items
FROM orders o
LEFT JOIN order_items oi ON o.id = oi.id
GROUP BY o.id
ORDER BY o.created_at DESC;

-- Sample test data (optional - for testing)
-- Uncomment below to insert sample orders

/*
INSERT INTO orders (order_number, customer_name, customer_phone, customer_email, delivery_address, total_amount, status) 
VALUES ('ORD-20260131-001', 'Budi Santoso', '081234567890', 'budi@email.com', 'Jl. Mawar No. 123, Jakarta', 45000, 'pending');

SET @last_order_id = LAST_INSERT_ID();

INSERT INTO order_items (order_id, flower_name, price, quantity, subtotal) VALUES
(@last_order_id, 'Rose', 15000, 2, 30000),
(@last_order_id, 'Tulip', 15000, 1, 15000);

INSERT INTO orders (order_number, customer_name, customer_phone, delivery_address, total_amount, status) 
VALUES ('ORD-20260131-002', 'Siti Nurhaliza', '082345678901', 'Jl. Melati No. 45, Bandung', 32000, 'processing');

SET @last_order_id = LAST_INSERT_ID();

INSERT INTO order_items (order_id, flower_name, price, quantity, subtotal) VALUES
(@last_order_id, 'Orchid', 12000, 1, 12000),
(@last_order_id, 'Lily', 20000, 1, 20000);
*/