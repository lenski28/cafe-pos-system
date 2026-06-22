CREATE DATABASE IF NOT EXISTS cafe_pos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cafe_pos;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS audit_logs, receipt_payments, receipts, sale_items, sales, cash_reconciliations, cash_shifts, menu_items, categories, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('Admin','Cashier') NOT NULL DEFAULT 'Cashier',
  status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
  category_id INT AUTO_INCREMENT PRIMARY KEY,
  category_name VARCHAR(100) NOT NULL UNIQUE,
  description TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE menu_items (
  item_id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  item_code VARCHAR(40) NOT NULL UNIQUE,
  item_name VARCHAR(150) NOT NULL,
  description TEXT NULL,
  price DECIMAL(10,2) NOT NULL,
  image VARCHAR(255) NULL,
  stock_quantity INT NOT NULL DEFAULT 0,
  status ENUM('Available','Unavailable') NOT NULL DEFAULT 'Available',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_menu_category FOREIGN KEY (category_id) REFERENCES categories(category_id) ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cash_shifts (
  shift_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  starting_cash DECIMAL(10,2) NOT NULL,
  shift_date DATE NOT NULL,
  started_at DATETIME NOT NULL,
  ended_at DATETIME NULL,
  status ENUM('Open','Closed') NOT NULL DEFAULT 'Open',
  CONSTRAINT fk_shift_user FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE cash_reconciliations (
  reconciliation_id INT AUTO_INCREMENT PRIMARY KEY,
  shift_id INT NOT NULL,
  expected_cash DECIMAL(10,2) NOT NULL,
  counted_cash DECIMAL(10,2) NOT NULL,
  difference_amount DECIMAL(10,2) NOT NULL,
  notes TEXT NULL,
  reconciled_at DATETIME NOT NULL,
  CONSTRAINT fk_recon_shift FOREIGN KEY (shift_id) REFERENCES cash_shifts(shift_id)
) ENGINE=InnoDB;

CREATE TABLE sales (
  sale_id INT AUTO_INCREMENT PRIMARY KEY,
  transaction_number VARCHAR(30) NOT NULL UNIQUE,
  subtotal DECIMAL(10,2) NOT NULL,
  discount_type VARCHAR(60) NULL,
  discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  total_amount DECIMAL(10,2) NOT NULL,
  payment_method ENUM('Cash','GCash','Maya','Debit Card','Credit Card','Bank Transfer','Split') NOT NULL,
  payment_reference VARCHAR(120) NULL,
  amount_paid DECIMAL(10,2) NOT NULL,
  change_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  cashier_name VARCHAR(120) NOT NULL,
  sale_date DATETIME NOT NULL,
  created_by INT NULL,
  CONSTRAINT fk_sales_user FOREIGN KEY (created_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE sale_items (
  sale_item_id INT AUTO_INCREMENT PRIMARY KEY,
  sale_id INT NOT NULL,
  item_id INT NOT NULL,
  quantity INT NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  subtotal DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_sale_items_sale FOREIGN KEY (sale_id) REFERENCES sales(sale_id) ON DELETE CASCADE,
  CONSTRAINT fk_sale_items_item FOREIGN KEY (item_id) REFERENCES menu_items(item_id)
) ENGINE=InnoDB;

CREATE TABLE receipt_payments (
  payment_id INT AUTO_INCREMENT PRIMARY KEY,
  sale_id INT NOT NULL,
  payment_method VARCHAR(40) NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  reference_number VARCHAR(120) NULL,
  CONSTRAINT fk_payment_sale FOREIGN KEY (sale_id) REFERENCES sales(sale_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE receipts (
  receipt_id INT AUTO_INCREMENT PRIMARY KEY,
  sale_id INT NOT NULL UNIQUE,
  receipt_number VARCHAR(30) NOT NULL UNIQUE,
  receipt_html MEDIUMTEXT NOT NULL,
  qr_payload TEXT NULL,
  barcode_value VARCHAR(80) NULL,
  printed_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_receipt_sale FOREIGN KEY (sale_id) REFERENCES sales(sale_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
  log_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  action VARCHAR(80) NOT NULL,
  details TEXT NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

INSERT INTO users (full_name, email, password_hash, role) VALUES
('System Administrator', 'admin@example.com', 'sha256:240be518fabd2724ddb6f04eeb1da5967448d7e831c08c8fa822809f74c720a9', 'Admin'),
('Demo Cashier', 'cashier@example.com', 'sha256:b4c94003c562bb0d89535eca77f07284fe560fd48a7cc1ed99f0a56263d616ba', 'Cashier');

INSERT INTO categories (category_name, description) VALUES
('Coffee', 'Espresso-based and brewed coffee'),
('Non-Coffee', 'Chocolate, milk, and specialty drinks'),
('Tea', 'Hot and iced tea selections'),
('Pastries', 'Fresh baked pastries'),
('Desserts', 'Cakes and sweet plates'),
('Meals', 'Rice meals, pasta, and sandwiches');

INSERT INTO menu_items (category_id, item_code, item_name, description, price, image, stock_quantity, status) VALUES
(1, 'COF-001', 'Cafe Latte', 'Espresso with steamed milk', 145.00, NULL, 60, 'Available'),
(1, 'COF-002', 'Americano', 'Espresso with hot water', 120.00, NULL, 55, 'Available'),
(1, 'COF-003', 'Caramel Macchiato', 'Espresso, milk, vanilla, and caramel', 175.00, NULL, 35, 'Available'),
(2, 'NCF-001', 'Iced Chocolate', 'Rich cocoa over ice', 150.00, NULL, 30, 'Available'),
(3, 'TEA-001', 'Matcha Latte', 'Ceremonial matcha with milk', 165.00, NULL, 25, 'Available'),
(4, 'PAS-001', 'Butter Croissant', 'Flaky butter pastry', 95.00, NULL, 20, 'Available'),
(5, 'DES-001', 'Blueberry Cheesecake', 'Slice of cheesecake', 180.00, NULL, 15, 'Available'),
(6, 'MLS-001', 'Chicken Pesto Pasta', 'Creamy pesto pasta', 245.00, NULL, 18, 'Available');
