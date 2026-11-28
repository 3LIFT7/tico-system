<?php
/**
 * Order Detail
 * File: admin/order_detail.php
 */
session_start();

// Require admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../auth.php");
    exit;
}

require_once '../config/database.php';
require_once 'includes/order_notifications.php';

$current_page = 'orders';
$msg = '';

$order_id = (int)($_GET['id'] ?? $_POST['order_id'] ?? 0);
if ($order_id <= 0) {
    header("Location: orders.php");
    exit;
}

// ─── POST handlers ───────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_shipping') {
    $shipping_status = $_POST['shipping_status'];
    $tracking_number = trim($_POST['tracking_number'] ?? '');
    $tracking_url = trim($_POST['tracking_url'] ?? '');

    try {
        $stmt = $pdo->prepare("SELECT o.order_id, o.shipping_status, o.tracking_number, o.tracking_url, u.name AS customer_name, u.email AS customer_email
                               FROM orders o JOIN users u ON o.user_id = u.user_id WHERE o.order_id = ?");
        $stmt->execute([$order_id]);
        $existing = $stmt->fetch();
        if (!$existing) throw new RuntimeException("Order #$order_id not found.");

        if ($shipping_status === 'Delivered') {
            $stmt = $pdo->prepare("UPDATE orders SET shipping_status = ?, tracking_number = ?, tracking_url = ?, delivered_at = COALESCE(delivered_at, NOW()) WHERE order_id = ?");
        } else {
            $stmt = $pdo->prepare("UPDATE orders SET shipping_status = ?, tracking_number = ?, tracking_url = ? WHERE order_id = ?");
        }
        if ($stmt->execute([$shipping_status, $tracking_number, $tracking_url, $order_id])) {
            $msg = "<div class='alert alert-success'>Order #$order_id shipping details updated successfully!";

            $status_changed   = $existing['shipping_status'] !== $shipping_status;
            $tracking_changed = ($existing['tracking_number'] ?? '') !== $tracking_number
                             || ($existing['tracking_url'] ?? '') !== $tracking_url;
            if ($status_changed || $tracking_changed) {
                $msg .= notify_shipping_update($existing, $shipping_status, $tracking_number, $tracking_url);
            }
            $msg .= "</div>";
        }
    } catch (\Throwable $e) {
        $msg = "<div class='alert alert-danger'>Error updating order: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel_order') {
    $cancellation_message = trim($_POST['cancellation_message'] ?? '');

    try {
        $stmt = $pdo->prepare("SELECT o.order_id, u.name AS customer_name, u.email AS customer_email
                               FROM orders o JOIN users u ON o.user_id = u.user_id WHERE o.order_id = ?");
        $stmt->execute([$order_id]);
        $existing = $stmt->fetch();
        if (!$existing) throw new RuntimeException("Order #$order_id not found.");

        $stmt = $pdo->prepare("UPDATE orders SET shipping_status = 'Cancelled', order_status = 'Cancelled', cancellation_message = ? WHERE order_id = ?");
        if ($stmt->execute([$cancellation_message, $order_id])) {
            $msg = "<div class='alert alert-success'>Order #$order_id cancelled successfully!"
                 . notify_order_cancelled($existing, $cancellation_message)
                 . "</div>";
        }
    } catch (\Throwable $e) {
        $msg = "<div class='alert alert-danger'>Error cancelling order: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_message') {
    $customer_message = trim($_POST['customer_message'] ?? '');

    try {
        if ($customer_message === '') throw new RuntimeException("Message cannot be empty.");

        $stmt = $pdo->prepare("SELECT o.order_id, u.name AS customer_name, u.email AS customer_email
                               FROM orders o JOIN users u ON o.user_id = u.user_id WHERE o.order_id = ?");
        $stmt->execute([$order_id]);
        $existing = $stmt->fetch();
        if (!$existing) throw new RuntimeException("Order #$order_id not found.");

        $msg = "<div class='alert alert-success'>Message sent for order #$order_id!"
             . notify_custom_message($existing, $customer_message)
             . "</div>";
    } catch (\Throwable $e) {
        $msg = "<div class='alert alert-danger'>Error sending message: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}

// ─── Fetch order, items, payment ─────────────────────────────
try {
    $stmt = $pdo->prepare("
        SELECT o.*, u.user_id AS customer_id, u.name AS customer_name, u.email AS customer_email,
               COALESCE(NULLIF(u.phone, ''), u.phone_number) AS customer_phone
        FROM orders o
        JOIN users u ON o.user_id = u.user_id
        WHERE o.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();
    if (!$order) {
        header("Location: orders.php");
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT oi.quantity, oi.unit_price, oi.subtotal, p.product_id, p.product_name, p.image
        FROM order_items oi
        JOIN products p ON oi.product_id = p.product_id
        WHERE oi.order_id = ?
        ORDER BY oi.item_id
    ");
    $stmt->execute([$order_id]);
    $items = $stmt->fetchAll();

    $stmt = $pdo->prepare("
        SELECT payment_method, payment_status, stripe_payment_intent_id, payment_date, amount
        FROM payments WHERE order_id = ?
        ORDER BY (payment_status = 'Success') DESC, payment_id DESC LIMIT 1
    ");
    $stmt->execute([$order_id]);
    $payment = $stmt->fetch() ?: null;
} catch (PDOException $e) {
    die("Query error: " . htmlspecialchars($e->getMessage()));
}

$items_subtotal = 0.0;
foreach ($items as $it) $items_subtotal += (float)$it['subtotal'];
$shipping_fee = max(0, (float)$order['total_amount'] - $items_subtotal);

$shipping_status = $order['shipping_status'] ?? 'Pending';
$status_colors = [
    'Pending'    => ['#fef3c7', '#92400e'],
    'Processing' => ['#e0f2fe', '#0369a1'],
    'Shipped'    => ['#dbeafe', '#1e40af'],
    'Delivered'  => ['#d1fae5', '#065f46'],
    'Cancelled'  => ['#fee2e2', '#991b1b'],
];
[$pill_bg, $pill_fg] = $status_colors[$shipping_status] ?? ['#f1f5f9', '#475569'];

$is_cancelled = ($shipping_status === 'Cancelled');
$is_delivered = ($shipping_status === 'Delivered');

include_once 'includes/header.php';
include_once 'includes/sidebar.php';
?>

<style>
.od-status-pill { display:inline-flex; align-items:center; gap:6px; padding:4px 12px; border-radius:999px; font-size:12px; font-weight:700; }
.od-status-pill::before { content:''; width:7px; height:7px; border-radius:50%; background:currentColor; }
.od-summary-row td { border-bottom: none !important; padding-top: 10px; padding-bottom: 10px; }
.od-label { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.6px; color: #94a3b8; font-weight: 600; margin-bottom: 4px; }
.od-value { font-size: 0.92rem; color: #1e293b; line-height: 1.5; }
.od-avatar { width: 44px; height: 44px; border-radius: 50%; background: var(--accent-soft); color: var(--accent-strong); display:flex; align-items:center; justify-content:center; font-weight:700; }
</style>

<div class="col-12 mb-3">
    <a href="orders.php" class="text-decoration-none" style="color:#64748b; font-weight:500; font-size:0.9rem;">
        <i class="fas fa-chevron-left me-1"></i> Back to orders
    </a>
</div>

<div class="col-12 d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="mb-1">Order #<?= (int)$order['order_id'] ?></h3>
        <div style="color:#64748b; font-size:0.88rem;">
            <?= date('l, d M Y - H:i', strtotime($order['order_date'])) ?>
        </div>
    </div>
    <span class="od-status-pill" style="background:<?= $pill_bg ?>; color:<?= $pill_fg ?>;"><?= htmlspecialchars($shipping_status) ?></span>
</div>

<div class="col-12"><?= $msg ?></div>

<div class="row">
    <!-- Left column: items + delivery details -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5><i class="fas fa-boxes-stacked me-2" style="color:var(--accent-strong);"></i>Items (<?= count($items) ?>)</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Qty</th>
                                <th class="text-end">Line Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $it):
                                $img = !empty($it['image']) ? $it['image'] : 'default-product.jpg';
                                if ($img === 'default-product.jpg') {
                                    $img = '../images/default-product.jpg';
                                } elseif (strpos($img, 'images/') === false) {
                                    $img = '../images/products/' . $img;
                                } else {
                                    $img = '../' . $img;
                                }
                            ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="<?= htmlspecialchars($img) ?>" alt="" style="width:36px; height:36px; object-fit:cover; border-radius:6px; border:1px solid #e2e8f0;" onerror="this.src='../images/default-product.jpg'">
                                            <a href="../product.php?id=<?= (int)$it['product_id'] ?>" target="_blank" class="text-decoration-none" style="color:#1e293b; font-weight:600;">
                                                <?= htmlspecialchars($it['product_name']) ?>
                                            </a>
                                        </div>
                                    </td>
                                    <td>SDG <?= number_format($it['unit_price'], 2) ?></td>
                                    <td><?= (int)$it['quantity'] ?></td>
                                    <td class="text-end"><strong>SDG <?= number_format($it['subtotal'], 2) ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($items)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-4">No items recorded for this order.</td></tr>
                            <?php endif; ?>
                            <tr class="od-summary-row">
                                <td colspan="3" class="text-end" style="color:#64748b;">Subtotal</td>
                                <td class="text-end">SDG <?= number_format($items_subtotal, 2) ?></td>
                            </tr>
                            <?php if ($shipping_fee > 0.009): ?>
                                <tr class="od-summary-row">
                                    <td colspan="3" class="text-end" style="color:#64748b;">Shipping</td>
                                    <td class="text-end">SDG <?= number_format($shipping_fee, 2) ?></td>
                                </tr>
                            <?php endif; ?>
                            <tr class="od-summary-row" style="border-top: 2px solid #e2e8f0;">
                                <td colspan="3" class="text-end"><strong>Total</strong></td>
                                <td class="text-end"><strong style="font-size:1.05rem;">SDG <?= number_format($order['total_amount'], 2) ?></strong></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-truck me-2" style="color:var(--accent-strong);"></i>Delivery details</h5>
            </div>
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-md-4">
                        <div class="od-label">Deliver To</div>
                        <div class="od-value">
                            <?= htmlspecialchars($order['customer_name']) ?><br>
                            <?= nl2br(htmlspecialchars($order['shipping_address'] ?: 'No address provided.')) ?>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="od-label">Phone</div>
                        <div class="od-value"><?= htmlspecialchars($order['customer_phone'] ?: '—') ?></div>
                    </div>
                    <div class="col-md-3">
                        <div class="od-label">Payment Method</div>
                        <div class="od-value">
                            <?php if ($payment): ?>
                                <?= htmlspecialchars(strtoupper($payment['payment_method'])) ?><br>
                                <span class="badge <?= $payment['payment_status'] === 'Success' ? 'bg-success' : ($payment['payment_status'] === 'Failed' ? 'bg-danger' : 'bg-warning text-dark') ?>">
                                    <?= htmlspecialchars($payment['payment_status']) ?>
                                </span>
                            <?php else: ?>
                                <span class="text-muted">No payment on file</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="od-label">Payment Ref</div>
                        <div class="od-value" style="word-break:break-all;">
                            <?= $payment && $payment['stripe_payment_intent_id'] ? htmlspecialchars($payment['stripe_payment_intent_id']) : '—' ?>
                        </div>
                    </div>
                    <?php if (!empty($order['tracking_number']) || !empty($order['tracking_url'])): ?>
                        <div class="col-md-4">
                            <div class="od-label">Tracking</div>
                            <div class="od-value">
                                <?= htmlspecialchars($order['tracking_number'] ?: '') ?>
                                <?php if (!empty($order['tracking_url'])): ?>
                                    <br><a href="<?= htmlspecialchars($order['tracking_url']) ?>" target="_blank" style="color:var(--accent-strong); font-weight:600;">Track shipment <i class="fas fa-arrow-up-right-from-square fa-xs"></i></a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($order['delivered_at'])): ?>
                        <div class="col-md-4">
                            <div class="od-label">Delivered At</div>
                            <div class="od-value"><?= date('D, d M Y H:i', strtotime($order['delivered_at'])) ?></div>
                        </div>
                    <?php endif; ?>
                </div>
                <?php if ($is_cancelled && !empty($order['cancellation_message'])): ?>
                    <div class="mt-4 p-3" style="background:#fef2f2; border-left:4px solid #dc3545; border-radius:8px;">
                        <div class="od-label" style="color:#b91c1c;">Cancellation Message</div>
                        <div class="od-value"><?= nl2br(htmlspecialchars($order['cancellation_message'])) ?></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Right column: update + customer -->
    <div class="col-lg-4">
        <?php if (!$is_cancelled): ?>
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-pen-to-square me-2" style="color:var(--accent-strong);"></i>Update order</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="update_shipping">
                        <input type="hidden" name="order_id" value="<?= (int)$order['order_id'] ?>">

                        <div class="mb-3">
                            <label class="form-label fw-semibold" style="font-size:0.85rem;">Shipping status</label>
                            <select name="shipping_status" class="form-select" required>
                                <?php foreach (['Pending', 'Processing', 'Shipped', 'Delivered'] as $st): ?>
                                    <option value="<?= $st ?>" <?= $shipping_status === $st ? 'selected' : '' ?>><?= $st ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold" style="font-size:0.85rem;">Tracking number <span class="text-muted fw-normal">(optional)</span></label>
                            <input type="text" name="tracking_number" class="form-control" value="<?= htmlspecialchars($order['tracking_number'] ?? '') ?>" placeholder="e.g. TRK123456789">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold" style="font-size:0.85rem;">Tracking URL <span class="text-muted fw-normal">(optional)</span></label>
                            <input type="url" name="tracking_url" class="form-control" value="<?= htmlspecialchars($order['tracking_url'] ?? '') ?>" placeholder="https://courier.com/track/...">
                        </div>

                        <div class="text-muted mb-3" style="font-size:0.8rem;">
                            <i class="fas fa-envelope me-1"></i> The customer is emailed automatically when the status or tracking changes.
                        </div>

                        <button type="submit" class="btn w-100 text-white" style="background:#059669; font-weight:600;">Save changes</button>
                    </form>

                    <?php if (!$is_delivered): ?>
                        <hr>
                        <button class="btn btn-outline-danger w-100" data-bs-toggle="collapse" data-bs-target="#cancelForm">
                            <i class="fas fa-times-circle me-1"></i> Cancel order
                        </button>
                        <div class="collapse mt-3" id="cancelForm">
                            <form method="POST" onsubmit="return confirm('Cancel order #<?= (int)$order['order_id'] ?>? The customer will be notified by email.');">
                                <input type="hidden" name="action" value="cancel_order">
                                <input type="hidden" name="order_id" value="<?= (int)$order['order_id'] ?>">
                                <label class="form-label fw-semibold" style="font-size:0.85rem;">Message to customer</label>
                                <textarea name="cancellation_message" class="form-control mb-2" rows="3" required placeholder="Explain why the order is being cancelled..."></textarea>
                                <button type="submit" class="btn btn-danger w-100">Confirm cancellation</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-body text-center text-muted py-4">
                    <i class="fas fa-ban fa-2x mb-2" style="color:#dc3545;"></i>
                    <div style="font-weight:600; color:#991b1b;">This order has been cancelled.</div>
                </div>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-user me-2" style="color:var(--accent-strong);"></i>Customer</h5>
            </div>
            <div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="od-avatar"><?= strtoupper(substr($order['customer_name'], 0, 2)) ?></div>
                    <div>
                        <div style="font-weight:700; color:#1e293b;"><?= htmlspecialchars($order['customer_name']) ?></div>
                        <div style="font-size:0.85rem; color:#64748b;"><?= htmlspecialchars($order['customer_email']) ?></div>
                    </div>
                </div>
                <a href="chats.php?id=user_<?= (int)$order['customer_id'] ?>_order_<?= (int)$order['order_id'] ?>"
                   class="btn w-100 text-white mb-2" style="background:var(--accent-strong); font-weight:600;">
                    <i class="fas fa-comments me-1"></i> Chat about this order
                </a>
                <a href="users.php?search=<?= urlencode($order['customer_email']) ?>" class="btn btn-outline-secondary w-100">View customer</a>
            </div>
        </div>

       

<?php include_once 'includes/footer.php'; ?>
