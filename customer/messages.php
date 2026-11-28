<?php

/**
 * My Messages — dedicated conversation inbox
 * File: customer/messages.php
 *
 * Compiles every conversation the customer has had with TICO into one
 * place (Alibaba / Shopee style): one thread per order, per product
 * inquiry, plus general support. Deep links:
 *   messages.php?order=123    → opens (or starts) the thread for Order #123
 *   messages.php?product=45   → opens (or starts) the product inquiry thread
 *   messages.php?id=user_x_…  → opens an existing session
 */
session_start();
require_once '../config/database.php';
require_once '../includes/chat_attachment.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth.php");
    exit();
}

$user_id    = (int)$_SESSION['user_id'];
$guest_name = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'User';

$active_session_id = null;

// Deep link: start/open an order conversation
if (isset($_GET['order'])) {
    $oid = (int)$_GET['order'];
    $stmt = $pdo->prepare("SELECT order_id FROM orders WHERE order_id = ? AND user_id = ?");
    $stmt->execute([$oid, $user_id]);
    if ($stmt->fetch()) {
        $active_session_id = 'user_' . $user_id . '_order_' . $oid;
        $pdo->prepare("INSERT IGNORE INTO chat_sessions (session_id, user_id, guest_name) VALUES (?, ?, ?)")
            ->execute([$active_session_id, $user_id, $guest_name]);
    }
}

// Deep link: start/open a product inquiry conversation
if (!$active_session_id && isset($_GET['product'])) {
    $pid = (int)$_GET['product'];
    $stmt = $pdo->prepare("SELECT product_id FROM products WHERE product_id = ?");
    $stmt->execute([$pid]);
    if ($stmt->fetch()) {
        $active_session_id = 'user_' . $user_id . '_product_' . $pid;
        $pdo->prepare("INSERT IGNORE INTO chat_sessions (session_id, user_id, guest_name) VALUES (?, ?, ?)")
            ->execute([$active_session_id, $user_id, $guest_name]);
    }
}

