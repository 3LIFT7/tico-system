<?php
session_start();
require_once 'config/database.php';

header('Content-Type: application/json');

// Require login
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Login required. Please login to submit an inquiry.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
$customer_name = trim($_POST['customer_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$message = trim($_POST['message'] ?? '');
$user_id = $_SESSION['user_id'];

// Validation
if ($product_id <= 0 || empty($customer_name) || empty($email) || empty($phone)) {
    echo json_encode(['status' => 'error', 'message' => 'Please fill all required fields correctly.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid email format.']);
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO rfqs (user_id, product_id, customer_name, email, phone, quantity, message) VALUES (?, ?, ?, ?, ?, ?, ?)");
    if ($stmt->execute([$user_id, $product_id, $customer_name, $email, $phone, $quantity, $message])) {
        echo json_encode(['status' => 'success', 'message' => 'Your quotation request has been submitted successfully. Our team will contact you shortly.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to submit RFQ. Please try again later.']);
    }
} catch (PDOException $e) {
    error_log('[TICO RFQ] Submit failed: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Failed to submit RFQ. Please try again later.']);
}
