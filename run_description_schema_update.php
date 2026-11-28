<?php
require_once 'db_connection.php';
$sql = "ALTER TABLE `products` MODIFY COLUMN `description` LONGTEXT";
if ($conn->query($sql) === TRUE) {
    echo "Successfully changed description column to LONGTEXT.\n";
} else {
    echo "Error updating record: " . $conn->error;
}
?>
