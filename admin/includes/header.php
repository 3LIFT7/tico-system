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
    // Redirect to login page if we had one
     header("Location: ../login.php"); 
     exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TICO - Admin Dashboard</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">

    <!-- Font Awesome icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root {
            --admin-primary: #0d6efd;
            --admin-primary-dark: #0b5ed7;
            --admin-success: #198754;
            --admin-warning: #ffc107;
            --admin-danger: #dc3545;
            --admin-dark: #1a1d2e;
            --admin-darker: #111422;
            --admin-light: #f8f9fa;
            --admin-border: #e8e8e8;
            --shadow-subtle: 0 2px 8px rgba(0,0,0,0.08);
            --shadow-medium: 0 4px 16px rgba(0,0,0,0.12);
            --shadow-strong: 0 8px 32px rgba(0,0,0,0.16);
            --radius-sm: 6px;
            --radius-md: 10px;
            --radius-lg: 14px;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #f0f2f5;
            -webkit-font-smoothing: antialiased;
        }

        /* Sidebar Styling - Modernized */
        #sidebar {
            width: 260px;
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            z-index: 1000;
            background: linear-gradient(180deg, var(--admin-darker) 0%, var(--admin-dark) 100%);
            color: #fff;
            padding-top: 0;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 4px 0 24px rgba(0,0,0,0.15);
            overflow-y: auto;
        }

        #sidebar .navbar-brand {
            padding: 24px 20px;
            font-size: 1.4rem;
            font-weight: 800;
            color: #fff;
            display: block;
            text-align: left;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            margin-bottom: 0;
            letter-spacing: -0.3px;
            background: rgba(255,255,255,0.02);
        }

        #sidebar .navbar-brand i {
            color: var(--admin-primary);
            margin-right: 10px;
        }

        #sidebar .list-unstyled {
            padding: 12px 0;
        }

        #sidebar a {
            padding: 14px 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: #a0aec0;
            text-decoration: none;
            transition: all 0.2s ease;
            font-weight: 500;
            font-size: 0.92rem;
            border-left: 3px solid transparent;
        }

        #sidebar a i {
            width: 20px;
            text-align: center;
            font-size: 1rem;
        }

        #sidebar a:hover {
            color: #fff;
            background: rgba(255,255,255,0.05);
        }

        #sidebar a.active {
            color: #fff;
            background: linear-gradient(90deg, rgba(13,110,253,0.15) 0%, transparent 100%);
            border-left-color: var(--admin-primary);
        }

        /* Main Content Styling */
        #content {
            margin-left: 260px;
            padding: 24px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            min-height: 100vh;
        }

        /* Enhanced Card Styles */
        .card {
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-subtle);
            border: none;
            margin-bottom: 24px;
            background: #fff;
            overflow: hidden;
        }

        .card-header {
            background: #fff;
            border-bottom: 1px solid var(--admin-border);
            padding: 18px 20px;
            font-weight: 600;
        }

        .card-header h5 {
            margin: 0;
            font-size: 1rem;
            color: var(--admin-dark);
        }

        .card-body {
            padding: 20px;
        }

        .card-stat {
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-subtle);
            border: none;
            margin-bottom: 24px;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            overflow: hidden;
        }

        .card-stat:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-medium);
        }

        .card-stat .card-body {
            padding: 24px;
        }

        .card-stat h6 {
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            opacity: 0.9;
            margin-bottom: 8px;
        }

        .card-stat h2 {
            font-size: 2rem;
            font-weight: 700;
            margin: 0;
        }

        .icon-box {
            width: 56px;
            height: 56px;
            border-radius: var(--radius-md);
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        /* Table Enhancements */
        .table {
            margin-bottom: 0;
        }

        .table thead th {
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid var(--admin-border);
            padding: 14px 16px;
            color: #4a5568;
        }

        .table tbody td {
            padding: 14px 16px;
            vertical-align: middle;
            font-size: 0.92rem;
            color: #2d3748;
            border-bottom: 1px solid #edf2f7;
        }

        .table-striped tbody tr:nth-of-type(odd) {
            background-color: #fafbfc;
        }

        .table-hover tbody tr:hover {
            background-color: #f0f4ff;
            transition: background-color 0.15s ease;
        }

        /* Button Enhancements */
        .btn {
            border-radius: var(--radius-sm);
            font-weight: 500;
            padding: 8px 16px;
            transition: all 0.2s ease;
        }

        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .btn-sm {
            padding: 6px 12px;
        }

        /* Badge Enhancements */
        .badge {
            font-weight: 600;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            letter-spacing: 0.3px;
        }

        /* Form Enhancements */
        .form-control, .form-select {
            border-radius: var(--radius-sm);
            border: 1px solid var(--admin-border);
            padding: 10px 14px;
            font-size: 0.92rem;
            transition: all 0.2s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--admin-primary);
            box-shadow: 0 0 0 3px rgba(13,110,253,0.15);
        }

        /* Navbar Enhancements */
        .navbar {
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-subtle);
            padding: 14px 20px;
        }

        /* Alert Enhancements */
        .alert {
            border-radius: var(--radius-md);
            border: none;
            padding: 14px 18px;
            font-weight: 500;
        }

        /* Responsive */
        @media (max-width: 768px) {
            #sidebar {
                margin-left: -260px;
            }

            #sidebar.active {
                margin-left: 0;
            }

            #content {
                margin-left: 0;
            }

            #content.active {
                margin-left: 260px;
            }
        }
    </style>
</head>

<body>