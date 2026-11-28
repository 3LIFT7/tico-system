-- =====================================================
-- RFQ Workflow Enhancement - Database Migration
-- =====================================================
-- This migration adds support for:
-- 1. Admin-set approximate prices on RFQ products
-- 2. Customer RFQ submissions linked to user accounts
-- 3. Admin quote responses with pricing
-- 4. Proper order items structure
-- =====================================================

USE `tico_system`;

-- 1. Add approximate_price column to products table
-- Allows admins to set target/estimated prices for RFQ products
ALTER TABLE `products`
ADD COLUMN `approximate_price` DECIMAL(10,2) NULL AFTER `price`
COMMENT 'Approximate/target price for RFQ products';

-- 2. Add user_id to rfqs table
-- Links RFQ submissions to registered users
ALTER TABLE `rfqs`
ADD COLUMN `user_id` INT(11) NULL AFTER `rfq_id`,
ADD COLUMN `status` ENUM('Pending', 'Responded', 'Accepted', 'Rejected', 'Closed') NOT NULL DEFAULT 'Pending' AFTER `message`,
ADD FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE SET NULL;

-- 3. Create rfq_responses table
-- Stores admin quote responses to customer RFQs
CREATE TABLE IF NOT EXISTS `rfq_responses` (
  `response_id` INT(11) NOT NULL AUTO_INCREMENT,
  `rfq_id` INT(11) NOT NULL,
  `admin_id` INT(11) NOT NULL,
  `quoted_price` DECIMAL(10,2) NOT NULL,
  `valid_until` DATE NOT NULL,
  `notes` TEXT,
  `status` ENUM('Pending', 'Accepted', 'Rejected', 'Expired') NOT NULL DEFAULT 'Pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`response_id`),
  FOREIGN KEY (`rfq_id`) REFERENCES `rfqs`(`rfq_id`) ON DELETE CASCADE,
  FOREIGN KEY (`admin_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Create order_items table
-- Proper structure for orders with line items
CREATE TABLE IF NOT EXISTS `order_items` (
  `item_id` INT(11) NOT NULL AUTO_INCREMENT,
  `order_id` INT(11) NOT NULL,
  `product_id` INT(11) NOT NULL,
  `quantity` INT(11) NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL,
  `subtotal` DECIMAL(10,2) NOT NULL,
  `rfq_response_id` INT(11) NULL,
  PRIMARY KEY (`item_id`),
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`order_id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`product_id`) ON DELETE CASCADE,
  FOREIGN KEY (`rfq_response_id`) REFERENCES `rfq_responses`(`response_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Add rfq_response_id to orders table (optional tracking)
ALTER TABLE `orders`
ADD COLUMN `rfq_response_id` INT(11) NULL AFTER `total_amount`,
ADD FOREIGN KEY (`rfq_response_id`) REFERENCES `rfq_responses`(`response_id`) ON DELETE SET NULL;

-- =====================================================
-- Migration Complete
-- =====================================================
