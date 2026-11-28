<?php

/**
 * Manage Products – TICO Industrial Equipment Admin
 * File: admin/products.php
 * 
 * Full-featured product management with multi-step wizard,
 * technical specs, pricing logic, media, and relationships.
 */
session_start();

// Auth check must run before any DB queries or file operations
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../auth.php");
    exit;
}

require_once '../config/database.php';

$current_page = 'products';
$msg = '';


$uploadDirImage = '../images/products/';
$uploadDirBrochure = '../assets/brochures/';

// Ensure directories exist
if (!is_dir($uploadDirImage)) mkdir($uploadDirImage, 0777, true);
if (!is_dir($uploadDirBrochure)) mkdir($uploadDirBrochure, 0777, true);

// ─── Handle Toggle Hide ──────────────────────────────────────
if (isset($_GET['toggle_hide'])) {
    $id = (int)$_GET['toggle_hide'];
    // Fetch current state first, then set the opposite explicitly
    $cur = $pdo->prepare("SELECT is_hidden FROM products WHERE product_id = ?");
    $cur->execute([$id]);
    $currentHidden = (int)($cur->fetchColumn() ?? 0);
    $newHidden = $currentHidden === 1 ? 0 : 1;
    $stmt = $pdo->prepare("UPDATE products SET is_hidden = ? WHERE product_id = ?");
    $stmt->execute([$newHidden, $id]);
    // Redirect to clear toggle_hide from the URL (prevents re-toggle on page refresh)
    header("Location: products.php");
    exit;
}

// ─── Handle Delete Request ───────────────────────────────────
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // Also clean up relations
    $pdo->prepare("DELETE FROM product_relations WHERE primary_product_id = ? OR related_product_id = ?")->execute([$id, $id]);
    $stmt = $pdo->prepare("DELETE FROM products WHERE product_id = ?");
    if ($stmt->execute([$id])) {
        $msg = "<div class='alert alert-success alert-dismissible fade show'><i class='fas fa-check-circle me-2'></i>Product deleted successfully.<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    }
}

// ─── Handle Add/Edit Products ────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'add';

    // Step 1: Core Info
    $name        = trim($_POST['product_name'] ?? '');
    $cat_id      = (int)($_POST['category_id'] ?? 0);
    $model       = trim($_POST['model'] ?? '') ?: null;
    $machine_type = trim($_POST['machine_type'] ?? '') ?: null;
    $is_system   = isset($_POST['is_system']) ? (int)$_POST['is_system'] : 1;
    $parent_id   = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;

    // Step 2: Technical Specs (Dynamic)
    $warranty_period = trim($_POST['warranty_period'] ?? '') ?: null;
    $desc            = trim($_POST['description'] ?? '') ?: null;
    $spec_names      = $_POST['spec_names'] ?? [];
    $spec_values     = $_POST['spec_values'] ?? [];

    // Step 3: Pricing
    $price_type = $_POST['price_type'] ?? 'Fixed';
    // Only allow Fixed or RFQ_Only
    if (!in_array($price_type, ['Fixed', 'RFQ_Only'])) $price_type = 'Fixed';
    $price         = ($price_type === 'RFQ_Only') ? 0.00 : (float)($_POST['price'] ?? 0);
    $shipping_price = (float)($_POST['shipping_price'] ?? 0);
    $is_featured    = isset($_POST['is_featured']) ? 1 : 0;

    // Approximate price for RFQ products
    $approximate_price = !empty($_POST['approximate_price']) ? (float)$_POST['approximate_price'] : null;
    if ($price_type !== 'RFQ_Only') $approximate_price = null;

    // Step 4: Media
    $video_url = trim($_POST['video_url'] ?? '') ?: null;

    // File handling — respect explicit remove flags
    $imageName    = !empty($_POST['remove_image'])    ? null : ($_POST['existing_image']        ?? null);
    $brochureName = !empty($_POST['remove_brochure']) ? null : ($_POST['existing_brochure']     ?? null);
    $brochureDate = !empty($_POST['remove_brochure']) ? null : ($_POST['existing_brochure_date'] ?? null);

    if (!empty($_FILES['image']['name'])) {
        $imgExt = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $imageName = 'prod_' . time() . '.' . $imgExt;
        move_uploaded_file($_FILES['image']['tmp_name'], $uploadDirImage . $imageName);
    }

    // Extra gallery images
    $extra_images = [];
    if (!empty($_FILES['extra_images']['name'][0])) {
        foreach ($_FILES['extra_images']['tmp_name'] as $i => $tmp) {
            if (!empty($tmp) && is_uploaded_file($tmp)) {
                $ext = strtolower(pathinfo($_FILES['extra_images']['name'][$i], PATHINFO_EXTENSION));
                $fname = 'gallery_' . time() . '_' . $i . '.' . $ext;
                if (move_uploaded_file($tmp, $uploadDirImage . $fname)) {
                    $extra_images[] = $fname;
                }
            }
        }
    }

    if (!empty($_FILES['brochure']['name'])) {
        $broExt = strtolower(pathinfo($_FILES['brochure']['name'], PATHINFO_EXTENSION));
        $brochureName = 'brochure_' . time() . '.' . $broExt;
        move_uploaded_file($_FILES['brochure']['tmp_name'], $uploadDirBrochure . $brochureName);
        $brochureDate = date('Y-m-d H:i:s');
    }

    $fields = [
        $cat_id,
        $parent_id,
        $is_system,
        $name,
        $model,
        $machine_type,
        $warranty_period,
        $desc,
        $price_type,
        $price,
        $shipping_price,
        $approximate_price,
        $imageName,
        $brochureName,
        $brochureDate,
        $video_url,
        $is_featured
    ];

    if ($action === 'add' && !empty($name) && $cat_id > 0) {
        $sql = "INSERT INTO products (
            category_id, parent_id, is_system, product_name, model, machine_type,
            warranty_period, description,
            price_type, price, shipping_price, approximate_price, image, brochure, brochure_updated_at, video_url, is_featured
        ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($fields);
        $new_id = $pdo->lastInsertId();

        // Save dynamic specs
        if (!empty($spec_names) && !empty($spec_values)) {
            $sStmt = $pdo->prepare("INSERT INTO product_specs (product_id, spec_name, spec_value, sort_order) VALUES (?, ?, ?, ?)");
            $order = 0;
            for ($i = 0; $i < count($spec_names); $i++) {
                $sname = trim($spec_names[$i] ?? '');
                $sval  = trim($spec_values[$i] ?? '');
                if ($sname !== '' && $sval !== '') {
                    $sStmt->execute([$new_id, $sname, $sval, $order++]);
                }
            }
        }

        // Save relations
        if (!empty($_POST['related_products'])) {
            $rStmt = $pdo->prepare("INSERT INTO product_relations (primary_product_id, related_product_id, relation_type) VALUES (?, ?, ?)");
            foreach ($_POST['related_products'] as $rid) {
                $rtype = $_POST['relation_type_' . $rid] ?? 'Recommended_Addon';
                $rStmt->execute([$new_id, (int)$rid, $rtype]);
            }
        }

        // Save extra gallery images
        if (!empty($extra_images)) {
            $giStmt = $pdo->prepare("INSERT INTO product_images (product_id, image_path, sort_order) VALUES (?, ?, ?)");
            foreach ($extra_images as $order => $gimg) {
                $giStmt->execute([$new_id, $gimg, $order + 1]);
            }
        }

        $msg = "<div class='alert alert-success alert-dismissible fade show'><i class='fas fa-check-circle me-2'></i>Product added successfully!<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    } elseif ($action === 'edit' && !empty($name) && !empty($_POST['product_id'])) {
        $pid = (int)$_POST['product_id'];

        // Verify product exists in products table
        $chk = $pdo->prepare("SELECT product_id FROM products WHERE product_id = ?");
        $chk->execute([$pid]);
        if (!$chk->fetchColumn()) {
            $msg = "<div class='alert alert-danger alert-dismissible fade show'><i class='fas fa-exclamation-circle me-2'></i>Error: The product you are trying to edit does not exist.<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
        } else {
            $fields[] = $pid;
            $sql = "UPDATE products SET
                category_id=?, parent_id=?, is_system=?, product_name=?, model=?, machine_type=?,
                warranty_period=?, description=?,
                price_type=?, price=?, shipping_price=?, approximate_price=?, image=?, brochure=?, brochure_updated_at=?, video_url=?, is_featured=?
                WHERE product_id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($fields);

            // Rebuild specs
            $pdo->prepare("DELETE FROM product_specs WHERE product_id = ?")->execute([$pid]);
            if (!empty($spec_names) && !empty($spec_values)) {
                $sStmt = $pdo->prepare("INSERT INTO product_specs (product_id, spec_name, spec_value, sort_order) VALUES (?, ?, ?, ?)");
                $order = 0;
                for ($i = 0; $i < count($spec_names); $i++) {
                    $sname = trim($spec_names[$i] ?? '');
                    $sval  = trim($spec_values[$i] ?? '');
                    if ($sname !== '' && $sval !== '') {
                        $sStmt->execute([$pid, $sname, $sval, $order++]);
                    }
                }
            }

            // Rebuild relations
            $pdo->prepare("DELETE FROM product_relations WHERE primary_product_id = ?")->execute([$pid]);
            if (!empty($_POST['related_products'])) {
                $rStmt = $pdo->prepare("INSERT INTO product_relations (primary_product_id, related_product_id, relation_type) VALUES (?, ?, ?)");
                foreach ($_POST['related_products'] as $rid) {
                    $rtype = $_POST['relation_type_' . $rid] ?? 'Recommended_Addon';
                    // Verify related product exists to prevent FK violation on product_relations_ibfk_2
                    $chkRid = $pdo->prepare("SELECT product_id FROM products WHERE product_id = ?");
                    $chkRid->execute([(int)$rid]);
                    if ($chkRid->fetchColumn()) {
                        $rStmt->execute([$pid, (int)$rid, $rtype]);
                    }
                }
            }

            // Append extra gallery images (keep existing, add new)
            if (!empty($extra_images)) {
                $maxOrder = $pdo->prepare("SELECT COALESCE(MAX(sort_order),0) FROM product_images WHERE product_id=?");
                $maxOrder->execute([$pid]);
                $startOrder = (int)$maxOrder->fetchColumn() + 1;
                $giStmt = $pdo->prepare("INSERT INTO product_images (product_id, image_path, sort_order) VALUES (?, ?, ?)");
                foreach ($extra_images as $order => $gimg) {
                    $giStmt->execute([$pid, $gimg, $startOrder + $order]);
                }
            }

            // Delete gallery images flagged for removal
            if (!empty($_POST['delete_gallery_paths']) && is_array($_POST['delete_gallery_paths'])) {
                $delStmt = $pdo->prepare("DELETE FROM product_images WHERE product_id = ? AND image_path = ?");
                foreach ($_POST['delete_gallery_paths'] as $dpath) {
                    $safe = basename($dpath);
                    $delStmt->execute([$pid, $safe]);
                    $full = $uploadDirImage . $safe;
                    if (file_exists($full)) @unlink($full);
                }
            }

            $msg = "<div class='alert alert-info alert-dismissible fade show'><i class='fas fa-check-circle me-2'></i>Product updated successfully!<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
        }
    }
}

