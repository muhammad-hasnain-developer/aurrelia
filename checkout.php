<?php
/**
 * LUXEHOME - Checkout Page
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'includes/config.php';
require_once 'includes/payment-config.php';

// Initialize errors array
$errors = [];

// Redirect if cart is empty
$cartCount = getCartCount();
if ($cartCount === 0) {
    setFlashMessage('error', 'Your cart is empty.');
    redirect('shop.php');
}

// Display errors if any
if (!empty($errors)) {
    echo '<div class="alert alert-danger" style="max-width: 1200px; margin: 20px auto;">';
    foreach ($errors as $error) {
        echo '<p>' . $error . '</p>';
    }
    echo '</div>';
}

/**
 * Get order setting value from database
 * @param string $key Setting key
 * @param mixed $default Default value if not found
 * @return mixed Setting value
 */
function getOrderSetting($key, $default = null) {
    global $db;
    $db->query("SELECT setting_value FROM order_settings WHERE setting_key = :key LIMIT 1");
    $db->bind(':key', $key);
    $result = $db->single();
    return $result ? $result['setting_value'] : $default;
}

/**
 * Get all order settings as array
 * @return array All settings
 */
function getAllOrderSettings() {
    global $db;
    $db->query("SELECT setting_key, setting_value FROM order_settings");
    $results = $db->resultSet();
    $settings = [];
    foreach ($results as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    return $settings;
}

// Load dynamic order settings
$orderSettings = getAllOrderSettings();

// Define constants from database settings (fallback to defaults if not set)
define('DYNAMIC_TAX_RATE', isset($orderSettings['tax_rate']) ? floatval($orderSettings['tax_rate']) : 0);
define('DYNAMIC_SHIPPING_FLAT_RATE', isset($orderSettings['shipping_flat_rate']) ? floatval($orderSettings['shipping_flat_rate']) : 25);
define('DYNAMIC_FREE_SHIPPING_THRESHOLD', isset($orderSettings['free_shipping_threshold']) ? floatval($orderSettings['free_shipping_threshold']) : 500);
define('DYNAMIC_ENABLE_TAX', isset($orderSettings['enable_tax']) ? intval($orderSettings['enable_tax']) : 1);
define('DYNAMIC_ENABLE_SHIPPING', isset($orderSettings['enable_shipping']) ? intval($orderSettings['enable_shipping']) : 1);
define('DYNAMIC_ENABLE_FREE_SHIPPING', isset($orderSettings['enable_free_shipping']) ? intval($orderSettings['enable_free_shipping']) : 1);

// Get user addresses if logged in
$addresses = [];
$bankAccounts = [];
if (isLoggedIn()) {
    $db->query("SELECT * FROM addresses WHERE user_id = :user_id ORDER BY is_default DESC");
    $db->bind(':user_id', $_SESSION['user_id']);
    $addresses = $db->resultSet();
}

// Get active bank accounts for bank transfer
$db->query("SELECT * FROM bank_accounts WHERE is_active = 1 ORDER BY sort_order ASC");
$bankAccounts = $db->resultSet();

// Get cart items and calculate totals
$cartItems = [];
$subtotal = 0;

if (isLoggedIn()) {
    $userId = $_SESSION['user_id'];
    $db->query("SELECT c.id as cart_id, c.quantity as cart_qty, p.* 
                FROM cart c 
                JOIN products p ON c.product_id = p.id 
                WHERE c.user_id = :user_id");
    $db->bind(':user_id', $userId);
    $cartItems = $db->resultSet();
    // Ensure cart quantity is used, not product stock quantity
    foreach ($cartItems as &$item) {
        $item['quantity'] = $item['cart_qty'];
    }
    unset($item);
} elseif (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        if (!isset($item['product_id'])) continue;
        
        $db->query("SELECT * FROM products WHERE id = :id AND status = 'active'");
        $db->bind(':id', $item['product_id']);
        $product = $db->single();
        if ($product) {
            $product['cart_id'] = $item['product_id'];
            $product['quantity'] = $item['quantity'] ?? 1;
            $cartItems[] = $product;
        }
    }
}

foreach ($cartItems as $item) {
    $price = $item['sale_price'] ?: $item['price'];
    $subtotal += $price * $item['quantity'];
}

// Apply coupon
$couponDiscount = 0;
if (isset($_SESSION['coupon'])) {
    $coupon = $_SESSION['coupon'];
    if ($subtotal >= $coupon['min_purchase']) {
        if ($coupon['type'] === 'percentage') {
            $couponDiscount = $subtotal * ($coupon['value'] / 100);
            if ($coupon['max_discount']) {
                $couponDiscount = min($couponDiscount, $coupon['max_discount']);
            }
        } else {
            $couponDiscount = $coupon['value'];
        }
    }
}

// Calculate shipping based on settings
if (DYNAMIC_ENABLE_SHIPPING) {
    if (DYNAMIC_ENABLE_FREE_SHIPPING && ($subtotal - $couponDiscount) >= DYNAMIC_FREE_SHIPPING_THRESHOLD) {
        $shipping = 0;
    } else {
        $shipping = DYNAMIC_SHIPPING_FLAT_RATE;
    }
} else {
    $shipping = 0;
}

// Calculate tax based on settings
if (DYNAMIC_ENABLE_TAX) {
    $tax = ($subtotal - $couponDiscount) * (DYNAMIC_TAX_RATE / 100);
} else {
    $tax = 0;
}

$total = $subtotal - $couponDiscount + $shipping + $tax;

// Handle checkout submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    error_log('CHECKOUT: Form submitted with place_order');
    error_log('CHECKOUT: POST data: ' . print_r($_POST, true));
    
    // Validate form
    $errors = [];
    
    $email = sanitize($_POST['email']);
    $firstName = sanitize($_POST['first_name']);
    $lastName = sanitize($_POST['last_name']);
    $phone = sanitize($_POST['phone']);
    $address1 = sanitize($_POST['address_line1']);
    $address2 = sanitize($_POST['address_line2']);
    $city = sanitize($_POST['city']);
    $state = sanitize($_POST['state']);
    $postalCode = sanitize($_POST['postal_code']);
    $country = sanitize($_POST['country']);
    $paymentMethod = sanitize($_POST['payment_method']);
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (empty($firstName)) {
        $errors[] = 'Please enter your first name.';
    }
    if (empty($lastName)) {
        $errors[] = 'Please enter your last name.';
    }
    if (empty($phone)) {
        $errors[] = 'Please enter your phone number.';
    }
    if (empty($address1)) {
        $errors[] = 'Please enter your address.';
    }
    if (empty($city)) {
        $errors[] = 'Please enter your city.';
    }
    if (empty($postalCode)) {
        $errors[] = 'Please enter your postal code.';
    }
    
    if (empty($errors)) {
        error_log('CHECKOUT: Starting order processing');
        $db->beginTransaction();
        error_log('CHECKOUT: Validation passed, starting transaction');
        
        try {
            // Create or get user
            $userId = null;
            if (isLoggedIn()) {
                $userId = $_SESSION['user_id'];
                error_log('CHECKOUT: User logged in, ID: ' . $userId);
            } else {
                error_log('CHECKOUT: Guest checkout, creating user');
                // Check if email exists
                $db->query("SELECT id FROM users WHERE email = :email");
                $db->bind(':email', $email);
                $existingUser = $db->single();
                
                if ($existingUser) {
                    $userId = $existingUser['id'];
                } else {
                    // Create guest user
                    $db->query("INSERT INTO users (first_name, last_name, email, phone, role, status) 
                                VALUES (:first_name, :last_name, :email, :phone, 'customer', 'active')");
                    $db->bind(':first_name', $firstName);
                    $db->bind(':last_name', $lastName);
                    $db->bind(':email', $email);
                    $db->bind(':phone', $phone);
                    $db->execute();
                    $userId = $db->lastInsertId();
                }
            }
            
            // Save address
            $db->query("INSERT INTO addresses (user_id, type, first_name, last_name, address_line1, address_line2, city, state, postal_code, country, phone, is_default) 
                        VALUES (:user_id, 'shipping', :first_name, :last_name, :address_line1, :address_line2, :city, :state, :postal_code, :country, :phone, 1)");
            $db->bind(':user_id', $userId);
            $db->bind(':first_name', $firstName);
            $db->bind(':last_name', $lastName);
            $db->bind(':address_line1', $address1);
            $db->bind(':address_line2', $address2);
            $db->bind(':city', $city);
            $db->bind(':state', $state);
            $db->bind(':postal_code', $postalCode);
            $db->bind(':country', $country);
            $db->bind(':phone', $phone);
            $db->execute();
            $shippingAddressId = $db->lastInsertId();
            
            // Create order
            $orderNumber = generateOrderNumber();
            $couponCode = isset($_SESSION['coupon']) ? $_SESSION['coupon']['code'] : null;
            
            // Determine payment status based on payment method
            $paymentStatus = ($paymentMethod === 'cod' || $paymentMethod === 'bank_transfer' || $paymentMethod === 'jazzcash') ? 'pending' : 'paid';
            
            // For Stripe, get payment intent ID if available
            $paymentIntentId = isset($_POST['payment_intent_id']) ? sanitize($_POST['payment_intent_id']) : null;
            
            $db->query("INSERT INTO orders (order_number, user_id, status, payment_status, payment_method, subtotal, discount_amount, tax_amount, shipping_amount, total_amount, coupon_code, coupon_discount, shipping_address_id, billing_address_id, notes) 
                        VALUES (:order_number, :user_id, 'pending', :payment_status, :payment_method, :subtotal, :discount_amount, :tax_amount, :shipping_amount, :total_amount, :coupon_code, :coupon_discount, :shipping_address_id, :billing_address_id, :notes)");
            $db->bind(':order_number', $orderNumber);
            $db->bind(':user_id', $userId);
            $db->bind(':payment_status', $paymentStatus);
            $db->bind(':payment_method', $paymentMethod);
            $db->bind(':subtotal', $subtotal);
            $db->bind(':discount_amount', $couponDiscount);
            $db->bind(':tax_amount', $tax);
            $db->bind(':shipping_amount', $shipping);
            $db->bind(':total_amount', $total);
            $db->bind(':coupon_code', $couponCode);
            $db->bind(':coupon_discount', $couponDiscount);
            $db->bind(':shipping_address_id', $shippingAddressId);
            $db->bind(':billing_address_id', $shippingAddressId);
            $db->bind(':notes', $paymentIntentId ? 'Payment Intent ID: ' . $paymentIntentId : '');
            $db->execute();
            $orderId = $db->lastInsertId();
            
            // Create order items
            foreach ($cartItems as $item) {
                $price = $item['sale_price'] ?: $item['price'];
                $itemTotal = $price * $item['quantity'];
                
                $db->query("INSERT INTO order_items (order_id, product_id, product_name, product_sku, product_image, price, quantity, total) 
                            VALUES (:order_id, :product_id, :product_name, :product_sku, :product_image, :price, :quantity, :total)");
                $db->bind(':order_id', $orderId);
                $db->bind(':product_id', $item['id']);
                $db->bind(':product_name', $item['name']);
                $db->bind(':product_sku', $item['sku']);
                $db->bind(':product_image', $item['featured_image']);
                $db->bind(':price', $price);
                $db->bind(':quantity', $item['quantity']);
                $db->bind(':total', $itemTotal);
                $db->execute();
                
                // Update product quantity
                $db->query("UPDATE products SET quantity = quantity - :quantity WHERE id = :id");
                $db->bind(':quantity', $item['quantity']);
                $db->bind(':id', $item['id']);
                $db->execute();
            }
            
            // Clear cart
            if (isLoggedIn()) {
                $db->query("DELETE FROM cart WHERE user_id = :user_id");
                $db->bind(':user_id', $userId);
                $db->execute();
            } else {
                unset($_SESSION['cart']);
            }
            
            // Update coupon usage
            if ($couponCode) {
                $db->query("UPDATE coupons SET usage_count = usage_count + 1 WHERE code = :code");
                $db->bind(':code', $couponCode);
                $db->execute();
                unset($_SESSION['coupon']);
            }
            
            $db->commit();
            
            // Log activity
            logActivity('order_placed', "Order #{$orderNumber} placed successfully");
            
            // Redirect to order confirmation
            $_SESSION['order_success'] = $orderNumber;
            redirect('order-confirmation.php');
            
        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = 'Error: ' . $e->getMessage();
            error_log('Checkout Error: ' . $e->getMessage());
            error_log('Checkout Error Trace: ' . $e->getTraceAsString());
        }
    }
}

include 'includes/header.php';
?>

<!-- Breadcrumb -->
<section class="breadcrumb-section">
    <div class="container">
        <div class="breadcrumb">
            <a href="index.php">Home</a>
            <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
            <a href="cart.php">Cart</a>
            <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
            <span class="breadcrumb-current">Checkout</span>
        </div>
        <h1 class="page-title">Checkout</h1>
    </div>
</section>

<!-- Checkout Section -->
<section class="section">
    <div class="container">
        <?php 
        // Debug: Show POST data and processing status
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            echo '<div class="alert alert-info"><strong>Debug:</strong> POST received<br>';
            echo 'place_order isset: ' . (isset($_POST['place_order']) ? 'YES' : 'NO') . '<br>';
            if (isset($_POST['place_order'])) {
                echo 'place_order value: ' . htmlspecialchars($_POST['place_order']) . '<br>';
            }
            echo 'Errors: ' . (empty($errors) ? 'None' : implode(', ', $errors));
            echo '</div>';
        }
        ?>
        
        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                <li><?php echo $error; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['order_success'])): ?>
        <div class="alert alert-success">
            <strong>Order Placed Successfully!</strong> Your order number is #<?php echo $_SESSION['order_success']; ?>
            <br><a href="order-confirmation.php" class="btn btn-sm btn-success mt-2">View Order Details</a>
        </div>
        <?php unset($_SESSION['order_success']); endif; ?>
        
        <form method="POST" id="checkout-form" class="checkout-form">
            <div class="row">
                <!-- Checkout Form -->
                <div class="col-lg-8">
                    <!-- Contact Information -->
                    <div class="checkout-section">
                        <h3>Contact Information</h3>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Email Address *</label>
                                    <input type="email" name="email" value="<?php echo $_SESSION['user_email'] ?? ''; ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Phone Number *</label>
                                    <input type="tel" name="phone" required>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Shipping Address -->
                    <div class="checkout-section">
                        <h3>Shipping Address</h3>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>First Name *</label>
                                    <input type="text" name="first_name" value="<?php echo $_SESSION['user_first_name'] ?? ''; ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Last Name *</label>
                                    <input type="text" name="last_name" value="<?php echo $_SESSION['user_last_name'] ?? ''; ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Address Line 1 *</label>
                            <input type="text" name="address_line1" placeholder="Street address, P.O. box, company name" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Address Line 2</label>
                            <input type="text" name="address_line2" placeholder="Apartment, suite, unit, building, floor, etc.">
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>City *</label>
                                    <input type="text" name="city" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>State/Province</label>
                                    <input type="text" name="state">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Postal Code *</label>
                                    <input type="text" name="postal_code" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Country *</label>
                                    <select name="country" required>
                                        <option value="USA">United States</option>
                                        <option value="CAN">Canada</option>
                                        <option value="UK">United Kingdom</option>
                                        <option value="AUS">Australia</option>
                                        <option value="OTHER">Other</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Payment Method -->
                    <div class="checkout-section">
                        <h3>Payment Method</h3>
                        <div class="payment-methods-list">
                            <label class="payment-method">
                                <input type="radio" name="payment_method" value="cod" checked>
                                <span class="payment-method-content">
                                    <i class="fas fa-money-bill-wave"></i>
                                    <span>
                                        <strong>Cash on Delivery</strong>
                                        <small>Pay when you receive</small>
                                    </span>
                                </span>
                            </label>
                        </div>
                        <input type="hidden" name="payment_method" value="cod">
                    </div>
                </div>
                
                <!-- Order Summary -->
                <div class="col-lg-4">
                    <div class="checkout-summary-wrapper">
                        <div class="checkout-summary">
                            <h3><i class="fas fa-shopping-bag"></i> Order Summary</h3>
                            
                            <!-- Cart Items -->
                            <div class="summary-items">
                                <?php if (empty($cartItems)): ?>
                                <div class="empty-cart-message">
                                    <i class="fas fa-shopping-cart"></i>
                                    <p>Your cart is empty</p>
                                    <a href="shop.php" class="btn btn-primary btn-sm">Continue Shopping</a>
                                </div>
                                <?php else: ?>
                                <?php foreach ($cartItems as $item): 
                                    $price = $item['sale_price'] ?: $item['price'];
                                    $itemTotal = $price * $item['quantity'];
                                ?>
                                <div class="summary-item">
                                    <div class="item-image">
                                        <img src="<?php echo getProductImageUrl($item['featured_image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                    </div>
                                    <div class="summary-item-info">
                                        <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                                        <div class="item-meta">
                                            <span class="qty">Qty: <?php echo $item['quantity']; ?></span>
                                            <span class="item-price"><?php echo formatPrice($price); ?> each</span>
                                        </div>
                                    </div>
                                    <div class="summary-item-price">
                                        <?php echo formatPrice($itemTotal); ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Totals -->
                            <div class="summary-totals">
                                <div class="summary-row">
                                    <span>Subtotal</span>
                                    <span class="value"><?php echo formatPrice($subtotal); ?></span>
                                </div>
                                
                                <?php if ($couponDiscount > 0): ?>
                                <div class="summary-row discount">
                                    <span>Discount</span>
                                    <span class="value">-<?php echo formatPrice($couponDiscount); ?></span>
                                </div>
                                <?php endif; ?>
                                
                                <div class="summary-row">
                                    <span>Shipping</span>
                                    <span class="value <?php echo $shipping === 0 ? 'free-shipping' : ''; ?>">
                                        <?php echo $shipping === 0 ? 'FREE' : formatPrice($shipping); ?>
                                    </span>
                                </div>
                                
                                <?php if (DYNAMIC_ENABLE_TAX && DYNAMIC_TAX_RATE > 0): ?>
                                <div class="summary-row">
                                    <span>Tax (<?php echo DYNAMIC_TAX_RATE; ?>%)</span>
                                    <span class="value"><?php echo formatPrice($tax); ?></span>
                                </div>
                                <?php endif; ?>
                                
                                <div class="summary-row total">
                                    <span>Total</span>
                                    <span class="value"><?php echo formatPrice($total); ?></span>
                                </div>
                            </div>
                            
                            <input type="hidden" name="place_order" value="1">
                            
                            <button type="submit" name="place_order_btn" class="btn btn-primary btn-lg btn-block place-order-btn">
                                <i class="fas fa-lock"></i> Place Order
                            </button>
                            
                            <p class="secure-checkout">
                                <i class="fas fa-shield-alt"></i> Secure checkout. Your information is protected.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>

<style>
/* Checkout Page Styles */
.checkout-section {
    background: var(--color-white);
    border: 1px solid var(--color-gray-lighter);
    padding: 30px;
    margin-bottom: 30px;
}

.checkout-section h3 {
    font-size: 18px;
    text-transform: uppercase;
    letter-spacing: 2px;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 1px solid var(--color-gray-lighter);
}

.checkout-form .form-group {
    margin-bottom: 20px;
}

.checkout-form label {
    display: block;
    font-size: 13px;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 8px;
}

.payment-methods-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.payment-method {
    display: flex;
    align-items: center;
    padding: 20px;
    border: 1px solid var(--color-gray-lighter);
    cursor: pointer;
    transition: var(--transition-fast);
}

.payment-method:hover {
    border-color: var(--color-gold);
}

.payment-method input {
    width: auto;
    margin-right: 15px;
}

.payment-method-content {
    display: flex;
    align-items: center;
    gap: 15px;
}

.payment-method-content i {
    font-size: 24px;
    color: var(--color-gold);
    width: 40px;
}

.payment-method-content strong {
    display: block;
    font-size: 14px;
}

.payment-method-content small {
    color: var(--color-gray);
    font-size: 12px;
}

/* Stripe Card Element Styles */
#card-element {
    padding: 15px;
    border: 1px solid var(--color-gray-lighter);
    background: var(--color-white);
    margin-top: 10px;
}

