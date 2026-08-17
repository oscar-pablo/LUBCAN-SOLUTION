-- Lubcan Technologies Database Schema
-- Database: lubcantech_db

CREATE DATABASE IF NOT EXISTS `lubcantech_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `lubcantech_db`;

-- 1. Users Table (Admin & Staff)
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `role` ENUM('admin', 'manager', 'technician') DEFAULT 'admin',
  `avatar` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Categories Table
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(100) NOT NULL UNIQUE,
  `description` TEXT NULL,
  `icon` VARCHAR(50) DEFAULT 'bi-laptop',
  `image` VARCHAR(255) NULL,
  `display_order` INT DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. Products Table (Includes multi-tier pricing: Buying, Wholesale, Selling)
CREATE TABLE IF NOT EXISTS `products` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL UNIQUE,
  `brand` VARCHAR(100) NOT NULL,
  `model` VARCHAR(100) NULL,
  `condition_type` ENUM('Brand New', 'Refurbished', 'Open Box', 'Used', 'Tested Working') DEFAULT 'Refurbished',
  `specs` TEXT NULL,
  `description` LONGTEXT NULL,
  `buying_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `wholesale_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `selling_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `original_price` DECIMAL(12,2) NULL,
  `stock_qty` INT NOT NULL DEFAULT 0,
  `min_stock_alert` INT NOT NULL DEFAULT 2,
  `main_image` VARCHAR(255) NULL,
  `is_featured` TINYINT(1) DEFAULT 0,
  `is_deal` TINYINT(1) DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `warranty_period` VARCHAR(100) DEFAULT '6 Months Warranty',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Product Gallery Images
CREATE TABLE IF NOT EXISTS `product_images` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `is_primary` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. Resellers (Accounts Receivable / Wholesale Partners)
CREATE TABLE IF NOT EXISTS `resellers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(100) NOT NULL,
  `business_name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(30) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password_hash` VARCHAR(255) NULL,
  `id_number` VARCHAR(50) NULL,
  `address` TEXT NULL,
  `credit_limit` DECIMAL(12,2) DEFAULT 50000.00,
  `notes` TEXT NULL,
  `status` ENUM('pending', 'active', 'suspended', 'rejected') DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 6. Reseller Credit Orders (Pay Later / Credit Ledger)
CREATE TABLE IF NOT EXISTS `reseller_credit_orders` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_no` VARCHAR(50) NOT NULL UNIQUE,
  `reseller_id` INT NOT NULL,
  `total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `paid_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `balance_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('Pending', 'Partially Paid', 'Fully Paid', 'Overdue') DEFAULT 'Pending',
  `due_date` DATE NULL,
  `notes` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`reseller_id`) REFERENCES `resellers`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. Reseller Credit Order Items
CREATE TABLE IF NOT EXISTS `reseller_credit_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `product_id` INT NOT NULL,
  `product_title` VARCHAR(255) NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `unit_buying_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `unit_wholesale_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  FOREIGN KEY (`order_id`) REFERENCES `reseller_credit_orders`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 8. Reseller Payments (Repayment Installments)
CREATE TABLE IF NOT EXISTS `reseller_payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `reseller_id` INT NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `payment_method` ENUM('M-Pesa', 'Cash', 'Bank Transfer', 'Cheque', 'Other') DEFAULT 'M-Pesa',
  `reference_no` VARCHAR(100) NULL,
  `notes` TEXT NULL,
  `payment_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`order_id`) REFERENCES `reseller_credit_orders`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`reseller_id`) REFERENCES `resellers`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 9. Sales Transactions (Direct Retail or Walk-in Wholesale Sales)
CREATE TABLE IF NOT EXISTS `sales_transactions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `receipt_no` VARCHAR(50) NOT NULL UNIQUE,
  `customer_type` ENUM('Retail', 'Wholesale', 'Walk-in') DEFAULT 'Retail',
  `customer_name` VARCHAR(100) DEFAULT 'Walk-in Customer',
  `customer_phone` VARCHAR(30) NULL,
  `total_buying_cost` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_selling_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_profit` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `payment_method` ENUM('Cash', 'M-Pesa', 'Card', 'Bank Transfer') DEFAULT 'Cash',
  `notes` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 10. Sales Items
CREATE TABLE IF NOT EXISTS `sales_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `sale_id` INT NOT NULL,
  `product_id` INT NOT NULL,
  `product_title` VARCHAR(255) NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `unit_buying_price` DECIMAL(12,2) NOT NULL,
  `unit_selling_price` DECIMAL(12,2) NOT NULL,
  `subtotal_profit` DECIMAL(12,2) NOT NULL,
  `subtotal_amount` DECIMAL(12,2) NOT NULL,
  FOREIGN KEY (`sale_id`) REFERENCES `sales_transactions`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 11. Repair Services & Tickets
CREATE TABLE IF NOT EXISTS `repairs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `ticket_no` VARCHAR(50) NOT NULL UNIQUE,
  `customer_name` VARCHAR(100) NOT NULL,
  `customer_phone` VARCHAR(30) NOT NULL,
  `customer_email` VARCHAR(100) NULL,
  `device_type` ENUM('Laptop', 'Desktop Computer', 'MacBook / iMac', 'Monitor / Display', 'Phone / Tablet', 'Accessories / Component') DEFAULT 'Laptop',
  `device_brand` VARCHAR(100) NOT NULL,
  `device_model` VARCHAR(100) NULL,
  `serial_no` VARCHAR(100) NULL,
  `issue_description` TEXT NOT NULL,
  `diagnostic_notes` TEXT NULL,
  `estimated_cost` DECIMAL(12,2) DEFAULT 0.00,
  `final_cost` DECIMAL(12,2) DEFAULT 0.00,
  `advance_paid` DECIMAL(12,2) DEFAULT 0.00,
  `status` ENUM('Received', 'Diagnosing', 'In Progress', 'Waiting for Parts', 'Ready for Pickup', 'Delivered / Completed', 'Cancelled') DEFAULT 'Received',
  `technician_name` VARCHAR(100) NULL,
  `pickup_date` DATE NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 12. Site Settings
CREATE TABLE IF NOT EXISTS `site_settings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `setting_key` VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
