-- =====================================================
-- Proof image attachments for refund requests
-- Buyers attach up to 5 images (JPEG/PNG/WEBP, <=5MB each)
-- when submitting a refund. Admin views them on the
-- review screen.
-- =====================================================
CREATE TABLE IF NOT EXISTS `refund_attachments` (
    `attachment_id` INT(11)       NOT NULL AUTO_INCREMENT,
    `refund_id`     INT(11)       NOT NULL,
    `file_path`     VARCHAR(255)  NOT NULL,
    `original_name` VARCHAR(255)  NULL,
    `mime_type`     VARCHAR(80)   NULL,
    `size_bytes`    INT(11)       NULL,
    `uploaded_at`   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`attachment_id`),
    INDEX `idx_refund_att` (`refund_id`),
    FOREIGN KEY (`refund_id`) REFERENCES `refund_requests`(`refund_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
