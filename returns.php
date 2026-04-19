<?php
/**
 * LUXEHOME - Returns & Exchanges Page
 */
require_once 'includes/config.php';

$pageTitle = 'Returns & Exchanges';
$currentPage = 'returns';

include 'includes/header.php';
?>

<!-- Breadcrumb -->
<section class="breadcrumb-section">
    <div class="container">
        <div class="breadcrumb">
            <a href="index.php">Home</a>
            <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
            <span class="breadcrumb-current">Returns & Exchanges</span>
        </div>
        <h1 class="page-title">Returns & Exchanges</h1>
    </div>
</section>

<!-- Returns Section -->
<section class="section">
    <div class="container">
        <div class="row">
            <div class="col-lg-8">
                <div class="content-block">
                    <h2>Return Policy</h2>
                    <p>We want you to be completely satisfied with your purchase. If for any reason you are not happy with your order, we offer a hassle-free return and exchange policy.</p>
                    
                    <div class="policy-highlight">
                        <i class="fas fa-calendar-check"></i>
                        <div>
                            <h4>7-Day Return Window</h4>
                            <p>You can return or exchange any item within 7 days of delivery.</p>
                        </div>
                    </div>
                    
                    <h3>Return Conditions</h3>
                    <ul class="info-list">
                        <li>Item must be unused and in original condition</li>
                        <li>Original packaging must be intact</li>
                        <li>All tags and labels must be attached</li>
                        <li>Proof of purchase (order number/invoice) is required</li>
                    </ul>
                    
                    <h3>Non-Returnable Items</h3>
                    <ul class="info-list">
                        <li>Custom-made or personalized furniture</li>
                        <li>Items marked as "Final Sale" or "Non-Returnable"</li>
                        <li>Items damaged due to misuse or improper care</li>
                        <li>Mattresses and bedding (for hygiene reasons)</li>
                    </ul>
                    
                    <h3>How to Initiate a Return</h3>
                    <ol class="process-steps">
                        <li>
                            <span class="step-number">1</span>
                            <div class="step-content">
                                <h4>Contact Us</h4>
                                <p>Email us at support@luxehome.pk or call +92 300 1234567 within 7 days of delivery.</p>
                            </div>
                        </li>
                        <li>
                            <span class="step-number">2</span>
                            <div class="step-content">
                                <h4>Provide Details</h4>
                                <p>Share your order number, item details, and reason for return with photos (if damaged).</p>
                            </div>
                        </li>
                        <li>
                            <span class="step-number">3</span>
                            <div class="step-content">
                                <h4>Return Authorization</h4>
                                <p>Our team will review and provide a Return Authorization Number (RAN).</p>
                            </div>
                        </li>
                        <li>
                            <span class="step-number">4</span>
                            <div class="step-content">
                                <h4>Schedule Pickup</h4>
                                <p>We will arrange pickup from your address or you can drop off at our designated location.</p>
                            </div>
                        </li>
                        <li>
                            <span class="step-number">5</span>
                            <div class="step-content">
                                <h4>Refund/Exchange</h4>
                                <p>Once received and inspected, we will process your refund or ship the exchanged item.</p>
                            </div>
                        </li>
                    </ol>
                    
                    <h3>Refund Information</h3>
                    <ul class="info-list">
                        <li><strong>Original Payment Method:</strong> Refunds will be processed to your original payment method</li>
                        <li><strong>Processing Time:</strong> 5-7 business days after we receive the returned item</li>
                        <li><strong>Bank Transfer:</strong> For COD orders, refund will be via bank transfer</li>
                        <li><strong>Shipping Costs:</strong> Original shipping costs are non-refundable unless item is defective</li>
                    </ul>
                    
                    <h3>Exchange Policy</h3>
                    <p>Exchanges are subject to availability. If the requested item is not available, we will offer a refund or store credit. Exchange shipping costs may apply depending on the reason for exchange.</p>
                </div>
            </div>
            
            <div class="col-lg-4">
                <div class="sidebar">
                    <div class="sidebar-card highlight">
                        <h4><i class="fas fa-headset"></i> Need Help?</h4>
                        <p>Our customer service team is here to assist you with returns and exchanges.</p>
                        <ul class="contact-list">
                            <li><i class="fas fa-phone"></i> +92 300 1234567</li>
                            <li><i class="fas fa-envelope"></i> support@luxehome.pk</li>
                            <li><i class="fas fa-clock"></i> Mon-Sat: 9AM - 6PM</li>
                        </ul>
                    </div>
                    
                    <div class="sidebar-card">
                        <h4>Quick Links</h4>
                        <ul class="quick-links">
                            <li><a href="shipping.php"><i class="fas fa-truck"></i> Shipping Info</a></li>
                            <li><a href="faq.php"><i class="fas fa-question-circle"></i> FAQ</a></li>
                            <li><a href="contact.php"><i class="fas fa-envelope"></i> Contact Us</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
.content-block h2 { margin-bottom: 20px; color: #1a1a1a; }
.content-block h3 { margin: 30px 0 15px; color: #333; }
.policy-highlight { display: flex; align-items: center; gap: 20px; background: #f9f9f9; padding: 25px; border-radius: 10px; margin: 25px 0; }
.policy-highlight i { font-size: 40px; color: #d4af37; }
.policy-highlight h4 { margin: 0 0 5px; }
.policy-highlight p { margin: 0; color: #666; }
.info-list { list-style: none; padding: 0; margin: 15px 0; }
.info-list li { padding: 8px 0; padding-left: 25px; position: relative; color: #555; }
.info-list li:before { content: "\f00c"; font-family: "Font Awesome 5 Free"; font-weight: 900; position: absolute; left: 0; color: #d4af37; }
.process-steps { list-style: none; padding: 0; margin: 25px 0; }
.process-steps li { display: flex; gap: 20px; margin-bottom: 25px; }
.step-number { width: 40px; height: 40px; background: #d4af37; color: #fff; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; flex-shrink: 0; }
.step-content h4 { margin: 0 0 5px; color: #333; }
.step-content p { margin: 0; color: #666; }
.sidebar-card { background: #f9f9f9; padding: 25px; border-radius: 10px; margin-bottom: 20px; }
.sidebar-card.highlight { background: #1a1a1a; color: #fff; }
.sidebar-card.highlight h4 { color: #d4af37; }
.sidebar-card.highlight i { color: #d4af37; }
.sidebar-card h4 { margin-bottom: 15px; }
.contact-list { list-style: none; padding: 0; margin-top: 15px; }
.contact-list li { padding: 8px 0; }
.contact-list i { width: 25px; color: #d4af37; }
.quick-links { list-style: none; padding: 0; }
.quick-links a { display: block; padding: 10px 0; color: #333; text-decoration: none; border-bottom: 1px solid #eee; }
.quick-links a:hover { color: #d4af37; }
.quick-links i { width: 25px; color: #d4af37; }
</style>

<?php include 'includes/footer.php'; ?>
