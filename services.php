<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="TICO Services — Comprehensive solutions to support your poultry equipment needs from selection to support.">
    <title>TICO | Our Services</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="services.css">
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
                <a href="categories.php">Products</a>
                <a href="services.php" class="active">Services</a>
                <a href="index.php#about">About Us</a>
                <a href="index.php#contact">Contact</a>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php
                    $displayName = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : (isset($_SESSION['username']) ? $_SESSION['username'] : 'User');
                    $initial = !empty($displayName) ? strtoupper(substr($displayName, 0, 1)) : 'U';
                    ?>
                    <a href="profile.php" class="user-avatar-link" title="<?php echo htmlspecialchars($displayName); ?>">
                        <div class="user-avatar">
                            <?php echo $initial; ?>
                        </div>
                    </a>
                    <a href="logout.php" class="btn-outline btn-logout">
                        <i class="fa-solid fa-right-from-bracket"></i> Logout
                    </a>
                <?php else: ?>
                    <a class="btn-outline" href="login.php">
                        <i class="fa-solid fa-right-to-bracket"></i> Login
                    </a>
                    <a class="btn" href="register.php">
                        <i class="fa-solid fa-user-plus"></i> Register
                    </a>
                <?php endif; ?>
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

    <!-- 1. Hero Section -->
    <section class="services-hero">
        <div class="services-hero-content container">
            <h1>Our Services</h1>
            <p>Comprehensive solutions to support your poultry equipment needs from selection to support.</p>
            <div class="services-hero-buttons">
                <a href="categories.php" class="btn btn-large">Browse Products</a>
                <a href="index.php#contact" class="btn-outline btn-large btn-outline-light">Contact Us</a>
            </div>
        </div>
        <div class="services-hero-overlay"></div>
    </section>

    <!-- 2. Services Section (Grid layout with icons) -->
    <section class="services-grid-section">
        <div class="container">
            <div class="section-heading text-center">
                <h2>What We Offer</h2>
                <div class="heading-underline"></div>
            </div>
            
            <div class="services-grid">
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fa-solid fa-comments-dollar"></i>
                    </div>
                    <h3>Equipment Consultation</h3>
                    <p>Help customers choose the right poultry processing equipment based on their unique operational needs and scale.</p>
                </div>
                
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fa-solid fa-screwdriver-wrench"></i>
                    </div>
                    <h3>Installation & Setup Guidance</h3>
                    <p>Offer comprehensive guidance and step-by-step support for proper equipment installation and initial setup.</p>
                </div>
                
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fa-solid fa-headset"></i>
                    </div>
                    <h3>Maintenance & After-Sales Support</h3>
                    <p>Provide reliable ongoing assistance, expert troubleshooting, and preventative maintenance advice.</p>
                </div>
                
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fa-solid fa-gears"></i>
                    </div>
                    <h3>Spare Parts & Accessories Support</h3>
                    <p>Help customers quickly identify and source compatible spare parts and performance-enhancing accessories.</p>
                </div>
                
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fa-solid fa-laptop-medical"></i>
                    </div>
                    <h3>Online Ordering Assistance</h3>
                    <p>Guide users seamlessly through browsing products, adding to cart, and completing secure purchases online.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. Process Section -->
    <section class="process-section">
        <div class="container">
            <div class="section-heading text-center">
                <h2>How It Works</h2>
                <div class="heading-underline"></div>
            </div>
            
            <div class="process-horizontal-layout">
                <div class="process-step">
                    <div class="process-number">1</div>
                    <h4>Browse Products</h4>
                    <p>Explore our catalog</p>
                </div>
                
                <div class="process-divider">
                    <i class="fa-solid fa-chevron-right"></i>
                </div>
                
                <div class="process-step">
                    <div class="process-number">2</div>
                    <h4>View Details</h4>
                    <p>Check specifications</p>
                </div>
                
                <div class="process-divider">
                    <i class="fa-solid fa-chevron-right"></i>
                </div>
                
                <div class="process-step">
                    <div class="process-number">3</div>
                    <h4>Add to Cart</h4>
                    <p>Select required items</p>
                </div>
                
                <div class="process-divider">
                    <i class="fa-solid fa-chevron-right"></i>
                </div>
                
                <div class="process-step">
                    <div class="process-number">4</div>
                    <h4>Checkout</h4>
                    <p>Secure payment</p>
                </div>
                
                <div class="process-divider">
                    <i class="fa-solid fa-chevron-right"></i>
                </div>
                
                <div class="process-step">
                    <div class="process-number">5</div>
                    <h4>Receive Support</h4>
                    <p>Ongoing assistance</p>
                </div>
            </div>
        </div>
    </section>

    <!-- 4. Why Choose Us Section -->
    <section class="why-choose-us">
        <div class="container why-choose-grid">
            <div class="why-choose-img">
                <div class="img-wrapper">
                    <img src="images/why_choose_us_placeholder.jpg" alt="Why Choose TICO" id="whyChooseImg" onerror="this.src='https://images.unsplash.com/photo-1588600878108-578307a3cc9d?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80'">
                </div>
            </div>
            <div class="why-choose-content">
                <div class="section-heading">
                    <h2>Why Choose Us</h2>
                    <div class="heading-underline left-aligned"></div>
                </div>
                <p class="why-intro">TICO provides more than just equipment. We deliver a comprehensive ecosystem designed for efficiency, reliability, and growth.</p>
                
                <ul class="why-list-feature">
                    <li>
                        <i class="fa-solid fa-circle-check"></i>
                        <span><strong>Centralized digital platform</strong> for managing all your poultry equipment needs.</span>
                    </li>
                    <li>
                        <i class="fa-solid fa-circle-check"></i>
                        <span><strong>Easy access</strong> to detailed product information and technical specifications.</span>
                    </li>
                    <li>
                        <i class="fa-solid fa-circle-check"></i>
                        <span><strong>Fast and reliable support</strong> from our team of industry experts.</span>
                    </li>
                    <li>
                        <i class="fa-solid fa-circle-check"></i>
                        <span><strong>User-friendly interface</strong> designed for seamless navigation and operation.</span>
                    </li>
                    <li>
                        <i class="fa-solid fa-circle-check"></i>
                        <span><strong>Secure system</strong> protecting your vital business and transactional data.</span>
                    </li>
                </ul>
            </div>
        </div>
    </section>

    <!-- 5. Call-To-Action Section -->
    <section class="cta-section">
        <div class="container text-center">
            <h2>Need help choosing the right equipment?</h2>
            <p>Our experts are ready to provide tailored recommendations for your specific operational scale.</p>
            <div class="cta-buttons">
                <a href="index.php#contact" class="btn-outline btn-outline-light btn-large">Contact Us</a>
                <a href="categories.php" class="btn btn-large btn-light">Explore Products</a>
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
