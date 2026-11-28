<?php
require 'config/database.php';
try {
    $pdo->exec("ALTER TABLE orders ADD COLUMN cancellation_message TEXT NULL");
    echo "Column added successfully.\n";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Column already exists.\n";
    } else {
        echo "Error: " . $e->getMessage() . "\n";
    }
}
try {
    $pdo->exec("ALTER TABLE order_items ADD COLUMN cancellation_message TEXT NULL");
    echo "Column order_items added successfully.\n";
} catch (PDOException $e) {
    echo "Error order_items: " . $e->getMessage() . "\n";
}
?>
