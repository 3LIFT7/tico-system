<?php
/**
 * User Detail
 * File: admin/user_detail.php
 *
 * Shows a comprehensive profile for a single user: account info, activity
 * stats, last activity ("last seen" proxy), recent orders and a combined
 * activity timeline. There is no login tracking in the schema, so "last
 * activity" is derived from the most recent action the user performed.
 */
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../auth.php");
    exit;
}

require_once '../config/database.php';

$current_page = 'users';

$user_id = (int)($_GET['id'] ?? 0);
if ($user_id <= 0) {
    header("Location: users.php");
    exit;
}

// ─── Fetch user ──────────────────────────────────────────────
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    if (!$user) {
        header("Location: users.php");
        exit;
    }

    // Order stats
    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) AS total_orders,
            COALESCE(SUM(CASE WHEN order_status <> 'Cancelled' THEN total_amount ELSE 0 END), 0) AS total_value,
            SUM(order_status = 'Cancelled') AS cancelled_orders,
            SUM(shipping_status = 'Delivered') AS delivered_orders,
            MAX(order_date) AS last_order_date
        FROM orders WHERE user_id = ?
    ");
    $stmt->execute([$user_id]);
    $order_stats = $stmt->fetch();

    // Successful payments total
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) AS total_paid, COUNT(*) AS pay_count
                           FROM payments WHERE user_id = ? AND payment_status = 'Success'");
    $stmt->execute([$user_id]);
    $pay_stats = $stmt->fetch();

    // RFQ stats
    $stmt = $pdo->prepare("SELECT COUNT(*) AS total_rfqs, SUM(status = 'Pending') AS pending_rfqs, MAX(submitted_at) AS last_rfq
                           FROM rfqs WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $rfq_stats = $stmt->fetch();

    // Service requests
    $stmt = $pdo->prepare("SELECT COUNT(*) AS total_sr, MAX(created_at) AS last_sr FROM service_requests WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $sr_stats = $stmt->fetch();

    // Reviews
    $stmt = $pdo->prepare("SELECT COUNT(*) AS total_reviews, AVG(rating) AS avg_rating, MAX(created_at) AS last_review
                           FROM product_reviews WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $review_stats = $stmt->fetch();

    // Refund requests
    $stmt = $pdo->prepare("SELECT COUNT(*) AS total_refunds, MAX(requested_at) AS last_refund FROM refund_requests WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $refund_stats = $stmt->fetch();

    // Chat sessions
    $stmt = $pdo->prepare("SELECT COUNT(*) AS total_chats, MAX(last_updated) AS last_chat FROM chat_sessions WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $chat_stats = $stmt->fetch();

    // Saved addresses
    $stmt = $pdo->prepare("SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC");
    $stmt->execute([$user_id]);
    $addresses = $stmt->fetchAll();

    // Recent orders
    $stmt = $pdo->prepare("SELECT order_id, order_date, total_amount, order_status, shipping_status
                           FROM orders WHERE user_id = ? ORDER BY order_date DESC LIMIT 6");
    $stmt->execute([$user_id]);
    $recent_orders = $stmt->fetchAll();

    // Combined activity timeline (most recent 12 events)
    $timeline = [];
    foreach ($recent_orders as $o) {
        $timeline[] = ['ts' => $o['order_date'], 'icon' => 'fa-box', 'color' => '#0369a1',
            'text' => "Placed order #{$o['order_id']} — SDG " . number_format($o['total_amount'], 2)];
    }
    $stmt = $pdo->prepare("SELECT rfq_id, submitted_at, status FROM rfqs WHERE user_id = ? ORDER BY submitted_at DESC LIMIT 6");
    $stmt->execute([$user_id]);
    foreach ($stmt->fetchAll() as $r) {
        $timeline[] = ['ts' => $r['submitted_at'], 'icon' => 'fa-file-invoice-dollar', 'color' => '#7c3aed',
            'text' => "Submitted RFQ #{$r['rfq_id']} ({$r['status']})"];
    }
    $stmt = $pdo->prepare("SELECT request_id, created_at, service_type FROM service_requests WHERE user_id = ? ORDER BY created_at DESC LIMIT 6");
    $stmt->execute([$user_id]);
    foreach ($stmt->fetchAll() as $s) {
        $timeline[] = ['ts' => $s['created_at'], 'icon' => 'fa-screwdriver-wrench', 'color' => '#ea580c',
            'text' => "Requested service: " . htmlspecialchars($s['service_type'] ?: 'General')];
    }
    $stmt = $pdo->prepare("SELECT pr.created_at, pr.rating, p.product_name
                           FROM product_reviews pr LEFT JOIN products p ON pr.product_id = p.product_id
                           WHERE pr.user_id = ? ORDER BY pr.created_at DESC LIMIT 6");
    $stmt->execute([$user_id]);
    foreach ($stmt->fetchAll() as $rv) {
        $timeline[] = ['ts' => $rv['created_at'], 'icon' => 'fa-star', 'color' => '#ca8a04',
            'text' => "Reviewed " . htmlspecialchars($rv['product_name'] ?: 'a product') . " ({$rv['rating']}★)"];
    }
    // Sort timeline newest first
    usort($timeline, fn($a, $b) => strtotime($b['ts']) - strtotime($a['ts']));
    $timeline = array_slice($timeline, 0, 12);
} catch (PDOException $e) {
    die("Query error: " . htmlspecialchars($e->getMessage()));
}

// ─── Derive "last activity" (last seen proxy) ────────────────
$activity_dates = array_filter([
    $order_stats['last_order_date'] ?? null,
    $rfq_stats['last_rfq'] ?? null,
    $sr_stats['last_sr'] ?? null,
    $review_stats['last_review'] ?? null,
    $refund_stats['last_refund'] ?? null,
    $chat_stats['last_chat'] ?? null,
]);
$last_activity = $activity_dates ? max(array_map('strtotime', $activity_dates)) : null;

function tico_time_ago(?int $ts): string {
    if (!$ts) return 'Never';
    $diff = time() - $ts;
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hr ago';
    if ($diff < 2592000) return floor($diff / 86400) . ' day(s) ago';
    return date('M j, Y', $ts);
}

$full_name  = $user['full_name'] ?: $user['name'];
$phone      = $user['phone'] ?: ($user['phone_number'] ?? '');
$is_admin   = ($user['role'] === 'Admin');
$is_verified = !empty($user['is_verified']);

include_once 'includes/header.php';
include_once 'includes/sidebar.php';
?>

<style>
.ud-label { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.6px; color: #94a3b8; font-weight: 600; margin-bottom: 4px; }
.ud-value { font-size: 0.92rem; color: #1e293b; line-height: 1.5; word-break: break-word; }
.ud-avatar { width: 64px; height: 64px; border-radius: 50%; background: var(--accent-soft, #ffedd5); color: var(--accent-strong, #f57c00); display:flex; align-items:center; justify-content:center; font-weight:700; font-size:1.4rem; overflow:hidden; }
.ud-avatar img { width:100%; height:100%; object-fit:cover; }
.ud-stat { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:16px; height:100%; }
.ud-stat .num { font-size:1.5rem; font-weight:700; color:#1e293b; line-height:1; }
.ud-stat .cap { font-size:0.78rem; color:#64748b; margin-top:6px; text-transform:uppercase; letter-spacing:0.4px; }
.ud-stat .ic { width:34px; height:34px; border-radius:9px; display:flex; align-items:center; justify-content:center; font-size:0.9rem; margin-bottom:10px; }
.ud-timeline { list-style:none; margin:0; padding:0; }
.ud-timeline li { display:flex; gap:12px; padding:10px 0; border-bottom:1px solid #f1f5f9; }
.ud-timeline li:last-child { border-bottom:none; }
.ud-tl-ic { width:30px; height:30px; min-width:30px; border-radius:50%; display:flex; align-items:center; justify-content:center; color:#fff; font-size:0.75rem; }
.ud-tl-text { font-size:0.88rem; color:#1e293b; }
.ud-tl-time { font-size:0.75rem; color:#94a3b8; }
</style>

<div class="col-12 mb-3">
    <a href="users.php" class="text-decoration-none" style="color:#64748b; font-weight:500; font-size:0.9rem;">
        <i class="fas fa-chevron-left me-1"></i> Back to users
    </a>
</div>

<!-- Header card -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body d-flex align-items-center gap-3 flex-wrap">
                <div class="ud-avatar">
                    <?php if (!empty($user['profile_image'])): ?>
                        <img src="../<?= htmlspecialchars(ltrim($user['profile_image'], '/')) ?>" alt="" onerror="this.style.display='none';this.parentNode.textContent='<?= strtoupper(substr($user['name'],0,2)) ?>';">
                    <?php else: ?>
                        <?= strtoupper(substr($user['name'], 0, 2)) ?>
                    <?php endif; ?>
                </div>
                <div class="flex-grow-1">
                    <h3 class="mb-1"><?= htmlspecialchars($full_name) ?>
                        <?php if ($user['user_id'] === $_SESSION['user_id']): ?><span class="badge bg-primary ms-1">You</span><?php endif; ?>
                    </h3>
                    <div style="color:#64748b; font-size:0.9rem;">
                        <i class="fas fa-envelope me-1"></i><?= htmlspecialchars($user['email']) ?>
                        <span class="mx-2">·</span>
                        <span class="badge <?= $is_admin ? 'bg-danger' : 'bg-secondary' ?>"><?= htmlspecialchars($user['role']) ?></span>
                        <?php if ($is_verified): ?>
                            <span class="badge bg-success ms-1"><i class="fas fa-check me-1"></i>Verified</span>
                        <?php else: ?>
                            <span class="badge bg-warning text-dark ms-1">Unverified</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="text-end">
                    <div class="ud-label">Last activity</div>
                    <div class="ud-value" style="font-weight:700; font-size:1.05rem;" title="<?= $last_activity ? date('D, d M Y H:i', $last_activity) : '' ?>">
                        <?= tico_time_ago($last_activity) ?>
                    </div>
                    <div style="font-size:0.72rem; color:#94a3b8;">derived from latest action</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Stat tiles -->
<div class="row g-3 mb-1">
    <div class="col-6 col-md-3">
        <div class="ud-stat">
            <div class="ic" style="background:#d1fae5; color:#059669;"><i class="fas fa-sack-dollar"></i></div>
            <div class="num">SDG <?= number_format($pay_stats['total_paid'], 0) ?></div>
            <div class="cap">Total Paid</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="ud-stat">
            <div class="ic" style="background:#ede9fe; color:#7c3aed;"><i class="fas fa-file-invoice-dollar"></i></div>
            <div class="num"><?= (int)$rfq_stats['total_rfqs'] ?></div>
            <div class="cap">RFQs <?= (int)$rfq_stats['pending_rfqs'] ? '(' . (int)$rfq_stats['pending_rfqs'] . ' pending)' : '' ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="ud-stat">
            <div class="ic" style="background:#fef9c3; color:#ca8a04;"><i class="fas fa-star"></i></div>
            <div class="num"><?= (int)$review_stats['total_reviews'] ?><?= $review_stats['avg_rating'] ? ' · ' . number_format($review_stats['avg_rating'], 1) . '★' : '' ?></div>
            <div class="cap">Reviews</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="ud-stat">
            <div class="ic" style="background:#dbeafe; color:#1e40af;"><i class="fas fa-truck"></i></div>
            <div class="num"><?= (int)$order_stats['delivered_orders'] ?></div>
            <div class="cap">Delivered Orders</div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Left: account + addresses -->
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><h5><i class="fas fa-id-card me-2" style="color:var(--accent-strong,#f57c00);"></i>Account information</h5></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-6"><div class="ud-label">User ID</div><div class="ud-value">#<?= (int)$user['user_id'] ?></div></div>
                    <div class="col-6"><div class="ud-label">Display name</div><div class="ud-value"><?= htmlspecialchars($user['name']) ?></div></div>
                    <div class="col-6"><div class="ud-label">Phone</div><div class="ud-value"><?= htmlspecialchars($phone ?: '—') ?></div></div>
                    <div class="col-6"><div class="ud-label">Joined</div><div class="ud-value"><?= date('M j, Y', strtotime($user['created_at'])) ?></div></div>
                    <div class="col-12"><div class="ud-label">Profile address</div><div class="ud-value"><?= nl2br(htmlspecialchars($user['address'] ?: '—')) ?></div></div>
                    <div class="col-6"><div class="ud-label">Email verified</div><div class="ud-value"><?= $is_verified ? 'Yes' : 'No' ?></div></div>
                    <div class="col-6"><div class="ud-label">Last order</div><div class="ud-value"><?= $order_stats['last_order_date'] ? date('M j, Y', strtotime($order_stats['last_order_date'])) : '—' ?></div></div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h5><i class="fas fa-location-dot me-2" style="color:var(--accent-strong,#f57c00);"></i>Saved addresses (<?= count($addresses) ?>)</h5></div>
            <div class="card-body">
                <?php if (empty($addresses)): ?>
                    <div class="text-muted">No saved addresses.</div>
                <?php else: foreach ($addresses as $a): ?>
                    <div class="mb-3 pb-3" style="border-bottom:1px solid #f1f5f9;">
                        <div style="font-weight:600; color:#1e293b;">
                            <?= htmlspecialchars($a['label'] ?: 'Address') ?>
                            <?php if (!empty($a['is_default'])): ?><span class="badge bg-success ms-1">Default</span><?php endif; ?>
                        </div>
                        <div class="ud-value" style="color:#64748b;">
                            <?= htmlspecialchars(implode(', ', array_filter([$a['company'], $a['building'], $a['street'], $a['city'], $a['state'], $a['postal_code'], $a['country']]))) ?>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>

    <!-- Right: recent orders + activity timeline -->
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><h5><i class="fas fa-receipt me-2" style="color:var(--accent-strong,#f57c00);"></i>Recent orders</h5></div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th>Order</th><th>Date</th><th>Status</th><th class="text-end">Amount</th></tr></thead>
                        <tbody>
                            <?php foreach ($recent_orders as $o): ?>
                                <tr>
                                    <td><a href="order_detail.php?id=<?= (int)$o['order_id'] ?>" class="text-decoration-none" style="color:var(--accent-strong,#f57c00); font-weight:600;">#<?= (int)$o['order_id'] ?></a></td>
                                    <td style="color:#64748b;"><?= date('M j, Y', strtotime($o['order_date'])) ?></td>
                                    <td><span class="badge <?= $o['shipping_status']==='Delivered'?'bg-success':($o['shipping_status']==='Cancelled'||$o['order_status']==='Cancelled'?'bg-danger':'bg-secondary') ?>"><?= htmlspecialchars($o['shipping_status'] ?: $o['order_status']) ?></span></td>
                                    <td class="text-end"><strong>SDG <?= number_format($o['total_amount'], 2) ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($recent_orders)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-4">No orders yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h5><i class="fas fa-clock-rotate-left me-2" style="color:var(--accent-strong,#f57c00);"></i>Activity timeline</h5></div>
            <div class="card-body">
                <?php if (empty($timeline)): ?>
                    <div class="text-muted">No recorded activity for this user.</div>
                <?php else: ?>
                    <ul class="ud-timeline">
                        <?php foreach ($timeline as $ev): ?>
                            <li>
                                <div class="ud-tl-ic" style="background:<?= $ev['color'] ?>;"><i class="fas <?= $ev['icon'] ?>"></i></div>
                                <div>
                                    <div class="ud-tl-text"><?= $ev['text'] ?></div>
                                    <div class="ud-tl-time"><?= date('M j, Y · H:i', strtotime($ev['ts'])) ?> (<?= tico_time_ago(strtotime($ev['ts'])) ?>)</div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>
