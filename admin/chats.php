<?php

/**
 * Manage Chats
 * File: admin/chats.php
 */
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../auth.php");
    exit;
}

require_once '../config/database.php';
require_once '../includes/chat_attachment.php';

$current_page = 'chats';
$msg = '';

// Handle Reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reply') {
    $session_id = $_POST['session_id'] ?? '';
    $reply_msg  = trim($_POST['reply_message'] ?? '');

    $upload_error = '';
    try {
        $att = tico_handle_chat_upload($_FILES['attachment'] ?? null);
    } catch (RuntimeException $e) {
        $att = null;
        $upload_error = $e->getMessage();
    }

    if ($upload_error) {
        $msg = "<div class='alert alert-danger'>" . htmlspecialchars($upload_error) . "</div>";
    } elseif ($session_id && ($reply_msg !== '' || $att)) {
        $stmt = $pdo->prepare("INSERT INTO chat_messages (session_id, sender_type, message, attachment_path, attachment_name, attachment_type) VALUES (?, 'supplier', ?, ?, ?, ?)");
        if ($stmt->execute([$session_id, $reply_msg, $att['path'] ?? null, $att['name'] ?? null, $att['type'] ?? null])) {
            $pdo->prepare("UPDATE chat_sessions SET last_updated = CURRENT_TIMESTAMP WHERE session_id = ?")->execute([$session_id]);
            $msg = "<div class='alert alert-success'>Reply sent successfully!</div>";
        }
    }
}

// Deep link (e.g. from an order page): make sure the thread exists so the
// admin can start a conversation even before the customer has written.
$requested_id = $_GET['id'] ?? null;
if ($requested_id && preg_match('/^user_(\d+)_/', $requested_id, $um)) {
    $uid = (int)$um[1];
    $u = $pdo->prepare("SELECT name, full_name FROM users WHERE user_id = ?");
    $u->execute([$uid]);
    if ($urow = $u->fetch(PDO::FETCH_ASSOC)) {
        $gname = $urow['full_name'] ?: $urow['name'];
        $pdo->prepare("INSERT IGNORE INTO chat_sessions (session_id, user_id, guest_name) VALUES (?, ?, ?)")
            ->execute([$requested_id, $uid, $gname]);
    }
}

