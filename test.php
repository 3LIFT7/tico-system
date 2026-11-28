<?php
require 'config/database.php';

try {
    $sql = file_get_contents(__DIR__ . '/database_update_tracking.sql');
    $pdo->exec($sql);
    echo "Migration Successful!\n";
} catch (PDOException $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}

$stmt = $pdo->query('SHOW COLUMNS FROM orders');
$cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "Columns:\n";
foreach($cols as $col) echo "- " . $col['Field'] . "\n";
