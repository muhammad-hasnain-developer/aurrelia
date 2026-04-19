<?php
/**
 * LUXEHOME - Cart Page
 */
require_once 'includes/config.php';

/**
 * Get order setting value from database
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
define('DYNAMIC_TAX_RATE', isset($orderSettings['tax_rate']) ? floatval($orderSettings['tax_rate']) : 0);
define('DYNAMIC_SHIPPING_FLAT_RATE', isset($orderSettings['shipping_flat_rate']) ? floatval($orderSettings['shipping_flat_rate']) : 25);
define('DYNAMIC_FREE_SHIPPING_THRESHOLD', isset($orderSettings['free_shipping_threshold']) ? floatval($orderSettings['free_shipping_threshold']) : 500);
define('DYNAMIC_ENABLE_TAX', isset($orderSettings['enable_tax']) ? intval($orderSettings['enable_tax']) : 1);
define('DYNAMIC_ENABLE_SHIPPING', isset($orderSettings['enable_shipping']) ? intval($orderSettings['enable_shipping']) : 1);
define('DYNAMIC_ENABLE_FREE_SHIPPING', isset($orderSettings['enable_free_shipping']) ? intval($orderSettings['enable_free_shipping']) : 1);

$pageTitle = 'Shopping Cart';
$currentPage = 'cart';

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add to cart
    if (isset($_POST['add_to_cart'])) {
        $productId = intval($_POST['product_id']);
        $quantity = intval($_POST['quantity']) ?: 1;
        
        // Get product details
        $db->query("SELECT * FROM products WHERE id = :id AND is_active = 1");
        $db->bind(':id', $productId);
        $product = $db->single();
        
        if ($product) {
            $price = $product['sale_price'] ?: $product['price'];
            
            if (isLoggedIn()) {
                // Check if item already in cart
                $db->query("SELECT id, quantity FROM cart WHERE user_id = :user_id AND product_id = :product_id");
                $db->bind(':user_id', $_SESSION['user_id']);
                $db->bind(':product_id', $productId);
                $existingItem = $db->single();
                
                if ($existingItem) {
                    $newQuantity = $existingItem['quantity'] + $quantity;
                    $db->query("UPDATE cart SET quantity = :quantity WHERE id = :id");
                    $db->bind(':quantity', $newQuantity);
                    $db->bind(':id', $existingItem['id']);
                    $db->execute();
                } else {
                    $db->query("INSERT INTO cart (user_id, product_id, quantity) VALUES (:user_id, :product_id, :quantity)");
                    $db->bind(':user_id', $_SESSION['user_id']);
                    $db->bind(':product_id', $productId);
                    $db->bind(':quantity', $quantity);
                    $db->execute();
                }
            } else {
                // Session cart for guests
                if (!isset($_SESSION['cart'])) {
                    $_SESSION['cart'] = [];
                }
                
                if (isset($_SESSION['cart'][$productId])) {
                    $_SESSION['cart'][$productId]['quantity'] += $quantity;
                } else {
                    $_SESSION['cart'][$productId] = [
                        'product_id' => $productId,
                        'quantity' => $quantity,
                        'price' => $price
                    ];
                }
            }
            
            setFlashMessage('success', 'Product added to cart!');
        }
        
        if (isset($_POST['checkout_now'])) {
            redirect('checkout.php');
        } else {
            redirect('cart.php');
        }
    }
    
    // Update quantity
    if (isset($_POST['update_quantity'])) {
        $cartId = intval($_POST['cart_id']);
        $quantity = intval($_POST['quantity']);
        
        if (isLoggedIn()) {
            if ($quantity > 0) {
                $db->query("UPDATE cart SET quantity = :quantity WHERE id = :id AND user_id = :user_id");
                $db->bind(':quantity', $quantity);
                $db->bind(':id', $cartId);
                $db->bind(':user_id', $_SESSION['user_id']);
                $db->execute();
            } else {
                $db->query("DELETE FROM cart WHERE id = :id AND user_id = :user_id");
                $db->bind(':id', $cartId);
                $db->bind(':user_id', $_SESSION['user_id']);
                $db->execute();
            }
        } else {
            // Update session cart
            foreach ($_SESSION['cart'] as $key => $item) {
                if ($item['product_id'] == $cartId) {
                    if ($quantity > 0) {
                        $_SESSION['cart'][$key]['quantity'] = $quantity;
                    } else {
                        unset($_SESSION['cart'][$key]);
                    }
                    break;
                }
            }
        }
        
        setFlashMessage('success', 'Cart updated!');
        redirect('cart.php');
    }
    
    // Remove item
    if (isset($_POST['remove_item'])) {
        $cartId = intval($_POST['cart_id']);
        
        if (isLoggedIn()) {
            $db->query("DELETE FROM cart WHERE id = :id AND user_id = :user_id");
            $db->bind(':id', $cartId);
            $db->bind(':user_id', $_SESSION['user_id']);
            $db->execute();
        } else {
            foreach ($_SESSION['cart'] as $key => $item) {
                if ($item['product_id'] == $cartId) {
                    unset($_SESSION['cart'][$key]);
                    break;
                }
            }
        }
        
        setFlashMessage('success', 'Item removed from cart!');
        redirect('cart.php');
    }
    
    // Apply coupon
    if (isset($_POST['apply_coupon'])) {
        $couponCode = sanitize($_POST['coupon_code']);

        $db->query("SELECT * FROM coupons WHERE code = :code AND is_active = 1 AND (end_date IS NULL OR end_date >= CURDATE())");
        $db->bind(':code', $couponCode);
        $coupon = $db->single();

        if ($coupon && ($coupon['usage_limit'] === null || $coupon['usage_limit'] === '' || $coupon['usage_count'] < $coupon['usage_limit'])) {
            // Check if coupon is product-specific
            $db->query("SELECT product_id FROM coupon_products WHERE coupon_id = :coupon_id");
            $db->bind(':coupon_id', $coupon['id']);
            $couponProducts = $db->resultSet();

            $productIds = [];
            if (!empty($couponProducts)) {
                foreach ($couponProducts as $cp) {
                    $productIds[] = $cp['product_id'];
                }
            }

            $_SESSION['coupon'] = [
                'code' => $coupon['code'],
                'type' => $coupon['type'],
                'value' => $coupon['value'],
                'min_purchase' => $coupon['min_purchase'],
                'max_discount' => $coupon['max_discount'],
                'product_ids' => $productIds, // Empty means applicable to all
                'id' => $coupon['id']
            ];
            setFlashMessage('success', 'Coupon applied successfully!' . (!empty($productIds) ? ' (Product specific)' : ''));
        } else {
            unset($_SESSION['coupon']);
            setFlashMessage('error', 'Invalid or expired coupon code.');
        }

        redirect('cart.php');
    }
    
    // Remove coupon
    if (isset($_POST['remove_coupon'])) {
        unset($_SESSION['coupon']);
        setFlashMessage('success', 'Coupon removed!');
        redirect('cart.php');
    }
}

// Get cart items
$cartItems = [];
$subtotal = 0;

if (isLoggedIn()) {
    $db->query("SELECT c.id as cart_id, c.quantity as cart_quantity, p.* 
                FROM cart c 
                JOIN products p ON c.product_id = p.id 
                WHERE c.user_id = :user_id");
    $db->bind(':user_id', $_SESSION['user_id']);
    $cartItems = $db->resultSet();
    // Fix: rename cart_quantity back to quantity for template compatibility
    foreach ($cartItems as &$item) {
        $item['quantity'] = $item['cart_quantity'];
    }
    unset($item);
} elseif (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $db->query("SELECT * FROM products WHERE id = :id");
        $db->bind(':id', $item['product_id']);
        $product = $db->single();
        if ($product) {
            $product['cart_id'] = $item['product_id'];
            $product['quantity'] = $item['quantity'];
            $cartItems[] = $product;
        }
    }
}

// Calculate totals
foreach ($cartItems as $item) {
    $price = $item['sale_price'] ?: $item['price'];
    $subtotal += $price * $item['quantity'];
}

// Apply coupon discount
$couponDiscount = 0;
if (isset($_SESSION['coupon'])) {
    $coupon = $_SESSION['coupon'];

    // Calculate applicable subtotal (for product-specific coupons)
    $applicableSubtotal = $subtotal;
    if (!empty($coupon['product_ids'])) {
        $applicableSubtotal = 0;
        foreach ($cartItems as $item) {
            if (in_array($item['id'], $coupon['product_ids'])) {
                $price = $item['sale_price'] ?: $item['price'];
                $applicableSubtotal += $price * $item['quantity'];
            }
        }
    }

    if ($applicableSubtotal >= $coupon['min_purchase']) {
        if ($coupon['type'] === 'percentage') {
            $couponDiscount = $applicableSubtotal * ($coupon['value'] / 100);
            if ($coupon['max_discount'] && $couponDiscount > $coupon['max_discount']) {
                $couponDiscount = $coupon['max_discount'];
            }
        } else {
            $couponDiscount = min($coupon['value'], $applicableSubtotal);
        }
    }
}

// Calculate shipping
// Calculate shipping based on dynamic settings
if (DYNAMIC_ENABLE_SHIPPING) {
    if (DYNAMIC_ENABLE_FREE_SHIPPING && ($subtotal - $couponDiscount) >= DYNAMIC_FREE_SHIPPING_THRESHOLD) {
        $shipping = 0;
    } else {
        $shipping = DYNAMIC_SHIPPING_FLAT_RATE;
    }
} else {
    $shipping = 0;
}

// Calculate tax based on dynamic settings
if (DYNAMIC_ENABLE_TAX) {
    $tax = ($subtotal - $couponDiscount) * (DYNAMIC_TAX_RATE / 100);
} else {
    $tax = 0;
}

$total = $subtotal - $couponDiscount + $shipping + $tax;

include 'includes/header.php';
?>

<!-- Breadcrumb -->
<section class="breadcrumb-section">
    <div class="container">
        <div class="breadcrumb">
            <a href="index.php">Home</a>
            <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
            <span class="breadcrumb-current">Shopping Cart</span>
        </div>
        <h1 class="page-title">Shopping Cart</h1>
    </div>
</section>

<!-- Cart Section -->
<section class="section">
    <div class="container">
        <?php if (count($cartItems) > 0): ?>
        <div class="row">
            <!-- Cart Items -->
            <div class="col-lg-8">
                <div class="cart-items">
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th class="product-col">Product</th>
                                <th class="price-col">Price</th>
                                <th class="quantity-col">Quantity</th>
                                <th class="total-col">Total</th>
                                <th class="remove-col"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cartItems as $item): 
                                $price = $item['sale_price'] ?: $item['price'];
                                $itemTotal = $price * $item['quantity'];
                            ?>
                            <tr data-cart-item="<?php echo $item['cart_id']; ?>">
                                <td class="product-col">
                                    <div class="cart-product">
                                        <img src="<?php echo getProductImageUrl($item['featured_image']); ?>" alt="<?php echo $item['name']; ?>">
                                        <div class="cart-product-info">
                                            <h4><a href="<?php echo getProductUrl($item['slug']); ?>"><?php echo $item['name']; ?></a></h4>
                                            <?php if ($item['sku']): ?>
                                            <span class="sku">SKU: <?php echo $item['sku']; ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td class="price-col">
                                    <?php if ($item['sale_price'] && $item['sale_price'] < $item['price']): ?>
                                    <span class="sale-price"><?php echo formatPrice($item['sale_price']); ?></span>
                                    <span class="original-price"><?php echo formatPrice($item['price']); ?></span>
                                    <?php else: ?>
                                    <span><?php echo formatPrice($item['price']); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="quantity-col">
                                    <form method="POST" class="quantity-form" id="qty-form-<?php echo $item['cart_id']; ?>">
                                        <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                                        <input type="hidden" name="update_quantity" value="1">
                                        <div class="quantity-selector">
                                            <button type="button" class="quantity-decrease" onclick="updateCartQty(<?php echo $item['cart_id']; ?>, -1)">-</button>
                                            <input type="number" name="quantity" id="qty-<?php echo $item['cart_id']; ?>" value="<?php echo $item['quantity']; ?>" min="1" max="<?php echo $item['stock_quantity'] ?? 999; ?>" readonly>
                                            <button type="button" class="quantity-increase" onclick="updateCartQty(<?php echo $item['cart_id']; ?>, 1)">+</button>
                                        </div>
                                    </form>
                                </td>
                                <td class="total-col">
                                    <span class="item-total"><?php echo formatPrice($itemTotal); ?></span>
                                </td>
                                <td class="remove-col">
                                    <button type="button" class="remove-btn" onclick="removeFromCart(<?php echo $item['cart_id']; ?>)" data-cart-id="<?php echo $item['cart_id']; ?>">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Cart Actions -->
                <div class="cart-actions">
                    <a href="shop.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Continue Shopping
                    </a>
                    <form method="POST" class="coupon-form">
                        <input type="text" name="coupon_code" placeholder="Enter coupon code" value="<?php echo isset($_SESSION['coupon']) ? $_SESSION['coupon']['code'] : ''; ?>">
                        <?php if (isset($_SESSION['coupon'])): ?>
                        <button type="submit" name="remove_coupon" class="btn btn-outline">Remove</button>
                        <?php else: ?>
                        <button type="submit" name="apply_coupon" class="btn btn-primary">Apply</button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
            
            <!-- Cart Summary -->
            <div class="col-lg-4">
                <div class="cart-summary">
                    <h3>Order Summary</h3>
                    
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span class="cart-subtotal"><?php echo formatPrice($subtotal); ?></span>
                    </div>
                    
                    <?php if ($couponDiscount > 0): ?>
                    <div class="summary-row discount">
                        <span>Discount (<?php echo $_SESSION['coupon']['code']; ?>)</span>
                        <span>-<?php echo formatPrice($couponDiscount); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="summary-row">
                        <span>Shipping</span>
                        <span><?php echo $shipping === 0 ? 'Free' : formatPrice($shipping); ?></span>
                    </div>
                    
                    <?php if (DYNAMIC_ENABLE_TAX && DYNAMIC_TAX_RATE > 0): ?>
                    <div class="summary-row">
                        <span>Tax (<?php echo DYNAMIC_TAX_RATE; ?>%)</span>
                        <span><?php echo formatPrice($tax); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($shipping > 0 && DYNAMIC_ENABLE_FREE_SHIPPING): ?>
                    <div class="free-shipping-notice">
                        <i class="fas fa-truck"></i>
                        Add <?php echo formatPrice(DYNAMIC_FREE_SHIPPING_THRESHOLD - $subtotal); ?> more for free shipping
                    </div>
                    <?php endif; ?>
                    
                    <div class="summary-row total">
                        <span>Total</span>
                        <span class="cart-total"><?php echo formatPrice($total); ?></span>
                    </div>
                    
                    <a href="checkout.php" class="btn btn-primary btn-lg btn-block">Proceed to Checkout</a>
                </div>
            </div>
        </div>
        
        <?php else: ?>
        <!-- Empty Cart - No message shown -->
        <div style="min-height: 400px;"></div>
        <?php endif; ?>
    </div>
</section>

<style>
/* Cart Page Styles */
.cart-table {
    width: 100%;
    border-collapse: collapse;
}

