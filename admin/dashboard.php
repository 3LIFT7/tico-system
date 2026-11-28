<?php

/**
 * Admin Dashboard
 * File: admin/dashboard.php
 */
session_start();

// Auth check must run before any DB queries
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../auth.php");
    exit;
}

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
$stmt = $pdo->query("SELECT COUNT(*) as count FROM rfqs");
$totalRFQs = $stmt->fetch()['count'];

// Total Sales (Paid orders)
$stmt = $pdo->prepare("SELECT SUM(total_amount) as total FROM orders WHERE order_status = ?");
$stmt->execute(['Paid']);
$totalSales = $stmt->fetch()['total'] ?? 0;


// --- 2. Sales Chart (Weekly data - Last 7 days) ---
$chartLabels = [];
$chartValues = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $label = date('D', strtotime($date));
    $chartLabels[] = $label;
    
    $stmt = $pdo->prepare("SELECT SUM(total_amount) as total FROM orders WHERE order_status = 'Paid' AND DATE(order_date) = ?");
    $stmt->execute([$date]);
    $chartValues[] = (float)($stmt->fetch()['total'] ?? 0);
}


// --- 3. Recent Orders Table (Latest 10) ---
$stmt = $pdo->query("
    SELECT o.order_id, u.name as customer_name, o.order_date, o.order_status, o.total_amount 
    FROM orders o 
    JOIN users u ON o.user_id = u.user_id 
    ORDER BY o.order_date DESC 
    LIMIT 10
");
$recentOrders = $stmt->fetchAll();

// --- 4. Latest Customers (Latest 6) ---
$stmt = $pdo->query("SELECT name, email FROM users WHERE role = 'Customer' ORDER BY created_at DESC LIMIT 6");
$latestCustomers = $stmt->fetchAll();

$weeklyTotal = array_sum($chartValues);

// Include Header & Sidebar
include_once 'includes/header.php';
include_once 'includes/sidebar.php';
?>

<!-- Top Header Bar -->
<div class="dash-header-bar">
    <div class="dash-search-wrap">
        <i class="fas fa-search"></i>
        <input type="text" class="dash-search-input" placeholder="Search orders by customer, email, or ID&hellip;">
    </div>
</div>

<!-- 1. KPI strip: the numbers that matter, first -->
<div class="kpi-strip">
    <div class="kpi-cell">
        <div class="kpi-label"><i class="fas fa-chart-line"></i>Sales this week</div>
        <div class="kpi-value"><span class="kpi-unit">SDG</span><?= number_format($weeklyTotal, 2) ?></div>
        <div class="kpi-sub">Paid orders, last 7 days</div>
    </div>
    <div class="kpi-cell">
        <div class="kpi-label"><i class="fas fa-coins"></i>Total revenue</div>
        <div class="kpi-value"><span class="kpi-unit">SDG</span><?= number_format($totalSales, 2) ?></div>
        <div class="kpi-sub">All paid orders</div>
    </div>
    <div class="kpi-cell">
        <div class="kpi-label"><i class="fas fa-truck-fast"></i>Awaiting shipment</div>
        <div class="kpi-value"><?= number_format($nav_counts['orders'] ?? 0) ?></div>
        <div class="kpi-sub"><a href="orders.php" class="view-all-btn">Process orders</a></div>
    </div>
    <div class="kpi-cell">
        <div class="kpi-label"><i class="fas fa-envelope-open-text"></i>Open RFQs</div>
        <div class="kpi-value"><?= number_format($nav_counts['rfq'] ?? $totalRFQs) ?></div>
        <div class="kpi-sub"><a href="rfq.php" class="view-all-btn">Review quotes</a></div>
    </div>
    <div class="kpi-cell">
        <div class="kpi-label"><i class="fas fa-users"></i>Customers</div>
        <div class="kpi-value"><?= number_format($totalUsers) ?></div>
        <div class="kpi-sub"><?= number_format($totalProducts) ?> products in catalog</div>
    </div>
</div>

<!-- 2. Chart + latest transactions -->
<div class="dash-main-grid">
    <!-- Sales Chart -->
    <div class="modern-card">
        <div class="modern-card-header">
            <div>
                <h3 class="mb-1">Weekly sales</h3>
                <p class="text-muted small mb-0">Paid order volume, last 7 days</p>
            </div>
        </div>
        <div class="modern-card-body">
            <div style="height: 320px;">
                <canvas id="salesChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Latest Transactions (Side Panel) -->
    <div class="modern-card">
        <div class="modern-card-header">
            <h3>Latest transactions</h3>
            <a href="payments.php" class="view-all-btn">View all payments</a>
        </div>
        <div class="modern-card-body pt-2">
            <div class="transaction-list">
                <?php if (empty($recentOrders)): ?>
                    <p class="text-muted text-center py-4 mb-0">No transactions yet. Paid orders will appear here.</p>
                <?php else: ?>
                    <?php foreach (array_slice($recentOrders, 0, 8) as $order): ?>
                        <div class="transaction-item">
                            <div class="trans-info">
                                <span class="trans-name"><?= htmlspecialchars($order['customer_name']) ?></span>
                                <span class="trans-date"><?= date('M d, Y', strtotime($order['order_date'])) ?> &middot; Order #<?= (int)$order['order_id'] ?></span>
                            </div>
                            <span class="trans-amount">SDG <?= number_format($order['total_amount'], 2) ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- 3. Latest customers -->
<div class="modern-card">
    <div class="modern-card-header">
        <h3>Latest customers</h3>
        <a href="users.php" class="view-all-btn">View all users</a>
    </div>
    <div class="modern-card-body">
        <?php if (empty($latestCustomers)): ?>
            <p class="text-muted text-center py-3 mb-0">No customer accounts yet.</p>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($latestCustomers as $customer):
                    $initial = strtoupper(substr($customer['name'], 0, 1));
                ?>
                    <div class="col-lg-4 col-sm-6">
                        <div class="customer-item">
                            <div class="customer-avatar"><?= $initial ?></div>
                            <div class="customer-details">
                                <span class="customer-name"><?= htmlspecialchars($customer['name']) ?></span>
                                <span class="customer-email"><?= htmlspecialchars($customer['email']) ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>


<?php include_once 'includes/footer.php'; ?>

<!-- Initializing Chart.js after footer loads scripts -->
<script>
    const ctx = document.getElementById('salesChart').getContext('2d');

    // PHP arrays to JS
    const chartLabels = <?= json_encode($chartLabels) ?>;
    const chartValues = <?= json_encode($chartValues) ?>;

    const accent = '#ea7c0a';
    const gradient = ctx.createLinearGradient(0, 0, 0, 320);
    gradient.addColorStop(0, 'rgba(234, 124, 10, 0.18)');
    gradient.addColorStop(1, 'rgba(234, 124, 10, 0)');

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: chartLabels,
            datasets: [{
                label: 'Sales (SDG)',
                data: chartValues,
                borderColor: accent,
                backgroundColor: gradient,
                fill: true,
                tension: 0.35,
                borderWidth: 2.5,
                pointRadius: 0,
                pointHoverRadius: 5,
                pointBackgroundColor: accent
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: reducedMotion ? false : { duration: 400, easing: 'easeOutQuart' },
            interaction: { mode: 'index', intersect: false },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { display: true, color: '#eef1f5', drawBorder: false },
                    ticks: {
                        font: { size: 11, family: "'JetBrains Mono', monospace" },
                        color: '#64748b',
                        maxTicksLimit: 6,
                        callback: function(value) {
                            if (value >= 1000000) return (value / 1000000) + 'M';
                            if (value >= 1000) return (value / 1000) + 'k';
                            return value;
                        }
                    }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { size: 11, family: "'Geist', sans-serif" }, color: '#64748b' }
                }
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#0f172a',
                    padding: 12,
                    cornerRadius: 8,
                    titleFont: { size: 12, weight: '600', family: "'Geist', sans-serif" },
                    bodyFont: { size: 12, family: "'JetBrains Mono', monospace" },
                    displayColors: false,
                    callbacks: {
                        label: function(context) {
                            return 'SDG ' + context.parsed.y.toLocaleString(undefined, { minimumFractionDigits: 2 });
                        }
                    }
                }
            }
        }
    });

    // Dashboard Search Logic
    document.querySelector('.dash-search-input').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            const query = this.value.trim();
            if (query.length > 0) {
                // Determine search context or go to orders by default
                window.location.href = 'orders.php?search=' + encodeURIComponent(query);
            }
        }
    });
</script>