<?php
require_once 'config/database.php';

try {
    // Add columns to rfq_responses
    $pdo->exec("ALTER TABLE `rfq_responses` ADD COLUMN `shipping_cost` DECIMAL(10,2) NOT NULL DEFAULT '0.00' AFTER `quoted_price`");
    $pdo->exec("ALTER TABLE `rfq_responses` ADD COLUMN `estimated_time` VARCHAR(100) NULL AFTER `shipping_cost`");
    echo "Migration successful: Added shipping_cost and estimated_time to rfq_responses.\n";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Columns already exist.\n";
    } else {
        echo "Migration failed: " . $e->getMessage() . "\n";
    }
}
