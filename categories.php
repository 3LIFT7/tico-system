<?php
session_start();
require_once 'config/database.php';

// Get the category slug from the URL, default to 'all' if not set
$category_slug = isset($_GET['category']) ? $_GET['category'] : 'all';

// Map slug to actual category_name in tico_system
$category_mapping = [
    'all'       => 'All Products',
    'egg'       => 'Egg Production Equipment',
    'slaughter' => 'Slaughtering Equipment',
    'feeding'   => 'Poultry Feeding Equipment'
];
$mapped_name = $category_mapping[$category_slug] ?? 'All Products';

// 1. Fetch category info
if ($category_slug !== 'all') {
    try {
        $stmt = $pdo->prepare("SELECT category_id, category_name AS name, description FROM categories WHERE category_name = ? LIMIT 1");
        $stmt->execute([$mapped_name]);
        $category = $stmt->fetch();
    } catch (PDOException $e) {
        $category = null;
    }
} else {
    $category = null;
}

if (!$category) {
    $category = ['name' => 'All Products', 'description' => 'Browse our complete range of professional poultry equipment.', 'category_id' => 0];
}

// 2. Fetch products
$products = [];
$product_count = 0;
try {
    if ($category_slug === 'all') {
        $stmt = $pdo->prepare(
            "SELECT p.product_id, p.product_name, p.description, p.price, p.price_type,
                    p.image, p.key_features, p.throughput_rate, p.model, p.is_system,
                    COALESCE(AVG(r.rating), 0) AS avg_rating, COUNT(r.review_id) AS total_reviews
             FROM products p
             LEFT JOIN product_reviews r ON p.product_id = r.product_id
             WHERE p.is_hidden = 0
             GROUP BY p.product_id
             ORDER BY p.product_id DESC"
        );
        $stmt->execute();
    } else if (!empty($category['category_id'])) {
        $stmt = $pdo->prepare(
            "SELECT p.product_id, p.product_name, p.description, p.price, p.price_type,
                    p.image, p.key_features, p.throughput_rate, p.model, p.is_system,
                    COALESCE(AVG(r.rating), 0) AS avg_rating, COUNT(r.review_id) AS total_reviews
             FROM products p
             LEFT JOIN product_reviews r ON p.product_id = r.product_id
             WHERE p.category_id = ? AND p.is_hidden = 0
             GROUP BY p.product_id
             ORDER BY p.product_id DESC"
        );
        $stmt->execute([$category['category_id']]);
    }
    
    if (isset($stmt)) {
        $products = $stmt->fetchAll();
        $product_count = count($products);
    }
} catch (PDOException $e) {
    $products = [];
}
$page_title = 'TICO | ' . $category['name'];
$page_description = $category['name'] . ' — Browse TICO\'s professional poultry equipment catalog. Industrial-grade machinery for modern farming operations.';
$page_css = ['categories.css', 'assets/css/ui-improvements.css'];
$path_prefix = '';
include_once 'includes/header.php';
?>

    <main class="site-content">
        <!-- Page Title Banner -->
        <section class="page-title">
            <div class="container">
                <span class="page-title__eyebrow">Equipment catalog</span>
                <h1><?php echo htmlspecialchars($category['name']); ?></h1>
                <p><?php echo htmlspecialchars($category['description']); ?></p>

                <!-- Smart Search Bar -->
                <div class="cat-search">
                    <i class="fa-solid fa-magnifying-glass cat-search__icon" aria-hidden="true"></i>
                    <input type="text" id="smartSearch" class="cat-search__input"
                           placeholder="Search by name, model, or keyword&hellip;"
                           aria-label="Search products">
                </div>
            </div>
        </section>

        <!-- Category Navigation Bar -->
        <section class="category-icons">
            <div class="container icon-grid">
                <a href="categories.php?category=all" class="icon-card <?php echo ($category_slug == 'all') ? 'active' : ''; ?>">
                    <i class="fa-solid fa-layer-group"></i>
                    <span>All Products</span>
                </a>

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

            <!-- Results + sort bar -->
            <div class="results-bar">
                <p class="results-count" id="resultsCount">
                    <strong><?php echo $product_count; ?></strong>
                    <?php echo $product_count === 1 ? 'product' : 'products'; ?>
                </p>
                <div class="sort-options">
                    <label for="sortSelect">Sort</label>
                    <select id="sortSelect" aria-label="Sort products">
                        <option value="default">Featured</option>
                        <option value="name-asc">Name: A to Z</option>
                        <option value="price-asc">Price: low to high</option>
                        <option value="price-desc">Price: high to low</option>
                    </select>
                </div>
            </div>

            <div class="product-grid" id="productGrid">
                <?php
                if (!empty($products)) {
                    foreach ($products as $product) {
                        $img_file   = !empty($product['image']) ? htmlspecialchars($product['image']) : 'default-product.jpg';
                        $img_url    = (strpos($img_file, 'images/') === false) ? 'images/products/' . $img_file : $img_file;
                        $prod_name  = htmlspecialchars($product['product_name']);
                        $prod_id    = $product['product_id'];
                        $prod_price = (float)$product['price'];
                        $price_type = $product['price_type'] ?? 'Fixed';
                        $model_txt  = !empty($product['model']) ? htmlspecialchars($product['model']) : '';

                        // Price line
                        if ($price_type === 'RFQ_Only') {
                            $price_main  = 'Request Quote';
                            $price_range = false;
                        } elseif ($price_type === 'Starting_From' && $prod_price > 0) {
                            $price_main  = 'SDG ' . number_format($prod_price, 2);
                            $price_range = 'Starting From';
                        } elseif ($price_type === 'Per_Bird' && $prod_price > 0) {
                            $price_main  = 'SDG ' . number_format($prod_price, 4);
                            $price_range = 'Per Bird/Unit';
                        } elseif ($prod_price > 0) {
                            $price_main  = 'SDG ' . number_format($prod_price, 2);
                            $price_range = false;
                        } else {
                            $price_main  = 'Get Latest Price';
                            $price_range = false;
                        }
                ?>
                        <div class="product-card" data-name="<?php echo htmlspecialchars(strtolower($product['product_name'])); ?>" data-price="<?php echo $prod_price; ?>">
                            <a href="product.php?id=<?php echo $prod_id; ?>" class="card-link">

                                <!-- Image -->
                                <div class="card-image-wrap">
                                    <img src="<?php echo $img_url; ?>" alt="<?php echo $prod_name; ?>" loading="lazy">
                                </div>

                                <!-- Info -->
                                <div class="card-body">

                                    <!-- Name -->
                                    <div class="card-title"><?php echo $prod_name; ?></div>

                                    <!-- Reviews -->
                                    <?php if ($product['total_reviews'] > 0): ?>
                                    <div class="card-reviews">
                                        <?php
                                        $avg = round($product['avg_rating'], 1);
                                        for ($i = 1; $i <= 5; $i++) {
                                            if ($avg >= $i) echo '<i class="fa-solid fa-star"></i>';
                                            else if ($avg >= $i - 0.5) echo '<i class="fa-solid fa-star-half-stroke"></i>';
                                            else echo '<i class="fa-regular fa-star"></i>';
                                        }
                                        ?>
                                        <span class="card-reviews__count">(<?php echo $product['total_reviews']; ?>)</span>
                                    </div>
                                    <?php else: ?>
                                    <div class="card-reviews card-reviews--empty">
                                        <i class="fa-regular fa-star"></i> No reviews yet
                                    </div>
                                    <?php endif; ?>

                                    <!-- Price -->
                                    <div class="card-price-row">
                                        <?php if ($price_range): ?>
                                            <span class="card-price-label"><?php echo $price_range; ?></span>
                                        <?php endif; ?>
                                        <span class="card-price"><?php echo $price_main; ?></span>
                                    </div>

                                </div><!-- /card-body -->
                            </a>
                        </div>
                <?php
                    }
                } else {
                    ?>
                    <div class="no-products-msg">
                        <i class="fa-solid fa-box-open"></i>
                        <p class="no-products-msg__title">No products in this category yet</p>
                        <p class="no-products-msg__sub">We're adding equipment here. In the meantime, browse the full catalog.</p>
                        <a href="categories.php?category=all" class="btn">View all equipment</a>
                    </div>
                    <?php
                }
                ?>

            </div>
        </div>
    </section>

    </main>

