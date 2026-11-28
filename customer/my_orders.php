<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch All Orders (excluding RFQ status)
try {
    $stmt = $pdo->prepare("
        SELECT o.order_id, o.order_date, o.order_status, o.total_amount, o.shipping_status,
               p.product_id, p.product_name, p.image
        FROM orders o
        LEFT JOIN order_items oi ON o.order_id = oi.order_id
        LEFT JOIN products p ON oi.product_id = p.product_id
        WHERE o.user_id = ? AND o.order_status != 'RFQ'
        GROUP BY o.order_id
        ORDER BY o.order_date DESC
    ");
    $stmt->execute([$user_id]);
    $allOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('[TICO Orders] ' . $e->getMessage());
    die("Unable to load orders. Please try again later.");
}

$path_prefix = '../';
include_once '../includes/header.php';
?>

<style>
    .my-orders-container {
        max-width: 900px;
        margin: 40px auto;
        padding: 0 24px;
        min-height: 60vh;
    }

    .orders-page-title {
        font-size: 1.8rem;
        font-weight: 700;
        color: #111827;
        margin-bottom: 24px;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    
    .orders-page-title i {
        color: #f57c00;
    }

    .pcard {
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.06), 0 4px 16px rgba(0, 0, 0, 0.04);
        border: 1px solid #e5e7eb;
        overflow: hidden;
    }

    .pcard-body {
        padding: 24px;
    }

    .activity-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 16px 0;
        border-bottom: 1px solid #f3f4f6;
    }
    .activity-item:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }
    .activity-item:first-child {
        padding-top: 0;
    }

    .status-badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 12px;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .status-pending { background: #fef3c7; color: #92400e; }
    .status-paid, .status-shipped { background: #dbeafe; color: #1e40af; }
    .status-delivered { background: #d1fae5; color: #065f46; }
    .status-cancelled { background: #fee2e2; color: #991b1b; }
    
    .btn-action {
        padding: 6px 12px;
        font-size: 13px;
        border-radius: 6px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-weight: 600;
        transition: all 0.2s;
    }
    
    .btn-track {
        color: #3b82f6;
        border: 1.5px solid #3b82f6;
        background: #fff;
    }
    .btn-track:hover {
        background: #3b82f6;
        color: #fff;
    }
    
    .btn-receipt {
        color: #fff;
        background: #059669;
        border: 1.5px solid #059669;
    }
    .btn-receipt:hover {
        background: #047857;
        border-color: #047857;
    }

    .btn-chat {
        color: #f57c00;
        border: 1.5px solid #f57c00;
        background: #fff;
    }
    .btn-chat:hover {
        background: #f57c00;
        color: #fff;
    }

    .btn-messages-link {
        color: #f57c00;
        border: 1.5px solid #f57c00;
        background: #fff;
        padding: 8px 16px;
        border-radius: 8px;
        text-decoration: none;
        font-weight: 600;
        font-size: 14px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.2s;
    }
    .btn-messages-link:hover {
        background: #f57c00;
        color: #fff;
    }

    .empty-state {
        text-align: center;
        padding: 40px 20px;
        color: #6b7280;
    }
    .empty-state i {
        font-size: 3rem;
        color: #d1d5db;
        margin-bottom: 16px;
    }
    .empty-state h3 {
        font-size: 1.25rem;
        color: #374151;
        margin-bottom: 8px;
    }
</style>

<div class="my-orders-container">
    <div style="margin-bottom: 16px;">
        <a href="../profile.php?tab=activity" style="color: #6b7280; text-decoration: none; font-size: 0.9rem; font-weight: 600;">
            <i class="fa-solid fa-arrow-left"></i> Back to Profile
        </a>
    </div>

    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:24px;">
        <h1 class="orders-page-title" style="margin-bottom:0;"><i class="fas fa-shopping-bag"></i> My Orders</h1>
        <a href="messages.php" class="btn-messages-link"><i class="fa-solid fa-comments"></i> My Messages</a>
    </div>

    <div class="pcard">
        <div class="pcard-body">
            <?php if (empty($allOrders)): ?>
                <div class="empty-state">
                    <i class="fa-solid fa-box-open"></i>
                    <h3>No orders found</h3>
                    <p>You haven't placed any orders yet. <a href="../categories.php" style="color:#f57c00;font-weight:600;">Browse Products</a></p>
                </div>
            <?php else: ?>
                <?php foreach ($allOrders as $ord):
                    $ss = strtolower($ord['shipping_status'] ?? 'pending');
                    $badgeCls = match($ss) { 'paid'=>'status-paid','shipped'=>'status-shipped','delivered'=>'status-delivered','cancelled'=>'status-cancelled', default=>'status-pending' };
                    
                    $product_image = !empty($ord['image'])
                        ? ((strpos($ord['image'], 'images/') === false) ? '../images/products/' . $ord['image'] : $ord['image'])
                        : '../images/default-product.jpg';
                ?>
                    <div class="activity-item">
                        <div style="display:flex; gap:16px; align-items:center;">
                            <?php if (!empty($ord['product_id'])): ?>
                                <a href="../product.php?id=<?php echo $ord['product_id']; ?>">
                                    <img src="<?php echo htmlspecialchars($product_image); ?>" alt="Product" style="width: 72px; height: 72px; border-radius: 8px; object-fit: cover; border: 1px solid #e2e8f0; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'">
                                </a>
                            <?php else: ?>
                                <img src="<?php echo htmlspecialchars($product_image); ?>" alt="Product" style="width: 72px; height: 72px; border-radius: 8px; object-fit: cover; border: 1px solid #e2e8f0;">
                            <?php endif; ?>
                            <div>
                                <div style="font-weight:700;color:#1e293b;margin-bottom:4px;font-size:1.1rem;">Order #<?php echo $ord['order_id']; ?></div>
                                <div style="font-size:14px;color:#374151;font-weight:600;margin-bottom:4px;"><?php echo htmlspecialchars($ord['product_name'] ?? 'Product'); ?></div>
                                <div style="font-size:13px;color:#64748b;"><i class="fa-regular fa-calendar"></i> <?php echo date('M j, Y, g:i a', strtotime($ord['order_date'])); ?></div>
                                <div style="margin-top:8px;">
                                    <span class="status-badge <?php echo $badgeCls; ?>"><?php echo htmlspecialchars($ord['shipping_status'] ?? 'Pending'); ?></span>
                                </div>
                            </div>
                        </div>
                        <div style="text-align:right;flex-shrink:0;">
                            <div style="font-weight:700;color:#059669;font-size:1.25rem;margin-bottom:12px;">SDG <?php echo number_format($ord['total_amount'], 2); ?></div>
                            <div style="display:flex;gap:8px;justify-content:flex-end;">
                                <a href="messages.php?order=<?php echo $ord['order_id']; ?>" class="btn-action btn-chat"><i class="fa-solid fa-comments"></i> Chat</a>
                                <a href="track_order.php?order_id=<?php echo $ord['order_id']; ?>" class="btn-action btn-track"><i class="fa-solid fa-truck-fast"></i> Track</a>
                                <a href="receipt.php?order_id=<?php echo $ord['order_id']; ?>" target="_blank" class="btn-action btn-receipt"><i class="fa-solid fa-file-invoice"></i> Receipt</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>
