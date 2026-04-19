<?php
/**
 * LUXEHOME - Shipping Info Page
 */
require_once 'includes/config.php';

$pageTitle = 'Shipping Information';
$currentPage = 'shipping';

include 'includes/header.php';
?>

<!-- Breadcrumb -->
<section class="breadcrumb-section">
    <div class="container">
        <div class="breadcrumb">
            <a href="index.php">Home</a>
            <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
            <span class="breadcrumb-current">Shipping Information</span>
        </div>
        <h1 class="page-title">Shipping Information</h1>
    </div>
</section>

<!-- Shipping Section -->
<section class="section">
    <div class="container">
        <div class="row">
            <div class="col-lg-8">
                <div class="content-block">
                    <h2>Delivery Policy</h2>
                    <p>At LUXEHOME, we strive to deliver your furniture safely and efficiently. We partner with reliable courier services to ensure your order reaches you in perfect condition.</p>
                    
                    <h3>Delivery Timeframes</h3>
                    <ul class="info-list">
                        <li><strong>Major Cities (Karachi, Lahore, Islamabad, Rawalpindi):</strong> 3-5 business days</li>
                        <li><strong>Other Cities:</strong> 5-7 business days</li>
                        <li><strong>Remote Areas:</strong> 7-10 business days</li>
                    </ul>
                    
                    <h3>Shipping Charges</h3>
                    <p>Shipping charges are calculated based on:</p>
                    <ul class="info-list">
                        <li>Your delivery location</li>
                        <li>Size and weight of items</li>
                        <li>Order total (Free shipping on orders over PKR 50,000)</li>
                    </ul>
                    
                    <h3>Order Processing</h3>
                    <p>All orders are processed within 1-2 business days. Once your order is shipped, you will receive an email with tracking information.</p>
                    
                    <h3>Delivery Process</h3>
                    <ol class="info-list ordered">
                        <li>Order confirmation via email/SMS</li>
                        <li>Order processing and quality check</li>
                        <li>Dispatch from our warehouse</li>
                        <li>Shipping with tracking number provided</li>
                        <li>Delivery to your specified address</li>
                    </ol>
                    
                    <h3>Important Notes</h3>
                    <ul class="info-list">
                        <li>Please ensure someone is available to receive the delivery</li>
                        <li>Inspect items before accepting delivery</li>
                        <li>Report any damage immediately to the delivery person</li>
                        <li>Large items may require assistance for unloading</li>
                    </ul>
                </div>
            </div>
            
            <div class="col-lg-4">
                <div class="sidebar">
                    <div class="sidebar-card">
                        <h4>Track Your Order</h4>
                        <p>Enter your order number to track your shipment.</p>
                        <form action="track-order.php" method="GET" class="track-form">
                            <input type="text" name="order" class="form-control" placeholder="Order Number">
                            <button type="submit" class="btn btn-primary btn-block mt-2">Track Order</button>
                        </form>
                    </div>
                    
                    <div class="sidebar-card">
                        <h4>Need Help?</h4>
                        <p>Contact our customer support for shipping inquiries.</p>
                        <ul class="contact-list">
                            <li><i class="fas fa-phone"></i> +92 300 1234567</li>
                            <li><i class="fas fa-envelope"></i> support@luxehome.pk</li>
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
.info-list { list-style: none; padding: 0; margin: 15px 0; }
.info-list li { padding: 8px 0; padding-left: 25px; position: relative; color: #555; }
.info-list li:before { content: "\f00c"; font-family: "Font Awesome 5 Free"; font-weight: 900; position: absolute; left: 0; color: #d4af37; }
.info-list.ordered { counter-reset: item; }
.info-list.ordered li:before { content: counter(item) "."; counter-increment: item; color: #d4af37; font-weight: bold; }
.sidebar-card { background: #f9f9f9; padding: 25px; border-radius: 10px; margin-bottom: 20px; }
.sidebar-card h4 { margin-bottom: 15px; }
.contact-list { list-style: none; padding: 0; }
.contact-list li { padding: 8px 0; }
.contact-list i { color: #d4af37; width: 25px; }
</style>

<?php include 'includes/footer.php'; ?>
