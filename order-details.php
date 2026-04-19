<?php
/**
 * LUXEHOME - Order Details (Customer View)
 */
require_once 'includes/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = 'order-details.php?id=' . ($_GET['id'] ?? '');
    redirect('login.php');
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) {
    redirect('account.php');
}

$pageTitle = 'Order Details';

// Get order details (only for current user)
$db->query("SELECT o.*, u.first_name, u.last_name, u.email, u.phone,
            CONCAT_WS(', ', sa.address_line1, sa.address_line2, sa.city, sa.state, sa.postal_code, sa.country) as shipping_address
            FROM orders o
            LEFT JOIN users u ON o.user_id = u.id
            LEFT JOIN addresses sa ON o.shipping_address_id = sa.id
            WHERE o.id = ? AND o.user_id = ?");
$db->bind(1, $id);
$db->bind(2, $_SESSION['user_id']);
$order = $db->single();

if (!$order) {
    redirect('account.php');
}

// Get order items
$db->query("SELECT oi.*, p.name, p.featured_image, p.slug FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
$db->bind(1, $id);
$orderItems = $db->resultSet();

include 'includes/header.php';
?>

<div class="container">
    <div class="row">
        <div class="col-12">
            <!-- Breadcrumb -->
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item"><a href="account.php">My Account</a></li>
                    <li class="breadcrumb-item active">Order #<?php echo $order['id']; ?></li>
                </ol>
            </nav>

            <!-- Order Header -->
            <div class="card mb-4">
                <div class="card-header">
                    <h2 class="mb-0">Order #<?php echo $order['id']; ?></h2>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h5>Order Information</h5>
                            <p><strong>Order Date:</strong> <?php echo date('F d, Y \a\t H:i', strtotime($order['created_at'])); ?></p>
                            <p><strong>Status:</strong>
                                <span class="badge
                                    <?php
                                    switch($order['status']) {
                                        case 'pending': echo 'badge-warning'; break;
                                        case 'processing': echo 'badge-info'; break;
                                        case 'shipped': echo 'badge-primary'; break;
                                        case 'delivered': echo 'badge-success'; break;
                                        case 'cancelled': echo 'badge-danger'; break;
                                        default: echo 'badge-secondary';
                                    }
                                    ?>">
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                            </p>
                            <p><strong>Payment Status:</strong>
                                <span class="badge
                                    <?php
                                    switch($order['payment_status']) {
                                        case 'paid': echo 'badge-success'; break;
                                        case 'pending': echo 'badge-warning'; break;
                                        case 'failed': echo 'badge-danger'; break;
                                        default: echo 'badge-secondary';
                                    }
                                    ?>">
                                    <?php echo ucfirst($order['payment_status']); ?>
                                </span>
                            </p>
                            <?php if ($order['payment_method']): ?>
                                <p><strong>Payment Method:</strong> <?php echo ucfirst($order['payment_method']); ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <h5>Shipping Address</h5>
                            <address>
                                <?php echo $order['shipping_address'] ? nl2br(htmlspecialchars($order['shipping_address'])) : 'No shipping address available'; ?>
                            </address>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order Items -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Order Items</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th class="text-center">Price</th>
                                    <th class="text-center">Quantity</th>
                                    <th class="text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orderItems as $item): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <?php if ($item['featured_image']): ?>
                                                <img src="<?php echo getProductImageUrl($item['featured_image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="img-thumbnail mr-3" style="width: 60px; height: 60px; object-fit: cover;">
                                            <?php endif; ?>
                                            <div>
                                                <h6 class="mb-0">
                                                    <a href="<?php echo getProductUrl($item['slug']); ?>" class="text-decoration-none">
                                                        <?php echo htmlspecialchars($item['name']); ?>
                                                    </a>
                                                </h6>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center">Rs. <?php echo number_format($item['price'], 2); ?></td>
                                    <td class="text-center"><?php echo $item['quantity']; ?></td>
                                    <td class="text-right"><strong>Rs. <?php echo number_format($item['total'], 2); ?></strong></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="text-right"><strong>Subtotal:</strong></td>
                                    <td class="text-right">Rs. <?php echo number_format($order['subtotal'], 2); ?></td>
                                </tr>
                                <?php if ($order['discount_amount'] > 0): ?>
                                <tr>
                                    <td colspan="3" class="text-right"><strong>Discount:</strong></td>
                                    <td class="text-right text-success">-Rs. <?php echo number_format($order['discount_amount'], 2); ?></td>
                                </tr>
                                <?php endif; ?>
                                <tr>
                                    <td colspan="3" class="text-right"><strong>Shipping:</strong></td>
                                    <td class="text-right">Rs. <?php echo number_format($order['shipping_amount'], 2); ?></td>
                                </tr>
                                <tr class="table-active">
                                    <td colspan="3" class="text-right"><strong>Total:</strong></td>
                                    <td class="text-right"><strong class="text-primary">Rs. <?php echo number_format($order['total_amount'], 2); ?></strong></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Order Actions -->
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h5>Need Help?</h5>
                            <p>If you have any questions about your order, please contact our customer support.</p>
                            <a href="contact.php" class="btn btn-outline-primary">Contact Support</a>
                        </div>
                        <div class="col-md-6 text-right">
                            <a href="account.php" class="btn btn-outline-secondary">Back to My Account</a>
                            <?php if ($order['status'] === 'delivered'): ?>
                                <a href="shop.php" class="btn btn-primary">Continue Shopping</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.badge {
    font-size: 0.8em;
    padding: 0.375rem 0.75rem;
}

.table th {
    border-top: none;
    font-weight: 600;
    color: #495057;
}

.table .table-active {
    background-color: #f8f9fa !important;
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}

.card-header h2, .card-header h5 {
    color: #495057;
}

.text-primary {
    color: #007bff !important;
}

.text-success {
    color: #28a745 !important;
}

.mr-3 {
    margin-right: 1rem !important;
}
</style>

<?php include 'includes/footer.php'; ?>
