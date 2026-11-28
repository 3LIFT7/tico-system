<?php
/**
 * Track Order Page
 */
session_start();
require_once '../config/database.php';

// Require login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth.php");
    exit;
}

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
if ($order_id <= 0) {
    header("Location: ../profile.php");
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT o.*, p.product_name, p.image, oi.quantity, oi.unit_price
        FROM orders o
        JOIN order_items oi ON o.order_id = oi.order_id
        JOIN products p ON oi.product_id = p.product_id
        WHERE o.order_id = ? AND o.user_id = ?
    ");
    $stmt->execute([$order_id, $_SESSION['user_id']]);
    $order = $stmt->fetch();

    if (!$order) {
        die("Order not found or access denied.");
    }

    $product_image = !empty($order['image'])
        ? ((strpos($order['image'], 'images/') === false) ? '../images/products/' . $order['image'] : $order['image'])
        : '../images/default-product.jpg';

    // Map shipping status to timeline stages
    $shipping_status = $order['shipping_status'] ?? 'Pending';
    $stages = ['Pending', 'Processing', 'Shipped', 'Delivered'];
    $current_stage_index = array_search($shipping_status, $stages);
    if ($current_stage_index === false) $current_stage_index = 0;

} catch (PDOException $e) {
    error_log('[TICO Track] ' . $e->getMessage());
    die("Unable to load order tracking. Please try again later.");
}
?>
<?php
$displayName = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : (isset($_SESSION['username']) ? $_SESSION['username'] : 'User');
$path_prefix = '../';
include_once '../includes/header.php';
?>

