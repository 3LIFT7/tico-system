<?php

/**
 * Admin Dashboard
 * File: admin/dashboard.php
 */
session_start();

require_once '../config/database.php';

$current_page = 'dashboard';

// --- 1. Fetch Dashboard Overview Cards ---

// Total Products
$stmt = $pdo->query("SELECT COUNT(*) as count FROM products");
$totalProducts = $stmt->fetch()['count'];

// Total Users (Customers only)
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users WHERE role = ?");
$stmt->execute(['Customer']);
$totalUsers = $stmt->fetch()['count'];

// Total RFQs
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM orders WHERE order_status = ?");
$stmt->execute(['RFQ']);
$totalRFQs = $stmt->fetch()['count'];

// Total Sales (Paid orders)
$stmt = $pdo->prepare("SELECT SUM(total_amount) as total FROM orders WHERE order_status = ?");
$stmt->execute(['Paid']);
$totalSales = $stmt->fetch()['total'] ?? 0;


// --- 2. Sales Chart (Monthly data for current year) ---
$currentYear = date('Y');
$stmt = $pdo->prepare("
    SELECT MONTH(order_date) as month, SUM(total_amount) as total 
    FROM orders 
    WHERE order_status = 'Paid' AND YEAR(order_date) = ? 
    GROUP BY MONTH(order_date)
");
$stmt->execute([$currentYear]);
$monthlyData = $stmt->fetchAll();

// Initialize array with 12 months set to 0
$salesData = array_fill(1, 12, 0);
foreach ($monthlyData as $row) {
    $salesData[$row['month']] = (float)$row['total'];
}
$chartLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$chartValues = array_values($salesData);


// --- 3. Recent Orders Table (Latest 10) ---
$stmt = $pdo->query("
    SELECT o.order_id, u.name as customer_name, o.order_date, o.order_status, o.total_amount 
    FROM orders o 
    JOIN users u ON o.user_id = u.user_id 
    ORDER BY o.order_date DESC 
    LIMIT 10
");
$recentOrders = $stmt->fetchAll();

// Include Header & Sidebar
include_once 'includes/header.php';
include_once 'includes/sidebar.php';
?>

<!-- 1. Dashboard Overview Cards -->
<div class="row mb-4">
    <div class="col-xl-3 col-sm-6 mb-3">
        <div class="card card-stat bg-primary text-white h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-uppercase mb-1">Total Products</h6>
                    <h2 class="mb-0"><?= number_format($totalProducts) ?></h2>
                </div>
                <div class="icon-box"><i class="fas fa-box-open"></i></div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6 mb-3">
        <div class="card card-stat bg-success text-white h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-uppercase mb-1">Total Users</h6>
                    <h2 class="mb-0"><?= number_format($totalUsers) ?></h2>
                </div>
                <div class="icon-box"><i class="fas fa-users"></i></div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6 mb-3">
        <div class="card card-stat bg-warning text-dark h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-uppercase mb-1">Total RFQs</h6>
                    <h2 class="mb-0"><?= number_format($totalRFQs) ?></h2>
                </div>
                <div class="icon-box"><i class="fas fa-file-signature"></i></div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6 mb-3">
        <div class="card card-stat bg-info text-white h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-uppercase mb-1">Total Sales</h6>
                    <h2 class="mb-0">$<?= number_format($totalSales, 2) ?></h2>
                </div>
                <div class="icon-box"><i class="fas fa-dollar-sign"></i></div>
            </div>
        </div>
    </div>
</div>

<!-- 2. Sales Chart -->
<div class="row mb-4">
    <div class="col-lg-12">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white">
                <h5 class="mb-0 py-2"><i class="fas fa-chart-bar me-2 text-primary"></i> Monthly Sales Report</h5>
            </div>
            <div class="card-body">
                <canvas id="salesChart" height="80"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- 3. Recent Orders Table -->
<div class="row">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white">
                <h5 class="mb-0 py-2"><i class="fas fa-shopping-cart me-2 text-primary"></i> Recent Orders</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover mt-3 datatable" style="width:100%">
                        <thead class="table-dark">
                            <tr>
                                <th>Order ID</th>
                                <th>Customer Name</th>
                                <th>Order Date</th>
                                <th>Status</th>
                                <th>Total Amount</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentOrders as $order): ?>
                                <tr>
                                    <td>#<?= htmlspecialchars($order['order_id']) ?></td>
                                    <td><?= htmlspecialchars($order['customer_name']) ?></td>
                                    <td><?= date('d M Y, H:i', strtotime($order['order_date'])) ?></td>
                                    <td>
                                        <?php if ($order['order_status'] === 'RFQ'): ?>
                                            <span class="badge bg-warning text-dark">RFQ</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Paid</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>$<?= number_format($order['total_amount'], 2) ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i> View</button>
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

<!-- Initializing Chart.js after footer loads scripts -->
<script>
    const ctx = document.getElementById('salesChart').getContext('2d');

    // PHP arrays to JS
    const chartLabels = <?= json_encode($chartLabels) ?>;
    const chartValues = <?= json_encode($chartValues) ?>;

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: chartLabels,
            datasets: [{
                label: 'Total Sales ($)',
                data: chartValues,
                backgroundColor: 'rgba(13, 110, 253, 0.6)', // Bootstrap Primary blue
                borderColor: 'rgba(13, 110, 253, 1)',
                borderWidth: 1,
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '$' + value;
                        }
                    }
                }
            },
            plugins: {
                legend: {
                    display: true,
                    position: 'top'
                }
            }
        }
    });
</script>