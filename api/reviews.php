<?php
/**
 * Reviews API
 * Handles fetching, eligibility checking, submitting, and deleting reviews
 */
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

// Handle actions
try {
    switch ($action) {
        case 'list':
            $product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
            if ($product_id <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid product ID']);
                exit;
            }

            $stmt = $pdo->prepare("
                SELECT r.*, u.name as user_name 
                FROM product_reviews r
                JOIN users u ON r.user_id = u.user_id
                WHERE r.product_id = ?
                ORDER BY r.created_at DESC
            ");
            $stmt->execute([$product_id]);
            $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Calculate aggregate
            $total_reviews = count($reviews);
            $average_rating = 0;
            $rating_counts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];

            if ($total_reviews > 0) {
                $sum = 0;
                foreach ($reviews as $rev) {
                    $rating = (int)$rev['rating'];
                    $sum += $rating;
                    if (isset($rating_counts[$rating])) {
                        $rating_counts[$rating]++;
                    }
                }
                $average_rating = round($sum / $total_reviews, 1);
            }

            echo json_encode([
                'status' => 'success',
                'reviews' => $reviews,
                'aggregate' => [
                    'average' => $average_rating,
                    'total' => $total_reviews,
                    'distribution' => $rating_counts
                ]
            ]);
            break;

        case 'check_eligibility':
            // Check if user is logged in
            if (!isset($_SESSION['user_id'])) {
                echo json_encode(['status' => 'error', 'eligible' => false, 'message' => 'Not logged in']);
                exit;
            }
            
            $user_id = $_SESSION['user_id'];
            $product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;

            if ($product_id <= 0) {
                echo json_encode(['status' => 'error', 'eligible' => false, 'message' => 'Invalid product ID']);
                exit;
            }

            // 1. Check if user already reviewed
            $stmt = $pdo->prepare("SELECT review_id FROM product_reviews WHERE product_id = ? AND user_id = ? LIMIT 1");
            $stmt->execute([$product_id, $user_id]);
            if ($stmt->fetch()) {
                echo json_encode(['status' => 'success', 'eligible' => false, 'reason' => 'already_reviewed']);
                exit;
            }

            // 2. Check for delivered order
            $stmt = $pdo->prepare("
                SELECT o.order_id 
                FROM orders o
                JOIN order_items oi ON o.order_id = oi.order_id
                WHERE o.user_id = ? AND oi.product_id = ? AND o.shipping_status = 'Delivered'
                LIMIT 1
            ");
            $stmt->execute([$user_id, $product_id]);
            $order = $stmt->fetch();

            if ($order) {
                echo json_encode([
                    'status' => 'success', 
                    'eligible' => true, 
                    'order_id' => $order['order_id']
                ]);
            } else {
                echo json_encode(['status' => 'success', 'eligible' => false, 'reason' => 'no_delivered_order']);
            }
            break;

        case 'submit':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                echo json_encode(['status' => 'error', 'message' => 'Invalid method']);
                exit;
            }

            if (!isset($_SESSION['user_id'])) {
                echo json_encode(['status' => 'error', 'message' => 'Must be logged in to submit a review']);
                exit;
            }

            $user_id = $_SESSION['user_id'];
            $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
            $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
            $review_title = trim($_POST['review_title'] ?? '');
            $review_text = trim($_POST['review_text'] ?? '');

            if ($product_id <= 0 || $rating < 1 || $rating > 5) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid input']);
                exit;
            }

            // Verify eligibility again
            // 1. Not already reviewed
            $stmt = $pdo->prepare("SELECT review_id FROM product_reviews WHERE product_id = ? AND user_id = ? LIMIT 1");
            $stmt->execute([$product_id, $user_id]);
            if ($stmt->fetch()) {
                echo json_encode(['status' => 'error', 'message' => 'You have already reviewed this product.']);
                exit;
            }

            // 2. Delivered order
            $stmt = $pdo->prepare("
                SELECT o.order_id 
                FROM orders o
                JOIN order_items oi ON o.order_id = oi.order_id
                WHERE o.user_id = ? AND oi.product_id = ? AND o.shipping_status = 'Delivered'
                LIMIT 1
            ");
            $stmt->execute([$user_id, $product_id]);
            $order = $stmt->fetch();

            if (!$order) {
                echo json_encode(['status' => 'error', 'message' => 'You must purchase and receive this product before reviewing.']);
                exit;
            }

            // Insert review
            $stmt = $pdo->prepare("
                INSERT INTO product_reviews (product_id, user_id, order_id, rating, review_title, review_text)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            if ($stmt->execute([$product_id, $user_id, $order['order_id'], $rating, $review_title, $review_text])) {
                echo json_encode(['status' => 'success', 'message' => 'Review submitted successfully!']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Failed to submit review']);
            }
            break;

        case 'delete':
            // Admin only
            if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
                echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
                exit;
            }

            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                echo json_encode(['status' => 'error', 'message' => 'Invalid method']);
                exit;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $review_id = isset($input['review_id']) ? (int)$input['review_id'] : 0;

            if ($review_id <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid review ID']);
                exit;
            }

            $stmt = $pdo->prepare("DELETE FROM product_reviews WHERE review_id = ?");
            if ($stmt->execute([$review_id])) {
                echo json_encode(['status' => 'success', 'message' => 'Review deleted successfully']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Failed to delete review']);
            }
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
            break;
    }
} catch (PDOException $e) {
    error_log('[TICO Reviews] DB error: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'A database error occurred. Please try again.']);
}
