-- Contact form submissions from contact.php
-- Run once: stores general (non-product) inquiries sent through the public contact page.
CREATE TABLE IF NOT EXISTS contact_messages (
    message_id  INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(150) NOT NULL,
    email       VARCHAR(190) NOT NULL,
    phone       VARCHAR(40)  DEFAULT NULL,
    subject     VARCHAR(200) DEFAULT NULL,
    message     TEXT NOT NULL,
    status      ENUM('New','Read','Replied') NOT NULL DEFAULT 'New',
    ip_address  VARCHAR(45)  DEFAULT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
