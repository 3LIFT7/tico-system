<?php
/**
 * Admin - Service Requests Management
 * File: admin/service_requests.php
 */
session_start();

// Require admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../auth.php");
    exit;
}

require_once '../config/database.php';

$current_page = 'service_requests';
$msg = '';

// Handle Approve / Reject actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['request_id'])) {
    $request_id    = (int)$_POST['request_id'];
    $admin_response = trim($_POST['admin_response'] ?? '');
    $action        = $_POST['action'];

    $new_status = $action === 'approve' ? 'Approved' : 'Rejected';

    try {
        $stmt = $pdo->prepare("UPDATE service_requests SET status = ?, admin_response = ? WHERE request_id = ?");
        if ($stmt->execute([$new_status, $admin_response, $request_id])) {
            $msg = "<div class='alert alert-success mt-3'>Request #$request_id has been <strong>$new_status</strong>.</div>";
        }
    } catch (PDOException $e) {
        $msg = "<div class='alert alert-danger mt-3'>Error: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}

// Filters
$filter_type   = $_GET['type']   ?? '';
$filter_status = $_GET['status'] ?? '';
$search        = $_GET['search'] ?? '';

// Fetch service requests
try {
    $sql = "
        SELECT sr.*, u.name as customer_name, u.email as customer_email
        FROM service_requests sr
        LEFT JOIN users u ON sr.user_id = u.user_id
        WHERE 1=1
    ";
    $params = [];

    if (!empty($filter_type)) {
        $sql .= " AND sr.service_type = ?";
        $params[] = $filter_type;
    }
    if (!empty($filter_status)) {
        $sql .= " AND sr.status = ?";
        $params[] = $filter_status;
    }
    if (!empty($search)) {
        $sql .= " AND (sr.name LIKE ? OR sr.email LIKE ? OR sr.equipment LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    $sql .= " ORDER BY sr.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $requests = $stmt->fetchAll();
} catch (PDOException $e) {
    $msg = "<div class='alert alert-danger mt-3'>Query error: " . htmlspecialchars($e->getMessage()) . "</div>";
    $requests = [];
}

include_once 'includes/header.php';
include_once 'includes/sidebar.php';
?>

<style>
.sr-modal { display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.55); backdrop-filter: blur(4px); }
.sr-modal.active { display: flex; align-items: center; justify-content: center; }
.sr-modal-content { background: #fff; border-radius: 16px; padding: 28px; max-width: 560px; width: 90%; box-shadow: 0 20px 60px rgba(0,0,0,0.2); }
.sr-modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 14px; border-bottom: 1px solid #e2e8f0; }
.sr-modal-title { font-size: 18px; font-weight: 700; color: #1e293b; }
.close-modal { background: none; border: none; font-size: 24px; cursor: pointer; color: #64748b; line-height: 1; }
.sr-badge { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
.sr-badge.new       { background: #dbeafe; color: #1d4ed8; }
.sr-badge.approved  { background: #d1fae5; color: #065f46; }
.sr-badge.rejected  { background: #fee2e2; color: #991b1b; }
.sr-badge.scheduled { background: #fef3c7; color: #92400e; }
.sr-badge.in-review { background: #ede9fe; color: #5b21b6; }
.sr-badge.contacted { background: #e0f2fe; color: #0369a1; }
.sr-badge.closed    { background: #f1f5f9; color: #475569; }
.sr-type-badge { display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; }
.sr-type-badge.installation { background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa; }
.sr-type-badge.maintenance  { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }
.response-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 14px; font-size: 13px; color: #475569; font-style: italic; margin-top: 6px; }
</style>

<div class="row">
    <div class="col-12 d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h3 class="mb-0"><i class="fas fa-tools me-2"></i>Service Requests</h3>
        <form method="GET" class="d-flex gap-2 flex-wrap align-items-center">
            <select name="type" class="form-select form-select-sm" style="width:180px;">
                <option value="">All Types</option>
                <option value="Installation" <?= $filter_type === 'Installation' ? 'selected' : '' ?>>Installation</option>
                <option value="Maintenance"  <?= $filter_type === 'Maintenance'  ? 'selected' : '' ?>>Maintenance</option>
            </select>
            <select name="status" class="form-select form-select-sm" style="width:160px;">
                <option value="">All Statuses</option>
                <option value="New"       <?= $filter_status === 'New'       ? 'selected' : '' ?>>New</option>
                <option value="In Review" <?= $filter_status === 'In Review' ? 'selected' : '' ?>>In Review</option>
                <option value="Approved"  <?= $filter_status === 'Approved'  ? 'selected' : '' ?>>Approved</option>
                <option value="Rejected"  <?= $filter_status === 'Rejected'  ? 'selected' : '' ?>>Rejected</option>
                <option value="Scheduled" <?= $filter_status === 'Scheduled' ? 'selected' : '' ?>>Scheduled</option>
                <option value="Closed"    <?= $filter_status === 'Closed'    ? 'selected' : '' ?>>Closed</option>
            </select>
            <input type="text" name="search" class="form-control form-control-sm" placeholder="Search..." value="<?= htmlspecialchars($search) ?>" style="width:200px;">
            <button type="submit" class="btn btn-sm btn-primary">Filter</button>
            <?php if ($filter_type || $filter_status || $search): ?>
                <a href="service_requests.php" class="btn btn-sm btn-outline-secondary">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="col-12"><?= $msg ?></div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0" style="width:100%">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>Customer</th>
                                <th>Type</th>
                                <th>Equipment</th>
                                <th>Location</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($requests)): ?>
                                <tr><td colspan="8" class="text-center py-4 text-muted"><i class="fas fa-inbox me-2"></i>No service requests found.</td></tr>
                            <?php else: ?>
                            <?php foreach ($requests as $req):
                                $statusKey = strtolower(str_replace(' ', '-', $req['status']));
                                $typeKey   = strtolower($req['service_type']);
                            ?>
                                <tr>
                                    <td><strong>#<?= $req['request_id'] ?></strong></td>
                                    <td>
                                        <div style="font-weight:600;color:#1e293b;"><?= htmlspecialchars($req['name']) ?></div>
                                        <small style="color:#64748b;"><?= htmlspecialchars($req['email']) ?></small>
                                        <?php if ($req['phone']): ?>
                                            <br><small style="color:#64748b;"><i class="fas fa-phone" style="font-size:10px;"></i> <?= htmlspecialchars($req['phone']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="sr-type-badge <?= $typeKey ?>">
                                            <i class="fas fa-<?= $typeKey === 'installation' ? 'clipboard-check' : 'screwdriver-wrench' ?>"></i>
                                            <?= htmlspecialchars($req['service_type']) ?>
                                        </span>
                                    </td>
                                    <td style="max-width:160px;">
                                        <span title="<?= htmlspecialchars($req['equipment'] ?? '') ?>" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;font-size:13px;">
                                            <?= htmlspecialchars($req['equipment'] ?? '—') ?>
                                        </span>
                                    </td>
                                    <td style="max-width:160px;">
                                        <span title="<?= htmlspecialchars($req['location'] ?? '') ?>" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;font-size:13px;">
                                            <?= htmlspecialchars($req['location'] ?? '—') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="sr-badge <?= $statusKey ?>">
                                            <i class="fas fa-circle" style="font-size:6px;"></i>
                                            <?= htmlspecialchars($req['status']) ?>
                                        </span>
                                        <?php if (!empty($req['admin_response'])): ?>
                                            <div class="response-box mt-1"><?= htmlspecialchars($req['admin_response']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td style="white-space:nowrap;font-size:13px;"><?= date('M j, Y', strtotime($req['created_at'])) ?></td>
                                    <td>
                                        <div class="d-flex gap-1 flex-wrap">
                                            <button class="btn btn-sm btn-outline-primary" onclick="openDetails(<?= htmlspecialchars(json_encode($req)) ?>)" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <?php if (!in_array($req['status'], ['Approved', 'Rejected', 'Closed'])): ?>
                                                <button class="btn btn-sm btn-success" onclick="openAction(<?= $req['request_id'] ?>, 'approve', '<?= htmlspecialchars($req['name']) ?>')" title="Approve">
                                                    <i class="fas fa-check"></i> Approve
                                                </button>
                                                <button class="btn btn-sm btn-danger" onclick="openAction(<?= $req['request_id'] ?>, 'reject', '<?= htmlspecialchars($req['name']) ?>')" title="Reject">
                                                    <i class="fas fa-times"></i> Reject
                                                </button>
                                            <?php else: ?>
                                                <span class="text-muted small" style="line-height:31px;">—</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Action Modal (Approve/Reject) -->
<div class="sr-modal" id="actionModal">
    <div class="sr-modal-content">
        <div class="sr-modal-header">
            <h4 class="sr-modal-title" id="actionModalTitle">Review Request</h4>
            <button class="close-modal" onclick="closeActionModal()">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="request_id" id="actionRequestId">
            <input type="hidden" name="action"     id="actionType">
            <div class="mb-3">
                <p id="actionModalDesc" class="text-muted mb-3" style="font-size:14px;"></p>
                <label class="form-label fw-semibold">Response Message <span class="text-muted fw-normal">(Optional)</span></label>
                <textarea name="admin_response" id="adminResponseText" rows="4" class="form-control"
                    placeholder="e.g. Your installation is scheduled for Monday 12th May at 10am..."></textarea>
                <div class="form-text">This message will be visible to the customer on their profile page.</div>
            </div>
            <div class="d-flex gap-2 justify-content-end mt-3">
                <button type="button" class="btn btn-outline-secondary" onclick="closeActionModal()">Cancel</button>
                <button type="submit" class="btn" id="actionSubmitBtn">Submit</button>
            </div>
        </form>
    </div>
</div>

<!-- Details Modal -->
<div class="sr-modal" id="detailsModal">
    <div class="sr-modal-content" style="max-width:640px;">
        <div class="sr-modal-header">
            <h4 class="sr-modal-title"><i class="fas fa-clipboard-list me-2"></i>Request Details</h4>
            <button class="close-modal" onclick="closeDetailsModal()">&times;</button>
        </div>
        <div id="detailsModalBody" style="font-size:14px;"></div>
    </div>
</div>

<script>
function openAction(requestId, action, name) {
    document.getElementById('actionRequestId').value = requestId;
    document.getElementById('actionType').value      = action;
    document.getElementById('adminResponseText').value = '';

    const isApprove = action === 'approve';
    document.getElementById('actionModalTitle').textContent = (isApprove ? '✅ Approve' : '❌ Reject') + ' Request #' + requestId;
    document.getElementById('actionModalDesc').textContent  = (isApprove ? 'You are about to approve' : 'You are about to reject') + ' the service request from ' + name + '.';

    const btn = document.getElementById('actionSubmitBtn');
    btn.textContent  = isApprove ? 'Confirm Approval' : 'Confirm Rejection';
    btn.className    = 'btn ' + (isApprove ? 'btn-success' : 'btn-danger');

    document.getElementById('actionModal').classList.add('active');
}
function closeActionModal()  { document.getElementById('actionModal').classList.remove('active'); }
function closeDetailsModal() { document.getElementById('detailsModal').classList.remove('active'); }

function openDetails(req) {
    const statusColors = {
        'New':'#3b82f6','In Review':'#8b5cf6','Approved':'#059669','Rejected':'#ef4444',
        'Scheduled':'#f59e0b','Contacted':'#0ea5e9','Closed':'#64748b'
    };
    const color = statusColors[req.status] || '#64748b';
    let html = `
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px 20px;margin-bottom:16px;">
            <div><div style="font-size:11px;color:#9ca3af;text-transform:uppercase;font-weight:700;margin-bottom:2px;">Customer</div><div style="font-weight:600;">${escHtml(req.name)}</div><div style="color:#64748b;font-size:12px;">${escHtml(req.email)}</div></div>
            <div><div style="font-size:11px;color:#9ca3af;text-transform:uppercase;font-weight:700;margin-bottom:2px;">Phone</div><div>${escHtml(req.phone || '—')}</div></div>
            <div><div style="font-size:11px;color:#9ca3af;text-transform:uppercase;font-weight:700;margin-bottom:2px;">Service Type</div><div style="font-weight:600;">${escHtml(req.service_type)}</div></div>
            <div><div style="font-size:11px;color:#9ca3af;text-transform:uppercase;font-weight:700;margin-bottom:2px;">Status</div><span style="background:${color}20;color:${color};border-radius:20px;padding:2px 10px;font-size:12px;font-weight:700;">${escHtml(req.status)}</span></div>
            <div class="col-span-2" style="grid-column:span 2;"><div style="font-size:11px;color:#9ca3af;text-transform:uppercase;font-weight:700;margin-bottom:2px;">Equipment</div><div>${escHtml(req.equipment || '—')}</div></div>
            <div class="col-span-2" style="grid-column:span 2;"><div style="font-size:11px;color:#9ca3af;text-transform:uppercase;font-weight:700;margin-bottom:2px;">Location / Address</div><div>${escHtml(req.location || '—')}</div></div>
            <div class="col-span-2" style="grid-column:span 2;"><div style="font-size:11px;color:#9ca3af;text-transform:uppercase;font-weight:700;margin-bottom:2px;">Message / Notes</div><div style="white-space:pre-wrap;background:#f8fafc;border-radius:6px;padding:10px;border:1px solid #e2e8f0;">${escHtml(req.message || '—')}</div></div>
        </div>`;
    if (req.admin_response) {
        html += `<div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:14px;">
            <div style="font-size:11px;color:#166534;font-weight:700;margin-bottom:4px;"><i class="fas fa-reply"></i> Admin Response</div>
            <div style="color:#065f46;">${escHtml(req.admin_response)}</div>
        </div>`;
    }
    document.getElementById('detailsModalBody').innerHTML = html;
    document.getElementById('detailsModal').classList.add('active');
}

function escHtml(str) {
    if (str === null || str === undefined) return '—';
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// Close modals on outside click
['actionModal','detailsModal'].forEach(function(id) {
    document.getElementById(id).addEventListener('click', function(e) {
        if (e.target === this) this.classList.remove('active');
    });
});
</script>

<?php include_once 'includes/footer.php'; ?>

