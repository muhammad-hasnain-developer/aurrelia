<?php
/**
 * LUXEHOME - Admin Reports Page
 * Comprehensive reports with filters, print and export
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/reports.php';
    redirect('../login.php');
}

$pageTitle = 'Reports & Analytics';
$currentPage = 'reports';

// Get date range filter
$dateFrom = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-01');
$dateTo = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d');
$reportType = isset($_GET['report_type']) ? $_GET['report_type'] : 'all';

// Build date condition
$params = [];
if ($dateFrom && $dateTo) {
    $params[':date_from'] = $dateFrom;
    $params[':date_to'] = $dateTo;
}

// ===== ORDERS DATA =====
if ($reportType === 'all' || $reportType === 'orders') {
    $orderDateCondition = ($dateFrom && $dateTo) ? "AND DATE(o.created_at) BETWEEN :date_from AND :date_to" : "";
    $db->query("SELECT o.*, u.first_name, u.last_name, u.email 
               FROM orders o 
               LEFT JOIN users u ON o.user_id = u.id 
               WHERE 1=1 {$orderDateCondition} 
               ORDER BY o.created_at DESC");
    foreach ($params as $key => $value) {
        $db->bind($key, $value);
    }
    $orders = $db->resultSet();
    
    // Order statistics
    $db->query("SELECT 
        COUNT(*) as total_orders,
        SUM(total_amount) as total_revenue,
        AVG(total_amount) as avg_order_value,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing,
        SUM(CASE WHEN status = 'shipped' THEN 1 ELSE 0 END) as shipped,
        SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered,
        SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
       FROM orders 
       WHERE 1=1 " . ($dateFrom && $dateTo ? "AND DATE(created_at) BETWEEN :date_from AND :date_to" : "") . "");
    foreach ($params as $key => $value) {
        $db->bind($key, $value);
    }
    $orderStats = $db->single();
}

// ===== PRODUCTS DATA =====
if ($reportType === 'all' || $reportType === 'products') {
    $db->query("SELECT p.*, c.name as category_name 
               FROM products p 
               LEFT JOIN categories c ON p.category_id = c.id 
               ORDER BY p.created_at DESC");
    $products = $db->resultSet();
    
    // Product statistics
    $db->query("SELECT 
        COUNT(*) as total_products,
        SUM(CASE WHEN quantity <= 5 THEN 1 ELSE 0 END) as low_stock,
        SUM(CASE WHEN quantity = 0 THEN 1 ELSE 0 END) as out_of_stock,
        AVG(price) as avg_price
       FROM products");
    $productStats = $db->single();
}

// ===== CUSTOMERS DATA =====
if ($reportType === 'all' || $reportType === 'customers') {
    $db->query("SELECT u.*, 
               (SELECT COUNT(*) FROM orders WHERE user_id = u.id) as order_count,
               (SELECT SUM(total_amount) FROM orders WHERE user_id = u.id AND payment_status = 'paid') as total_spent
               FROM users u 
               WHERE u.role = 'customer' " . ($dateFrom && $dateTo ? "AND DATE(u.created_at) BETWEEN :date_from AND :date_to" : "") . " 
               ORDER BY u.created_at DESC");
    foreach ($params as $key => $value) {
        $db->bind($key, $value);
    }
    $customers = $db->resultSet();
    
    // Customer statistics
    $db->query("SELECT 
        COUNT(*) as total_customers,
        SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as new_today,
        SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as new_this_week
       FROM users 
       WHERE role = 'customer' " . ($dateFrom && $dateTo ? "AND DATE(created_at) BETWEEN :date_from AND :date_to" : "") . "");
    foreach ($params as $key => $value) {
        $db->bind($key, $value);
    }
    $customerStats = $db->single();
}

// ===== TRANSACTIONS DATA =====
if ($reportType === 'all' || $reportType === 'transactions') {
    $transDateCondition = ($dateFrom && $dateTo) ? "AND DATE(t.created_at) BETWEEN :date_from AND :date_to" : "";
    $db->query("SELECT t.*, o.order_number, u.first_name, u.last_name 
               FROM transactions t 
               LEFT JOIN orders o ON t.order_id = o.id 
               LEFT JOIN users u ON o.user_id = u.id 
               WHERE 1=1 {$transDateCondition} 
               ORDER BY t.created_at DESC");
    foreach ($params as $key => $value) {
        $db->bind($key, $value);
    }
    $transactions = $db->resultSet();
    
    // Transaction statistics
    $db->query("SELECT 
        COUNT(*) as total_transactions,
        SUM(amount) as total_amount,
        SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as completed_amount,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_count
       FROM transactions 
       WHERE 1=1 " . ($dateFrom && $dateTo ? "AND DATE(created_at) BETWEEN :date_from AND :date_to" : "") . "");
    foreach ($params as $key => $value) {
        $db->bind($key, $value);
    }
    $transactionStats = $db->single();
}

// ===== TESTIMONIALS DATA =====
if ($reportType === 'all' || $reportType === 'testimonials') {
    $db->query("SELECT * FROM testimonials WHERE 1=1 " . ($dateFrom && $dateTo ? "AND DATE(created_at) BETWEEN :date_from AND :date_to" : "") . " ORDER BY created_at DESC");
    foreach ($params as $key => $value) {
        $db->bind($key, $value);
    }
    $testimonials = $db->resultSet();
}

// ===== BLOG POSTS DATA =====
if ($reportType === 'all' || $reportType === 'blog') {
    $db->query("SELECT * FROM blog_posts WHERE 1=1 " . ($dateFrom && $dateTo ? "AND DATE(created_at) BETWEEN :date_from AND :date_to" : "") . " ORDER BY created_at DESC");
    foreach ($params as $key => $value) {
        $db->bind($key, $value);
    }
    $blogPosts = $db->resultSet();
}

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=report_' . $reportType . '_' . date('Y-m-d') . '.csv');
    
    $output = fopen('php://output', 'w');
    
    switch ($reportType) {
        case 'orders':
            fputcsv($output, ['Order ID', 'Order Number', 'Customer', 'Email', 'Total Amount', 'Status', 'Payment Status', 'Payment Method', 'Date']);
            foreach ($orders as $o) {
                fputcsv($output, [
                    $o['id'], $o['order_number'], $o['first_name'] . ' ' . $o['last_name'],
                    $o['email'], $o['total_amount'], $o['status'], $o['payment_status'],
                    $o['payment_method'], $o['created_at']
                ]);
            }
            break;
        case 'products':
            fputcsv($output, ['ID', 'Name', 'Category', 'Price', 'Quantity', 'SKU', 'Status', 'Date']);
            foreach ($products as $p) {
                fputcsv($output, [
                    $p['id'], $p['name'], $p['category_name'], $p['price'],
                    $p['quantity'], $p['sku'], $p['status'], $p['created_at']
                ]);
            }
            break;
        case 'customers':
            fputcsv($output, ['ID', 'Name', 'Email', 'Phone', 'Orders', 'Total Spent', 'Joined Date']);
            foreach ($customers as $c) {
                fputcsv($output, [
                    $c['id'], $c['first_name'] . ' ' . $c['last_name'], $c['email'],
                    $c['phone'], $c['order_count'], $c['total_spent'], $c['created_at']
                ]);
            }
            break;
        case 'transactions':
            fputcsv($output, ['ID', 'Order', 'Customer', 'Amount', 'Method', 'Status', 'Transaction ID', 'Date']);
            foreach ($transactions as $t) {
                fputcsv($output, [
                    $t['id'], $t['order_number'], $t['first_name'] . ' ' . $t['last_name'],
                    $t['amount'], $t['payment_method'], $t['status'], $t['transaction_id'], $t['created_at']
                ]);
            }
            break;
        default:
            // Export summary
            fputcsv($output, ['Report Type', 'Total Count', 'Total Amount/Revenue', 'Date Range']);
            fputcsv($output, ['Orders', $orderStats['total_orders'] ?? 0, $orderStats['total_revenue'] ?? 0, $dateFrom . ' to ' . $dateTo]);
            fputcsv($output, ['Products', $productStats['total_products'] ?? 0, '-', '-']);
            fputcsv($output, ['Customers', $customerStats['total_customers'] ?? 0, '-', $dateFrom . ' to ' . $dateTo]);
            fputcsv($output, ['Transactions', $transactionStats['total_transactions'] ?? 0, $transactionStats['total_amount'] ?? 0, $dateFrom . ' to ' . $dateTo]);
    }
    
    fclose($output);
    exit();
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="content-wrapper">
    <div class="content-header">
        <h1><i class="fas fa-chart-bar"></i> Reports & Analytics</h1>
    </div>

    <!-- Date Filter -->
    <div class="admin-card">
        <form method="GET" class="row">
            <div class="col-md-3">
                <label>From Date</label>
                <input type="date" name="date_from" value="<?php echo htmlspecialchars($dateFrom); ?>" class="form-control">
            </div>
            <div class="col-md-3">
                <label>To Date</label>
                <input type="date" name="date_to" value="<?php echo htmlspecialchars($dateTo); ?>" class="form-control">
            </div>
            <div class="col-md-3">
                <label>Report Type</label>
                <select name="report_type" class="form-control">
                    <option value="all" <?php echo $reportType === 'all' ? 'selected' : ''; ?>>All Reports</option>
                    <option value="orders" <?php echo $reportType === 'orders' ? 'selected' : ''; ?>>Orders</option>
                    <option value="products" <?php echo $reportType === 'products' ? 'selected' : ''; ?>>Products</option>
                    <option value="customers" <?php echo $reportType === 'customers' ? 'selected' : ''; ?>>Customers</option>
                    <option value="transactions" <?php echo $reportType === 'transactions' ? 'selected' : ''; ?>>Transactions</option>
                    <option value="testimonials" <?php echo $reportType === 'testimonials' ? 'selected' : ''; ?>>Testimonials</option>
                    <option value="blog" <?php echo $reportType === 'blog' ? 'selected' : ''; ?>>Blog Posts</option>
                </select>
            </div>
            <div class="col-md-3">
                <label>&nbsp;</label>
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter</button>
                    <a href="?export=csv&report_type=<?php echo $reportType; ?>&date_from=<?php echo $dateFrom; ?>&date_to=<?php echo $dateTo; ?>" class="btn btn-secondary"><i class="fas fa-download"></i> Export CSV</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Summary Cards -->
    <?php if ($reportType === 'all' || $reportType === 'orders'): ?>
    <div class="row">
        <div class="col-md-2">
            <div class="stat-card">
                <div class="stat-icon orders"><i class="fas fa-shopping-cart"></i></div>
                <div class="stat-info">
                    <h3><?php echo $orderStats['total_orders'] ?? 0; ?></h3>
                    <p>Total Orders</p>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="stat-card">
                <div class="stat-icon revenue"><i class="fas fa-dollar-sign"></i></div>
                <div class="stat-info">
                    <h3>$<?php echo number_format($orderStats['total_revenue'] ?? 0, 2); ?></h3>
                    <p>Revenue</p>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="stat-card">
                <div class="stat-icon pending"><i class="fas fa-clock"></i></div>
                <div class="stat-info">
                    <h3><?php echo $orderStats['pending'] ?? 0; ?></h3>
                    <p>Pending</p>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="stat-card">
                <div class="stat-icon processing"><i class="fas fa-cog"></i></div>
                <div class="stat-info">
                    <h3><?php echo $orderStats['processing'] ?? 0; ?></h3>
                    <p>Processing</p>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="stat-card">
                <div class="stat-icon shipped"><i class="fas fa-truck"></i></div>
                <div class="stat-info">
                    <h3><?php echo $orderStats['shipped'] ?? 0; ?></h3>
                    <p>Shipped</p>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="stat-card">
                <div class="stat-icon delivered"><i class="fas fa-check"></i></div>
                <div class="stat-info">
                    <h3><?php echo $orderStats['delivered'] ?? 0; ?></h3>
                    <p>Delivered</p>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Orders Table -->
    <?php if ($reportType === 'all' || $reportType === 'orders'): ?>
    <div class="admin-card">
        <h3 class="card-title">Orders Report</h3>
        <div class="table-responsive">
            <table class="table admin-table">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Email</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Payment</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                    <tr><td colspan="7" class="text-center">No orders found</td></tr>
                    <?php else: foreach ($orders as $o): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($o['order_number']); ?></td>
                        <td><?php echo htmlspecialchars($o['first_name'] . ' ' . $o['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($o['email']); ?></td>
                        <td>$<?php echo number_format($o['total_amount'], 2); ?></td>
                        <td><span class="badge badge-<?php echo $o['status']; ?>"><?php echo ucfirst($o['status']); ?></span></td>
                        <td><?php echo ucfirst($o['payment_status']); ?></td>
                        <td><?php echo date('M j, Y', strtotime($o['created_at'])); ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- Products Table -->
    <?php if ($reportType === 'all' || $reportType === 'products'): ?>
    <div class="admin-card">
        <h3 class="card-title">Products Report</h3>
        <div class="table-responsive">
            <table class="table admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                    <tr><td colspan="7" class="text-center">No products found</td></tr>
                    <?php else: foreach ($products as $p): ?>
                    <tr>
                        <td><?php echo $p['id']; ?></td>
                        <td><?php echo htmlspecialchars($p['name']); ?></td>
                        <td><?php echo htmlspecialchars($p['category_name']); ?></td>
                        <td>$<?php echo number_format($p['price'], 2); ?></td>
                        <td><?php echo $p['quantity']; ?></td>
                        <td><span class="badge badge-<?php echo $p['status'] ?? 'unknown'; ?>"><?php echo ucfirst($p['status'] ?? 'unknown'); ?></span></td>
                        <td><?php echo date('M j, Y', strtotime($p['created_at'])); ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- Customers Table -->
    <?php if ($reportType === 'all' || $reportType === 'customers'): ?>
    <div class="admin-card">
        <h3 class="card-title">Customers Report</h3>
        <div class="table-responsive">
            <table class="table admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Orders</th>
                        <th>Total Spent</th>
                        <th>Joined</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($customers)): ?>
                    <tr><td colspan="7" class="text-center">No customers found</td></tr>
                    <?php else: foreach ($customers as $c): ?>
                    <tr>
                        <td><?php echo $c['id']; ?></td>
                        <td><?php echo htmlspecialchars($c['first_name'] . ' ' . $c['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($c['email']); ?></td>
                        <td><?php echo htmlspecialchars($c['phone'] ?? 'N/A'); ?></td>
                        <td><?php echo $c['order_count']; ?></td>
                        <td>$<?php echo number_format($c['total_spent'] ?? 0, 2); ?></td>
                        <td><?php echo date('M j, Y', strtotime($c['created_at'])); ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- Transactions Table -->
    <?php if ($reportType === 'all' || $reportType === 'transactions'): ?>
    <div class="admin-card">
        <h3 class="card-title">Transactions Report</h3>
        <div class="table-responsive">
            <table class="table admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Status</th>
                        <th>Transaction ID</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                    <tr><td colspan="8" class="text-center">No transactions found</td></tr>
                    <?php else: foreach ($transactions as $t): ?>
                    <tr>
                        <td><?php echo $t['id']; ?></td>
                        <td><?php echo htmlspecialchars($t['order_number']); ?></td>
                        <td><?php echo htmlspecialchars($t['first_name'] . ' ' . $t['last_name']); ?></td>
                        <td>$<?php echo number_format($t['amount'], 2); ?></td>
                        <td><?php echo ucfirst($t['payment_method']); ?></td>
                        <td><span class="badge badge-<?php echo $t['status']; ?>"><?php echo ucfirst($t['status']); ?></span></td>
                        <td><?php echo htmlspecialchars($t['transaction_id'] ?? 'N/A'); ?></td>
                        <td><?php echo date('M j, Y', strtotime($t['created_at'])); ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- Testimonials Table -->
    <?php if ($reportType === 'all' || $reportType === 'testimonials'): ?>
    <div class="admin-card">
        <h3 class="card-title">Testimonials Report</h3>
        <div class="table-responsive">
            <table class="table admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Rating</th>
                        <th>Content</th>
                        <th>Status</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($testimonials)): ?>
                    <tr><td colspan="6" class="text-center">No testimonials found</td></tr>
                    <?php else: foreach ($testimonials as $t): ?>
                    <tr>
                        <td><?php echo $t['id']; ?></td>
                        <td><?php echo htmlspecialchars($t['name']); ?></td>
                        <td><?php echo $t['rating']; ?> <i class="fas fa-star"></i></td>
                        <td><?php echo substr(htmlspecialchars($t['content']), 0, 50) . '...'; ?></td>
                        <td><span class="badge badge-<?php echo $t['status'] ?? 'pending'; ?>"><?php echo ucfirst($t['status'] ?? 'Pending'); ?></span></td>
                        <td><?php echo date('M j, Y', strtotime($t['created_at'])); ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- Blog Posts Table -->
    <?php if ($reportType === 'all' || $reportType === 'blog'): ?>
    <div class="admin-card">
        <h3 class="card-title">Blog Posts Report</h3>
        <div class="table-responsive">
            <table class="table admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Author</th>
                        <th>Status</th>
                        <th>Views</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($blogPosts)): ?>
                    <tr><td colspan="6" class="text-center">No blog posts found</td></tr>
                    <?php else: foreach ($blogPosts as $b): ?>
                    <tr>
                        <td><?php echo $b['id']; ?></td>
                        <td><?php echo htmlspecialchars($b['title']); ?></td>
                        <td><?php echo htmlspecialchars($b['author_name'] ?? 'Admin'); ?></td>
                        <td><span class="badge badge-<?php echo $b['status'] ?? 'draft'; ?>"><?php echo ucfirst($b['status'] ?? 'draft'); ?></span></td>
                        <td><?php echo $b['views'] ?? 0; ?></td>
                        <td><?php echo date('M j, Y', strtotime($b['created_at'])); ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
.stat-card { display: flex; align-items: center; gap: 15px; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px; }
.stat-icon { width: 50px; height: 50px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 20px; color: #fff; }
.stat-icon.orders { background: #3498db; }
.stat-icon.revenue { background: #27ae60; }
.stat-icon.pending { background: #f39c12; }
.stat-icon.processing { background: #9b59b6; }
.stat-icon.shipped { background: #e67e22; }
.stat-icon.delivered { background: #2ecc71; }
.stat-info h3 { margin: 0; font-size: 24px; }
.stat-info p { margin: 0; color: #666; }
.badge-pending { background: #f39c12; color: #fff; }
.badge-processing { background: #9b59b6; color: #fff; }
.badge-shipped { background: #e67e22; color: #fff; }
.badge-delivered { background: #2ecc71; color: #fff; }
.badge-cancelled { background: #e74c3c; color: #fff; }
.badge-completed { background: #27ae60; color: #fff; }
.badge-paid { background: #27ae60; color: #fff; }
.badge-unpaid { background: #e74c3c; color: #fff; }
.badge-active { background: #27ae60; color: #fff; }
.badge-inactive { background: #e74c3c; color: #fff; }
</style>

<?php include 'includes/footer.php'; ?>
