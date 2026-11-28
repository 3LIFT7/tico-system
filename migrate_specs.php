<?php
require 'config/database.php';

// 1. Create the product_specs table
$pdo->exec("
    CREATE TABLE IF NOT EXISTS product_specs (
        spec_id    INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT NOT NULL,
        spec_name  VARCHAR(100) NOT NULL,
        spec_value VARCHAR(255) NOT NULL,
        sort_order INT DEFAULT 0,
        FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
    )
");
echo "Table created.\n";

// 2. Migrate existing spec data from flat columns
$mapping = [
    'model'             => 'Model',
    'machine_type'      => 'Machine Type',
    'throughput_rate'    => 'Throughput Rate',
    'capacity'          => 'Capacity',
    'power_requirement' => 'Power Requirement',
    'material'          => 'Material',
    'dimensions'        => 'Dimensions',
    'weight'            => 'Weight',
    'voltage'           => 'Voltage',
    'origin_country'    => 'Country of Origin',
];

$products = $pdo->query("SELECT * FROM products")->fetchAll(PDO::FETCH_ASSOC);
$insert = $pdo->prepare("INSERT INTO product_specs (product_id, spec_name, spec_value, sort_order) VALUES (?, ?, ?, ?)");

$migrated = 0;
foreach ($products as $p) {
    // Check if this product already has specs migrated
    $existing = $pdo->prepare("SELECT COUNT(*) FROM product_specs WHERE product_id = ?");
    $existing->execute([$p['product_id']]);
    if ($existing->fetchColumn() > 0) {
        echo "Product #{$p['product_id']} already has specs, skipping.\n";
        continue;
    }

    $order = 0;
    foreach ($mapping as $col => $label) {
        if (!empty($p[$col])) {
            $insert->execute([$p['product_id'], $label, $p[$col], $order]);
            $order++;
            $migrated++;
        }
    }
}
echo "Migration complete. {$migrated} spec rows created from " . count($products) . " products.\n";
