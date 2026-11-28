-- Add chat_leads table for ShopAssist
CREATE TABLE IF NOT EXISTS `chat_leads` (
  `lead_id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `interest` TEXT NOT NULL,
  `status` ENUM('New', 'Contacted', 'Ignored') NOT NULL DEFAULT 'New',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`lead_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
