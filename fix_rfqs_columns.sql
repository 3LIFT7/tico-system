-- Fix: Add missing user_id and status columns to rfqs table
USE `tico_system`;

ALTER TABLE `rfqs`
  ADD COLUMN IF NOT EXISTS `user_id` int(11) DEFAULT NULL AFTER `product_id`,
  ADD COLUMN IF NOT EXISTS `status` enum('Pending','Responded','Closed') NOT NULL DEFAULT 'Pending' AFTER `message`;

-- Add foreign key if not already present (safe to run, will fail silently if exists)
-- ALTER TABLE `rfqs` ADD CONSTRAINT `fk_rfqs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;
