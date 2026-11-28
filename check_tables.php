<?php
$host = '127.0.0.1';
$port = '3307';
$dbname = 'tico_system';
$username = 'root';
$password = '';
try {
    $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password);
    
    $stmt = $pdo->query("DESCRIBE service_requests");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
