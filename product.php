<?php
session_start();
require_once 'config/database.php';

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($product_id === 0) {
    header("Location: categories.php");
    exit();
}

// Fetch full product
try {
    $stmt = $pdo->prepare("SELECT p.*, c.category_name 
                           FROM products p 
                           JOIN categories c ON p.category_id = c.category_id 
                           WHERE p.product_id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    if (!$product || $product['is_hidden']) {
        header("Location: categories.php");
        exit();
    }
} catch (PDOException $e) {
    error_log('[TICO Product] ' . $e->getMessage());
    die("Unable to load product. Please try again later.");
}

// Fetch all gallery images (product_images table + fallback to main image)
$gallery_images = [];
try {
    $stmt = $pdo->prepare("SELECT image_path FROM product_images WHERE product_id = ? ORDER BY sort_order ASC");
    $stmt->execute([$product_id]);
    $extra = $stmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($extra as $p) {
        $gallery_images[] = (strpos($p, 'images/') === false) ? 'images/products/' . $p : $p;
    }
} catch (PDOException $e) { /* table may not exist yet */ }

// Always ensure the main image is first
$main_image = !empty($product['image'])
    ? ((strpos($product['image'], 'images/') === false) ? 'images/products/' . $product['image'] : $product['image'])
    : 'images/default-product.jpg';

// Prepend main image if not already in gallery
if (empty($gallery_images) || $gallery_images[0] !== $main_image) {
    array_unshift($gallery_images, $main_image);
}
$gallery_images = array_unique($gallery_images);

// Brochure
$brochure_url = '';
if (!empty($product['brochure'])) {
    $brochure_url = (strpos($product['brochure'], 'brochures/') === false)
        ? 'assets/brochures/' . $product['brochure']
        : $product['brochure'];
}

// Specs
$price_type = $product['price_type'] ?? 'Fixed';
$is_rfq     = ($price_type === 'RFQ_Only');
$approximate_price = $product['approximate_price'] ?? null;

// Check if logged-in user has an accepted quote for this product
$has_accepted_quote = false;
$accepted_response_id = null;
if (isset($_SESSION['user_id'])) {
    try {
        $stmt = $pdo->prepare("
            SELECT rr.response_id
            FROM rfq_responses rr
            JOIN rfqs r ON rr.rfq_id = r.rfq_id
            WHERE r.user_id = ? AND r.product_id = ? AND rr.status = 'Accepted'
            LIMIT 1
        ");
        $stmt->execute([$_SESSION['user_id'], $product_id]);
        $accepted = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($accepted) {
            $has_accepted_quote = true;
            $accepted_response_id = $accepted['response_id'];
        }
    } catch (PDOException $e) {}
}

// Fetch related equipment
$related_products = [];
try {
    $stmt = $pdo->prepare("SELECT p.product_id, p.product_name, p.image, p.price, p.price_type, r.relation_type
                           FROM product_relations r
                           JOIN products p ON r.related_product_id = p.product_id
                           WHERE r.primary_product_id = ?");
    $stmt->execute([$product_id]);
    $related_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// Fetch dynamic specs
$key_attrs = [];
try {
    $stmt = $pdo->prepare("SELECT spec_name, spec_value FROM product_specs WHERE product_id = ? ORDER BY sort_order ASC");
    $stmt->execute([$product_id]);
    $specs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($specs as $spec) {
        $key_attrs[$spec['spec_name']] = $spec['spec_value'];
    }
} catch (PDOException $e) {}

// Always show model, machine_type and warranty_period if present
if (!empty($product['model']) && !isset($key_attrs['Model'])) $key_attrs['Model'] = $product['model'];
if (!empty($product['machine_type']) && !isset($key_attrs['Machine Type'])) $key_attrs['Machine Type'] = $product['machine_type'];
if (!empty($product['warranty_period']) && !isset($key_attrs['Warranty'])) $key_attrs['Warranty'] = $product['warranty_period'];

// Fetch aggregate review stats
$review_stats = ['average' => 0, 'total' => 0];
try {
    $stmt = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews FROM product_reviews WHERE product_id = ?");
    $stmt->execute([$product_id]);
    $res = $stmt->fetch();
    if ($res && $res['total_reviews'] > 0) {
        $review_stats['average'] = round($res['avg_rating'], 1);
        $review_stats['total'] = (int)$res['total_reviews'];
    }
} catch (PDOException $e) {}
?>
<?php
$page_title = 'TICO | ' . $product['product_name'];
$page_description = substr(strip_tags($product['description'] ?? ''), 0, 160) . ' — TICO Industrial Equipment';
$page_css = ['assets/css/product_detail.css', 'assets/css/chat_widget.css'];
$path_prefix = '';
include_once 'includes/header.php';
?>

    <div class="product-page-wrapper">
      <div class="container">

        <!-- Breadcrumb -->
        <div class="product-breadcrumb">
            <a href="index.php">Home</a> <span>›</span>
            <a href="categories.php">Products</a> <span>›</span>
            <a href="categories.php"><?php echo htmlspecialchars($product['category_name']); ?></a> <span>›</span>
            <span><?php echo htmlspecialchars($product['product_name']); ?></span>
        </div>

        <!-- ══════════════════════════════════════════ -->
        <!-- TOP SECTION: Gallery Left + Info Right     -->
        <!-- ══════════════════════════════════════════ -->
        <div class="pd-top">

            <!-- ── Gallery & Related Column ── -->
            <div class="pd-left-col">
            
            <div class="pd-gallery">

                <!-- Main Image -->
                <div class="pd-main-img-wrap" style="width: 100%;">
                    <?php 
                    $embed_url = '';
                    if (!empty($product['video_url'])) {
                        $embed_url = htmlspecialchars($product['video_url']);
                        // Try to convert YouTube links to embed format
                        if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $product['video_url'], $matches)) {
                            $embed_url = 'https://www.youtube.com/embed/' . $matches[1];
                        } elseif (preg_match('/vimeo\.com\/([0-9]+)/i', $product['video_url'], $matches)) {
                            $embed_url = 'https://player.vimeo.com/video/' . $matches[1];
                        }
                    }
                    ?>
                    <div class="pd-media-container">
                        <img src="<?php echo htmlspecialchars($gallery_images[0]); ?>"
                             alt="<?php echo htmlspecialchars($product['product_name']); ?>"
                             id="mainProductImage"
                             onerror="this.src='images/default-product.jpg'">
                        <?php if ($embed_url): ?>
                        <iframe id="mainProductVideo" 
                                src="<?php echo $embed_url; ?>" 
                                frameborder="0" 
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                                allowfullscreen
                                style="display:none;">
                        </iframe>
                        <?php endif; ?>
                    </div>
                    <!-- Tab row: Photos / Video -->
                    <div class="pd-img-tabs">
                        <span class="pd-img-tab active" id="tabPhotos" onclick="showMedia('image')" style="cursor:pointer;">Photos</span>
                        <?php if ($embed_url): ?>
                        <span class="pd-img-tab" id="tabVideo" onclick="showMedia('video')" style="cursor:pointer;">
                            <i class="fa-solid fa-play"></i> Video
                        </span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Horizontal Thumb Column with Arrows -->
                <div class="pd-thumb-col" id="thumbCol" <?php if (count($gallery_images) <= 1) echo 'style="display:none"'; ?>>
                    <button class="pd-arr-btn" onclick="scrollThumbs(-1)"><i class="fa-solid fa-chevron-left"></i></button>
                    <div class="pd-thumbs-viewport">
                        <div class="pd-thumbs" id="thumbStrip">
                            <?php foreach ($gallery_images as $i => $img): ?>
                            <div class="pd-thumb <?php echo $i === 0 ? 'active' : ''; ?>"
                                 onclick="switchImage('<?php echo htmlspecialchars($img); ?>', this)">
                                <img src="<?php echo htmlspecialchars($img); ?>"
                                     alt="View <?php echo $i + 1; ?>"
                                     onerror="this.style.opacity='0.3'">
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <button class="pd-arr-btn" onclick="scrollThumbs(1)"><i class="fa-solid fa-chevron-right"></i></button>
                </div>

            </div><!-- /pd-gallery -->



            </div><!-- /pd-left-col -->

            <!-- ── Info Column ── -->
            <div class="pd-info">

                <!-- Title -->
                <h1 class="pd-title"><?php echo htmlspecialchars($product['product_name']); ?></h1>
                
                <!-- Aggregate Rating -->
                <div class="pd-rating-summary" style="margin-top: -10px; display: flex; align-items: center; gap: 8px;">
                    <div class="pd-stars" style="color: #f59e0b; font-size: 14px;">
                        <?php 
                        $avg = $review_stats['average'];
                        for ($i = 1; $i <= 5; $i++) {
                            if ($avg >= $i) echo '<i class="fa-solid fa-star"></i>';
                            else if ($avg >= $i - 0.5) echo '<i class="fa-solid fa-star-half-stroke"></i>';
                            else echo '<i class="fa-regular fa-star"></i>';
                        }
                        ?>
                    </div>
                    <a href="#strip-reviews" onclick="document.getElementById('strip-reviews').scrollIntoView({behavior:'smooth',block:'start'});return false;" style="font-size: 13px; color: var(--ali-blue); text-decoration: none; font-weight: 500;">
                        <?php echo $review_stats['total']; ?> Reviews
                    </a>
                </div>

                <?php if (!empty($product['model']) || !empty($product['machine_type'])): ?>
                <div class="pd-meta-row">
                    <?php if (!empty($product['model'])): ?>
                        <span class="pd-badge-gray">Model: <?php echo htmlspecialchars($product['model']); ?></span>
                    <?php endif; ?>
                    <?php if (!empty($product['machine_type'])): ?>
                        <span class="pd-badge-gray"><?php echo htmlspecialchars($product['machine_type']); ?></span>
                    <?php endif; ?>
                    <?php if (!empty($product['origin_country'])): ?>
                        <span class="pd-badge-blue">Origin: <?php echo htmlspecialchars($product['origin_country']); ?></span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Price Box -->
                <div class="pd-price-box">
                    <?php if ($price_type === 'RFQ_Only'): ?>
                        <div class="pd-price-label">Pricing</div>
                        <?php if ($approximate_price > 0): ?>
                            <div class="pd-price-big" style="color:#059669;">Estimated: SDG <?php echo number_format($approximate_price, 2); ?></div>
                            <div class="pd-price-note"><i class="fa-solid fa-circle-info"></i> This is an approximate price. Request a formal quote for exact pricing.</div>
                        <?php else: ?>
                            <div class="pd-price-big pd-price-rfq">Request for Quotation (RFQ)</div>
                            <div class="pd-price-note"><i class="fa-solid fa-envelope"></i> Contact us for pricing & availability</div>
                        <?php endif; ?>
                    <?php elseif ($price_type === 'Starting_From' && $product['price'] > 0): ?>
                        <div class="pd-price-label">Starting From</div>
                        <div class="pd-price-big">SDG <?php echo number_format($product['price'], 2); ?> <span class="pd-price-unit">/ Set</span></div>
                        <div class="pd-price-note"><i class="fa-solid fa-circle-check"></i> Final price varies by configuration</div>
                    <?php elseif ($price_type === 'Per_Bird' && $product['price'] > 0): ?>
                        <div class="pd-price-label">Per-Unit Cost</div>
                        <div class="pd-price-big">SDG <?php echo number_format($product['price'], 4); ?> <span class="pd-price-unit">/ bird</span></div>
                        <div class="pd-price-note"><i class="fa-solid fa-circle-check"></i> Volume discounts available</div>
                    <?php elseif ($product['price'] > 0): ?>
                        <div class="pd-price-label">Reference Price</div>
                        <div class="pd-price-big">SDG <?php echo number_format($product['price'], 2); ?> <span class="pd-price-unit">/ Set</span></div>
                        <div class="pd-price-note"><i class="fa-solid fa-circle-check"></i> Negotiable</div>
                    <?php else: ?>
                        <div class="pd-price-label">Pricing</div>
                        <div class="pd-price-big pd-price-rfq">Get Latest Price</div>
                        <div class="pd-price-note"><i class="fa-solid fa-circle-info"></i> Contact supplier for best price</div>
                    <?php endif; ?>
                </div>

                <!-- Quick Specs Grid -->
                <?php if (!empty($key_attrs)): ?>
                <div class="pd-quick-specs">
                    <?php foreach (array_slice($key_attrs, 0, 6) as $label => $val): ?>
                    <div class="pd-qs-row">
                        <span class="pd-qs-label"><?php echo htmlspecialchars($label); ?></span>
                        <span class="pd-qs-value"><?php echo htmlspecialchars($val); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Shipping Block -->
                <?php $ship_price = (float)($product['shipping_price'] ?? 0); if ($ship_price > 0): ?>
                <div class="pd-shipping-block">
                    <div class="pd-sh-title">Shipping</div>
                    <div class="pd-sh-meta-row" style="display:flex;gap:24px;margin-bottom:10px;">
                        <div>
                            <span style="font-size:0.75rem;color:#9ca3af;text-transform:uppercase;letter-spacing:0.5px;display:block;">Shipping Cost</span>
                            <span style="font-size:1rem;font-weight:700;color:#f57c00;">SDG <?= number_format($ship_price, 2) ?> <span style="font-size:0.82rem;font-weight:400;color:#6b7280;">/ Set</span></span>
                        </div>
                        <div>
                            <span style="font-size:0.75rem;color:#9ca3af;text-transform:uppercase;letter-spacing:0.5px;display:block;">Est. Delivery</span>
                            <span style="font-size:1rem;font-weight:700;color:#111827;">15 – 30 Days</span>
                        </div>
                    </div>
                    <div class="pd-sh-badges">
                        <span><i class="fa-solid fa-ship"></i> Sea Freight</span>
                        <span><i class="fa-solid fa-plane"></i> Air Freight</span>
                        <span><i class="fa-solid fa-truck"></i> Land Freight</span>
                    </div>
                </div>
                <?php endif; ?>

                <!-- ── Action Buttons ── -->
                <div class="pd-actions">
                    <?php if ($is_rfq): ?>
                        <!-- RFQ: Send Inquiry + Chat Now (+ Buy Now if accepted quote) -->
                        <button class="pd-btn-inquiry" onclick="openRFQModal()">
                            <i class="fa-solid fa-paper-plane"></i> Send Inquiry
                        </button>
                        <button class="pd-btn-chat" onclick="openChatWidget()">
                            <i class="fa-solid fa-comment-dots"></i> Chat
                        </button>
                    <?php else: ?>
                        <!-- Non-RFQ (Fixed Price): Chat Now + Add to Cart + Buy Now -->
                        <button class="pd-btn-chat" onclick="openChatWidget()">
                            <i class="fa-solid fa-comment-dots"></i> Chat
                        </button>
                        <button class="pd-btn-inquiry" onclick="addToCart(<?php echo $product_id; ?>)" style="background: #e2e8f0; color: #1e293b; border: 1px solid #cbd5e1;">
                            <i class="fa-solid fa-cart-plus"></i> Add to Cart
                        </button>
                        <a href="checkout.php?id=<?php echo $product_id; ?>&qty=1" class="pd-btn-buy">
                            <i class="fa-solid fa-cart-shopping"></i> Buy Now
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Order Protection -->
                <div class="pd-protection">
                    <div class="pd-prot-item">
                        <i class="fa-solid fa-shield-halved"></i>
                        <div>
                            <strong>Secure payments</strong>
                            <p>SSL-encrypted transactions on every order.</p>
                        </div>
                    </div>
                    <?php if (!empty($product['warranty_period'])): ?>
                    <div class="pd-prot-item pd-warranty-trigger" onclick="openWarrantyModal()" role="button" tabindex="0" aria-label="View warranty details" style="cursor:pointer;">
                        <i class="fa-solid fa-shield-check" style="color:var(--ali-orange);"></i>
                        <div>
                            <strong style="color:var(--ali-orange);"><?php echo htmlspecialchars($product['warranty_period']); ?> Warranty <i class="fa-solid fa-chevron-right" style="font-size:10px;margin-left:4px;"></i></strong>
                            <p>Free parts replacement &amp; tech support covered. <span style="color:var(--ali-orange);text-decoration:underline;">View details</span></p>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="pd-prot-item">
                        <i class="fa-solid fa-headset" style="color:#6366f1;"></i>
                        <div>
                            <strong>After-Sales Service</strong>
                            <p>Contact our team for service &amp; support options. <a href="services.php" style="color:var(--ali-orange);">Learn more</a></p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

            </div><!-- /pd-info -->

            <?php if (!empty($related_products)): ?>
            <div class="pd-related">
                <h4 style="font-size: 15px; color: var(--ali-text); margin: 0 0 12px; font-weight: 700;">Suggested Products</h4>
                <div style="position: relative; display: flex; align-items: center;">
                    <button class="pd-arr-btn" onclick="scrollRelated(-1)" style="position: absolute; left: -12px; z-index: 2; width: 30px; height: 30px; border-radius: 50%; box-shadow: 0 2px 8px rgba(0,0,0,0.15);"><i class="fa-solid fa-chevron-left" style="font-size: 13px;"></i></button>

                    <div id="relatedSlider" style="display: flex; gap: 12px; overflow-x: hidden; scroll-behavior: smooth; width: 100%; padding: 4px;">
                        <?php foreach ($related_products as $rel):
                            $img = !empty($rel['image'])
                                ? ((strpos($rel['image'], 'images/') === false) ? 'images/products/' . $rel['image'] : $rel['image'])
                                : 'images/default-product.jpg';

                            // Price label (same logic as the product catalog)
                            $rel_price = (float)$rel['price'];
                            $rel_ptype = $rel['price_type'] ?? 'Fixed';
                            if ($rel_ptype === 'RFQ_Only') {
                                $rel_price_label = 'Request Quote';
                            } elseif ($rel_ptype === 'Per_Bird' && $rel_price > 0) {
                                $rel_price_label = 'SDG ' . number_format($rel_price, 4);
                            } elseif ($rel_price > 0) {
                                $rel_price_label = ($rel_ptype === 'Starting_From' ? 'From SDG ' : 'SDG ') . number_format($rel_price, 2);
                            } else {
                                $rel_price_label = 'Get Latest Price';
                            }
                        ?>
                        <a href="product.php?id=<?= $rel['product_id'] ?>" style="flex: 0 0 calc(33.333% - 8px); max-width: calc(33.333% - 8px); min-width: 0; display: block; text-decoration: none; border: 1px solid var(--ali-border-lt); border-radius: 6px; overflow: hidden; transition: all 0.2s; box-shadow: var(--ali-shadow);" onmouseover="this.style.borderColor='var(--ali-orange)'; this.style.transform='translateY(-2px)';" onmouseout="this.style.borderColor='var(--ali-border-lt)'; this.style.transform='none';">
                            <div style="width: 100%; aspect-ratio: 1; background: #fff; padding: 10px;">
                                <img src="<?= htmlspecialchars($img) ?>" alt="" onerror="this.src='images/default-product.jpg'" style="width: 100%; height: 100%; object-fit: contain;">
                            </div>
                            <div style="padding: 10px; background: #fafafa; border-top: 1px solid var(--ali-border-lt);">
                                <div style="font-size: 12.5px; color: var(--ali-text); display: -webkit-box; -webkit-line-clamp: 2; line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; font-weight: 600; line-height: 1.4; height: 35px;">
                                    <?= htmlspecialchars($rel['product_name']) ?>
                                </div>
                                <div style="font-size: 14px; color: var(--ali-orange); font-weight: 700; margin-top: 8px;"><?= htmlspecialchars($rel_price_label) ?></div>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>

                    <button class="pd-arr-btn" onclick="scrollRelated(1)" style="position: absolute; right: -12px; z-index: 2; width: 30px; height: 30px; border-radius: 50%; box-shadow: 0 2px 8px rgba(0,0,0,0.15);"><i class="fa-solid fa-chevron-right" style="font-size: 13px;"></i></button>
                </div>
            </div>
            <?php endif; ?>
        </div><!-- /pd-top -->

        <!-- ═══════════════════════════════════════════════════════ -->
        <!-- Long-scroll Product Detail Strip                      -->
        <!-- ═══════════════════════════════════════════════════════ -->
        <div class="product-strip-container">

            <!-- Sticky anchor nav -->
            <nav class="strip-nav" id="stripNav">
                <a class="strip-nav-link" href="#strip-specs">Key attributes</a>
                <a class="strip-nav-link active" href="#strip-description">Description</a>
                <?php if ($brochure_url): ?>
                <a class="strip-nav-link" href="#strip-brochure">Brochure</a>
                <?php endif; ?>
                <a class="strip-nav-link" href="#strip-reviews">Reviews (<?php echo $review_stats['total']; ?>)</a>
            </nav>


            <!-- ── Section 3: Key attributes ── -->
            <section class="strip-section" id="strip-specs">
                <div class="strip-section-label">
                    <h2><i class="fa-solid fa-table-list"></i> Key attributes</h2>
                </div>
                <div class="strip-section-body">
                    <table class="specs-table">
                        <tbody>
                        <?php
                        foreach ($key_attrs as $label => $val) {
                            if (!empty($val)) {
                                echo "<tr><th>" . htmlspecialchars($label) . "</th><td>" . htmlspecialchars($val) . "</td></tr>";
                            }
                        }
                        ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- ── Section 1: Product Description ── -->
            <section class="strip-section" id="strip-description">
                <div class="strip-section-label">
                    <i class="fa-solid fa-align-left"></i> Product Description
                </div>
                <div class="strip-section-body rich-description">
                    <?php 
                        if (!empty($product['description'])) {
                            $base_path = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
                            if ($base_path === '/' || $base_path === '\\') $base_path = '';
                            $desc = preg_replace('#src="[^"]*/images/products/descriptions/#i', 'src="' . $base_path . '/images/products/descriptions/', $product['description']);
                            echo $desc;
                        } else {
                            echo "<p>No description provided.</p>";
                        }
                    ?>
                </div>
            </section>

            <!-- ── Section 4: Brochure (conditional) ── -->
            <?php if ($brochure_url): ?>
            <section class="strip-section" id="strip-brochure">
                <div class="strip-section-label">
                    <i class="fa-solid fa-file-pdf"></i> Product Brochure
                </div>
                <div class="strip-section-body">
                    <h3>Product Documentation</h3>
                    <p>Download the official technical brochure for detailed specifications and installation guidelines.</p>
                    <a href="<?php echo htmlspecialchars($brochure_url); ?>" target="_blank" class="brochure-download">
                        <i class="fa-solid fa-file-pdf"></i> Download PDF Brochure
                        <?php if (!empty($product['brochure_updated_at'])): ?>
                            <span style="font-size:12px;color:#999;font-weight:400;">Updated: <?php echo date('M j, Y', strtotime($product['brochure_updated_at'])); ?></span>
                        <?php endif; ?>
                    </a>
                </div>
            </section>
            <?php endif; ?>

            <!-- ── Section 6: Reviews ── -->
            <section class="strip-section strip-section--last" id="strip-reviews">
                <div class="strip-section-label">
                    <i class="fa-solid fa-star-half-stroke"></i> Customer Reviews
                </div>
                <div class="strip-section-body">
                    <div class="reviews-container">
                        <div class="rating-overview-box">
                            <div class="rating-score-block">
                                <div class="rating-big-number"><?php echo number_format($review_stats['average'], 1); ?></div>
                                <div class="pd-stars" style="color: #f59e0b; font-size: 16px; margin: 4px 0;">
                                    <?php
                                    $avg = $review_stats['average'];
                                    for ($i = 1; $i <= 5; $i++) {
                                        if ($avg >= $i) echo '<i class="fa-solid fa-star"></i>';
                                        else if ($avg >= $i - 0.5) echo '<i class="fa-solid fa-star-half-stroke"></i>';
                                        else echo '<i class="fa-regular fa-star"></i>';
                                    }
                                    ?>
                                </div>
                                <div class="rating-count-text">Based on <?php echo $review_stats['total']; ?> reviews</div>
                            </div>
                            <div class="rating-bars-block" id="ratingDistributionBars">
                                <div style="color: #999; font-size: 13px; margin-top: 10px;">Loading distribution...</div>
                            </div>
                            <div class="rating-action-block">
                                <p style="font-size: 13px; color: #666; margin-bottom: 12px; line-height: 1.4;">Only customers who have purchased and received this product can write a review.</p>
                                <button class="btn-write-review" id="btnWriteReview" style="display: none;" onclick="showReviewForm()">Write a Review</button>
                            </div>
                        </div>

                        <div id="reviewFormContainer" class="review-form-container" style="display: none;">
                            <h4 style="margin-top: 0; font-size: 16px; margin-bottom: 16px;">Write Your Review</h4>
                            <form id="productReviewForm" onsubmit="submitReview(event)">
                                <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                                <input type="hidden" name="rating" id="reviewRatingInput" value="5">
                                <div class="form-group" style="margin-bottom: 16px;">
                                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 8px;">Overall Rating *</label>
                                    <div class="star-selector" id="starSelector">
                                        <i class="fa-solid fa-star" data-val="1"></i>
                                        <i class="fa-solid fa-star" data-val="2"></i>
                                        <i class="fa-solid fa-star" data-val="3"></i>
                                        <i class="fa-solid fa-star" data-val="4"></i>
                                        <i class="fa-solid fa-star" data-val="5"></i>
                                    </div>
                                </div>
                                <div class="form-group" style="margin-bottom: 16px;">
                                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 8px;">Review Title</label>
                                    <input type="text" name="review_title" placeholder="Summarize your experience (optional)" class="review-input">
                                </div>
                                <div class="form-group" style="margin-bottom: 16px;">
                                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 8px;">Your Review *</label>
                                    <textarea name="review_text" rows="4" placeholder="Tell us what you liked or disliked about this product" class="review-input" required></textarea>
                                </div>
                                <div style="display: flex; gap: 10px;">
                                    <button type="submit" class="pd-btn-inquiry" style="padding: 10px 20px; min-height: auto; width: auto; font-size: 13px;">Submit Review</button>
                                    <button type="button" onclick="hideReviewForm()" style="background: #fff; border: 1px solid #ccc; border-radius: 6px; padding: 10px 20px; font-size: 13px; font-weight: 600; cursor: pointer; color: #333;">Cancel</button>
                                </div>
                                <div id="reviewFormMsg" style="margin-top: 12px; font-size: 13px; font-weight: 600; display: none;"></div>
                            </form>
                        </div>

                        <div id="reviewsList" class="reviews-list">
                            <div style="padding: 40px 0; text-align: center; color: #999;">
                                <i class="fa-solid fa-spinner fa-spin" style="font-size: 24px; margin-bottom: 10px;"></i>
                                <div>Loading reviews...</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

        </div><!-- /product-strip-container -->

      </div><!-- /container -->
    </div><!-- /product-page-wrapper -->

    <!-- ═══════════════════════════════════════════════════ -->
    <!-- WARRANTY MODAL                                      -->
    <!-- ═══════════════════════════════════════════════════ -->
    <?php if (!empty($product['warranty_period'])): ?>
    <div class="modal-overlay" id="warrantyModal" onclick="if(event.target===this)closeWarrantyModal()">
        <div class="warranty-modal-content">
            <div style="padding: 24px;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px;">
                    <div>
                        <h2 style="margin: 0; font-size: 20px; font-weight: bold; color: #333;">Warranty</h2>
                        <h3 style="margin: 8px 0 0 0; font-size: 18px; font-weight: bold; color: #333;"><?php echo htmlspecialchars($product['warranty_period'] ?? '1-year'); ?> warranty</h3>
                    </div>
                    <button onclick="closeWarrantyModal()" style="background: none; border: none; font-size: 20px; color: #333; cursor: pointer; padding: 0;">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div style="font-size: 14px; color: #333; line-height: 1.6;">
                    <p style="margin-top: 0; margin-bottom: 24px;">Access to free parts replacement with shipping included and repair coverage to ensure your machinery or device performs flawlessly.</p>
                    
                    <h4 style="margin: 0 0 12px 0; font-size: 15px; font-weight: bold;">You are eligible if:</h4>
                    <ul style="margin: 0 0 24px 0; padding-left: 20px; list-style-type: disc;">
                        <li style="margin-bottom: 8px;">You order and pay on TICO system</li>
                        <li>You apply within 12 months from the dispatch date</li>
                    </ul>

                    <h4 style="margin: 0 0 12px 0; font-size: 15px; font-weight: bold;">You'll receive:</h4>
                    <ul style="margin: 0; padding-left: 20px; list-style-type: disc;">
                        <li style="margin-bottom: 8px;">Free replacement parts with shipping included</li>
                        <li style="margin-bottom: 8px;">Repair reimbursement, capped at either 30% of your total order value or US$3,000</li>
                        <li><?php echo htmlspecialchars($product['warranty_period'] ?? '1-year'); ?> 1-on-1 virtual tech support from the supplier</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- RFQ Modal -->
    <div class="modal-overlay" id="rfqModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Contact Supplier</h3>
                <button class="close-modal" onclick="closeRFQModal()">&times;</button>
            </div>
            <div class="modal-body">
                <!-- Login Notice (shown if not logged in) -->
                <div id="rfqLoginNotice" style="display:none;padding:16px;background:#fef3c7;border-left:4px solid #f59e0b;border-radius:6px;margin-bottom:16px;">
                    <i class="fa-solid fa-triangle-exclamation" style="color:#f59e0b;margin-right:8px;"></i>
                    <strong>Login Required</strong>
                    <p style="margin:8px 0 0 0;font-size:13px;color:#78350f;">You must be logged in to submit an inquiry. Please login or register to continue.</p>
                    <div style="margin-top:12px;display:flex;gap:8px;">
                        <a href="auth.php" class="btn" style="flex:1;text-align:center;text-decoration:none;">Login</a>
                        <a href="auth.php?action=register" class="btn-outline" style="flex:1;text-align:center;text-decoration:none;">Register</a>
                    </div>
                </div>

                <!-- RFQ Form (shown only if logged in) -->
                <form id="rfqForm" onsubmit="submitRFQ(event)" <?php echo isset($_SESSION['user_id']) ? '' : 'style="display:none;"'; ?>>
                    <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                    <div class="form-group">
                        <label>Product Name</label>
                        <input type="text" value="<?php echo htmlspecialchars($product['product_name']); ?>" readonly style="background:#f9f9f9;cursor:not-allowed;color:#666;">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Quantity Required</label>
                            <input type="number" name="quantity" value="1" min="1" required>
                        </div>
                    </div>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <input type="hidden" name="user_id" value="<?php echo $_SESSION['user_id']; ?>">
                    <?php endif; ?>
                    <div class="form-group">
                        <label>Your Name *</label>
                        <input type="text" name="customer_name" value="<?php echo isset($_SESSION['full_name']) ? htmlspecialchars($_SESSION['full_name']) : ''; ?>" required placeholder="Enter your full name" <?php echo isset($_SESSION['user_id']) ? 'readonly' : ''; ?>>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Email Address *</label>
                            <input type="email" name="email" value="<?php echo isset($_SESSION['email']) ? htmlspecialchars($_SESSION['email']) : ''; ?>" required placeholder="name@company.com" <?php echo isset($_SESSION['user_id']) ? 'readonly' : ''; ?>>
                        </div>
                        <div class="form-group">
                            <label>Phone Number *</label>
                            <input type="tel" name="phone" inputmode="tel" autocomplete="tel" value="<?php echo isset($_SESSION['phone']) ? htmlspecialchars($_SESSION['phone']) : ''; ?>" required placeholder="+249 9X XXX XXXX">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Message to Supplier</label>
                        <textarea name="message" rows="4" placeholder="I'm interested in this product. Please send me the latest price and lead time."></textarea>
                    </div>
                    <button type="submit" class="pd-btn-inquiry" style="width:100%;border:none;cursor:pointer;">
                        <i class="fa-solid fa-paper-plane"></i> Send Inquiry
                    </button>
                    <div id="rfqNotification" style="margin-top:14px;display:none;padding:12px 16px;border-radius:6px;font-weight:600;text-align:center;font-size:14px;"></div>
                </form>
            </div>
        </div>
    </div>

    <script>
    // ── Gallery ──────────────────────────────────
    let thumbOffset = 0;
    const THUMB_W = 74; // thumb 68px + gap 6px

    function switchImage(src, el) {
        if(typeof showMedia === 'function') showMedia('image');
        const mainImg = document.getElementById('mainProductImage');
        mainImg.style.opacity = '0.5';
        mainImg.src = src;
        mainImg.onload = () => { mainImg.style.opacity = '1'; };
        document.querySelectorAll('.pd-thumb').forEach(t => t.classList.remove('active'));
        el.classList.add('active');
    }

    function scrollThumbs(dir) {
        const strip    = document.getElementById('thumbStrip');
        const viewport = strip ? strip.closest('.pd-thumbs-viewport') : null;
        if (!strip || !viewport) return;
        const maxScroll = Math.max(0, strip.scrollWidth - viewport.clientWidth);
        thumbOffset = Math.min(maxScroll, Math.max(0, thumbOffset + dir * THUMB_W));
        strip.style.transform = `translateX(-${thumbOffset}px)`;
    }

    function showMedia(type) {
        const img = document.getElementById('mainProductImage');
        const vid = document.getElementById('mainProductVideo');
        const tabP = document.getElementById('tabPhotos');
        const tabV = document.getElementById('tabVideo');
        if(type === 'video') {
            img.style.display = 'none';
            if(vid) vid.style.display = 'block';
            tabP.classList.remove('active');
            tabV.classList.add('active');
        } else {
            img.style.display = 'block';
            if(vid) vid.style.display = 'none';
            if(tabV) tabV.classList.remove('active');
            tabP.classList.add('active');
        }
    }

    function scrollRelated(direction) {
        const slider = document.getElementById('relatedSlider');
        if (!slider) return;
        // Scroll exactly the width of the visible container minus a tiny gap
        const scrollAmount = slider.clientWidth - 10;
        slider.scrollBy({ left: direction * scrollAmount, behavior: 'smooth' });
    }

    // ── Strip Scroll-Spy ───────────────────────────
    function openTab() {} // kept as no-op for any stray calls

    (function initScrollSpy() {
        const navLinks = document.querySelectorAll('.strip-nav-link');
        const sections = document.querySelectorAll('.strip-section[id]');
        if (!navLinks.length || !sections.length) return;

        const OFFSET = 140; // px below top of viewport to trigger switch

        function onScroll() {
            let current = sections[0].id;
            sections.forEach(sec => {
                if (sec.getBoundingClientRect().top <= OFFSET) {
                    current = sec.id;
                }
            });
            navLinks.forEach(link => {
                link.classList.toggle('active', link.getAttribute('href') === '#' + current);
            });
        }

        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll(); // run once on load
    })();

    // ── RFQ Modal ────────────────────────────────
    const isLoggedIn = <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;

    function openRFQModal() {
        const modal = document.getElementById('rfqModal');
        const loginNotice = document.getElementById('rfqLoginNotice');
        const rfqForm = document.getElementById('rfqForm');

        if (!isLoggedIn) {
            // Show login notice, hide form
            loginNotice.style.display = 'block';
            rfqForm.style.display = 'none';
        } else {
            // Show form, hide login notice
            loginNotice.style.display = 'none';
            rfqForm.style.display = 'block';
        }
        modal.classList.add('active');
    }
    function closeRFQModal() { document.getElementById('rfqModal').classList.remove('active'); }
    document.getElementById('rfqModal').addEventListener('click', e => { if(e.target===e.currentTarget) closeRFQModal(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeRFQModal(); });

    function submitRFQ(e) {
        e.preventDefault();
        const form = document.getElementById('rfqForm');
        const btn  = form.querySelector('button[type="submit"]');
        const og   = btn.innerHTML;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Submitting...';
        btn.disabled  = true;

        fetch('submit_rfq.php', { method:'POST', body: new FormData(form) })
            .then(r => r.json())
            .then(d => {
                const n = document.getElementById('rfqNotification');
                n.style.display = 'block';
                if (d.status === 'success') {
                    n.style.cssText = 'display:block;padding:12px;border-radius:6px;font-weight:600;text-align:center;background:#f0faf4;color:#00a950;border:1px solid #d4f0e0;';
                    n.innerText = d.message;
                    form.reset();
                    setTimeout(() => { closeRFQModal(); btn.innerHTML=og; btn.disabled=false; n.style.display='none'; }, 3000);
                } else {
                    n.style.cssText = 'display:block;padding:12px;border-radius:6px;font-weight:600;text-align:center;background:#fef2f2;color:#cc0c00;border:1px solid #fecaca;';
                    n.innerText = d.message || 'An error occurred.';
                    btn.innerHTML=og; btn.disabled=false;
                }
            })
            .catch(() => {
                const n = document.getElementById('rfqNotification');
                n.style.cssText = 'display:block;padding:12px;border-radius:6px;font-weight:600;text-align:center;background:#fef2f2;color:#cc0c00;border:1px solid #fecaca;';
                n.innerText = 'Network error. Please check your connection and try again.';
                btn.innerHTML=og; btn.disabled=false;
            });
    }

    // ── Cart Logic ────────────────────────────────────────────────
    function addToCart(productId) {
        fetch('api/cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=add&product_id=${productId}&qty=1`
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                // Update cart badge if exists
                const badge = document.getElementById('cartBadgeCount');
                if (badge) {
                    badge.innerText = data.cart_count;
                    badge.style.display = 'flex';
                }
                
                // Show a simple toast or alert
                const btn = document.querySelector(`button[onclick="addToCart(${productId})"]`);
                const originalText = btn.innerHTML;
                btn.innerHTML = '<i class="fa-solid fa-check"></i> Added';
                btn.style.background = '#dcfce7';
                btn.style.color = '#166534';
                btn.style.borderColor = '#bbf7d0';
                
                setTimeout(() => {
                    btn.innerHTML = originalText;
                    btn.style.background = '#e2e8f0';
                    btn.style.color = '#1e293b';
                    btn.style.borderColor = '#cbd5e1';
                }, 2000);
            } else {
                if (data.code === 'auth_required') {
                    window.location.href = `auth.php?redirect=` + encodeURIComponent(`product.php?id=${productId}`);
                } else {
                    alert('Failed to add to cart: ' + data.message);
                }
            }
        })
        .catch(err => {
            console.error('Error adding to cart:', err);
        });
    }

    // ── Reviews Logic ─────────────────────────────────────────────
    const pId = <?php echo $product_id; ?>;
    let reviewsData = [];

    function loadReviews() {
        fetch(`api/reviews.php?action=list&product_id=${pId}`)
            .then(r => r.json())
            .then(d => {
                if (d.status === 'success') {
                    reviewsData = d.reviews;
                    renderReviews(d.reviews);
                    renderDistribution(d.aggregate);
                } else {
                    document.getElementById('reviewsList').innerHTML = `<div style="padding: 20px 0; color: #cc0c00;">Failed to load reviews.</div>`;
                }
            })
            .catch(e => {
                document.getElementById('reviewsList').innerHTML = `<div style="padding: 20px 0; color: #cc0c00;">Error loading reviews.</div>`;
            });
    }

    function renderReviews(reviews) {
        const list = document.getElementById('reviewsList');
        if (reviews.length === 0) {
            list.innerHTML = `<div style="padding: 40px 0; text-align: center; color: #666;">
                <i class="fa-regular fa-comment-dots" style="font-size: 32px; color: #ccc; margin-bottom: 12px; display: block;"></i>
                No reviews yet for this product.
            </div>`;
            return;
        }

        list.innerHTML = reviews.map(r => {
            let stars = '';
            for(let i=1; i<=5; i++) {
                stars += i <= r.rating ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-regular fa-star"></i>';
            }
            const date = new Date(r.created_at).toLocaleDateString(undefined, {year: 'numeric', month: 'short', day: 'numeric'});
            
            return `
            <div class="review-card">
                <div class="review-header">
                    <div class="review-user-avatar">${r.user_name.charAt(0).toUpperCase()}</div>
                    <div class="review-user-info">
                        <div class="review-user-name">${r.user_name}</div>
                        <div class="review-meta"><span style="color:#00a950; font-weight:600;"><i class="fa-solid fa-circle-check"></i> Verified Purchase</span> &middot; ${date}</div>
                    </div>
                    <div class="review-stars-top">${stars}</div>
                </div>
                ${r.review_title ? `<div class="review-content-title">${r.review_title.replace(/</g, "&lt;")}</div>` : ''}
                <div class="review-content-text">${r.review_text.replace(/</g, "&lt;").replace(/\n/g, "<br>")}</div>
            </div>`;
        }).join('');
    }

    function renderDistribution(agg) {
        const barsBox = document.getElementById('ratingDistributionBars');
        const dist = agg.distribution;
        const total = agg.total || 1; // avoid div by 0
        
        let html = '';
        for(let i=5; i>=1; i--) {
            const count = dist[i] || 0;
            const pct = Math.round((count / total) * 100);
            html += `
            <div class="rating-bar-row">
                <div class="r-bar-label">${i} <i class="fa-solid fa-star"></i></div>
                <div class="r-bar-track">
                    <div class="r-bar-fill" style="width: ${pct}%"></div>
                </div>
                <div class="r-bar-count">${count}</div>
            </div>`;
        }
        barsBox.innerHTML = html;
    }

    function checkReviewEligibility() {
        if (!isLoggedIn) return; // button stays hidden
        fetch(`api/reviews.php?action=check_eligibility&product_id=${pId}`)
            .then(r => r.json())
            .then(d => {
                if (d.status === 'success' && d.eligible === true) {
                    document.getElementById('btnWriteReview').style.display = 'inline-block';
                }
            });
    }

    function showReviewForm() {
        document.getElementById('reviewFormContainer').style.display = 'block';
        document.getElementById('btnWriteReview').style.display = 'none';
        
        // Setup star selector
        const stars = document.querySelectorAll('#starSelector i');
        const input = document.getElementById('reviewRatingInput');
        stars.forEach(s => {
            s.addEventListener('mouseover', function() {
                const val = this.getAttribute('data-val');
                updateStars(val, stars);
            });
            s.addEventListener('mouseout', function() {
                updateStars(input.value, stars);
            });
            s.addEventListener('click', function() {
                input.value = this.getAttribute('data-val');
                updateStars(input.value, stars);
            });
        });
    }

    function hideReviewForm() {
        document.getElementById('reviewFormContainer').style.display = 'none';
        document.getElementById('btnWriteReview').style.display = 'inline-block';
        document.getElementById('productReviewForm').reset();
        document.getElementById('reviewRatingInput').value = '5';
        updateStars(5, document.querySelectorAll('#starSelector i'));
        document.getElementById('reviewFormMsg').style.display = 'none';
    }

    function updateStars(val, stars) {
        stars.forEach(s => {
            if (parseInt(s.getAttribute('data-val')) <= val) {
                s.className = 'fa-solid fa-star active';
            } else {
                s.className = 'fa-regular fa-star';
            }
        });
    }

    function submitReview(e) {
        e.preventDefault();
        const form = e.target;
        const msgBox = document.getElementById('reviewFormMsg');
        const btn = form.querySelector('button[type="submit"]');
        const ogText = btn.innerHTML;
        
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Submitting...';
        btn.disabled = true;

        fetch('api/reviews.php?action=submit', {
            method: 'POST',
            body: new FormData(form)
        })
        .then(r => r.json())
        .then(d => {
            msgBox.style.display = 'block';
            if (d.status === 'success') {
                msgBox.style.color = '#00a950';
                msgBox.innerText = d.message;
                setTimeout(() => {
                    hideReviewForm();
                    document.getElementById('btnWriteReview').style.display = 'none'; // already reviewed
                    loadReviews(); // refresh list
                }, 1500);
            } else {
                msgBox.style.color = '#cc0c00';
                msgBox.innerText = d.message;
            }
        })
        .catch(() => {
            msgBox.style.display = 'block';
            msgBox.style.color = '#cc0c00';
            msgBox.innerText = 'Network error.';
        })
        .finally(() => {
            btn.innerHTML = ogText;
            btn.disabled = false;
        });
    }

    // Initialize reviews
    window.addEventListener('DOMContentLoaded', () => {
        loadReviews();
        checkReviewEligibility();
    });

    </script>

    <script>
    // ── Warranty Modal ──
    function openWarrantyModal() {
        const m = document.getElementById('warrantyModal');
        if (m) { m.classList.add('active'); document.body.style.overflow = 'hidden'; }
    }
    function closeWarrantyModal() {
        const m = document.getElementById('warrantyModal');
        if (m) { m.classList.remove('active'); document.body.style.overflow = ''; }
    }
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') { closeWarrantyModal(); }
    });
    // Keyboard accessibility for warranty trigger row
    document.querySelectorAll('.pd-warranty-trigger').forEach(el => {
        el.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openWarrantyModal(); } });
    });
    </script>

    <!-- ── Alibaba-style Chat Widget ── -->
    <div id="chatWidget" class="chat-widget">
        <!-- Main Chat Box -->
        <div class="chat-main" id="chatMain">
            <div class="chat-header">
                <div class="chat-supplier-info">
                    <div class="chat-avatar"><i class="fa-solid fa-headset"></i></div>
                    <div class="chat-supplier-text">
                        <strong>TICO Support Team</strong>
                        <span class="chat-status"><span class="chat-status-dot"></span> Typically replies within 1 hour</span>
                    </div>
                </div>
                <div class="chat-header-actions">
                    <button onclick="closeChatWidget()"><i class="fa-solid fa-times"></i></button>
                </div>
            </div>
            
            <div class="chat-body" id="chatBody">
                <div class="chat-secure-notice">
                    <i class="fa-solid fa-shield-halved"></i> Keep chats and transactions on TICO to enjoy order protection.
                </div>
                
                <div class="chat-product-snippet">
                    <img src="<?php echo htmlspecialchars($main_image); ?>" alt="Product">
                    <div class="cp-info">
                        <div class="cp-title"><?php echo htmlspecialchars($product['product_name']); ?></div>
                        <div class="cp-price">
                            <?php if($price_type === 'RFQ_Only') echo 'Min. Order: 1 Set'; else echo 'SDG ' . number_format($product['price'], 2); ?>
                        </div>
                    </div>
                </div>

                <div id="chatMessagesView">
                    <!-- Dynamic messages load here -->
                </div>
            </div>
            
            <div class="chat-footer">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <form id="chatForm" onsubmit="handleSendChat(event)" enctype="multipart/form-data">
                        <!-- Pass product context -->
                        <input type="hidden" id="chatProductId" value="<?php echo $product_id; ?>">
                        <input type="file" id="chatFile" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip" hidden>
                        <div class="chat-attach-preview" id="chatAttachPreview" hidden>
                            <i class="fa-solid fa-paperclip"></i>
                            <span id="chatAttachName"></span>
                            <button type="button" id="chatAttachClear" aria-label="Remove attachment"><i class="fa-solid fa-xmark"></i></button>
                        </div>
                        <div class="chat-input-wrapper">
                            <button type="button" class="btn-chat-attach" id="chatAttachBtn" title="Attach image or file" aria-label="Attach image or file"><i class="fa-solid fa-paperclip"></i></button>
                            <textarea id="chatInputMsg" placeholder="Please enter your message here"></textarea>
                        </div>
                        <div class="chat-footer-actions">
                            <button type="submit" class="btn-chat-send">Send</button>
                        </div>
                    </form>
                <?php else: ?>
                    <div style="padding: 15px; text-align: center; background: #f9fafb; border-top: 1px solid #e5e7eb;">
                        <p style="font-size: 13px; color: #6b7280; margin: 0 0 10px 0;">Please login to chat with our support team.</p>
                        <a href="auth.php" class="btn-outline" style="font-size: 13px; padding: 6px 16px; text-decoration: none; border-radius: 4px;">Login to Chat</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="assets/js/chat_widget.js?v=<?php echo time(); ?>"></script>

<?php include_once 'includes/footer.php'; ?>
