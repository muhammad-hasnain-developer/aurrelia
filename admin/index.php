<?php
/**
 * LUXEHOME - Admin Dashboard
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/index.php';
    redirect('../login.php');
}

$pageTitle = 'Admin Dashboard';

// Get statistics
$db->query("SELECT COUNT(*) as total FROM orders");
$totalOrders = $db->single()['total'];

$db->query("SELECT COUNT(*) as total FROM orders WHERE status = 'pending'");
$pendingOrders = $db->single()['total'];

$db->query("SELECT COUNT(*) as total FROM products");
$totalProducts = $db->single()['total'];

$db->query("SELECT COUNT(*) as total FROM users WHERE role = 'customer'");
$totalCustomers = $db->single()['total'];

$db->query("SELECT SUM(total_amount) as total FROM orders WHERE payment_status = 'paid'");
$totalRevenue = $db->single()['total'] ?: 0;

// TODAY'S STATS
$db->query("SELECT COUNT(*) as total FROM orders WHERE DATE(created_at) = CURDATE()");
$todayOrders = $db->single()['total'];

$db->query("SELECT SUM(total_amount) as total FROM orders WHERE DATE(created_at) = CURDATE() AND payment_status = 'paid'");
$todayRevenue = $db->single()['total'] ?: 0;

// THIS WEEK STATS
$db->query("SELECT COUNT(*) as total FROM orders WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
$thisWeekOrders = $db->single()['total'];

$db->query("SELECT SUM(total_amount) as total FROM orders WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND payment_status = 'paid'");
$thisWeekRevenue = $db->single()['total'] ?: 0;

// NEW CUSTOMERS TODAY
$db->query("SELECT COUNT(*) as total FROM users WHERE role = 'customer' AND DATE(created_at) = CURDATE()");
$newCustomersToday = $db->single()['total'];

// LOW STOCK PRODUCTS
$db->query("SELECT COUNT(*) as total FROM products WHERE quantity <= 5");
$lowStockCount = $db->single()['total'];

// REVIEWS STATS
$totalReviews = 0;
$pendingReviews = 0;
try {
    $db->query("SELECT COUNT(*) as total FROM product_reviews");
    $totalReviews = $db->single()['total'] ?: 0;

    $db->query("SELECT COUNT(*) as total FROM product_reviews WHERE is_approved = 0");
    $pendingReviews = $db->single()['total'] ?: 0;
} catch (Exception $e) {
    // Table might not exist
    $totalReviews = 0;
    $pendingReviews = 0;
}

// SPECIFICATIONS STATS
$totalSpecs = 0;
try {
    $db->query("SELECT COUNT(*) as total FROM product_specifications WHERE is_active = 1");
    $totalSpecs = $db->single()['total'] ?: 0;
} catch (Exception $e) {
    $totalSpecs = 0;
}

// COUPONS STATS
$activeCoupons = 0;
try {
    $db->query("SELECT COUNT(*) as total FROM coupons WHERE is_active = 1 AND (end_date IS NULL OR end_date >= CURDATE())");
    $activeCoupons = $db->single()['total'] ?: 0;
} catch (Exception $e) {
    $activeCoupons = 0;
}

// Get recent orders
$db->query("SELECT o.*, u.first_name, u.last_name FROM orders o LEFT JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 10");
$recentOrders = $db->resultSet();

// Get recent payments/transactions
$db->query("SELECT t.*, o.order_number, u.first_name, u.last_name 
           FROM transactions t 
           LEFT JOIN orders o ON t.order_id = o.id 
           LEFT JOIN users u ON o.user_id = u.id 
           ORDER BY t.created_at DESC LIMIT 10");
$recentPayments = $db->resultSet();

// Get low stock products list
$db->query("SELECT id, name, quantity, sku FROM products WHERE quantity <= 5 ORDER BY quantity ASC LIMIT 5");
$lowStockProducts = $db->resultSet();

// Get recent reviews
$recentReviews = [];
try {
    $db->query("SELECT r.*, u.first_name, u.last_name, p.name as product_name 
               FROM product_reviews r 
               LEFT JOIN users u ON r.user_id = u.id 
               LEFT JOIN products p ON r.product_id = p.id 
               ORDER BY r.created_at DESC LIMIT 5");
    $recentReviews = $db->resultSet();
} catch (Exception $e) {
    $recentReviews = [];
}

// Get top selling products
$topProducts = [];
try {
    $db->query("SELECT p.id, p.name, p.featured_image, COUNT(oi.id) as sales_count, SUM(oi.quantity) as total_quantity
               FROM order_items oi
               JOIN products p ON oi.product_id = p.id
               JOIN orders o ON oi.order_id = o.id
               WHERE o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
               GROUP BY p.id
               ORDER BY total_quantity DESC
               LIMIT 5");
    $topProducts = $db->resultSet();
} catch (Exception $e) {
    $topProducts = [];
}

// Get activity log (recent actions)
$activityLog = [];
try {
    // Recent orders
    $db->query("SELECT 'order' as type, o.created_at, CONCAT('New order #', o.order_number) as description, 
                CONCAT(u.first_name, ' ', u.last_name) as user_name
                FROM orders o
                LEFT JOIN users u ON o.user_id = u.id
                ORDER BY o.created_at DESC LIMIT 3");
    $activityLog = array_merge($activityLog, $db->resultSet());

    // Recent reviews
    $db->query("SELECT 'review' as type, r.created_at, CONCAT('New review on ', p.name) as description,
                CONCAT(u.first_name, ' ', u.last_name) as user_name
                FROM product_reviews r
                LEFT JOIN products p ON r.product_id = p.id
                LEFT JOIN users u ON r.user_id = u.id
                ORDER BY r.created_at DESC LIMIT 3");
    $activityLog = array_merge($activityLog, $db->resultSet());

    // Recent users
    $db->query("SELECT 'user' as type, created_at, 'New user registered' as description,
                CONCAT(first_name, ' ', last_name) as user_name
                FROM users
                WHERE role = 'customer'
                ORDER BY created_at DESC LIMIT 3");
    $activityLog = array_merge($activityLog, $db->resultSet());

    // Sort by date
    usort($activityLog, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
    $activityLog = array_slice($activityLog, 0, 6);
} catch (Exception $e) {
    $activityLog = [];
}

// Get monthly sales data
$db->query("SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as orders, SUM(total_amount) as revenue 
            FROM orders 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) 
            GROUP BY DATE_FORMAT(created_at, '%Y-%m') 
            ORDER BY month");
$salesData = $db->resultSet();

// Get weekly sales data for chart
$db->query("SELECT DATE(created_at) as date, COUNT(*) as orders, SUM(total_amount) as revenue 
            FROM orders 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            GROUP BY DATE(created_at) 
            ORDER BY date");
$weeklyData = $db->resultSet();

include 'includes/header.php';
?>

<style>
/* ==========================================
   AURELIA ADMIN DASHBOARD
   Royal Maroon & Gold Theme
   ========================================== */

