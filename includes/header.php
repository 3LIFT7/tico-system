<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Set path prefix if not already set (e.g., for subfolders like customer/)
$base_path = isset($path_prefix) ? $path_prefix : '';

// Current page for active-nav highlighting
$tc_current = basename($_SERVER['PHP_SELF']);
// Map each nav item to the page(s) that should light it up
function tc_nav_active($current, array $pages) {
    return in_array($current, $pages, true) ? ' active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) : 'TICO — Advanced Poultry Equipment'; ?></title>
    <?php if (!empty($page_description)): ?>
    <meta name="description" content="<?php echo htmlspecialchars($page_description); ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="<?php echo $base_path; ?>style.css?v=<?php echo time(); ?>">
    <?php if (!empty($page_css)): foreach ((array)$page_css as $css): ?>
    <link rel="stylesheet" href="<?php echo $base_path . $css; ?>?v=<?php echo time(); ?>">
    <?php endforeach; endif; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
    <header class="header" id="mainHeader">
        <div class="container header-flex">
            <a href="<?php echo $base_path; ?>index.php" class="logo" aria-label="TICO home">
                <span class="logo-text">T<span class="logo-accent">I</span>CO</span>
            </a>

            <button class="header-toggle" id="mobileMenuToggle" aria-label="Toggle navigation" aria-expanded="false">
                <i class="fa-solid fa-bars"></i>
            </button>

            <nav class="nav" id="mainNav">
                <a href="<?php echo $base_path; ?>index.php" class="<?php echo trim(tc_nav_active($tc_current, ['index.php'])); ?>">Home</a>
                <a href="<?php echo $base_path; ?>categories.php" class="<?php echo trim(tc_nav_active($tc_current, ['categories.php', 'product.php'])); ?>">Products</a>
                <a href="<?php echo $base_path; ?>services.php" class="<?php echo trim(tc_nav_active($tc_current, ['services.php'])); ?>">Services</a>
                <a href="<?php echo $base_path; ?>about.php" class="<?php echo trim(tc_nav_active($tc_current, ['about.php'])); ?>">About Us</a>
                <a href="<?php echo $base_path; ?>contact.php" class="<?php echo trim(tc_nav_active($tc_current, ['contact.php'])); ?>">Contact</a>

                <?php
                $cart_count = 0;
                if (isset($_SESSION['cart'])) {
                    foreach ($_SESSION['cart'] as $qty) $cart_count += $qty;
                }
                ?>
                <a href="<?php echo $base_path; ?>cart.php" class="cart-icon-link" aria-label="Cart<?php echo $cart_count > 0 ? ' (' . $cart_count . ' items)' : ''; ?>">
                    <i class="fa-solid fa-cart-shopping"></i>
                    <span id="cartBadgeCount" class="cart-badge" style="display:<?php echo $cart_count > 0 ? 'flex' : 'none'; ?>;"><?php echo $cart_count; ?></span>
                </a>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php
                    $displayName = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : (isset($_SESSION['username']) ? $_SESSION['username'] : 'User');
                    ?>
                    <a href="<?php echo $base_path; ?>profile.php" class="user-avatar-link" title="<?php echo htmlspecialchars($displayName); ?>">
                        <div class="user-avatar">
                            <?php if (!empty($_SESSION['profile_image'])): ?>
                                <img src="<?php echo $base_path; ?>uploads/profiles/<?php echo htmlspecialchars($_SESSION['profile_image']); ?>" alt="<?php echo htmlspecialchars($displayName); ?> profile photo">
                            <?php else: ?>
                                <i class="fa-regular fa-user"></i>
                            <?php endif; ?>
                        </div>
                        <span class="user-name"><?php echo htmlspecialchars($displayName); ?></span>
                    </a>
                    <a href="<?php echo $base_path; ?>logout.php" class="btn-outline btn-logout">
                        <i class="fa-solid fa-right-from-bracket"></i> Logout
                    </a>
                <?php else: ?>
                    <a class="btn-outline" href="<?php echo $base_path; ?>auth.php"><i class="fa-solid fa-right-to-bracket"></i> Login</a>
                    <a class="btn" href="<?php echo $base_path; ?>auth.php?action=register"><i class="fa-solid fa-user-plus"></i> Register</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <script>
        const mobileMenuToggle = document.getElementById('mobileMenuToggle');
        const mainNav = document.getElementById('mainNav');
        const header = document.getElementById('mainHeader');

        if (mobileMenuToggle) {
            mobileMenuToggle.addEventListener('click', () => {
                const open = mainNav.classList.toggle('active');
                mobileMenuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                const icon = mobileMenuToggle.querySelector('i');
                icon.classList.toggle('fa-bars');
                icon.classList.toggle('fa-xmark');
            });
        }

        window.addEventListener('scroll', () => {
            if (window.scrollY > 50) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        });
    </script>