.cart-table th {
    padding: 15px;
    text-align: left;
    font-size: 12px;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 1px;
    border-bottom: 2px solid var(--color-black);
}

.cart-table td {
    padding: 20px 15px;
    border-bottom: 1px solid var(--color-gray-lighter);
    vertical-align: middle;
}

.cart-product {
    display: flex;
    align-items: center;
    gap: 20px;
}

.cart-product img {
    width: 80px;
    height: 80px;
    object-fit: cover;
    background: var(--color-off-white);
}

.cart-product-info h4 {
    font-size: 14px;
    font-weight: 500;
    margin-bottom: 5px;
}

.cart-product-info h4 a {
    color: var(--color-charcoal);
}

.cart-product-info h4 a:hover {
    color: var(--color-gold);
}

.cart-product-info .sku {
    font-size: 12px;
    color: var(--color-gray-light);
}

.price-col .sale-price {
    font-weight: 600;
}

.price-col .original-price {
    display: block;
    font-size: 12px;
    color: var(--color-gray-light);
    text-decoration: line-through;
}

.quantity-form .quantity-selector {
    display: inline-flex;
}

.quantity-form .quantity-selector button {
    width: 35px;
    height: 40px;
    background: var(--color-off-white);
    border: 1px solid var(--color-gray-lighter);
}

