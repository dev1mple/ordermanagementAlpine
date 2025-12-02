-- Point of Sales System Database Schema
-- Created for EXAMMIDTERM project

CREATE DATABASE IF NOT EXISTS pos_system;
USE pos_system;

-- Users table for Admin and Super Admin roles
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    role ENUM('admin', 'super_admin') NOT NULL DEFAULT 'admin',
    status ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
    created_by INT NULL,
    date_added TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Products table for menu items
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    image_path VARCHAR(255) NULL,
    added_by INT NOT NULL,
    date_added TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (added_by) REFERENCES users(id) ON DELETE CASCADE
);

-- Orders table for transactions
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(20) UNIQUE NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    cashier_id INT NULL,
    customer_name VARCHAR(100) NULL,
    is_guest_order BOOLEAN DEFAULT FALSE,
    status VARCHAR(20) DEFAULT 'pending',
    date_added TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cashier_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Order items table for individual items in each order
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    date_added TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Insert default Super Admin account
-- Password: admin123 (hashed)
INSERT INTO users (username, password, email, role, status) VALUES 
('superadmin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'superadmin@pos.com', 'super_admin', 'active');

-- Create indexes for better performance
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_users_status ON users(status);
CREATE INDEX idx_orders_date ON orders(date_added);
CREATE INDEX idx_order_items_order ON order_items(order_id);
CREATE INDEX idx_products_added_by ON products(added_by);
CREATE INDEX idx_orders_guest ON orders(is_guest_order);

-- =====================================================
-- MIGRATION FOR EXISTING DATABASES (OPTIONAL)
-- If you already have the database and want to add guest order support,
-- uncomment and run the following ALTER TABLE statements:
-- =====================================================

-- ALTER TABLE orders MODIFY cashier_id INT NULL;
-- ALTER TABLE orders ADD COLUMN customer_name VARCHAR(100) NULL AFTER total_amount;
-- ALTER TABLE orders ADD COLUMN is_guest_order BOOLEAN DEFAULT FALSE AFTER customer_name;
-- ALTER TABLE orders ADD COLUMN status VARCHAR(20) DEFAULT 'pending' AFTER is_guest_order;
-- CREATE INDEX idx_orders_guest ON orders(is_guest_order);
