<?php
/**
 * RFQ Workflow Migration Runner
 * Run this file once in your browser: http://localhost/TICO system/run_migration.php
 */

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

    echo "<h2>RFQ Workflow Migration</h2>";
    echo "<p>Starting database migration...</p>";

    // Read and execute migration
    $sql = file_get_contents(__DIR__ . '/database_update_rfq_workflow.sql');

    // Split into individual statements
    $statements = array_filter(array_map('trim', explode(';', $sql)));

    $success = 0;
    $errors = 0;

    foreach ($statements as $stmt) {
        if (empty($stmt) || strpos($stmt, '--') === 0 || strpos($stmt, 'USE') === 0) {
            continue;
        }
        try {
            $pdo->exec($stmt);
            echo "<p style='color:green;'>✓ Executed: " . htmlspecialchars(substr($stmt, 0, 80)) . "...</p>";
            $success++;
        } catch (PDOException $e) {
            // Skip if column/table already exists
            if (strpos($e->getMessage(), 'Duplicate') !== false) {
                echo "<p style='color:orange;'>⚠ Already exists: " . htmlspecialchars(substr($stmt, 0, 60)) . "</p>";
            } else {
                echo "<p style='color:red;'>✗ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
                $errors++;
            }
        }
    }

    echo "<hr>";
    echo "<h3>Migration Complete!</h3>";
    echo "<p>Successful: <strong>$success</strong> | Errors: <strong>$errors</strong></p>";
    echo "<p><a href='product.php?id=1'>Go to Product Page</a> | <a href='admin/rfq.php'>Go to Admin RFQs</a></p>";

} catch (PDOException $e) {
    echo "<h2 style='color:red;'>Migration Failed!</h2>";
    echo "<p>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>Make sure MySQL is running in XAMPP Control Panel.</strong></p>";
}
?>

<style>
    body { font-family: Arial, sans-serif; max-width: 900px; margin: 40px auto; padding: 20px; }
    h2 { color: #1e293b; }
    p { line-height: 1.6; }
</style>
