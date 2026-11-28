USE `tico_system`;

-- Add new columns to the products table
ALTER TABLE `products`
ADD COLUMN `model` VARCHAR(100) AFTER `product_name`,
ADD COLUMN `machine_type` VARCHAR(100) AFTER `model`,
ADD COLUMN `capacity` VARCHAR(100) AFTER `machine_type`,
ADD COLUMN `power_requirement` VARCHAR(100) AFTER `capacity`,
ADD COLUMN `material` VARCHAR(100) AFTER `power_requirement`,
ADD COLUMN `dimensions` VARCHAR(100) AFTER `material`,
ADD COLUMN `weight` VARCHAR(100) AFTER `dimensions`,
ADD COLUMN `voltage` VARCHAR(100) AFTER `weight`,
ADD COLUMN `origin_country` VARCHAR(50) AFTER `voltage`,
ADD COLUMN `key_features` TEXT AFTER `origin_country`;

-- Create RFQ table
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
