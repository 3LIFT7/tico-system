<?php

/**
 * Manage RFQs (Request For Quotation)
 * File: admin/rfq.php
 */
session_start();
// Mocking session


require_once '../config/database.php';

$current_page = 'rfq';
$msg = '';

// Handle RFQ Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id']) && isset($_POST['status'])) {
    $id = (int)$_POST['order_id'];
    $new_status = $_POST['status'];

    // Validate status to prevent SQL errors since we use an ENUM
    $valid_statuses = ['RFQ', 'Pending', 'Responded', 'Closed', 'Paid'];
    if (in_array($new_status, $valid_statuses)) {
        $stmt = $pdo->prepare("UPDATE orders SET order_status = ? WHERE order_id = ?");
        if ($stmt->execute([$new_status, $id])) {
            $msg = "<div class='alert alert-success mt-3'>RFQ Status updated to $new_status!</div>";
        }
    }
}

// Handle Delete Request
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM orders WHERE order_id = ?");
    if ($stmt->execute([$id])) {
        $msg = "<div class='alert alert-warning mt-3'>RFQ permanently deleted!</div>";
    }
}

// Fetch only orders that are acting as RFQs (Anything not strictly 'Paid')
$rfqs = $pdo->query("
    SELECT o.order_id, u.name as customer_name, o.order_date, o.order_status, o.total_amount 
    FROM orders o 
    JOIN users u ON o.user_id = u.user_id 
    WHERE o.order_status IN ('RFQ', 'Pending', 'Responded', 'Closed')
    ORDER BY o.order_date DESC
")->fetchAll();

include_once 'includes/header.php';
include_once 'includes/sidebar.php';
?>

<div class="row">
    <div class="col-12">
        <h3 class="mb-4">Manage RFQs</h3>
        <?= $msg ?>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover datatable" style="width:100%">
                        <thead class="table-dark">
                            <tr>
                                <th># ID</th>
                                <th>Customer</th>
                                <th>Date Requested</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rfqs as $rfq): ?>
                                <tr>
                                    <td><?= $rfq['order_id'] ?></td>
                                    <td><?= htmlspecialchars($rfq['customer_name']) ?></td>
                                    <td><?= date('d M Y, h:i A', strtotime($rfq['order_date'])) ?></td>
                                    <td>
                                        <?php
                                        $bg = 'bg-secondary';
                                        if ($rfq['order_status'] === 'RFQ') $bg = 'bg-info';
                                        if ($rfq['order_status'] === 'Pending') $bg = 'bg-warning text-dark';
                                        if ($rfq['order_status'] === 'Responded') $bg = 'bg-primary';
                                        if ($rfq['order_status'] === 'Closed') $bg = 'bg-secondary';
                                        ?>
                                        <span class="badge <?= $bg ?>"><?= $rfq['order_status'] ?></span>
                                    </td>
                                    <td>
                                        <!-- Status Update Form -->
                                        <form action="rfq.php" method="POST" class="d-inline">
                                            <input type="hidden" name="order_id" value="<?= $rfq['order_id'] ?>">
                                            <select name="status" class="form-select form-select-sm d-inline-block w-auto" onchange="this.form.submit()">
                                                <option value="RFQ" <?= $rfq['order_status'] === 'RFQ' ? 'selected' : '' ?>>New RFQ</option>
                                                <option value="Pending" <?= $rfq['order_status'] === 'Pending' ? 'selected' : '' ?>>Pending Review</option>
                                                <option value="Responded" <?= $rfq['order_status'] === 'Responded' ? 'selected' : '' ?>>Responded</option>
                                                <option value="Closed" <?= $rfq['order_status'] === 'Closed' ? 'selected' : '' ?>>Closed</option>
                                            </select>
                                        </form>

                                        <!-- View Details (Placeholder - real app would show the requested items here) -->
                                        <button class="btn btn-sm btn-outline-dark ms-1" onclick="alert('In a full app, this would show exactly which products the customer requested in this RFQ!')"><i class="fas fa-eye"></i> Details</button>

                                        <!-- Delete Button -->
                                        <a href="rfq.php?delete=<?= $rfq['order_id'] ?>"
                                            class="btn btn-sm btn-danger ms-1"
                                            onclick="return confirm('Are you sure you want to delete this RFQ?');">
                                            <i class="fas fa-trash"></i>
                                        </a>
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

<?php include_once 'includes/footer.php'; ?>