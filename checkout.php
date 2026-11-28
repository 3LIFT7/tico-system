<?php
/**
 * ============================================================
 * Checkout Page - checkout.php
 * ============================================================
 * Credit / Debit Card via Stripe Elements
 * ============================================================
 */
session_start();
include 'config/database.php';

// ── Enforce login ──────────────────────────────────────────────────────────
if (!isset($_SESSION['user_id'])) {
    header("Location: auth.php");
    exit();
}

$user_id     = $_SESSION['user_id'];
$product_id  = isset($_GET['id'])  ? (int)$_GET['id']  : 0;
$qty         = isset($_GET['qty']) ? (int)$_GET['qty'] : 1;
$response_id = isset($_GET['response_id']) ? (int)$_GET['response_id'] : 0;
if ($qty < 1) $qty = 1;

$is_cart     = isset($_GET['cart']) && $_GET['cart'] == 1 ? true : false;
$cart_items  = [];
$price       = 0.0;   // initialised here; set properly in each checkout branch below

try {
    if ($response_id > 0) {
        // Handle RFQ Quote Checkout
        $stmt = $pdo->prepare("
            SELECT rr.*, r.product_id, r.quantity as rfq_quantity, r.rfq_id,
                   p.product_name, p.image, c.category_name
            FROM rfq_responses rr
            JOIN rfqs r ON rr.rfq_id = r.rfq_id
            JOIN products p ON r.product_id = p.product_id
            JOIN categories c ON p.category_id = c.category_id
            WHERE rr.response_id = ? AND (r.user_id = ? OR r.email = ?)
        ");
        $stmt->execute([$response_id, $user_id, $_SESSION['email'] ?? '']);
        $rfq_quote = $stmt->fetch();

        if (!$rfq_quote) {
            die("Quote not found or access denied.");
        }
        if ($rfq_quote['status'] !== 'Accepted') {
            die("This quote has not been accepted.");
        }

        $product_id = $rfq_quote['product_id'];
        $qty        = $rfq_quote['rfq_quantity'];
        $product    = $rfq_quote; // Use the joined array
        $price      = (float)$rfq_quote['quoted_price'];
        $shipping   = isset($rfq_quote['shipping_cost']) ? (float)$rfq_quote['shipping_cost'] : 0.00;
        $subtotal   = $price * $qty;
        $total      = $subtotal + $shipping;

    } elseif ($is_cart) {
        if (empty($_SESSION['cart'])) {
            header("Location: cart.php");
            exit();
        }
        $subtotal = 0;
        $shipping = 0;
        
        $placeholders = str_repeat('?,', count($_SESSION['cart']) - 1) . '?';
        $product_ids = array_keys($_SESSION['cart']);
        
        $stmt = $pdo->prepare("SELECT product_id, product_name, price, shipping_price, image, category_id FROM products WHERE product_id IN ($placeholders)");
        $stmt->execute($product_ids);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($products as $p) {
            $c_qty = $_SESSION['cart'][$p['product_id']];
            $p['qty'] = $c_qty;
            $p['subtotal'] = $p['price'] * $c_qty;
            $p_shipping = (float)($p['shipping_price'] ?? 0);
            
            $subtotal += $p['subtotal'];
            $shipping += $p_shipping * $c_qty;
            $cart_items[] = $p;
        }
        $total = $subtotal + $shipping;
        $product = ['product_name' => 'Multiple Items (Cart)', 'image' => 'images/default-product.jpg'];
    } else {
        if ($product_id === 0) {
            header("Location: categories.php");
            exit();
        }

        // Handle Standard Product Checkout
        $stmt = $pdo->prepare("SELECT p.*, c.category_name
                               FROM products p
                               JOIN categories c ON p.category_id = c.category_id
                               WHERE p.product_id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();
        if (!$product) die("Product not found.");

        $price         = (float)$product['price'];
        $subtotal      = $price * $qty;
        $shipping      = (float)($product['shipping_price'] ?? 0) * $qty;
        $total         = $subtotal + $shipping;
    }
} catch (PDOException $e) {
    die("Error fetching details: " . $e->getMessage());
}

$image_url = !empty($product['image']) ? $product['image'] : 'images/default-product.jpg';
if (strpos($image_url, 'images/') === false) {
    $image_url = 'images/products/' . $image_url;
}

// Convert total to sen (MYR smallest unit) for Stripe
$total_sen = (int)round($total * 100);

// Stripe MYR maximum is RM 999,999.99 (99,999,999 sen)
// Large industrial orders must use Bank Transfer instead
$stripe_over_limit = $total_sen > 99999999;

$successMessage = '';
$errorMessage   = '';

// ── Load Stripe publishable key ────────────────────────────────────────────
require_once 'config/stripe.php';
$stripe_pk = STRIPE_PUBLISHABLE_KEY;

// ── Load Mailer ────────────────────────────────────────────────────────────
require_once 'includes/mailer.php';

// ── Handle Checkout Form Submission ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method           = $_POST['payment_method']           ?? 'Credit Card';
    $shipping_address         = $_POST['shipping_address']         ?? '';
    $stripe_payment_intent_id = $_POST['stripe_payment_intent_id'] ?? null;

    if (empty($shipping_address)) {
        $errorMessage = "Shipping address is required.";
    } elseif ($payment_method === 'Bank Transfer') {
        // ── Bank Transfer path: no Stripe verification needed ────────────
        try {
            $pdo->beginTransaction();
            $order_ids = [];
            if ($is_cart) {
                foreach ($cart_items as $item) {
                    $shipping_share = $subtotal > 0 ? ($item['subtotal'] / $subtotal) * $shipping : 0;
                    $item_total = $item['subtotal'] + $shipping_share;
                    $stmtOrder = $pdo->prepare("INSERT INTO orders (user_id, order_status, total_amount, rfq_response_id, shipping_address) VALUES (?, 'Pending', ?, ?, ?)");
                    $stmtOrder->execute([$user_id, $item_total, null, $shipping_address]);
                    $o_id = $pdo->lastInsertId();
                    $order_ids[] = $o_id;
                    $stmtItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
                    $stmtItem->execute([$o_id, $item['product_id'], $item['qty'], $item['price'], $item['subtotal']]);
                    $stmtPayment = $pdo->prepare("INSERT INTO payments (order_id, user_id, amount, payment_method, payment_status, stripe_payment_intent_id) VALUES (?, ?, ?, 'Bank Transfer', 'Pending', NULL)");
                    $stmtPayment->execute([$o_id, $user_id, $item_total]);
                }
                unset($_SESSION['cart']);
                $order_id = $order_ids[0];
            } else {
                $stmtOrder = $pdo->prepare("INSERT INTO orders (user_id, order_status, total_amount, rfq_response_id, shipping_address) VALUES (?, 'Pending', ?, ?, ?)");
                $stmtOrder->execute([$user_id, $total, $response_id > 0 ? $response_id : null, $shipping_address]);
                $order_id = $pdo->lastInsertId();
                $stmtItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price, subtotal, rfq_response_id) VALUES (?, ?, ?, ?, ?, ?)");
                $stmtItem->execute([$order_id, $product_id, $qty, $price, $subtotal, $response_id > 0 ? $response_id : null]);
                $stmtPayment = $pdo->prepare("INSERT INTO payments (order_id, user_id, amount, payment_method, payment_status, stripe_payment_intent_id) VALUES (?, ?, ?, 'Bank Transfer', 'Pending', NULL)");
                $stmtPayment->execute([$order_id, $user_id, $total]);
                if ($response_id > 0) {
                    $pdo->prepare("UPDATE rfqs SET status = 'Closed' WHERE rfq_id = ?")->execute([$rfq_quote['rfq_id']]);
                }
            }
            $pdo->commit();

            // Send receipt email
            tico_send_order_receipt($pdo, $is_cart ? $order_ids : [$order_id]);

            if ($is_cart && !empty($order_ids)) {
                header("Location: customer/order_success.php?order_ids=" . urlencode(implode(',', $order_ids)));
            } else {
                header("Location: customer/order_success.php?order_id=" . $order_id);
            }
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log('[TICO Checkout] Bank transfer order failed: ' . $e->getMessage());
            $errorMessage = "An error occurred while processing your order. Please try again or contact support.";
        }
    } elseif (empty($stripe_payment_intent_id)) {
        $errorMessage = "Payment information is missing. Please complete the payment form.";
    } else {
        // Verify the PaymentIntent with Stripe before creating the order
        $payment_verified = false;
        try {
            $pi = \Stripe\PaymentIntent::retrieve($stripe_payment_intent_id);
            if ($pi->status !== 'succeeded') {
                $errorMessage = "Payment has not been completed. Please try again.";
            } else {
                $payment_verified = true;
            }
        } catch (\Exception $e) {
            $errorMessage = "Could not verify payment. Please contact support.";
            error_log('[TICO Checkout] Stripe verify error: ' . $e->getMessage());
        }

        if ($payment_verified) try {
            $pdo->beginTransaction();

            $order_ids = [];

            if ($is_cart) {
                foreach ($cart_items as $item) {
                    // Distribute shipping proportionally to subtotal
                    $shipping_share = $subtotal > 0 ? ($item['subtotal'] / $subtotal) * $shipping : 0;
                    $item_total = $item['subtotal'] + $shipping_share;

                    $stmtOrder = $pdo->prepare("INSERT INTO orders (user_id, order_status, total_amount, rfq_response_id, shipping_address) VALUES (?, 'Pending', ?, ?, ?)");
                    $stmtOrder->execute([$user_id, $item_total, null, $shipping_address]);
                    $o_id = $pdo->lastInsertId();
                    $order_ids[] = $o_id;

                    $stmtItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
                    $stmtItem->execute([$o_id, $item['product_id'], $item['qty'], $item['price'], $item['subtotal']]);

                    $stmtPayment = $pdo->prepare("INSERT INTO payments (order_id, user_id, amount, payment_method, payment_status, stripe_payment_intent_id) VALUES (?, ?, ?, ?, 'Success', ?)");
                    $stmtPayment->execute([$o_id, $user_id, $item_total, $payment_method, $stripe_payment_intent_id]);

                    $pdo->prepare("UPDATE orders SET order_status = 'Paid' WHERE order_id = ?")->execute([$o_id]);
                }
                unset($_SESSION['cart']); // Clear cart
                $order_id = $order_ids[0]; // For redirect purposes
            } else {
                $stmtOrder = $pdo->prepare("INSERT INTO orders (user_id, order_status, total_amount, rfq_response_id, shipping_address) VALUES (?, 'Pending', ?, ?, ?)");
                $stmtOrder->execute([$user_id, $total, $response_id > 0 ? $response_id : null, $shipping_address]);
                $order_id = $pdo->lastInsertId();

                $stmtItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price, subtotal, rfq_response_id) VALUES (?, ?, ?, ?, ?, ?)");
                $stmtItem->execute([$order_id, $product_id, $qty, $price, $subtotal, $response_id > 0 ? $response_id : null]);

                $stmtPayment = $pdo->prepare("INSERT INTO payments (order_id, user_id, amount, payment_method, payment_status, stripe_payment_intent_id) VALUES (?, ?, ?, ?, 'Success', ?)");
                $stmtPayment->execute([$order_id, $user_id, $total, $payment_method, $stripe_payment_intent_id]);

                $pdo->prepare("UPDATE orders SET order_status = 'Paid' WHERE order_id = ?")->execute([$order_id]);

                if ($response_id > 0) {
                    $pdo->prepare("UPDATE rfqs SET status = 'Closed' WHERE rfq_id = ?")->execute([$rfq_quote['rfq_id']]);
                }
            }

            $pdo->commit();

            // Send receipt email
            tico_send_order_receipt($pdo, $is_cart ? $order_ids : [$order_id]);

            if ($is_cart && !empty($order_ids)) {
                $order_id_param = implode(',', $order_ids);
                header("Location: customer/order_success.php?order_ids=" . urlencode($order_id_param));
            } else {
                header("Location: customer/order_success.php?order_id=" . $order_id);
            }
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log('[TICO Checkout] Order creation failed: ' . $e->getMessage());
            $errorMessage = "An error occurred while processing your order. Please try again or contact support.";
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
    <link rel="stylesheet" href="assets/css/checkout.css?v=5">
    <link rel="stylesheet" href="assets/css/stripe_payment.css?v=5">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <?php if (!$stripe_over_limit): ?><script src="https://js.stripe.com/v3/"></script><?php endif; ?>
</head>
<body>

    <!-- Header -->
    <header class="header">
        <div class="container header-flex">
            <a href="index.php" class="logo"><span style="color: #ffffff; font-weight: 900; font-size: 2rem; letter-spacing: 2px;">T<span style="color: #f57c00;">I</span>CO</span></a>
            <div style="color:#fff;font-size:1.25rem;font-weight:600;">Secure Checkout</div>
            <a href="<?php echo $is_cart ? 'cart.php' : 'product.php?id=' . $product_id; ?>" style="color:rgba(255,255,255,0.8);text-decoration:none;">
                <i class="fa-solid fa-arrow-left"></i> Back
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
                    <p>Our sales team will contact you shortly to confirm shipping details.</p>
                    <a href="categories.php" class="btn-return">Continue Shopping</a>
                </div>
            <?php else: ?>

                <?php if (!empty($errorMessage)): ?>
                    <div class="error-banner">
                        <i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($errorMessage); ?>
                    </div>
                <?php endif; ?>

                <div class="checkout-layout">
                    <!-- ── LEFT COLUMN ─────────────────────────────── -->
                    <div class="checkout-form-section">
                        <form method="POST" action="checkout.php?<?php echo $is_cart ? 'cart=1' : 'id=' . $product_id . '&qty=' . $qty; ?><?php echo $response_id > 0 ? '&response_id=' . $response_id : ''; ?>" id="checkoutForm">

                            <!-- 1. Shipping Information -->
                            <div class="checkout-card" id="shipping-card">
                                <h3><i class="fa-solid fa-truck-fast"></i> Shipping Information</h3>

                                <!-- Hidden field PHP reads -->
                                <input type="hidden" name="shipping_address" id="shipping_address_combined">

                                <!-- ── Saved address selector (populated by JS) ── -->
                                <div id="saved-addr-section">
                                    <div id="saved-addr-list" style="display:flex;flex-direction:column;gap:10px;margin-bottom:14px;">
                                        <!-- Loaded by JS -->
                                        <div style="color:#94a3b8;font-size:0.88rem;padding:8px 0;">
                                            <i class="fa-solid fa-spinner fa-spin"></i> Loading addresses…
                                        </div>
                                    </div>
                                    <button type="button" id="use-diff-addr-btn" onclick="showManualAddr()"
                                        class="stripe-name-input" style="display:none;cursor:pointer;text-align:left;background:#f8fafc;border-style:dashed;">
                                        <i class="fa-solid fa-plus"></i> Use a different / new address
                                    </button>
                                </div>

                                <!-- ── Manual entry (shown when no saved addresses OR user clicked 'different') ── -->
                                <div id="manual-addr-section" style="display:none;">

                                    <div id="back-to-saved-wrap" style="display:none;margin-bottom:14px;">
                                        <button type="button" onclick="hideManualAddr()" style="font-size:0.82rem;color:#64748b;background:none;border:none;cursor:pointer;">
                                            <i class="fa-solid fa-arrow-left"></i> Back to saved addresses
                                        </button>
                                    </div>

                                    <!-- Company + Label row -->
                                    <div class="stripe-field-row">
                                        <div class="stripe-field-group">
                                            <label for="addr-company"><i class="fa-solid fa-building"></i> Company / Organization</label>
                                            <input type="text" id="addr-company" class="stripe-name-input addr-field" placeholder="Company name (optional)">
                                        </div>
                                        <div class="stripe-field-group">
                                            <label for="addr-building"><i class="fa-solid fa-layer-group"></i> Building, Floor & Unit</label>
                                            <input type="text" id="addr-building" class="stripe-name-input addr-field" placeholder="e.g. Block A, 5th Floor">
                                        </div>
                                    </div>
                                    <div class="stripe-field-group">
                                        <label for="addr-street"><i class="fa-solid fa-road"></i> Street Address *</label>
                                        <input type="text" id="addr-street" class="stripe-name-input addr-field"
                                            placeholder="Street name, road, district">
                                    </div>
                                    <div class="stripe-field-row">
                                        <div class="stripe-field-group">
                                            <label for="addr-city"><i class="fa-solid fa-city"></i> City *</label>
                                            <input type="text" id="addr-city" class="stripe-name-input addr-field" placeholder="City">
                                        </div>
                                        <div class="stripe-field-group">
                                            <label for="addr-state"><i class="fa-solid fa-map"></i> State / Province</label>
                                            <input type="text" id="addr-state" class="stripe-name-input addr-field" placeholder="State">
                                        </div>
                                    </div>
                                    <div class="stripe-field-group" style="max-width:220px;">
                                        <label for="addr-postal"><i class="fa-solid fa-hashtag"></i> Postal Code</label>
                                        <input type="text" id="addr-postal" class="stripe-name-input addr-field" placeholder="00000">
                                    </div>

                                    <!-- Save address checkbox -->
                                    <label style="display:flex;align-items:center;gap:8px;font-size:0.85rem;color:#475569;margin-bottom:14px;cursor:pointer;">
                                        <input type="checkbox" id="save-new-addr"> Save this address to my profile
                                    </label>
                                </div>

                                <!-- Contact Person + Email (always shown) -->
                                <div class="stripe-field-row" style="margin-top:4px;">
                                    <div class="stripe-field-group">
                                        <label for="contact-person"><i class="fa-solid fa-user"></i> Contact Person</label>
                                        <input type="text" id="contact-person" name="shipping_name"
                                            value="<?php echo htmlspecialchars($_SESSION['full_name'] ?? ''); ?>"
                                            readonly class="stripe-name-input" style="background:#fafafa;color:#666;cursor:not-allowed;">
                                    </div>
                                    <div class="stripe-field-group">
                                        <label for="contact-email"><i class="fa-solid fa-envelope"></i> Email Address</label>
                                        <input type="text" id="contact-email"
                                            value="<?php echo htmlspecialchars($_SESSION['email'] ?? ''); ?>"
                                            readonly class="stripe-name-input" style="background:#fafafa;color:#666;cursor:not-allowed;">
                                    </div>
                                </div>

                            </div>

                            <!-- 2. Payment Method -->
                            <?php if ($stripe_over_limit): ?>
                            <!-- Bank Transfer (amount exceeds Stripe limit) -->
                            <div class="checkout-card mt-20" id="card-info-section">
                                <h3><i class="fa-solid fa-building-columns"></i> Bank Transfer</h3>
                                <div style="background:#fff7ed;border:1px solid #fed7aa;border-radius:10px;padding:14px 16px;margin-bottom:18px;display:flex;gap:12px;align-items:flex-start;">
                                    <i class="fa-solid fa-circle-info" style="color:#ea580c;margin-top:2px;flex-shrink:0;"></i>
                                    <div style="font-size:0.88rem;color:#7c2d12;line-height:1.5;">
                                        <strong>Order amount exceeds the online card payment limit (SDG 999,999.99).</strong><br>
                                        Please complete payment via bank transfer. Your order will be confirmed once payment is received.
                                    </div>
                                </div>
                                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:16px;font-size:0.9rem;line-height:2;">
                                    <div style="font-weight:600;color:#1e293b;margin-bottom:8px;"><i class="fa-solid fa-landmark me-2" style="color:#0d6efd;"></i>Bank Details</div>
                                    <div><span style="color:#64748b;display:inline-block;width:140px;">Bank Name:</span> <strong>Al-Tarteel Bank</strong></div>
                                    <div><span style="color:#64748b;display:inline-block;width:140px;">Account Name:</span> <strong>TICO Industrial</strong></div>
                                    <div><span style="color:#64748b;display:inline-block;width:140px;">Account No.:</span> <strong>1234-5678-9012</strong></div>
                                    <div><span style="color:#64748b;display:inline-block;width:140px;">Reference:</span> <strong>ORDER-<?php echo htmlspecialchars($_SESSION['user_id']); ?>-<?php echo time(); ?></strong></div>
                                    <div style="margin-top:8px;font-size:0.8rem;color:#94a3b8;">Please include your reference number in the transfer description. Contact us at <strong>info@tico.com</strong> after payment.</div>
                                </div>
                                <input type="hidden" name="payment_method" value="Bank Transfer">
                                <?php if (!empty($errorMessage)): ?>
                                <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:8px;padding:10px 14px;margin-top:14px;color:#dc2626;font-size:0.88rem;">
                                    <i class="fa-solid fa-circle-exclamation me-2"></i><?php echo htmlspecialchars($errorMessage); ?>
                                </div>
                                <?php endif; ?>
                            </div>

                            <?php else: ?>
                            <!-- Card Payment via Stripe -->
                            <div class="checkout-card mt-20" id="card-info-section">
                                <h3><i class="fa-solid fa-credit-card"></i> Card Information</h3>

                                <!-- Test mode notice -->
                                <?php if (str_contains($stripe_pk ?? '', 'test') || str_contains($stripe_pk ?? '', 'YOUR')): ?>
                                <div class="stripe-test-banner">
                                    <i class="fa-solid fa-flask"></i>
                                    <span><strong>Test Mode.</strong> Use card <code>4242 4242 4242 4242</code>, any future expiry, any CVC.</span>
                                </div>
                                <?php endif; ?>

                                <!-- Accepted card logos -->
                                <div class="accepted-cards">
                                    <i class="fa-brands fa-cc-visa"       title="Visa"></i>
                                    <i class="fa-brands fa-cc-mastercard" title="Mastercard"></i>
                                    <i class="fa-brands fa-cc-amex"       title="American Express"></i>
                                    <i class="fa-brands fa-cc-discover"   title="Discover"></i>
                                    <span class="powered-by-stripe">
                                        <i class="fa-brands fa-stripe"></i> Powered by Stripe
                                    </span>
                                </div>

                                <!-- Name on Card -->
                                <div class="stripe-field-group">
                                    <label for="card-holder-name">
                                        <i class="fa-solid fa-user"></i> Name on Card
                                    </label>
                                    <input type="text" id="card-holder-name" class="stripe-name-input"
                                        placeholder="As it appears on the card"
                                        value="<?php echo htmlspecialchars($_SESSION['full_name'] ?? ''); ?>">
                                </div>

                                <!-- Card Number -->
                                <div class="stripe-field-group">
                                    <label for="stripe-card-number">
                                        <i class="fa-regular fa-credit-card"></i> Card Number
                                    </label>
                                    <div id="stripe-card-number" class="stripe-element-box"></div>
                                </div>

                                <!-- Expiry + CVC side by side -->
                                <div class="stripe-field-row">
                                    <div class="stripe-field-group">
                                        <label for="stripe-card-expiry">
                                            <i class="fa-regular fa-calendar"></i> Expiry Date
                                        </label>
                                        <div id="stripe-card-expiry" class="stripe-element-box"></div>
                                    </div>
                                    <div class="stripe-field-group">
                                        <label for="stripe-card-cvc">
                                            <i class="fa-solid fa-lock"></i> CVC
                                        </label>
                                        <div id="stripe-card-cvc" class="stripe-element-box"></div>
                                    </div>
                                </div>

                                <!-- Validation error -->
                                <div id="stripe-card-error"></div>

                                <!-- Payment confirmed success msg -->
                                <div id="stripe-success-msg"></div>
                            </div><!-- /card-info-section -->
                            <?php endif; ?>

                        </form>
                    </div><!-- /checkout-form-section -->

                    <!-- ── RIGHT COLUMN: Order Summary ─────────────── -->
                    <div class="checkout-summary-section">
                        <div class="summary-card">
                            <h3>Order Summary</h3>

                            <div class="summary-product">
                                <?php if ($is_cart): ?>
                                <div class="summary-product-details">
                                    <?php foreach ($cart_items as $c_item): ?>
                                    <div style="display:flex; justify-content:space-between; align-items: flex-start; margin-bottom: 12px; gap: 10px;">
                                        <div style="font-size:13px; color:#1e293b; line-height: 1.4;">
                                            <?php echo htmlspecialchars($c_item['product_name']); ?>
                                            <div style="color:#64748b; font-size: 12px; margin-top: 2px;">Qty: <?php echo $c_item['qty']; ?></div>
                                        </div>
                                        <div style="font-size:13px; font-weight:600; white-space: nowrap; flex-shrink: 0;">
                                            SDG <?php echo number_format($c_item['subtotal'], 2); ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php else: ?>
                                <img src="<?php echo htmlspecialchars($image_url); ?>" alt="Product">
                                <div class="summary-product-details">
                                    <h4><?php echo htmlspecialchars($product['product_name']); ?></h4>
                                    <div class="summary-qty" style="margin: 8px 0; display:flex; align-items:center; gap:10px;">
                                        <label for="checkout-qty" style="font-size:13px; color:#64748b;">Qty:</label>
                                        <?php if ($response_id > 0): ?>
                                            <div style="font-size:14px; font-weight:600; color:#1e293b;"><?php echo $qty; ?> (Locked by Quote)</div>
                                            <input type="hidden" id="checkout-qty" value="<?php echo $qty; ?>">
                                        <?php else: ?>
                                            <div class="qty-control" style="display:inline-flex; align-items:center; border:1px solid #e2e8f0; border-radius:4px; overflow:hidden;">
                                                <button type="button" onclick="changeCheckoutQty(-1)" style="border:none; background:#f8fafc; padding:4px 10px; cursor:pointer; color:#475569; border-right:1px solid #e2e8f0;">-</button>
                                                <input type="number" id="checkout-qty" value="<?php echo $qty; ?>" min="1" style="width:40px; border:none; text-align:center; padding:4px; font-size:13px; color:#1e293b;" onchange="updateCheckoutQty(this.value)">
                                                <button type="button" onclick="changeCheckoutQty(1)" style="border:none; background:#f8fafc; padding:4px 10px; cursor:pointer; color:#475569; border-left:1px solid #e2e8f0;">+</button>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="summary-unit-price">SDG <?php echo number_format($price, 2); ?> / Set</div>
                                </div>
                                <?php endif; ?>
                            </div>

                            <div class="summary-totals">
                                <div class="summary-row">
                                    <span>Subtotal</span>
                                    <span>SDG <?php echo number_format($subtotal, 2); ?></span>
                                </div>
                                <div class="summary-row">
                                    <span>Est. Shipping <span style="font-size:0.72rem;color:#94a3b8;">(SDG)</span></span>
                                    <span><?php echo $shipping > 0 ? 'SDG ' . number_format($shipping, 2) : '<span style="color:#94a3b8;font-size:0.85rem;">Contact for shipping</span>'; ?></span>
                                </div>
                            </div>

                            <div class="summary-total-final">
                                <span>Total <span class="currency-label">(SDG)</span></span>
                                <span class="total-price">SDG <?php echo number_format($total, 2); ?></span>
                            </div>

                            <!-- Security badge -->
                            <div class="stripe-secure-badge">
                                <i class="fa-solid fa-shield-halved"></i>
                                <span>SSL Secured &amp; Encrypted by Stripe</span>
                            </div>

                            <!-- Pay button -->
                            <?php if ($stripe_over_limit): ?>
                            <button type="submit" form="checkoutForm" id="bank-transfer-btn" style="width:100%;padding:14px;background:#ea580c;color:#fff;border:none;border-radius:10px;font-size:1rem;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;">
                                <i class="fa-solid fa-building-columns"></i>
                                Place Order &mdash; SDG <?php echo number_format($total, 2); ?>
                            </button>
                            <?php else: ?>
                            <button type="button" id="stripe-pay-btn">
                                <span class="stripe-spinner"></span>
                                <span class="btn-text">
                                    <i class="fa-solid fa-lock"></i>
                                    Pay Now &mdash; SDG <?php echo number_format($total, 2); ?>
                                </span>
                            </button>
                            <?php endif; ?>

                            <p class="terms-note">
                                By placing your order you agree to TICO's
                                <a href="#">Terms of Trade</a> and <a href="#">Privacy Policy</a>.
                            </p>
                        </div>
                    </div>
                </div><!-- /checkout-layout -->

            <?php endif; ?>
        </div>
    </div>

    <!-- Slim, distraction-free checkout footer -->
    <footer class="footer" style="margin-top:auto;">
        <div class="container text-center" style="padding: 18px 0;">
            <p style="margin-bottom: 6px; font-size: 13px;">
                <i class="fa-solid fa-lock" style="color:#059669;"></i> Secure checkout &middot;
                Need help? <a href="contact.php" style="color: var(--primary-color, #f57c00); text-decoration: none; font-weight: 600;">Contact us</a> or
                <a href="mailto:support@tico-system.com" style="color: var(--primary-color, #f57c00); text-decoration: none; font-weight: 600;">support@tico-system.com</a>
            </p>
            <p style="font-size: 12.5px; opacity: 0.8;">&copy; 2026 TICO (AL-Tarteel Investment Co. Ltd.). All rights reserved.</p>
        </div>
    </footer>

    <!-- Stripe config (safe to expose in browser) -->
    <?php if (!$stripe_over_limit): ?>
    <script>
        window.TICO_STRIPE_PK  = '<?php echo htmlspecialchars(STRIPE_PUBLISHABLE_KEY); ?>';
        window.TICO_TOTAL_SEN  = <?php echo $total_sen; ?>;
        window.TICO_ORDER_TYPE = 'direct';
        window.TICO_ORDER_REF  = 'PRODUCT-<?php echo $product_id; ?>';
    </script>

    <script src="assets/js/stripe_checkout.js?v=6"></script>
    <?php endif; ?>

    <!-- Address selector + builder for checkout -->
    <script>
    (function () {
        var selectedAddrId = null;  // null = manual entry
        var savedAddresses  = [];

        // ── Load saved addresses from API ────────────────────────────────
        fetch('api/addresses.php?action=list')
            .then(function(r) { return r.json(); })
            .then(function(d) {
                if (d.status === 'success') {
                    savedAddresses = d.addresses;
                    renderAddrSelector(d.addresses);
                } else {
                    showManualAddr();
                }
            })
            .catch(function() { showManualAddr(); });

        // ── Render saved address radio cards ─────────────────────────────
        function renderAddrSelector(addresses) {
            var list = document.getElementById('saved-addr-list');
            var btn  = document.getElementById('use-diff-addr-btn');

            if (!addresses.length) {
                // No saved addresses — go straight to manual
                list.innerHTML = '';
                showManualAddr();
                return;
            }

            list.innerHTML = addresses.map(function(a, i) {
                var lines   = [a.company, a.building, a.street, a.city, a.state, a.postal_code].filter(Boolean);
                var checked = a.is_default == 1;
                return '<label class="co-addr-card' + (checked ? ' selected' : '') + '" for="rad-' + a.address_id + '">' +
                    '<input type="radio" id="rad-' + a.address_id + '" name="_addr_radio" value="' + a.address_id + '"' + (checked ? ' checked' : '') + '>' +
                    '<div class="co-addr-icon"><i class="fas fa-map-marker-alt"></i></div>' +
                    '<div class="co-addr-body">' +
                        '<span class="co-addr-label">' + escH(a.label) + (a.is_default == 1 ? ' <span class="co-default-badge">Default</span>' : '') + '</span>' +
                        '<span class="co-addr-text">' + escH(lines.join(', ')) + '</span>' +
                    '</div>' +
                '</label>';
            }).join('');

            // Set default selection
            var def = addresses.find(function(a) { return a.is_default == 1; }) || addresses[0];
            if (def) selectAddr(def);

            // Wire up change events
            list.querySelectorAll('input[type=radio]').forEach(function(r) {
                r.addEventListener('change', function() {
                    list.querySelectorAll('.co-addr-card').forEach(function(c) { c.classList.remove('selected'); });
                    r.closest('.co-addr-card').classList.add('selected');
                    var addr = savedAddresses.find(function(a) { return a.address_id == r.value; });
                    if (addr) selectAddr(addr);
                });
            });

            btn.style.display = 'block';
        }

        function selectAddr(addr) {
            selectedAddrId = addr.address_id;
            var lines = [addr.company, addr.building, addr.street, addr.city, addr.state, addr.postal_code].filter(Boolean);
            document.getElementById('shipping_address_combined').value = lines.join(', ');
        }

        // ── Manual entry mode ─────────────────────────────────────────────
        window.showManualAddr = function() {
            var list = document.getElementById('saved-addr-list');
            if (list) list.style.display = 'none';
            document.getElementById('manual-addr-section').style.display = 'block';
            document.getElementById('use-diff-addr-btn').style.display   = 'none';
            if (savedAddresses.length) {
                document.getElementById('back-to-saved-wrap').style.display = 'block';
            }
            selectedAddrId = null;
            document.getElementById('shipping_address_combined').value = '';
        };

        window.hideManualAddr = function() {
            var list = document.getElementById('saved-addr-list');
            if (list) list.style.display = 'flex';
            document.getElementById('manual-addr-section').style.display = 'none';
            document.getElementById('back-to-saved-wrap').style.display  = 'none';
            document.getElementById('use-diff-addr-btn').style.display   = 'block';
            // Re-select the checked radio
            var checked = document.querySelector('input[name=_addr_radio]:checked');
            if (checked) {
                var addr = savedAddresses.find(function(a) { return a.address_id == checked.value; });
                if (addr) selectAddr(addr);
            }
        };

        // ── Before submit: build combined address or validate manual ──────
        var form = document.getElementById('checkoutForm');
        
        function updateCombinedManual() {
            if (selectedAddrId) return;
            var company  = (document.getElementById('addr-company')  || {}).value || '';
            var building = (document.getElementById('addr-building') || {}).value || '';
            var street   = (document.getElementById('addr-street')   || {}).value || '';
            var city     = (document.getElementById('addr-city')     || {}).value || '';
            var state    = (document.getElementById('addr-state')    || {}).value || '';
            var postal   = (document.getElementById('addr-postal')   || {}).value || '';
            var parts = [company, building, street, city, state, postal].filter(Boolean);
            document.getElementById('shipping_address_combined').value = parts.join(', ');
        }

        // Update on every change
        document.querySelectorAll('.addr-field').forEach(function(el) {
            el.addEventListener('input', updateCombinedManual);
        });

        updateCombinedManual();

        if (form) {
            form.addEventListener('submit', function(e) {
                // Optionally save address
                if (document.getElementById('save-new-addr') && document.getElementById('save-new-addr').checked) {
                    var company  = (document.getElementById('addr-company')  || {}).value || '';
                    var building = (document.getElementById('addr-building') || {}).value || '';
                    var street   = (document.getElementById('addr-street')   || {}).value || '';
                    var city     = (document.getElementById('addr-city')     || {}).value || '';
                    var state    = (document.getElementById('addr-state')    || {}).value || '';
                    var postal   = (document.getElementById('addr-postal')   || {}).value || '';
                    
                    fetch('api/addresses.php?action=add', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify({
                            label: 'Delivery', company: company, building: building,
                            street: street, city: city, state: state, postal_code: postal, country: '',
                        }),
                    }).catch(function() {});
                }
            }, true); // capture phase so it runs before Stripe handler
        }

        function escH(str) {
            return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
        }
    })();

    // ── Quantity Selector Logic ──────────────────────────────────────
    function changeCheckoutQty(delta) {
        var input = document.getElementById('checkout-qty');
        var val = parseInt(input.value) || 1;
        val += delta;
        if (val >= 1) {
            input.value = val;
            updateCheckoutQty(val);
        }
    }

    function updateCheckoutQty(val) {
        val = parseInt(val) || 1;
        if (val < 1) val = 1;
        // Reload page to update totals and Stripe intent config
        window.location.href = 'checkout.php?id=<?php echo $product_id; ?>&qty=' + val;
    }
    </script>

</body>
</html>