// Fetch this user's conversations — only those that actually have messages.
// The conversation just opened via a deep link ($active_session_id) is kept
// even when empty, so the user can send their first message in it.
$stmt = $pdo->prepare("
    SELECT s.session_id, s.last_updated,
           (SELECT m.message FROM chat_messages m WHERE m.session_id = s.session_id ORDER BY m.created_at DESC, m.message_id DESC LIMIT 1) AS last_message,
           (SELECT m.sender_type FROM chat_messages m WHERE m.session_id = s.session_id ORDER BY m.created_at DESC, m.message_id DESC LIMIT 1) AS last_sender
    FROM chat_sessions s
    WHERE s.user_id = ?
      AND (
            EXISTS (SELECT 1 FROM chat_messages m WHERE m.session_id = s.session_id)
            OR s.session_id = ?
          )
    ORDER BY s.last_updated DESC
");
$stmt->execute([$user_id, $active_session_id]);
$sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Enrich each session with its context (order / product / general)
function tico_resolve_image($img, $prefix = '../') {
    if (empty($img)) return $prefix . 'images/default-product.jpg';
    return (strpos($img, 'images/') === false) ? $prefix . 'images/products/' . $img : $prefix . $img;
}

$conversations = [];
foreach ($sessions as $s) {
    $c = [
        'session_id'   => $s['session_id'],
        'last_updated' => $s['last_updated'],
        'last_message' => $s['last_message'],
        'last_sender'  => $s['last_sender'],
        'type'         => 'general',
        'title'        => 'General Support',
        'subtitle'     => 'TICO Customer Service',
        'image'        => null,
        'order'        => null,
        'product_id'   => null,
        'order_id'     => null,
    ];

    if (preg_match('/_order_(\d+)$/', $s['session_id'], $m)) {
        $oid = (int)$m[1];
        $stmt = $pdo->prepare("
            SELECT o.order_id, o.order_date, o.order_status, o.shipping_status, o.total_amount,
                   COUNT(oi.item_id) AS item_count,
                   MIN(p.product_name) AS first_product,
                   MIN(p.image) AS first_image
            FROM orders o
            LEFT JOIN order_items oi ON o.order_id = oi.order_id
            LEFT JOIN products p ON oi.product_id = p.product_id
            WHERE o.order_id = ? AND o.user_id = ?
            GROUP BY o.order_id
        ");
        $stmt->execute([$oid, $user_id]);
        if ($ord = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $c['type']     = 'order';
            $c['order_id'] = $oid;
            $c['title']    = 'Order #' . $oid;
            $c['subtitle'] = ((int)$ord['item_count'] > 1)
                ? $ord['first_product'] . ' +' . ((int)$ord['item_count'] - 1) . ' more'
                : ($ord['first_product'] ?? 'Order');
            $c['image']    = tico_resolve_image($ord['first_image']);
            $c['order']    = $ord;
        }
    } elseif (preg_match('/_product_(\d+)$/', $s['session_id'], $m)) {
        $pid = (int)$m[1];
        $stmt = $pdo->prepare("SELECT product_id, product_name, image FROM products WHERE product_id = ?");
        $stmt->execute([$pid]);
        if ($prod = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $c['type']       = 'product';
            $c['product_id'] = $pid;
            $c['title']      = $prod['product_name'];
            $c['subtitle']   = 'Product Inquiry';
            $c['image']      = tico_resolve_image($prod['image']);
        }
    }

    $conversations[$s['session_id']] = $c;
}

// Pick the active conversation
if (!$active_session_id && isset($_GET['id']) && isset($conversations[$_GET['id']])) {
    $active_session_id = $_GET['id'];
}
if ($active_session_id && !isset($conversations[$active_session_id])) {
    // Session was just created by a deep link and has no messages yet — build its entry
    $stmt = $pdo->prepare("SELECT session_id, last_updated FROM chat_sessions WHERE session_id = ? AND user_id = ?");
    $stmt->execute([$active_session_id, $user_id]);
    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        // Re-run enrichment by faking a sessions row
        $sessions = [['session_id' => $row['session_id'], 'last_updated' => $row['last_updated'], 'last_message' => null, 'last_sender' => null]];
        // (handled below by redirect-free re-render: simplest is to reload the list)
        header("Location: messages.php?id=" . urlencode($active_session_id));
        exit();
    }
    $active_session_id = null;
}
if (!$active_session_id && !empty($conversations)) {
    $active_session_id = array_key_first($conversations);
}

$active = $active_session_id ? ($conversations[$active_session_id] ?? null) : null;

// Fetch messages for the active conversation
$active_messages = [];
if ($active) {
    $stmt = $pdo->prepare("SELECT message_id, sender_type, message, attachment_path, attachment_name, attachment_type, created_at FROM chat_messages WHERE session_id = ? ORDER BY created_at ASC, message_id ASC");
    $stmt->execute([$active_session_id]);
    $active_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$page_title  = 'My Messages — TICO';
$path_prefix = '../';
include_once '../includes/header.php';
?>

<style>
    .messages-container {
        max-width: 1200px;
        margin: 32px auto;
        padding: 0 24px;
        width: 100%;
        /* body is display:flex (sticky footer), so this is a flex item;
           min-width:0 stops it growing to its widest child and overflowing */
        min-width: 0;
        box-sizing: border-box;
    }
    .messages-page-title {
        font-size: 1.8rem;
        font-weight: 700;
        color: #111827;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .messages-page-title i { color: #f57c00; }

    .msgs-shell {
        display: flex;
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        box-shadow: 0 1px 4px rgba(0,0,0,0.06), 0 4px 16px rgba(0,0,0,0.04);
        overflow: hidden;
        height: 640px;
    }

    /* ── Left pane: conversation list ─────────────────────── */
    .convo-pane {
        width: 340px;
        min-width: 280px;
        border-right: 1px solid #e5e7eb;
        display: flex;
        flex-direction: column;
        background: #fafafa;
    }
    .convo-tools {
        padding: 12px;
        border-bottom: 1px solid #e5e7eb;
        display: flex;
        gap: 8px;
        background: #fff;
        min-width: 0;
    }
    .convo-search {
        flex: 1;
        min-width: 0;
        display: flex;
        align-items: center;
        gap: 8px;
        background: #f3f4f6;
        border-radius: 8px;
        padding: 7px 10px;
    }
    .convo-search i { color: #9ca3af; font-size: 13px; }
    .convo-search input {
        border: none;
        background: transparent;
        outline: none;
        width: 100%;
        min-width: 0;
        font-size: 13.5px;
        font-family: inherit;
    }
    .convo-filter {
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        background: #fff;
        font-size: 13px;
        padding: 0 8px;
        color: #374151;
        outline: none;
        font-family: inherit;
    }
    .convo-list { overflow-y: auto; flex: 1; }
    .convo-item {
        display: flex;
        gap: 12px;
        padding: 12px 14px;
        border-bottom: 1px solid #f0f0f0;
        text-decoration: none;
        background: #fff;
        transition: background 0.15s;
    }
    .convo-item:hover { background: #fff7ef; }
    .convo-item.active { background: #fff1e0; border-left: 3px solid #f57c00; padding-left: 11px; }
    .convo-thumb {
        width: 46px; height: 46px;
        border-radius: 8px;
        object-fit: cover;
        border: 1px solid #e5e7eb;
        flex-shrink: 0;
    }
    .convo-thumb-icon {
        width: 46px; height: 46px;
        border-radius: 8px;
        background: #fef3c7;
        color: #f57c00;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
    }
    .convo-meta { flex: 1; min-width: 0; }
    .convo-top { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
    .convo-title {
        font-weight: 700;
        font-size: 14px;
        color: #1f2937;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .convo-time { font-size: 11px; color: #9ca3af; flex-shrink: 0; }
    .convo-badge {
        display: inline-block;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        padding: 2px 7px;
        border-radius: 10px;
        margin: 3px 0;
    }
    .convo-badge.order   { background: #fef3c7; color: #92400e; }
    .convo-badge.product { background: #dbeafe; color: #1e40af; }
    .convo-badge.general { background: #e5e7eb; color: #374151; }
    .convo-preview {
        font-size: 12.5px;
        color: #6b7280;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        margin-top: 2px;
    }

    /* ── Right pane: thread ───────────────────────────────── */
    .thread-pane { flex: 1; display: flex; flex-direction: column; min-width: 0; }
    .thread-header {
        padding: 14px 18px;
        border-bottom: 1px solid #e5e7eb;
        background: #fff;
    }
    .thread-header-title { font-weight: 700; font-size: 15.5px; color: #111827; }
    .thread-header-sub { font-size: 12.5px; color: #6b7280; margin-top: 2px; }

    .order-context-card {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-top: 10px;
        padding: 10px 12px;
        border: 1px solid #fde6c8;
        background: #fff8f0;
        border-radius: 10px;
    }
    .order-context-card img {
        width: 48px; height: 48px;
        border-radius: 8px;
        object-fit: cover;
        border: 1px solid #e5e7eb;
    }
    .occ-info { flex: 1; min-width: 0; }
    .occ-line1 { font-weight: 700; font-size: 13.5px; color: #1f2937; }
    .occ-line2 { font-size: 12px; color: #6b7280; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .occ-actions { display: flex; gap: 8px; flex-shrink: 0; }
    .occ-actions a {
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        padding: 5px 10px;
        border-radius: 6px;
        border: 1.5px solid #f57c00;
        color: #f57c00;
        background: #fff;
        transition: all 0.15s;
    }
    .occ-actions a:hover { background: #f57c00; color: #fff; }
    .occ-status {
        display: inline-block;
        font-size: 10.5px;
        font-weight: 700;
        text-transform: uppercase;
        padding: 2px 8px;
        border-radius: 10px;
        margin-left: 6px;
        background: #fef3c7; color: #92400e;
    }
    .occ-status.delivered { background: #d1fae5; color: #065f46; }
    .occ-status.shipped, .occ-status.processing { background: #dbeafe; color: #1e40af; }
    .occ-status.cancelled { background: #fee2e2; color: #991b1b; }

    .thread-body {
        flex: 1;
        overflow-y: auto;
        padding: 18px;
        background: #f7f8fa;
    }
    .msg-row { display: flex; margin-bottom: 12px; }
    .msg-row.mine { justify-content: flex-end; }
    .msg-bubble {
        max-width: 72%;
        padding: 9px 13px;
        border-radius: 14px;
        font-size: 14px;
        line-height: 1.5;
        color: #1f2937;
        background: #fff;
        border: 1px solid #e5e7eb;
        border-bottom-left-radius: 4px;
        word-break: break-word;
    }
    .msg-row.mine .msg-bubble {
        background: #f57c00;
        color: #fff;
        border: none;
        border-bottom-left-radius: 14px;
        border-bottom-right-radius: 4px;
    }
    .msg-time { font-size: 10px; opacity: 0.7; margin-top: 4px; text-align: right; }

    .thread-input {
        padding: 12px 16px;
        border-top: 1px solid #e5e7eb;
        background: #fff;
        display: flex;
        gap: 10px;
    }
    .thread-input textarea {
        flex: 1;
        resize: none;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        padding: 10px 12px;
        font-size: 14px;
        font-family: inherit;
        outline: none;
        height: 44px;
    }
    .thread-input textarea:focus { border-color: #f57c00; }
    .btn-thread-send {
        background: #f57c00;
        color: #fff;
        border: none;
        border-radius: 10px;
        padding: 0 20px;
        font-weight: 700;
        font-size: 14px;
        cursor: pointer;
        font-family: inherit;
        transition: background 0.15s;
    }
    .btn-thread-send:hover { background: #e06f00; }
    .btn-thread-attach {
        background: #f3f4f6;
        color: #6b7280;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        width: 44px;
        height: 44px;
        flex-shrink: 0;
        cursor: pointer;
        font-size: 16px;
        transition: all 0.15s;
    }
    .btn-thread-attach:hover { background: #fff1e0; color: #f57c00; border-color: #f57c00; }
    .thread-attach-preview[hidden] { display: none; }
    .thread-attach-preview {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0 16px;
        padding: 8px 12px;
        background: #fff7ef;
        border: 1px solid #fde6c8;
        border-radius: 8px;
        font-size: 13px;
        color: #92400e;
    }
    .thread-attach-preview span { flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .thread-attach-preview button {
        background: none; border: none; color: #92400e; cursor: pointer; font-size: 14px; padding: 2px 4px;
    }
    .thread-attach-preview button:hover { color: #b91c1c; }

    .thread-empty, .convo-empty {
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        color: #9ca3af;
        text-align: center;
        padding: 32px 20px;
    }
    .thread-empty i, .convo-empty i { font-size: 3rem; color: #d1d5db; margin-bottom: 14px; }
    .thread-empty h3 { color: #374151; font-size: 1.15rem; margin-bottom: 6px; }

    @media (max-width: 768px) {
        .msgs-shell { flex-direction: column; height: auto; }
        .convo-pane { width: 100%; border-right: none; border-bottom: 1px solid #e5e7eb; }
        .convo-list { max-height: 240px; }
        .thread-pane { min-height: 480px; }
    }
</style>

<div class="messages-container">
    <div style="margin-bottom: 16px;">
        <a href="../profile.php?tab=activity" style="color: #6b7280; text-decoration: none; font-size: 0.9rem; font-weight: 600;">
            <i class="fa-solid fa-arrow-left"></i> Back to Profile
        </a>
    </div>

    <h1 class="messages-page-title"><i class="fas fa-comments"></i> My Messages</h1>

    <div class="msgs-shell">
        <!-- Conversation list -->
        <div class="convo-pane">
            <div class="convo-tools">
                <div class="convo-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="convoSearch" placeholder="Search conversations">
                </div>
                <select class="convo-filter" id="convoFilter">
                    <option value="all">All</option>
                    <option value="order">Orders</option>
                    <option value="product">Products</option>
                    <option value="general">General</option>
                </select>
            </div>
            <div class="convo-list" id="convoList">
                <?php if (empty($conversations)): ?>
                    <div class="convo-empty">
                        <i class="fa-regular fa-comment-dots"></i>
                        <p>No conversations yet</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($conversations as $c): ?>
                        <a href="messages.php?id=<?php echo urlencode($c['session_id']); ?>"
                           class="convo-item <?php echo $c['session_id'] === $active_session_id ? 'active' : ''; ?>"
                           data-type="<?php echo $c['type']; ?>"
                           data-search="<?php echo htmlspecialchars(strtolower($c['title'] . ' ' . $c['subtitle'])); ?>">
                            <?php if ($c['image']): ?>
                                <img class="convo-thumb" src="<?php echo htmlspecialchars($c['image']); ?>" alt="" onerror="this.src='../images/default-product.jpg'">
                            <?php else: ?>
                                <div class="convo-thumb-icon"><i class="fa-solid fa-headset"></i></div>
                            <?php endif; ?>
                            <div class="convo-meta">
                                <div class="convo-top">
                                    <span class="convo-title"><?php echo htmlspecialchars($c['title']); ?></span>
                                    <span class="convo-time"><?php echo date('M d', strtotime($c['last_updated'])); ?></span>
                                </div>
                                <span class="convo-badge <?php echo $c['type']; ?>">
                                    <?php echo $c['type'] === 'order' ? 'Order' : ($c['type'] === 'product' ? 'Product Inquiry' : 'General Support'); ?>
                                </span>
                                <div class="convo-preview">
                                    <?php
                                    if ($c['last_message'] !== null) {
                                        echo ($c['last_sender'] === 'buyer' ? 'You: ' : '') . htmlspecialchars($c['last_message']);
                                    } else {
                                        echo 'No messages yet — say hello!';
                                    }
                                    ?>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Active thread -->
        <div class="thread-pane">
            <?php if ($active): ?>
                <div class="thread-header">
                    <div class="thread-header-title"><?php echo htmlspecialchars($active['title']); ?></div>
                    <div class="thread-header-sub"><?php echo htmlspecialchars($active['subtitle']); ?></div>

                    <?php if ($active['type'] === 'order' && $active['order']): ?>
                        <?php $ord = $active['order']; $ss = strtolower($ord['shipping_status'] ?? 'pending'); ?>
                        <div class="order-context-card">
                            <img src="<?php echo htmlspecialchars($active['image']); ?>" alt="" onerror="this.src='../images/default-product.jpg'">
                            <div class="occ-info">
                                <div class="occ-line1">
                                    Order #<?php echo $ord['order_id']; ?>
                                    <span class="occ-status <?php echo htmlspecialchars($ss); ?>"><?php echo htmlspecialchars($ord['shipping_status'] ?? 'Pending'); ?></span>
                                </div>
                                <div class="occ-line2">
                                    <?php echo date('M j, Y', strtotime($ord['order_date'])); ?> ·
                                    <?php echo (int)$ord['item_count']; ?> item<?php echo (int)$ord['item_count'] > 1 ? 's' : ''; ?> ·
                                    <strong style="color:#059669;">SDG <?php echo number_format($ord['total_amount'], 2); ?></strong>
                                </div>
                            </div>
                            <div class="occ-actions">
                                <a href="track_order.php?order_id=<?php echo $ord['order_id']; ?>"><i class="fa-solid fa-truck-fast"></i> Track</a>
                                <a href="receipt.php?order_id=<?php echo $ord['order_id']; ?>" target="_blank"><i class="fa-solid fa-file-invoice"></i> Receipt</a>
                            </div>
                        </div>
                    <?php elseif ($active['type'] === 'product' && $active['product_id']): ?>
                        <div class="order-context-card">
                            <img src="<?php echo htmlspecialchars($active['image']); ?>" alt="" onerror="this.src='../images/default-product.jpg'">
                            <div class="occ-info">
                                <div class="occ-line1"><?php echo htmlspecialchars($active['title']); ?></div>
                                <div class="occ-line2">Product inquiry</div>
                            </div>
                            <div class="occ-actions">
                                <a href="../product.php?id=<?php echo (int)$active['product_id']; ?>"><i class="fa-solid fa-eye"></i> View Product</a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="thread-body" id="threadBody">
                    <!-- Messages rendered by JS (initial set server-side for no-JS fallback) -->
                    <?php foreach ($active_messages as $m): ?>
                        <div class="msg-row <?php echo $m['sender_type'] === 'buyer' ? 'mine' : ''; ?>">
                            <div class="msg-bubble">
                                <?php if (!empty($m['message'])) echo nl2br(htmlspecialchars($m['message'])); ?>
                                <?php echo tico_render_attachment($m['attachment_path'] ?? null, $m['attachment_name'] ?? null, $m['attachment_type'] ?? null, '../'); ?>
                                <div class="msg-time"><?php echo date('M d, H:i', strtotime($m['created_at'])); ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (empty($active_messages)): ?>
                        <div class="thread-empty" id="threadEmptyHint">
                            <i class="fa-regular fa-paper-plane"></i>
                            <h3>Start the conversation</h3>
                            <p>Send a message about <?php echo htmlspecialchars($active['title']); ?> — our team will reply here.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="thread-attach-preview" id="threadAttachPreview" hidden>
                    <i class="fa-solid fa-paperclip"></i>
                    <span id="threadAttachName"></span>
                    <button type="button" id="threadAttachClear" aria-label="Remove attachment"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <form class="thread-input" id="threadForm">
                    <input type="file" id="threadFile" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip" hidden>
                    <button type="button" class="btn-thread-attach" id="threadAttachBtn" title="Attach image or file" aria-label="Attach image or file"><i class="fa-solid fa-paperclip"></i></button>
                    <textarea id="threadMsg" placeholder="Type your message here…"></textarea>
                    <button type="submit" class="btn-thread-send"><i class="fa-solid fa-paper-plane"></i> Send</button>
                </form>
            <?php else: ?>
                <div class="thread-empty">
                    <i class="fa-regular fa-comments"></i>
                    <h3>Welcome to TICO Messages</h3>
                    <p>All your order, product, and support conversations live here.<br>
                       Select one on the left, or start a chat from <a href="my_orders.php" style="color:#f57c00;font-weight:600;">My Orders</a>.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($active): ?>
<script>
    const API = '../api/chat_api.php';
    const ctxOrderId   = <?php echo $active['order_id'] ? (int)$active['order_id'] : 'null'; ?>;
    const ctxProductId = <?php echo $active['product_id'] ? (int)$active['product_id'] : 'null'; ?>;

    const threadBody = document.getElementById('threadBody');
    threadBody.scrollTop = threadBody.scrollHeight;

    function ctxQuery() {
        if (ctxOrderId)   return 'order_id=' + ctxOrderId;
        if (ctxProductId) return 'product_id=' + ctxProductId;
        return '';
    }

    function escapeHtml(str) {
        const d = document.createElement('div');
        d.textContent = str;
        return d.innerHTML;
    }

    function renderAttachment(m) {
        if (!m.attachment_path) return '';
        const url = '../' + m.attachment_path;
        const u = escapeHtml(url);
        const n = escapeHtml(m.attachment_name || 'attachment');
        if (m.attachment_type === 'image') {
            return `<a href="${u}" target="_blank" rel="noopener"><img src="${u}" alt="${n}" style="max-width:230px;max-height:230px;border-radius:10px;display:block;margin-top:6px;cursor:pointer;"></a>`;
        }
        return `<a href="${u}" target="_blank" rel="noopener" download style="display:inline-flex;align-items:center;gap:7px;margin-top:6px;padding:8px 12px;background:rgba(0,0,0,0.06);border-radius:8px;color:inherit;text-decoration:none;font-size:13px;font-weight:600;max-width:230px;"><i class="fa-solid fa-paperclip"></i> <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${n}</span></a>`;
    }

    function renderThread(messages) {
        if (!messages.length) return; // keep the "start the conversation" hint
        let html = '';
        messages.forEach(m => {
            const mine = m.sender_type === 'buyer';
            const t = new Date(m.created_at.replace(' ', 'T'));
            const time = t.toLocaleString([], { month: 'short', day: '2-digit', hour: '2-digit', minute: '2-digit' });
            const text = m.message ? escapeHtml(m.message).replace(/\n/g, '<br>') : '';
            html += `
                <div class="msg-row ${mine ? 'mine' : ''}">
                    <div class="msg-bubble">${text}${renderAttachment(m)}
                        <div class="msg-time">${time}</div>
                    </div>
                </div>`;
        });
        const atBottom = threadBody.scrollHeight - threadBody.clientHeight <= threadBody.scrollTop + 50;
        threadBody.innerHTML = html;
        if (atBottom) threadBody.scrollTop = threadBody.scrollHeight;
    }

    let pollTimer = null;
    function poll() {
        fetch(`${API}?action=get&${ctxQuery()}&_t=${Date.now()}`)
            .then(r => r.json())
            .then(res => { if (res.success && res.messages) renderThread(res.messages); })
            .catch(console.error)
            .finally(() => {
                clearTimeout(pollTimer);
                pollTimer = setTimeout(poll, 3000);
            });
    }
    poll();

    // ── Attachment picker ──
    const fileInput    = document.getElementById('threadFile');
    const attachBtn    = document.getElementById('threadAttachBtn');
    const attachPrev   = document.getElementById('threadAttachPreview');
    const attachName   = document.getElementById('threadAttachName');
    const attachClear  = document.getElementById('threadAttachClear');

    attachBtn.addEventListener('click', () => fileInput.click());
    fileInput.addEventListener('change', () => {
        if (fileInput.files.length) {
            attachName.textContent = fileInput.files[0].name;
            attachPrev.hidden = false;
        } else {
            attachPrev.hidden = true;
        }
    });
    attachClear.addEventListener('click', () => {
        fileInput.value = '';
        attachPrev.hidden = true;
    });

    document.getElementById('threadForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const input = document.getElementById('threadMsg');
        const msg = input.value.trim();
        const file = fileInput.files[0] || null;
        if (!msg && !file) return; // nothing to send

        const fd = new FormData();
        fd.append('action', 'send');
        fd.append('message', msg);
        if (ctxOrderId)   fd.append('order_id', ctxOrderId);
        if (ctxProductId) fd.append('product_id', ctxProductId);
        if (file)         fd.append('attachment', file);

        input.value = '';
        fileInput.value = '';
        attachPrev.hidden = true;

        fetch(API, { method: 'POST', body: fd })
            .then(r => r.json())
            .then(res => {
                if (!res.success) alert(res.error || 'Could not send.');
                poll();
            })
            .catch(console.error);
    });

    // Enter sends, Shift+Enter adds a newline
    document.getElementById('threadMsg').addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            document.getElementById('threadForm').dispatchEvent(new Event('submit'));
        }
    });
</script>
<?php endif; ?>

<script>
    // Client-side search + type filter for the conversation list
    const searchBox = document.getElementById('convoSearch');
    const typeFilter = document.getElementById('convoFilter');
    function applyConvoFilter() {
        const q = (searchBox.value || '').toLowerCase().trim();
        const t = typeFilter.value;
        document.querySelectorAll('.convo-item').forEach(item => {
            const matchesText = !q || item.dataset.search.includes(q);
            const matchesType = t === 'all' || item.dataset.type === t;
            item.style.display = (matchesText && matchesType) ? 'flex' : 'none';
        });
    }
    if (searchBox) {
        searchBox.addEventListener('input', applyConvoFilter);
        typeFilter.addEventListener('change', applyConvoFilter);
    }
</script>

</body>
</html>
