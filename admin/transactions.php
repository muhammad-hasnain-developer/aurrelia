<?php
/**
 * Transactions Management & Reports
 * View, filter, print all payment transactions
 */

require_once __DIR__ . '/../includes/config.php';

// Admin authentication check
if (!isAdmin()) {
    redirect('login.php');
}

$pageTitle = 'Transactions';

// Filters
$method_id = isset($_GET['method']) ? intval($_GET['method']) : 0;
$status = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$date_from = isset($_GET['date_from']) ? sanitize($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? sanitize($_GET['date_to']) : '';
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$transaction_type = isset($_GET['type']) ? sanitize($_GET['type']) : '';

// Pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 50;
$offset = ($page - 1) * $per_page;

// Build query
$where_clauses = [];
$params = [];

if ($method_id > 0) {
    $where_clauses[] = "t.payment_method_id = ?";
    $params[] = $method_id;
}
if ($status) {
    $where_clauses[] = "t.status = ?";
    $params[] = $status;
}
if ($date_from) {
    $where_clauses[] = "DATE(t.created_at) >= ?";
    $params[] = $date_from;
}
if ($date_to) {
    $where_clauses[] = "DATE(t.created_at) <= ?";
    $params[] = $date_to;
}
if ($transaction_type) {
    $where_clauses[] = "t.transaction_type = ?";
    $params[] = $transaction_type;
}
if ($search) {
    $where_clauses[] = "(t.transaction_id LIKE ? OR t.customer_email LIKE ? OR t.customer_name LIKE ? OR o.order_number LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

$where_sql = $where_clauses ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

// Get transactions with error handling
$transactions = [];
$total_count = 0;
$summary = ['total_transactions' => 0, 'total_revenue' => 0, 'total_refunded' => 0, 'pending_count' => 0, 'failed_count' => 0];

try {
    $sql = "SELECT t.*, 
            p.name as payment_method_name, p.code as payment_method_code, p.icon,
            o.order_number, o.total_amount as order_total,
            u.first_name, u.last_name, u.email as user_email
            FROM transactions t
            LEFT JOIN payment_methods p ON t.payment_method_id = p.id
            LEFT JOIN orders o ON t.order_id = o.id
            LEFT JOIN users u ON t.user_id = u.id
            $where_sql
            ORDER BY t.created_at DESC
            LIMIT $offset, $per_page";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $transactions = $stmt->fetchAll();

    // Get total count
    $count_sql = "SELECT COUNT(*) as total FROM transactions t 
                  LEFT JOIN orders o ON t.order_id = o.id
                  $where_sql";
    $stmt = $pdo->prepare($count_sql);
    $stmt->execute($params);
    $total_count = $stmt->fetch()['total'];

} catch (PDOException $e) {
    // Table missing columns - show empty state
    $error_message = 'Transactions table needs update. Please run <a href="setup-payments.php">setup-payments.php</a>';
}
$total_pages = ceil($total_count / $per_page);

// Get summary stats with error handling
try {
    $summary_sql = "SELECT 
        COUNT(*) as total_transactions,
        SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as total_revenue,
        SUM(CASE WHEN status = 'refunded' THEN amount ELSE 0 END) as total_refunded,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_count
        FROM transactions t
        LEFT JOIN orders o ON t.order_id = o.id
        $where_sql";
    $stmt = $pdo->prepare($summary_sql);
    $stmt->execute($params);
    $summary = $stmt->fetch();
} catch (PDOException $e) {
    // Use default empty summary
}

// Get payment methods for filter
$stmt = $pdo->query("SELECT id, name FROM payment_methods WHERE is_active = 1 ORDER BY name");
$payment_methods = $stmt->fetchAll();

// Get transaction for print view
$print_transaction = null;
if (isset($_GET['print']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $pdo->prepare("SELECT t.*, 
        p.name as payment_method_name, p.code as payment_method_code,
        o.order_number, o.total as order_total, o.shipping_address, o.billing_address,
        o.created_at as order_date,
        u.first_name, u.last_name, u.email as user_email, u.phone
        FROM transactions t
        LEFT JOIN payment_methods p ON t.payment_method_id = p.id
        LEFT JOIN orders o ON t.order_id = o.id
        LEFT JOIN users u ON t.user_id = u.id
        WHERE t.id = ?");
    $stmt->execute([$id]);
    $print_transaction = $stmt->fetch();
}

include 'includes/header.php';
?>

<?php if ($print_transaction): ?>
<!-- Print View -->
<div class="print-container">
    <div class="print-header">
        <h1><i class="fas fa-receipt"></i> Transaction Receipt</h1>
        <p><?php echo SITE_NAME; ?></p>
    </div>
    
    <div class="print-details">
        <div class="print-row">
            <div class="print-col">
                <strong>Transaction ID:</strong><br>
                #<?php echo $print_transaction['id']; ?>
            </div>
            <div class="print-col text-right">
                <strong>Transaction Date:</strong><br>
                <?php echo date('F d, Y H:i A', strtotime($print_transaction['created_at'])); ?>
            </div>
        </div>
        
        <div class="print-row">
            <div class="print-col">
                <strong>Order Number:</strong><br>
                #<?php echo $print_transaction['order_number']; ?>
            </div>
            <div class="print-col text-right">
                <strong>Payment Method:</strong><br>
                <i class="fas <?php echo $print_transaction['icon']; ?>"></i>
                <?php echo $print_transaction['payment_method_name']; ?>
            </div>
        </div>
        
        <hr>
        
        <div class="print-row">
            <div class="print-col">
                <strong>Customer:</strong><br>
                <?php echo $print_transaction['customer_name'] ?: $print_transaction['first_name'] . ' ' . $print_transaction['last_name']; ?><br>
                <?php echo $print_transaction['customer_email'] ?: $print_transaction['user_email']; ?><br>
                <?php echo $print_transaction['phone'] ? 'Phone: ' . $print_transaction['phone'] . '<br>' : ''; ?>
            </div>
        </div>
        
        <?php if ($print_transaction['billing_address']): ?>
        <div class="print-row">
            <div class="print-col">
                <strong>Billing Address:</strong><br>
                <?php echo nl2br($print_transaction['billing_address']); ?>
            </div>
        </div>
        <?php endif; ?>
        
        <hr>
        
        <div class="print-row print-total">
            <div class="print-col">
                <strong>Status:</strong>
                <span class="status-badge status-<?php echo $print_transaction['status']; ?>">
                    <?php echo ucfirst($print_transaction['status']); ?>
                </span>
            </div>
            <div class="print-col text-right">
                <strong>Amount:</strong>
                <span class="print-amount"><?php echo formatPrice($print_transaction['amount']); ?></span>
            </div>
        </div>
        
        <?php if ($print_transaction['transaction_id']): ?>
        <div class="print-row">
            <div class="print-col">
                <strong>Gateway Transaction ID:</strong><br>
                <?php echo $print_transaction['transaction_id']; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <div class="print-footer">
        <p>Thank you for your business!</p>
        <p class="print-date">Printed on: <?php echo date('F d, Y H:i A'); ?></p>
    </div>
    
    <div class="print-actions">
        <button onclick="window.print()" class="btn btn-primary">
            <i class="fas fa-print"></i> Print Receipt
        </button>
        <a href="transactions.php<?php echo $method_id ? '?method='.$method_id : ''; ?>" class="btn btn-outline">
            <i class="fas fa-arrow-left"></i> Back to Transactions
        </a>
    </div>
</div>

<style>
@media print {
    .admin-sidebar, .admin-header, .print-actions { display: none !important; }
    .admin-content { margin: 0; padding: 0; }
    .print-container { max-width: 100%; }
}
.print-container { max-width: 800px; margin: 0 auto; background: #fff; padding: 40px; }
.print-header { text-align: center; margin-bottom: 30px; }
.print-header h1 { font-size: 24px; margin-bottom: 5px; }
.print-row { display: flex; justify-content: space-between; margin-bottom: 20px; }
.print-col { flex: 1; }
.text-right { text-align: right; }
.print-total { font-size: 18px; margin-top: 20px; padding-top: 20px; border-top: 2px solid #000; }
.print-amount { font-size: 24px; font-weight: bold; color: var(--color-gold); }
.print-footer { text-align: center; margin-top: 40px; padding-top: 20px; border-top: 1px solid #ddd; }
.print-actions { margin-top: 30px; text-align: center; }
.print-actions .btn { margin: 0 10px; }
.status-badge { padding: 4px 12px; border-radius: 4px; font-size: 12px; text-transform: uppercase; }
.status-completed { background: #28a745; color: white; }
.status-pending { background: #ffc107; color: black; }
.status-failed { background: #dc3545; color: white; }
.status-refunded { background: #6c757d; color: white; }
</style>

<?php else: ?>
<!-- Main Transactions List -->
<div class="admin-wrapper">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="admin-main">
        <div class="admin-header">
            <h1 class="admin-title">
                <i class="fas fa-exchange-alt"></i> Transactions
            </h1>
            <div class="admin-actions">
                <a href="payment-methods.php" class="btn btn-outline">
                    <i class="fas fa-credit-card"></i> Payment Methods
                </a>
                <a href="?export=1<?php echo http_build_query($_GET); ?>" class="btn btn-success">
                    <i class="fas fa-download"></i> Export
                </a>
            </div>
        </div>
        
        <!-- Summary Cards -->
        <div class="dashboard-stats">
            <div class="stat-card">
                <div class="stat-icon" style="background: var(--color-gold);">
                    <i class="fas fa-exchange-alt"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo number_format($summary['total_transactions'] ?? 0); ?></span>
                    <span class="stat-label">Total Transactions</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: #28a745;">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo formatPrice($summary['total_revenue'] ?? 0); ?></span>
                    <span class="stat-label">Total Revenue</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: #ffc107;">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo number_format($summary['pending_count'] ?? 0); ?></span>
                    <span class="stat-label">Pending</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: #dc3545;">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo number_format($summary['failed_count'] ?? 0); ?></span>
                    <span class="stat-label">Failed</span>
                </div>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="admin-card">
            <form method="GET" class="admin-form">
                <div class="form-row">
                    <div class="form-group col-md-2">
                        <label>Payment Method</label>
                        <select name="method" class="form-control">
                            <option value="">All Methods</option>
                            <?php foreach ($payment_methods as $pm): ?>
                            <option value="<?php echo $pm['id']; ?>" <?php echo $method_id == $pm['id'] ? 'selected' : ''; ?>>
                                <?php echo $pm['name']; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-2">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="">All Status</option>
                            <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="failed" <?php echo $status === 'failed' ? 'selected' : ''; ?>>Failed</option>
                            <option value="refunded" <?php echo $status === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                        </select>
                    </div>
                    <div class="form-group col-md-2">
                        <label>Date From</label>
                        <input type="date" name="date_from" class="form-control" value="<?php echo $date_from; ?>">
                    </div>
                    <div class="form-group col-md-2">
                        <label>Date To</label>
                        <input type="date" name="date_to" class="form-control" value="<?php echo $date_to; ?>">
                    </div>
                    <div class="form-group col-md-3">
                        <label>Search</label>
                        <input type="text" name="search" class="form-control" value="<?php echo $search; ?>" placeholder="Transaction ID, Email, Order #">
                    </div>
                    <div class="form-group col-md-1">
                        <label>&nbsp;</label>
                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="fas fa-filter"></i>
                        </button>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Transactions Table -->
        <div class="admin-card">
            <div class="admin-table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Date</th>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Method</th>
                            <th>Type</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th width="120">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $t): ?>
                        <tr class="status-row-<?php echo $t['status']; ?>">
                            <td>#<?php echo $t['id']; ?></td>
                            <td><?php echo date('M d, Y H:i', strtotime($t['created_at'])); ?></td>
                            <td>
                                <a href="order-view.php?id=<?php echo $t['order_id']; ?>">
                                    #<?php echo $t['order_number']; ?>
                                </a>
                            </td>
                            <td>
                                <?php echo $t['customer_name'] ?: $t['first_name'] . ' ' . $t['last_name']; ?><br>
                                <small><?php echo $t['customer_email'] ?: $t['user_email']; ?></small>
                            </td>
                            <td>
                                <i class="fas <?php echo $t['icon']; ?>"></i>
                                <?php echo $t['payment_method_name']; ?>
                            </td>
                            <td>
                                <span class="badge badge-<?php echo $t['transaction_type']; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $t['transaction_type'])); ?>
                                </span>
                            </td>
                            <td><strong><?php echo formatPrice($t['amount']); ?></strong></td>
                            <td>
                                <span class="badge badge-<?php echo $t['status']; ?>">
                                    <?php echo ucfirst($t['status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="?print=1&id=<?php echo $t['id']; ?>" class="btn btn-sm btn-info" title="Print Receipt">
                                    <i class="fas fa-print"></i>
                                </a>
                                <a href="transaction-view.php?id=<?php echo $t['id']; ?>" class="btn btn-sm btn-primary" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=<?php echo $i; ?>&<?php echo http_build_query(array_diff_key($_GET, array_flip(['page']))); ?>" 
                       class="page-link <?php echo $page == $i ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.badge-payment { background: #17a2b8; color: white; }
.badge-refund { background: #ffc107; color: black; }
.badge-partial_refund { background: #6c757d; color: white; }
.badge-completed { background: #28a745; color: white; }
.badge-pending { background: #ffc107; color: black; }
.badge-failed { background: #dc3545; color: white; }
.badge-refunded { background: #6c757d; color: white; }
.badge-cancelled { background: #dc3545; color: white; }
.status-row-completed { background: #d4edda; }
.status-row-failed { background: #f8d7da; }
.status-row-refunded { background: #e2e3e5; }
.pagination { margin-top: 20px; text-align: center; }
.pagination .page-link { display: inline-block; padding: 8px 12px; margin: 0 4px; border: 1px solid #ddd; border-radius: 4px; text-decoration: none; }
.pagination .page-link.active { background: var(--color-gold); color: var(--color-black); border-color: var(--color-gold); }
</style>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
