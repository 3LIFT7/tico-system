<?php
require 'c:/xampp/htdocs/TICO system/config/database.php';
try {
    $stmt = $pdo->query('DESCRIBE user_addresses');
    print_r($stmt->fetchAll());
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
