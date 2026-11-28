<?php
session_start();
require_once 'config/database.php';

// Enforce login
if (!isset($_SESSION['user_id'])) {
    header("Location: auth.php?redirect=cart.php");
    exit();
}

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$cart_items = [];
$subtotal = 0;
$total_shipping = 0;

if (!empty($_SESSION['cart'])) {
    $placeholders = str_repeat('?,', count($_SESSION['cart']) - 1) . '?';
    $product_ids = array_keys($_SESSION['cart']);
    
    try {
        $stmt = $pdo->prepare("SELECT product_id, product_name, price, shipping_price, image, category_id FROM products WHERE product_id IN ($placeholders)");
        $stmt->execute($product_ids);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($products as $product) {
            $qty = $_SESSION['cart'][$product['product_id']];
            $product['qty'] = $qty;
            $product['subtotal'] = $product['price'] * $qty;
            
            $shipping_cost = (float)($product['shipping_price'] ?? 0); 
            
            $subtotal += $product['subtotal'];
            $total_shipping += $shipping_cost * $qty;
            
            $cart_items[] = $product;
        }
    } catch (PDOException $e) {
        // Handle error
    }
}

$total = $subtotal + $total_shipping;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart | TICO System</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="assets/css/cart.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>

    <!-- Header -->
    <header class="header">
        <div class="container header-flex">
            <a href="index.php" class="logo"><span style="color: #ffffff; font-weight: 900; font-size: 2rem; letter-spacing: 2px;">T<span style="color: #f57c00;">I</span>CO</span></a>
            <div style="color:#fff;font-size:1.25rem;font-weight:600;">Shopping Cart</div>
            <a href="categories.php" style="color:rgba(255,255,255,0.8);text-decoration:none;">
                Continue Shopping <i class="fa-solid fa-arrow-right"></i>
            </a>
        </div>
    </header>

    <div class="cart-wrapper">
        <div class="container">
            <?php if (empty($cart_items)): ?>
                <div class="cart-card empty-cart">
                    <i class="fa-solid fa-cart-arrow-down"></i>
                    <h2>Your cart is empty</h2>
                    <p>Looks like you haven't added any products to your cart yet.</p>
                    <a href="categories.php" class="btn-continue">Start Shopping</a>
                </div>
            <?php else: ?>
                <div class="cart-layout">
                    <!-- Left: Items List -->
                    <div class="cart-items-section">
                        <div class="cart-card">
                            <h3>Cart Items (<?php echo count($cart_items); ?>)</h3>
                            
                            <?php foreach ($cart_items as $item): 
                                $image_url = !empty($item['image']) ? $item['image'] : 'images/default-product.jpg';
                                if (strpos($image_url, 'images/') === false) {
                                    $image_url = 'images/products/' . $image_url;
                                }
                            ?>
                            <div class="cart-item" data-id="<?php echo $item['product_id']; ?>">
                                <div class="cart-item-img">
                                    <img src="<?php echo htmlspecialchars($image_url); ?>" alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                                </div>
                                <div class="cart-item-details">
                                    <a href="product.php?id=<?php echo $item['product_id']; ?>" class="cart-item-title"><?php echo htmlspecialchars($item['product_name']); ?></a>
                                    <div class="cart-item-price">SDG <?php echo number_format($item['price'], 2); ?></div>
                                    
                                    <div class="cart-item-actions">
                                        <div class="qty-control">
                                            <button type="button" onclick="updateQty(<?php echo $item['product_id']; ?>, -1)">-</button>
                                            <input type="number" id="qty-<?php echo $item['product_id']; ?>" value="<?php echo $item['qty']; ?>" min="1" readonly>
                                            <button type="button" onclick="updateQty(<?php echo $item['product_id']; ?>, 1)">+</button>
                                        </div>
                                        <button class="btn-remove" onclick="removeItem(<?php echo $item['product_id']; ?>)">
                                            <i class="fa-solid fa-trash-can"></i> Remove
                                        </button>
                                    </div>
                                </div>
                                <div style="font-weight: 700; color: #1e293b; font-size: 1.1rem; padding-top: 10px;">
                                    SDG <?php echo number_format($item['subtotal'], 2); ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Right: Order Summary -->
                    <div class="cart-summary-section">
                        <div class="cart-card">
                            <h3>Order Summary</h3>
                            <div class="cart-summary-row">
                                <span>Subtotal</span>
                                <span>SDG <?php echo number_format($subtotal, 2); ?></span>
                            </div>
                            <div class="cart-summary-row">
                                <span>Estimated Shipping</span>
                                <?php if ($total_shipping > 0): ?>
                                    <span>SDG <?php echo number_format($total_shipping, 2); ?></span>
                                <?php else: ?>
                                    <span style="font-size: 0.85rem; color: #94a3b8;">Calculated at checkout</span>
                                <?php endif; ?>
                            </div>
                            <div class="cart-summary-total">
                                <span>Total</span>
                                <span>SDG <?php echo number_format($total, 2); ?></span>
                            </div>
                            <a href="checkout.php?cart=1" class="btn-checkout">
                                Checkout
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    function updateQty(productId, delta) {
        const input = document.getElementById('qty-' + productId);
        let qty = parseInt(input.value) + delta;
        if (qty < 1) qty = 1;
        
        fetch('api/cart.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `action=update&product_id=${productId}&qty=${qty}`
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                window.location.reload();
            } else {
                alert(data.message);
            }
        });
    }

    function removeItem(productId) {
        // Prevent default submission if it was part of a form, though here it's just a button click.
        fetch('api/cart.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `action=remove&product_id=${productId}`
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                window.location.reload();
            }
        });
    }
    </script>
