<?php
include 'db_connection.php';

$sql = file_get_contents('database_update_otp.sql');

if ($conn->multi_query($sql)) {
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->more_results() && $conn->next_result());
    echo "OTP columns migration completed successfully.\n";
} else {
    echo "Error updating database: " . $conn->error . "\n";
}

$conn->close();
?>