// ─── Fetch Data ──────────────────────────────────────────────
$categories = $pdo->query("SELECT * FROM categories ORDER BY category_name ASC")->fetchAll();
$allProducts = $pdo->query("SELECT product_id, product_name, is_system, parent_id FROM products ORDER BY product_name ASC")->fetchAll();
$parentSystems = array_filter($allProducts, function ($p) {
    return $p['is_system'] == 1;
});

// Filtering
$f_type      = $_GET['f_type'] ?? '';
$f_category  = $_GET['f_category'] ?? '';
$f_search    = $_GET['f_search'] ?? '';

$query = "SELECT p.*, c.category_name FROM products p JOIN categories c ON p.category_id = c.category_id WHERE 1=1";
$params = [];

if ($f_type !== '') {
    $query .= " AND p.is_system = ?";
    $params[] = (int)$f_type;
}
if ($f_category) {
    $query .= " AND p.category_id = ?";
    $params[] = (int)$f_category;
}
if ($f_search) {
    $query .= " AND (p.product_name LIKE ? OR p.model LIKE ?)";
    $params[] = "%$f_search%";
    $params[] = "%$f_search%";
}
$query .= " ORDER BY p.product_id DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Relations map
$relations = $pdo->query("SELECT * FROM product_relations")->fetchAll();
$relMap = [];
foreach ($relations as $r) {
    $relMap[$r['primary_product_id']][] = [
        'id' => $r['related_product_id'],
        'type' => $r['relation_type']
    ];
}

// Specs map for the edit wizard
$specsMap = [];
try {
    $specsRows = $pdo->query("SELECT product_id, spec_name, spec_value FROM product_specs ORDER BY sort_order ASC")->fetchAll();
    foreach ($specsRows as $s) {
        $specsMap[(int)$s['product_id']][] = [
            'name' => $s['spec_name'],
            'value' => $s['spec_value']
        ];
    }
} catch (PDOException $e) { /* table may not exist yet */ }

// Gallery images map for the edit wizard
$galleryMap = [];
try {
    $galRows = $pdo->query("SELECT product_id, image_path FROM product_images ORDER BY sort_order ASC")->fetchAll();
    foreach ($galRows as $g) {
        $galleryMap[(int)$g['product_id']][] = $g['image_path'];
    }
} catch (PDOException $e) { /* table may not exist yet */ }

// Product count stats
$totalProducts = count($products);
$systemCount = count(array_filter($products, fn($p) => $p['is_system'] == 1));
$componentCount = $totalProducts - $systemCount;

include_once 'includes/header.php';
include_once 'includes/sidebar.php';
?>

