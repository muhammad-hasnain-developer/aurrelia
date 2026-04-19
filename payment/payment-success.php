<?php
/**
 * Payment Success Handler
 * Processes successful payments and updates order status
 */

require_once '../includes/config.php';
require_once '../includes/payment-functions.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

$payment_intent_id = isset($_GET['payment_intent']) ? sanitize($_GET['payment_intent']) : '';
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if (!$order_id) {
    redirect('../shop.php');
}

// Get order details
$stmt = $pdo->prepare("
    SELECT o.*, p.id as payment_method_id, p.code as payment_method_code
    FROM orders o
    LEFT JOIN payment_methods p ON o.payment_method = p.code
    WHERE o.id = ? AND o.user_id = ?
");
$stmt->execute([$order_id, $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    redirect('../shop.php');
}

// Get payment method details
$payment_method = getPaymentMethodByCode($order['payment_method']);

// Confirm payment with gateway
if ($order['payment_method'] === 'stripe' && $payment_intent_id) {
    $result = confirmStripePayment($payment_intent_id, $payment_method);
    
    if ($result['success'] && $result['status'] === 'succeeded') {
        // Update order status
        $stmt = $pdo->prepare("UPDATE orders SET status = 'processing', payment_status = 'completed' WHERE id = ?");
        $stmt->execute([$order_id]);
        
        // Record transaction
        $transaction_data = [
            'order_id' => $order_id,
            'user_id' => $_SESSION['user_id'],
            'payment_method_id' => $payment_method['id'],
            'payment_method_code' => 'stripe',
            'transaction_id' => $payment_intent_id,
            'amount' => $result['amount'],
            'status' => 'completed',
            'gateway_response' => $result,
            'customer_email' => $order['billing_email'],
            'customer_name' => $order['billing_name'],
            'card_last_four' => $result['card_last_four'] ?? null,
            'card_brand' => $result['card_brand'] ?? null
        ];
        
        recordTransaction($transaction_data);
        
        // Send confirmation email
        sendOrderConfirmationEmail($order_id);
        
        $success = true;
    } else {
        // Payment failed
        $stmt = $pdo->prepare("UPDATE orders SET payment_status = 'failed' WHERE id = ?");
        $stmt->execute([$order_id]);
        
        $error = $result['message'] ?? 'Payment failed. Please try again.';
        $success = false;
    }
} else {
    $success = $order['payment_status'] === 'completed';
}

$pageTitle = $success ? 'Payment Successful' : 'Payment Failed';
include '../includes/header.php';
?>

<section class="section payment-result-section">
    <div class="container">
        <div class="payment-result-container">
            <?php if ($success): ?>
            <div class="payment-success">
                <div class="success-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h1>Payment Successful!</h1>
                <p>Thank you for your order. Your payment has been processed successfully.</p>
                
                <div class="order-details">
                    <div class="detail-row">
                        <span>Order Number:</span>
                        <strong>#<?php echo $order['order_number']; ?></strong>
                    </div>
                    <div class="detail-row">
                        <span>Total Amount:</span>
                        <strong><?php echo formatPrice($order['total']); ?></strong>
                    </div>
                    <div class="detail-row">
                        <span>Payment Method:</span>
                        <strong><?php echo ucfirst($order['payment_method']); ?></strong>
                    </div>
                </div>
                
                <div class="success-actions">
                    <a href="../order-details.php?id=<?php echo $order_id; ?>" class="btn btn-primary btn-lg">
                        <i class="fas fa-eye"></i> View Order
                    </a>
                    <a href="../shop.php" class="btn btn-outline btn-lg">
                        <i class="fas fa-shopping-bag"></i> Continue Shopping
                    </a>
                </div>
            </div>
            <?php else: ?>
            <div class="payment-failed">
                <div class="failed-icon">
                    <i class="fas fa-times-circle"></i>
                </div>
                <h1>Payment Failed</h1>
                <p><?php echo $error ?? 'We were unable to process your payment. Please try again.'; ?></p>
                
                <div class="failed-actions">
                    <a href="stripe.php?order_id=<?php echo $order_id; ?>&client_secret=<?php echo $payment_intent_id; ?>" class="btn btn-primary btn-lg">
                        <i class="fas fa-redo"></i> Try Again
                    </a>
                    <a href="../checkout.php" class="btn btn-outline btn-lg">
                        <i class="fas fa-arrow-left"></i> Back to Checkout
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<style>
.payment-result-section { padding: 80px 0; min-height: calc(100vh - 300px); display: flex; align-items: center; }
.payment-result-container { max-width: 600px; margin: 0 auto; text-align: center; }

.success-icon, .failed-icon { font-size: 80px; margin-bottom: 20px; }
.success-icon { color: #28a745; }
.failed-icon { color: #dc3545; }

.payment-result-container h1 { font-size: 32px; margin-bottom: 15px; }
.payment-result-container p { color: var(--color-gray); margin-bottom: 30px; font-size: 16px; }

.order-details { background: var(--color-gray-lightest); border-radius: 8px; padding: 25px; margin: 30px 0; }
.detail-row { display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid var(--color-gray-lighter); }
.detail-row:last-child { border-bottom: none; }

.success-actions, .failed-actions { display: flex; gap: 15px; justify-content: center; flex-wrap: wrap; }
</style>

<?php include '../includes/footer.php'; ?>
