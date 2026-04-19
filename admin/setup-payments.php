<?php
/**
 * Payment System Database Setup
 * Run this file once to create payment tables
 */

require_once __DIR__ . '/../includes/config.php';

// Drop and recreate payment_methods table to fix structure
try {
    $pdo->exec("DROP TABLE IF EXISTS payment_methods");
    echo "✓ Dropped old payment_methods table\n";
} catch (PDOException $e) {
    echo "Note: " . $e->getMessage() . "\n";
}

// Drop transactions table if exists (to fix column issues)
try {
    $pdo->exec("DROP TABLE IF EXISTS transactions");
    echo "✓ Dropped old transactions table\n";
} catch (PDOException $e) {
    echo "Note: " . $e->getMessage() . "\n";
}

// Payment Methods Table
$sql_payment_methods = "CREATE TABLE IF NOT EXISTS payment_methods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(50) NOT NULL UNIQUE,
    type ENUM('card', 'paypal', 'bank_transfer', 'cash_on_delivery', 'crypto') NOT NULL,
    description TEXT,
    config JSON,
    is_active TINYINT(1) DEFAULT 1,
    display_order INT DEFAULT 0,
    icon VARCHAR(100),
    test_mode TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_active (is_active),
    INDEX idx_type (type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

try {
    $pdo->exec($sql_payment_methods);
    echo "✓ Payment methods table created\n";
} catch (PDOException $e) {
    echo "✗ Error creating payment_methods table: " . $e->getMessage() . "\n";
}

// Drop and recreate transactions table to fix structure
try {
    $pdo->exec("DROP TABLE IF EXISTS transactions");
    echo "✓ Dropped old transactions table\n";
} catch (PDOException $e) {
    echo "Note: " . $e->getMessage() . "\n";
}

// Transactions Table
$sql_transactions = "CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    user_id INT NOT NULL,
    payment_method_id INT NOT NULL,
    payment_method_code VARCHAR(50) NOT NULL,
    transaction_id VARCHAR(255),
    transaction_type ENUM('payment', 'refund', 'partial_refund') DEFAULT 'payment',
    amount DECIMAL(12,2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'USD',
    status ENUM('pending', 'processing', 'completed', 'failed', 'refunded', 'cancelled') DEFAULT 'pending',
    gateway_response JSON,
    customer_email VARCHAR(255),
    customer_name VARCHAR(255),
    card_last_four VARCHAR(4),
    card_brand VARCHAR(50),
    billing_address TEXT,
    shipping_address TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    notes TEXT,
    failure_reason TEXT,
    refunded_amount DECIMAL(12,2) DEFAULT 0.00,
    refunded_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_order (order_id),
    INDEX idx_user (user_id),
    INDEX idx_status (status),
    INDEX idx_payment_method (payment_method_id),
    INDEX idx_transaction_id (transaction_id),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (payment_method_id) REFERENCES payment_methods(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

try {
    $pdo->exec($sql_transactions);
    echo "✓ Transactions table created\n";
} catch (PDOException $e) {
    echo "✗ Error creating transactions table: " . $e->getMessage() . "\n";
}

// Payment Logs Table
$sql_payment_logs = "CREATE TABLE IF NOT EXISTS payment_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT,
    order_id INT,
    log_type ENUM('info', 'success', 'error', 'warning') DEFAULT 'info',
    action VARCHAR(100),
    message TEXT,
    data JSON,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_transaction (transaction_id),
    INDEX idx_order (order_id),
    INDEX idx_type (log_type),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

try {
    $pdo->exec($sql_payment_logs);
    echo "✓ Payment logs table created\n";
} catch (PDOException $e) {
    echo "✗ Error creating payment_logs table: " . $e->getMessage() . "\n";
}

// JazzCash Transactions Table
$sql_jazzcash = "CREATE TABLE IF NOT EXISTS jazzcash_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id VARCHAR(50) NOT NULL,
    txn_ref_no VARCHAR(100) NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    mobile_number VARCHAR(20),
    status ENUM('pending', 'completed', 'failed', 'cancelled') DEFAULT 'pending',
    response_code VARCHAR(10),
    response_message TEXT,
    response_data JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL,
    INDEX idx_order (order_id),
    INDEX idx_txn_ref (txn_ref_no),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

try {
    $pdo->exec($sql_jazzcash);
    echo "✓ JazzCash transactions table created\n";
} catch (PDOException $e) {
    echo "✗ Error creating jazzcash table: " . $e->getMessage() . "\n";
}

// Bank Transfers Table
$sql_bank_transfers = "CREATE TABLE IF NOT EXISTS bank_transfers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id VARCHAR(50) NOT NULL,
    user_id INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    bank_name VARCHAR(100),
    account_title VARCHAR(200),
    account_number VARCHAR(100),
    iban VARCHAR(50),
    reference_number VARCHAR(100),
    slip_path VARCHAR(255),
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    admin_notes TEXT,
    verified_by INT,
    verified_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_order (order_id),
    INDEX idx_user (user_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

try {
    $pdo->exec($sql_bank_transfers);
    echo "✓ Bank transfers table created\n";
} catch (PDOException $e) {
    echo "✗ Error creating bank_transfers table: " . $e->getMessage() . "\n";
}

// Insert Default Payment Methods
$default_methods = [
    [
        'name' => 'Credit/Debit Card (Stripe)',
        'code' => 'stripe',
        'type' => 'card',
        'description' => 'Secure card payments via Stripe',
        'config' => json_encode([
            'publishable_key' => '',
            'secret_key' => '',
            'webhook_secret' => ''
        ]),
        'is_active' => 1,
        'display_order' => 1,
        'icon' => 'fa-credit-card',
        'test_mode' => 1
    ],
    [
        'name' => 'PayPal',
        'code' => 'paypal',
        'type' => 'paypal',
        'description' => 'Pay via PayPal account or card',
        'config' => json_encode([
            'client_id' => '',
            'client_secret' => '',
            'sandbox_mode' => true
        ]),
        'is_active' => 1,
        'display_order' => 2,
        'icon' => 'fa-paypal',
        'test_mode' => 1
    ],
    [
        'name' => 'Bank Transfer',
        'code' => 'bank_transfer',
        'type' => 'bank_transfer',
        'description' => 'Direct bank transfer payment',
        'config' => json_encode([
            'account_name' => '',
            'account_number' => '',
            'bank_name' => '',
            'routing_number' => '',
            'instructions' => 'Please transfer the amount to the above account. Use your order number as reference.'
        ]),
        'is_active' => 1,
        'display_order' => 3,
        'icon' => 'fa-university',
        'test_mode' => 0
    ],
    [
        'name' => 'Cash on Delivery',
        'code' => 'cod',
        'type' => 'cash_on_delivery',
        'description' => 'Pay when you receive your order',
        'config' => json_encode([
            'extra_fee' => 0,
            'instructions' => 'Please keep exact change ready.'
        ]),
        'is_active' => 1,
        'display_order' => 4,
        'icon' => 'fa-money-bill-wave',
        'test_mode' => 0
    ],
    [
        'name' => 'JazzCash Mobile Wallet',
        'code' => 'jazzcash',
        'type' => 'mobile_wallet',
        'description' => 'Pay using JazzCash mobile wallet',
        'config' => json_encode([
            'merchant_id' => '',
            'password' => '',
            'integrity_salt' => '',
            'sandbox' => true,
            'instructions' => 'Enter your JazzCash registered mobile number (03XXXXXXXXX) to pay via your mobile wallet.'
        ]),
        'is_active' => 1,
        'display_order' => 5,
        'icon' => 'fa-mobile-alt',
        'test_mode' => 1
    ],
    [
        'name' => 'Bank Transfer',
        'code' => 'bank_transfer',
        'type' => 'bank_transfer',
        'description' => 'Pay via direct bank transfer with receipt upload',
        'config' => json_encode([
            'accounts' => [
                [
                    'bank_name' => 'Habib Bank Limited (HBL)',
                    'account_title' => 'Your Company Name',
                    'account_number' => '1234-5678901-23',
                    'iban' => 'PK12HABL0000001234567890123',
                    'branch' => 'Main Branch, Karachi'
                ],
                [
                    'bank_name' => 'United Bank Limited (UBL)',
                    'account_title' => 'Your Company Name',
                    'account_number' => '9876-5432109-87',
                    'iban' => 'PK34UNIL0000009876543210987',
                    'branch' => 'DHA Branch, Lahore'
                ]
            ],
            'instructions' => 'Please transfer the exact amount to one of the bank accounts below. Upload your payment receipt and use your Order Number as the reference. Your order will be processed after payment verification (1-2 business days).'
        ]),
        'is_active' => 1,
        'display_order' => 6,
        'icon' => 'fa-university',
        'test_mode' => 0
    ]
];

$stmt = $pdo->prepare("INSERT IGNORE INTO payment_methods (name, code, type, description, config, is_active, display_order, icon, test_mode) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

foreach ($default_methods as $method) {
    try {
        $stmt->execute([
            $method['name'],
            $method['code'],
            $method['type'],
            $method['description'],
            $method['config'],
            $method['is_active'],
            $method['display_order'],
            $method['icon'],
            $method['test_mode']
        ]);
    } catch (PDOException $e) {
        echo "✗ Error inserting {$method['name']}: " . $e->getMessage() . "\n";
    }
}

echo "✓ Default payment methods inserted\n";
echo "\nPayment system setup complete!\n";
