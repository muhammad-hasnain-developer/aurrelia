<?php
/**
 * Stripe Webhook Handler
 * Processes Stripe webhook events for real-time payment updates
 */

require_once '../includes/config.php';
require_once '../includes/payment-functions.php';

// Get the webhook payload
$payload = file_get_contents('php://input');
$sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

// Get Stripe webhook secret
$payment_method = getPaymentMethodByCode('stripe');
$config = $payment_method['config'];
$webhook_secret = $payment_method['test_mode'] ? ($config['test_webhook_secret'] ?? '') : ($config['webhook_secret'] ?? '');

try {
    // Verify webhook signature
    $event = null;
    
    if (!empty($webhook_secret)) {
        try {
            $event = \Stripe\Webhook::constructEvent($payload, $sig_header, $webhook_secret);
        } catch (\UnexpectedValueException $e) {
            http_response_code(400);
            exit('Invalid payload');
        } catch (\Stripe\Exception\SignatureVerificationException $e) {
            http_response_code(400);
            exit('Invalid signature');
        }
    } else {
        // For development without signature verification
        $event = json_decode($payload, true);
    }
    
    // Handle the event
    $event_type = is_object($event) ? $event->type : $event['type'];
    $event_data = is_object($event) ? $event->data->object : $event['data']['object'];
    
    switch ($event_type) {
        case 'payment_intent.succeeded':
            handlePaymentSuccess($event_data);
            break;
            
        case 'payment_intent.payment_failed':
            handlePaymentFailure($event_data);
            break;
            
        case 'charge.refunded':
            handleRefund($event_data);
            break;
            
        case 'invoice.payment_succeeded':
            // Handle subscription payments if applicable
            break;
            
        default:
            // Log unhandled event types
            logPaymentError('webhook', 'Unhandled event type: ' . $event_type, 0);
    }
    
    http_response_code(200);
    echo json_encode(['status' => 'success']);
    
} catch (Exception $e) {
    logPaymentError('webhook', $e->getMessage(), 0);
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

/**
 * Handle successful payment
 */
function handlePaymentSuccess($payment_intent) {
    global $pdo;
    
    // Get order from metadata
    $order_id = $payment_intent['metadata']['order_id'] ?? null;
    
    if (!$order_id) {
        logPaymentError('webhook', 'No order ID in payment intent metadata', 0);
        return;
    }
    
    // Check if already processed
    $stmt = $pdo->prepare("SELECT id, status FROM transactions WHERE transaction_id = ? AND order_id = ?");
    $stmt->execute([$payment_intent['id'], $order_id]);
    $existing = $stmt->fetch();
    
    if ($existing && $existing['status'] === 'completed') {
        return; // Already processed
    }
    
    // Get order details
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();
    
    if (!$order) {
        logPaymentError('webhook', 'Order not found: ' . $order_id, $order_id);
        return;
    }
    
    // Update order status
    $stmt = $pdo->prepare("UPDATE orders SET status = 'processing', payment_status = 'completed' WHERE id = ?");
    $stmt->execute([$order_id]);
    
    // Get payment method
    $payment_method = getPaymentMethodByCode('stripe');
    
    // Record transaction
    $charge = $payment_intent['charges']['data'][0] ?? null;
    
    $transaction_data = [
        'order_id' => $order_id,
        'user_id' => $order['user_id'],
        'payment_method_id' => $payment_method['id'] ?? 0,
        'payment_method_code' => 'stripe',
        'transaction_id' => $payment_intent['id'],
        'amount' => $payment_intent['amount'] / 100,
        'status' => 'completed',
        'gateway_response' => $payment_intent,
        'customer_email' => $payment_intent['receipt_email'] ?? $order['billing_email'],
        'card_last_four' => $charge['payment_method_details']['card']['last4'] ?? null,
        'card_brand' => $charge['payment_method_details']['card']['brand'] ?? null,
        'billing_address' => $order['billing_address']
    ];
    
    recordTransaction($transaction_data);
    
    // Send confirmation email
    sendOrderConfirmationEmail($order_id);
    
    // Log success
    logPaymentError('webhook_success', 'Payment succeeded for order: ' . $order_id, $order_id);
}

/**
 * Handle failed payment
 */
function handlePaymentFailure($payment_intent) {
    global $pdo;
    
    $order_id = $payment_intent['metadata']['order_id'] ?? null;
    
    if (!$order_id) {
        return;
    }
    
    // Update order status
    $stmt = $pdo->prepare("UPDATE orders SET payment_status = 'failed' WHERE id = ?");
    $stmt->execute([$order_id]);
    
    // Get payment method
    $payment_method = getPaymentMethodByCode('stripe');
    
    // Record failed transaction
    $last_error = $payment_intent['last_payment_error'] ?? null;
    
    $transaction_data = [
        'order_id' => $order_id,
        'user_id' => 0, // Will be updated from order
        'payment_method_id' => $payment_method['id'] ?? 0,
        'payment_method_code' => 'stripe',
        'transaction_id' => $payment_intent['id'],
        'amount' => $payment_intent['amount'] / 100,
        'status' => 'failed',
        'gateway_response' => $payment_intent,
        'failure_reason' => $last_error['message'] ?? 'Payment failed'
    ];
    
    recordTransaction($transaction_data);
    
    logPaymentError('webhook_failed', 'Payment failed for order: ' . $order_id . ' - ' . ($last_error['message'] ?? 'Unknown error'), $order_id);
}

/**
 * Handle refund
 */
function handleRefund($charge) {
    global $pdo;
    
    $payment_intent_id = $charge['payment_intent'] ?? null;
    
    if (!$payment_intent_id) {
        return;
    }
    
    // Find original transaction
    $stmt = $pdo->prepare("SELECT * FROM transactions WHERE transaction_id = ?");
    $stmt->execute([$payment_intent_id]);
    $transaction = $stmt->fetch();
    
    if (!$transaction) {
        logPaymentError('webhook_refund', 'Original transaction not found for refund: ' . $payment_intent_id, 0);
        return;
    }
    
    // Update transaction status
    $refund_amount = $charge['amount_refunded'] / 100;
    updateTransactionRefund($transaction['id'], $refund_amount, $charge['id']);
    
    // Update order status if fully refunded
    if ($refund_amount >= $transaction['amount']) {
        $stmt = $pdo->prepare("UPDATE orders SET status = 'refunded' WHERE id = ?");
        $stmt->execute([$transaction['order_id']]);
    }
    
    logPaymentError('webhook_refund', 'Refund processed for transaction: ' . $transaction['id'], $transaction['order_id']);
}

/**
 * Send order confirmation email
 */
function sendOrderConfirmationEmail($order_id) {
    // Implementation depends on your email system
    // This is a placeholder
    logPaymentError('email', 'Order confirmation email queued for order: ' . $order_id, $order_id);
}
