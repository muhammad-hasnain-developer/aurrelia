<?php
/**
 * LUXEHOME - Edit Order
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/order-edit.php';
    redirect('../login.php');
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) {
    redirect('orders.php');
}

$pageTitle = 'Edit Order';

// Get order details with user info
$db->query("SELECT o.*, u.first_name, u.last_name, u.email, u.phone,
            a.address_line1, a.address_line2, a.city, a.state, a.postal_code, a.country
            FROM orders o
            LEFT JOIN users u ON o.user_id = u.id
            LEFT JOIN addresses a ON o.shipping_address_id = a.id
            WHERE o.id = ?");
$db->bind(1, $id);
$order = $db->single();

if (!$order) {
    redirect('orders.php');
}

// Get order items
$db->query("SELECT oi.*, p.id as product_id, p.name, p.featured_image, p.quantity as stock 
            FROM order_items oi 
            LEFT JOIN products p ON oi.product_id = p.id 
            WHERE oi.order_id = ?");
$db->bind(1, $id);
$orderItems = $db->resultSet();

// Handle form submission
$success = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_order'])) {
        // Update order details
        $status = sanitize($_POST['status']);
        $paymentStatus = sanitize($_POST['payment_status']);
        $notes = sanitize($_POST['notes']);
        
        // Update order
        $db->query("UPDATE orders SET status = ?, payment_status = ?, notes = ?, updated_at = NOW() WHERE id = ?");
        $db->bind(1, $status);
        $db->bind(2, $paymentStatus);
        $db->bind(3, $notes);
        $db->bind(4, $id);
        
        if ($db->execute()) {
            // Update item quantities if changed
            if (isset($_POST['item_qty']) && is_array($_POST['item_qty'])) {
                foreach ($_POST['item_qty'] as $itemId => $newQty) {
                    $newQty = intval($newQty);
                    if ($newQty > 0) {
                        // Get current item details
                        $db->query("SELECT * FROM order_items WHERE id = ?");
                        $db->bind(1, $itemId);
                        $item = $db->single();
                        
                        if ($item) {
                            $newTotal = $item['price'] * $newQty;
                            $db->query("UPDATE order_items SET quantity = ?, total = ? WHERE id = ?");
                            $db->bind(1, $newQty);
                            $db->bind(2, $newTotal);
                            $db->bind(3, $itemId);
                            $db->execute();
                        }
                    }
                }
                
                // Recalculate order totals
                recalculateOrderTotals($id);
            }
            
            logActivity('order_updated', "Order #$id updated");
            $success = 'Order updated successfully!';
            
            // Refresh order data
            $db->query("SELECT o.*, u.first_name, u.last_name, u.email, u.phone,
                        a.address_line1, a.address_line2, a.city, a.state, a.postal_code, a.country
                        FROM orders o
                        LEFT JOIN users u ON o.user_id = u.id
                        LEFT JOIN addresses a ON o.shipping_address_id = a.id
                        WHERE o.id = ?");
            $db->bind(1, $id);
            $order = $db->single();
            
            // Refresh items
            $db->query("SELECT oi.*, p.id as product_id, p.name, p.featured_image, p.stock 
                        FROM order_items oi 
                        LEFT JOIN products p ON oi.product_id = p.id 
                        WHERE oi.order_id = ?");
            $db->bind(1, $id);
            $orderItems = $db->resultSet();
        } else {
            $errors[] = 'Failed to update order';
        }
    }
    
    // Delete item
    if (isset($_POST['delete_item'])) {
        $itemId = intval($_POST['item_id']);
        $db->query("DELETE FROM order_items WHERE id = ? AND order_id = ?");
        $db->bind(1, $itemId);
        $db->bind(2, $id);
        if ($db->execute()) {
            recalculateOrderTotals($id);
            $success = 'Item removed successfully!';
            header("Location: order-edit.php?id=$id&success=1");
            exit;
        }
    }
}

// Helper function to recalculate order totals
function recalculateOrderTotals($orderId) {
    global $db;
    
    $db->query("SELECT SUM(total) as subtotal FROM order_items WHERE order_id = ?");
    $db->bind(1, $orderId);
    $result = $db->single();
    
    $subtotal = $result['subtotal'] ?? 0;
    
    // Get order for discount info
    $db->query("SELECT discount_amount, shipping_amount FROM orders WHERE id = ?");
    $db->bind(1, $orderId);
    $orderInfo = $db->single();
    
    $discount = $orderInfo['discount_amount'] ?? 0;
    $shipping = $orderInfo['shipping_amount'] ?? 0;
    $total = $subtotal - $discount + $shipping;
    
    $db->query("UPDATE orders SET subtotal = ?, total_amount = ? WHERE id = ?");
    $db->bind(1, $subtotal);
    $db->bind(2, $total);
    $db->bind(3, $orderId);
    $db->execute();
}

include 'includes/header.php';
?>

<div class="admin-wrapper">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="admin-main">
        <header class="admin-header">
            <h1>Edit Order #<?php echo $order['id']; ?></h1>
            <div class="admin-user">
                <a href="order-view.php?id=<?php echo $id; ?>" class="btn btn-sm btn-info me-2">
                    <i class="fas fa-eye"></i> View Order
                </a>
                <a href="orders.php" class="btn btn-sm btn-secondary me-2">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
                <span><?php echo $_SESSION['user_first_name']; ?></span>
                <a href="../logout.php" class="btn btn-sm btn-outline">Logout</a>
            </div>
        </header>

        <div class="admin-content">
            <?php if ($success || isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success ?: 'Operation completed successfully!'; ?>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?>
                <p><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <form method="POST" class="order-edit-form">
                <div class="edit-grid">
                    <!-- Order Status Card -->
                    <div class="content-card">
                        <h3><i class="fas fa-info-circle"></i> Order Status</h3>
                        <div class="form-group">
                            <label>Order Status</label>
                            <select name="status" class="form-control">
                                <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>🟡 Pending</option>
                                <option value="processing" <?php echo $order['status'] === 'processing' ? 'selected' : ''; ?>>🔵 Processing</option>
                                <option value="shipped" <?php echo $order['status'] === 'shipped' ? 'selected' : ''; ?>>🟣 Shipped</option>
                                <option value="delivered" <?php echo $order['status'] === 'delivered' ? 'selected' : ''; ?>>🟢 Delivered</option>
                                <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>🔴 Cancelled</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Payment Status</label>
                            <select name="payment_status" class="form-control">
                                <option value="pending" <?php echo $order['payment_status'] === 'pending' ? 'selected' : ''; ?>>⏳ Pending</option>
                                <option value="paid" <?php echo $order['payment_status'] === 'paid' ? 'selected' : ''; ?>>✅ Paid</option>
                                <option value="failed" <?php echo $order['payment_status'] === 'failed' ? 'selected' : ''; ?>>❌ Failed</option>
                            </select>
                        </div>
                        
                        <div class="info-row">
                            <span class="label">Payment Method:</span>
                            <span class="value"><?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?></span>
                        </div>
                        
                        <div class="info-row">
                            <span class="label">Order Date:</span>
                            <span class="value"><?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?></span>
                        </div>
                    </div>

                    <!-- Customer Info Card -->
                    <div class="content-card">
                        <h3><i class="fas fa-user"></i> Customer Information</h3>
                        <div class="customer-info-display">
                            <div class="info-row">
                                <span class="label">Name:</span>
                                <span class="value"><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="label">Email:</span>
                                <span class="value"><?php echo htmlspecialchars($order['email']); ?></span>
                            </div>
                            <div class="info-row">
                                <span class="label">Phone:</span>
                                <span class="value"><?php echo htmlspecialchars($order['phone'] ?: 'N/A'); ?></span>
                            </div>
                            <div class="mt-3">
                                <a href="customer-view.php?id=<?php echo $order['user_id']; ?>" class="btn btn-sm btn-info">
                                    <i class="fas fa-user"></i> View Customer Profile
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Shipping Address Card -->
                    <div class="content-card">
                        <h3><i class="fas fa-shipping-fast"></i> Shipping Address</h3>
                        <div class="address-display">
                            <?php if ($order['address_line1']): ?>
                            <p><?php echo htmlspecialchars($order['address_line1']); ?></p>
                            <?php if ($order['address_line2']): ?>
                            <p><?php echo htmlspecialchars($order['address_line2']); ?></p>
                            <?php endif; ?>
                            <p><?php echo htmlspecialchars($order['city'] . ', ' . $order['state'] . ' ' . $order['postal_code']); ?></p>
                            <p><?php echo htmlspecialchars($order['country']); ?></p>
                            <?php else: ?>
                            <p class="text-muted">No address on file</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Order Items -->
                <div class="content-card order-items-card">
                    <h3><i class="fas fa-shopping-cart"></i> Order Items</h3>
                    <div class="table-responsive">
                        <table class="admin-table order-items-table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Price</th>
                                    <th>Qty</th>
                                    <th>Total</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orderItems as $item): ?>
                                <tr>
                                    <td>
                                        <div class="product-cell">
                                            <?php if ($item['featured_image']): ?>
                                            <img src="<?php echo getProductImageUrl($item['featured_image']); ?>" alt="" class="product-thumb">
                                            <?php endif; ?>
                                            <div>
                                                <strong><?php echo htmlspecialchars($item['product_name']); ?></strong>
                                                <br><small class="text-muted">SKU: <?php echo htmlspecialchars($item['product_sku']); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>Rs. <?php echo number_format($item['price'], 2); ?></td>
                                    <td>
                                        <input type="number" name="item_qty[<?php echo $item['id']; ?>]" 
                                               value="<?php echo $item['quantity']; ?>" 
                                               min="1" class="form-control qty-input">
                                    </td>
                                    <td><strong>Rs. <?php echo number_format($item['total'], 2); ?></strong></td>
                                    <td>
                                        <button type="submit" name="delete_item" class="btn btn-sm btn-danger" 
                                                onclick="return confirm('Remove this item?');">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="subtotal-row">
                                    <td colspan="3" class="text-right"><strong>Subtotal:</strong></td>
                                    <td colspan="2"><strong>Rs. <?php echo number_format($order['subtotal'], 2); ?></strong></td>
                                </tr>
                                <?php if ($order['discount_amount'] > 0): ?>
                                <tr class="discount-row">
                                    <td colspan="3" class="text-right"><strong>Discount:</strong></td>
                                    <td colspan="2" class="text-success">-Rs. <?php echo number_format($order['discount_amount'], 2); ?></td>
                                </tr>
                                <?php endif; ?>
                                <tr class="shipping-row">
                                    <td colspan="3" class="text-right"><strong>Shipping:</strong></td>
                                    <td colspan="2">Rs. <?php echo number_format($order['shipping_amount'], 2); ?></td>
                                </tr>
                                <tr class="total-row">
                                    <td colspan="3" class="text-right"><strong class="text-lg">Total:</strong></td>
                                    <td colspan="2"><strong class="text-lg text-primary">Rs. <?php echo number_format($order['total_amount'], 2); ?></strong></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- Notes -->
                <div class="content-card">
                    <h3><i class="fas fa-sticky-note"></i> Order Notes</h3>
                    <div class="form-group">
                        <textarea name="notes" class="form-control" rows="3" placeholder="Add internal notes about this order..."><?php echo htmlspecialchars($order['notes'] ?? ''); ?></textarea>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="form-actions-bar">
                    <button type="submit" name="update_order" class="btn btn-primary btn-lg">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                    <a href="order-view.php?id=<?php echo $id; ?>" class="btn btn-outline btn-lg">Cancel</a>
                    <a href="orders.php" class="btn btn-secondary btn-lg">
                        <i class="fas fa-arrow-left"></i> Back to Orders
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.edit-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}

.info-row {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px solid #eee;
}

.info-row:last-child {
    border-bottom: none;
}

.info-row .label {
    font-weight: 600;
    color: #666;
}

.info-row .value {
    font-weight: 500;
    color: #333;
}

.order-items-card {
    margin-bottom: 20px;
}

.order-items-table .product-cell {
    display: flex;
    align-items: center;
    gap: 12px;
}

.order-items-table .product-thumb {
    width: 60px;
    height: 60px;
    object-fit: cover;
    border-radius: 6px;
    border: 1px solid #ddd;
}

.qty-input {
    width: 80px;
    text-align: center;
}

.order-items-table tfoot tr {
    background: #f8f9fa;
}

.order-items-table .total-row {
    background: #e3f2fd !important;
    font-size: 1.1em;
}

.order-items-table .discount-row {
    color: #28a745;
}

.form-actions-bar {
    display: flex;
    gap: 15px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
    margin-top: 20px;
}

.form-actions-bar .btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.address-display p {
    margin: 5px 0;
    color: #333;
}

.customer-info-display {
    line-height: 1.8;
}

.mt-3 {
    margin-top: 15px;
}

.text-lg {
    font-size: 1.2em;
}

.text-success {
    color: #28a745;
}

.text-primary {
    color: #007bff;
}

.content-card h3 {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
    color: #333;
}
</style>

<?php include 'includes/footer.php'; ?>