<style>
.track-container { max-width: 900px; margin: 100px auto 40px; padding: 24px; }
.track-header { margin-bottom: 24px; }
.track-title { font-size: 24px; font-weight: 700; color: #1e293b; margin-bottom: 8px; }
.track-subtitle { font-size: 14px; color: #64748b; }
.card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; margin-bottom: 24px; }
.card-title { font-size: 18px; font-weight: 600; color: #1e293b; margin-bottom: 20px; border-bottom: 1px solid #e2e8f0; padding-bottom: 12px; }

/* Timeline Styles */
.timeline { display: flex; justify-content: space-between; position: relative; margin-top: 40px; margin-bottom: 40px; }
.timeline::before {
    content: ''; position: absolute; top: 20px; left: 0; width: 100%; height: 4px; background: #e2e8f0; z-index: 1;
}
.timeline-progress {
    position: absolute; top: 20px; left: 0; height: 4px; background: #059669; z-index: 2; transition: width 0.5s ease;
}
.timeline-step { position: relative; z-index: 3; text-align: center; width: 25%; }
.step-icon {
    width: 44px; height: 44px; background: #fff; border: 4px solid #e2e8f0; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 12px; font-size: 16px; color: #94a3b8; transition: all 0.3s;
}
.timeline-step.completed .step-icon, .timeline-step.active .step-icon {
    border-color: #059669; background: #059669; color: #fff;
}
.step-label { font-size: 14px; font-weight: 600; color: #64748b; }
.timeline-step.completed .step-label, .timeline-step.active .step-label { color: #1e293b; }

.product-info { display: flex; gap: 16px; align-items: center; }
.product-info img { width: 80px; height: 80px; object-fit: cover; border-radius: 8px; border: 1px solid #e2e8f0; }
.info-row { display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f1f5f9; }
.info-row:last-child { border-bottom: none; }
.info-label { color: #64748b; font-size: 14px; }
.info-value { font-weight: 500; color: #1e293b; font-size: 14px; text-align: right; }

.btn { padding: 10px 20px; border-radius: 6px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; font-size: 14px; cursor: pointer; border: 1px solid transparent; }
.btn-outline { background: white; color: #3b82f6 !important; border: 1.5px solid #3b82f6 !important; }
.btn-outline:hover { background: #3b82f6; color: white !important; }
.btn-primary { background: #059669; color: white !important; border: none; }
.btn-primary:hover { background: #047857; }
.btn-warning { background: #f59e0b; color: white !important; border: none; }
.btn-warning:hover { background: #d97706; }
</style>

<div class="track-container">
    <div class="track-header">
        <a href="../profile.php" style="color:#3b82f6;text-decoration:none;margin-bottom:12px;display:inline-block;"><i class="fa-solid fa-arrow-left"></i> Back to Profile</a>
        <h1 class="track-title">Order #<?php echo $order_id; ?></h1>
        <div class="track-subtitle">Placed on <?php echo date('M j, Y, g:i a', strtotime($order['order_date'])); ?></div>
    </div>

    <!-- Tracking Timeline -->
    <div class="card">
        <h2 class="card-title">Tracking Status</h2>
        
        <div class="timeline">
            <?php 
            $progress_width = ($current_stage_index / (count($stages) - 1)) * 100;
            ?>
            <div class="timeline-progress" style="width: <?php echo $progress_width; ?>%;"></div>
            
            <?php foreach($stages as $index => $stage): 
                $status_class = '';
                if ($index < $current_stage_index) $status_class = 'completed';
                if ($index === $current_stage_index) $status_class = 'active';
                
                $icon = 'fa-clock';
                if ($stage == 'Processing') $icon = 'fa-box-open';
                if ($stage == 'Shipped') $icon = 'fa-truck-fast';
                if ($stage == 'Delivered') $icon = 'fa-house-circle-check';
            ?>
            <div class="timeline-step <?php echo $status_class; ?>">
                <div class="step-icon"><i class="fa-solid <?php echo $icon; ?>"></i></div>
                <div class="step-label"><?php echo $stage; ?></div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if ($order['shipping_status'] === 'Cancelled'): ?>
            <div style="background:#fef2f2; border:1px solid #fca5a5; padding:16px; border-radius:8px; margin-top:24px;">
                <div style="color:#b91c1c; font-weight:600; margin-bottom:8px; font-size: 16px;"><i class="fa-solid fa-circle-exclamation me-2"></i> Order Cancelled</div>
                <div style="color:#7f1d1d; font-size:14px;">
                    <?php echo nl2br(htmlspecialchars($order['cancellation_message'] ?? 'Your order has been cancelled.')); ?>
                </div>
            </div>
        <?php else: ?>
            <?php if (!empty($order['tracking_number'])): ?>
            <div style="background:#f8fafc;padding:16px;border-radius:8px;border:1px solid #e2e8f0;margin-top:24px;">
                <div class="info-row" style="padding:0;border:none;">
                    <div class="info-label">Tracking Number</div>
                    <div class="info-value">
                        <span style="font-family:monospace;font-size:16px;background:#e2e8f0;padding:4px 8px;border-radius:4px;"><?php echo htmlspecialchars($order['tracking_number']); ?></span>
                    </div>
                </div>
                <?php if (!empty($order['tracking_url'])): ?>
                <div style="margin-top:12px;text-align:right;">
                    <a href="<?php echo htmlspecialchars($order['tracking_url']); ?>" target="_blank" class="btn btn-primary"><i class="fa-solid fa-up-right-from-square"></i> Track on Courier Website</a>
                </div>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div style="text-align:center;color:#64748b;font-size:14px;margin-top:20px;">
                <i class="fa-solid fa-circle-info"></i> Tracking details will be available once the order is shipped.
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Order Details -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">
        <div class="card">
            <h2 class="card-title">Order Items</h2>
            <div class="product-info">
                <img src="<?php echo htmlspecialchars($product_image); ?>" alt="Product">
                <div style="flex:1;">
                    <div style="font-weight:600;color:#1e293b;"><?php echo htmlspecialchars($order['product_name']); ?></div>
                    <div style="font-size:13px;color:#64748b;">Qty: <?php echo $order['quantity']; ?></div>
                    <div style="font-size:13px;color:#059669;font-weight:600;">SDG <?php echo number_format($order['unit_price'], 2); ?></div>
                </div>
            </div>
            
            <div style="margin-top:20px;">
                <div class="info-row">
                    <div class="info-label">Subtotal</div>
                    <div class="info-value">SDG <?php echo number_format($order['quantity'] * $order['unit_price'], 2); ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Total Paid</div>
                    <div class="info-value" style="color:#059669;font-size:18px;">SDG <?php echo number_format($order['total_amount'], 2); ?></div>
                </div>
            </div>
            
            <div style="margin-top:20px;text-align:center;">
                <a href="receipt.php?order_id=<?php echo $order_id; ?>" class="btn btn-outline" target="_blank" style="width:100%;justify-content:center;margin-bottom:12px;"><i class="fa-solid fa-file-invoice"></i> Download Receipt</a>
                
                <?php if ($shipping_status === 'Delivered'): ?>
                <a href="../product.php?id=<?php echo $order['product_id']; ?>#Reviews" class="btn btn-warning" style="width:100%;justify-content:center;"><i class="fa-solid fa-star"></i> Write a Review</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <h2 class="card-title">Shipping Information</h2>
            <div style="color:#475569;font-size:14px;line-height:1.6;">
                <?php 
                if (!empty($order['shipping_address'])) {
                    echo nl2br(htmlspecialchars($order['shipping_address']));
                } else {
                    echo "<span style='color:#94a3b8;font-style:italic;'>No shipping address provided.</span>";
                }
                ?>
            </div>
            
            <h2 class="card-title" style="margin-top:32px;">Need Help?</h2>
            <p style="font-size:14px;color:#64748b;margin-bottom:12px;">If you have any questions about your order, please contact our support team.</p>
            <a href="../services.php" class="btn btn-outline" style="width:100%;justify-content:center;"><i class="fa-solid fa-envelope"></i> Contact Support</a>
        </div>
    </div>
</div>
