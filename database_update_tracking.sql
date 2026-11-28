-- Add shipping and tracking columns to the orders table

ALTER TABLE `orders` 
ADD COLUMN `shipping_address` text DEFAULT NULL AFTER `total_amount`,
ADD COLUMN `shipping_status` enum('Pending','Processing','Shipped','Delivered') NOT NULL DEFAULT 'Pending' AFTER `shipping_address`,
ADD COLUMN `tracking_number` varchar(100) DEFAULT NULL AFTER `shipping_status`,
ADD COLUMN `tracking_url` varchar(255) DEFAULT NULL AFTER `tracking_number`;
