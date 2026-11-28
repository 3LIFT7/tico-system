<?php
session_start();
header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
require_once '../config/database.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized. Please login to chat.']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$guest_name = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'User';

// Determine context (order takes priority over product)
$pid = $_GET['product_id'] ?? $_POST['product_id'] ?? '';
$pid = $pid !== '' ? (int)$pid : null;
$oid = $_GET['order_id'] ?? $_POST['order_id'] ?? '';
$oid = $oid !== '' ? (int)$oid : null;

if ($oid) {
    // Order conversations are only available for the order's owner
    $stmt = $pdo->prepare("SELECT user_id FROM orders WHERE order_id = ?");
    $stmt->execute([$oid]);
    $order_owner = $stmt->fetchColumn();
    if ($order_owner === false || (int)$order_owner !== $user_id) {
        echo json_encode(['success' => false, 'error' => 'Order not found.']);
        exit;
    }
    $pid = null;
}

// Generate Context-Aware Session ID
if ($oid) {
    $session_id = 'user_' . $user_id . '_order_' . $oid;
} else {
    $session_id = 'user_' . $user_id . ($pid ? '_product_' . $pid : '_general');
}

// Ensure session exists in DB
$stmt = $pdo->prepare("INSERT IGNORE INTO chat_sessions (session_id, user_id, guest_name) VALUES (?, ?, ?)");
$stmt->execute([$session_id, $user_id, $guest_name]);

if ($action === 'send') {
    $msg = trim($_POST['message'] ?? '');

    require_once '../includes/chat_attachment.php';
    try {
        $att = tico_handle_chat_upload($_FILES['attachment'] ?? null);
    } catch (RuntimeException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }

    if ($msg === '' && !$att) {
        echo json_encode(['success' => false, 'error' => 'Message is empty']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO chat_messages (session_id, product_id, order_id, sender_type, message, attachment_path, attachment_name, attachment_type) VALUES (?, ?, ?, 'buyer', ?, ?, ?, ?)");
        $stmt->execute([$session_id, $pid, $oid, $msg, $att['path'] ?? null, $att['name'] ?? null, $att['type'] ?? null]);

        $pdo->prepare("UPDATE chat_sessions SET last_updated = CURRENT_TIMESTAMP WHERE session_id = ?")->execute([$session_id]);

        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        error_log('[TICO Chat] Send failed: ' . $e->getMessage());
        echo json_encode(['success' => false, 'error' => 'Could not send message. Please try again.']);
    }
    exit;
}

if ($action === 'get') {
    try {
        $stmt = $pdo->prepare("SELECT message_id, sender_type, message, attachment_path, attachment_name, attachment_type, created_at FROM chat_messages WHERE session_id = ? ORDER BY created_at ASC");
        $stmt->execute([$session_id]);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'messages' => $messages]);
    } catch (PDOException $e) {
        error_log('[TICO Chat] Fetch failed: ' . $e->getMessage());
        echo json_encode(['success' => false, 'error' => 'Could not load messages. Please try again.']);
    }
    exit;
}

echo json_encode(['success' => false, 'error' => 'Invalid action']);
