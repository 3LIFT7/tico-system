<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>TICO | Poultry Equipment Solutions</title>
    <link rel="stylesheet" href="style.css">
    <!-- Font Awesome Icons for category icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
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
                <a href="index.php" class="active">Home</a>
                <a href="categories.php">Products</a>
                <a href="services.php">Services</a>
                <a href="#about">About Us</a>
                <a href="#contact">Contact</a>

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

    <!-- Hero Section with Video -->
    <section class="hero-video">
        <video autoplay muted loop playsinline class="bg-video">
            <source src="videos/Untitled design (1).mp4" type="video/mp4">
            Your browser does not support the video tag.
        </video>

        <div class="video-overlay"></div>

        <div class="hero-content">
            <h1>
                PROFESSIONAL POULTRY EQUIPMENT<br>
                FOR MODERN PROCESSING OPERATIONS
            </h1>
            <p>
                AL-Tarteel Investment Co. Ltd. (TICO) supplies reliable poultry
                processing and production equipment for modern farming systems.
            </p>
        </div>
    </section>

    <!-- Product Categories Section -->
    <section class="product-categories">
        <div class="category-intro">
            <h2>Our Product Range</h2>
            <p>
                Explore our comprehensive range of high-performance poultry equipment.
                From automated egg production and gentle handling systems to advanced slaughter lines
                and efficient feeding solutions, TICO provides the technology you need for modern farming.
            </p>
        </div>

        <div class="container icon-grid">
            <a href="categories.php?category=egg" class="icon-card">
                <i class="fa-solid fa-egg"></i>
                <span>Egg Production Equipment</span>
            </a>

            <a href="categories.php?category=slaughter" class="icon-card">
                <i class="fa-solid fa-drumstick-bite"></i>
                <span>Slaughtering Equipment</span>
            </a>

            <a href="categories.php?category=feeding" class="icon-card">
                <i class="fa-solid fa-bowl-food"></i>
                <span>Poultry Feeding Equipment</span>
            </a>
        </div>
    </section>

    <!-- Service Section -->
    <section class="service-section" id="services">
        <div class="container">
            <div class="service-grid">
                <div class="service-img">
                    <img src="images/service_poultry_maintenance.png" alt="Poultry Service Engineering">
                </div>
                <div class="service-text">
                    <h2>Service</h2>
                    <p>
                        To support our customers with the optimum service solutions, we focus
                        on tailoring service partnerships to our customers’ specific
                        requirements. Each service solution is designed as a partnership
                        between our local service specialists and customers, to ensure it
                        addresses specific needs.
                    </p>
                    <p>
                        At TICO, we envision a world where food is produced safely, sustainably
                        and affordably. These goals are only achievable through close
                        collaboration with our customers and partners around the world.
                    </p>
                    <p>
                        Our extensive global sales and service network spans 30 countries and
                        six continents, so expert help is close at hand wherever you are. We
                        believe in global knowledge and local solutions.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Company Overview / Info Bar -->
    <section class="overview" id="about">
        <div class="container overview-grid">
            <div class="overview-column">
                <h3>About Us</h3>
                <p>
                    AL-Tarteel Investment Co. Ltd. (TICO) is a specialized supplier of poultry processing,
                    feeding, and egg production equipment designed for modern, large-scale operations.
                    This web-based system provides a structured platform where stakeholders can browse
                    product categories, access technical and operational information, and maintain
                    consistent communication with the company.
                </p>
            </div>

            <div class="overview-column" id="contact">
                <h3>Contact Us</h3>
                <p><strong>Company Name:</strong> AL-Tarteel Investment Co. Ltd. (TICO)</p>
                <p><strong>Email:</strong> altarteelinvesment@gmail.com</p>
                <p><strong>Phone:</strong> +249 12 384 7221</p>
                <p><strong>Location:</strong> Khartoum, Sudan</p>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>© 2026 AL-Tarteel Investment Co. Ltd. (TICO). All rights reserved.</p>
        </div>
    </footer>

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

        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                const href = this.getAttribute('href');
                if (href !== '#' && href.length > 1) {
                    const target = document.querySelector(href);
                    if (target) {
                        e.preventDefault();
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                        // Close mobile menu if open
                        mainNav.classList.remove('active');
                        const icon = mobileMenuToggle?.querySelector('i');
                        icon?.classList.add('fa-bars');
                        icon?.classList.remove('fa-xmark');
                    }
                }
            });
        });
    </script>
</body>

</html>