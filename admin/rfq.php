<?php

/**
 * Manage RFQs (Request For Quotation)
 * File: admin/rfq.php
 *
 * View customer RFQ submissions and send quote responses
 */
session_start();

// Require admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../auth.php");
    exit;
}

require_once '../config/database.php';

$current_page = 'rfq';
$msg = '';

require_once '../includes/mailer.php';

// Handle RFQ Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rfq_id']) && isset($_POST['status'])) {
    $id = (int)$_POST['rfq_id'];
    $new_status = $_POST['status'];

    $valid_statuses = ['Pending', 'Responded', 'Accepted', 'Rejected', 'Closed'];
    if (in_array($new_status, $valid_statuses)) {
        // Load the RFQ first so we only email the customer on a real change.
        $stmt = $pdo->prepare("SELECT r.*, p.product_name FROM rfqs r JOIN products p ON r.product_id = p.product_id WHERE r.rfq_id = ?");
        $stmt->execute([$id]);
        $rfq = $stmt->fetch();

        $stmt = $pdo->prepare("UPDATE rfqs SET status = ? WHERE rfq_id = ?");
        if ($stmt->execute([$new_status, $id])) {
            $msg = "<div class='alert alert-success mt-3'>RFQ status updated to $new_status!";

            if ($rfq && $rfq['status'] !== $new_status) {
                $status_info = [
                    'Pending'   => ['#f59e0b', 'Your quotation request is back in our review queue.'],
                    'Responded' => ['#0ea5e9', 'Good news — our team has responded to your quotation request. Log in to your TICO account to view the quote details.'],
                    'Accepted'  => ['#059669', 'Your quotation has been accepted. Our team will be in touch with the next steps.'],
                    'Rejected'  => ['#dc3545', 'Unfortunately, we are unable to fulfil this quotation request at this time.'],
                    'Closed'    => ['#64748b', 'Your quotation request has been closed. If you still need this item, feel free to submit a new request.'],
                ];
                [$color, $intro] = $status_info[$new_status];

                $content = '
                    <p style="color:#374151; line-height:1.6;">' . $intro . '</p>
                    <div style="text-align:center; margin:24px 0;">
                        <p style="margin:0 0 8px; font-size:0.82rem; color:#9ca3af; text-transform:uppercase; letter-spacing:1px;">RFQ #' . (int)$id . ' &mdash; ' . htmlspecialchars($rfq['product_name']) . ' (Qty: ' . (int)$rfq['quantity'] . ')</p>
                        ' . tico_mail_badge($new_status, $color) . '
                    </div>
                    <p style="color:#6b7280; font-size:0.88rem; line-height:1.6;">If you have any questions, simply reply to this email.</p>';

                $sent = tico_send_mail(
                    $rfq['email'],
                    $rfq['customer_name'],
                    "Your Quotation Request #$id: $new_status",
                    'Quotation Request Update',
                    $content,
                    "Hi {$rfq['customer_name']},\n\nYour quotation request #$id for {$rfq['product_name']} (Qty: {$rfq['quantity']}) is now: $new_status."
                );
                $msg .= $sent
                    ? " A notification email was sent to " . htmlspecialchars($rfq['email']) . "."
                    : " <strong>Note:</strong> the notification email could not be sent (check SMTP settings).";
            }
            $msg .= "</div>";
        }
    }
}

// Handle Delete RFQ
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM rfqs WHERE rfq_id = ?");
    if ($stmt->execute([$id])) {
        $msg = "<div class='alert alert-warning mt-3'>RFQ permanently deleted!</div>";
    }
}

// Fetch customer RFQs from rfqs table
$filter_status = $_GET['f_status'] ?? '';
$rfqs = [];
try {
    // Check which columns exist in rfqs
    $cols = $pdo->query("SHOW COLUMNS FROM rfqs")->fetchAll(PDO::FETCH_COLUMN);
    $hasStatus = in_array('status', $cols);

    $query = "
        SELECT r.*, p.product_name,
               r.customer_name as customer_name, r.email as customer_email, r.phone as customer_phone
        FROM rfqs r
        JOIN products p ON r.product_id = p.product_id
        WHERE 1=1
    ";
    $params = [];
    if ($filter_status && $hasStatus) {
        $query .= " AND r.status = ?";
        $params[] = $filter_status;
    }
    $query .= " ORDER BY r.submitted_at DESC";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $rfqs = $stmt->fetchAll();
} catch (PDOException $e) {
    $msg = "<div class='alert alert-danger mt-3'>Query error: " . htmlspecialchars($e->getMessage()) . "</div>";
}