<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
<style>
    /* Summernote fix for wizard */
    .note-modal { z-index: 2050 !important; }
    .note-modal-backdrop { z-index: 2045 !important; }
    .note-editor.note-frame.fullscreen { z-index: 2040 !important; background: #fff; }
    .note-editable table { margin-left: auto !important; margin-right: auto !important; }
    /* ─── Product Management Styles ─────────────────────────────── */
    .pm-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 24px;
    }

    .pm-header h3 {
        font-size: 1.5rem;
        font-weight: 700;
        color: #1a1d2e;
        margin: 0;
    }

    .pm-header p {
        margin: 2px 0 0;
        color: #718096;
        font-size: 0.88rem;
    }

    /* Stats Row */
    .stat-pills {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .stat-pill {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 20px;
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.06);
        min-width: 140px;
    }

    .stat-pill .sp-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
    }

    .stat-pill .sp-icon.blue {
        background: rgba(13, 110, 253, 0.1);
        color: #0d6efd;
    }

    .stat-pill .sp-icon.green {
        background: rgba(25, 135, 84, 0.1);
        color: #198754;
    }

    .stat-pill .sp-icon.orange {
        background: rgba(255, 153, 0, 0.1);
        color: #ff9900;
    }

    .stat-pill .sp-num {
        font-size: 1.25rem;
        font-weight: 700;
        color: #1a1d2e;
        line-height: 1;
    }

    .stat-pill .sp-label {
        font-size: 0.75rem;
        color: #718096;
    }

    /* Filter Bar */
    .filter-bar {
        background: #fff;
        border-radius: 12px;
        padding: 16px 20px;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.06);
        margin-bottom: 20px;
        display: flex;
        gap: 10px;
        align-items: center;
        flex-wrap: wrap;
    }

    .filter-bar .form-select,
    .filter-bar .form-control {
        max-width: 180px;
        font-size: 0.85rem;
        padding: 8px 12px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
    }

    .filter-bar .form-control {
        max-width: 220px;
    }

    /* Product Table */
    .products-card {
        border-radius: 14px;
        overflow: hidden;
    }

    .products-card .card-body {
        padding: 0;
    }

    .p-table {
        margin: 0;
    }

    .p-table thead th {
        background: #f7f8fc;
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        color: #64748b;
        padding: 14px 16px;
        border-bottom: 1px solid #e2e8f0;
        font-weight: 600;
        white-space: nowrap;
    }

    .p-table tbody td {
        padding: 14px 16px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
    }

    .p-table tbody tr {
        transition: background 0.15s;
    }

    .p-table tbody tr:hover {
        background: #f8faff;
    }

    .prod-thumb {
        width: 48px;
        height: 48px;
        border-radius: 10px;
        object-fit: cover;
        border: 2px solid #f1f5f9;
    }

    .prod-thumb-placeholder {
        width: 48px;
        height: 48px;
        border-radius: 10px;
        background: #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #94a3b8;
        font-size: 1.1rem;
    }

    .prod-name {
        font-weight: 600;
        color: #1e293b;
        font-size: 0.92rem;
    }

    .prod-model {
        font-size: 0.78rem;
        color: #94a3b8;
    }

    .prod-throughput {
        font-size: 0.78rem;
        color: #16a34a;
        font-weight: 600;
    }

    /* Badges */
    .badge-system {
        background: linear-gradient(135deg, #0d9488, #14b8a6);
        color: #fff;
    }

    .badge-component {
        background: linear-gradient(135deg, #8b5cf6, #a78bfa);
        color: #fff;
    }

    .badge-fixed {
        background: #e2e8f0;
        color: #475569;
    }

    .badge-rfq {
        background: linear-gradient(135deg, #ea580c, #f97316);
        color: #fff;
    }

    /* Featured Star */
    .feat-btn {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        border: none;
        background: none;
        font-size: 1.1rem;
        cursor: pointer;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .feat-btn:hover {
        transform: scale(1.2);
    }

    .feat-btn.on {
        color: #f59e0b;
    }

    .feat-btn.off {
        color: #cbd5e1;
    }

    .price-val {
        font-weight: 700;
        font-size: 0.95rem;
        color: #1e293b;
    }

    /* Action Buttons */
    .act-btn {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        border: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.82rem;
        cursor: pointer;
        transition: all 0.2s;
    }

    .act-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 3px 8px rgba(0, 0, 0, 0.12);
    }

    .act-edit {
        background: #eff6ff;
        color: #2563eb;
    }

    .act-delete {
        background: #fef2f2;
        color: #dc2626;
    }

    /* ─── WIZARD MODAL ───────────────────────────────────────────── */
    .wizard-overlay {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 2000;
        background: rgba(15, 23, 42, 0.6);
        backdrop-filter: blur(4px);
        animation: fadeIn 0.25s;
    }

    .wizard-overlay.active {
        display: flex;
        align-items: flex-start;
        justify-content: center;
        padding: 30px 16px;
        overflow-y: auto;
    }

    @keyframes fadeIn {
        from {
            opacity: 0
        }

        to {
            opacity: 1
        }
    }

    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(24px)
        }

        to {
            opacity: 1;
            transform: translateY(0)
        }
    }

    .wizard-panel {
        background: #fff;
        border-radius: 16px;
        width: 100%;
        max-width: 860px;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
        animation: slideUp 0.3s ease-out;
        overflow: hidden;
    }

    .wizard-top {
        background: linear-gradient(135deg, #0f172a, #1e293b);
        color: #fff;
        padding: 24px 28px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .wizard-top h4 {
        margin: 0;
        font-size: 1.15rem;
        font-weight: 700;
    }

    .wizard-close {
        background: rgba(255, 255, 255, 0.1);
        border: none;
        color: #fff;
        width: 36px;
        height: 36px;
        border-radius: 10px;
        font-size: 1.1rem;
        cursor: pointer;
        transition: background 0.2s;
    }

    .wizard-close:hover {
        background: rgba(255, 255, 255, 0.2);
    }

    /* Step Indicator */
    .step-bar {
        display: flex;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        overflow-x: auto;
    }

    .step-tab {
        flex: 1;
        text-align: center;
        padding: 14px 12px;
        font-size: 0.82rem;
        font-weight: 600;
        color: #94a3b8;
        cursor: pointer;
        border-bottom: 3px solid transparent;
        transition: all 0.2s;
        white-space: nowrap;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }

    .step-tab .step-num {
        width: 22px;
        height: 22px;
        border-radius: 50%;
        background: #e2e8f0;
        color: #64748b;
        font-size: 0.72rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
    }

    .step-tab.active {
        color: #0f172a;
        border-bottom-color: #2563eb;
    }

    .step-tab.active .step-num {
        background: #2563eb;
        color: #fff;
    }

    .step-tab.done {
        color: #16a34a;
    }

    .step-tab.done .step-num {
        background: #16a34a;
        color: #fff;
    }

    /* Step Panels */
    .step-panel {
        display: none;
        padding: 28px;
    }

    .step-panel.active {
        display: block;
        animation: fadeIn 0.3s;
    }

    .step-panel h6 {
        font-size: 0.95rem;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 18px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .step-panel h6 i {
        color: #2563eb;
    }

    .field-group {
        margin-bottom: 16px;
    }

    .field-group label {
        font-size: 0.82rem;
        font-weight: 600;
        color: #475569;
        margin-bottom: 6px;
        display: block;
    }

    .field-group label .req {
        color: #ef4444;
    }

    .field-group .form-control,
    .field-group .form-select {
        border-radius: 8px;
        border: 1.5px solid #e2e8f0;
        padding: 10px 14px;
        font-size: 0.9rem;
        transition: border-color 0.2s, box-shadow 0.2s;
    }

    .field-group .form-control:focus,
    .field-group .form-select:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
    }

    .field-group .hint {
        font-size: 0.75rem;
        color: #94a3b8;
        margin-top: 4px;
    }

    .spec-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
    }

    @media(max-width:600px) {
        .spec-grid {
            grid-template-columns: 1fr;
        }
    }

    /* Pricing Cards — only 2 options */
    .pricing-options {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        margin-bottom: 20px;
    }

    @media(max-width:600px) {
        .pricing-options {
            grid-template-columns: 1fr;
        }
    }

    .pricing-opt {
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 16px;
        cursor: pointer;
        transition: all 0.2s;
    }

    .pricing-opt:hover {
        border-color: #93c5fd;
    }

    .pricing-opt.selected {
        border-color: #2563eb;
        background: #eff6ff;
    }

    .pricing-opt input[type="radio"] {
        display: none;
    }

    .pricing-opt .po-title {
        font-weight: 700;
        font-size: 0.88rem;
        color: #1e293b;
    }

    .pricing-opt .po-desc {
        font-size: 0.75rem;
        color: #64748b;
        margin-top: 2px;
    }

    .price-warning {
        background: #fef3c7;
        border: 1px solid #fcd34d;
        border-radius: 8px;
        padding: 10px 14px;
        font-size: 0.82rem;
        color: #92400e;
        display: none;
        margin-top: 10px;
    }

    .price-warning i {
        margin-right: 6px;
    }

    /* Wizard Footer */
    .wizard-footer {
        padding: 16px 28px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .wizard-footer .btn {
        border-radius: 10px;
        padding: 10px 24px;
        font-weight: 600;
        font-size: 0.88rem;
    }

    /* Related products section */
    .rel-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        max-height: 200px;
        overflow-y: auto;
        padding: 4px;
    }

    @media(max-width:600px) {
        .rel-grid {
            grid-template-columns: 1fr;
        }
    }

    .rel-item {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px 12px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        font-size: 0.82rem;
        cursor: pointer;
        transition: all 0.15s;
    }

    .rel-item:hover {
        background: #f0f9ff;
        border-color: #93c5fd;
    }

    .rel-item.checked {
        background: #eff6ff;
        border-color: #2563eb;
    }

    .rel-item input[type="checkbox"] {
        accent-color: #2563eb;
    }

    /* Image preview */
    .img-preview-box {
        width: 100%;
        max-width: 200px;
        aspect-ratio: 1;
        border-radius: 12px;
        border: 2px dashed #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        background: #f8fafc;
    }

    .img-preview-box img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .img-preview-box .placeholder-icon {
        font-size: 2.5rem;
        color: #cbd5e1;
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 60px 20px;
    }

    .empty-state i {
        font-size: 3rem;
        color: #cbd5e1;
        margin-bottom: 16px;
    }

    .empty-state h5 {
        color: #64748b;
        font-weight: 600;
    }

    .empty-state p {
        color: #94a3b8;
        font-size: 0.88rem;
    }
</style>

<!-- Page Header -->
<div class="pm-header">
    <div>
        <h3><i class="fas fa-boxes-stacked me-2" style="color:#2563eb"></i>Product Management</h3>
        <p>Manage your industrial equipment catalog, specs, and pricing</p>
    </div>
    <button class="btn btn-primary" onclick="openWizard()" style="border-radius:10px;padding:10px 24px;font-weight:600;">
        <i class="fas fa-plus me-2"></i>Add New Product
    </button>
</div>

<?= $msg ?>

<!-- Stats -->
<div class="stat-pills">
    <div class="stat-pill">
        <div class="sp-icon blue"><i class="fas fa-boxes-stacked"></i></div>
        <div>
            <div class="sp-num"><?= $totalProducts ?></div>
            <div class="sp-label">Total Products</div>
        </div>
    </div>
    <div class="stat-pill">
        <div class="sp-icon green"><i class="fas fa-industry"></i></div>
        <div>
            <div class="sp-num"><?= $systemCount ?></div>
            <div class="sp-label">Systems</div>
        </div>
    </div>
    <div class="stat-pill">
        <div class="sp-icon orange"><i class="fas fa-puzzle-piece"></i></div>
        <div>
            <div class="sp-num"><?= $componentCount ?></div>
            <div class="sp-label">Components</div>
        </div>
    </div>
</div>

<!-- Filter Bar -->
<form class="filter-bar" method="GET" id="filterForm">
    <i class="fas fa-filter" style="color:#94a3b8"></i>
    <input type="text" class="form-control" name="f_search" placeholder="Search name or model..." value="<?= htmlspecialchars($f_search) ?>">
    <select class="form-select" name="f_category" onchange="this.form.submit()">
        <option value="">All Categories</option>
        <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['category_id'] ?>" <?= $f_category == $cat['category_id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['category_name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select class="form-select" name="f_type" onchange="this.form.submit()">
        <option value="">All Types</option>
        <option value="1" <?= $f_type === '1' ? 'selected' : '' ?>>Master Systems</option>
        <option value="0" <?= $f_type === '0' ? 'selected' : '' ?>>Components</option>
    </select>
    <button type="submit" class="btn btn-sm btn-outline-primary" style="border-radius:8px"><i class="fas fa-search me-1"></i>Search</button>
    <?php if ($f_search || $f_category || $f_type !== ''): ?>
        <a href="products.php" class="btn btn-sm btn-outline-secondary" style="border-radius:8px"><i class="fas fa-times me-1"></i>Clear</a>
    <?php endif; ?>
</form>

<!-- Products Table -->
<div class="card products-card">
    <div class="card-body">
        <?php if (empty($products)): ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h5>No products found</h5>
                <p>Try adjusting your filters or add a new product.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table p-table" id="productsTable">
                    <thead>
                        <tr>
                            <th style="width:60px"></th>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Type</th>
                            <th>Pricing</th>
                            <th>Shipping (MYR)</th>
                            <th>Featured</th>
                            <th style="width:120px">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $p): ?>
                            <?php
                            if (!empty($p['description'])) {
                                $base_path = str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'])));
                                if ($base_path === '/' || $base_path === '\\') $base_path = '';
                                $p['description'] = preg_replace('#src="[^"]*/images/products/descriptions/#i', 'src="' . $base_path . '/images/products/descriptions/', $p['description']);
                            }
                            ?>
                            <tr style="<?= $p['is_hidden'] ? 'opacity:0.6;background:#fff8f8;' : '' ?>">
                                <td>
                                    <?php if ($p['image']): ?>
                                        <img src="../images/products/<?= htmlspecialchars($p['image']) ?>" alt="" class="prod-thumb">
                                    <?php else: ?>
                                        <div class="prod-thumb-placeholder"><i class="fas fa-image"></i></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="prod-name">
                                        <?= htmlspecialchars($p['product_name']) ?>
                                        <?php if ($p['is_hidden']): ?>
                                            <span class="badge bg-danger ms-2" style="font-size:0.65rem;">Hidden</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($p['model']): ?><div class="prod-model"><?= htmlspecialchars($p['model']) ?></div><?php endif; ?>
                                </td>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars($p['category_name']) ?></span></td>
                                <td>
                                    <span class="badge <?= $p['is_system'] ? 'badge-system' : 'badge-component' ?>">
                                        <?= $p['is_system'] ? 'System' : 'Component' ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    $pt = $p['price_type'];
                                    $badgeCls = match ($pt) {
                                        'RFQ_Only'     => 'badge-rfq',
                                        'Starting_From' => 'badge-starting',
                                        'Per_Bird'     => 'badge-rfq',
                                        default        => 'badge-fixed'
                                    };
                                    ?>
                                    <span class="badge <?= $badgeCls ?>"><?= str_replace('_', ' ', $pt) ?></span>
                                    <?php if ($pt !== 'RFQ_Only' && $p['price'] > 0): ?>
                                        <div class="price-val mt-1">SDG <?= number_format($p['price'], 2) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php $sp = (float)($p['shipping_price'] ?? 0); ?>
                                    <?php if ($sp > 0): ?>
                                        <span style="font-size:0.85rem;font-weight:600;color:#0d6efd">SDG <?= number_format($sp, 2) ?></span>
                                    <?php else: ?>
                                        <span style="font-size:0.78rem;color:#94a3b8">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="feat-btn <?= $p['is_featured'] ? 'on' : 'off' ?>"
                                        id="feat-<?= $p['product_id'] ?>"
                                        onclick="toggleFeatured(<?= $p['product_id'] ?>)"
                                        title="<?= $p['is_featured'] ? 'Remove from homepage' : 'Feature on homepage' ?>">
                                        <i class="fas fa-star"></i>
                                    </button>
                                </td>
                                <td>
                                    <?php $safeP = htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8'); ?>
                                    <?php if ($p['is_hidden']): ?>
                                    <a href="products.php?toggle_hide=<?= $p['product_id'] ?>" class="act-btn" 
                                       style="background:#fff3cd;color:#856404;border:1px solid #ffc107;" 
                                       title="Click to show this product">
                                        <i class="fas fa-eye-slash"></i>
                                    </a>
                                    <?php else: ?>
                                    <a href="products.php?toggle_hide=<?= $p['product_id'] ?>" class="act-btn" 
                                       style="background:#e8f5e9;color:#2e7d32;" 
                                       title="Click to hide this product">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?php endif; ?>
                                    <button class="act-btn act-edit" onclick='editProduct(<?= $safeP ?>)' title="Edit">
                                        <i class="fas fa-pen-to-square"></i>
                                    </button>
                                    <a href="products.php?delete=<?= $p['product_id'] ?>" class="act-btn act-delete" onclick="return confirm('Delete this product permanently?')" title="Delete">
                                        <i class="fas fa-trash-can"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════════ -->
<!--  WIZARD MODAL                                              -->
<!-- ═══════════════════════════════════════════════════════════ -->
<div class="wizard-overlay" id="wizardOverlay">
    <div class="wizard-panel">
        <!-- Top Bar -->
        <div class="wizard-top">
            <h4 id="wizardTitle"><i class="fas fa-plus-circle me-2"></i>Add New Product</h4>
            <button class="wizard-close" onclick="closeWizard()"><i class="fas fa-times"></i></button>
        </div>

        <!-- Step Bar -->
        <div class="step-bar">
            <div class="step-tab active" data-step="1" onclick="goStep(1)">
                <span class="step-num">1</span> Core Info
            </div>
            <div class="step-tab" data-step="2" onclick="goStep(2)">
                <span class="step-num">2</span> Technical Specs
            </div>
            <div class="step-tab" data-step="3" onclick="goStep(3)">
                <span class="step-num">3</span> Pricing
            </div>
            <div class="step-tab" data-step="4" onclick="goStep(4)">
                <span class="step-num">4</span> Media & Docs
            </div>
        </div>

        <form action="products.php" method="POST" enctype="multipart/form-data" id="productForm">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="product_id" id="productId">
            <input type="hidden" name="existing_image" id="existingImage">
            <input type="hidden" name="remove_image" id="removeImageFlag" value="">
            <div id="deleteGalleryInputs"></div>

            <!-- ═══ STEP 1: Core Info ══════════════════════════════ -->
            <div class="step-panel active" data-step="1">
                <h6><i class="fas fa-cube"></i> Core Product Information</h6>

                <div class="spec-grid">
                    <div class="field-group" style="grid-column:span 2">
                        <label>Product Name <span class="req">*</span></label>
                        <input type="text" class="form-control" name="product_name" id="product_name" required placeholder="e.g. Industrial Chicken Plucker Machine">
                    </div>
                    <div class="field-group">
                        <label>Model Number</label>
                        <input type="text" class="form-control" name="model" id="model" placeholder="e.g. CP-5000">
                    </div>
                    <div class="field-group">
                        <label>Machine Type</label>
                        <input type="text" class="form-control" name="machine_type" id="machine_type" placeholder="e.g. Feather Removal Unit">
                    </div>
                    <div class="field-group">
                        <label>Category <span class="req">*</span></label>
                        <select class="form-select" name="category_id" id="category_id" required>
                            <option value="">Select category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['category_id'] ?>"><?= htmlspecialchars($cat['category_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field-group">
                        <label>Product Type</label>
                        <select class="form-select" name="is_system" id="is_system" onchange="toggleParentField()">
                            <option value="1">Complete System / Machine</option>
                            <option value="0">Sub-Component / Part</option>
                        </select>
                    </div>
                    <div class="field-group" id="parentFieldWrap" style="display:none">
                        <label>Parent System</label>
                        <select class="form-select" name="parent_id" id="parent_id">
                            <option value="">Standalone</option>
                            <?php foreach ($parentSystems as $ps): ?>
                                <option value="<?= $ps['product_id'] ?>"><?= htmlspecialchars($ps['product_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="hint">Which system does this component belong to?</div>
                    </div>
                </div>

                <!-- Related Products -->
                <div class="field-group mt-3">
                    <label><i class="fas fa-link me-1" style="color:#8b5cf6"></i>Related Equipment <span style="font-weight:400;color:#94a3b8">(optional)</span></label>
                    <div class="hint mb-2">Select products that are commonly used alongside this one.</div>
                    <div class="rel-grid" id="relGrid">
                        <?php foreach ($allProducts as $ap): ?>
                            <label class="rel-item" data-pid="<?= $ap['product_id'] ?>">
                                <input type="checkbox" name="related_products[]" value="<?= $ap['product_id'] ?>">
                                <span><?= htmlspecialchars($ap['product_name']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- ═══ STEP 2: Key attributes ════════════════════════ -->
            <div class="step-panel" data-step="2">
                <h6><i class="fas fa-cogs"></i> Key attributes</h6>



                <datalist id="specSuggestions">
                    <option value="Service Life">
                    <option value="Machine Type">
                    <option value="Throughput Rate">
                    <option value="Capacity">
                    <option value="Power Requirement">
                    <option value="Material">
                    <option value="Dimensions">
                    <option value="Weight">
                    <option value="Voltage">
                    <option value="Country of Origin">
                    <option value="Operating Temperature">
                    <option value="Certification">
                </datalist>

                <div id="dynamicSpecsContainer" style="display: flex; flex-direction: column; gap: 12px; margin-bottom: 16px;">
                    <!-- Spec rows will be inserted here -->
                </div>
                
                <button type="button" class="btn btn-outline-primary mb-4" onclick="addSpecRow()" style="border-radius: 8px; padding: 6px 14px; font-size: 0.85rem;">
                    <i class="fas fa-plus"></i> Add Attribute
                </button>

                <div class="spec-grid">
                    <div class="field-group">
                        <label>Warranty Period</label>
                        <select class="form-select" name="warranty_period" id="warranty_period">
                            <option value="">No Warranty</option>
                            <option value="1 Year">1 Year</option>
                        </select>
                    </div>
                </div>


                <div class="field-group">
                    <label>Full Description</label>
                    <textarea class="form-control" name="description" id="description" rows="4" placeholder="Detailed product description for buyers..."></textarea>
                </div>
            </div>

            <!-- ═══ STEP 3: Pricing ════════════════════════════════ -->
            <div class="step-panel" data-step="3">
                <h6><i class="fas fa-tags"></i> Pricing Strategy</h6>

                <div class="pricing-options">
                    <label class="pricing-opt selected" onclick="selectPricing(this,'Fixed')">
                        <input type="radio" name="price_type" value="Fixed" checked>
                        <div class="po-title"><i class="fas fa-tag me-1" style="color:#64748b"></i> Fixed Price</div>
                        <div class="po-desc">A set price displayed to the buyer on the product page</div>
                    </label>
                    <label class="pricing-opt" onclick="selectPricing(this,'RFQ_Only')">
                        <input type="radio" name="price_type" value="RFQ_Only">
                        <div class="po-title"><i class="fas fa-envelope me-1" style="color:#ea580c"></i> RFQ Only</div>
                        <div class="po-desc">Price hidden — buyers must submit a Request for Quote</div>
                    </label>
                </div>

                <div class="field-group" id="priceFieldWrap">
                    <label>Price (SDG) <span class="req">*</span></label>
                    <input type="number" step="0.01" class="form-control" name="price" id="price" value="0.00" style="max-width:280px;font-size:1.1rem;font-weight:700">
                </div>
                <div class="price-warning" id="priceWarning">
                    <i class="fas fa-triangle-exclamation"></i>
                    This price seems low for a complete system. Industrial systems typically start at SDG 1,000+. Consider using "RFQ Only" pricing.
                </div>

                <!-- Shipping Price -->
                <div class="field-group mt-3" style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:16px;">
                    <label style="color:#1d4ed8"><i class="fas fa-truck me-2"></i>Shipping / Freight Estimate <span style="font-weight:400;color:#64748b">(MYR)</span></label>
                    <input type="number" step="0.01" min="0" class="form-control" name="shipping_price" id="shipping_price" value="0.00" style="max-width:220px;font-size:1rem;font-weight:600">
                    <div class="hint" style="margin-top:6px;"><i class="fas fa-info-circle"></i> Set to <strong>0</strong> to show "Contact for shipping" instead of a price. Displayed in MYR on the checkout summary.</div>
                </div>

                <!-- Approximate Price Field (shown only for RFQ_Only) -->
                <div class="field-group" id="approxPriceWrap" style="display:none;margin-top:16px;">
                    <label><i class="fas fa-tag me-2" style="color:#059669"></i>Approximate / Target Price (Optional)</label>
                    <input type="number" step="0.01" class="form-control" name="approximate_price" id="approximate_price" value="" style="max-width:280px;" placeholder="Enter estimated price for reference">
                    <div class="hint" style="margin-top:8px;"><i class="fas fa-info-circle"></i> Shown to customers as a rough estimate. They still submit a formal RFQ.</div>
                </div>

                <!-- Featured on Homepage -->
                <div class="field-group mt-3" style="background:#fefce8;border:1px solid #fde68a;border-radius:10px;padding:16px;">
                    <label style="color:#92400e;display:flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="checkbox" name="is_featured" id="is_featured" value="1" style="width:18px;height:18px;accent-color:#f59e0b;">
                        <i class="fas fa-star" style="color:#f59e0b;"></i> Feature this product on the Homepage
                    </label>
                    <div class="hint" style="margin-top:6px;">Featured products appear in the <strong>"Featured Products"</strong> section on the TICO homepage.</div>
                </div>
            </div>

            <!-- ═══ STEP 4: Media & Documents ═════════════════════ -->
            <div class="step-panel" data-step="4">
                <h6><i class="fas fa-photo-film"></i> Media & Documentation</h6>

                <div class="spec-grid">
                    <div>
                        <div class="field-group">
                            <label>Product Image <span style="color:#999;font-weight:400;">(Main / Cover)</span></label>
                            <input type="file" class="form-control" name="image" id="image" accept="image/*" onchange="previewImage(this)">
                            <div class="hint" id="imgHint" style="display:none;display:flex;align-items:center;gap:8px;"></div>
                        </div>
                        <div class="img-preview-box mt-2" id="imgPreview">
                            <i class="fas fa-image placeholder-icon"></i>
                        </div>
                        <div class="field-group mt-3">
                            <label><i class="fas fa-images me-1" style="color:#6366f1"></i> Extra Gallery Images <span style="color:#999;font-weight:400;">(Optional · Max 10)</span></label>
                            <div id="existingGalleryRow" style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:8px;"></div>
                            <input type="file" class="form-control" name="extra_images[]" accept="image/*" multiple id="extraImages" onchange="previewExtraImages(this)">
                            <div class="hint"><i class="fas fa-info-circle"></i> These appear in the vertical thumbnail strip on the product detail page.</div>
                            <div id="extraPreviewRow" style="display:flex;gap:6px;flex-wrap:wrap;margin-top:8px;"></div>
                        </div>
                    </div>
                    <div>
                        <div class="field-group">
                            <label>Video Demo URL</label>
                            <input type="url" class="form-control" name="video_url" id="video_url" placeholder="YouTube or Vimeo embed URL">
                            <div class="hint">Embed-friendly URL of the equipment in operation.</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Wizard Footer -->
            <div class="wizard-footer">
                <button type="button" class="btn btn-outline-secondary" id="btnPrev" onclick="prevStep()" style="display:none">
                    <i class="fas fa-arrow-left me-2"></i>Back
                </button>
                <div></div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-primary" id="btnNext" onclick="nextStep()">
                        Next <i class="fas fa-arrow-right ms-2"></i>
                    </button>
                    <button type="submit" class="btn btn-success" id="btnSubmit" style="display:none">
                        <i class="fas fa-check me-2"></i><span id="btnSubmitText">Save Product</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>
<script>
    $(document).ready(function() {
        $('#description').summernote({
            height: 300,
            dialogsInBody: true,
            placeholder: 'Detailed product description for buyers...',
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'underline', 'clear']],
                ['fontname', ['fontname']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['table', ['table']],
                ['insert', ['link', 'picture']],
                ['view', ['fullscreen', 'help']]
            ],
            callbacks: {
                onImageUpload: function(files) {
                    for (let i = 0; i < files.length; i++) {
                        uploadImage(files[i]);
                    }
                }
            }
        });

        function uploadImage(file) {
            let data = new FormData();
            data.append("file", file);
            $.ajax({
                url: 'upload_description_image.php',
                cache: false,
                contentType: false,
                processData: false,
                data: data,
                type: "post",
                success: function(url) {
                    url = (url || '').trim();
                    // The server returns a host-relative URL on success (starts with /…).
                    // Anything else is an error string we shouldn't insert as an image src.
                    var isUrl = /^https?:\/\//i.test(url) || /^\/.*\.(jpg|jpeg|png|gif|webp)$/i.test(url);
                    if (!isUrl) {
                        alert('Image upload failed: ' + (url || 'unexpected response'));
                        return;
                    }
                    var image = $('<img>').attr('src', url).attr('style', 'max-width:100%;height:auto;');
                    $('#description').summernote("insertNode", image[0]);
                },
                error: function(xhr) {
                    var msg = (xhr.responseText || '').trim() || 'network error';
                    alert('Error uploading image: ' + msg);
                }
            });
        }
    });
    /* ═══════════════════════════════════════════════════════════════
   WIZARD LOGIC
   ═══════════════════════════════════════════════════════════════ */
    const relMap     = <?= json_encode($relMap) ?>;
    const galleryMap = <?= json_encode($galleryMap) ?>;
    const specsMap   = <?= json_encode($specsMap) ?>;
    let currentStep = 1;
    const totalSteps = 4;

    function openWizard() {
        resetForm();
        document.getElementById('wizardOverlay').classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeWizard() {
        document.getElementById('wizardOverlay').classList.remove('active');
        document.body.style.overflow = '';
    }

    // Close on overlay click
    document.getElementById('wizardOverlay').addEventListener('click', function(e) {
        if (e.target === this) closeWizard();
    });

    function goStep(n) {
        // Validate step 1 before leaving
        if (currentStep === 1 && n > 1) {
            const name = document.getElementById('product_name').value.trim();
            const cat = document.getElementById('category_id').value;
            if (!name || !cat) {
                document.getElementById('product_name').focus();
                return;
            }
        }

        currentStep = n;
        // Update panels
        document.querySelectorAll('.step-panel').forEach(p => p.classList.remove('active'));
        document.querySelector(`.step-panel[data-step="${n}"]`).classList.add('active');

        // Update tabs
        document.querySelectorAll('.step-tab').forEach(t => {
            const s = parseInt(t.dataset.step);
            t.classList.remove('active', 'done');
            if (s === n) t.classList.add('active');
            else if (s < n) t.classList.add('done');
        });

        // Button visibility
        document.getElementById('btnPrev').style.display = n > 1 ? '' : 'none';
        document.getElementById('btnNext').style.display = n < totalSteps ? '' : 'none';
        document.getElementById('btnSubmit').style.display = n === totalSteps ? '' : 'none';

        // Scroll wizard to top
        document.querySelector('.wizard-panel').scrollTop = 0;
    }

    function nextStep() {
        if (currentStep < totalSteps) goStep(currentStep + 1);
    }

    function prevStep() {
        if (currentStep > 1) goStep(currentStep - 1);
    }

    function toggleParentField() {
        const v = document.getElementById('is_system').value;
        document.getElementById('parentFieldWrap').style.display = v === '0' ? '' : 'none';
        if (v === '1') document.getElementById('parent_id').value = '';
    }

    /* Pricing */
    function selectPricing(el, val) {
        document.querySelectorAll('.pricing-opt').forEach(o => o.classList.remove('selected'));
        el.classList.add('selected');
        el.querySelector('input[type="radio"]').checked = true;

        const priceField = document.getElementById('price');
        const priceWrap = document.getElementById('priceFieldWrap');
        const approxPriceWrap = document.getElementById('approxPriceWrap');

        if (val === 'RFQ_Only') {
            priceWrap.style.opacity = '0.4';
            priceField.disabled = true;
            priceField.value = '0';
            approxPriceWrap.style.display = 'block';
        } else {
            priceWrap.style.opacity = '1';
            priceField.disabled = false;
            approxPriceWrap.style.display = 'none';
        }
        checkPriceWarning();
    }

    document.getElementById('price').addEventListener('input', checkPriceWarning);

    function checkPriceWarning() {
        const price = parseFloat(document.getElementById('price').value) || 0;
        const isSystem = document.getElementById('is_system').value === '1';
        const isRFQ = document.querySelector('input[name="price_type"]:checked')?.value === 'RFQ_Only';
        const warn = document.getElementById('priceWarning');
        warn.style.display = (isSystem && !isRFQ && price > 0 && price < 1000) ? 'block' : 'none';
    }

    /* Image Preview (main) */
    function previewImage(input) {
        const box = document.getElementById('imgPreview');
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                box.innerHTML = '<img src="' + e.target.result + '">';
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    /* Extra Gallery Images Preview */
    function previewExtraImages(input) {
        const row = document.getElementById('extraPreviewRow');
        row.innerHTML = '';
        if (input.files) {
            Array.from(input.files).slice(0, 10).forEach(file => {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.style.cssText = 'width:56px;height:56px;object-fit:cover;border-radius:4px;border:1px solid #e8e8e8;';
                    row.appendChild(img);
                };
                reader.readAsDataURL(file);
            });
        }
    }

    /* Related product checkboxes */
    document.querySelectorAll('.rel-item input[type="checkbox"]').forEach(cb => {
        cb.addEventListener('change', function() {
            this.closest('.rel-item').classList.toggle('checked', this.checked);
        });
    });

    /* Edit Product */
    function editProduct(p) {
        openWizard();
        document.getElementById('wizardTitle').innerHTML = '<i class="fas fa-pen-to-square me-2"></i>Edit Product';
        document.getElementById('formAction').value = 'edit';
        document.getElementById('productId').value = p.product_id;
        document.getElementById('btnSubmitText').textContent = 'Update Product';

        // Step 1
        document.getElementById('product_name').value = p.product_name || '';
        document.getElementById('model').value = p.model || '';
        document.getElementById('machine_type').value = p.machine_type || '';
        document.getElementById('category_id').value = p.category_id;
        document.getElementById('is_system').value = p.is_system;
        toggleParentField();
        if (p.parent_id) document.getElementById('parent_id').value = p.parent_id;

        // Relations
        const rels = (relMap[p.product_id] || []).map(r => r.id);
        document.querySelectorAll('.rel-item input[type="checkbox"]').forEach(cb => {
            const checked = rels.includes(parseInt(cb.value));
            cb.checked = checked;
            cb.closest('.rel-item').classList.toggle('checked', checked);
        });

        // Step 2
        document.getElementById('dynamicSpecsContainer').innerHTML = '';
        const specs = specsMap[p.product_id] || [];
        specs.forEach(s => addSpecRow(s.name, s.value));
        document.getElementById('warranty_period').value = p.warranty_period || '';
        $('#description').summernote('code', p.description || '');

        // Step 3
        const pt = p.price_type || 'Fixed';
        document.querySelectorAll('.pricing-opt').forEach(o => {
            const radio = o.querySelector('input[type="radio"]');
            if (!radio) return;
            const selected = radio.value === pt;
            o.classList.toggle('selected', selected);
            radio.checked = selected;
        });
        document.getElementById('price').value = parseFloat(p.price) || 0;
        document.getElementById('shipping_price').value = parseFloat(p.shipping_price) || 0;
        document.getElementById('is_featured').checked = (p.is_featured == 1);
        if (pt === 'RFQ_Only') {
            document.getElementById('priceFieldWrap').style.opacity = '0.4';
            document.getElementById('price').disabled = true;
            document.getElementById('approxPriceWrap').style.display = 'block';
            document.getElementById('approximate_price').value = parseFloat(p.approximate_price) || '';
        }

        // Step 4
        document.getElementById('video_url').value = p.video_url || '';
        document.getElementById('existingImage').value = p.image || '';
        document.getElementById('removeImageFlag').value = '';

        if (p.image) {
            document.getElementById('imgPreview').innerHTML = '<img src="../images/products/' + p.image + '">';
            const imgHint = document.getElementById('imgHint');
            imgHint.style.display = 'flex';
            imgHint.innerHTML = '<span>' + p.image + '</span><button type="button" onclick="removeMainImage()" style="border:none;background:#fee2e2;color:#dc2626;border-radius:4px;padding:2px 8px;font-size:0.78rem;cursor:pointer;"><i class="fas fa-trash-can me-1"></i>Remove</button>';
        }

        // Existing gallery images
        renderExistingGallery(galleryMap[p.product_id] || []);

        goStep(1);
    }

    /* Add dynamic spec row */
    function addSpecRow(name = '', value = '') {
        const container = document.getElementById('dynamicSpecsContainer');
        const row = document.createElement('div');
        row.style.cssText = 'display: flex; gap: 8px; align-items: flex-end;';
        row.innerHTML = `
            <div style="flex: 1;">
                <label style="font-size: 0.82rem; font-weight: 600; color: #475569; margin-bottom: 4px; display: block;">Specification</label>
                <input type="text" class="form-control" name="spec_names[]" value="${name.replace(/"/g, '&quot;')}" list="specSuggestions">
            </div>
            <div style="flex: 2;">
                <label style="font-size: 0.82rem; font-weight: 600; color: #475569; margin-bottom: 4px; display: block;">Value</label>
                <input type="text" class="form-control" name="spec_values[]" value="${value.replace(/"/g, '&quot;')}">
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="btn btn-outline-danger" style="padding: 10px 14px; border-radius: 8px;" title="Remove Spec">
                <i class="fas fa-times"></i>
            </button>
        `;
        container.appendChild(row);
    }

    /* Reset Form */
    function resetForm() {
        document.getElementById('wizardTitle').innerHTML = '<i class="fas fa-plus-circle me-2"></i>Add New Product';
        document.getElementById('formAction').value = 'add';
        document.getElementById('productId').value = '';
        document.getElementById('btnSubmitText').textContent = 'Save Product';
        document.getElementById('productForm').reset();
        $('#description').summernote('code', '');
        document.getElementById('dynamicSpecsContainer').innerHTML = '';

        document.getElementById('existingImage').value = '';

        document.getElementById('imgPreview').innerHTML = '<i class="fas fa-image placeholder-icon"></i>';
        document.getElementById('imgHint').style.display = 'none';
        document.getElementById('imgHint').innerHTML = '';
        document.getElementById('removeImageFlag').value = '';
        document.getElementById('deleteGalleryInputs').innerHTML = '';
        document.getElementById('existingGalleryRow').innerHTML = '';

        document.getElementById('priceFieldWrap').style.opacity = '1';
        document.getElementById('price').disabled = false;
        document.getElementById('priceWarning').style.display = 'none';

        document.querySelectorAll('.pricing-opt').forEach((o, i) => {
            o.classList.toggle('selected', i === 0);
        });
        document.querySelectorAll('.rel-item').forEach(r => {
            r.classList.remove('checked');
            r.querySelector('input[type="checkbox"]').checked = false;
        });

        toggleParentField();
        goStep(1);
    }

    /* Re-enable price field before submit so the value gets POSTed */
    document.getElementById('productForm').addEventListener('submit', function() {
        document.getElementById('price').disabled = false;
    });

    /* Remove main product image */
    function removeMainImage() {
        document.getElementById('existingImage').value = '';
        document.getElementById('removeImageFlag').value = '1';
        document.getElementById('imgPreview').innerHTML = '<i class="fas fa-image placeholder-icon"></i>';
        document.getElementById('imgHint').style.display = 'none';
        document.getElementById('imgHint').innerHTML = '';
    }

    /* Render existing gallery thumbnails with X delete buttons */
    function renderExistingGallery(images) {
        const row = document.getElementById('existingGalleryRow');
        row.innerHTML = '';
        if (!images || images.length === 0) return;
        images.forEach(function(imgPath) {
            const wrap = document.createElement('div');
            wrap.className = 'existing-gallery-item';
            wrap.style.cssText = 'position:relative;display:inline-block;';
            wrap.innerHTML =
                '<img src="../images/products/' + imgPath + '" style="width:64px;height:64px;object-fit:cover;border-radius:6px;border:1px solid #e2e8f0;">' +
                '<button type="button" onclick="removeGalleryImage(\'' + imgPath + '\', this)" ' +
                'style="position:absolute;top:-6px;right:-6px;width:20px;height:20px;border-radius:50%;background:#dc2626;color:#fff;border:none;font-size:10px;cursor:pointer;display:flex;align-items:center;justify-content:center;padding:0;" title="Remove">' +
                '<i class="fas fa-times"></i></button>';
            row.appendChild(wrap);
        });
    }

    /* Flag a gallery image for deletion on save */
    function removeGalleryImage(imgPath, btn) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'delete_gallery_paths[]';
        input.value = imgPath;
        document.getElementById('deleteGalleryInputs').appendChild(input);
        btn.closest('.existing-gallery-item').remove();
    }

    /* Toggle Featured on Homepage (AJAX, no page reload) */
    function toggleFeatured(id) {
        fetch('../api/toggle_featured.php?id=' + id)
            .then(r => r.json())
            .then(d => {
                if (d.status === 'success') {
                    const btn = document.getElementById('feat-' + id);
                    if (btn) {
                        btn.classList.toggle('on', d.is_featured === 1);
                        btn.classList.toggle('off', d.is_featured === 0);
                        btn.title = d.is_featured ? 'Remove from homepage' : 'Feature on homepage';
                    }
                }
            })
            .catch(() => alert('Could not update featured status. Please try again.'));
    }
</script>