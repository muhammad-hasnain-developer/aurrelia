<?php
/**
 * LUXEHOME - View Order
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/order-view.php';
    redirect('../login.php');
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) {
    redirect('orders.php');
}

$pageTitle = 'View Order';

// Get order details
$db->query("SELECT o.*, u.first_name, u.last_name, u.email, u.phone,
            CONCAT_WS(', ', sa.address_line1, sa.address_line2, sa.city, sa.state, sa.postal_code, sa.country) as shipping_address
            FROM orders o
            LEFT JOIN users u ON o.user_id = u.id
            LEFT JOIN addresses sa ON o.shipping_address_id = sa.id
            WHERE o.id = ?");
$db->bind(1, $id);
$order = $db->single();

if (!$order) {
    redirect('orders.php');
}

// Get order items
$db->query("SELECT oi.*, p.name, p.featured_image FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
$db->bind(1, $id);
$orderItems = $db->resultSet();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $new_status = sanitize($_POST['status']);
    $valid_statuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];

    if (in_array($new_status, $valid_statuses)) {
        $db->query("UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ?");
        $db->bind(1, $new_status);
        $db->bind(2, $id);

        if ($db->execute()) {
            $_SESSION['success'] = 'Order status updated successfully';
            redirect('order-view.php?id=' . $id);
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
            <h1>Order #<?php echo $order['id']; ?></h1>
            <div class="admin-user">
                <span><?php echo $_SESSION['user_first_name']; ?></span>
                <a href="../logout.php" class="btn btn-sm btn-outline">Logout</a>
            </div>
        </header>

        <!-- Content -->
        <div class="admin-content">
            <div class="order-details-grid">
                <!-- Order Info -->
                <div class="content-card">
                    <h3>Order Information</h3>
                    <div class="order-info">
                        <div class="info-row">
                            <span class="label">Order Date:</span>
                            <span><?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="label">Status:</span>
                            <span class="badge badge-<?php echo $order['status']; ?>"><?php echo ucfirst($order['status']); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="label">Payment:</span>
                            <span class="badge badge-<?php echo $order['payment_status']; ?>"><?php echo ucfirst($order['payment_status']); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="label">Payment Method:</span>
                            <span><?php echo ucfirst($order['payment_method'] ?? 'N/A'); ?></span>
                        </div>
                    </div>

                    <!-- Status Update Form -->
                    <form method="POST" class="status-update-form">
                        <div class="form-group">
                            <label>Update Status:</label>
                            <select name="status" class="form-control">
                                <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="processing" <?php echo $order['status'] === 'processing' ? 'selected' : ''; ?>>Processing</option>
                                <option value="shipped" <?php echo $order['status'] === 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                <option value="delivered" <?php echo $order['status'] === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                        <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                    </form>
                </div>

                <!-- Customer Info -->
                <div class="content-card">
                    <h3>Customer Information</h3>
                    <div class="customer-info">
                        <div class="info-row">
                            <span class="label">Name:</span>
                            <span><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="label">Email:</span>
                            <span><?php echo htmlspecialchars($order['email']); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="label">Phone:</span>
                            <span><?php echo htmlspecialchars($order['phone'] ?? 'N/A'); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Shipping Address -->
                <div class="content-card">
                    <h3>Shipping Address</h3>
                    <div class="address-info">
                        <?php echo $order['shipping_address'] ? nl2br(htmlspecialchars($order['shipping_address'])) : 'No shipping address available'; ?>
                    </div>
                </div>
            </div>

            <!-- Order Items -->
            <div class="content-card">
                <h3>Order Items</h3>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orderItems as $item): ?>
                            <tr>
                                <td>
                                    <div class="product-info">
                                        <?php if ($item['featured_image']): ?>
                                            <img src="<?php echo getProductImageUrl($item['featured_image']); ?>" alt="Product" class="product-thumb">
                                        <?php endif; ?>
                                        <span><?php echo htmlspecialchars($item['name']); ?></span>
                                    </div>
                                </td>
                                <td>Rs. <?php echo number_format($item['price'], 2); ?></td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td>Rs. <?php echo number_format($item['total'], 2); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" class="text-right"><strong>Subtotal:</strong></td>
                                <td>Rs. <?php echo number_format($order['subtotal'], 2); ?></td>
                            </tr>
                            <?php if ($order['discount_amount'] > 0): ?>
                            <tr>
                                <td colspan="3" class="text-right"><strong>Discount:</strong></td>
                                <td>-Rs. <?php echo number_format($order['discount_amount'], 2); ?></td>
                            </tr>
                            <?php endif; ?>
                            <tr>
                                <td colspan="3" class="text-right"><strong>Shipping:</strong></td>
                                <td>Rs. <?php echo number_format($order['shipping_amount'], 2); ?></td>
                            </tr>
                            <tr>
                                <td colspan="3" class="text-right"><strong>Total:</strong></td>
                                <td><strong>Rs. <?php echo number_format($order['total_amount'], 2); ?></strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="form-actions">
                <a href="orders.php" class="btn btn-secondary">Back to Orders</a>
                <a href="customer-view.php?id=<?php echo $order['user_id']; ?>" class="btn btn-info">View Customer</a>
            </div>
        </div>
    </div>
</div>

<style>
.order-details-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}

.order-info, .customer-info, .address-info {
    margin-top: 15px;
}

.info-row {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid #eee;
}

.info-row:last-child {
    border-bottom: none;
}

.label {
    font-weight: 600;
    color: #666;
}

.status-update-form {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #eee;
}

.product-info {
    display: flex;
    align-items: center;
    gap: 10px;
}

.product-thumb {
    width: 50px;
    height: 50px;
    object-fit: cover;
    border-radius: 4px;
}

.address-info {
    line-height: 1.5;
}
</style>

<?php include 'includes/footer.php'; ?>
