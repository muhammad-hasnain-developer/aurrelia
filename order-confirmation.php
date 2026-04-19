<?php
/**
 * LUXEHOME - Order Confirmation Page
 */
require_once 'includes/config.php';

if (!isset($_SESSION['order_success'])) {
    redirect('cart.php');
}

$orderNumber = $_SESSION['order_success'];
unset($_SESSION['order_success']);

$pageTitle = 'Order Confirmation';
$currentPage = 'confirmation';

include 'includes/header.php';
?>

<!-- Order Confirmation -->
<section class="section" style="padding: 100px 0;">
    <div class="container">
        <div class="order-confirmation">
            <div class="confirmation-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h1>Thank You for Your Order!</h1>
            <p class="order-number">Order Number: <strong><?php echo $orderNumber; ?></strong></p>
            <p class="confirmation-message">
                We have received your order and will process it shortly. 
                A confirmation email has been sent to your email address.
            </p>
            
            <div class="confirmation-details">
                <h3>What happens next?</h3>
                <div class="next-steps">
                    <div class="step">
                        <div class="step-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div class="step-content">
                            <h4>Order Confirmation</h4>
                            <p>You will receive an email confirmation shortly</p>
                        </div>
                    </div>
                    <div class="step">
                        <div class="step-icon">
                            <i class="fas fa-box"></i>
                        </div>
                        <div class="step-content">
                            <h4>Order Processing</h4>
                            <p>We will prepare your order for shipment</p>
                        </div>
                    </div>
                    <div class="step">
                        <div class="step-icon">
                            <i class="fas fa-shipping-fast"></i>
                        </div>
                        <div class="step-content">
                            <h4>Shipping</h4>
                            <p>You will receive tracking information via email</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="confirmation-actions">
                <a href="cart.php" class="btn btn-primary">Back to Cart</a>
                <?php if (isLoggedIn()): ?>
                <a href="account.php?tab=orders" class="btn btn-outline">View Order History</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<style>
.order-confirmation {
    text-align: center;
    max-width: 700px;
    margin: 0 auto;
}

.confirmation-icon {
    font-size: 80px;
    color: #28a745;
    margin-bottom: 30px;
}

.order-confirmation h1 {
    font-size: 2.5rem;
    margin-bottom: 15px;
}

.order-number {
    font-size: 1.25rem;
    color: var(--color-gray);
    margin-bottom: 20px;
}

.order-number strong {
    color: var(--color-gold);
}

.confirmation-message {
    color: var(--color-gray);
    line-height: 1.8;
    margin-bottom: 50px;
}

.confirmation-details {
    background: var(--color-off-white);
    padding: 40px;
    margin-bottom: 40px;
}

.confirmation-details h3 {
    font-size: 1.25rem;
    margin-bottom: 30px;
}

.next-steps {
    display: flex;
    flex-direction: column;
    gap: 25px;
}

.step {
    display: flex;
    align-items: center;
    gap: 20px;
    text-align: left;
}

.step-icon {
    width: 50px;
    height: 50px;
    background: var(--color-white);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    color: var(--color-gold);
    flex-shrink: 0;
}

.step-content h4 {
    font-size: 16px;
    margin-bottom: 5px;
}

.step-content p {
    font-size: 13px;
    color: var(--color-gray);
    margin: 0;
}

.confirmation-actions {
    display: flex;
    gap: 15px;
    justify-content: center;
}

@media (max-width: 576px) {
    .confirmation-actions {
        flex-direction: column;
    }
    
    .confirmation-details {
        padding: 25px;
    }
}
</style>

<?php include 'includes/footer.php'; ?>
