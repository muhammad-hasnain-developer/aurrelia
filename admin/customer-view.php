<?php
/**
 * LUXEHOME - View Customer
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/customer-view.php';
    redirect('../login.php');
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) {
    redirect('customers.php');
}

$pageTitle = 'View Customer';

// Get customer details
$db->query("SELECT * FROM users WHERE id = ? AND role = 'customer'");
$db->bind(1, $id);
$customer = $db->single();

if (!$customer) {
    redirect('customers.php');
}

// Get customer orders
$db->query("SELECT o.*, COUNT(oi.id) as items_count FROM orders o LEFT JOIN order_items oi ON o.id = oi.order_id WHERE o.user_id = ? GROUP BY o.id ORDER BY o.created_at DESC");
$db->bind(1, $id);
$orders = $db->resultSet();

// Get customer stats
$db->query("SELECT COUNT(*) as total_orders, SUM(total_amount) as total_spent, AVG(total_amount) as avg_order FROM orders WHERE user_id = ? AND payment_status = 'paid'");
$db->bind(1, $id);
$stats = $db->single();

include 'includes/header.php';
?>

<div class="admin-wrapper">
    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="admin-main">
        <!-- Header -->
        <header class="admin-header">
            <h1>Customer Details</h1>
            <div class="admin-user">
                <span><?php echo $_SESSION['user_first_name']; ?></span>
                <a href="../logout.php" class="btn btn-sm btn-outline">Logout</a>
            </div>
        </header>

        <!-- Content -->
        <div class="admin-content">
            <!-- Customer Info -->
            <div class="content-card">
                <div class="customer-header">
                    <div class="customer-avatar">
                        <i class="fas fa-user-circle"></i>
                    </div>
                    <div class="customer-details">
                        <h2><?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?></h2>
                        <p><?php echo htmlspecialchars($customer['email']); ?></p>
                        <p><strong>Phone:</strong> <?php echo htmlspecialchars($customer['phone'] ?? 'Not provided'); ?></p>
                        <p><strong>Joined:</strong> <?php echo date('M d, Y', strtotime($customer['created_at'])); ?></p>
                    </div>
                </div>
            </div>

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background: #e3f2fd; color: #1976d2;">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value"><?php echo $stats['total_orders'] ?? 0; ?></span>
                        <span class="stat-label">Total Orders</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background: #e8f5e9; color: #388e3c;">
                        <i class="fas fa-money-bill"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value">Rs. <?php echo number_format($stats['total_spent'] ?? 0, 2); ?></span>
                        <span class="stat-label">Total Spent</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background: #fff3e0; color: #f57c00;">
                        <i class="fas fa-calculator"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value">Rs. <?php echo number_format($stats['avg_order'] ?? 0, 2); ?></span>
                        <span class="stat-label">Avg Order Value</span>
                    </div>
                </div>
            </div>

            <!-- Orders History -->
            <div class="content-card">
                <h3>Order History</h3>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Date</th>
                                <th>Items</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Payment</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($orders)): ?>
                                <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td><strong>#<?php echo $order['id']; ?></strong></td>
                                    <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                    <td><?php echo $order['items_count']; ?> items</td>
                                    <td>Rs. <?php echo number_format($order['total_amount'], 2); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $order['status']; ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo $order['payment_status']; ?>">
                                            <?php echo ucfirst($order['payment_status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="order-view.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-info">View</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center">No orders found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="form-actions">
                <a href="customers.php" class="btn btn-secondary">Back to Customers</a>
            </div>
        </div>
    </div>
</div>

<style>
.customer-header {
    display: flex;
    align-items: center;
    gap: 20px;
    margin-bottom: 20px;
}

.customer-avatar {
    font-size: 60px;
    color: #666;
}

.customer-details h2 {
    margin: 0 0 5px 0;
    color: #333;
}

.customer-details p {
    margin: 2px 0;
    color: #666;
}
</style>

<?php include 'includes/footer.php'; ?>
