<?php
/**
 * LUXEHOME - Admin Orders Management
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/orders.php';
    redirect('../login.php');
}

$pageTitle = 'Orders';

// Get filters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$payment_filter = isset($_GET['payment_status']) ? $_GET['payment_status'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build query
$query = "SELECT o.*, u.first_name, u.last_name, u.email FROM orders o LEFT JOIN users u ON o.user_id = u.id WHERE 1=1";
$params = [];

if ($status_filter) {
    $query .= " AND o.status = ?";
    $params[] = $status_filter;
}

if ($payment_filter) {
    $query .= " AND o.payment_status = ?";
    $params[] = $payment_filter;
}

if ($search) {
    $query .= " AND (o.id LIKE ? OR u.email LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
}

if ($date_from) {
    $query .= " AND DATE(o.created_at) >= ?";
    $params[] = $date_from;
}

if ($date_to) {
    $query .= " AND DATE(o.created_at) <= ?";
    $params[] = $date_to;
}

$query .= " ORDER BY o.created_at DESC";

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Get total count for pagination
$countQuery = str_replace("o.*, u.first_name, u.last_name, u.email", "COUNT(*) as total", $query);
$countQuery = preg_replace('/ORDER BY.*$/', '', $countQuery);
$db->query($countQuery);
if (!empty($params)) {
    $idx = 1;
    foreach ($params as $param) {
        $db->bind($idx, $param);
        $idx++;
    }
}
$totalResult = $db->single();
$totalOrders = $totalResult['total'];
$totalPages = ceil($totalOrders / $perPage);

// Add limit to main query
$query .= " LIMIT $perPage OFFSET $offset";

$db->query($query);
if (!empty($params)) {
    $idx = 1;
    foreach ($params as $param) {
        $db->bind($idx, $param);
        $idx++;
    }
}
$orders = $db->resultSet();

// Get order statistics
$db->query("SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
    SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_orders,
    SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END) as paid_orders,
    SUM(total_amount) as total_revenue
    FROM orders");
$orderStats = $db->single();

include 'includes/header.php';
?>

<div class="admin-wrapper">
    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="admin-main">
        <!-- Header -->
        <header class="admin-header">
            <h1>Orders Management</h1>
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
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-shopping-bag"></i></div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo number_format($orderStats['total_orders']); ?></div>
                        <div class="stat-label">Total Orders</div>
                    </div>
                </div>
                <div class="stat-card warning">
                    <div class="stat-icon"><i class="fas fa-clock"></i></div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo number_format($orderStats['pending_orders']); ?></div>
                        <div class="stat-label">Pending Orders</div>
                    </div>
                </div>
                <div class="stat-card success">
                    <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo number_format($orderStats['delivered_orders']); ?></div>
                        <div class="stat-label">Delivered Orders</div>
                    </div>
                </div>
                <div class="stat-card info">
                    <div class="stat-icon"><i class="fas fa-credit-card"></i></div>
                    <div class="stat-info">
                        <div class="stat-value"><?php echo number_format($orderStats['paid_orders']); ?></div>
                        <div class="stat-label">Paid Orders</div>
                    </div>
                </div>
                <div class="stat-card primary">
                    <div class="stat-icon"><i class="fas fa-rupee-sign"></i></div>
                    <div class="stat-info">
                        <div class="stat-value">Rs. <?php echo number_format($orderStats['total_revenue'], 0); ?></div>
                        <div class="stat-label">Total Revenue</div>
                    </div>
                </div>
            </div>
            
            <div class="content-card">
                <!-- Filters -->
                <div class="content-card filter-card">
                    <div class="filter-header">
                        <h3><i class="fas fa-filter"></i> Filters</h3>
                        <span class="badge badge-info"><?php echo count($orders); ?> orders</span>
                    </div>
                    <form method="GET" class="filter-form modern">
                        <div class="filter-group">
                            <label>Search</label>
                            <input type="text" name="search" placeholder="Order ID, Email, Name..." value="<?php echo htmlspecialchars($search); ?>" class="form-control">
                        </div>
                        <div class="filter-group">
                            <label>Order Status</label>
                            <select name="status" class="form-control">
                                <option value="">All Status</option>
                                <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>🟡 Pending</option>
                                <option value="processing" <?php echo $status_filter === 'processing' ? 'selected' : ''; ?>>🔵 Processing</option>
                                <option value="shipped" <?php echo $status_filter === 'shipped' ? 'selected' : ''; ?>>🟣 Shipped</option>
                                <option value="delivered" <?php echo $status_filter === 'delivered' ? 'selected' : ''; ?>>🟢 Delivered</option>
                                <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>🔴 Cancelled</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label>Payment Status</label>
                            <select name="payment_status" class="form-control">
                                <option value="">All Payment</option>
                                <option value="pending" <?php echo isset($_GET['payment_status']) && $_GET['payment_status'] === 'pending' ? 'selected' : ''; ?>>⏳ Pending</option>
                                <option value="paid" <?php echo isset($_GET['payment_status']) && $_GET['payment_status'] === 'paid' ? 'selected' : ''; ?>>✅ Paid</option>
                                <option value="failed" <?php echo isset($_GET['payment_status']) && $_GET['payment_status'] === 'failed' ? 'selected' : ''; ?>>❌ Failed</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label>Date From</label>
                            <input type="date" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>" class="form-control">
                        </div>
                        <div class="filter-group">
                            <label>Date To</label>
                            <input type="date" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>" class="form-control">
                        </div>
                        <div class="filter-actions">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Apply</button>
                            <a href="orders.php" class="btn btn-outline"><i class="fas fa-undo"></i> Reset</a>
                            <button type="button" onclick="exportOrders()" class="btn btn-success"><i class="fas fa-download"></i> Export CSV</button>
                        </div>
                    </form>
                </div>

                <!-- Bulk Actions -->
                <div class="content-card bulk-actions-card">
                    <div class="bulk-actions-row">
                        <label class="select-all-label">
                            <input type="checkbox" id="selectAll" onchange="toggleSelectAll()"> 
                            <span>Select All Orders</span>
                        </label>
                        <div class="bulk-action-controls">
                            <select id="bulkAction" class="form-control">
                                <option value="">Bulk Actions</option>
                                <option value="processing">Mark Processing</option>
                                <option value="shipped">Mark Shipped</option>
                                <option value="delivered">Mark Delivered</option>
                                <option value="cancelled">Mark Cancelled</option>
                                <option value="delete" class="text-danger">Delete Selected</option>
                            </select>
                            <button onclick="applyBulkAction()" class="btn btn-primary">
                                <i class="fas fa-check"></i> Apply
                            </button>
                        </div>
                        <span id="selectedCount" class="selected-badge">0 selected</span>
                    </div>
                </div>

                <!-- Orders Table -->
                <div class="table-responsive orders-table-container">
                    <style>
                        /* Modern Filter Styles */
                        .filter-card {
                            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                            color: white;
                            padding: 20px;
                            border-radius: 12px;
                            margin-bottom: 20px;
                        }
                        .filter-header {
                            display: flex;
                            justify-content: space-between;
                            align-items: center;
                            margin-bottom: 15px;
                        }
                        .filter-header h3 {
                            margin: 0;
                            font-size: 1.2em;
                        }
                        .filter-form.modern {
                            display: grid;
                            grid-template-columns: 2fr 1fr 1fr auto;
                            gap: 15px;
                            align-items: end;
                        }
                        .filter-group {
                            display: flex;
                            flex-direction: column;
                            gap: 5px;
                        }
                        .filter-group label {
                            font-size: 12px;
                            text-transform: uppercase;
                            letter-spacing: 0.5px;
                            opacity: 0.9;
                        }
                        .filter-group .form-control {
                            background: rgba(255,255,255,0.95);
                            border: none;
                            padding: 10px 15px;
                            border-radius: 8px;
                        }
                        .filter-actions {
                            display: flex;
                            gap: 8px;
                        }
                        .filter-actions .btn {
                            padding: 10px 20px;
                            border-radius: 8px;
                            font-weight: 500;
                        }
                        
                        /* Bulk Actions Styles */
                        .bulk-actions-card {
                            background: #f8f9fa;
                            padding: 15px 20px;
                            border-radius: 10px;
                            border-left: 4px solid #007bff;
                        }
                        .bulk-actions-row {
                            display: flex;
                            align-items: center;
                            gap: 20px;
                        }
                        .select-all-label {
                            display: flex;
                            align-items: center;
                            gap: 8px;
                            cursor: pointer;
                            font-weight: 500;
                            margin: 0;
                        }
                        .select-all-label input {
                            width: 18px;
                            height: 18px;
                            cursor: pointer;
                        }
                        .bulk-action-controls {
                            display: flex;
                            gap: 10px;
                            flex: 1;
                        }
                        .bulk-action-controls select {
                            width: 200px;
                        }
                        .selected-badge {
                            background: #007bff;
                            color: white;
                            padding: 5px 15px;
                            border-radius: 20px;
                            font-size: 13px;
                            font-weight: 500;
                        }
                        
                        /* Table Styles */
                        .orders-table-container {
                            background: white;
                            border-radius: 12px;
                            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
                            overflow: hidden;
                        }
                        .admin-table {
                            width: 100%;
                            border-collapse: separate;
                            border-spacing: 0;
                        }
                        .admin-table thead {
                            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                            color: white;
                        }
                        .admin-table th {
                            padding: 15px 12px;
                            text-align: left;
                            font-weight: 600;
                            font-size: 13px;
                            text-transform: uppercase;
                            letter-spacing: 0.5px;
                        }
                        .admin-table td {
                            padding: 15px 12px;
                            border-bottom: 1px solid #f0f0f0;
                            vertical-align: middle;
                        }
                        .admin-table tbody tr:hover {
                            background: #f8f9ff;
                        }
                        .admin-table tbody tr:last-child td {
                            border-bottom: none;
                        }
                        
                        /* Action Buttons */
                        .action-buttons {
                            display: flex;
                            gap: 5px;
                            flex-wrap: wrap;
                        }
                        .action-buttons .btn {
                            width: 34px;
                            height: 34px;
                            padding: 0;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            border-radius: 8px;
                            font-size: 13px;
                            transition: all 0.2s;
                        }
                        .action-buttons .btn:hover {
                            transform: translateY(-2px);
                            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
                        }
                        
                        /* Badges */
                        .badge {
                            padding: 6px 12px;
                            border-radius: 20px;
                            font-size: 12px;
                            font-weight: 600;
                            text-transform: uppercase;
                            letter-spacing: 0.5px;
                        }
                        .badge-pending { background: #ffc107; color: #000; }
                        .badge-processing { background: #17a2b8; color: #fff; }
                        .badge-shipped { background: #6f42c1; color: #fff; }
                        .badge-delivered { background: #28a745; color: #fff; }
                        .badge-cancelled { background: #dc3545; color: #fff; }
                        .badge-paid { background: #28a745; color: #fff; }
                        .badge-failed { background: #dc3545; color: #fff; }
                        .badge-info { background: #17a2b8; color: #fff; padding: 5px 12px; border-radius: 15px; }
                        
                        /* Modal Styles */
                        .modal {
                            animation: fadeIn 0.3s;
                        }
                        @keyframes fadeIn {
                            from { opacity: 0; }
                            to { opacity: 1; }
                        }
                        .modal-content {
                            animation: slideDown 0.3s;
                        }
                        @keyframes slideDown {
                            from { transform: translateY(-50px); opacity: 0; }
                            to { transform: translateY(0); opacity: 1; }
                        }
                        
                        @media (max-width: 768px) {
                            .filter-form.modern {
                                grid-template-columns: 1fr;
                            }
                            .bulk-actions-row {
                                flex-direction: column;
                                align-items: flex-start;
                            }
                        }
                    </style>
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th width="30"><input type="checkbox" id="selectAllHeader" onchange="toggleSelectAll()"></th>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Email</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Payment</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($orders)): ?>
                                <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td><input type="checkbox" class="order-checkbox" value="<?php echo $order['id']; ?>" onchange="updateSelectedCount()"></td>
                                    <td><strong><?php echo $order['id']; ?></strong></td>
                                    <td><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($order['email']); ?></td>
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
                                        <br><small class="text-muted"><?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?></small>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button type="button" class="btn btn-sm btn-secondary" onclick="quickView(<?php echo $order['id']; ?>)" title="Quick View"><i class="fas fa-eye"></i></button>
                                            <a href="order-view.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-info" title="Full View"><i class="fas fa-file-alt"></i></a>
                                            <a href="order-edit.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-primary" title="Edit"><i class="fas fa-edit"></i></a>
                                            <button type="button" class="btn btn-sm btn-success" onclick="updateStatus(<?php echo $order['id']; ?>)" title="Update Status"><i class="fas fa-sync-alt"></i></button>
                                            <button type="button" class="btn btn-sm btn-danger" onclick="deleteOrder(<?php echo $order['id']; ?>)" title="Delete"><i class="fas fa-trash"></i></button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="text-center">No orders found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    
                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                    <div class="pagination-wrapper" style="display: flex; justify-content: center; align-items: center; gap: 10px; margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee;">
                        <nav class="pagination" style="display: flex; gap: 5px;">
                            <?php if ($page > 1): ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" class="page-link" style="padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; text-decoration: none; color: #333;">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <?php if ($i == 1 || $i == $totalPages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" class="page-link <?php echo $i === $page ? 'active' : ''; ?>" 
                                   style="padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; text-decoration: none; color: #333; <?php echo $i === $page ? 'background: #007bff; color: #fff; border-color: #007bff;' : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                                <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                                <span style="padding: 8px 12px;">...</span>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <?php if ($page < $totalPages): ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" class="page-link" style="padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; text-decoration: none; color: #333;">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                            <?php endif; ?>
                        </nav>
                        <div class="pagination-info" style="color: #666; font-size: 14px;">
                            Showing <?php echo (($page - 1) * $perPage) + 1; ?> - <?php echo min($page * $perPage, $totalOrders); ?> of <?php echo $totalOrders; ?> orders
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<!-- Status Update Modal -->
<div id="statusModal" class="modal" style="display:none; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.5);">
    <div class="modal-content" style="background:#fff; margin:10% auto; padding:20px; width:400px; border-radius:8px;">
        <h3>Update Order Status</h3>
        <input type="hidden" id="statusOrderId">
        <div class="form-group">
            <label>Order Status</label>
            <select id="newStatus" class="form-control">
                <option value="pending">Pending</option>
                <option value="processing">Processing</option>
                <option value="shipped">Shipped</option>
                <option value="delivered">Delivered</option>
                <option value="cancelled">Cancelled</option>
            </select>
        </div>
        <div class="form-group">
            <label>Payment Status</label>
            <select id="newPaymentStatus" class="form-control">
                <option value="pending">Pending</option>
                <option value="paid">Paid</option>
                <option value="failed">Failed</option>
            </select>
        </div>
        <div class="form-group">
            <label>Notes (Optional)</label>
            <textarea id="statusNotes" class="form-control" rows="3"></textarea>
        </div>
        <div style="display:flex; gap:10px; margin-top:15px;">
            <button onclick="saveStatus()" class="btn btn-primary">Save</button>
            <button onclick="closeModal('statusModal')" class="btn btn-outline">Cancel</button>
        </div>
    </div>
</div>

<!-- Quick View Modal -->
<div id="quickViewModal" class="modal" style="display:none; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.5);">
    <div class="modal-content" style="background:#fff; margin:5% auto; padding:20px; width:600px; max-height:80vh; overflow-y:auto; border-radius:8px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
            <h3>Order Details</h3>
            <button onclick="closeModal('quickViewModal')" class="btn btn-sm btn-outline">×</button>
        </div>
        <div id="quickViewContent">Loading...</div>
    </div>
</div>

<script>
// Update Status
function updateStatus(orderId) {
    document.getElementById('statusOrderId').value = orderId;
    document.getElementById('statusModal').style.display = 'block';
}

// Save Status
function saveStatus() {
    const orderId = document.getElementById('statusOrderId').value;
    const status = document.getElementById('newStatus').value;
    const paymentStatus = document.getElementById('newPaymentStatus').value;
    const notes = document.getElementById('statusNotes').value;
    
    fetch('api/update-order-status.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({order_id: orderId, status: status, payment_status: paymentStatus, notes: notes})
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            alert('Status updated successfully!');
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(e => alert('Error: ' + e.message));
}

// Quick View
function quickView(orderId) {
    document.getElementById('quickViewModal').style.display = 'block';
    document.getElementById('quickViewContent').innerHTML = 'Loading...';
    
    fetch('api/get-order.php?id=' + orderId)
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const o = data.order;
            const items = data.items || [];
            
            let itemsHtml = '';
            if (items.length > 0) {
                itemsHtml = '<table style="width:100%; margin:10px 0; border-collapse:collapse;"><thead><tr style="background:#f5f5f5;"><th style="padding:8px; text-align:left;">Product</th><th style="padding:8px;">Qty</th><th style="padding:8px; text-align:right;">Price</th></tr></thead><tbody>';
                items.forEach(item => {
                    itemsHtml += `<tr style="border-bottom:1px solid #eee;"><td style="padding:8px;">${item.product_name}</td><td style="padding:8px; text-align:center;">${item.quantity}</td><td style="padding:8px; text-align:right;">Rs. ${parseFloat(item.price).toFixed(2)}</td></tr>`;
                });
                itemsHtml += '</tbody></table>';
            }
            
            document.getElementById('quickViewContent').innerHTML = `
                <div style="margin-bottom:15px;">
                    <p><strong>Order #:</strong> ${o.id}</p>
                    <p><strong>Customer:</strong> ${o.first_name} ${o.last_name}</p>
                    <p><strong>Email:</strong> ${o.email}</p>
                    <p><strong>Phone:</strong> ${o.phone || 'N/A'}</p>
                </div>
                <div style="background:#f9f9f9; padding:15px; border-radius:4px; margin-bottom:15px;">
                    <p><strong>Subtotal:</strong> Rs. ${parseFloat(o.subtotal).toFixed(2)}</p>
                    ${o.discount_amount > 0 ? `<p><strong>Discount:</strong> -Rs. ${parseFloat(o.discount_amount).toFixed(2)}</p>` : ''}
                    <p><strong>Shipping:</strong> Rs. ${parseFloat(o.shipping_amount).toFixed(2)}</p>
                    <p style="font-size:1.1em; color:#333;"><strong>Total:</strong> Rs. ${parseFloat(o.total_amount).toFixed(2)}</p>
                </div>
                <div style="margin-bottom:15px;">
                    <p><strong>Status:</strong> <span class="badge badge-${o.status}">${o.status}</span></p>
                    <p><strong>Payment:</strong> <span class="badge badge-${o.payment_status}">${o.payment_status}</span> (${o.payment_method})</p>
                    <p><strong>Date:</strong> ${o.created_at}</p>
                </div>
                ${itemsHtml}
                <div style="margin-top:15px;">
                    <a href="order-view.php?id=${o.id}" class="btn btn-primary">Full Details</a>
                    <button onclick="updateStatus(${o.id}); closeModal('quickViewModal');" class="btn btn-success">Update Status</button>
                </div>
            `;
        } else {
            document.getElementById('quickViewContent').innerHTML = '<p class="text-danger">Error loading order</p>';
        }
    })
    .catch(e => document.getElementById('quickViewContent').innerHTML = '<p class="text-danger">Error: ' + e.message + '</p>');
}

// Delete Order
function deleteOrder(orderId) {
    if (!confirm('Are you sure you want to delete order #' + orderId + '? This action cannot be undone.')) {
        return;
    }
    
    fetch('api/delete-order.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({order_id: orderId})
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            alert('Order deleted successfully!');
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(e => alert('Error: ' + e.message));
}

// Close Modal
function closeModal(id) {
    document.getElementById(id).style.display = 'none';
}

// Close on outside click
window.onclick = function(e) {
    if (e.target.classList.contains('modal')) {
        e.target.style.display = 'none';
    }
}

// Bulk Actions
function toggleSelectAll() {
    const checkboxes = document.querySelectorAll('.order-checkbox');
    const selectAll = document.getElementById('selectAll').checked || document.getElementById('selectAllHeader').checked;
    checkboxes.forEach(cb => cb.checked = selectAll);
    updateSelectedCount();
}

function updateSelectedCount() {
    const count = document.querySelectorAll('.order-checkbox:checked').length;
    document.getElementById('selectedCount').textContent = count + ' selected';
    document.getElementById('selectAll').checked = count > 0 && count === document.querySelectorAll('.order-checkbox').length;
    document.getElementById('selectAllHeader').checked = count > 0 && count === document.querySelectorAll('.order-checkbox').length;
}

function applyBulkAction() {
    const action = document.getElementById('bulkAction').value;
    const selected = Array.from(document.querySelectorAll('.order-checkbox:checked')).map(cb => cb.value);
    
    if (!action) {
        alert('Please select an action');
        return;
    }
    if (selected.length === 0) {
        alert('Please select at least one order');
        return;
    }
    
    if (action === 'delete') {
        if (!confirm('Delete ' + selected.length + ' orders? This cannot be undone.')) return;
    } else {
        if (!confirm('Update ' + selected.length + ' orders to ' + action + '?')) return;
    }
    
    fetch('api/bulk-action.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({action: action, order_ids: selected})
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            alert('Action completed successfully!');
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(e => alert('Error: ' + e.message));
}

// Export Orders
function exportOrders() {
    const rows = [['Order ID', 'Customer', 'Email', 'Amount', 'Status', 'Payment Status', 'Payment Method', 'Date']];
    document.querySelectorAll('.admin-table tbody tr').forEach(row => {
        if (row.querySelector('td[colspan]')) return;
        const cells = row.querySelectorAll('td');
        rows.push([
            cells[1]?.textContent?.trim() || '',
            cells[2]?.textContent?.trim() || '',
            cells[3]?.textContent?.trim() || '',
            cells[4]?.textContent?.trim() || '',
            cells[5]?.textContent?.trim() || '',
            cells[6]?.textContent?.trim() || '',
            '',
            cells[7]?.textContent?.trim() || ''
        ]);
    });
    
    let csv = rows.map(r => r.join(',')).join('\n');
    const blob = new Blob([csv], {type: 'text/csv'});
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'orders_' + new Date().toISOString().split('T')[0] + '.csv';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}
</script>
