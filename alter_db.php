<?php
require 'c:/xampp/htdocs/TICO system/config/database.php';
try {
    $pdo->exec("ALTER TABLE user_addresses ADD COLUMN company VARCHAR(100) DEFAULT NULL AFTER label");
    $pdo->exec("ALTER TABLE user_addresses ADD COLUMN building VARCHAR(100) DEFAULT NULL AFTER company");
    echo "Columns added successfully";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
