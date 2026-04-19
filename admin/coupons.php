<?php
/**
 * LUXEHOME - Admin Coupons Management
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/coupons.php';
    redirect('../login.php');
}

$pageTitle = 'Coupons';

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $db->query("DELETE FROM coupons WHERE id = ?");
    $db->execute([$id]);
    $_SESSION['success'] = 'Coupon deleted successfully';
    redirect('coupons.php');
}

// Get all coupons
$db->query("SELECT * FROM coupons ORDER BY created_at DESC");
$coupons = $db->resultSet();

include 'includes/header.php';
?>

<div class="admin-wrapper">
    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="admin-main">
        <!-- Header -->
        <header class="admin-header">
            <h1>Coupons Management</h1>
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
                <div class="card-header">
                    <h3>All Coupons</h3>
                    <a href="coupon-add.php" class="btn btn-primary">+ Add Coupon</a>
                </div>

                <!-- Coupons Table -->
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Code</th>
                                <th>Type</th>
                                <th>Value</th>
                                <th>Min Amount</th>
                                <th>Used</th>
                                <th>Expires</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($coupons)): ?>
                                <?php foreach ($coupons as $coupon): ?>
                                <tr>
                                    <td><?php echo $coupon['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($coupon['code']); ?></strong></td>
                                    <td><?php echo ucfirst($coupon['type']); ?></td>
                                    <td>
                                        <?php 
                                        if ($coupon['type'] === 'percentage') {
                                            echo $coupon['value'] . '%';
                                        } else {
                                            echo 'Rs. ' . number_format($coupon['value'], 2);
                                        }
                                        ?>
                                    </td>
                                    <td>Rs. <?php echo number_format($coupon['min_purchase'], 2); ?></td>
                                    <td><?php echo $coupon['usage_count']; ?> / <?php echo $coupon['usage_limit'] ?? '∞'; ?></td>
                                    <td><?php echo date('M d, Y', strtotime($coupon['end_date'])); ?></td>
                                    <td>
                                        <span class="badge <?php echo strtotime($coupon['end_date']) > time() ? 'badge-success' : 'badge-danger'; ?>">
                                            <?php echo strtotime($coupon['end_date']) > time() ? 'Active' : 'Expired'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="coupon-edit.php?id=<?php echo $coupon['id']; ?>" class="btn btn-sm btn-info">Edit</a>
                                        <a href="coupons.php?delete=<?php echo $coupon['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="text-center">No coupons found</td>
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
