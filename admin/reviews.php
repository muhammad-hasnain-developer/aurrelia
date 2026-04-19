<?php
/**
 * LUXEHOME - Admin Reviews Management
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/reviews.php';
    redirect('../login.php');
}

$pageTitle = 'Reviews';

// Handle approve/reject
if (isset($_GET['approve'])) {
    $id = $_GET['approve'];
    $db->query("UPDATE product_reviews SET is_approved = 1 WHERE id = ?");
    $db->bind(1, $id);
    $_SESSION['success'] = 'Review approved';
    redirect('reviews.php');
}

if (isset($_GET['reject'])) {
    $id = $_GET['reject'];
    $db->query("UPDATE product_reviews SET is_approved = 0 WHERE id = ?");
    $db->bind(1, $id);
    $_SESSION['success'] = 'Review rejected';
    redirect('reviews.php');
}

if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $db->query("DELETE FROM product_reviews WHERE id = ?");
    $db->bind(1, $id);
    $_SESSION['success'] = 'Review deleted';
    redirect('reviews.php');
}

// Get all reviews
$db->query("SELECT r.*, u.first_name, u.last_name, p.name as product_name FROM product_reviews r 
            LEFT JOIN users u ON r.user_id = u.id 
            LEFT JOIN products p ON r.product_id = p.id 
            ORDER BY r.created_at DESC");
$reviews = $db->resultSet();

include 'includes/header.php';
?>

<div class="admin-wrapper">
    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="admin-main">
        <!-- Header -->
        <header class="admin-header">
            <h1>Reviews Management</h1>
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
                <!-- Reviews Table -->
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Customer</th>
                                <th>Product</th>
                                <th>Rating</th>
                                <th>Comment</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($reviews)): ?>
                                <?php foreach ($reviews as $review): ?>
                                <tr>
                                    <td><?php echo $review['id']; ?></td>
                                    <td><?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($review['product_name']); ?></td>
                                    <td>
                                        <div class="rating">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="fas fa-star" style="color: <?php echo $i <= $review['rating'] ? '#ffc107' : '#ddd'; ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </td>
                                    <td><?php echo substr(htmlspecialchars($review['comment']), 0, 50); ?>...</td>
                                    <td>
                                        <span class="badge badge-<?php echo $review['is_approved'] ? 'approved' : 'pending'; ?>">
                                            <?php echo $review['is_approved'] ? 'Approved' : 'Pending'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($review['created_at'])); ?></td>
                                    <td>
                                        <?php if (!$review['is_approved']): ?>
                                            <a href="reviews.php?approve=<?php echo $review['id']; ?>" class="btn btn-sm btn-success">Approve</a>
                                        <?php endif; ?>
                                        <a href="reviews.php?delete=<?php echo $review['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center">No reviews found</td>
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