// Fetch quote responses for each RFQ (rfq_responses table may not exist yet)
$responses = [];
if (!empty($rfqs)) {
    try {
        $rfq_ids = array_column($rfqs, 'rfq_id');
        $placeholders = implode(',', array_fill(0, count($rfq_ids), '?'));
        $stmt = $pdo->prepare("
            SELECT rr.*, u.name as admin_name
            FROM rfq_responses rr
            JOIN users u ON rr.admin_id = u.user_id
            WHERE rr.rfq_id IN ($placeholders)
            ORDER BY rr.created_at DESC
        ");
        $stmt->execute($rfq_ids);
        $all_responses = $stmt->fetchAll();
        foreach ($all_responses as $resp) {
            $responses[$resp['rfq_id']][] = $resp;
        }
    } catch (PDOException $e) {
        // rfq_responses table not yet created — run run_rfq_migration.php
    }
}

include_once 'includes/header.php';
include_once 'includes/sidebar.php';
?>

<style>
.rfq-modal { display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); }
.rfq-modal.active { display: flex; align-items: center; justify-content: center; }
.rfq-modal-content { background: #fff; border-radius: 12px; padding: 24px; max-width: 700px; width: 90%; max-height: 85vh; overflow-y: auto; }
.rfq-modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 12px; border-bottom: 1px solid #e2e8f0; }
.rfq-modal-title { font-size: 18px; font-weight: 700; color: #1e293b; }
.close-modal { background: none; border: none; font-size: 24px; cursor: pointer; color: #64748b; }
.rfq-detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px; }
.rfq-detail-box { background: #f8fafc; padding: 12px; border-radius: 8px; }
.rfq-detail-label { font-size: 12px; color: #64748b; font-weight: 600; text-transform: uppercase; }
.rfq-detail-value { font-size: 14px; color: #1e293b; margin-top: 4px; }
.quote-history { margin-top: 16px; }
.quote-item { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; margin-bottom: 8px; }
.quote-item.accepted { background: #ecfdf5; border-color: #a7f3d0; }
.send-quote-form { background: #fef3c7; border: 1px solid #fcd34d; border-radius: 8px; padding: 16px; margin-top: 16px; }
.send-quote-form h4 { margin: 0 0 12px 0; color: #92400e; font-size: 14px; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.form-input { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; }
.btn-send-quote { background: #059669; color: #fff; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; font-weight: 600; margin-top: 12px; }
.btn-send-quote:hover { background: #047857; }
</style>

<div class="row">
    <div class="col-12">
        <h3 class="mb-4">Customer RFQs</h3>
        <?= $msg ?>

        <!-- Filters -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <form method="GET" class="d-flex gap-2 align-items-center">
                    <label style="font-size:14px;font-weight:600;">Filter by status:</label>
                    <select name="f_status" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                        <option value="">All RFQs</option>
                        <option value="Pending" <?= $filter_status === 'Pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="Responded" <?= $filter_status === 'Responded' ? 'selected' : '' ?>>Responded</option>
                        <option value="Accepted" <?= $filter_status === 'Accepted' ? 'selected' : '' ?>>Accepted</option>
                        <option value="Rejected" <?= $filter_status === 'Rejected' ? 'selected' : '' ?>>Rejected</option>
                        <option value="Closed" <?= $filter_status === 'Closed' ? 'selected' : '' ?>>Closed</option>
                    </select>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover" style="width:100%">
                        <thead class="table-dark">
                            <tr>
                                <th># RFQ ID</th>
                                <th>Customer</th>
                                <th>Product</th>
                                <th>Qty</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Quotes</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rfqs as $rfq):
                                $rfq_status = array_key_exists('status', $rfq) ? $rfq['status'] : 'Pending';
                                $status_class = 'bg-secondary';
                                if ($rfq_status === 'Pending')   $status_class = 'bg-warning text-dark';
                                if ($rfq_status === 'Responded') $status_class = 'bg-info';
                                if ($rfq_status === 'Accepted')  $status_class = 'bg-success';
                                if ($rfq_status === 'Rejected')  $status_class = 'bg-danger';
                                if ($rfq_status === 'Closed')    $status_class = 'bg-secondary';

                                $rfq_responses = $responses[$rfq['rfq_id']] ?? [];
                            ?>
                                <tr>
                                    <td><strong>#<?= $rfq['rfq_id'] ?></strong></td>
                                    <td>
                                        <?= htmlspecialchars($rfq['customer_name']) ?><br>
                                        <small style="color:#64748b;"><?= htmlspecialchars($rfq['customer_email']) ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($rfq['product_name']) ?></td>
                                    <td><?= (int)$rfq['quantity'] ?></td>
                                    <td><?= date('M j, Y', strtotime($rfq['submitted_at'])) ?></td>
                                    <td>
                                        <span class="badge <?= $status_class ?>"><?= htmlspecialchars($rfq_status) ?></span>
                                    </td>
                                    <td>
                                        <?php if (count($rfq_responses) > 0): ?>
                                            <span style="font-size:12px;color:#059669;"><i class="fas fa-check-circle"></i> <?= count($rfq_responses) ?> quote(s)</span>
                                        <?php else: ?>
                                            <span style="font-size:12px;color:#64748b;">No quotes sent</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" onclick='viewRFQ(<?= htmlspecialchars(json_encode($rfq)) ?>, <?= htmlspecialchars(json_encode($rfq_responses)) ?>)'>
                                            <i class="fas fa-eye"></i> View & Quote
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- RFQ View/Quote Modal -->
<div class="rfq-modal" id="rfqModal">
    <div class="rfq-modal-content">
        <div class="rfq-modal-header">
            <h4 class="rfq-modal-title"><i class="fas fa-envelope-open-text me-2"></i>RFQ Details</h4>
            <button class="close-modal" onclick="closeRFQModal()">&times;</button>
        </div>

        <div id="rfqModalBody">
            <!-- Dynamic content loaded here -->
        </div>
    </div>
</div>

<script>
function viewRFQ(rfq, responses) {
    const modal = document.getElementById('rfqModal');
    const body = document.getElementById('rfqModalBody');

    let quotesHtml = '';
    if (responses && responses.length > 0) {
        quotesHtml = '<div class="quote-history"><h5 style="margin-bottom:12px;font-size:14px;color:#475569;"><i class="fas fa-history me-2"></i>Quote History</h5>';
        responses.forEach(q => {
            const isAccepted = q.status === 'Accepted';
            quotesHtml += `<div class="quote-item ${isAccepted ? 'accepted' : ''}">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <div>
                        <strong style="font-size:14px;">SDG ${parseFloat(q.quoted_price).toFixed(2)}</strong>
                        <span style="font-size:12px;color:#64748b;margin-left:8px;">by ${q.admin_name}</span>
                    </div>
                    <span style="font-size:12px;" class="badge ${q.status === 'Pending' ? 'bg-warning text-dark' : (q.status === 'Accepted' ? 'bg-success' : 'bg-danger')}">${q.status}</span>
                </div>
                <div style="font-size:12px;color:#64748b;margin-top:4px;"><i class="fas fa-truck"></i> Shipping: SDG ${parseFloat(q.shipping_cost || 0).toFixed(2)} | Est. Time: ${q.estimated_time || 'N/A'}</div>
                <div style="font-size:12px;color:#64748b;margin-top:4px;"><i class="fas fa-clock"></i> Valid until ${q.valid_until} · Sent ${q.created_at}</div>
                ${q.notes ? `<div style="font-size:13px;color:#475569;margin-top:8px;font-style:italic;">"${q.notes}"</div>` : ''}
            </div>`;
        });
        quotesHtml += '</div>';
    }

    body.innerHTML = `
        <div class="rfq-detail-grid">
            <div class="rfq-detail-box">
                <div class="rfq-detail-label">Customer</div>
                <div class="rfq-detail-value">${rfq.customer_name}</div>
                <div style="font-size:13px;color:#64748b;margin-top:4px;">
                    <i class="fas fa-envelope me-1"></i> ${rfq.customer_email}<br>
                    <i class="fas fa-phone me-1"></i> ${rfq.customer_phone}
                </div>
            </div>
            <div class="rfq-detail-box">
                <div class="rfq-detail-label">Product</div>
                <div class="rfq-detail-value">${rfq.product_name}</div>
                <div style="font-size:13px;color:#64748b;margin-top:4px;">
                    ${rfq.approximate_price ? `<i class="fas fa-tag me-1"></i> Est. SDG ${parseFloat(rfq.approximate_price).toFixed(2)}` : ''}
                </div>
            </div>
            <div class="rfq-detail-box">
                <div class="rfq-detail-label">Quantity Required</div>
                <div class="rfq-detail-value">${rfq.quantity} unit(s)</div>
            </div>
            <div class="rfq-detail-box">
                <div class="rfq-detail-label">Submitted</div>
                <div class="rfq-detail-value">${rfq.submitted_at}</div>
            </div>
        </div>

        <div class="rfq-detail-box" style="margin-bottom:16px;">
            <div class="rfq-detail-label">Customer Message</div>
            <div class="rfq-detail-value" style="font-style:italic;color:#475569;">
                ${rfq.message || '<em>No message provided</em>'}
            </div>
        </div>

        <div style="display:flex;gap:8px;margin-bottom:16px;">
            <form method="POST" style="flex:1;">
                <input type="hidden" name="rfq_id" value="${rfq.rfq_id}">
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="Pending" ${rfq.status === 'Pending' ? 'selected' : ''}>Pending</option>
                    <option value="Responded" ${rfq.status === 'Responded' ? 'selected' : ''}>Responded</option>
                    <option value="Accepted" ${rfq.status === 'Accepted' ? 'selected' : ''}>Accepted</option>
                    <option value="Rejected" ${rfq.status === 'Rejected' ? 'selected' : ''}>Rejected</option>
                    <option value="Closed" ${rfq.status === 'Closed' ? 'selected' : ''}>Closed</option>
                </select>
            </form>
            <a href="../product.php?id=${rfq.product_id}" class="btn btn-sm btn-outline-dark" target="_blank">
                <i class="fas fa-external-link-alt"></i> View Product
            </a>
        </div>

        ${quotesHtml}

        <div class="send-quote-form">
            <h4><i class="fas fa-paper-plane me-2"></i>Send Quote Response</h4>
            <form method="POST" action="../api/rfq_response_api.php" onsubmit="return sendQuote(event)">
                <input type="hidden" name="action" value="send_quote">
                <input type="hidden" name="rfq_id" value="${rfq.rfq_id}">
                <div class="form-row">
                    <div>
                        <label style="font-size:12px;font-weight:600;margin-bottom:4px;">Quoted Price (SDG)</label>
                        <input type="number" name="quoted_price" step="0.01" class="form-input" required placeholder="0.00">
                    </div>
                    <div>
                        <label style="font-size:12px;font-weight:600;margin-bottom:4px;">Shipping Cost (SDG)</label>
                        <input type="number" name="shipping_cost" step="0.01" class="form-input" required placeholder="0.00">
                    </div>
                </div>
                <div class="form-row" style="margin-top:12px;">
                    <div>
                        <label style="font-size:12px;font-weight:600;margin-bottom:4px;">Estimated Time</label>
                        <input type="text" name="estimated_time" class="form-input" required placeholder="e.g., 10-15 days">
                    </div>
                    <div>
                        <label style="font-size:12px;font-weight:600;margin-bottom:4px;">Valid Until</label>
                        <input type="date" name="valid_until" class="form-input" required>
                    </div>
                </div>
                <div style="margin-top:12px;">
                    <label style="font-size:12px;font-weight:600;margin-bottom:4px;">Notes to Customer</label>
                    <textarea name="notes" class="form-input" rows="2" placeholder="Optional notes about this quote..."></textarea>
                </div>
                <button type="submit" class="btn-send-quote"><i class="fas fa-paper-plane me-2"></i>Send Quote</button>
            </form>
        </div>
    `;

    modal.classList.add('active');
}

function closeRFQModal() {
    document.getElementById('rfqModal').classList.remove('active');
}

function sendQuote(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);

    fetch('../api/rfq_response_api.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(d => {
        if (d.status === 'success') {
            alert(d.message);
            location.reload();
        } else {
            alert('Error: ' + d.message);
        }
    })
    .catch(e => alert('Error: ' + e.message));

    return false;
}

// Close modal on outside click
document.getElementById('rfqModal').addEventListener('click', function(e) {
    if (e.target === this) closeRFQModal();
});
</script>

<?php include_once 'includes/footer.php'; ?>

