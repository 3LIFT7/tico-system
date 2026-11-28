<?php
/**
 * Stripe Database Migration Runner
 * Visit: http://localhost/TICO system/run_stripe_migration.php
 * DELETE this file after running!
 */
require_once 'config/database.php';

$statements = [
    // Add stripe_payment_intent_id column to payments table
    "ALTER TABLE `payments` ADD COLUMN IF NOT EXISTS `stripe_payment_intent_id` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Stripe PaymentIntent ID' AFTER `payment_status`",

    // Add index for fast webhook lookups
    "CREATE INDEX IF NOT EXISTS `idx_stripe_payment_intent` ON `payments` (`stripe_payment_intent_id`)",

    // Add rfq_response_id to orders (if not already present)
    "ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `rfq_response_id` INT(11) NULL DEFAULT NULL AFTER `total_amount`",

    // Add rfq_response_id to order_items
    "ALTER TABLE `order_items` ADD COLUMN IF NOT EXISTS `rfq_response_id` INT(11) NULL DEFAULT NULL AFTER `subtotal`",
];

$results = [];
foreach ($statements as $sql) {
    try {
        $pdo->exec($sql);
        $results[] = ['sql' => substr($sql, 0, 60) . '...', 'status' => '✅ OK'];
    } catch (PDOException $e) {
        $results[] = ['sql' => substr($sql, 0, 60) . '...', 'status' => '❌ ' . $e->getMessage()];
    }
}
?>
<!DOCTYPE html>
<html>
<head><title>Stripe Migration</title><style>
body { font-family: Inter, sans-serif; max-width: 800px; margin: 40px auto; padding: 20px; }
h1 { color: #1e293b; }
.ok  { color: #16a34a; padding: 10px; background: #f0fdf4; border-radius: 6px; margin: 8px 0; }
.err { color: #dc2626; padding: 10px; background: #fef2f2; border-radius: 6px; margin: 8px 0; }
code { background: #f1f5f9; padding: 2px 6px; border-radius: 4px; font-size: 12px; }
</style></head>
<body>
<h1>🔧 Stripe DB Migration</h1>
<?php foreach ($results as $r): ?>
<div class="<?= str_starts_with($r['status'], '✅') ? 'ok' : 'err' ?>">
    <strong><?= $r['status'] ?></strong><br>
    <code><?= htmlspecialchars($r['sql']) ?></code>
</div>
<?php endforeach; ?>
<hr>
<p style="color:#dc2626;font-weight:600;">⚠️ DELETE this file from the server after migration is complete!</p>
<p><a href="checkout.php?id=1&qty=1">Test Checkout Page →</a></p>
</body>
</html>
