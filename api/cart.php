<?php
session_start();
header('Content-Type: application/json');

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$action = isset($_GET['action']) ? $_GET['action'] : '';

// Helper function to get cart count
function getCartCount() {
    $count = 0;
    foreach ($_SESSION['cart'] as $qty) {
        $count += $qty;
    }
    return $count;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Determine action from POST data or GET parameter
    $postAction = isset($_POST['action']) ? $_POST['action'] : $action;

    // Enforce login
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'Please log in to use the cart.', 'code' => 'auth_required']);
        exit;
    }

    if ($postAction === 'add') {
        $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
        $qty = isset($_POST['qty']) ? (int)$_POST['qty'] : 1;

        if ($product_id > 0 && $qty > 0) {
            if (isset($_SESSION['cart'][$product_id])) {
                $_SESSION['cart'][$product_id] += $qty;
            } else {
                $_SESSION['cart'][$product_id] = $qty;
            }
            echo json_encode(['status' => 'success', 'message' => 'Product added to cart', 'cart_count' => getCartCount()]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Invalid product or quantity']);
        }
        exit;
    }

    if ($postAction === 'update') {
        $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
        $qty = isset($_POST['qty']) ? (int)$_POST['qty'] : 1;

        if ($product_id > 0) {
            if ($qty > 0) {
                $_SESSION['cart'][$product_id] = $qty;
            } else {
                unset($_SESSION['cart'][$product_id]);
            }
            echo json_encode(['status' => 'success', 'message' => 'Cart updated', 'cart_count' => getCartCount()]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Invalid product']);
        }
        exit;
    }

    if ($postAction === 'remove') {
        $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;

        if ($product_id > 0 && isset($_SESSION['cart'][$product_id])) {
            unset($_SESSION['cart'][$product_id]);
            echo json_encode(['status' => 'success', 'message' => 'Product removed from cart', 'cart_count' => getCartCount()]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Product not found in cart']);
        }
        exit;
    }
}

if ($action === 'count') {
    echo json_encode(['status' => 'success', 'cart_count' => getCartCount()]);
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
