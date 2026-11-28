<?php
/**
 * Order Success Page
 * Displayed after a successful order placement
 */
session_start();
require_once '../config/database.php';

// Require login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth.php");
    exit;
}

$order_ids_param = isset($_GET['order_ids']) ? $_GET['order_ids'] : (isset($_GET['order_id']) ? $_GET['order_id'] : '');

if (empty($order_ids_param)) {
    header("Location: ../index.php");
    exit;
}

$order_ids = array_map('intval', explode(',', $order_ids_param));
$order_ids = array_filter($order_ids, function($id) { return $id > 0; });

if (empty($order_ids)) {
    header("Location: ../index.php");
    exit;
}

try {
    $placeholders = implode(',', array_fill(0, count($order_ids), '?'));
    $sql = "
        SELECT o.*, p.product_name, p.image, oi.quantity, oi.unit_price
        FROM orders o
        JOIN order_items oi ON o.order_id = oi.order_id
        JOIN products p ON oi.product_id = p.product_id
        WHERE o.order_id IN ($placeholders) AND o.user_id = ?
        ORDER BY o.order_id ASC
    ";
    
    $params = $order_ids;
    $params[] = $_SESSION['user_id'];
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();

    if (empty($orders)) {
        die("Orders not found.");
    }
} catch (PDOException $e) {
    error_log('[TICO OrderSuccess] ' . $e->getMessage());
    die("Unable to load order details. Please contact support.");
}
?>
<?php


$path_prefix = '../';
include_once '../includes/header.php';
?>

<style>
.success-container { max-width: 700px; margin: 40px auto; padding: 24px; text-align: center; }
.success-icon { width: 80px; height: 80px; background: #d1fae5; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 24px; }
.success-icon i { font-size: 40px; color: #059669; }
.success-title { font-size: 28px; font-weight: 700; color: #1e293b; margin-bottom: 8px; }
.success-message { font-size: 16px; color: #64748b; margin-bottom: 32px; }
.order-summary { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; text-align: left; margin-bottom: 24px; }
.order-row { display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f1f5f9; }
.order-row:last-child { border-bottom: none; font-weight: 700; font-size: 16px; }
.product-info { display: flex; gap: 16px; align-items: center; padding: 16px 0; }
.product-info img { width: 80px; height: 80px; object-fit: cover; border-radius: 8px; }
.btn-primary { background: #059669; color: #fff !important; padding: 12px 24px; border-radius: 8px; text-decoration: none; display: inline-block; font-weight: 600; margin: 8px 4px; border: none; }
.btn-primary:hover { background: #047857; }
.btn-outline { background: #fff; color: #3b82f6 !important; border: 1.5px solid #3b82f6 !important; padding: 12px 24px; border-radius: 8px; text-decoration: none; display: inline-block; font-weight: 600; margin: 8px 4px; }
.btn-outline:hover { background: #3b82f6; color: #fff !important; }
.badge { display: inline-block; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; }
.badge-success { background: #d1fae5; color: #065f46; }
</style>

<div class="success-container">
    <div class="success-icon">
        <i class="fa-solid fa-check"></i>
    </div>

    <h1 class="success-title">Order Placed Successfully!</h1>
    <p class="success-message">Thank you for your order. We will process it shortly.</p>

    <?php foreach ($orders as $order): 
        $product_image = !empty($order['image'])
            ? ((strpos($order['image'], 'images/') === false) ? '../images/products/' . $order['image'] : $order['image'])
            : '../images/default-product.jpg';
    ?>
    <div class="order-summary">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <strong style="font-size:16px;">Order #<?php echo $order['order_id']; ?></strong>
            <span class="badge badge-success"><i class="fa-solid fa-check-circle"></i> <?php echo $order['order_status']; ?></span>
        </div>

        <div class="product-info">
            <img src="<?php echo htmlspecialchars($product_image); ?>" alt="Product" onerror="this.src='../images/default-product.jpg'">
            <div style="flex:1;">
                <div style="font-weight:600;color:#1e293b;"><?php echo htmlspecialchars($order['product_name']); ?></div>
                <div style="font-size:13px;color:#64748b;">Qty: <?php echo $order['quantity']; ?> × SDG <?php echo number_format($order['unit_price'], 2); ?></div>
            </div>
            <div style="font-weight:600;color:#059669;">SDG <?php echo number_format($order['quantity'] * $order['unit_price'], 2); ?></div>
        </div>

        <div class="order-row">
            <span>Subtotal</span>
            <span>SDG <?php echo number_format($order['quantity'] * $order['unit_price'], 2); ?></span>
        </div>
        <div class="order-row">
            <span>Shipping</span>
            <span>SDG <?php echo number_format($order['total_amount'] - ($order['quantity'] * $order['unit_price']), 2); ?></span>
        </div>
        <div class="order-row">
            <span>Total Paid</span>
            <span style="color:#059669;">SDG <?php echo number_format($order['total_amount'], 2); ?></span>
        </div>
        
        <div style="margin-top:16px; display:flex; gap:12px; justify-content: flex-end;">
            <a href="track_order.php?order_id=<?php echo $order['order_id']; ?>" class="btn-primary" style="padding: 8px 16px; font-size: 14px;"><i class="fa-solid fa-truck-fast"></i> Track</a>
            <a href="receipt.php?order_id=<?php echo $order['order_id']; ?>" class="btn-outline" target="_blank" style="padding: 8px 16px; font-size: 14px; margin: 8px 0;"><i class="fa-solid fa-file-invoice"></i> Receipt</a>
        </div>
    </div>
    <?php endforeach; ?>

    <div style="margin-top:24px;">
        <a href="../categories.php" class="btn-outline"><i class="fa-solid fa-arrow-left"></i> Continue Shopping</a>
    </div>
</div>

