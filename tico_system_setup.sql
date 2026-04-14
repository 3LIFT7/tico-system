-- Database setup for tico_system (Vanilla PHP Application)
-- This file contains all the necessary schema for the TICO Admin Dashboard.

CREATE DATABASE IF NOT EXISTS `tico_system`;
USE `tico_system`;

-- 1. Users Table
CREATE TABLE IF NOT EXISTS `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('Admin','Customer') NOT NULL DEFAULT 'Customer',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Categories Table
CREATE TABLE IF NOT EXISTS `categories` (
  `category_id` int(11) NOT NULL AUTO_INCREMENT,
  `category_name` varchar(255) NOT NULL,
  `description` text,
  PRIMARY KEY (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Products Table
CREATE TABLE IF NOT EXISTS `products` (
  `product_id` int(11) NOT NULL AUTO_INCREMENT,
  `category_id` int(11) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `description` text,
  `price` decimal(10,2) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `brochure` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`product_id`),
  FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Orders Table
CREATE TABLE IF NOT EXISTS `orders` (
  `order_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `order_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `order_status` enum('RFQ','Pending','Responded','Closed','Paid') NOT NULL DEFAULT 'RFQ',
  `total_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`order_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Payments Table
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


-- --------------------------------------------------------
-- INSERT SAMPLE DATA
-- --------------------------------------------------------

-- Insert an Admin and a Customer (password is 'password' hashed using password_hash)
INSERT INTO `users` (`name`, `email`, `password`, `phone`, `role`) VALUES
('Super Admin', 'admin@tico.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '1234567890', 'Admin'),
('John Doe', 'customer@tico.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0987654321', 'Customer');

-- Insert Categories
INSERT INTO `categories` (`category_name`, `description`) VALUES
('Feeding Systems', 'Automated feeding equipment for poultry'),
('Drinking Systems', 'Nipple drinkers and water lines');

-- Insert Products
INSERT INTO `products` (`category_id`, `product_name`, `description`, `price`, `image`, `brochure`) VALUES
(1, 'Auto Feeder Pro', 'High capacity automatic feeder', 1200.00, 'feeder.jpg', 'feeder_brochure.pdf'),
(2, 'Aqua Nipple Drinker', 'Stainless steel water nipples', 50.00, 'drinker.jpg', NULL);

-- Insert Orders (Mocking previous months for the Chart.js)
INSERT INTO `orders` (`user_id`, `order_date`, `order_status`, `total_amount`) VALUES
(2, '2026-01-15 10:00:00', 'RFQ', 0.00),
(2, '2026-02-20 11:00:00', 'Paid', 5000.00),
(2, '2026-03-01 12:00:00', 'Paid', 7500.00),
(2, NOW(), 'RFQ', 0.00);

-- Insert Payments linking to the 'Paid' orders
INSERT INTO `payments` (`order_id`, `user_id`, `amount`, `payment_method`, `payment_status`, `payment_date`) VALUES
(2, 2, 5000.00, 'Bank Transfer', 'Success', '2026-02-21 11:00:00'),
(3, 2, 7500.00, 'Credit Card', 'Success', '2026-03-01 13:00:00');
