<?php
/**
 * Payment Helper Functions
 * Real working payment processing with Stripe, PayPal, etc.
 */

require_once __DIR__ . '/config.php';

/**
 * Get active payment methods
 */
function getActivePaymentMethods() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM payment_methods WHERE is_active = 1 ORDER BY display_order, id");
    $methods = $stmt->fetchAll();
    foreach ($methods as &$method) {
        $method['config'] = json_decode($method['config'], true);
    }
    return $methods;
}

/**
 * Get payment method by code
 */
function getPaymentMethodByCode($code) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM payment_methods WHERE code = ? AND is_active = 1");
    $stmt->execute([$code]);
    $method = $stmt->fetch();
    if ($method) {
        $method['config'] = json_decode($method['config'], true);
    }
    return $method;
}

/**
 * Initialize Stripe payment
 */
function initializeStripePayment($order, $payment_method) {
    $config = $payment_method['config'];
    
    // Use test or live keys based on mode
    $secret_key = $payment_method['test_mode'] ? $config['test_secret_key'] : $config['secret_key'];
    
    if (empty($secret_key)) {
        return ['success' => false, 'message' => 'Stripe not configured properly'];
    }
    
    try {
        // Set Stripe API key
        \Stripe\Stripe::setApiKey($secret_key);
        
        // Create PaymentIntent
        $intent = \Stripe\PaymentIntent::create([
            'amount' => round($order['total'] * 100), // Convert to cents
            'currency' => 'usd',
            'automatic_payment_methods' => ['enabled' => true],
            'metadata' => [
                'order_id' => $order['id'],
                'order_number' => $order['order_number'],
                'customer_email' => $order['email']
            ]
        ]);
        
        return [
            'success' => true,
            'client_secret' => $intent->client_secret,
            'payment_intent_id' => $intent->id,
            'publishable_key' => $config['publishable_key']
        ];
        
    } catch (Exception $e) {
        logPaymentError('stripe_init', $e->getMessage(), $order['id']);
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Confirm Stripe payment
 */
function confirmStripePayment($payment_intent_id, $payment_method) {
    $config = $payment_method['config'];
    $secret_key = $payment_method['test_mode'] ? $config['test_secret_key'] : $config['secret_key'];
    
    try {
        \Stripe\Stripe::setApiKey($secret_key);
        
        $intent = \Stripe\PaymentIntent::retrieve($payment_intent_id);
        
        return [
            'success' => $intent->status === 'succeeded',
            'status' => $intent->status,
            'transaction_id' => $intent->id,
            'amount' => $intent->amount / 100,
            'payment_method' => $intent->payment_method,
            'receipt_url' => $intent->charges->data[0]->receipt_url ?? null
        ];
        
    } catch (Exception $e) {
        logPaymentError('stripe_confirm', $e->getMessage(), 0);
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Process PayPal payment
 */
function processPayPalPayment($order, $payment_method) {
    $config = $payment_method['config'];
    $base_url = $payment_method['test_mode'] 
        ? 'https://api-m.sandbox.paypal.com' 
        : 'https://api-m.paypal.com';
    
    try {
        // Get access token
        $auth = base64_encode($config['client_id'] . ':' . $config['client_secret']);
        
        $ch = curl_init($base_url . '/v1/oauth2/token');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Basic ' . $auth,
            'Content-Type: application/x-www-form-urlencoded'
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, 'grant_type=client_credentials');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        $token_data = json_decode($response, true);
        
        if (!isset($token_data['access_token'])) {
            return ['success' => false, 'message' => 'Failed to get PayPal access token'];
        }
        
        // Create order
        $ch = curl_init($base_url . '/v2/checkout/orders');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $token_data['access_token'],
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'amount' => [
                    'currency_code' => 'USD',
                    'value' => number_format($order['total'], 2, '.', '')
                ],
                'description' => 'Order #' . $order['order_number'],
                'custom_id' => $order['id']
            ]],
            'application_context' => [
                'return_url' => SITE_URL . '/payment-success.php?method=paypal',
                'cancel_url' => SITE_URL . '/payment-cancel.php'
            ]
        ]));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        $order_data = json_decode($response, true);
        
        if (isset($order_data['id'])) {
            // Find approval link
            $approval_url = '';
            foreach ($order_data['links'] as $link) {
                if ($link['rel'] === 'approve') {
                    $approval_url = $link['href'];
                    break;
                }
            }
            
            return [
                'success' => true,
                'paypal_order_id' => $order_data['id'],
                'approval_url' => $approval_url
            ];
        }
        
        return ['success' => false, 'message' => 'Failed to create PayPal order'];
        
    } catch (Exception $e) {
        logPaymentError('paypal', $e->getMessage(), $order['id']);
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Record transaction in database
 */
function recordTransaction($data) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("INSERT INTO transactions (
            order_id, user_id, payment_method_id, payment_method_code,
            transaction_id, transaction_type, amount, currency, status,
            gateway_response, customer_email, customer_name, card_last_four,
            card_brand, billing_address, shipping_address, ip_address, user_agent, notes
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->execute([
            $data['order_id'],
            $data['user_id'],
            $data['payment_method_id'],
            $data['payment_method_code'],
            $data['transaction_id'] ?? null,
            $data['transaction_type'] ?? 'payment',
            $data['amount'],
            $data['currency'] ?? 'USD',
            $data['status'],
            isset($data['gateway_response']) ? json_encode($data['gateway_response']) : null,
            $data['customer_email'] ?? null,
            $data['customer_name'] ?? null,
            $data['card_last_four'] ?? null,
            $data['card_brand'] ?? null,
            $data['billing_address'] ?? null,
            $data['shipping_address'] ?? null,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null,
            $data['notes'] ?? null
        ]);
        
        return $pdo->lastInsertId();
        
    } catch (PDOException $e) {
        logPaymentError('record_transaction', $e->getMessage(), $data['order_id'] ?? 0);
        return false;
    }
}

