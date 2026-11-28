<?php

/**
 * Manage Users
 * File: admin/users.php
 */
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../auth.php");
    exit;
}

require_once '../config/database.php';

$current_page = 'users';
$msg = '';

// Handle Delete User
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    // Prevent admin from deleting themselves
    if ($id === $_SESSION['user_id']) {
        $msg = "<div class='alert alert-danger mt-3'>You cannot delete your own account!</div>";
    } else {
        $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
        if ($stmt->execute([$id])) {
            $msg = "<div class='alert alert-success mt-3'>User deleted successfully.</div>";
        }
    }
}

// Handle Role Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id']) && isset($_POST['role'])) {
    $id = (int)$_POST['user_id'];
    $new_role = $_POST['role'] === 'Admin' ? 'Admin' : 'Customer';

    // Prevent admin from downgrading themselves
    if ($id === $_SESSION['user_id'] && $new_role === 'Customer') {
        $msg = "<div class='alert alert-danger mt-3'>You cannot remove your own Admin privileges!</div>";
    } else {
        $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE user_id = ?");
        if ($stmt->execute([$new_role, $id])) {
            $msg = "<div class='alert alert-success mt-3'>User role updated to $new_role!</div>";
        }
    }
}

// Fetch Users
$search = $_GET['search'] ?? '';
try {
    $sql = "SELECT * FROM users WHERE 1=1";
    $params = [];
    if (!empty($search)) {
        $sql .= " AND (name LIKE ? OR email LIKE ?)";
        $params = ["%$search%", "%$search%"];
    }
    $sql .= " ORDER BY created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    $msg = "<div class='alert alert-danger mt-3'>Query error: " . htmlspecialchars($e->getMessage()) . "</div>";
    $users = [];
}

include_once 'includes/header.php';
include_once 'includes/sidebar.php';
?>

<div class="row">
    <div class="col-12 d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">Manage Users</h3>
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="search" class="form-control form-control-sm" placeholder="Search users..." value="<?= htmlspecialchars($search) ?>" style="width: 250px;">
            <button type="submit" class="btn btn-sm btn-primary">Search</button>
            <?php if (!empty($search)): ?>
                <a href="users.php" class="btn btn-sm btn-outline-secondary">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="col-12">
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
                                <th>User ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Role</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td><?= $u['user_id'] ?></td>
                                    <td><?= htmlspecialchars($u['name']) ?>
                                        <?php if ($u['user_id'] === $_SESSION['user_id']) echo " <span class='badge bg-primary ms-1'>You</span>"; ?>
                                    </td>
                                    <td><?= htmlspecialchars($u['email']) ?></td>
                                    <td><?= htmlspecialchars($u['phone'] ?? 'N/A') ?></td>
                                    <td>
                                        <?php if ($u['role'] === 'Admin'): ?>
                                            <span class="badge bg-danger">Admin</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Customer</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                                    <td>
                                        <!-- Details Button -->
                                        <a href="user_detail.php?id=<?= $u['user_id'] ?>" class="btn btn-sm btn-outline-primary me-1" title="View details">
                                            <i class="fas fa-eye"></i>
                                        </a>

                                        <!-- Role Toggle Form -->
                                        <form action="users.php" method="POST" class="d-inline">
                                            <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                                            <?php if ($u['role'] === 'Customer'): ?>
                                                <input type="hidden" name="role" value="Admin">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Make Admin"
                                                    <?= ($u['user_id'] === $_SESSION['user_id']) ? 'disabled' : '' ?>>
                                                    <i class="fas fa-arrow-up"></i>
                                                </button>
                                            <?php else: ?>
                                                <input type="hidden" name="role" value="Customer">
                                                <button type="submit" class="btn btn-sm btn-outline-secondary" title="Make Customer"
                                                    <?= ($u['user_id'] === $_SESSION['user_id']) ? 'disabled' : '' ?>>
                                                    <i class="fas fa-arrow-down"></i>
                                                </button>
                                            <?php endif; ?>
                                        </form>

                                        <!-- Delete Button -->
                                        <a href="users.php?delete=<?= $u['user_id'] ?>"
                                            class="btn btn-sm btn-danger ms-1 <?= ($u['user_id'] === $_SESSION['user_id']) ? 'disabled' : '' ?>"
                                            onclick="return confirm('Are you sure you want to delete this user?');">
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