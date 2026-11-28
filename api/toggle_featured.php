<?php
/**
 * Toggle product featured status
 * File: api/toggle_featured.php
 * POST/GET ?id=X  →  flips is_featured 0↔1 for product X
 */
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

// Admin only
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'Admin') {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Forbidden.']);
    exit;
}

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if (!$id) {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => 'Missing product id.']);
    exit;
}

// Flip the flag
$pdo->prepare("UPDATE products SET is_featured = IF(is_featured = 1, 0, 1) WHERE product_id = ?")
    ->execute([$id]);

// Read new value back
$stmt = $pdo->prepare("SELECT is_featured FROM products WHERE product_id = ?");
$stmt->execute([$id]);
$row = $stmt->fetch();

echo json_encode([
    'status'      => 'success',
    'is_featured' => (int)($row['is_featured'] ?? 0),
]);