/* Layout */
.admin-wrapper {
    display: flex;
    min-height: 100vh;
    background: #f8f9fa;
}

.admin-main {
    flex: 1;
    margin-left: 280px;
    width: calc(100% - 280px);
    box-sizing: border-box;
    transition: margin-left 0.3s ease;
}

.admin-content {
    padding: 25px;
    max-width: 100%;
}

.admin-main, .admin-content {
    overflow-x: hidden;
}

/* ==========================================
   DASHBOARD HEADER
   ========================================== */
.admin-header {
    background: linear-gradient(135deg, #8B1E3F 0%, #6B1530 100%);
    color: white;
    padding: 20px 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 2px 10px rgba(139, 30, 63, 0.3);
}

.admin-header h1 {
    margin: 0;
    font-size: 24px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 10px;
}

.admin-header h1::before {
    content: '\f3cd';
    font-family: 'Font Awesome 5 Free';
    font-weight: 900;
    color: #C9A227;
}

.admin-user {
    display: flex;
    align-items: center;
    gap: 15px;
}

.admin-user span {
    color: #F8E8ED;
    font-weight: 500;
}

.admin-user .btn {
    border-radius: 8px;
    padding: 8px 16px;
    font-weight: 500;
}

.admin-user .btn-primary {
    background: #C9A227;
    border: none;
    color: #2D2D2D;
}

.admin-user .btn-primary:hover {
    background: #E8D5A3;
}

.admin-user .btn-outline {
    border: 1px solid rgba(255,255,255,0.3);
    color: white;
}

.admin-user .btn-outline:hover {
    background: rgba(255,255,255,0.1);
}

/* ==========================================
   STATS GRID - MODERN CARDS
   ========================================== */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 20px;
    margin-bottom: 30px;
}

