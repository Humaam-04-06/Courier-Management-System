<?php
/**
 * Footer - Courier Management System
 * Modern professional footer with dynamic content
 */
?>

<footer class="footer">
    <div class="footer-container">
            <!-- Footer Top -->
            <div class="footer-top">
                <!-- Company Info -->
                <div class="footer-column">
                    <h3 class="footer-title">Swift<span class="footer-highlight">Courier</span></h3>
                    <p class="footer-description">
                        Pakistan's most reliable courier service. Fast, secure, and affordable delivery solutions across
                        all major cities.
                    </p>
                    <div class="footer-contact">
                        <p><strong>Phone:</strong> <?php echo SITE_PHONE; ?></p>
                        <p><strong>Email:</strong> <?php echo SITE_EMAIL; ?></p>
                    </div>
                </div>

                <!-- Quick Links -->
                <div class="footer-column">
                    <h4 class="footer-heading">Quick Links</h4>
                    <ul class="footer-links">
                        <li><a href="<?php echo BASE_URL; ?>index.php">Home</a></li>
                        <li><a href="<?php echo BASE_URL; ?>about.php">About Us</a></li>
                        <li><a href="<?php echo BASE_URL; ?>services.php">Services</a></li>
                        <!-- <li><a href="<?php echo BASE_URL; ?>pricing.php">Pricing</a></li> -->
                        <li><a href="<?php echo BASE_URL; ?>track.php">Track Order</a></li>
                    </ul>
                </div>

                <!-- Services -->
                <div class="footer-column">
                    <h4 class="footer-heading">Our Services</h4>
                    <ul class="footer-links">
                        <li><a href="<?php echo BASE_URL; ?>services.php#express">Express Delivery</a></li>
                        <li><a href="<?php echo BASE_URL; ?>services.php#standard">Standard Delivery</a></li>
                        <li><a href="<?php echo BASE_URL; ?>services.php#economy">Economy Delivery</a></li>
                        <li><a href="<?php echo BASE_URL; ?>services.php#same-day">Same Day Delivery</a></li>
                        <li><a href="<?php echo BASE_URL; ?>services.php#overnight">Overnight Delivery</a></li>
                    </ul>
                </div>

                <!-- Support -->
                <div class="footer-column">
                    <h4 class="footer-heading">Support</h4>
                    <ul class="footer-links">
                        <li><a href="<?php echo BASE_URL; ?>contact.php">Contact Us</a></li>
                        <li><a href="<?php echo BASE_URL; ?>contact.php#faq">FAQ</a></li>
                        <!-- <li><a href="<?php echo BASE_URL; ?>terms.php">Terms & Conditions</a></li> -->
                        <!-- <li><a href="<?php echo BASE_URL; ?>privacy.php">Privacy Policy</a></li> -->
                        <?php if (!isset($_SESSION['user_id'])): ?>
                            <li><a href="<?php echo BASE_URL; ?>register.php">Register</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>

            <!-- Footer Divider -->
            <div class="footer-divider"></div>

            <!-- Footer Bottom -->
            <div class="footer-bottom">
                <div class="footer-copyright">
                    <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All Rights Reserved.</p>
                </div>
                <div class="footer-social">
                    <p>Follow Us:</p>
                    <div class="social-links">
                        <a href="https://www.facebook.com/" class="social-link" title="Facebook" aria-label="Facebook">Facebook</a>
                        <a href="https://x.com/?lang=en" class="social-link" title="Twitter" aria-label="Twitter">Twitter</a>
                        <a href="https://www.instagram.com/" class="social-link" title="Instagram" aria-label="Instagram">Instagram</a>
                        <a href="https://pk.linkedin.com/" class="social-link" title="LinkedIn" aria-label="LinkedIn">LinkedIn</a>
                    </div>
                </div>
            </div>
    </div>
</footer>