<?php include_once 'includes/footer.php'; ?>

<script>
(function () {
    const searchInput = document.getElementById('smartSearch');
    const sortSelect  = document.getElementById('sortSelect');
    const grid        = document.getElementById('productGrid');
    const countEl     = document.getElementById('resultsCount');
    if (!grid) return;

    const cards = Array.from(grid.querySelectorAll('.product-card'));

    function priceOf(card) {
        const p = parseFloat(card.dataset.price || '0');
        return isNaN(p) ? 0 : p;
    }

    function applySort(mode) {
        const sorted = cards.slice();
        if (mode === 'name-asc') {
            sorted.sort((a, b) => (a.dataset.name || '').localeCompare(b.dataset.name || ''));
        } else if (mode === 'price-asc' || mode === 'price-desc') {
            sorted.sort((a, b) => {
                const pa = priceOf(a), pb = priceOf(b);
                // Items without a fixed price (RFQ / 0) always sink to the bottom
                if (pa <= 0 && pb <= 0) return 0;
                if (pa <= 0) return 1;
                if (pb <= 0) return -1;
                return mode === 'price-asc' ? pa - pb : pb - pa;
            });
        }
        sorted.forEach(c => grid.appendChild(c));
    }

    function applyFilter(term) {
        term = (term || '').trim().toLowerCase();
        let visible = 0;
        cards.forEach(card => {
            const name = card.dataset.name || '';
            const hit = !term || name.includes(term);
            card.style.display = hit ? 'flex' : 'none';
            if (hit) visible++;
        });

        if (countEl) {
            countEl.innerHTML = '<strong>' + visible + '</strong> ' + (visible === 1 ? 'product' : 'products');
        }

        let emptyMsg = grid.querySelector('.no-results');
        if (visible === 0 && cards.length) {
            if (!emptyMsg) {
                emptyMsg = document.createElement('div');
                emptyMsg.className = 'no-products-msg no-results';
                emptyMsg.innerHTML = '<i class="fa-solid fa-magnifying-glass"></i>' +
                    '<p class="no-products-msg__title">No products match &ldquo;' + term.replace(/[<>&]/g, '') + '&rdquo;</p>' +
                    '<p class="no-products-msg__sub">Try a different keyword or model number.</p>';
                grid.appendChild(emptyMsg);
            }
            emptyMsg.style.display = 'block';
        } else if (emptyMsg) {
            emptyMsg.style.display = 'none';
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', () => applyFilter(searchInput.value));
    }
    if (sortSelect) {
        sortSelect.addEventListener('change', () => {
            applySort(sortSelect.value);
            applyFilter(searchInput ? searchInput.value : '');
        });
    }
})();
</script>