#card-errors {
    color: #dc3545;
    font-size: 14px;
    margin-top: 10px;
}

.stripe-payment-form {
    display: none;
    margin-top: 20px;
    padding: 20px;
    background: var(--color-off-white);
    border: 1px solid var(--color-gray-lighter);
}

.stripe-payment-form.active {
    display: block;
}

#payment-processing {
    display: none;
    text-align: center;
    padding: 20px;
}

#payment-processing.active {
    display: block;
}

.spinner {
    border: 3px solid var(--color-gray-lighter);
    border-top: 3px solid var(--color-gold);
    border-radius: 50%;
    width: 40px;
    height: 40px;
    animation: spin 1s linear infinite;
    margin: 0 auto 15px;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.checkout-summary-wrapper {
    position: sticky;
    top: 100px;
}

.checkout-summary {
    background: var(--color-off-white);
    padding: 30px;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
}

.checkout-summary h3 {
    font-size: 18px;
    text-transform: uppercase;
    letter-spacing: 2px;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 1px solid var(--color-gray-lighter);
}

.summary-items {
    max-height: 300px;
    overflow-y: auto;
    margin-bottom: 25px;
    padding-bottom: 25px;
    border-bottom: 1px solid var(--color-gray-lighter);
}

.summary-item {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 15px;
}

.summary-item img {
    width: 60px;
    height: 60px;
    object-fit: cover;
    background: var(--color-white);
}

.summary-item-info {
    flex: 1;
}

.summary-item-info h4 {
    font-size: 13px;
    font-weight: 500;
    margin-bottom: 3px;
}

.summary-item-info .qty {
    font-size: 12px;
    color: var(--color-gray);
}

.summary-item-price {
    font-weight: 600;
    font-size: 14px;
}

.summary-totals {
    margin-bottom: 25px;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 12px;
    font-size: 14px;
}

.summary-row.discount {
    color: #28a745;
}

.summary-row.total {
    font-size: 18px;
    font-weight: 600;
    padding-top: 15px;
    border-top: 1px solid var(--color-gray-lighter);
}

.secure-checkout {
    text-align: center;
    font-size: 12px;
    color: var(--color-gray);
    margin-top: 15px;
}

.secure-checkout i {
    color: var(--color-gold);
    margin-right: 5px;
}

.summary-items {
    max-height: 400px;
    overflow-y: auto;
    margin-bottom: 20px;
}

.summary-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px 0;
    border-bottom: 1px solid var(--color-gray-lighter);
}

