<?php
/**
 * LUXEHOME - Stripe Payment Success Handler
 * Verifies Stripe payment and updates order
 */
require_once '../includes/config.php';
require_once '../includes/payment-config.php';

// Get payment intent ID from query parameter
$paymentIntentId = $_GET['payment_intent'] ?? null;

if (!$paymentIntentId) {
    redirect(PAYMENT_ERROR_URL);
}

// Verify the payment
$result = verifyStripePayment($paymentIntentId);

if ($result['success']) {
    // Payment verified successfully
    $_SESSION['payment_success'] = true;
    $_SESSION['payment_method'] = 'stripe';
    $_SESSION['payment_id'] = $paymentIntentId;
    
    redirect(PAYMENT_SUCCESS_URL);
} else {
    // Payment verification failed
    error_log('Stripe Payment Verification Failed: ' . ($result['error'] ?? 'Unknown error'));
    redirect(PAYMENT_ERROR_URL);
}
