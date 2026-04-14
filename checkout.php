<?php
session_start();
include 'config/database.php';

// Enforce login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$qty = isset($_GET['qty']) ? (int)$_GET['qty'] : 1;

if ($qty < 1) $qty = 1;

if ($product_id === 0) {
    header("Location: categories.php");
    exit();
}

// Fetch Product Details
try {
    $stmt = $pdo->prepare("SELECT p.*, c.category_name 
                           FROM products p 
                           JOIN categories c ON p.category_id = c.category_id 
                           WHERE p.product_id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();

    if (!$product) {
        die("Product not found.");
    }
} catch (PDOException $e) {
    die("Error fetching product: " . $e->getMessage());
}

$image_url = !empty($product['image']) ? $product['image'] : 'images/default-product.jpg';
if (strpos($image_url, 'images/') === false) {
    $image_url = 'images/products/' . $image_url;
}

$price = (float)$product['price'];
$subtotal = $price * $qty;
$shipping = $subtotal > 0 ? 500.00 : 0.00; // Mock shipping fee
$total = $subtotal + $shipping;

$successMessage = '';
$errorMessage = '';

// Handle Checkout Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = $_POST['payment_method'] ?? 'Bank Transfer';
    $shipping_address = $_POST['shipping_address'] ?? '';
    
    if (empty($shipping_address)) {
        $errorMessage = "Shipping address is required.";
    } else {
        try {
            $pdo->beginTransaction();
            
            // Insert into orders table
            $stmtOrder = $pdo->prepare("INSERT INTO orders (user_id, order_status, total_amount) VALUES (?, 'Pending', ?)");
            $stmtOrder->execute([$user_id, $total]);
            $order_id = $pdo->lastInsertId();
            
            // Insert into payments table
            $stmtPayment = $pdo->prepare("INSERT INTO payments (order_id, user_id, amount, payment_method, payment_status) VALUES (?, ?, ?, ?, 'Pending')");
            $stmtPayment->execute([$order_id, $user_id, $total, $payment_method]);
            
            $pdo->commit();
            
            // Show success
            $successMessage = "Your order (#" . $order_id . ") has been successfully placed!";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errorMessage = "Error processing your order: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | TICO System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="assets/css/checkout.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>

    <!-- Header -->
    <header class="header">
        <div class="container header-flex">
            <a href="index.php" class="logo">TICO</a>
            <div style="color: #fff; font-size: 1.25rem; font-weight: 600;">Secure Checkout</div>
            <a href="product.php?id=<?php echo $product_id; ?>" style="color: rgba(255,255,255,0.8); text-decoration: none;">
                <i class="fa-solid fa-arrow-left"></i> Back to Product
            </a>
        </div>
    </header>

    <div class="checkout-wrapper">
        <div class="container">
            
            <?php if (!empty($successMessage)): ?>
                <div class="success-card">
                    <div class="success-icon"><i class="fa-solid fa-circle-check"></i></div>
                    <h2>Order Confirmed!</h2>
                    <p><?php echo htmlspecialchars($successMessage); ?></p>
                    <p>Our sales team will contact you shortly to confirm shipping details and provide payment instructions.</p>
                    <a href="categories.php" class="btn-return">Continue Shopping</a>
                </div>
            <?php else: ?>
                
                <?php if (!empty($errorMessage)): ?>
                    <div class="error-banner">
                        <i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($errorMessage); ?>
                    </div>
                <?php endif; ?>

                <div class="checkout-layout">
                    <!-- Left: Form -->
                    <div class="checkout-form-section">
                        <form method="POST" action="checkout.php?id=<?php echo $product_id; ?>&qty=<?php echo $qty; ?>" id="checkoutForm">
                            
                            <div class="checkout-card">
                                <h3><i class="fa-solid fa-truck-fast"></i> Shipping Information</h3>
                                <div class="form-group">
                                    <label>Full Delivery Address *</label>
                                    <textarea name="shipping_address" rows="3" required placeholder="Enter street address, city, country, postal code..."></textarea>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label>Contact Person</label>
                                        <input type="text" value="<?php echo htmlspecialchars($_SESSION['full_name'] ?? ''); ?>" readonly class="readonly-input">
                                    </div>
                                    <div class="form-group">
                                        <label>Email Address</label>
                                        <input type="text" value="<?php echo htmlspecialchars($_SESSION['email'] ?? ''); ?>" readonly class="readonly-input">
                                    </div>
                                </div>
                            </div>

                            <div class="checkout-card mt-20">
                                <h3><i class="fa-solid fa-credit-card"></i> Payment Method</h3>
                                <div class="payment-methods">
                                    <label class="payment-option">
                                        <input type="radio" name="payment_method" value="Bank Transfer" checked>
                                        <div class="payment-box">
                                            <i class="fa-solid fa-building-columns"></i>
                                            <span>Bank Transfer (T/T)</span>
                                        </div>
                                    </label>
                                    <label class="payment-option">
                                        <input type="radio" name="payment_method" value="Letter of Credit">
                                        <div class="payment-box">
                                            <i class="fa-solid fa-file-contract"></i>
                                            <span>Letter of Credit (L/C)</span>
                                        </div>
                                    </label>
                                </div>
                                <p class="payment-note">For B2B industrial orders, payment instructions will be provided in your commercial invoice after order confirmation.</p>
                            </div>

                        </form>
                    </div>

                    <!-- Right: Order Summary -->
                    <div class="checkout-summary-section">
                        <div class="summary-card">
                            <h3>Order Summary</h3>
                            
                            <div class="summary-product">
                                <img src="<?php echo htmlspecialchars($image_url); ?>" alt="Product">
                                <div class="summary-product-details">
                                    <h4><?php echo htmlspecialchars($product['product_name']); ?></h4>
                                    <div class="summary-qty">Qty: <?php echo $qty; ?> Set(s)</div>
                                    <div class="summary-unit-price">$<?php echo number_format($price, 2); ?> / Set</div>
                                </div>
                            </div>

                            <div class="summary-totals">
                                <div class="summary-row">
                                    <span>Subtotal</span>
                                    <span>$<?php echo number_format($subtotal, 2); ?></span>
                                </div>
                                <div class="summary-row">
                                    <span>Estimated Shipping</span>
                                    <span><?php echo $shipping > 0 ? '$' . number_format($shipping, 2) : 'TBD'; ?></span>
                                </div>
                            </div>
                            
                            <div class="summary-total-final">
                                <span>Total <span style="font-size: 13px; font-weight: normal; color: #666;">(USD)</span></span>
                                <span class="total-price">$<?php echo number_format($total, 2); ?></span>
                            </div>
                            
                            <!-- Trust Badges -->
                            <div class="checkout-trust">
                                <i class="fa-solid fa-lock"></i> SSL Secured Checkout
                            </div>

                            <button type="submit" form="checkoutForm" class="btn-checkout-submit">
                                Place Order
                            </button>
                            <p class="terms-note">By placing your order, you agree to TICO's Terms of Trade and Privacy Policy.</p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Footer -->
    <footer class="footer" style="margin-top: auto;">
        <div class="container text-center">
            <p>&copy; 2026 AL-Tarteel Investment Co. Ltd. (TICO). All rights reserved.</p>
        </div>
    </footer>

</body>
</html>
