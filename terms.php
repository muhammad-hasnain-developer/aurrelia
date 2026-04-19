<?php
/**
 * LUXEHOME - Terms & Conditions Page
 */
require_once 'includes/config.php';

$pageTitle = 'Terms & Conditions';
$currentPage = 'terms';

include 'includes/header.php';
?>

<!-- Breadcrumb -->
<section class="breadcrumb-section">
    <div class="container">
        <div class="breadcrumb">
            <a href="index.php">Home</a>
            <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
            <span class="breadcrumb-current">Terms & Conditions</span>
        </div>
        <h1 class="page-title">Terms & Conditions</h1>
    </div>
</section>

<!-- Terms Section -->
<section class="section">
    <div class="container">
        <div class="legal-content">
            <p class="last-updated"><strong>Last Updated:</strong> <?php echo date('F j, Y'); ?></p>
            
            <div class="legal-section">
                <h2>1. Introduction</h2>
                <p>Welcome to LUXEHOME. By accessing our website and placing orders, you agree to these Terms & Conditions. Please read them carefully before using our services.</p>
            </div>
            
            <div class="legal-section">
                <h2>2. Definitions</h2>
                <ul>
                    <li><strong>"We," "Us," "Our"</strong> refers to LUXEHOME</li>
                    <li><strong>"You," "Your"</strong> refers to the customer or user</li>
                    <li><strong>"Products"</strong> refers to furniture and home decor items sold on our website</li>
                    <li><strong>"Order"</strong> refers to your request to purchase products</li>
                </ul>
            </div>
            
            <div class="legal-section">
                <h2>3. Orders and Acceptance</h2>
                <p>All orders placed through our website are subject to acceptance. We reserve the right to refuse or cancel any order for reasons including:</p>
                <ul>
                    <li>Product unavailability</li>
                    <li>Errors in product information or pricing</li>
                    <li>Suspected fraudulent activity</li>
                    <li>Issues with payment authorization</li>
                </ul>
            </div>
            
            <div class="legal-section">
                <h2>4. Pricing and Payment</h2>
                <ul>
                    <li>All prices are listed in Pakistani Rupees (PKR) and inclusive of applicable taxes</li>
                    <li>Prices may change without notice, but confirmed orders will honor the price at time of purchase</li>
                    <li>We accept Cash on Delivery, Bank Transfer, Credit/Debit Cards, and PayPal</li>
                    <li>Orders are confirmed only after full payment is received (for online payments)</li>
                </ul>
            </div>
            
            <div class="legal-section">
                <h2>5. Shipping and Delivery</h2>
                <ul>
                    <li>Delivery times are estimates and may vary based on location and product availability</li>
                    <li>Risk of loss and title for items pass to you upon delivery</li>
                    <li>We are not responsible for delays caused by circumstances beyond our control</li>
                    <li>Please inspect items upon delivery and report any damage immediately</li>
                </ul>
            </div>
            
            <div class="legal-section">
                <h2>6. Returns and Refunds</h2>
                <ul>
                    <li>Items can be returned within 7 days of delivery</li>
                    <li>Items must be unused and in original packaging</li>
                    <li>Custom-made items cannot be returned unless defective</li>
                    <li>Refunds will be processed within 5-7 business days of receiving returned items</li>
                </ul>
                <p>For complete details, please visit our <a href="returns.php">Returns & Exchanges</a> page.</p>
            </div>
            
            <div class="legal-section">
                <h2>7. Product Descriptions</h2>
                <p>We make every effort to display our products accurately. However:</p>
                <ul>
                    <li>Colors may vary slightly due to monitor settings</li>
                    <li>Dimensions are approximate and may have minor variations</li>
                    <li>Wood grain patterns and natural materials may vary from photos</li>
                    <li>We reserve the right to correct errors and update product information</li>
                </ul>
            </div>
            
            <div class="legal-section">
                <h2>8. Warranty</h2>
                <ul>
                    <li>We provide a 1-year warranty against manufacturing defects</li>
                    <li>Warranty does not cover normal wear and tear, misuse, or accidental damage</li>
                    <li>Proof of purchase is required for warranty claims</li>
                    <li>Our liability is limited to repair, replacement, or refund at our discretion</li>
                </ul>
            </div>
            
            <div class="legal-section">
                <h2>9. Intellectual Property</h2>
                <p>All content on this website, including images, text, logos, and designs, is the property of LUXEHOME and protected by copyright laws. Unauthorized use is prohibited.</p>
            </div>
            
            <div class="legal-section">
                <h2>10. Limitation of Liability</h2>
                <p>LUXEHOME shall not be liable for any indirect, incidental, special, or consequential damages arising from the use of our products or services.</p>
            </div>
            
            <div class="legal-section">
                <h2>11. Governing Law</h2>
                <p>These terms shall be governed by and construed in accordance with the laws of Pakistan. Any disputes shall be subject to the exclusive jurisdiction of the courts in Karachi.</p>
            </div>
            
            <div class="legal-section">
                <h2>12. Changes to Terms</h2>
                <p>We reserve the right to modify these Terms & Conditions at any time. Changes will be effective immediately upon posting to the website.</p>
            </div>
            
            <div class="legal-section">
                <h2>13. Contact Information</h2>
                <p>For questions about these Terms & Conditions, please contact us:</p>
                <ul class="contact-info">
                    <li><i class="fas fa-envelope"></i> Email: support@luxehome.pk</li>
                    <li><i class="fas fa-phone"></i> Phone: +92 300 1234567</li>
                    <li><i class="fas fa-map-marker-alt"></i> Address: Main Street, Karachi, Pakistan</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<style>
.legal-content { max-width: 900px; margin: 0 auto; }
.last-updated { color: #666; font-style: italic; margin-bottom: 30px; }
.legal-section { margin-bottom: 40px; }
.legal-section h2 { color: #1a1a1a; font-size: 24px; margin-bottom: 15px; }
.legal-section p { color: #555; line-height: 1.7; margin-bottom: 15px; }
.legal-section ul { margin: 15px 0; padding-left: 25px; }
.legal-section li { color: #555; line-height: 1.7; margin-bottom: 8px; }
.contact-info { list-style: none; padding: 0; }
.contact-info li { padding: 8px 0; }
.contact-info i { width: 25px; color: #d4af37; }
</style>

<?php include 'includes/footer.php'; ?>
