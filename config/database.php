<?php

/**
 * Database Connection Configuration (PDO)
 * File: config/database.php
 */

$host = '127.0.0.1';
$port = '3307'; // Ensure this matches XAMPP settings (default is usually 3306)
$dbname = 'tico_system';
$username = 'root';
$password = '';

try {
    // Create a new PDO instance
    $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    // If connection fails, display an error message
    die("Database Connection Failed: " . $e->getMessage());
}
