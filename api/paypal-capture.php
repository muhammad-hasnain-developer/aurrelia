<?php
/**
 * LUXEHOME - PayPal Order Capture
 * Captures PayPal payment after user approval
 */
require_once '../includes/config.php';
require_once '../includes/payment-config.php';

// Get order ID from URL
$orderId = $_GET['order_id'] ?? null;
$token = $_GET['token'] ?? null;

if (!$orderId) {
    redirect(PAYMENT_ERROR_URL);
}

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

curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Accept: application/json',
    'Accept-Language: en_US'
]);

$result = curl_exec($ch);
if (curl_errno($ch)) {
    error_log('PayPal Token Error: ' . curl_error($ch));
    redirect(PAYMENT_ERROR_URL);
}
curl_close($ch);

$tokenData = json_decode($result, true);
$accessToken = $tokenData['access_token'] ?? null;

if (!$accessToken) {
    error_log('PayPal: Failed to get access token');
    redirect(PAYMENT_ERROR_URL);
}

// Capture the order
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "$baseUrl/v2/checkout/orders/$orderId/capture");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_POST, 1);

curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $accessToken
]);

$result = curl_exec($ch);
if (curl_errno($ch)) {
    error_log('PayPal Capture Error: ' . curl_error($ch));
    redirect(PAYMENT_ERROR_URL);
}
curl_close($ch);

$captureData = json_decode($result, true);

// Check if payment was successful
if (isset($captureData['status']) && $captureData['status'] === 'COMPLETED') {
    // Payment successful
    $_SESSION['payment_success'] = true;
    $_SESSION['payment_method'] = 'paypal';
    $_SESSION['payment_id'] = $orderId;
    
    // Redirect to order confirmation
    redirect(PAYMENT_SUCCESS_URL);
} else {
    // Payment failed
    error_log('PayPal Payment Failed: ' . json_encode($captureData));
    redirect(PAYMENT_ERROR_URL);
}
