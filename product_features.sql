-- ============================================================
-- Product Feature Enhancements Migration
-- File: product_features.sql
-- Run ONCE in phpMyAdmin or MySQL CLI
-- ============================================================

USE `tico_system`;

-- Add shipping_price (MYR) and is_featured columns to products
ALTER TABLE `products`
    ADD COLUMN IF NOT EXISTS `shipping_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00
        COMMENT 'Estimated shipping cost in MYR (0 = contact for shipping)'
        AFTER `price`,
    ADD COLUMN IF NOT EXISTS `is_featured` TINYINT(1) NOT NULL DEFAULT 0
        COMMENT '1 = show in Featured Products section on homepage'
        AFTER `shipping_price`;

-- Index for quick homepage featured query
CREATE INDEX IF NOT EXISTS `idx_featured` ON `products` (`is_featured`);

SELECT 'Migration complete.' AS status;
DESCRIBE `products`;
