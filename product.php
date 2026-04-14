<?php
session_start();
include 'config/database.php'; // Using PDO config from /config/database.php

// Get Product ID
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($product_id === 0) {
    header("Location: categories.php");
    exit();
}

// Fetch Product Details smoothly using PDO
try {
    $stmt = $pdo->prepare("SELECT p.*, c.category_name 
                           FROM products p 
                           JOIN categories c ON p.category_id = c.category_id 
                           WHERE p.product_id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();

    if (!$product) {
        die("Product not found.");
    }
} catch (PDOException $e) {
    die("Error fetching product: " . $e->getMessage());
}

// Defaults
$image_url = !empty($product['image']) ? $product['image'] : 'images/default-product.jpg';
// Handle legacy images format from tico_system vs html seed
if (strpos($image_url, 'images/') === false) {
    $image_url = 'images/products/' . $image_url;
}

$brochure_url = !empty($product['brochure']) ? $product['brochure'] : '';
if ($brochure_url && strpos($brochure_url, 'brochures/') === false) {
    $brochure_url = 'assets/brochures/' . $brochure_url;
}

// Build specs array for the attribute grid
$key_attrs = [];
if (!empty($product['model'])) $key_attrs['Model No.'] = $product['model'];
if (!empty($product['machine_type'])) $key_attrs['Machine Type'] = $product['machine_type'];
if (!empty($product['capacity'])) $key_attrs['Capacity'] = $product['capacity'];
if (!empty($product['material'])) $key_attrs['Material'] = $product['material'];
if (!empty($product['power_requirement'])) $key_attrs['Power'] = $product['power_requirement'];
if (!empty($product['voltage'])) $key_attrs['Voltage'] = $product['voltage'];
if (!empty($product['origin_country'])) $key_attrs['Origin'] = $product['origin_country'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?php echo htmlspecialchars(substr($product['description'], 0, 160)); ?> — TICO Industrial Equipment">
    <title>TICO | <?php echo htmlspecialchars($product['product_name']); ?></title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="assets/css/product_detail.css">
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

    <div class="product-page-wrapper">
        <div class="container">
            <!-- Breadcrumb Navigation -->
            <div class="product-breadcrumb">
                <a href="index.php">Home</a> <span>&rsaquo;</span>
                <a href="categories.php">Products</a> <span>&rsaquo;</span>
                <a href="categories.php?category=<?php echo urlencode(strtolower($product['category_name'])); ?>"><?php echo htmlspecialchars($product['category_name']); ?></a> <span>&rsaquo;</span>
                <span><?php echo htmlspecialchars($product['product_name']); ?></span>
            </div>

            <!-- ═══════════════════════════════════════ -->
            <!-- Top Section: Image + Product Info       -->
            <!-- ═══════════════════════════════════════ -->
            <div class="product-main">
                <!-- Left: Image Gallery -->
                <div class="product-gallery">
                    <div class="main-image-container">
                        <img src="<?php echo htmlspecialchars($image_url); ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>" id="mainProductImage">
                    </div>
                    <!-- Thumbnail Strip -->
                    <div class="thumbnail-strip">
                        <div class="thumbnail active" onclick="changeImage('<?php echo htmlspecialchars($image_url); ?>', this)">
                            <img src="<?php echo htmlspecialchars($image_url); ?>" alt="View 1">
                        </div>
                        <div class="thumbnail" onclick="changeImage('<?php echo htmlspecialchars($image_url); ?>', this)">
                            <img src="<?php echo htmlspecialchars($image_url); ?>" alt="View 2" style="filter: brightness(1.05) contrast(0.95);">
                        </div>
                    </div>
                </div>

                <!-- Right: Product Info Panel -->
                <div class="product-info">
                    <h1 class="product-title"><?php echo htmlspecialchars($product['product_name']); ?></h1>

                    <?php if (!empty($product['model'])): ?>
                        <div class="product-model">
                            <strong>Model:</strong> <?php echo htmlspecialchars($product['model']); ?>
                            <?php if (!empty($product['machine_type'])): ?>
                                | <strong>Type:</strong> <?php echo htmlspecialchars($product['machine_type']); ?>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Alibaba-style Price Box -->
                    <div class="product-price-box">
                        <div class="price-label">Reference Price</div>
                        <?php if ($product['price'] > 0): ?>
                            <div class="product-price">
                                $<?php echo number_format($product['price'], 2); ?>
                                <span class="price-unit">/ Set</span>
                            </div>
                            <div class="price-negotiable">
                                <i class="fa-solid fa-circle-check"></i> Negotiable
                            </div>
                        <?php else: ?>
                            <div class="product-price" style="font-size: 22px;">
                                Get Latest Price
                            </div>
                            <div class="price-negotiable">
                                <i class="fa-solid fa-circle-info"></i> Contact supplier for best price
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Key Attributes Grid -->
                    <?php if (!empty($key_attrs)): ?>
                    <div class="product-attributes">
                        <div class="attr-section-title">Key Attributes</div>
                        <div class="attr-grid">
                            <?php foreach ($key_attrs as $label => $value): ?>
                                <div class="attr-row">
                                    <div class="attr-label"><?php echo htmlspecialchars($label); ?></div>
                                    <div class="attr-value"><?php echo htmlspecialchars($value); ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Short Description -->
                    <div class="product-short-desc">
                        <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                    </div>

                    <!-- Customization Options -->
                    <div class="product-info-block">
                        <div class="info-block-title">Customization options <i class="fa-solid fa-chevron-right float-right"></i></div>
                        <ul class="customization-list">
                            <li><span>Logo customization</span> <span class="light">(Min. order: 1 set)</span></li>
                            <li><span>Packaging customization</span> <span class="light">(Min. order: 1 set)</span></li>
                            <li><span>Product color customization</span> <span class="light">(Min. order: 1 set)</span></li>
                        </ul>
                    </div>

                    <!-- Shipping & Delivery -->
                    <div class="product-info-block">
                        <div class="info-block-title">Shipping</div>
                        <div class="shipping-info">
                            <p>Shipping fee to be negotiated depending on order volume and destination. Chat with supplier for more details.</p>
                            <div class="shipping-badges">
                                <span><i class="fa-solid fa-ship"></i> Sea Freight</span>
                                <span><i class="fa-solid fa-plane"></i> Air Freight</span>
                                <span><i class="fa-solid fa-truck"></i> Land Freight</span>
                            </div>
                        </div>
                    </div>

                    <!-- Alibaba-style Purchase Actions -->
                    <div class="purchase-actions">
                        <div class="quantity-selector">
                            <label for="qty">Quantity:</label>
                            <input type="number" id="qty" class="qty-input" value="1" min="1" onchange="updateBuyNowLink()">
                            <span class="qty-unit">Set(s)</span>
                        </div>
                        <div class="action-buttons">
                            <button class="btn-rfq" id="contactSupplierBtn" onclick="openRFQModal()">
                                Send Inquiry
                            </button>
                            <a href="checkout.php?id=<?php echo $product_id; ?>&qty=1" id="buyNowLink" class="btn-buy">
                                Buy Now
                            </a>
                        </div>
                    </div>
                    
                    <!-- Order Protection -->
                    <div class="order-protection">
                        <div class="info-block-title border-none">TICO.com order protection <i class="fa-solid fa-chevron-right float-right"></i></div>
                        <div class="protection-item">
                            <i class="fa-solid fa-shield-check shield-icon"></i>
                            <div class="protection-text">
                                <strong>Secure payments</strong>
                                <p>Every payment you make on TICO is secured with strict SSL encryption.</p>
                            </div>
                        </div>
                        <div class="protection-item">
                            <i class="fa-solid fa-money-bill-transfer shield-icon"></i>
                            <div class="protection-text">
                                <strong>Money-back protection</strong>
                                <p>Claim a refund if your order doesn't ship, is missing, or arrives with product issues.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ═══════════════════════════════════════ -->
            <!-- Supplier Info Strip                     -->
            <!-- ═══════════════════════════════════════ -->
            <div class="supplier-strip">
                <div class="supplier-header">
                    <div class="supplier-logo">T</div>
                    <div class="supplier-name-block">
                        <div class="supplier-name">AL-Tarteel Investment Co. Ltd. (TICO)</div>
                    </div>
                </div>
                <div class="trust-badges">
                    <span class="trust-badge">
                        <i class="fa-solid fa-certificate"></i> Trade Assurance
                    </span>
                    <span class="trust-badge blue">
                        <i class="fa-solid fa-building"></i> Manufacturer
                    </span>
                    <span class="trust-badge orange">
                        <i class="fa-solid fa-globe"></i> Global Supplier
                    </span>
                </div>
                <div class="supplier-stats">
                    <div class="supplier-stat">
                        <span class="supplier-stat-value">10+</span>
                        <span class="supplier-stat-label">Years in Business</span>
                    </div>
                    <div class="supplier-stat">
                        <span class="supplier-stat-value">100%</span>
                        <span class="supplier-stat-label">Response Rate</span>
                    </div>
                    <div class="supplier-stat">
                        <span class="supplier-stat-value">≤24h</span>
                        <span class="supplier-stat-label">Response Time</span>
                    </div>
                </div>
            </div>

            <!-- ═══════════════════════════════════════ -->
            <!-- Tabs Section: Details                   -->
            <!-- ═══════════════════════════════════════ -->
            <div class="product-tabs-container">
                <div class="tabs-header">
                    <button class="tab-btn active" onclick="openTab(event, 'Description')">Product Description</button>
                    <button class="tab-btn" onclick="openTab(event, 'Features')">Key Features</button>
                    <button class="tab-btn" onclick="openTab(event, 'Specifications')">Specifications</button>
                    <?php if ($brochure_url): ?>
                        <button class="tab-btn" onclick="openTab(event, 'Downloads')">Brochure</button>
                    <?php endif; ?>
                </div>

                <div class="tabs-content">
                    <!-- Description Tab -->
                    <div id="Description" class="tab-pane active">
                        <h3>Product Overview</h3>
                        <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>

                        <h3 class="mt-4">Applications</h3>
                        <p>This equipment is heavily utilized in commercial poultry slaughterhouses and processing lines to automate the workflow, reduce manual labor, and ensure high hygiene standards compliant with international food safety regulations.</p>
                    </div>

                    <!-- Features Tab -->
                    <div id="Features" class="tab-pane">
                        <h3>Key Features</h3>
                        <?php
                        if (!empty($product['key_features'])) {
                            echo "<ul>";
                            $features = explode("\n", $product['key_features']);
                            foreach ($features as $feature) {
                                if (trim($feature) !== '') {
                                    echo "<li>" . htmlspecialchars(trim($feature)) . "</li>";
                                }
                            }
                            echo "</ul>";
                        } else {
                            echo "<p>Detailed features not provided for this model. Please contact the supplier for more information.</p>";
                        }
                        ?>
                    </div>

                    <!-- Specifications Tab -->
                    <div id="Specifications" class="tab-pane">
                        <h3>Technical Specifications</h3>
                        <table class="specs-table">
                            <tbody>
                                <?php
                                $specs = [
                                    'Model' => 'model',
                                    'Machine Type' => 'machine_type',
                                    'Processing Capacity' => 'capacity',
                                    'Power Requirement' => 'power_requirement',
                                    'Material' => 'material',
                                    'Dimensions' => 'dimensions',
                                    'Weight' => 'weight',
                                    'Voltage' => 'voltage',
                                    'Country of Origin' => 'origin_country'
                                ];

                                foreach ($specs as $label => $key) {
                                    if (!empty($product[$key])) {
                                        echo "<tr>";
                                        echo "<th>{$label}</th>";
                                        echo "<td>" . htmlspecialchars($product[$key]) . "</td>";
                                        echo "</tr>";
                                    }
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Downloads Tab -->
                    <?php if ($brochure_url): ?>
                        <div id="Downloads" class="tab-pane">
                            <h3>Product Documentation</h3>
                            <p>Download the official product brochure for detailed technical specifications and installation guidelines.</p>
                            <a href="<?php echo htmlspecialchars($brochure_url); ?>" target="_blank" class="brochure-download">
                                <i class="fa-solid fa-file-pdf"></i>
                                Download PDF Brochure
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ═══════════════════════════════════════ -->
            <!-- Company Profile Section                 -->
            <!-- ═══════════════════════════════════════ -->
            <div class="company-profile-section">
                <h3><i class="fa-solid fa-building" style="color: #ff6a00; margin-right: 8px;"></i> Company Profile</h3>
                <div class="company-info-grid">
                    <div class="company-info-item">
                        <i class="fa-solid fa-industry"></i>
                        <div>
                            <div class="info-label">Business Type</div>
                            <div class="info-value">Manufacturer & Supplier</div>
                        </div>
                    </div>
                    <div class="company-info-item">
                        <i class="fa-solid fa-location-dot"></i>
                        <div>
                            <div class="info-label">Location</div>
                            <div class="info-value">Khartoum, Sudan</div>
                        </div>
                    </div>
                    <div class="company-info-item">
                        <i class="fa-solid fa-calendar-check"></i>
                        <div>
                            <div class="info-label">Year Established</div>
                            <div class="info-value">2015</div>
                        </div>
                    </div>
                    <div class="company-info-item">
                        <i class="fa-solid fa-gears"></i>
                        <div>
                            <div class="info-label">Main Products</div>
                            <div class="info-value">Poultry Equipment</div>
                        </div>
                    </div>
                    <div class="company-info-item">
                        <i class="fa-solid fa-earth-americas"></i>
                        <div>
                            <div class="info-label">Markets Served</div>
                            <div class="info-value">Africa & Middle East</div>
                        </div>
                    </div>
                    <div class="company-info-item">
                        <i class="fa-solid fa-envelope"></i>
                        <div>
                            <div class="info-label">Contact</div>
                            <div class="info-value">altarteelinvesment@gmail.com</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- RFQ Modal -->
    <div class="modal-overlay" id="rfqModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Contact Supplier</h3>
                <button class="close-modal" onclick="closeRFQModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="rfqForm" onsubmit="submitRFQ(event)">
                    <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">

                    <div class="form-group">
                        <label>Product Name</label>
                        <input type="text" value="<?php echo htmlspecialchars($product['product_name']); ?>" readonly style="background:#f9f9f9; cursor:not-allowed; color: #666;">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Quantity Required</label>
                            <input type="number" name="quantity" id="rfq_qty" value="1" min="1" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Your Name *</label>
                        <input type="text" name="customer_name" required placeholder="Enter your full name">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Email Address *</label>
                            <input type="email" name="email" required placeholder="name@company.com">
                        </div>
                        <div class="form-group">
                            <label>Phone Number *</label>
                            <input type="text" name="phone" required placeholder="+1 234 567 8900">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Message to Supplier</label>
                        <textarea name="message" rows="4" placeholder="I'm interested in this product. Please send me the latest price, MOQ, and lead time."></textarea>
                    </div>

                    <button type="submit" class="btn-rfq" style="width: 100%;">
                        <i class="fa-solid fa-paper-plane"></i> Send Inquiry
                    </button>

                    <!-- Notification Area -->
                    <div id="rfqNotification" style="margin-top: 15px; display: none; padding: 12px 16px; border-radius: 6px; font-weight: 600; text-align: center; font-size: 14px;"></div>
                </form>
            </div>
        </div>
    </div>


    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>&copy; 2026 AL-Tarteel Investment Co. Ltd. (TICO). All rights reserved.</p>
        </div>
    </footer>

    <script>
        // Image Gallery Swap
        function changeImage(src, element) {
            document.getElementById('mainProductImage').src = src;
            // Update active thumbnail state
            document.querySelectorAll('.thumbnail').forEach(t => t.classList.remove('active'));
            element.classList.add('active');
        }

        // Quantity Link Updater
        function updateBuyNowLink() {
            var qty = document.getElementById('qty').value;
            var buyLink = document.getElementById('buyNowLink');
            if(buyLink) {
                buyLink.href = 'checkout.php?id=<?php echo $product_id; ?>&qty=' + qty;
            }
        }

        // Tab System
        function openTab(evt, tabName) {
            // Hide all tab panes
            var tabPanes = document.getElementsByClassName("tab-pane");
            for (var i = 0; i < tabPanes.length; i++) {
                tabPanes[i].style.display = "none";
                tabPanes[i].classList.remove("active");
            }

            // Remove active class from buttons
            var tabBtns = document.getElementsByClassName("tab-btn");
            for (var i = 0; i < tabBtns.length; i++) {
                tabBtns[i].classList.remove("active");
            }

            // Show current tab
            document.getElementById(tabName).style.display = "block";
            // Add slight timeout for animation
            setTimeout(() => {
                document.getElementById(tabName).classList.add("active");
            }, 10);

            evt.currentTarget.classList.add("active");
        }

        // --- RFQ Modal Handling ---

        function openRFQModal() {
            // sync qty
            document.getElementById('rfq_qty').value = document.getElementById('qty').value;
            // show modal
            document.getElementById('rfqModal').classList.add('active');
            // reset notification box just in case
            document.getElementById('rfqNotification').style.display = 'none';
        }

        function closeRFQModal() {
            document.getElementById('rfqModal').classList.remove('active');
        }

        // Close when clicking outside of modal-content
        document.getElementById('rfqModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeRFQModal();
            }
        });

        // AJAX Submission
        function submitRFQ(e) {
            e.preventDefault();

            const form = document.getElementById('rfqForm');
            const btn = form.querySelector('button[type="submit"]');
            const ogText = btn.innerHTML;

            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Submitting...';
            btn.disabled = true;

            const formData = new FormData(form);

            fetch('submit_rfq.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    const notify = document.getElementById('rfqNotification');
                    notify.style.display = 'block';

                    if (data.status === 'success') {
                        notify.style.backgroundColor = '#f0faf4';
                        notify.style.color = '#00a950';
                        notify.style.border = '1px solid #d4f0e0';
                        notify.innerText = data.message;
                        form.reset();
                        // Auto close after 3 seconds
                        setTimeout(() => {
                            closeRFQModal();
                            notify.style.display = 'none';
                            btn.innerHTML = ogText;
                            btn.disabled = false;
                        }, 3000);
                    } else {
                        notify.style.backgroundColor = '#fef2f2';
                        notify.style.color = '#cc0c00';
                        notify.style.border = '1px solid #fecaca';
                        notify.innerText = data.message || "An error occurred.";
                        btn.innerHTML = ogText;
                        btn.disabled = false;
                    }
                })
                .catch(err => {
                    const notify = document.getElementById('rfqNotification');
                    notify.style.display = 'block';
                    notify.style.backgroundColor = '#fef2f2';
                    notify.style.color = '#cc0c00';
                    notify.innerText = "Network error. Please try again.";
                    btn.innerHTML = ogText;
                    btn.disabled = false;
                });
        }
    </script>
</body>

</html>