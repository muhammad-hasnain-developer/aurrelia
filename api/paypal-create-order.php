<?php
/**
 * LUXEHOME - PayPal Payment Processing
 * Creates PayPal order for checkout
 */
require_once '../includes/config.php';
require_once '../includes/payment-config.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['amount']) || !isset($input['order_number'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing required fields']);
    exit;
}

$amount = floatval($input['amount']);
$orderNumber = sanitize($input['order_number']);

// Get PayPal credentials
$creds = getPayPalCredentials();
$clientId = $creds['client_id'];
$clientSecret = $creds['client_secret'];
$sandbox = $creds['sandbox'];

// PayPal API URL
$baseUrl = $sandbox ? 'https://api-m.sandbox.paypal.com' : 'https://api-m.paypal.com';

// Get access token
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "$baseUrl/v1/oauth2/token");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, "grant_type=client_credentials");
curl_setopt($ch, CURLOPT_USERPWD, "$clientId:$clientSecret");

$headers = [];
$headers[] = 'Accept: application/json';
$headers[] = 'Accept-Language: en_US';
curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

$result = curl_exec($ch);
if (curl_errno($ch)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => curl_error($ch)]);
    exit;
}
curl_close($ch);

$tokenData = json_decode($result, true);
$accessToken = $tokenData['access_token'] ?? null;

if (!$accessToken) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to get PayPal access token']);
    exit;
}

// Create PayPal order
$orderData = [
    'intent' => 'CAPTURE',
    'purchase_units' => [
        [
            'reference_id' => $orderNumber,
            'description' => "Order #$orderNumber - LUXEHOME",
            'amount' => [
                'currency_code' => CURRENCY,
                'value' => number_format($amount, 2, '.', '')
            ]
        ]
    ],
    'application_context' => [
        'return_url' => PAYMENT_SUCCESS_URL,
        'cancel_url' => PAYMENT_CANCEL_URL,
        'brand_name' => SITE_NAME,
        'landing_page' => 'BILLING',
        'user_action' => 'PAY_NOW'
    ]
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "$baseUrl/v2/checkout/orders");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($orderData));

curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $accessToken
]);

$result = curl_exec($ch);
if (curl_errno($ch)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => curl_error($ch)]);
    exit;
}
curl_close($ch);

$orderData = json_decode($result, true);

if (isset($orderData['id'])) {
    // Save order ID to session for verification later
    $_SESSION['paypal_order_id'] = $orderData['id'];
    $_SESSION['paypal_order_number'] = $orderNumber;
    
    echo json_encode([
        'success' => true,
        'order_id' => $orderData['id'],
        'approval_url' => $orderData['links'][1]['href'] ?? null
    ]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to create PayPal order']);
}