// Fetch Sessions — only those with messages, plus the one just opened by a
// deep link (so empty/abandoned threads don't clutter the list).
$stmt = $pdo->prepare("
    SELECT s.*,
           (SELECT message FROM chat_messages m WHERE m.session_id = s.session_id ORDER BY created_at DESC LIMIT 1) as last_message
    FROM chat_sessions s
    WHERE EXISTS (SELECT 1 FROM chat_messages m WHERE m.session_id = s.session_id)
       OR s.session_id = ?
    ORDER BY s.last_updated DESC
");
$stmt->execute([$requested_id]);
$sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

$active_session_id = $requested_id ?? ($sessions[0]['session_id'] ?? null);
$active_messages = [];
$active_product = null;
$active_order = null;

if ($active_session_id) {
    // Order-scoped conversation? Pull the order summary for context.
    if (preg_match('/_order_(\d+)$/', $active_session_id, $om)) {
        $stmt = $pdo->prepare("
            SELECT o.order_id, o.order_date, o.order_status, o.shipping_status, o.total_amount,
                   COUNT(oi.item_id) AS item_count,
                   MIN(p.product_name) AS first_product,
                   MIN(p.image) AS first_image
            FROM orders o
            LEFT JOIN order_items oi ON o.order_id = oi.order_id
            LEFT JOIN products p ON oi.product_id = p.product_id
            WHERE o.order_id = ?
            GROUP BY o.order_id
        ");
        $stmt->execute([(int)$om[1]]);
        $active_order = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // Fetch messages for active session
    $stmt = $pdo->prepare("
        SELECT m.*, p.product_name, p.image
        FROM chat_messages m
        LEFT JOIN products p ON m.product_id = p.product_id
        WHERE m.session_id = ?
        ORDER BY m.created_at ASC
    ");
    $stmt->execute([$active_session_id]);
    $active_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Find if any message attached a product
    foreach ($active_messages as $m) {
        if (!empty($m['product_name'])) {
            $active_product = [
                'name' => $m['product_name'],
                'image' => (strpos($m['image'], 'images/') === false) ? '../images/products/' . $m['image'] : '../' . $m['image']
            ];
            break;
        }
    }
}

include_once 'includes/header.php';
include_once 'includes/sidebar.php';
?>

<div class="row mb-3">
    <div class="col-12">
        <h3 class="mb-0">Customer Inquiries (Chat)</h3>
        <?= $msg ?>
    </div>
</div>

<div class="row flex-grow-1" style="min-height: 600px;">
    <!-- Sessions List (Left Pane) -->
    <div class="col-md-4 d-flex flex-column">
        <div class="card shadow-sm border-0 flex-grow-1">
            <div class="card-header bg-dark text-white">
                <i class="fas fa-users me-2"></i> Chat Sessions
            </div>
            <div class="list-group list-group-flush" style="overflow-y: auto; max-height: 600px;">
                <?php if (empty($sessions)): ?>
                    <div class="p-3 text-muted text-center">No active chats.</div>
                <?php endif; ?>

                <?php foreach ($sessions as $s): ?>
                    <?php 
                    $context_label = 'General Support';
                    $context_color = 'badge bg-secondary';
                    if (preg_match('/_order_(\d+)$/', $s['session_id'], $sm)) {
                        $context_label = 'Order #' . $sm[1];
                        $context_color = 'badge bg-warning text-dark';
                    } elseif (strpos($s['session_id'], '_product_') !== false) {
                        $context_label = 'Product Inquiry';
                        $context_color = 'badge bg-info text-dark';
                    }
                    ?>
                    <a href="chats.php?id=<?= urlencode($s['session_id']) ?>" class="list-group-item list-group-item-action <?= $active_session_id === $s['session_id'] ? 'active' : '' ?>">
                        <div class="d-flex w-100 justify-content-between align-items-center mb-1">
                            <strong><?= htmlspecialchars($s['guest_name'] ?? 'Guest') ?></strong>
                            <small class="text-muted" style="font-size: 11px;"><?= date('M d, H:i', strtotime($s['last_updated'])) ?></small>
                        </div>
                        <div class="mb-1"><span class="<?= $context_color ?>" style="font-size: 10px;"><?= $context_label ?></span></div>
                        <p class="mb-0 text-truncate text-muted" style="font-size:13px;">
                            <?= htmlspecialchars($s['last_message'] ?? 'No messages yet') ?>
                        </p>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Active Conversation (Right Pane) -->
    <div class="col-md-8 d-flex flex-column">
        <div class="card shadow-sm border-0 flex-grow-1 d-flex flex-column">
            <?php if ($active_session_id): ?>
                <div class="card-header bg-white border-bottom">
                    <strong>Conversation Context</strong>
                    <?php if ($active_order): ?>
                        <?php
                        $ord_img = $active_order['first_image'] ?? '';
                        if (empty($ord_img)) {
                            $ord_img = '../images/default-product.jpg';
                        } elseif (strpos($ord_img, 'images/') === false) {
                            $ord_img = '../images/products/' . $ord_img;
                        } else {
                            $ord_img = '../' . $ord_img;
                        }
                        ?>
                        <div class="d-flex align-items-center justify-content-between mt-2 p-2 border rounded bg-light">
                            <div class="d-flex align-items-center" style="min-width:0;">
                                <img src="<?= htmlspecialchars($ord_img) ?>" style="width:48px;height:48px;object-fit:cover;border-radius:6px;border:1px solid #e2e8f0;flex-shrink:0;" onerror="this.src='../images/default-product.jpg'">
                                <div class="ms-2" style="min-width:0;">
                                    <div class="text-truncate">
                                        <span class="fw-bold text-dark"><i class="fas fa-box me-1"></i> Order #<?= $active_order['order_id'] ?></span>
                                        <span class="badge bg-warning text-dark ms-1"><?= htmlspecialchars($active_order['shipping_status'] ?? 'Pending') ?></span>
                                    </div>
                                    <div class="text-dark small text-truncate" style="font-weight:600;"><?= htmlspecialchars($active_order['first_product'] ?? 'Order') ?></div>
                                    <div class="text-muted small">
                                        <?= date('M d, Y', strtotime($active_order['order_date'])) ?> ·
                                        <?= (int)$active_order['item_count'] ?> item(s) ·
                                        SDG <?= number_format($active_order['total_amount'], 2) ?>
                                    </div>
                                </div>
                            </div>
                            <a href="order_detail.php?id=<?= $active_order['order_id'] ?>" class="btn btn-sm btn-outline-primary flex-shrink-0 ms-2">View Order</a>
                        </div>
                    <?php elseif ($active_product): ?>
                        <div class="d-flex align-items-center mt-2 p-2 border rounded bg-light">
                            <img src="<?= htmlspecialchars($active_product['image']) ?>" style="width:40px;height:40px;object-fit:cover;border-radius:4px" onerror="this.src='../images/default-product.jpg'">
                            <span class="ms-2 fw-bold text-dark"><?= htmlspecialchars($active_product['name']) ?></span>
                        </div>
                    <?php else: ?>
                        <div class="text-muted small mt-1">General Inquiry</div>
                    <?php endif; ?>
                </div>

                <div class="card-body" style="overflow-y: auto; max-height: 400px; background:#f7f8fa;" id="msgView">
                    <?php foreach ($active_messages as $m): ?>
                        <?php $isSupplier = ($m['sender_type'] === 'supplier'); ?>
                        <div class="d-flex w-100 mb-3 <?= $isSupplier ? 'justify-content-end' : 'justify-content-start' ?>">
                            <div class="p-2 rounded text-break" style="max-width: 75%; font-size:14px; <?= $isSupplier ? 'background:#00a950; color:#fff;' : 'background:#fff; border:1px solid #dee2e6; color:#333;' ?>">
                                <?php if (!empty($m['message'])) echo nl2br(htmlspecialchars($m['message'])); ?>
                                <?= tico_render_attachment($m['attachment_path'] ?? null, $m['attachment_name'] ?? null, $m['attachment_type'] ?? null, '../') ?>
                                <div style="font-size:10px; text-align:right; margin-top:4px; opacity:0.8;">
                                    <?= date('M d, H:i', strtotime($m['created_at'])) ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (empty($active_messages)): ?>
                        <div class="d-flex flex-column align-items-center justify-content-center text-muted h-100 py-5">
                            <i class="fas fa-paper-plane fa-2x mb-2 text-light"></i>
                            <div class="fw-semibold">No messages yet</div>
                            <div class="small">Send the first message to start the conversation with this customer.</div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="card-footer bg-white">
                    <div id="adminAttachPreview" class="d-none align-items-center gap-2 mb-2 px-2 py-1 rounded" style="background:#fff7ef;border:1px solid #fde6c8;color:#92400e;font-size:13px;">
                        <i class="fas fa-paperclip"></i>
                        <span id="adminAttachName" class="text-truncate flex-grow-1"></span>
                        <button type="button" id="adminAttachClear" class="btn btn-sm btn-link text-danger p-0" aria-label="Remove attachment"><i class="fas fa-xmark"></i></button>
                    </div>
                    <form action="chats.php?id=<?= $active_session_id ?>" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="reply">
                        <input type="hidden" name="session_id" value="<?= htmlspecialchars($active_session_id) ?>">
                        <input type="file" id="adminChatFile" name="attachment" class="d-none" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip">
                        <div class="input-group">
                            <button class="btn btn-outline-secondary" type="button" id="adminAttachBtn" title="Attach image or file"><i class="fas fa-paperclip"></i></button>
                            <textarea name="reply_message" class="form-control" placeholder="Type your reply here..." rows="2"></textarea>
                            <button class="btn btn-primary" type="submit"><i class="fas fa-paper-plane me-2"></i>Send</button>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <div class="card-body d-flex align-items-center justify-content-center text-muted flex-column h-100">
                    <i class="fas fa-comments fa-3x mb-3 text-light"></i>
                    <h4>Select a conversation</h4>
                    <p>Click on a chat session from the left menu to view messages.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    // Attachment picker (admin reply)
    (function () {
        const btn   = document.getElementById('adminAttachBtn');
        const file  = document.getElementById('adminChatFile');
        const prev  = document.getElementById('adminAttachPreview');
        const name  = document.getElementById('adminAttachName');
        const clear = document.getElementById('adminAttachClear');
        if (!btn || !file) return;
        btn.addEventListener('click', () => file.click());
        file.addEventListener('change', () => {
            if (file.files.length) {
                name.textContent = file.files[0].name;
                prev.classList.remove('d-none');
                prev.classList.add('d-flex');
            } else {
                prev.classList.add('d-none');
                prev.classList.remove('d-flex');
            }
        });
        clear.addEventListener('click', () => {
            file.value = '';
            prev.classList.add('d-none');
            prev.classList.remove('d-flex');
        });
    })();

    // Auto-scroll chat to bottom
    const view = document.getElementById('msgView');
    if (view) view.scrollTop = view.scrollHeight;

    // Real-time polling for new messages and chat sessions
    const activeSessionId = "<?= $active_session_id ?? '' ?>";
    setInterval(() => {
        const url = activeSessionId ? 'chats.php?id=' + activeSessionId : 'chats.php';
        fetch(url)
            .then(res => res.text())
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');

                // Update messages view if active
                const newView = doc.getElementById('msgView');
                if (newView && view) {
                    if (newView.innerHTML !== view.innerHTML) {
                        const isScrolledToBottom = view.scrollHeight - view.clientHeight <= view.scrollTop + 50;
                        view.innerHTML = newView.innerHTML;
                        if (isScrolledToBottom) {
                            view.scrollTop = view.scrollHeight;
                        }
                    }
                }

                // Update sessions list (left pane)
                const newSessionList = doc.querySelector('.list-group');
                const currentSessionList = document.querySelector('.list-group');
                if (newSessionList && currentSessionList) {
                    if (newSessionList.innerHTML !== currentSessionList.innerHTML) {
                        currentSessionList.innerHTML = newSessionList.innerHTML;
                    }
                }
            })
            .catch(err => console.error("Polling error:", err));
    }, 4000);
</script>

<?php include_once 'includes/footer.php'; ?>