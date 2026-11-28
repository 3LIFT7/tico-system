<?php

/**
 * Admin Sidebar Navigation
 * File: admin/includes/sidebar.php
 * Note: Assumes $current_page is set in the parent file to highlight active link
 */
$current_page = $current_page ?? 'dashboard';

// Get user info from session
$userName = isset($_SESSION['full_name']) ? htmlspecialchars($_SESSION['full_name']) : 'Admin';
$userEmail = isset($_SESSION['email']) ? htmlspecialchars($_SESSION['email']) : '';

// Live pending counts for nav badges (best-effort; never block rendering)
$nav_counts = ['orders' => 0, 'rfq' => 0];
if (isset($pdo)) {
    try {
        $nav_counts['orders'] = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE shipping_status = 'Pending' AND order_status NOT IN ('Cancelled','RFQ')")->fetchColumn();
        $nav_counts['rfq'] = (int)$pdo->query("SELECT COUNT(*) FROM rfqs WHERE status = 'Pending'")->fetchColumn();
    } catch (\Throwable $e) {
        // Counts are decorative; ignore failures
    }
}

function nav_link(string $page, string $current, string $href, string $icon, string $label, int $count = 0): string {
    $active = $page === $current ? ' active' : '';
    $badge = $count > 0 ? '<span class="nav-count">' . $count . '</span>' : '';
    return '<li><a href="' . $href . '" class="nav-item-link' . $active . '"><i class="fas ' . $icon . '"></i> ' . $label . $badge . '</a></li>';
}

$page_titles = $page_titles ?? [];
$topbar_title = $page_titles[$current_page] ?? 'Admin';
?>
<!-- Sidebar Navigation -->
<nav id="sidebar">
    <a class="navbar-brand" href="dashboard.php">
        <i class="fas fa-shield-halved"></i>
        <span>TICO <span class="brand-tag">Admin</span></span>
    </a>

    <div class="nav-section-label">Overview</div>
    <ul class="list-unstyled">
        <?= nav_link('dashboard', $current_page, 'dashboard.php', 'fa-chart-line', 'Dashboard') ?>
        <?= nav_link('payments', $current_page, 'payments.php', 'fa-credit-card', 'Payments') ?>
    </ul>

    <div class="nav-section-label">Manage</div>
    <ul class="list-unstyled">
        <?= nav_link('orders', $current_page, 'orders.php', 'fa-shopping-cart', 'Orders', $nav_counts['orders']) ?>
        <?= nav_link('rfq', $current_page, 'rfq.php', 'fa-envelope-open-text', 'RFQs', $nav_counts['rfq']) ?>
        <?= nav_link('products', $current_page, 'products.php', 'fa-box-open', 'Products') ?>
        <?= nav_link('users', $current_page, 'users.php', 'fa-users', 'Users') ?>
        <?= nav_link('chats', $current_page, 'chats.php', 'fa-comments', 'Chats') ?>
    </ul>

    <div class="nav-divider"></div>
    <ul class="list-unstyled">
        <li><a href="../auth.php" class="nav-item-link nav-logout"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
    </ul>
</nav>

<!-- Main Content Wrapper Start -->
<div id="content">
    <!-- Top Bar -->
    <div class="admin-topbar">
        <div class="d-flex align-items-center gap-3">
            <button class="btn btn-link d-md-none p-0" id="sidebarCollapse" aria-label="Toggle navigation" style="color: var(--slate-600);">
                <i class="fas fa-bars"></i>
            </button>
            <div>
                <div class="topbar-crumb">TICO Admin</div>
                <h1 class="topbar-title"><?= htmlspecialchars($topbar_title) ?></h1>
            </div>
        </div>
        <div class="topbar-user">
            <div class="user-meta">
                <div class="user-name"><?= $userName ?></div>
                <div class="user-email"><?= $userEmail ?></div>
            </div>
            <div class="user-avatar"><?= strtoupper(substr($userName, 0, 1)) ?></div>
        </div>
    </div>

    <!-- Main fluid container for page content -->
    <div class="container-fluid px-0">
