-- ============================================================
-- Saved Addresses Migration
-- File: address_migration.sql
-- Run ONCE in phpMyAdmin or MySQL CLI
-- ============================================================

USE `tico_system`;

CREATE TABLE IF NOT EXISTS `user_addresses` (
    `address_id`  INT(11)      NOT NULL AUTO_INCREMENT,
    `user_id`     INT(11)      NOT NULL,
    `label`       VARCHAR(100) NOT NULL DEFAULT 'Home',
    `street`      VARCHAR(255) NOT NULL,
    `city`        VARCHAR(100) NOT NULL,
    `state`       VARCHAR(100)          DEFAULT NULL,
    `postal_code` VARCHAR(20)           DEFAULT NULL,
    `country`     VARCHAR(100) NOT NULL,
    `is_default`  TINYINT(1)   NOT NULL DEFAULT 0,
    `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`address_id`),
    KEY `idx_user_addresses` (`user_id`),
    CONSTRAINT `fk_ua_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SELECT 'user_addresses table created.' AS status;
