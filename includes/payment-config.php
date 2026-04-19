<?php
/**
 * LUXEHOME - Payment Configuration
 * Add your real payment gateway credentials here
 */

// Stripe Configuration
// Get your API keys from: https://dashboard.stripe.com/apikeys
define('STRIPE_PUBLISHABLE_KEY', 'pk_test_your_publishable_key_here'); // Replace with your live key for production
define('STRIPE_SECRET_KEY', 'sk_test_your_secret_key_here'); // Replace with your live key for production
define('STRIPE_WEBHOOK_SECRET', 'whsec_your_webhook_secret_here'); // Optional: for webhook verification

// PayPal Configuration
// Get your credentials from: https://developer.paypal.com/dashboard/
define('PAYPAL_CLIENT_ID', 'your_paypal_client_id_here');
define('PAYPAL_CLIENT_SECRET', 'your_paypal_client_secret_here');
define('PAYPAL_SANDBOX', true); // Set to false for production

// Payment Settings
// Note: CURRENCY and CURRENCY_SYMBOL are defined in config.php

// Payment Success/Cancel URLs
define('PAYMENT_SUCCESS_URL', SITE_URL . '/order-confirmation.php');
define('PAYMENT_CANCEL_URL', SITE_URL . '/checkout.php');
define('PAYMENT_ERROR_URL', SITE_URL . '/checkout.php?error=payment_failed');

/**
 * Get Stripe API Key based on environment
 */
function getStripeSecretKey() {
    return STRIPE_SECRET_KEY;
}

/**
 * Get PayPal API Credentials
 */
function getPayPalCredentials() {
    return [
        'client_id' => PAYPAL_CLIENT_ID,
        'client_secret' => PAYPAL_CLIENT_SECRET,
        'sandbox' => PAYPAL_SANDBOX
    ];
}

/**
 * Format amount for payment gateway
 */
function formatPaymentAmount($amount) {
    // Stripe requires amount in cents (multiply by 100)
    return round($amount * 100);
}

/**
 * Get payment methods available
 */
function getAvailablePaymentMethods() {
    $methods = [
        'cod' => [
            'name' => 'Cash on Delivery',
            'icon' => 'fa-money-bill-wave',
            'description' => 'Pay when you receive your order'
        ],
        'stripe' => [
            'name' => 'Credit/Debit Card',
            'icon' => 'fa-credit-card',
            'description' => 'Pay securely with Stripe'
        ],
        'paypal' => [
            'name' => 'PayPal',
            'icon' => 'fa-paypal',
            'description' => 'Pay with your PayPal account'
        ]
    ];
    
    return $methods;
}

/**
 * Check if payment method is online (requires processing)
 */
function isOnlinePayment($method) {
    return in_array($method, ['stripe', 'paypal']);
}

/**
 * Create Stripe Payment Intent
 */
function createStripePaymentIntent($amount, $orderNumber, $customerEmail) {
    require_once __DIR__ . '/../vendor/autoload.php';
    
    \Stripe\Stripe::setApiKey(getStripeSecretKey());
    
    try {
        $paymentIntent = \Stripe\PaymentIntent::create([
            'amount' => formatPaymentAmount($amount),
            'currency' => strtolower(CURRENCY),
            'automatic_payment_methods' => ['enabled' => true],
            'metadata' => [
                'order_number' => $orderNumber,
                'customer_email' => $customerEmail
            ]
        ]);
        
        return [
            'success' => true,
            'client_secret' => $paymentIntent->client_secret,
            'payment_intent_id' => $paymentIntent->id
        ];
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}

/**
 * Verify Stripe Payment
 */
function verifyStripePayment($paymentIntentId) {
    require_once __DIR__ . '/../vendor/autoload.php';
    
    \Stripe\Stripe::setApiKey(getStripeSecretKey());
    
    try {
        $paymentIntent = \Stripe\PaymentIntent::retrieve($paymentIntentId);
        
        return [
            'success' => $paymentIntent->status === 'succeeded',
            'status' => $paymentIntent->status,
            'amount' => $paymentIntent->amount / 100,
            'payment_method' => $paymentIntent->payment_method_types[0] ?? 'card'
        ];
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}
