<?php
/**
 * Safe Migration Runner - Creates missing RFQ workflow tables
 * Run this ONCE: http://localhost/TICO%20system/run_rfq_migration.php
 * Delete this file after running.
 */
require_once 'config/database.php'; // uses host 127.0.0.1, port 3307

try {
    $steps = [];

    // 1. Add approximate_price to products (safe: IF NOT EXISTS equivalent)
    try {
        $pdo->exec("ALTER TABLE `products` ADD COLUMN `approximate_price` DECIMAL(10,2) NULL AFTER `price`");
        $steps[] = "✅ Added `approximate_price` column to products";
    } catch (PDOException $e) {
        $steps[] = "⏩ Skipped `approximate_price` (already exists or error: " . $e->getMessage() . ")";
    }

    // 2. Add user_id to rfqs
    try {
        $pdo->exec("ALTER TABLE `rfqs` ADD COLUMN `user_id` INT(11) NULL AFTER `rfq_id`");
        $steps[] = "✅ Added `user_id` column to rfqs";
    } catch (PDOException $e) {
        $steps[] = "⏩ Skipped `user_id` on rfqs (already exists or error: " . $e->getMessage() . ")";
    }

    // 3. Add status to rfqs
    try {
        $pdo->exec("ALTER TABLE `rfqs` ADD COLUMN `status` ENUM('Pending','Responded','Accepted','Rejected','Closed') NOT NULL DEFAULT 'Pending' AFTER `message`");
        $steps[] = "✅ Added `status` column to rfqs";
    } catch (PDOException $e) {
        $steps[] = "⏩ Skipped `status` on rfqs (already exists or error: " . $e->getMessage() . ")";
    }

    // 4. Add FK user_id on rfqs (optional, skip silently)
    try {
        $pdo->exec("ALTER TABLE `rfqs` ADD FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE SET NULL");
        $steps[] = "✅ Added FK user_id on rfqs";
    } catch (PDOException $e) {
        $steps[] = "⏩ Skipped FK user_id on rfqs (" . $e->getMessage() . ")";
    }

    // 5. Create rfq_responses table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `rfq_responses` (
          `response_id` INT(11) NOT NULL AUTO_INCREMENT,
          `rfq_id` INT(11) NOT NULL,
          `admin_id` INT(11) NOT NULL,
          `quoted_price` DECIMAL(10,2) NOT NULL,
          `valid_until` DATE NOT NULL,
          `notes` TEXT,
          `status` ENUM('Pending','Accepted','Rejected','Expired') NOT NULL DEFAULT 'Pending',
          `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`response_id`),
          FOREIGN KEY (`rfq_id`) REFERENCES `rfqs`(`rfq_id`) ON DELETE CASCADE,
          FOREIGN KEY (`admin_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $steps[] = "✅ Created `rfq_responses` table";

    // 6. Create order_items table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `order_items` (
          `item_id` INT(11) NOT NULL AUTO_INCREMENT,
          `order_id` INT(11) NOT NULL,
          `product_id` INT(11) NOT NULL,
          `quantity` INT(11) NOT NULL,
          `unit_price` DECIMAL(10,2) NOT NULL,
          `subtotal` DECIMAL(10,2) NOT NULL,
          `rfq_response_id` INT(11) NULL,
          PRIMARY KEY (`item_id`),
          FOREIGN KEY (`order_id`) REFERENCES `orders`(`order_id`) ON DELETE CASCADE,
          FOREIGN KEY (`product_id`) REFERENCES `products`(`product_id`) ON DELETE CASCADE,
          FOREIGN KEY (`rfq_response_id`) REFERENCES `rfq_responses`(`response_id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $steps[] = "✅ Created `order_items` table";

    // 7. Add rfq_response_id to orders
    try {
        $pdo->exec("ALTER TABLE `orders` ADD COLUMN `rfq_response_id` INT(11) NULL AFTER `total_amount`");
        $steps[] = "✅ Added `rfq_response_id` column to orders";
    } catch (PDOException $e) {
        $steps[] = "⏩ Skipped `rfq_response_id` on orders (already exists or error: " . $e->getMessage() . ")";
    }

    // 8. Add FK rfq_response_id on orders
    try {
        $pdo->exec("ALTER TABLE `orders` ADD FOREIGN KEY (`rfq_response_id`) REFERENCES `rfq_responses`(`response_id`) ON DELETE SET NULL");
        $steps[] = "✅ Added FK rfq_response_id on orders";
    } catch (PDOException $e) {
        $steps[] = "⏩ Skipped FK rfq_response_id on orders (" . $e->getMessage() . ")";
    }

    $success = true;
} catch (PDOException $e) {
    $success = false;
    $fatalError = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>RFQ Migration | TICO</title>
    <style>
        body { font-family: sans-serif; max-width: 700px; margin: 60px auto; padding: 20px; }
        h1 { color: #1e293b; }
        .step { padding: 8px 12px; margin: 6px 0; border-radius: 6px; background: #f1f5f9; font-size: 14px; }
        .success { background: #d1fae5; color: #065f46; font-weight: 700; padding: 16px; border-radius: 8px; margin-top: 20px; }
        .error { background: #fee2e2; color: #991b1b; font-weight: 700; padding: 16px; border-radius: 8px; margin-top: 20px; }
        a { color: #2563eb; }
    </style>
</head>
<body>
    <h1>🛠 RFQ Workflow Migration</h1>

    <?php if (!isset($success)): ?>
        <div class="error">❌ Could not connect to database.</div>
    <?php elseif ($success): ?>
        <?php foreach ($steps as $s): ?>
            <div class="step"><?php echo htmlspecialchars($s); ?></div>
        <?php endforeach; ?>
        <div class="success">✅ Migration complete! <a href="customer/my_rfq.php">Go to My RFQs</a></div>
        <p style="color:#64748b;font-size:13px;margin-top:16px;">⚠️ Please delete this file (<code>run_rfq_migration.php</code>) after running.</p>
    <?php else: ?>
        <div class="error">❌ Fatal error: <?php echo htmlspecialchars($fatalError); ?></div>
    <?php endif; ?>
</body>
</html>
