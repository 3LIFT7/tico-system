<?php
// Database configuration
$servername = "127.0.0.1";
$username = "root";
$password = "";
$dbname = "tico_system";
$port = 3307; // Detected MySQL running on 3307

// Create connection using mysqli with error reporting disabled
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($servername, $username, $password, $dbname, $port);
} catch (mysqli_sql_exception $e) {
    // Stop script execution and show a user-friendly error message
    die("<b>Connection failed:</b> " . $e->getMessage() . "<br>Please ensure XAMPP MySQL is running.");
}
