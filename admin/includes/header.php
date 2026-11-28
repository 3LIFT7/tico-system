<?php

/**
 * Admin Header & Navbar Navigation
 * File: admin/includes/header.php
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Simple auth check - In a real app, query the DB to ensure role is Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../auth.php");
    exit;
}

// Page title map (pages set $current_page before including this file)
$page_titles = [
    'dashboard'       => 'Dashboard',
    'products'        => 'Products',
    'users'           => 'Users',
    'rfq'             => 'RFQs',
    'orders'          => 'Orders',
    'chats'           => 'Chats',
    'payments'        => 'Payments',
];
$page_title = $page_titles[$current_page ?? ''] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TICO Admin — <?= htmlspecialchars($page_title) ?></title>

    <!-- Fonts: Geist (UI) + JetBrains Mono (numerals, IDs) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- TICO Admin Design System -->
    <link rel="stylesheet" href="assets/css/modern_admin.css?v=2">

    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">

    <!-- Font Awesome icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>