.summary-item .item-image {
    width: 60px;
    height: 60px;
    flex-shrink: 0;
}

.summary-item .item-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 4px;
}

.summary-item-info {
    flex: 1;
    min-width: 0;
}

.summary-item-info h4 {
    font-size: 14px;
    margin-bottom: 5px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.item-meta {
    display: flex;
    gap: 10px;
    font-size: 13px;
    color: var(--color-gray);
}

.summary-item-price {
    font-weight: 600;
    white-space: nowrap;
}

.summary-totals {
    border-top: 1px solid var(--color-gray-lighter);
    padding-top: 15px;
    margin-bottom: 20px;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
    font-size: 14px;
}

.summary-row.total {
    font-size: 18px;
    font-weight: 600;
    border-top: 1px solid var(--color-gray-lighter);
    padding-top: 15px;
    margin-top: 15px;
}

.summary-row.discount {
    color: #28a745;
}

.free-shipping {
    color: #28a745;
    font-weight: 500;
}

.empty-cart-message {
    text-align: center;
    padding: 40px 20px;
}

.empty-cart-message i {
    font-size: 48px;
    color: var(--color-gray-lighter);
    margin-bottom: 15px;
}

.secure-checkout {
    text-align: center;
    margin-top: 15px;
    font-size: 12px;
    color: var(--color-gray);
}

.secure-checkout i {
    color: #28a745;
    margin-right: 5px;
}

.place-order-btn {
    width: 100%;
    padding: 15px;
    font-size: 16px;
}

@media (max-width: 992px) {
    .checkout-summary-wrapper {
        position: static;
        margin-top: 30px;
    }
}
</style>

<!-- Stripe.js -->
<script src="https://js.stripe.com/v3/"></script>

<script>
// Payment processing
let stripe;
let cardElement;
let isProcessing = false;

// Initialize Stripe
document.addEventListener('DOMContentLoaded', function() {
    // Check if Stripe key is available
    const stripeKey = '<?php echo STRIPE_PUBLISHABLE_KEY; ?>';
    if (stripeKey && stripeKey.includes('pk_')) {
        stripe = Stripe(stripeKey);
        const elements = stripe.elements();
        cardElement = elements.create('card', {
            style: {
                base: {
                    fontSize: '16px',
                    color: '#333',
                    '::placeholder': {
                        color: '#999',
                    },
                },
            },
        });
        
        // Mount card element if container exists
        const cardContainer = document.getElementById('card-element');
        if (cardContainer) {
            cardElement.mount('#card-element');
        }
        
        // Handle validation errors
        cardElement.on('change', function(event) {
            const displayError = document.getElementById('card-errors');
            if (event.error) {
                displayError.textContent = event.error.message;
            } else {
                displayError.textContent = '';
            }
        });
    }
    
    // Payment Method Toggle
    document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
        radio.addEventListener('change', function() {
            // Hide all payment details with null checks
            const cardDetails = document.getElementById('card-details');
            const bankDetails = document.getElementById('bank-details');
            const paypalContainer = document.getElementById('paypal-button-container');
            const jazzcashDetails = document.getElementById('jazzcash-details');
            
            if (cardDetails) cardDetails.style.display = 'none';
            if (bankDetails) bankDetails.style.display = 'none';
            if (paypalContainer) paypalContainer.style.display = 'none';
            if (jazzcashDetails) jazzcashDetails.style.display = 'none';
            
            // Show relevant section
            if (this.value === 'stripe' && cardDetails) {
                cardDetails.style.display = 'block';
            } else if (this.value === 'bank_transfer' && bankDetails) {
                bankDetails.style.display = 'block';
            } else if (this.value === 'paypal' && paypalContainer) {
                paypalContainer.style.display = 'block';
            } else if (this.value === 'jazzcash' && jazzcashDetails) {
                jazzcashDetails.style.display = 'block';
            }
        });
    });

    // Handle form submission
    const checkoutForm = document.getElementById('checkout-form');
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', async function(e) {
            const paymentMethod = document.querySelector('input[name="payment_method"]:checked')?.value;
            
            // Allow normal form submission for COD, Bank Transfer and JazzCash
            if (paymentMethod === 'cod' || paymentMethod === 'bank_transfer' || paymentMethod === 'jazzcash') {
                console.log('Submitting form for', paymentMethod);
                
                // Validate JazzCash mobile number
                if (paymentMethod === 'jazzcash') {
                    const jazzcashNumber = document.getElementById('jazzcash_number')?.value.trim();
                    if (!jazzcashNumber) {
                        alert('Please enter your JazzCash mobile number');
                        document.getElementById('jazzcash_number')?.classList.add('error');
                        e.preventDefault();
                        return false;
                    }
                    // Validate Pakistani mobile number format
                    if (!/^(03|923)\d{9}$/.test(jazzcashNumber)) {
                        alert('Please enter a valid JazzCash number (03XXXXXXXXX or 923XXXXXXXXX)');
                        document.getElementById('jazzcash_number')?.classList.add('error');
                        e.preventDefault();
                        return false;
                    }
                }
                
                // Add place_order field if missing
                let placeOrderField = checkoutForm.querySelector('input[name="place_order"]');
                if (!placeOrderField) {
                    placeOrderField = document.createElement('input');
                    placeOrderField.type = 'hidden';
                    placeOrderField.name = 'place_order';
                    placeOrderField.value = '1';
                    checkoutForm.appendChild(placeOrderField);
                }
                
                return; // Exit and let form submit normally
            }
            
            // For Stripe and PayPal, prevent default and handle via JS
            e.preventDefault();
            
            if (isProcessing) return false;
            
            // Validate required fields
            const requiredFields = ['email', 'first_name', 'last_name', 'phone', 'address_line1', 'city', 'postal_code'];
            let hasError = false;
            
            for (const field of requiredFields) {
                const input = document.querySelector(`[name="${field}"]`);
                if (!input || !input.value.trim()) {
                    input?.classList.add('error');
                    hasError = true;
                } else {
                    input?.classList.remove('error');
                }
            }
            
            if (hasError) {
                alert('Please fill in all required fields');
                return false;
            }
            
            isProcessing = true;
            showProcessing(true);
            
            if (paymentMethod === 'stripe') {
                processStripePayment();
            } else if (paymentMethod === 'paypal') {
                processPayPalPayment();
            }
        });
    }
});

