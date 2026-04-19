<?php
/**
 * JazzCash Callback Handler
 * Handles payment response from JazzCash
 */

require_once '../includes/config.php';
require_once '../includes/jazzcash.php';

// Get JazzCash configuration
$jazzcashConfig = getPaymentMethodConfig('jazzcash');

if (!$jazzcashConfig || !$jazzcashConfig['enabled']) {
    die('JazzCash is not enabled');
}

$jazzcash = new JazzCashPayment($jazzcashConfig);

// Process callback
$result = $jazzcash->verifyCallback($_POST);

if ($result['success']) {
    // Payment successful
    $txnRefNo = $result['txn_ref_no'];
    $amount = $result['amount'] / 100; // Convert back from cents
    
    // Get order ID from database
    try {
        $db->query("SELECT order_id FROM jazzcash_transactions WHERE txn_ref_no = :txn_ref_no");
        $db->bind(':txn_ref_no', $txnRefNo);
        $transaction = $db->single();
        
        if ($transaction) {
            $orderId = $transaction['order_id'];
            
            // Update order payment status
            $db->query("
                UPDATE orders 
                SET payment_status = 'paid',
                    status = 'processing',
                    transaction_id = :txn_ref_no,
                    updated_at = NOW()
                WHERE order_number = :order_id
            ");
            $db->bind(':txn_ref_no', $txnRefNo);
            $db->bind(':order_id', $orderId);
            $db->execute();
            
            // Create transaction record
            $db->query("
                INSERT INTO transactions 
                (order_id, user_id, payment_method_id, payment_method_code, transaction_id, 
                 amount, currency, status, completed_at, created_at)
                SELECT 
                    o.id, o.user_id, pm.id, pm.code, :txn_id,
                    o.total_amount, o.currency, 'completed', NOW(), NOW()
                FROM orders o
                JOIN payment_methods pm ON pm.code = 'jazzcash'
                WHERE o.order_number = :order_id
            ");
            $db->bind(':txn_id', $txnRefNo);
            $db->bind(':order_id', $orderId);
            $db->execute();
            
            // Log success
            logActivity('payment_success', "JazzCash payment successful for Order #{$orderId}");
            
            // Redirect to success page
            $_SESSION['payment_success'] = true;
            $_SESSION['order_number'] = $orderId;
            redirect('order-confirmation.php');
        }
        
    } catch (Exception $e) {
        error_log('JazzCash Callback Error: ' . $e->getMessage());
    }
    
} else {
    // Payment failed
    $errorMessage = $result['error'] ?? 'Payment failed';
    $_SESSION['payment_error'] = $errorMessage;
    
    logActivity('payment_failed', "JazzCash payment failed: {$errorMessage}");
    
    redirect('checkout.php?error=payment_failed');
}
