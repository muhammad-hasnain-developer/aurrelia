<?php
/**
 * LUXEHOME - Admin Customers Management
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/customers.php';
    redirect('../login.php');
}

$pageTitle = 'Customers';

// Get filters
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$query = "SELECT * FROM users WHERE role = 'customer'";
$params = [];

if ($search) {
    $query .= " AND (email LIKE ? OR first_name LIKE ? OR last_name LIKE ?)";
    $search_term = "%$search%";
    $params = [$search_term, $search_term, $search_term];
}

$query .= " ORDER BY created_at DESC";

if ($search) {
    $db->query($query);
    $db->bind(1, $params[0]);
    $db->bind(2, $params[1]);
    $db->bind(3, $params[2]);
    $customers = $db->resultSet();
} else {
    $db->query($query);
    $customers = $db->resultSet();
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
            <h1>Customers Management</h1>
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
            <div class="content-card">
                <!-- Filters -->
                <div class="filter-section">
                    <form method="GET" class="filter-form">
                        <input type="text" name="search" placeholder="Search by Email, Name..." value="<?php echo htmlspecialchars($search); ?>" class="form-control">
                        <button type="submit" class="btn btn-primary">Search</button>
                    </form>
                </div>

                <!-- Customers Table -->
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Orders</th>
                                <th>Joined</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($customers)): ?>
                                <?php foreach ($customers as $customer): ?>
                                <tr>
                                    <td><?php echo $customer['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($customer['email']); ?></td>
                                    <td><?php echo htmlspecialchars($customer['phone'] ?? 'N/A'); ?></td>
                                    <td>
                                        <?php
                                        $db->query("SELECT COUNT(*) as total FROM orders WHERE user_id = ?");
                                        $db->bind(1, $customer['id']);
                                        $orderData = $db->single();
                                        $orders = $orderData ? $orderData['total'] : 0;
                                        echo $orders;
                                        ?>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($customer['created_at'])); ?></td>
                                    <td>
                                        <a href="customer-view.php?id=<?php echo $customer['id']; ?>" class="btn btn-sm btn-info">View</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center">No customers found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