@media (max-width: 1200px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
}

/* Stat Card - Royal Style */
.stat-card {
    background: white;
    border-radius: 12px;
    padding: 24px;
    display: flex;
    align-items: center;
    gap: 18px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.06);
    transition: all 0.3s ease;
    border: 1px solid #f0f0f0;
    position: relative;
    overflow: hidden;
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 4px;
    height: 100%;
    background: #8B1E3F;
    transition: width 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 25px rgba(139, 30, 63, 0.15);
}

.stat-card:hover::before {
    width: 6px;
}

/* Stat Card Variants */
.stat-card.stat-today::before { background: #28a745; }
.stat-card.stat-revenue::before { background: #C9A227; }
.stat-card.stat-orders::before { background: #1976d2; }
.stat-card.stat-pending::before { background: #f57c00; }
.stat-card.stat-customers::before { background: #c2185b; }
.stat-card.stat-products::before { background: #7b1fa2; }
.stat-card.stat-week::before { background: #00838f; }
.stat-card.stat-total::before { background: #8B1E3F; }
.stat-card.stat-reviews::before { background: #ff9800; }
.stat-card.stat-specs::before { background: #009688; }
.stat-card.stat-coupons::before { background: #3f51b5; }

.stat-icon {
    width: 56px;
    height: 56px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    background: linear-gradient(135deg, #F8E8ED 0%, #fff 100%);
    color: #8B1E3F;
    box-shadow: 0 2px 8px rgba(139, 30, 63, 0.1);
}

.stat-card.stat-today .stat-icon { background: linear-gradient(135deg, #e8f5e9 0%, #fff 100%); color: #2e7d32; }
.stat-card.stat-revenue .stat-icon { background: linear-gradient(135deg, #fff8e1 0%, #fff 100%); color: #C9A227; }
.stat-card.stat-orders .stat-icon { background: linear-gradient(135deg, #e3f2fd 0%, #fff 100%); color: #1976d2; }
.stat-card.stat-pending .stat-icon { background: linear-gradient(135deg, #fff3e0 0%, #fff 100%); color: #f57c00; }
.stat-card.stat-customers .stat-icon { background: linear-gradient(135deg, #fce4ec 0%, #fff 100%); color: #c2185b; }
.stat-card.stat-products .stat-icon { background: linear-gradient(135deg, #f3e5f5 0%, #fff 100%); color: #7b1fa2; }
.stat-card.stat-week .stat-icon { background: linear-gradient(135deg, #e0f7fa 0%, #fff 100%); color: #00838f; }
.stat-card.stat-reviews .stat-icon { background: linear-gradient(135deg, #fff3e0 0%, #fff 100%); color: #ff9800; }
.stat-card.stat-specs .stat-icon { background: linear-gradient(135deg, #e0f2f1 0%, #fff 100%); color: #009688; }
.stat-card.stat-coupons .stat-icon { background: linear-gradient(135deg, #e8eaf6 0%, #fff 100%); color: #3f51b5; }

.stat-info {
    flex: 1;
}

.stat-value {
    display: block;
    font-size: 26px;
    font-weight: 700;
    color: #2D2D2D;
    line-height: 1.2;
    font-family: 'Poppins', sans-serif;
}

.stat-label {
    display: block;
    font-size: 13px;
    color: #666;
    margin-top: 4px;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.stat-change {
    font-size: 12px;
    margin-top: 6px;
    display: flex;
    align-items: center;
    gap: 4px;
}

.stat-change.positive { color: #28a745; }
.stat-change.negative { color: #dc3545; }

/* ==========================================
   ADMIN CARDS
   ========================================== */
.admin-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.06);
    margin-bottom: 25px;
    overflow: hidden;
    border: 1px solid #f0f0f0;
}

.admin-card .card-header {
    padding: 18px 24px;
    border-bottom: 1px solid #f5f5f5;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: linear-gradient(135deg, #fafafa 0%, #fff 100%);
}

.admin-card .card-header h3 {
    margin: 0;
    font-size: 16px;
    font-weight: 600;
    color: #2D2D2D;
    display: flex;
    align-items: center;
    gap: 8px;
}

.admin-card .card-header h3 i {
    color: #8B1E3F;
}

/* Quick Action Buttons */
.quick-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.quick-action-btn {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 16px;
    background: linear-gradient(135deg, #8B1E3F 0%, #6B1530 100%);
    color: white;
    border-radius: 8px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 500;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(139, 30, 63, 0.2);
}

.quick-action-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(139, 30, 63, 0.3);
    color: white;
}

.quick-action-btn i {
    color: #C9A227;
}

/* Admin Card Styling */
.admin-card {
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    margin-bottom: 20px;
    overflow: hidden;
}

.admin-card .card-header {
    padding: 15px 20px;
    border-bottom: 1px solid #f0f0f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.admin-card .card-header h3 {
    margin: 0;
    font-size: 16px;
    font-weight: 600;
    color: #333;
}

.admin-card .table-responsive {
    padding: 0;
}

/* Chart Container */
.chart-container {
    padding: 20px;
}

/* Row Layout */
.row {
    display: flex;
    flex-wrap: wrap;
    margin: 0 -10px;
}

.col-lg-8 {
    flex: 0 0 66.666667%;
    max-width: 66.666667%;
    padding: 0 10px;
}

.col-lg-4 {
    flex: 0 0 33.333333%;
    max-width: 33.333333%;
    padding: 0 10px;
}

@media (max-width: 992px) {
    .col-lg-8, .col-lg-4 {
        flex: 0 0 100%;
        max-width: 100%;
        margin-bottom: 20px;
    }
}

/* Prevent row overflow */
.row {
    margin-right: 0;
    margin-left: 0;
}
</style>

<div class="admin-wrapper">
    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="admin-main">
        <!-- Header -->
        <header class="admin-header">
            <h1>Dashboard</h1>
            <div class="admin-user">
                <a href="../index.php" class="btn btn-sm btn-primary me-2">
                    <i class="fas fa-home"></i> Back to Website
                </a>
                <span><?php echo $_SESSION['user_first_name']; ?></span>
                <a href="../logout.php" class="btn btn-sm btn-outline">Logout</a>
            </div>
        </header>
        
        <!-- Content -->
        <div class="admin-content">
            <!-- Quick Actions -->
            <div class="quick-actions" style="margin-bottom: 25px;">
                <a href="order-add.php" class="quick-action-btn">
                    <i class="fas fa-plus"></i> New Order
                </a>
                <a href="product-add.php" class="quick-action-btn">
                    <i class="fas fa-box"></i> Add Product
                </a>
                <a href="customers.php" class="quick-action-btn">
                    <i class="fas fa-user-plus"></i> Add Customer
                </a>
                <a href="coupons.php" class="quick-action-btn">
                    <i class="fas fa-ticket-alt"></i> Create Coupon
                </a>
                <a href="reports.php" class="quick-action-btn">
                    <i class="fas fa-chart-bar"></i> View Reports
                </a>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card stat-today" data-aos="fade-up" data-aos-delay="0">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value" data-target="<?php echo $todayOrders; ?>" data-prefix="" data-suffix="">0</span>
                        <span class="stat-label">Today's Orders</span>
                    </div>
                </div>
                <div class="stat-card stat-revenue" data-aos="fade-up" data-aos-delay="100">
                    <div class="stat-icon">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value" data-target="<?php echo $todayRevenue; ?>" data-prefix="Rs. " data-suffix="" data-decimals="0">0</span>
                        <span class="stat-label">Today's Revenue</span>
                    </div>
                </div>
                <div class="stat-card stat-orders" data-aos="fade-up" data-aos-delay="200">
                    <div class="stat-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value" data-target="<?php echo $totalOrders; ?>" data-prefix="" data-suffix="">0</span>
                        <span class="stat-label">Total Orders</span>
                    </div>
                </div>
                <div class="stat-card stat-pending" data-aos="fade-up" data-aos-delay="300">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value" data-target="<?php echo $pendingOrders; ?>" data-prefix="" data-suffix="">0</span>
                        <span class="stat-label">Pending Orders</span>
                    </div>
                </div>
                <div class="stat-card stat-customers" data-aos="fade-up" data-aos-delay="400">
                    <div class="stat-icon">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value" data-target="<?php echo $newCustomersToday; ?>" data-prefix="" data-suffix="">0</span>
                        <span class="stat-label">New Customers Today</span>
                    </div>
                </div>
                <div class="stat-card stat-total" data-aos="fade-up" data-aos-delay="500">
                    <div class="stat-icon">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value" data-target="<?php echo $totalRevenue; ?>" data-prefix="Rs. " data-suffix="" data-decimals="0">0</span>
                        <span class="stat-label">Total Revenue</span>
                    </div>
                </div>
                <div class="stat-card stat-week" data-aos="fade-up" data-aos-delay="600">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-week"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value" data-target="<?php echo $thisWeekOrders; ?>" data-prefix="" data-suffix="">0</span>
                        <span class="stat-label">This Week Orders</span>
                    </div>
                </div>
                <div class="stat-card stat-products" data-aos="fade-up" data-aos-delay="700">
                    <div class="stat-icon">
                        <i class="fas fa-boxes"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value" data-target="<?php echo $totalProducts; ?>" data-prefix="" data-suffix="">0</span>
                        <span class="stat-label">Total Products</span>
                    </div>
                </div>
                <div class="stat-card stat-reviews" data-aos="fade-up" data-aos-delay="800">
                    <div class="stat-icon">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value" data-target="<?php echo $totalReviews; ?>" data-prefix="" data-suffix="">0</span>
                        <span class="stat-label">Total Reviews</span>
                        <?php if ($pendingReviews > 0): ?>
                        <small style="color: #f57c00;"><?php echo $pendingReviews; ?> pending</small>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="stat-card stat-specs" data-aos="fade-up" data-aos-delay="900">
                    <div class="stat-icon">
                        <i class="fas fa-list-check"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value" data-target="<?php echo $totalSpecs; ?>" data-prefix="" data-suffix="">0</span>
                        <span class="stat-label">Specifications</span>
                    </div>
                </div>
                <div class="stat-card stat-coupons" data-aos="fade-up" data-aos-delay="1000">
                    <div class="stat-icon">
                        <i class="fas fa-ticket-alt"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-value" data-target="<?php echo $activeCoupons; ?>" data-prefix="" data-suffix="">0</span>
                        <span class="stat-label">Active Coupons</span>
                    </div>
                </div>
            </div>
            
            <!-- Charts Row -->
            <div class="row">
                <div class="col-lg-8">
                    <div class="admin-card">
                        <h3>Sales Overview</h3>
                        <canvas id="salesChart" height="100"></canvas>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="admin-card">
                        <h3>Order Status</h3>
                        <canvas id="orderStatusChart" height="150"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Recent Orders -->
            <div class="admin-card">
                <div class="card-header">
                    <h3>Recent Orders</h3>
                    <a href="orders.php" class="btn btn-sm btn-primary">View All</a>
                </div>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Total</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentOrders as $order): ?>
                            <tr>
                                <td><?php echo $order['order_number']; ?></td>
                                <td><?php echo $order['first_name'] . ' ' . $order['last_name']; ?></td>
                                <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $order['status']; ?>">
                                        <?php echo ucfirst($order['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo formatPrice($order['total_amount']); ?></td>
                                <td>
                                    <a href="order-details.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline">View</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Two Column Layout: Payments & Low Stock -->
            <div class="row">
                <div class="col-lg-8">
                    <!-- Recent Payments -->
                    <div class="admin-card">
                        <div class="card-header">
                            <h3>Recent Payments</h3>
                            <a href="transactions.php" class="btn btn-sm btn-primary">View All</a>
                        </div>
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Order</th>
                                        <th>Customer</th>
                                        <th>Method</th>
                                        <th>Status</th>
                                        <th>Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentPayments as $payment): ?>
                                    <tr>
                                        <td><?php echo $payment['order_number'] ?? 'N/A'; ?></td>
                                        <td><?php echo ($payment['first_name'] ?? '') . ' ' . ($payment['last_name'] ?? ''); ?></td>
                                        <td><?php echo ucfirst(str_replace('_', ' ', $payment['payment_method'] ?? 'N/A')); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo strtolower($payment['status'] ?? 'pending'); ?>">
                                                <?php echo ucfirst($payment['status'] ?? 'Pending'); ?>
                                            </span>
                                        </td>
                                        <td><?php echo formatPrice($payment['amount'] ?? 0); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <!-- Low Stock Alerts -->
                    <div class="admin-card">
                        <div class="card-header">
                            <h3>Low Stock Alerts</h3>
                            <a href="products.php" class="btn btn-sm btn-outline">Manage</a>
                        </div>
                        <?php if ($lowStockCount > 0): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong><?php echo $lowStockCount; ?></strong> products are low in stock!
                        </div>
                        <div class="table-responsive">
                            <table class="admin-table table-sm">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Stock</th>
                                        <th>SKU</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($lowStockProducts as $product): ?>
                                    <tr class="<?php echo $product['quantity'] <= 2 ? 'text-danger' : ''; ?>">
                                        <td><?php echo $product['name']; ?></td>
                                        <td><strong><?php echo $product['quantity']; ?></strong></td>
                                        <td><small><?php echo $product['sku']; ?></small></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            All products have sufficient stock!
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Top Products & Activity Row -->
            <div class="row">
                <div class="col-lg-8">
                    <!-- Top Selling Products -->
                    <div class="admin-card">
                        <div class="card-header">
                            <h3><i class="fas fa-trophy"></i> Top Selling Products (30 Days)</h3>
                            <a href="products.php" class="btn btn-sm btn-outline">View All</a>
                        </div>
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Sales</th>
                                        <th>Quantity</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($topProducts)): ?>
                                        <?php foreach ($topProducts as $product): ?>
                                        <tr>
                                            <td>
                                                <div style="display: flex; align-items: center; gap: 10px;">
                                                    <?php if ($product['featured_image']): ?>
                                                        <img src="<?php echo getProductImageUrl($product['featured_image']); ?>" alt="" style="width: 40px; height: 40px; object-fit: cover; border-radius: 4px;">
                                                    <?php else: ?>
                                                        <div style="width: 40px; height: 40px; background: #f0f0f0; border-radius: 4px; display: flex; align-items: center; justify-content: center;">
                                                            <i class="fas fa-image" style="color: #999;"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <span><?php echo htmlspecialchars($product['name']); ?></span>
                                                </div>
                                            </td>
                                            <td><?php echo $product['sales_count']; ?> orders</td>
                                            <td><?php echo $product['total_quantity']; ?> items</td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="3" class="text-center">No sales data available</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <!-- Activity Log -->
                    <div class="admin-card">
                        <div class="card-header">
                            <h3><i class="fas fa-bolt"></i> Recent Activity</h3>
                        </div>
                        <div style="padding: 15px;">
                            <?php if (!empty($activityLog)): ?>
                                <?php foreach ($activityLog as $activity): ?>
                                <div style="display: flex; align-items: flex-start; gap: 12px; padding: 12px 0; border-bottom: 1px solid #f0f0f0;">
                                    <div style="width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;
                                                background: <?php echo $activity['type'] === 'order' ? '#e3f2fd' : ($activity['type'] === 'review' ? '#fff3e0' : '#e8f5e9'); ?>;
                                                color: <?php echo $activity['type'] === 'order' ? '#1976d2' : ($activity['type'] === 'review' ? '#f57c00' : '#2e7d32'); ?>;">
                                        <i class="fas fa-<?php echo $activity['type'] === 'order' ? 'shopping-bag' : ($activity['type'] === 'review' ? 'star' : 'user'); ?>"></i>
                                    </div>
                                    <div style="flex: 1;">
                                        <p style="margin: 0; font-size: 13px; color: #333;"><?php echo htmlspecialchars($activity['description']); ?></p>
                                        <small style="color: #666;">by <?php echo htmlspecialchars($activity['user_name'] ?? 'Unknown'); ?> - <?php echo timeAgo($activity['created_at']); ?></small>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-center text-muted">No recent activity</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Reviews -->
            <div class="admin-card">
                <div class="card-header">
                    <h3>Recent Reviews</h3>
                    <a href="reviews.php" class="btn btn-sm btn-primary">View All</a>
                </div>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Product</th>
                                <th>Rating</th>
                                <th>Comment</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($recentReviews)): ?>
                                <?php foreach ($recentReviews as $review): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars(($review['first_name'] ?? '') . ' ' . ($review['last_name'] ?? '')); ?></td>
                                    <td><?php echo htmlspecialchars($review['product_name'] ?? 'N/A'); ?></td>
                                    <td>
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star" style="color: <?php echo $i <= $review['rating'] ? '#ffc107' : '#ddd'; ?>; font-size: 12px;"></i>
                                        <?php endfor; ?>
                                    </td>
                                    <td><?php echo substr(htmlspecialchars($review['comment'] ?? ''), 0, 30); ?>...</td>
                                    <td>
                                        <span class="badge badge-<?php echo $review['is_approved'] ? 'approved' : 'pending'; ?>">
                                            <?php echo $review['is_approved'] ? 'Approved' : 'Pending'; ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center">No reviews yet</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Sales Chart
const salesCtx = document.getElementById('salesChart').getContext('2d');
const salesChart = new Chart(salesCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_map(function($d) { return date('M Y', strtotime($d['month'])); }, $salesData)); ?>,
        datasets: [{
            label: 'Revenue',
            data: <?php echo json_encode(array_map(function($d) { return $d['revenue']; }, $salesData)); ?>,
            borderColor: '#C9A962',
            backgroundColor: 'rgba(201, 169, 98, 0.1)',
            fill: true,
            tension: 0.4
        }, {
            label: 'Orders',
            data: <?php echo json_encode(array_map(function($d) { return $d['orders']; }, $salesData)); ?>,
            borderColor: '#000000',
            backgroundColor: 'transparent',
            borderDash: [5, 5],
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        },
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});

// Order Status Chart
const statusCtx = document.getElementById('orderStatusChart').getContext('2d');
const statusChart = new Chart(statusCtx, {
    type: 'doughnut',
    data: {
        labels: ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'],
        datasets: [{
            data: [
                <?php 
                $db->query("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'");
                echo $db->single()['count'];
                ?>,
                <?php 
                $db->query("SELECT COUNT(*) as count FROM orders WHERE status = 'processing'");
                echo $db->single()['count'];
                ?>,
                <?php 
                $db->query("SELECT COUNT(*) as count FROM orders WHERE status = 'shipped'");
                echo $db->single()['count'];
                ?>,
                <?php 
                $db->query("SELECT COUNT(*) as count FROM orders WHERE status = 'delivered'");
                echo $db->single()['count'];
                ?>,
                <?php 
                $db->query("SELECT COUNT(*) as count FROM orders WHERE status = 'cancelled'");
                echo $db->single()['count'];
                ?>
            ],
            backgroundColor: ['#ffc107', '#17a2b8', '#007bff', '#28a745', '#dc3545']
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

// ==========================================
// STAT CARDS COUNTING ANIMATION
// Improved with visual effects and staggered timing
// ==========================================
document.addEventListener('DOMContentLoaded', function() {
    const statCards = document.querySelectorAll('.stat-card');
    
    // Add glow effect class
    const style = document.createElement('style');
    style.textContent = `
        .stat-value.counting {
            color: var(--admin-gold) !important;
            text-shadow: 0 0 10px rgba(201, 162, 39, 0.5);
            transition: all 0.3s ease;
        }
        .stat-value.finished {
            color: var(--admin-text) !important;
            text-shadow: none;
            transition: all 0.3s ease;
        }
        .stat-card.animating {
            transform: translateY(-4px) scale(1.02);
            box-shadow: 0 12px 35px rgba(139, 30, 63, 0.2);
            transition: all 0.3s ease;
        }
    `;
    document.head.appendChild(style);
    
    // Animate each card with staggered delay
    statCards.forEach(function(card, index) {
        const valueElement = card.querySelector('.stat-value');
        if (!valueElement) return;
        
        // Get data attributes
        const targetValue = parseFloat(valueElement.getAttribute('data-target')) || 0;
        const prefix = valueElement.getAttribute('data-prefix') || '';
        const suffix = valueElement.getAttribute('data-suffix') || '';
        const decimals = parseInt(valueElement.getAttribute('data-decimals')) || 0;
        
        if (targetValue <= 0) {
            valueElement.textContent = prefix + '0' + suffix;
            return;
        }
        
        // Staggered start delay based on card index
        const startDelay = index * 150;
        
        setTimeout(function() {
            // Add visual effects
            valueElement.classList.add('counting');
            card.classList.add('animating');
            
            const duration = Math.min(2500, 1500 + (Math.log10(targetValue + 1) * 500));
            const frameDuration = 1000 / 60;
            const totalFrames = Math.ceil(duration / frameDuration);
            
            // Easing function - easeOutExpo for dramatic effect
            const easeOutExpo = function(t) {
                return t === 1 ? 1 : 1 - Math.pow(2, -10 * t);
            };
            
            let frame = 0;
            let lastValue = 0;
            
            const counter = setInterval(function() {
                frame++;
                const progress = easeOutExpo(frame / totalFrames);
                const currentValue = targetValue * progress;
                
                // Only update if value changed (reduce DOM updates)
                const displayValue = decimals > 0 
                    ? currentValue.toFixed(decimals) 
                    : Math.round(currentValue).toLocaleString('en-PK');
                
                if (displayValue !== lastValue) {
                    valueElement.textContent = prefix + displayValue + suffix;
                    lastValue = displayValue;
                }
                
                if (frame >= totalFrames) {
                    clearInterval(counter);
                    
                    // Final exact value
                    const finalValue = decimals > 0 
                        ? targetValue.toFixed(decimals) 
                        : Math.round(targetValue).toLocaleString('en-PK');
                    valueElement.textContent = prefix + finalValue + suffix;
                    
                    // Remove effects with delay for visual impact
                    setTimeout(function() {
                        valueElement.classList.remove('counting');
                        valueElement.classList.add('finished');
                        card.classList.remove('animating');
                    }, 200);
                }
            }, frameDuration);
            
        }, startDelay);
    });
});
</script>

<?php include 'includes/footer.php'; ?>
