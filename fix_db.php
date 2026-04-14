<?php
include 'db_connection.php';

echo "Checking database schema...\n";

// Function to check if column exists
function columnExists($conn, $table, $column)
{
    try {
        $result = $conn->query("SHOW COLUMNS FROM $table LIKE '$column'");
        return $result->num_rows > 0;
    } catch (Exception $e) {
        return false;
    }
}

// Update users table
$table = 'users';
$updates_needed = false;

if (!columnExists($conn, $table, 'full_name')) {
    echo "Adding 'full_name' column...\n";
    try {
        if ($conn->query("ALTER TABLE users ADD COLUMN full_name VARCHAR(100) NOT NULL AFTER username")) {
            echo "Success.\n";
            $updates_needed = true;
        }
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage() . "\n";
    }
} else {
    echo "'full_name' column already exists.\n";
}

if (!columnExists($conn, $table, 'phone_number')) {
    echo "Adding 'phone_number' column...\n";
    try {
        if ($conn->query("ALTER TABLE users ADD COLUMN phone_number VARCHAR(20) AFTER full_name")) {
            echo "Success.\n";
            $updates_needed = true;
        }
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage() . "\n";
    }
} else {
    echo "'phone_number' column already exists.\n";
}

echo "Done.\n";
