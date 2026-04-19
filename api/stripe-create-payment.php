<?php
/**
 * Stripe Create Payment Intent API
 * Uses cURL directly - no SDK required
 */

require_once '../includes/config.php';

// Prevent any output before JSON
ob_start();

header('Content-Type: application/json');

try {
    if (!isLoggedIn()) {
        throw new Exception('Not authenticated');
    }

    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        throw new Exception('Invalid input');
    }

    $user_id = $_SESSION['user_id'];
    $email = sanitize($input['email'] ?? '');
    $total = floatval($input['total'] ?? $input['amount'] ?? 0);

    // Get cart items for verification
    $stmt = $pdo->prepare("
        SELECT c.product_id, c.quantity, COALESCE(p.sale_price, p.price) as price
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $cart_items = $stmt->fetchAll();
    
    // Calculate totals same as checkout
    $subtotal = 0;
    foreach ($cart_items as $item) {
        $subtotal += $item['price'] * $item['quantity'];
    }
    
    // Get coupon discount if any
    $coupon_discount = 0;
    if (isset($_SESSION['coupon']) && isset($_SESSION['coupon']['discount'])) {
        $coupon_discount = floatval($_SESSION['coupon']['discount']);
    }
    
    // Calculate shipping (FREE_SHIPPING_THRESHOLD = 500, FLAT_SHIPPING_RATE = 25)
    $shipping_threshold = defined('FREE_SHIPPING_THRESHOLD') ? FREE_SHIPPING_THRESHOLD : 500;
    $flat_shipping = defined('FLAT_SHIPPING_RATE') ? FLAT_SHIPPING_RATE : 25;
    $shipping = ($subtotal - $coupon_discount) >= $shipping_threshold ? 0 : $flat_shipping;
    
    // Calculate tax (TAX_RATE = 0)
    $tax_rate = defined('TAX_RATE') ? TAX_RATE : 0;
    $tax = ($subtotal - $coupon_discount) * ($tax_rate / 100);
    
    // Calculate expected total
    $expected_total = $subtotal - $coupon_discount + $shipping + $tax;

    // Verify total matches (with small tolerance for floating point)
    if (abs($total - $expected_total) > 0.02) {
        throw new Exception('Amount mismatch: Expected ' . number_format($expected_total, 2) . ', got ' . number_format($total, 2));
    }

    // Get Stripe payment method from database
    $stmt = $pdo->prepare("SELECT * FROM payment_methods WHERE code = 'stripe' AND is_active = 1");
    $stmt->execute();
    $payment_method = $stmt->fetch();

    if (!$payment_method) {
        throw new Exception('Stripe payment not available');
    }

    $config = json_decode($payment_method['config'], true);
    
    // Get API keys
    $test_mode = $payment_method['test_mode'];
    $secret_key = $test_mode 
        ? ($config['test_secret_key'] ?? $config['secret_key'] ?? '') 
        : ($config['secret_key'] ?? '');
    $publishable_key = $test_mode
        ? ($config['test_publishable_key'] ?? $config['publishable_key'] ?? '')
        : ($config['publishable_key'] ?? '');

    if (empty($secret_key)) {
        throw new Exception('Stripe not configured - missing secret key');
    }

    // Create order first (pending payment)
    $order_number = 'LH' . date('Ymd') . strtoupper(substr(uniqid(), -6));
    
    $pdo->beginTransaction();
    
    $stmt = $pdo->prepare("
        INSERT INTO orders (order_number, user_id, status, payment_status, payment_method, 
                           subtotal, discount_amount, tax_amount, shipping_amount, total, created_at)
        VALUES (?, ?, 'pending', 'pending', 'stripe', ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$order_number, $user_id, $subtotal, $coupon_discount, $tax, $shipping, $expected_total]);
    $order_id = $pdo->lastInsertId();
    
    // Add order items
    $stmt = $pdo->prepare("
        SELECT c.product_id, c.quantity, COALESCE(p.sale_price, p.price) as price
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $cart_items = $stmt->fetchAll();
    
    $item_stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
    foreach ($cart_items as $item) {
        $item_stmt->execute([$order_id, $item['product_id'], $item['quantity'], $item['price']]);
    }
    
    $pdo->commit();
    
    // Create Stripe PaymentIntent via cURL
    $ch = curl_init('https://api.stripe.com/v1/payment_intents');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_USERPWD, $secret_key . ':');
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'amount' => round($expected_total * 100),
        'currency' => 'usd',
        'automatic_payment_methods[enabled]' => 'true',
        'metadata[order_id]' => $order_id,
        'metadata[order_number]' => $order_number,
        'receipt_email' => $email
    ]));
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($http_code !== 200) {
        $error = json_decode($response, true);
        throw new Exception($error['error']['message'] ?? 'Stripe API error (HTTP ' . $http_code . ')');
    }
    
    $payment_intent = json_decode($response, true);
    
    if (!isset($payment_intent['client_secret'])) {
        throw new Exception('Invalid Stripe response');
    }
    
    // Clear any buffered output
    ob_end_clean();
    
    echo json_encode([
        'success' => true,
        'client_secret' => $payment_intent['client_secret'],
        'payment_intent_id' => $payment_intent['id'],
        'publishable_key' => $publishable_key,
        'order_id' => $order_id,
        'order_number' => $order_number,
        'test_mode' => $test_mode
    ]);
    
} catch (Exception $e) {
    // Rollback if transaction is active
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    // Clear any buffered output
    ob_end_clean();
    
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
