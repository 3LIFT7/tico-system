<?php
/**
 * Manage Orders
 * File: admin/orders.php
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

// Handle Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_shipping') {
    $order_id = (int)$_POST['order_id'];
    $shipping_status = $_POST['shipping_status'];
    $tracking_number = trim($_POST['tracking_number'] ?? '');
    $tracking_url = trim($_POST['tracking_url'] ?? '');

    try {
        // Load current state + customer so we only email on a real change.
        $stmt = $pdo->prepare("SELECT o.order_id, o.shipping_status, o.tracking_number, o.tracking_url, u.name AS customer_name, u.email AS customer_email
                               FROM orders o JOIN users u ON o.user_id = u.user_id WHERE o.order_id = ?");
        $stmt->execute([$order_id]);
        $existing = $stmt->fetch();
        if (!$existing) throw new RuntimeException("Order #$order_id not found.");

        // When marking as Delivered, also stamp delivered_at (preserve existing value if already set).
        if ($shipping_status === 'Delivered') {
            $stmt = $pdo->prepare("UPDATE orders SET shipping_status = ?, tracking_number = ?, tracking_url = ?, delivered_at = COALESCE(delivered_at, NOW()) WHERE order_id = ?");
        } else {
            $stmt = $pdo->prepare("UPDATE orders SET shipping_status = ?, tracking_number = ?, tracking_url = ? WHERE order_id = ?");
        }
        if ($stmt->execute([$shipping_status, $tracking_number, $tracking_url, $order_id])) {
            $msg = "<div class='alert alert-success mt-3'>Order #$order_id shipping details updated successfully!";

            $status_changed   = $existing['shipping_status'] !== $shipping_status;
            $tracking_changed = ($existing['tracking_number'] ?? '') !== $tracking_number
                             || ($existing['tracking_url'] ?? '') !== $tracking_url;
            if ($status_changed || $tracking_changed) {
                $msg .= notify_shipping_update($existing, $shipping_status, $tracking_number, $tracking_url);
            }
            $msg .= "</div>";
        }
    } catch (\Throwable $e) {
        $msg = "<div class='alert alert-danger mt-3'>Error updating order: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}

// Fetch orders
$search = $_GET['search'] ?? '';
try {
    $sql = "
        SELECT o.*, u.name as customer_name, u.email as customer_email,
               GROUP_CONCAT(p.product_name SEPARATOR ', ') as product_names,
               GROUP_CONCAT(CONCAT(oi.quantity, 'x ', p.product_name) SEPARATOR '||') as product_details,
               (SELECT image FROM products p2 JOIN order_items oi2 ON p2.product_id = oi2.product_id WHERE oi2.order_id = o.order_id LIMIT 1) as main_product_image
        FROM orders o
        JOIN users u ON o.user_id = u.user_id
        LEFT JOIN order_items oi ON o.order_id = oi.order_id
        LEFT JOIN products p ON oi.product_id = p.product_id
        WHERE 1=1
    ";
    $params = [];
    if (!empty($search)) {
        $sql .= " AND (u.name LIKE ? OR u.email LIKE ? OR o.order_id LIKE ?)";
        $params = ["%$search%", "%$search%", "%$search%"];
    }
    $sql .= " GROUP BY o.order_id ORDER BY o.order_date DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();
} catch (PDOException $e) {
    $msg = "<div class='alert alert-danger mt-3'>Query error: " . htmlspecialchars($e->getMessage()) . "</div>";
    $orders = [];
}

include_once 'includes/header.php';
include_once 'includes/sidebar.php';
?>

    <div class="col-12 d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h3 class="mb-0">Manage orders</h3>
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="search" class="form-control form-control-sm" placeholder="Search by customer, email, or ID&hellip;" value="<?= htmlspecialchars($search) ?>" style="width: 260px;">
            <button type="submit" class="btn btn-sm btn-primary">Search</button>
            <?php if (!empty($search)): ?>
                <a href="orders.php" class="btn btn-sm btn-outline-secondary">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="col-12">
        <?= $msg ?>
    </div>

<div class="row">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover" style="width:100%">
                        <thead class="table-dark">
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Product</th>
                                <th>Date</th>
                                <th>Amount</th>
                                <th>Payment</th>
                                <th>Shipping Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): 
                                $status_class = 'bg-secondary';
                                if ($order['shipping_status'] === 'Pending') $status_class = 'bg-warning text-dark';
                                if ($order['shipping_status'] === 'Processing') $status_class = 'bg-info';
                                if ($order['shipping_status'] === 'Shipped') $status_class = 'bg-primary';
                                if ($order['shipping_status'] === 'Delivered') $status_class = 'bg-success';
                                if ($order['shipping_status'] === 'Cancelled') $status_class = 'bg-danger';
                            ?>
                                <tr>
                                    <td><a href="order_detail.php?id=<?= $order['order_id'] ?>" class="text-decoration-none" style="color:#f57c00;"><strong>#<?= $order['order_id'] ?></strong></a></td>
                                    <td>
                                        <?= htmlspecialchars($order['customer_name']) ?><br>
                                        <small style="color:#64748b;"><?= htmlspecialchars($order['customer_email']) ?></small>
                                    </td>
                                    <td>
                                        <?php 
                                            $image_url = !empty($order['main_product_image']) ? $order['main_product_image'] : 'default-product.jpg';
                                            if (strpos($image_url, 'images/') === false && $image_url !== 'default-product.jpg') {
                                                $image_url = '../images/products/' . $image_url;
                                            } elseif ($image_url === 'default-product.jpg') {
                                                $image_url = '../images/default-product.jpg';
                                            } else {
                                                $image_url = '../' . $image_url;
                                            }
                                        ?>
                                        <?php
                                            $details_array = array_filter(explode('||', $order['product_details'] ?? ''));
                                            $item_count = count($details_array);
                                        ?>
                                        <div style="display: flex; align-items: flex-start; gap: 10px;">
                                            <img src="<?= htmlspecialchars($image_url) ?>" alt="Product" 
                                                 style="width: 40px; height: 40px; object-fit: cover; border-radius: 6px; border: 1px solid #e2e8f0; margin-top: 2px;"
                                                 onerror="this.src='../images/default-product.jpg'">
                                            <div style="font-size: 13px; max-width: 250px; line-height: 1.4;">
                                                <?php if ($item_count > 1): ?>
                                                    <div style="margin-bottom: 6px;">
                                                        <span style="display: inline-block; background: #e0f2fe; color: #0369a1; padding: 2px 6px; border-radius: 4px; font-size: 11px; font-weight: 600; letter-spacing: 0.3px;">
                                                            <i class="fas fa-layer-group" style="margin-right:3px;"></i><?= $item_count ?> Items
                                                        </span>
                                                    </div>
                                                <?php endif; ?>
                                                <div style="display: flex; flex-direction: column; gap: 4px;">
                                                    <?php foreach ($details_array as $detail): ?>
                                                        <div style="font-weight: 500; color: #1e293b; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;" title="<?= htmlspecialchars($detail) ?>">
                                                            <?= htmlspecialchars($detail) ?>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= date('M j, Y', strtotime($order['order_date'])) ?></td>
                                    <td><strong>SDG <?= number_format($order['total_amount'], 2) ?></strong></td>
                                    <td><span class="badge <?= $order['order_status'] === 'Cancelled' ? 'bg-danger' : 'bg-success' ?>"><?= htmlspecialchars($order['order_status']) ?></span></td>
                                    <td>
                                        <span class="badge <?= $status_class ?>"><?= htmlspecialchars($order['shipping_status'] ?? 'Pending') ?></span>
                                    </td>
                                    <td>
                                        <a href="order_detail.php?id=<?= $order['order_id'] ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        <?php if (!in_array($order['shipping_status'], ['Cancelled', 'Delivered'], true)): ?>
                                            <button class="btn btn-sm btn-outline-secondary mt-1" onclick='openModal(<?= htmlspecialchars(json_encode($order)) ?>)' title="Quick shipping update">
                                                <i class="fas fa-truck-fast"></i>
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Shipping Modal -->
<div class="order-modal" id="shippingModal">
    <div class="order-modal-content">
        <div class="order-modal-header">
            <h4 class="order-modal-title"><i class="fas fa-truck me-2"></i>Update Shipping Details</h4>
            <button class="close-modal" onclick="closeModal()">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="update_shipping">
            <input type="hidden" name="order_id" id="modalOrderId">
            
            <div class="form-group">
                <label>Shipping Status</label>
                <select name="shipping_status" id="modalShippingStatus" class="form-control" required>
                    <option value="Pending">Pending</option>
                    <option value="Processing">Processing</option>
                    <option value="Shipped">Shipped</option>
                    <option value="Delivered">Delivered</option>
                </select>
            </div>

            <div class="form-group">
                <label>Tracking Number (Optional)</label>
                <input type="text" name="tracking_number" id="modalTrackingNumber" class="form-control" placeholder="e.g. TRK123456789">
            </div>

            <div class="form-group">
                <label>Tracking URL (Optional)</label>
                <input type="url" name="tracking_url" id="modalTrackingUrl" class="form-control" placeholder="https://courier.com/track/...">
            </div>

            <div class="form-group">
                <label>Shipping Address (Read-Only)</label>
                <textarea id="modalShippingAddress" class="form-control" rows="3" readonly style="background:#f1f5f9;"></textarea>
            </div>

            <div style="text-align:right; margin-top:24px;">
                <button type="button" class="btn btn-outline-secondary" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn-save"><i class="fas fa-save me-2"></i>Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(order) {
    document.getElementById('modalOrderId').value = order.order_id;
    document.getElementById('modalShippingStatus').value = order.shipping_status || 'Pending';
    document.getElementById('modalTrackingNumber').value = order.tracking_number || '';
    document.getElementById('modalTrackingUrl').value = order.tracking_url || '';
    document.getElementById('modalShippingAddress').value = order.shipping_address || 'No address provided.';
    document.getElementById('shippingModal').classList.add('active');
}

function closeModal() {
    document.getElementById('shippingModal').classList.remove('active');
}

// Close modal on outside click
document.getElementById('shippingModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
</script>

<?php include_once 'includes/footer.php'; ?>

