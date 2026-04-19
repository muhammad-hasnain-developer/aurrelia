<?php
/**
 * JazzCash Create Payment API
 * Creates a payment request for JazzCash
 */

require_once '../includes/config.php';
require_once '../includes/jazzcash.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['error' => 'User not logged in']);
    exit;
}

// Get POST data
$json = file_get_contents('php://input');
$data = json_decode($json, true);

// Validate input
if (!isset($data['amount']) || !isset($data['order_number']) || !isset($data['mobile_number'])) {
    echo json_encode(['error' => 'Missing required fields']);
    exit;
}

$amount = floatval($data['amount']);
$orderNumber = sanitize($data['order_number']);
$mobileNumber = sanitize($data['mobile_number']);
$email = sanitize($data['email'] ?? '');
$description = sanitize($data['description'] ?? 'Order Payment');

if ($amount <= 0) {
    echo json_encode(['error' => 'Invalid amount']);
    exit;
}

// Validate mobile number format for Pakistan
if (!preg_match('/^(03|923)\d{9}$/', $mobileNumber)) {
    echo json_encode(['error' => 'Invalid mobile number format. Use 03XXXXXXXXX or 923XXXXXXXXX']);
    exit;
}

// Format mobile number
if (strpos($mobileNumber, '03') === 0) {
    $mobileNumber = '923' . substr($mobileNumber, 1);
}

// Get JazzCash configuration
$jazzcashConfig = getPaymentMethodConfig('jazzcash');

if (!$jazzcashConfig || !$jazzcashConfig['enabled']) {
    echo json_encode(['error' => 'JazzCash is not enabled']);
    exit;
}

// Validate configuration
if (empty($jazzcashConfig['merchant_id']) || empty($jazzcashConfig['password']) || empty($jazzcashConfig['integrity_salt'])) {
    echo json_encode(['error' => 'JazzCash not configured properly. Please contact support.']);
    exit;
}

// Create payment
$jazzcash = new JazzCashPayment($jazzcashConfig);
$result = $jazzcash->createPayment($orderNumber, $amount, $mobileNumber, $email, $description);

echo json_encode($result);
