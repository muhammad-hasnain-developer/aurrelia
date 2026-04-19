<?php
/**
 * LUXEHOME - Add Coupon
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/coupon-add.php';
    redirect('../login.php');
}

$pageTitle = 'Add Coupon';

// Get all products for selection
$products = [];
try {
    $db->query("SELECT id, name, sku FROM products WHERE is_active = 1 ORDER BY name");
    $products = $db->resultSet();
} catch (Exception $e) {
    $products = [];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = strtoupper(sanitize($_POST['code']));
    $type = sanitize($_POST['type']);
    $value = floatval($_POST['value']);
    $min_amount = floatval($_POST['min_amount']);
    $usage_limit = intval($_POST['usage_limit']);
    $expiry_date = sanitize($_POST['expiry_date']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // Validate
    $errors = [];
    if (empty($code)) $errors[] = 'Coupon code is required';
    if (!in_array($type, ['percentage', 'fixed'])) $errors[] = 'Invalid coupon type';
    if ($value <= 0) $errors[] = 'Value must be greater than 0';
    if ($type === 'percentage' && $value > 100) $errors[] = 'Percentage cannot exceed 100%';
    if (strtotime($expiry_date) <= time()) $errors[] = 'Expiry date must be in the future';

    // Check if code exists
    $db->query("SELECT id FROM coupons WHERE code = ?");
    $db->bind(1, $code);
    if ($db->single()) {
        $errors[] = 'Coupon code already exists';
    }

    if (empty($errors)) {
        $db->query("INSERT INTO coupons (code, type, value, min_purchase, usage_limit, end_date, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
        $db->bind(1, $code);
        $db->bind(2, $type);
        $db->bind(3, $value);
        $db->bind(4, $min_amount);
        $db->bind(5, $usage_limit);
        $db->bind(6, $expiry_date);
        $db->bind(7, $is_active);

        if ($db->execute()) {
            $couponId = $db->lastInsertId();

            // Save product-specific assignments
            if (isset($_POST['product_ids']) && is_array($_POST['product_ids'])) {
                foreach ($_POST['product_ids'] as $productId) {
                    $db->query("INSERT INTO coupon_products (coupon_id, product_id) VALUES (?, ?)");
                    $db->bind(1, $couponId);
                    $db->bind(2, intval($productId));
                    $db->execute();
                }
            }

            $_SESSION['success'] = 'Coupon added successfully';
            redirect('coupons.php');
        } else {
            $errors[] = 'Failed to add coupon';
        }
    }
}

include 'includes/header.php';
?>

<div class="admin-wrapper">
    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="admin-main">
        <!-- Header -->
        <header class="admin-header">
            <h1>Add Coupon</h1>
            <div class="admin-user">
                <span><?php echo $_SESSION['user_first_name']; ?></span>
                <a href="../logout.php" class="btn btn-sm btn-outline">Logout</a>
            </div>
        </header>

        <!-- Content -->
        <div class="admin-content">
            <div class="content-card">
                <form method="POST" class="admin-form">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul>
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo $error; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="code">Coupon Code *</label>
                            <input type="text" id="code" name="code" class="form-control" style="text-transform: uppercase;" required>
                        </div>

                        <div class="form-group">
                            <label for="type">Type *</label>
                            <select id="type" name="type" class="form-control" required>
                                <option value="percentage">Percentage (%)</option>
                                <option value="fixed">Fixed Amount (Rs.)</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="value">Value *</label>
                            <input type="number" id="value" name="value" step="0.01" class="form-control" required>
                            <small class="form-text" id="value-help">Enter percentage (0-100) or fixed amount</small>
                        </div>

                        <div class="form-group">
                            <label for="min_amount">Minimum Order Amount</label>
                            <input type="number" id="min_amount" name="min_amount" step="0.01" class="form-control" value="0">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="usage_limit">Usage Limit</label>
                            <input type="number" id="usage_limit" name="usage_limit" class="form-control" value="0" min="0">
                            <small class="form-text">0 = unlimited</small>
                        </div>

                        <div class="form-group">
                            <label for="expiry_date">Expiry Date *</label>
                            <input type="date" id="expiry_date" name="expiry_date" class="form-control" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="is_active" checked>
                            Active
                        </label>
                    </div>

                    <!-- Product Selection -->
                    <div class="form-group">
                        <label><i class="fas fa-box"></i> Apply to Specific Products (Optional)</label>
                        <small class="form-text" style="display: block; margin-bottom: 10px;">Leave empty to apply to all products</small>
                        <div class="product-selection" style="max-height: 200px; overflow-y: auto; border: 1px solid #ddd; border-radius: 8px; padding: 15px; background: #f9f9f9;">
                            <?php if (!empty($products)): ?>
                                <?php foreach ($products as $product): ?>
                                <label class="checkbox-label" style="display: block; margin-bottom: 8px;">
                                    <input type="checkbox" name="product_ids[]" value="<?php echo $product['id']; ?>">
                                    <?php echo htmlspecialchars($product['name']); ?> (SKU: <?php echo $product['sku']; ?>)
                                </label>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-muted">No products available</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Add Coupon</button>
                        <a href="coupons.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Update value help text based on type
document.getElementById('type').addEventListener('change', function() {
    const help = document.getElementById('value-help');
    if (this.value === 'percentage') {
        help.textContent = 'Enter percentage (0-100)';
    } else {
        help.textContent = 'Enter fixed amount in Rs.';
    }
});
</script>

<?php include 'includes/footer.php'; ?>
