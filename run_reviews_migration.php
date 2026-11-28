<?php
/**
 * Run Product Reviews Migration
 */

require_once 'config/database.php';

echo "<h1>Product Reviews Database Migration</h1>";

try {
    // Read the SQL file
    $sql = file_get_contents('database_update_reviews.sql');
    
    if (!$sql) {
        die("Error: Could not read database_update_reviews.sql");
    }

    // Execute the SQL
    $pdo->exec($sql);
    
    echo "<div style='color: green; font-weight: bold;'>Migration completed successfully!</div>";
    echo "<p>The product_reviews table has been created.</p>";
    echo "<a href='index.php'>Return to Home</a>";

} catch (PDOException $e) {
    echo "<div style='color: red; font-weight: bold;'>Migration failed:</div>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
}
