<?php

/**
 * Manage Products
 * File: admin/products.php
 */
session_start();
// Mocking session for testing purposes 


require_once '../config/database.php';

$current_page = 'products';
$msg = '';

$uploadDirImage = '../images/products/';
$uploadDirBrochure = '../assets/brochures/'; // We'll make sure this exists below

// Ensure directories exist
if (!is_dir($uploadDirImage)) mkdir($uploadDirImage, 0777, true);
if (!is_dir($uploadDirBrochure)) mkdir($uploadDirBrochure, 0777, true);

// Handle Delete Request
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM products WHERE product_id = ?");
    if ($stmt->execute([$id])) {
        $msg = "<div class='alert alert-success mt-3'>Product deleted safely.</div>";
    }
}

// Handle Add/Edit Products
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['product_name'] ?? '';
    $cat_id = (int)$_POST['category_id'] ?? 0;
    $desc = $_POST['description'] ?? '';
    $price = (float)$_POST['price'] ?? 0.00;
    $action = $_POST['action'] ?? 'add';

    // File Upload Handling Default Variables
    $imageName = $_POST['existing_image'] ?? null;
    $brochureName = $_POST['existing_brochure'] ?? null;

    // Image Upload
    if (!empty($_FILES['image']['name'])) {
        $imgExt = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $imageName = 'prod_' . time() . '.' . $imgExt;
        move_uploaded_file($_FILES['image']['tmp_name'], $uploadDirImage . $imageName);
    }

    // Brochure Upload
    if (!empty($_FILES['brochure']['name'])) {
        $broExt = pathinfo($_FILES['brochure']['name'], PATHINFO_EXTENSION);
        $brochureName = 'brochure_' . time() . '.' . $broExt;
        move_uploaded_file($_FILES['brochure']['tmp_name'], $uploadDirBrochure . $brochureName);
    }

    if ($action === 'add' && !empty($name) && $cat_id > 0) {
        $stmt = $pdo->prepare("INSERT INTO products (category_id, product_name, description, price, image, brochure) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$cat_id, $name, $desc, $price, $imageName, $brochureName]);
        $msg = "<div class='alert alert-success mt-3'>Product Added Successfully!</div>";
    } elseif ($action === 'edit' && !empty($name) && isset($_POST['product_id'])) {
        $stmt = $pdo->prepare("UPDATE products SET category_id=?, product_name=?, description=?, price=?, image=?, brochure=? WHERE product_id=?");
        $stmt->execute([$cat_id, $name, $desc, $price, $imageName, $brochureName, $_POST['product_id']]);
        $msg = "<div class='alert alert-info mt-3'>Product Updated!</div>";
    }
}

// Fetch Categories for the Dropdown
$categories = $pdo->query("SELECT * FROM categories ORDER BY category_name ASC")->fetchAll();

