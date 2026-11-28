-- ============================================================
-- Stripe Integration Database Migration
-- File: stripe_migration.sql
-- Run this ONCE in phpMyAdmin or MySQL CLI
-- ============================================================

USE `tico_system`;

-- Add Stripe PaymentIntent ID to payments table
-- (allows us to link Stripe webhooks back to our DB records)
ALTER TABLE `payments`
    ADD COLUMN IF NOT EXISTS `stripe_payment_intent_id` VARCHAR(255) NULL DEFAULT NULL
        COMMENT 'Stripe PaymentIntent ID (pi_xxx...)' AFTER `payment_status`;

-- Add index for fast webhook lookups
CREATE INDEX IF NOT EXISTS `idx_stripe_payment_intent`
    ON `payments` (`stripe_payment_intent_id`);

-- Add rfq_response_id to orders (if not already present)
-- Needed for the RFQ checkout flow
ALTER TABLE `orders`
    ADD COLUMN IF NOT EXISTS `rfq_response_id` INT(11) NULL DEFAULT NULL
        AFTER `total_amount`;

ALTER TABLE `order_items`
    ADD COLUMN IF NOT EXISTS `rfq_response_id` INT(11) NULL DEFAULT NULL
        AFTER `subtotal`;

-- Verify the changes
SELECT 'Migration complete.' AS status;
DESCRIBE `payments`;