.quantity-form .quantity-selector input {
    width: 50px;
    height: 40px;
    border: 1px solid var(--color-gray-lighter);
    border-left: none;
    border-right: none;
    text-align: center;
    padding: 5px;
}

.item-total {
    font-weight: 600;
}

.remove-btn {
    width: 30px;
    height: 30px;
    background: transparent;
    border: 1px solid var(--color-gray-lighter);
    color: var(--color-gray);
    transition: var(--transition-fast);
}

.remove-btn:hover {
    background: #dc3545;
    border-color: #dc3545;
    color: var(--color-white);
}

.cart-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 30px;
    padding-top: 30px;
    border-top: 1px solid var(--color-gray-lighter);
}

.coupon-form {
    display: flex;
    gap: 10px;
}

.coupon-form input {
    width: 200px;
}

.cart-summary {
    background: var(--color-off-white);
    padding: 30px;
}

.cart-summary h3 {
    font-size: 18px;
    text-transform: uppercase;
    letter-spacing: 2px;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 1px solid var(--color-gray-lighter);
}

.summary-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 15px;
    font-size: 14px;
}

.summary-row.discount {
    color: #28a745;
}

.summary-row.total {
    font-size: 18px;
    font-weight: 600;
    padding-top: 15px;
    margin-top: 15px;
    border-top: 1px solid var(--color-gray-lighter);
}

