<?php

/**
 * Manage Payments
 * File: admin/payments.php
 */
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../auth.php");
    exit;
}

require_once '../config/database.php';

$current_page = 'payments';

// Handle Filter Request
$statusFilter = $_GET['status'] ?? '';

// Build the query dynamically based on the filter
$query = "
    SELECT p.payment_id, o.order_id, u.name as customer_name, p.amount, p.payment_method, p.payment_status, p.payment_date 
    FROM payments p 
    JOIN orders o ON p.order_id = o.order_id 
    JOIN users u ON p.user_id = u.user_id 
";

$params = [];
if (!empty($statusFilter)) {
    // Only allow specific strings manually, just to be safe
    if (in_array($statusFilter, ['Pending', 'Success', 'Failed'])) {
        $query .= " WHERE p.payment_status = ? ";
        $params[] = $statusFilter;
    }
}
$query .= " ORDER BY p.payment_date DESC ";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$payments = $stmt->fetchAll();

include_once 'includes/header.php';
include_once 'includes/sidebar.php';
?>

<div class="row">
    <div class="col-12">
        <h3 class="mb-4">Manage Payments</h3>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Payment Records</h5>

                <!-- Filter Dropdown -->
                <form action="payments.php" method="GET" class="d-inline-flex align-items-center">
                    <label for="status" class="me-2 fw-bold text-muted">Filter:</label>
                    <select name="status" id="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">All Statuses</option>
                        <option value="Success" <?= $statusFilter == 'Success' ? 'selected' : '' ?>>Success</option>
                        <option value="Pending" <?= $statusFilter == 'Pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="Failed" <?= $statusFilter == 'Failed' ? 'selected' : '' ?>>Failed</option>
                    </select>
                </form>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover datatable" style="width:100%">
                        <thead class="table-dark">
                            <tr>
                                <th>Txn ID</th>
                                <th>Customer Name</th>
                                <th>Order ID</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $pay): ?>
                                <tr>
                                    <td>#TXN-<?= str_pad($pay['payment_id'], 4, '0', STR_PAD_LEFT) ?></td>
                                    <td><?= htmlspecialchars($pay['customer_name']) ?></td>
                                    <td>#<?= htmlspecialchars($pay['order_id']) ?></td>
                                    <td>SDG <?= number_format($pay['amount'], 2) ?></td>
                                    <td>
                                        <i class="fas fa-money-check-alt text-secondary me-1"></i>
                                        <?= htmlspecialchars($pay['payment_method']) ?>
                                    </td>
                                    <td><?= date('d M Y, H:i', strtotime($pay['payment_date'])) ?></td>
                                    <td>
                                        <?php
                                        $bg = 'bg-secondary';
                                        if ($pay['payment_status'] === 'Success') $bg = 'bg-success';
                                        if ($pay['payment_status'] === 'Pending') $bg = 'bg-warning text-dark';
                                        if ($pay['payment_status'] === 'Failed') $bg = 'bg-danger';
                                        ?>
                                        <span class="badge <?= $bg ?>"><?= $pay['payment_status'] ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($payments)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-3">No payments found for this criteria.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>