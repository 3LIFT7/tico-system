<?php
/**
 * Order Receipt / Invoice Page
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
    die("Invalid Order ID");
}

try {
    $stmt = $pdo->prepare("
        SELECT o.*, pm.payment_method, pm.payment_date, u.name as customer_name, u.email
        FROM orders o
        JOIN users u ON o.user_id = u.user_id
        LEFT JOIN payments pm ON o.order_id = pm.order_id AND pm.payment_status = 'Success'
        WHERE o.order_id = ? AND o.user_id = ?
    ");
    $stmt->execute([$order_id, $_SESSION['user_id']]);
    $order = $stmt->fetch();

    if (!$order) {
        die("Order not found or access denied.");
    }

    $stmt_items = $pdo->prepare("
        SELECT oi.*, p.product_name 
        FROM order_items oi
        JOIN products p ON oi.product_id = p.product_id
        WHERE oi.order_id = ?
    ");
    $stmt_items->execute([$order_id]);
    $order_items = $stmt_items->fetchAll();

} catch (PDOException $e) {
    error_log('[TICO Receipt] ' . $e->getMessage());
    die("Unable to load receipt. Please contact support.");
}

$subtotal = 0;
foreach ($order_items as $item) {
    $subtotal += $item['quantity'] * $item['unit_price'];
}
$shipping = $order['total_amount'] - $subtotal;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt_Order_<?php echo $order_id; ?> | TICO</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f1f5f9;
            color: #1e293b;
            margin: 0;
            padding: 40px 20px;
        }
        .receipt-container {
            max-width: 800px;
            margin: 0 auto;
            background: #fff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
        }
        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 40px;
            border-bottom: 2px solid #f1f5f9;
            padding-bottom: 24px;
        }
        .logo {
            font-size: 32px;
            font-weight: 800;
            color: #1e293b;
            letter-spacing: -1px;
            text-transform: uppercase;
        }
        .receipt-title {
            font-size: 24px;
            font-weight: 700;
            color: #059669;
            text-transform: uppercase;
            letter-spacing: 2px;
            text-align: right;
        }
        .receipt-meta {
            text-align: right;
            font-size: 14px;
            color: #64748b;
            margin-top: 8px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-bottom: 40px;
        }
        .info-block h3 {
            font-size: 12px;
            text-transform: uppercase;
            color: #94a3b8;
            letter-spacing: 1px;
            margin-bottom: 8px;
        }
        .info-block p {
            margin: 0 0 4px 0;
            font-size: 14px;
            line-height: 1.6;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 40px;
        }
        th {
            text-align: left;
            padding: 12px;
            background: #f8fafc;
            color: #64748b;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            border-bottom: 2px solid #e2e8f0;
        }
        td {
            padding: 16px 12px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 15px;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        
        .totals-box {
            width: 300px;
            margin-left: auto;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            font-size: 14px;
            color: #475569;
        }
        .total-row.final {
            border-top: 2px solid #e2e8f0;
            margin-top: 8px;
            padding-top: 12px;
            font-size: 20px;
            font-weight: 700;
            color: #059669;
        }
        
        .footer-note {
            text-align: center;
            margin-top: 60px;
            padding-top: 24px;
            border-top: 1px solid #e2e8f0;
            color: #94a3b8;
            font-size: 13px;
        }

        .action-buttons {
            max-width: 800px;
            margin: 20px auto;
            display: flex;
            justify-content: space-between;
        }
        .btn {
            padding: 12px 24px;
            border-radius: 6px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: none;
            font-family: inherit;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-primary { background: #0f172a; color: white; }
        .btn-primary:hover { background: #1e293b; }
        .btn-outline { background: white; color: #0f172a; border: 1px solid #cbd5e1; }
        
        /* Print Styles */
        @media print {
            body { background: white; padding: 0; }
            .receipt-container { box-shadow: none; padding: 0; }
            .action-buttons { display: none; }
        }
    </style>
</head>
<body>

    <div class="action-buttons">
        <a href="javascript:window.close();" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Close</a>
        <button onclick="window.print()" class="btn btn-primary"><i class="fa-solid fa-print"></i> Print / Save PDF</button>
    </div>

    <div class="receipt-container">
        <div class="header-top">
            <div>
                <div class="logo">TICO</div>
                <div style="color: #64748b; font-size: 13px; margin-top: 4px;">AL-Tarteel Investment Co. Ltd.</div>
            </div>
            <div>
                <div class="receipt-title">RECEIPT</div>
                <div class="receipt-meta">Order #<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?></div>
                <div class="receipt-meta">Date: <?php echo date('F j, Y', strtotime($order['order_date'])); ?></div>
                <?php if ($order['order_status'] === 'Paid'): ?>
                <div style="margin-top:12px; display:inline-block; background:#d1fae5; color:#065f46; padding:4px 12px; border-radius:4px; font-weight:700; font-size:12px; letter-spacing:1px;">PAID IN FULL</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="info-grid">
            <div class="info-block">
                <h3>Billed To</h3>
                <p><strong><?php echo htmlspecialchars($order['customer_name']); ?></strong></p>
                <p><?php echo htmlspecialchars($order['email']); ?></p>
            </div>
            
            <div class="info-block">
                <h3>Shipping Address</h3>
                <?php if (!empty($order['shipping_address'])): ?>
                    <p><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                <?php else: ?>
                    <p style="color:#94a3b8;font-style:italic;">No shipping address provided.</p>
                <?php endif; ?>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Item Description</th>
                    <th class="text-center">Qty</th>
                    <th class="text-right">Unit Price</th>
                    <th class="text-right">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($order_items as $item): ?>
                <tr>
                    <td>
                        <div style="font-weight:600; color:#1e293b;"><?php echo htmlspecialchars($item['product_name']); ?></div>
                    </td>
                    <td class="text-center"><?php echo $item['quantity']; ?></td>
                    <td class="text-right">SDG <?php echo number_format($item['unit_price'], 2); ?></td>
                    <td class="text-right" style="font-weight:600;">SDG <?php echo number_format($item['quantity'] * $item['unit_price'], 2); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="totals-box">
            <div class="total-row">
                <span>Subtotal</span>
                <span>SDG <?php echo number_format($subtotal, 2); ?></span>
            </div>
            <div class="total-row">
                <span>Shipping & Handling</span>
                <span>SDG <?php echo number_format($shipping, 2); ?></span>
            </div>
            <div class="total-row final">
                <span>Total Paid</span>
                <span>SDG <?php echo number_format($order['total_amount'], 2); ?></span>
            </div>
        </div>
        
        <?php if (!empty($order['payment_method'])): ?>
        <div style="margin-top:40px; font-size:13px; color:#475569;">
            <strong>Payment Method:</strong> <?php echo htmlspecialchars($order['payment_method']); ?><br>
            <?php if (!empty($order['payment_date'])): ?>
            <strong>Payment Date:</strong> <?php echo date('M j, Y, g:i a', strtotime($order['payment_date'])); ?>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="footer-note">
            Thank you for your business. If you have any questions concerning this receipt, please contact support@tico-system.com.
        </div>
    </div>
    
    <script>
        // Auto-print prompt could go here, but button is better for UX
        // window.onload = function() { window.print(); }
    </script>
</body>
</html>