.free-shipping-notice {
    background: var(--color-cream);
    padding: 12px 15px;
    font-size: 12px;
    margin: 15px 0;
}

.free-shipping-notice i {
    color: var(--color-gold);
    margin-right: 8px;
}

.cart-summary .btn-block {
    margin-top: 20px;
}

.payment-methods {
    margin-top: 20px;
    text-align: center;
}

.payment-methods img {
    max-height: 30px;
    opacity: 0.6;
}

.empty-cart {
    text-align: center;
    padding: 80px 20px;
}

.empty-cart i {
    font-size: 64px;
    color: var(--color-gray-lighter);
    margin-bottom: 25px;
}

.empty-cart h2 {
    font-size: 1.75rem;
    margin-bottom: 10px;
}

.empty-cart p {
    color: var(--color-gray);
    margin-bottom: 25px;
}

@media (max-width: 992px) {
    .cart-table thead {
        display: none;
    }
    
    .cart-table tr {
        display: block;
        margin-bottom: 20px;
        border: 1px solid var(--color-gray-lighter);
        padding: 15px;
    }
    
    .cart-table td {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 0;
        border: none;
    }
    
    .cart-table td::before {
        content: attr(data-label);
        font-weight: 600;
        font-size: 12px;
        text-transform: uppercase;
    }
    
    .cart-product {
        flex-direction: column;
        text-align: center;
    }
    
    .cart-actions {
        flex-direction: column;
        gap: 20px;
    }
    
    .coupon-form {
        width: 100%;
    }
    
    .coupon-form input {
        flex: 1;
    }
}
</style>

<?php include 'includes/footer.php'; ?>

<script>
/**
 * Update cart quantity via AJAX
 */
function updateCartQty(cartId, change) {
    const input = document.getElementById('qty-' + cartId);
    const currentQty = parseInt(input.value) || 1;
    const newQty = currentQty + change;
    const maxQty = parseInt(input.max) || 999;
    
    // Validate new quantity
    if (newQty < 1) {
        alert('Quantity must be at least 1');
        return;
    }
    if (newQty > maxQty) {
        alert('Maximum available quantity is ' + maxQty);
        return;
    }
    
    // Update input value immediately for better UX
    input.value = newQty;
    
    // Submit the form via AJAX
    const form = document.getElementById('qty-form-' + cartId);
    const formData = new FormData(form);
    
    fetch('cart.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (response.ok) {
            // Reload page to show updated totals
            window.location.reload();
        } else {
            throw new Error('Failed to update quantity');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        // Revert input value on error
        input.value = currentQty;
        alert('Failed to update quantity. Please try again.');
    });
}
</script>
