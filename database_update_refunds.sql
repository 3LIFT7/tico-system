-- =====================================================
-- Order Refund Requests
-- Buyers can request a refund within 14 days of delivery.
-- Admin reviews each request and (on approval) the system
-- triggers a Stripe Refund against the stored PaymentIntent.
-- =====================================================

-- 1) Track delivery timestamp so we can enforce the 14-day window.
ALTER TABLE `orders`
    ADD COLUMN IF NOT EXISTS `delivered_at` TIMESTAMP NULL DEFAULT NULL AFTER `shipping_status`;

-- Best-effort backfill so existing Delivered orders aren't stuck without a window.
UPDATE `orders`
SET `delivered_at` = `order_date`
WHERE `shipping_status` = 'Delivered' AND `delivered_at` IS NULL;

-- 2) Refund requests table.
CREATE TABLE IF NOT EXISTS `refund_requests` (
    `refund_id`         INT(11)        NOT NULL AUTO_INCREMENT,
    `order_id`          INT(11)        NOT NULL,
    `user_id`           INT(11)        NOT NULL,
    `amount`            DECIMAL(10,2)  NOT NULL,
    `reason`            VARCHAR(100)   NOT NULL,
    `comment`           TEXT,
    `status`            ENUM('Requested','Approved','Rejected','Refunded','Failed') NOT NULL DEFAULT 'Requested',
    `requested_at`      TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `reviewed_at`       DATETIME       NULL,
    `reviewed_by`       INT(11)        NULL,
    `admin_notes`       TEXT,
    `stripe_refund_id`  VARCHAR(255)   NULL,
    `stripe_error`      TEXT           NULL,
    PRIMARY KEY (`refund_id`),
    INDEX `idx_refund_order`  (`order_id`),
    INDEX `idx_refund_user`   (`user_id`),
    INDEX `idx_refund_status` (`status`),
    FOREIGN KEY (`order_id`) REFERENCES `orders`(`order_id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`)  REFERENCES `users`(`user_id`)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
