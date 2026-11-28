<?php
$host = '127.0.0.1';
$port = '3307';
$dbname = 'tico_system';
$username = 'root';
$password = '';

try {
    $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    $sql = file_get_contents(__DIR__ . '/database_update_tracking.sql');
    $statements = array_filter(array_map('trim', explode(';', $sql)));

    foreach ($statements as $stmt) {
        if (empty($stmt) || strpos($stmt, '--') === 0 || strpos($stmt, 'USE') === 0) continue;
        try {
            $pdo->exec($stmt);
            echo "Executed successfully.\n";
        } catch (PDOException $e) {
            echo "Error/Warning: " . $e->getMessage() . "\n";
        }
    }
} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage() . "\n";
}
