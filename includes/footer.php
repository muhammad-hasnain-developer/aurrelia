<?php
/**
 * AURELIA - Footer Template
 * Cosmetics, Undergarments & Baskets Store
 */
?>
    <!-- Newsletter Section -->
    <section class="newsletter-section">
        <div class="container">
            <div class="newsletter-content">
                <div class="newsletter-text">
                    <span class="newsletter-badge"><i class="fas fa-paper-plane"></i> Newsletter</span>
                    <h3>Join <?php echo SITE_NAME; ?> Club</h3>
                    <p>Subscribe for exclusive beauty tips, special discounts on cosmetics and undergarments, and be the first to know about new arrivals!</p>
                    <div class="newsletter-benefits">
                        <span><i class="fas fa-check-circle"></i> Exclusive discounts</span>
                        <span><i class="fas fa-check-circle"></i> Beauty tips & trends</span>
                        <span><i class="fas fa-check-circle"></i> New arrivals first</span>
                    </div>
                </div>
                <div class="newsletter-form-wrapper">
                    <form class="newsletter-form" id="newsletterForm">
                        <div class="form-group">
                            <input type="text" name="name" placeholder="Your name (optional)">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="form-group">
                            <input type="email" name="email" placeholder="Enter your email address" required>
                            <i class="fas fa-envelope"></i>
                        </div>
                        <button type="submit" class="btn btn-gold btn-subscribe">
                            <span>Subscribe</span>
                            <i class="fas fa-arrow-right"></i>
                        </button>
                    </form>
                    <p class="newsletter-privacy"><i class="fas fa-lock"></i> We respect your privacy. <a href="<?php echo SITE_URL; ?>/unsubscribe.php" style="color: var(--color-primary);">Unsubscribe here</a>.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-main">
            <div class="container">
                <div class="footer-grid">
                    <!-- Brand Column -->
                    <div class="footer-brand">
                        <a href="index.php" class="logo"><?php echo SITE_NAME; ?></a>
                        <p>Your trusted destination for premium cosmetics, elegant undergarments, and beautiful baskets. Delivering quality products across Pakistan.</p>
                        <div class="footer-social">
                            <a href="<?php echo getSetting('facebook_url'); ?>" target="_blank"><i class="fab fa-facebook-f"></i></a>
                            <a href="<?php echo getSetting('instagram_url'); ?>" target="_blank"><i class="fab fa-instagram"></i></a>
                            <a href="<?php echo getSetting('twitter_url'); ?>" target="_blank"><i class="fab fa-twitter"></i></a>
                            <a href="<?php echo getSetting('pinterest_url'); ?>" target="_blank"><i class="fab fa-pinterest-p"></i></a>
                        </div>
                    </div>
                    
                    <!-- Shop Categories -->
                    <div class="footer-column">
                        <h4>Shop</h4>
                        <ul>
                            <li><a href="shop.php?category=cosmetics">Cosmetics</a></li>
                            <li><a href="shop.php?category=undergarments">Undergarments</a></li>
                            <li><a href="shop.php?category=baskets">Baskets</a></li>
                            <li><a href="shop.php?collection=new">New Arrivals</a></li>
                            <li><a href="shop.php?collection=featured">Featured</a></li>
                        </ul>
                    </div>
                    
                    <!-- Customer Service -->
                    <div class="footer-column">
                        <h4>Customer Care</h4>
                        <ul>
                            <li><a href="faq.php">FAQ</a></li>
                            <li><a href="shipping.php">Shipping Info</a></li>
                            <li><a href="returns.php">Returns & Exchanges</a></li>
                            <li><a href="size-guide.php">Size Guide</a></li>
                            <li><a href="contact.php">Contact Us</a></li>
                        </ul>
                    </div>
                    
                    <!-- Contact Info -->
                    <div class="footer-column">
                        <h4>Contact Us</h4>
                        <div class="footer-contact-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <span><?php echo getSetting('site_address'); ?></span>
                        </div>
                        <div class="footer-contact-item">
                            <i class="fas fa-phone"></i>
                            <span><?php echo getSetting('site_phone'); ?></span>
                        </div>
                        <div class="footer-contact-item">
                            <i class="fas fa-envelope"></i>
                            <span><?php echo getSetting('site_email'); ?></span>
                        </div>
                        <div class="footer-contact-item">
                            <i class="fas fa-clock"></i>
                            <span>Mon - Sat: 9:00 AM - 8:00 PM<br>Sunday: 11:00 AM - 6:00 PM (PKT)</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer Bottom -->
        <div class="footer-bottom">
            <div class="container">
                <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
                <div class="footer-payment">
                    <span style="color: rgba(255,255,255,0.8); font-size: 13px; margin-right: 15px;">We Accept:</span>
                    <i class="fas fa-money-bill-wave" title="Cash on Delivery" style="font-size: 24px; color: #fff; margin-right: 10px;"></i>
                    <i class="fas fa-university" title="Bank Transfer" style="font-size: 24px; color: #fff; margin-right: 10px;"></i>
                    <span title="JazzCash" style="color: #fff; font-weight: 600; font-size: 12px; margin-right: 10px;">JC</span>
                    <span title="Easypaisa" style="color: #fff; font-weight: 600; font-size: 12px;">EP</span>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- SweetAlert JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.all.min.js"></script>
    
    <!-- Custom JS -->
    <script src="<?php echo ASSETS_URL; ?>/js/main.js"></script>
    
    <?php if (isset($extraJS)): ?>
    <?php echo $extraJS; ?>
    <?php endif; ?>
</body>
</html>
<?php
// Flush output buffer to prevent blank pages
if (ob_get_level()) {
    ob_flush();
}
flush();
?>
