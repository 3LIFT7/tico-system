<?php
// Resolve link prefix so footer links work from subfolders (e.g. customer/)
$base_path = isset($path_prefix) ? $path_prefix : (isset($base_path) ? $base_path : '');
?>
    <footer class="footer">
        <div class="container">
            <div class="footer-top">
                <div class="footer-brand">
                    <a href="<?php echo $base_path; ?>index.php" class="footer-logo">T<span style="color: var(--primary-color);">I</span>CO</a>
                    <p class="footer-tagline">Supporting the agricultural community with excellence and integrity since 2010.</p>
                    <div class="footer-contact">
                        <p>Questions? <a href="mailto:support@tico-system.com" style="color: var(--primary-color); text-decoration: none; font-weight: 600;">support@tico-system.com</a></p>
                    </div>
                    <div class="footer-social">
                        <a href="#" class="social-icon" aria-label="TICO on Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                        <a href="#" class="social-icon" aria-label="TICO on X"><i class="fa-brands fa-twitter"></i></a>
                        <a href="#" class="social-icon" aria-label="TICO on LinkedIn"><i class="fa-brands fa-linkedin-in"></i></a>
                        <a href="#" class="social-icon" aria-label="TICO on Instagram"><i class="fa-brands fa-instagram"></i></a>
                    </div>
                </div>

                <div class="footer-links-group">
                    <h4>Quick Links</h4>
                    <ul class="footer-links">
                        <li><a href="<?php echo $base_path; ?>index.php">Home</a></li>
                        <li><a href="<?php echo $base_path; ?>about.php">About Us</a></li>
                        <li><a href="<?php echo $base_path; ?>categories.php">Equipment</a></li>
                        <li><a href="<?php echo $base_path; ?>services.php">Solutions</a></li>
                    </ul>
                </div>

                <?php if (isset($_SESSION['user_id'])): ?>
                <div class="footer-links-group">
                    <h4>My Account</h4>
                    <ul class="footer-links">
                        <li><a href="<?php echo $base_path; ?>profile.php">My Profile</a></li>
                        <li><a href="<?php echo $base_path; ?>customer/my_orders.php">My Orders</a></li>
                        <li><a href="<?php echo $base_path; ?>customer/messages.php">My Messages</a></li>
                        <li><a href="<?php echo $base_path; ?>cart.php">My Cart</a></li>
                    </ul>
                </div>
                <?php endif; ?>

                <div class="footer-links-group">
                    <h4>Support</h4>
                    <ul class="footer-links">
                        <li><a href="<?php echo $base_path; ?>services.php?tab=after-sales">Help Center</a></li>
                        <li><a href="<?php echo $base_path; ?>contact.php">Contact Us</a></li>
                    </ul>
                </div>
            </div>

            <div class="footer-bottom">
                <p>&copy; 2026 TICO (AL-Tarteel Investment Co. Ltd.). All rights reserved.</p>
                <div class="footer-legal">
                    <a href="#">Privacy Policy</a>
                    <a href="#">Terms of Service</a>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>