async function processStripePayment() {
    try {
        const email = document.querySelector('[name="email"]')?.value;
        const total = <?php echo $total; ?>;
        
        // Create payment intent
        const response = await fetch('api/stripe-create-payment.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                amount: total,
                order_number: 'TEMP-' + Date.now(),
                email: email
            })
        });
        
        const data = await response.json();
        
        if (!data.success) {
            throw new Error(data.error || 'Payment initialization failed');
        }
        
        // Confirm card payment
        const result = await stripe.confirmCardPayment(data.client_secret, {
            payment_method: {
                card: cardElement,
                billing_details: {
                    email: email,
                    name: document.querySelector('[name="first_name"]')?.value + ' ' + document.querySelector('[name="last_name"]')?.value,
                    phone: document.querySelector('[name="phone"]')?.value,
                    address: {
                        line1: document.querySelector('[name="address_line1"]')?.value,
                        line2: document.querySelector('[name="address_line2"]')?.value || '',
                        city: document.querySelector('[name="city"]')?.value,
                        state: document.querySelector('[name="state"]')?.value || '',
                        postal_code: document.querySelector('[name="postal_code"]')?.value,
                        country: document.querySelector('[name="country"]')?.value || 'PK'
                    }
                }
            }
        });
        
        if (result.error) {
            document.getElementById('card-errors').textContent = result.error.message;
            throw new Error(result.error.message);
        } else if (result.paymentIntent.status === 'succeeded') {
            // Payment successful - submit form to create order
            const form = document.getElementById('checkout-form');
            const hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.name = 'payment_intent_id';
            hiddenInput.value = result.paymentIntent.id;
            form.appendChild(hiddenInput);
            
            form.submit();
        }
    } catch (error) {
        console.error('Stripe Error:', error);
        alert('Payment failed: ' + error.message);
    }
}

async function processPayPalPayment() {
    try {
        const total = <?php echo $total; ?>;
        
        // Create PayPal order
        const response = await fetch('api/paypal-create-order.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                amount: total,
                order_number: 'TEMP-' + Date.now()
            })
        });
        
        const data = await response.json();
        
        if (!data.success) {
            throw new Error(data.error || 'PayPal initialization failed');
        }
        
        // Redirect to PayPal approval page
        if (data.approval_url) {
            window.location.href = data.approval_url;
        } else {
            throw new Error('PayPal approval URL not found');
        }
    } catch (error) {
        console.error('PayPal Error:', error);
        alert('PayPal payment failed: ' + error.message);
    }
}

function showProcessing(show) {
    const processing = document.getElementById('payment-processing');
    const submitBtn = document.querySelector('button[type="submit"]');
    
    if (show) {
        processing.classList.add('active');
        if (submitBtn) submitBtn.disabled = true;
    } else {
        processing.classList.remove('active');
        if (submitBtn) submitBtn.disabled = false;
    }
}
</script>

<?php include 'includes/footer.php'; ?>