// Fetch Products for the Table
$products = $pdo->query("
    SELECT p.*, c.category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.category_id 
    ORDER BY p.product_id DESC
")->fetchAll();

include_once 'includes/header.php';
include_once 'includes/sidebar.php';
?>

<div class="row">
    <div class="col-12">
        <h3 class="mb-4">Manage Products</h3>
        <?= $msg ?>
    </div>
</div>

<div class="row">
    <!-- Products Form -->
    <div class="col-xl-4 mb-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white">
                <h5 class="mb-0" id="formTitle">Add New Product</h5>
            </div>
            <div class="card-body">
                <form action="products.php" method="POST" enctype="multipart/form-data" id="productForm">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="product_id" id="productId">
                    <input type="hidden" name="existing_image" id="existingImage">
                    <input type="hidden" name="existing_brochure" id="existingBrochure">

                    <div class="mb-3">
                        <label class="form-label">Product Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="product_name" id="product_name" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Category <span class="text-danger">*</span></label>
                        <select class="form-select" name="category_id" id="category_id" required>
                            <option value="">Select a Category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['category_id'] ?>"><?= htmlspecialchars($cat['category_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Price ($) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" class="form-control" name="price" id="price" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" id="description" rows="3"></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Product Image</label>
                        <input type="file" class="form-control" name="image" id="image" accept="image/*">
                        <small class="text-muted d-none" id="imgHelperText">Leave blank to keep existing image</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Product Brochure (PDF)</label>
                        <input type="file" class="form-control" name="brochure" id="brochure" accept=".pdf,.doc,.docx">
                        <small class="text-muted d-none" id="broHelperText">Leave blank to keep existing brochure</small>
                    </div>

                    <button type="submit" class="btn btn-primary w-100" id="submitBtn">Save Product</button>
                    <button type="button" class="btn btn-secondary w-100 mt-2 d-none" id="cancelEdit" onclick="resetForm()">Cancel Edit</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Products Table -->
    <div class="col-xl-8">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover datatable" style="width:100%">
                        <thead class="table-dark">
                            <tr>
                                <th>IMG</th>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Brochure</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $p): ?>
                                <tr>
                                    <td>
                                        <?php if ($p['image']): ?>
                                            <img src="../images/products/<?= htmlspecialchars($p['image']) ?>" alt="img" width="40" height="40" class="rounded">
                                        <?php else: ?>
                                            <span class="text-muted"><i class="fas fa-image"></i> None</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($p['product_name']) ?></td>
                                    <td><span class="badge bg-secondary"><?= htmlspecialchars($p['category_name']) ?></span></td>
                                    <td>$<?= number_format($p['price'], 2) ?></td>
                                    <td>
                                        <?php if ($p['brochure']): ?>
                                            <a href="../assets/brochures/<?= htmlspecialchars($p['brochure']) ?>" target="_blank" class="btn btn-sm btn-outline-info"><i class="fas fa-file-pdf"></i> View</a>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <!-- Preparing JS Escape sequences safely -->
                                        <?php
                                        $jsName = htmlspecialchars(addslashes($p['product_name']));
                                        $jsDesc = htmlspecialchars(addslashes($p['description'] ?? ''));
                                        $jsImg = htmlspecialchars(addslashes($p['image'] ?? ''));
                                        $jsBro = htmlspecialchars(addslashes($p['brochure'] ?? ''));
                                        ?>
                                        <button class="btn btn-sm btn-info text-white"
                                            onclick="editProduct(<?= $p['product_id'] ?>, <?= $p['category_id'] ?>, '<?= $jsName ?>', <?= $p['price'] ?>, '<?= $jsDesc ?>', '<?= $jsImg ?>', '<?= $jsBro ?>')">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a href="products.php?delete=<?= $p['product_id'] ?>"
                                            class="btn btn-sm btn-danger"
                                            onclick="return confirm('Strictly delete this product forever?');">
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

<script>
    function editProduct(id, catId, name, price, desc, img, bro) {
        document.getElementById('formTitle').innerText = 'Edit Product';
        document.getElementById('formAction').value = 'edit';
        document.getElementById('productId').value = id;

        document.getElementById('product_name').value = name;
        document.getElementById('category_id').value = catId;
        document.getElementById('price').value = price;
        document.getElementById('description').value = desc;

        // Retain existing files if user doesn't pick new ones
        document.getElementById('existingImage').value = img;
        document.getElementById('existingBrochure').value = bro;

        document.getElementById('imgHelperText').classList.remove('d-none');
        document.getElementById('broHelperText').classList.remove('d-none');

        document.getElementById('submitBtn').innerText = 'Update Product';
        document.getElementById('cancelEdit').classList.remove('d-none');

        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        }); // Scroll to top to see form
    }

    function resetForm() {
        document.getElementById('formTitle').innerText = 'Add New Product';
        document.getElementById('formAction').value = 'add';
        document.getElementById('productId').value = '';

        document.getElementById('productForm').reset();

        document.getElementById('existingImage').value = '';
        document.getElementById('existingBrochure').value = '';

        document.getElementById('imgHelperText').classList.add('d-none');
        document.getElementById('broHelperText').classList.add('d-none');

        document.getElementById('submitBtn').innerText = 'Save Product';
        document.getElementById('cancelEdit').classList.add('d-none');
    }
</script>