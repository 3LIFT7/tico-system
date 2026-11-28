<?php
/**
 * RFQ Response API
 * Handles admin quote submissions and customer quote actions
 */
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

// Only admins can send quotes
function requireAdmin() {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
        echo json_encode(['status' => 'error', 'message' => 'Admin access required.']);
        exit;
    }
}

// Require login for all actions
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Login required.']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ═══════════════════════════════════════════════════════════════
// ADMIN: Send Quote Response
// ═══════════════════════════════════════════════════════════════
if ($action === 'send_quote' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireAdmin();

    $rfq_id = (int)($_POST['rfq_id'] ?? 0);
    $quoted_price = (float)($_POST['quoted_price'] ?? 0);
    $shipping_cost = (float)($_POST['shipping_cost'] ?? 0);
    $estimated_time = trim($_POST['estimated_time'] ?? '');
    $valid_until = $_POST['valid_until'] ?? '';
    $notes = trim($_POST['notes'] ?? '');

    if ($rfq_id <= 0 || $quoted_price <= 0 || empty($valid_until)) {
        echo json_encode(['status' => 'error', 'message' => 'Please fill all required fields.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO rfq_responses (rfq_id, admin_id, quoted_price, shipping_cost, estimated_time, valid_until, notes, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')
        ");
        $stmt->execute([$rfq_id, $_SESSION['user_id'], $quoted_price, $shipping_cost, $estimated_time, $valid_until, $notes]);

        // Update RFQ status
        $pdo->prepare("UPDATE rfqs SET status = 'Responded' WHERE rfq_id = ?")->execute([$rfq_id]);

        echo json_encode(['status' => 'success', 'message' => 'Quote sent successfully.']);
    } catch (PDOException $e) {
        error_log('[TICO RFQ API] DB error: ' . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'A database error occurred. Please try again.']);
    }
    exit;
}

// ═══════════════════════════════════════════════════════════════
// ADMIN: Update Quote Status
// ═══════════════════════════════════════════════════════════════
if ($action === 'update_quote_status' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireAdmin();

    $response_id = (int)($_POST['response_id'] ?? 0);
    $status = $_POST['status'] ?? '';

    $valid_statuses = ['Pending', 'Accepted', 'Rejected', 'Expired'];
    if ($response_id <= 0 || !in_array($status, $valid_statuses)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid request.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("UPDATE rfq_responses SET status = ? WHERE response_id = ?");
        $stmt->execute([$status, $response_id]);

        // Update RFQ status based on response
        $rfq_status = 'Closed';
        if ($status === 'Accepted') $rfq_status = 'Accepted';
        elseif ($status === 'Rejected') $rfq_status = 'Rejected';
        elseif ($status === 'Pending') $rfq_status = 'Responded';

        $pdo->prepare("UPDATE rfqs SET status = ? WHERE rfq_id = (SELECT rfq_id FROM rfq_responses WHERE response_id = ?)")
            ->execute([$rfq_status, $response_id]);

        echo json_encode(['status' => 'success', 'message' => 'Quote status updated.']);
    } catch (PDOException $e) {
        error_log('[TICO RFQ API] DB error: ' . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'A database error occurred. Please try again.']);
    }
    exit;
}

// ═══════════════════════════════════════════════════════════════
// CUSTOMER: Accept Quote
// ═══════════════════════════════════════════════════════════════
if ($action === 'accept_quote' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $response_id = (int)($_POST['response_id'] ?? 0);

    if ($response_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid quote.']);
        exit;
    }

    try {
        // Verify this quote belongs to the logged-in user
        $stmt = $pdo->prepare("
            SELECT rr.*, r.product_id, r.user_id, r.email
            FROM rfq_responses rr
            JOIN rfqs r ON rr.rfq_id = r.rfq_id
            WHERE rr.response_id = ? AND (r.user_id = ? OR r.email = ?)
        ");
        $stmt->execute([$response_id, $_SESSION['user_id'], $_SESSION['email'] ?? '']);
        $quote = $stmt->fetch();

        if (!$quote) {
            echo json_encode(['status' => 'error', 'message' => 'Quote not found.']);
            exit;
        }

        if ($quote['status'] !== 'Pending') {
            echo json_encode(['status' => 'error', 'message' => 'This quote has already been processed.']);
            exit;
        }

        // Check if quote is still valid
        if (strtotime($quote['valid_until']) < time()) {
            $pdo->prepare("UPDATE rfq_responses SET status = 'Expired' WHERE response_id = ?")
                ->execute([$response_id]);
            echo json_encode(['status' => 'error', 'message' => 'This quote has expired.']);
            exit;
        }

        // Accept the quote
        $pdo->prepare("UPDATE rfq_responses SET status = 'Accepted' WHERE response_id = ?")
            ->execute([$response_id]);
        $pdo->prepare("UPDATE rfqs SET status = 'Accepted' WHERE rfq_id = ?")
            ->execute([$quote['rfq_id']]);

        echo json_encode([
            'status' => 'success',
            'message' => 'Quote accepted! You can now proceed to purchase.',
            'product_id' => $quote['product_id'],
            'response_id' => $response_id,
            'quoted_price' => $quote['quoted_price']
        ]);
    } catch (PDOException $e) {
        error_log('[TICO RFQ API] DB error: ' . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'A database error occurred. Please try again.']);
    }
    exit;
}

// ═══════════════════════════════════════════════════════════════
// CUSTOMER: Reject Quote
// ═══════════════════════════════════════════════════════════════
if ($action === 'reject_quote' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $response_id = (int)($_POST['response_id'] ?? 0);

    if ($response_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid quote.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("
            SELECT rr.*, r.user_id, r.email
            FROM rfq_responses rr
            JOIN rfqs r ON rr.rfq_id = r.rfq_id
            WHERE rr.response_id = ? AND (r.user_id = ? OR r.email = ?)
        ");
        $stmt->execute([$response_id, $_SESSION['user_id'], $_SESSION['email'] ?? '']);
        $quote = $stmt->fetch();

        if (!$quote) {
            echo json_encode(['status' => 'error', 'message' => 'Quote not found.']);
            exit;
        }

        $pdo->prepare("UPDATE rfq_responses SET status = 'Rejected' WHERE response_id = ?")
            ->execute([$response_id]);
        $pdo->prepare("UPDATE rfqs SET status = 'Rejected' WHERE rfq_id = ?")
            ->execute([$quote['rfq_id']]);

        echo json_encode(['status' => 'success', 'message' => 'Quote rejected.']);
    } catch (PDOException $e) {
        error_log('[TICO RFQ API] DB error: ' . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'A database error occurred. Please try again.']);
    }
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Invalid action.']);
