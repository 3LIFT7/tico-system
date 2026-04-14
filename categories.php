<?php
include 'db_connection.php';

// Get the category slug from the URL, default to 'egg' if not set
$category_slug = isset($_GET['category']) ? $_GET['category'] : 'egg';

// Map slug to actual category_name in tico_system
$category_mapping = [
    'egg' => 'Egg Production Equipment',
    'slaughter' => 'Slaughtering Equipment',
    'feeding' => 'Poultry Feeding Equipment'
];
$mapped_name = $category_mapping[$category_slug] ?? 'Egg Production Equipment';

// 1. Get Category ID
$stmt = $conn->prepare("SELECT category_id as id, category_name as name, description FROM categories WHERE category_name = ?");
$stmt->bind_param("s", $mapped_name);
$stmt->execute();
$result = $stmt->get_result();
$category = $result->fetch_assoc();

// If category not found, default to first one or handle error
if (!$category) {
    // Fallback logic or error page
    $category_slug = 'egg';
    // Re-query (simplified for this example)
    $category = ['name' => 'All Products', 'description' => 'Browse our complete range of professional poultry equipment.'];
}

// 2. Fetch Products for this Category
$product_count = 0;
if (isset($category['id'])) {
    $stmt_products = $conn->prepare("SELECT product_id as id, product_name as name, description, price, image as image_url FROM products WHERE category_id = ?");
    $stmt_products->bind_param("i", $category['id']);
    $stmt_products->execute();
    $products_result = $stmt_products->get_result();
    $product_count = $products_result->num_rows;
} else {
    // If we handle "All", logic goes here. For now, empty or redirect.
    $products_result = false;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?php echo htmlspecialchars($category['name']); ?> — Browse TICO's professional poultry equipment catalog. Industrial-grade machinery for modern farming operations.">
    <title>TICO | <?php echo htmlspecialchars($category['name']); ?></title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="categories.css">
    <link rel="stylesheet" href="assets/css/ui-improvements.css">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <!-- Google Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>

<body>

    <!-- Header -->
    <header class="header" id="mainHeader">
        <div class="container header-flex">
            <a href="index.php" class="logo">TICO</a>

            <!-- Mobile Menu Toggle -->
            <button class="header-toggle" id="mobileMenuToggle" aria-label="Toggle navigation">
                <i class="fa-solid fa-bars"></i>
            </button>

            <nav class="nav" id="mainNav">
                <a href="index.php">Home</a>
                <a href="categories.php" class="active">Products</a>
                <a href="services.php">Services</a>
                <a href="index.php#about">About Us</a>
                <a href="index.php#contact">Contact</a>
            </nav>
        </div>
    </header>

    <script>
        // Mobile Menu Toggle
        const mobileMenuToggle = document.getElementById('mobileMenuToggle');
        const mainNav = document.getElementById('mainNav');
        const header = document.getElementById('mainHeader');

        if (mobileMenuToggle) {
            mobileMenuToggle.addEventListener('click', () => {
                mainNav.classList.toggle('active');
                const icon = mobileMenuToggle.querySelector('i');
                icon.classList.toggle('fa-bars');
                icon.classList.toggle('fa-xmark');
            });
        }

        // Header Scroll Effect
        window.addEventListener('scroll', () => {
            if (window.scrollY > 50) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        });
    </script>

    <!-- Page Title Banner -->
    <section class="page-title">
        <div class="container">
            <h1><?php echo htmlspecialchars($category['name']); ?></h1>
            <p><?php echo htmlspecialchars($category['description']); ?></p>
        </div>
    </section>

    <!-- Category Navigation Bar -->
    <section class="category-icons">
        <div class="container icon-grid">
            <a href="categories.php?category=egg" class="icon-card <?php echo ($category_slug == 'egg') ? 'active' : ''; ?>">
                <i class="fa-solid fa-egg"></i>
                <span>Egg Production</span>
            </a>

            <a href="categories.php?category=slaughter" class="icon-card <?php echo ($category_slug == 'slaughter') ? 'active' : ''; ?>">
                <i class="fa-solid fa-drumstick-bite"></i>
                <span>Slaughtering</span>
            </a>

            <a href="categories.php?category=feeding" class="icon-card <?php echo ($category_slug == 'feeding') ? 'active' : ''; ?>">
                <i class="fa-solid fa-bowl-food"></i>
                <span>Feeding Systems</span>
            </a>
        </div>
    </section>

    <!-- Products Grid -->
    <section class="products">
        <div class="container">
            <!-- Results Info Bar -->
            <div class="results-bar">
                <div class="results-count">
                    <strong><?php echo $product_count; ?></strong> product<?php echo $product_count !== 1 ? 's' : ''; ?> found
                </div>
                <div class="sort-options">
                    <span>Sort by:</span>
                    <select>
                        <option>Best Match</option>
                        <option>Price: Low to High</option>
                        <option>Price: High to Low</option>
                        <option>Newest</option>
                    </select>
                </div>
            </div>

            <div class="product-grid">
                <?php
                if ($products_result && $products_result->num_rows > 0) {
                    while ($product = $products_result->fetch_assoc()) {
                        $img_file = !empty($product['image_url']) ? htmlspecialchars($product['image_url']) : 'default-product.jpg';
                        $img_url = (strpos($img_file, 'images/') === false) ? 'images/products/' . $img_file : $img_file;
                        $prod_name = htmlspecialchars($product['name']);
                        $prod_desc = htmlspecialchars($product['description']);
                        $prod_id = $product['product_id'] ?? $product['id'];
                        $prod_price = isset($product['price']) ? $product['price'] : 0;
                ?>
                        <div class="product-card">
                            <a href="product.php?id=<?php echo $prod_id; ?>" style="text-decoration: none; color: inherit; display: flex; flex-direction: column; height: 100%;">
                                <!-- Product Image -->
                                <div class="card-image-wrap">
                                    <img src="<?php echo $img_url; ?>" alt="<?php echo $prod_name; ?>" loading="lazy">
                                </div>

                                <!-- Card Body -->
                                <div class="card-body">
                                    <div class="card-title"><?php echo $prod_name; ?></div>

                                    <!-- Price Row -->
                                    <div class="card-price-row">
                                        <?php if ($prod_price > 0): ?>
                                            <span class="card-price">$<?php echo number_format($prod_price, 2); ?></span>
                                            <span class="card-price-unit">/ Set</span>
                                        <?php else: ?>
                                            <span class="card-price" style="font-size: 15px;">Get Quote</span>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Min Order -->
                                    <div class="card-min-order">
                                        <strong>Min. Order:</strong> 1 Set
                                    </div>

                                    <!-- Supplier Row -->
                                    <div class="card-supplier">
                                        <div class="supplier-avatar">T</div>
                                        <div class="supplier-info">
                                            <div class="s-name">TICO</div>
                                        </div>
                                    </div>
                                </div>
                            </a>
                            <a href="product.php?id=<?php echo $prod_id; ?>" class="card-view-btn">View Details</a>
                        </div>
                <?php
                    }
                } else {
                    echo '<div class="no-products-msg"><i class="fa-solid fa-box-open"></i>No products found in this category.</div>';
                }
                ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>&copy; 2026 AL-Tarteel Investment Co. Ltd. (TICO). All rights reserved.</p>
        </div>
    </footer>

</body>

</html>