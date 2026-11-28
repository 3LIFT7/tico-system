-- =====================================================
-- TICO System - Complete Database Setup Script
-- This unified script includes all tables and columns
-- Run this ONCE to set up the complete database schema
-- =====================================================

CREATE DATABASE IF NOT EXISTS `tico_system`;
USE `tico_system`;

-- =====================================================
-- 1. Users Table (with all profile columns)
-- =====================================================
CREATE TABLE IF NOT EXISTS `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `full_name` varchar(255) DEFAULT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `address` TEXT NULL,
  `profile_image` VARCHAR(255) NULL,
  `role` enum('Admin','Customer') NOT NULL DEFAULT 'Customer',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- 2. Categories Table
-- =====================================================
CREATE TABLE IF NOT EXISTS `categories` (
  `category_id` int(11) NOT NULL AUTO_INCREMENT,
  `category_name` varchar(255) NOT NULL,
  `description` text,
  PRIMARY KEY (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- 3. Products Table (with all specification columns)
-- =====================================================
CREATE TABLE IF NOT EXISTS `products` (
  `product_id` int(11) NOT NULL AUTO_INCREMENT,
  `category_id` int(11) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `model` VARCHAR(100) DEFAULT NULL,
  `machine_type` VARCHAR(100) DEFAULT NULL,
  `capacity` VARCHAR(100) DEFAULT NULL,
  `power_requirement` VARCHAR(100) DEFAULT NULL,
  `material` VARCHAR(100) DEFAULT NULL,
  `dimensions` VARCHAR(100) DEFAULT NULL,
  `weight` VARCHAR(100) DEFAULT NULL,
  `voltage` VARCHAR(100) DEFAULT NULL,
  `origin_country` VARCHAR(50) DEFAULT NULL,
  `key_features` TEXT DEFAULT NULL,
  `description` text,
  `price` decimal(10,2) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `brochure` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`product_id`),
  FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- 4. Orders Table (for RFQ tracking)
-- =====================================================
CREATE TABLE IF NOT EXISTS `orders` (
  `order_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `order_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `order_status` enum('RFQ','Pending','Responded','Closed','Paid') NOT NULL DEFAULT 'RFQ',
  `total_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`order_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- 5. Payments Table
-- =====================================================
CREATE TABLE IF NOT EXISTS `payments` (
  `payment_id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `payment_status` enum('Pending','Success','Failed') NOT NULL DEFAULT 'Pending',
  `payment_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`payment_id`),
  FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- 6. RFQs Table (Request for Quotation)
-- =====================================================
CREATE TABLE IF NOT EXISTS `rfqs` (
  `rfq_id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `customer_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(50) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `message` text,
  `status` enum('Pending','Responded','Closed') NOT NULL DEFAULT 'Pending',
  `submitted_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`rfq_id`),
  FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- SAMPLE DATA
-- =====================================================

-- Insert Admin User (password: 'password')
INSERT INTO `users` (`name`, `email`, `password`, `phone`, `role`) VALUES
('Super Admin', 'admin@tico.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '1234567890', 'Admin');

-- Insert Categories
INSERT INTO `categories` (`category_name`, `description`) VALUES
('Egg Production Equipment', 'Equipment for egg collection, grading, and packing'),
('Slaughtering Equipment', 'Machinery for poultry slaughtering lines'),
('Poultry Feeding Equipment', 'Automatic and manual feeding systems')
ON DUPLICATE KEY UPDATE category_name = VALUES(category_name);

-- Insert Sample Products (Slaughtering Equipment)
INSERT INTO `products` (`category_id`, `product_name`, `model`, `machine_type`, `capacity`, `power_requirement`, `material`, `dimensions`, `weight`, `voltage`, `origin_country`, `key_features`, `description`, `price`, `image`, `brochure`) VALUES
((SELECT category_id FROM categories WHERE category_name = 'Slaughtering Equipment' LIMIT 1),
 'Industrial Chicken Plucker Machine', 'CP-5000', 'Feather Removal Unit', '5000 birds/hour', '5.5 kW', '304 Stainless Steel', '2100 x 1400 x 1800 mm', '750 kg', '380V/50Hz 3-Phase', 'Turkey',
 'Durable stainless steel frame and structure\nHigh processing efficiency with minimal skin damage\nEasy access panels for maintenance and cleaning',
 'The CP-5000 Industrial Chicken Plucker Machine is engineered to efficiently and gently remove feathers from poultry on high-speed slaughter lines.',
 12500.00, 'chicken-plucker.jpg', 'cp5000.pdf'),

((SELECT category_id FROM categories WHERE category_name = 'Egg Production Equipment' LIMIT 1),
 'Automatic Egg Collector', 'EC-3000', 'Egg Collection System', '3000 eggs/hour', '2.2 kW', '304 Stainless Steel', '5000 x 800 x 1200 mm', '450 kg', '220V/50Hz 1-Phase', 'Netherlands',
 'Gentle egg handling system\nReduces egg breakage to less than 0.5%\nAutomatic conveyor belt system',
 'The EC-3000 Automatic Egg Collector gently transports eggs from nesting boxes to the packing station with minimal breakage.',
 8500.00, 'egg-collector.jpg', 'ec3000.pdf'),

((SELECT category_id FROM categories WHERE category_name = 'Poultry Feeding Equipment' LIMIT 1),
 'Automatic Feeding System', 'AFS-500', 'Feed Distribution', '500 kg/hour', '3.0 kW', 'Galvanized Steel', 'Custom Length', 'Variable', '380V/50Hz 3-Phase', 'Germany',
 'Precise feed portion control\nTimer-based automatic operation\nCorrosion-resistant construction',
 'The AFS-500 Automatic Feeding System ensures consistent feed distribution throughout your poultry house.',
 6200.00, 'automatic-feeder.jpg', 'afs500.pdf')
ON DUPLICATE KEY UPDATE product_name = VALUES(product_name);
