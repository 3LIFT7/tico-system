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
?>
<!-- Sidebar Navigation -->
<nav id="sidebar">
    <a class="navbar-brand" href="dashboard.php">
        <i class="fas fa-shield-halved"></i>TICO Admin
    </a>

    <ul class="list-unstyled components">
        <li>
            <a href="dashboard.php" class="<?= $current_page == 'dashboard' ? 'active' : '' ?>">
                <i class="fas fa-chart-line"></i> Dashboard
            </a>
        </li>
        <li>
            <a href="products.php" class="<?= $current_page == 'products' ? 'active' : '' ?>">
                <i class="fas fa-box-open"></i> Products
            </a>
        </li>
        <li>
            <a href="users.php" class="<?= $current_page == 'users' ? 'active' : '' ?>">
                <i class="fas fa-users"></i> Users
            </a>
        </li>
        <li>
            <a href="rfq.php" class="<?= $current_page == 'rfq' ? 'active' : '' ?>">
                <i class="fas fa-envelope-open-text"></i> RFQs
            </a>
        </li>
        <li>
            <a href="payments.php" class="<?= $current_page == 'payments' ? 'active' : '' ?>">
                <i class="fas fa-credit-card"></i> Payments
            </a>
        </li>
        <li style="margin-top: auto; border-top: 1px solid rgba(255,255,255,0.1);">
            <a href="../login.php" style="color: #fc8181;">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </li>
    </ul>
</nav>

<!-- Main Content Wrapper Start -->
<div id="content">
    <!-- Top Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white rounded shadow-sm mb-6">
        <div class="container-fluid">
            <button class="btn btn-link d-md-none" id="sidebarCollapse">
                <i class="fas fa-bars"></i>
            </button>
            <div class="ms-auto d-flex align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <div class="text-end">
                        <div style="font-weight: 600; color: #1a202c;"><?= $userName ?></div>
                        <div style="font-size: 0.8rem; color: #718096;"><?= $userEmail ?></div>
                    </div>
                    <div class="user-avatar" style="width: 42px; height: 42px; background: linear-gradient(135deg, #0d6efd, #0b5ed7); color: #fff; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1rem;">
                        <?= strtoupper(substr($userName, 0, 1)) ?>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main fluid container for page content -->
    <div class="container-fluid">