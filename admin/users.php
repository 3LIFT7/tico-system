<?php

/**
 * Manage Users
 * File: admin/users.php
 */
session_start();
// Removed mocks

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
$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();

include_once 'includes/header.php';
include_once 'includes/sidebar.php';
?>

<div class="row">
    <div class="col-12">
        <h3 class="mb-4">Manage Users</h3>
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