/**
 * Log payment error
 */
function logPaymentError($action, $message, $order_id = 0) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("INSERT INTO payment_logs (order_id, log_type, action, message, ip_address) VALUES (?, 'error', ?, ?, ?)");
        $stmt->execute([
            $order_id,
            $action,
            $message,
            $_SERVER['REMOTE_ADDR'] ?? null
        ]);
    } catch (PDOException $e) {
        error_log("Payment log error: " . $e->getMessage());
    }
}

/**
 * Process refund
 */
function processRefund($transaction_id, $amount = null) {
    global $pdo;
    
    // Get transaction
    $stmt = $pdo->prepare("SELECT t.*, p.config, p.test_mode FROM transactions t 
                          JOIN payment_methods p ON t.payment_method_id = p.id 
                          WHERE t.id = ?");
    $stmt->execute([$transaction_id]);
    $transaction = $stmt->fetch();
    
    if (!$transaction) {
        return ['success' => false, 'message' => 'Transaction not found'];
    }
    
    if ($transaction['status'] !== 'completed') {
        return ['success' => false, 'message' => 'Only completed transactions can be refunded'];
    }
    
    $config = json_decode($transaction['config'], true);
    $refund_amount = $amount ?? $transaction['amount'];
    
    try {
        switch ($transaction['payment_method_code']) {
            case 'stripe':
                return processStripeRefund($transaction, $config, $refund_amount, $transaction['test_mode']);
                
            case 'paypal':
                return processPayPalRefund($transaction, $config, $refund_amount, $transaction['test_mode']);
                
            default:
                // Manual refund for bank transfer, COD
                return processManualRefund($transaction_id, $refund_amount);
        }
    } catch (Exception $e) {
        logPaymentError('refund', $e->getMessage(), $transaction['order_id']);
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Process Stripe refund
 */
function processStripeRefund($transaction, $config, $amount, $test_mode) {
    $secret_key = $test_mode ? ($config['test_secret_key'] ?? $config['secret_key']) : $config['secret_key'];
    
    \Stripe\Stripe::setApiKey($secret_key);
    
    // Get payment intent charges
    $intent = \Stripe\PaymentIntent::retrieve($transaction['transaction_id']);
    $charge_id = $intent->charges->data[0]->id ?? null;
    
    if (!$charge_id) {
        return ['success' => false, 'message' => 'No charge found for refund'];
    }
    
    $refund = \Stripe\Refund::create([
        'charge' => $charge_id,
        'amount' => round($amount * 100)
    ]);
    
    if ($refund->status === 'succeeded') {
        updateTransactionRefund($transaction['id'], $amount, $refund->id);
        return ['success' => true, 'refund_id' => $refund->id];
    }
    
    return ['success' => false, 'message' => 'Refund failed'];
}

/**
 * Process PayPal refund
 */
function processPayPalRefund($transaction, $config, $amount, $test_mode) {
    // PayPal refund implementation would go here
    // This requires PayPal SDK or API calls
    return processManualRefund($transaction['id'], $amount);
}

/**
 * Manual refund (for bank transfer, COD)
 */
function processManualRefund($transaction_id, $amount) {
    global $pdo;
    
    updateTransactionRefund($transaction_id, $amount, 'MANUAL');
    
    return ['success' => true, 'message' => 'Refund marked for manual processing'];
}

/**
 * Update transaction refund status
 */
function updateTransactionRefund($transaction_id, $amount, $refund_transaction_id) {
    global $pdo;
    
    $stmt = $pdo->prepare("UPDATE transactions SET 
        status = CASE WHEN refunded_amount + ? >= amount THEN 'refunded' ELSE 'partial_refund' END,
        refunded_amount = refunded_amount + ?,
        refunded_at = NOW(),
        transaction_type = CASE WHEN refunded_amount + ? >= amount THEN 'refund' ELSE 'partial_refund' END,
        gateway_response = JSON_SET(COALESCE(gateway_response, '{}), '$.refund_id', ?)
        WHERE id = ?");
    
    $stmt->execute([$amount, $amount, $amount, $refund_transaction_id, $transaction_id]);
}

/**
 * Generate financial report
 */
function generateFinancialReport($date_from, $date_to, $group_by = 'day') {
    global $pdo;
    
    $sql = "SELECT 
        DATE(created_at) as date,
        COUNT(*) as transaction_count,
        SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as revenue,
        SUM(CASE WHEN status = 'refunded' THEN amount ELSE 0 END) as refunds,
        COUNT(CASE WHEN status = 'completed' THEN 1 END) as successful_count,
        COUNT(CASE WHEN status = 'failed' THEN 1 END) as failed_count
    FROM transactions
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY DATE(created_at)
    ORDER BY date DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$date_from, $date_to]);
    return $stmt->fetchAll();
}
