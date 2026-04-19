<?php
/**
 * AURELIA - Product Reviews/Ratings Management
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/product-reviews.php';
    redirect('../login.php');
}

$pageTitle = 'Product Reviews & Ratings';
$currentPage = 'products';

// Get product ID (optional - if set, show only that product's reviews)
$productId = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;

// Handle Add/Edit Review
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_review'])) {
    $reviewId = intval($_POST['review_id'] ?? 0);
    $rating = intval($_POST['rating']);
    $title = sanitize($_POST['title']);
    $comment = sanitize($_POST['comment']);
    $isApproved = isset($_POST['is_approved']) ? 1 : 0;
    $adminReply = sanitize($_POST['admin_reply'] ?? '');

    if ($reviewId > 0) {
        // Update existing review
        $db->query("UPDATE product_reviews SET rating = :rating, title = :title, comment = :comment, 
                   is_approved = :approved, admin_reply = :reply, updated_at = NOW() 
                   WHERE id = :id");
        $db->bind(':id', $reviewId);
    } else {
        // Add new review (admin adding on behalf of user)
        $userId = intval($_POST['user_id']);
        $prodId = intval($_POST['product_id']);
        $db->query("INSERT INTO product_reviews (product_id, user_id, rating, title, comment, is_approved, admin_reply, created_at) 
                   VALUES (:product_id, :user_id, :rating, :title, :comment, :approved, :reply, NOW())");
        $db->bind(':product_id', $prodId);
        $db->bind(':user_id', $userId);
    }

    $db->bind(':rating', $rating);
    $db->bind(':title', $title);
    $db->bind(':comment', $comment);
    $db->bind(':approved', $isApproved);
    $db->bind(':reply', $adminReply);
    $db->execute();

    // Update product rating
    if ($reviewId > 0 || isset($prodId)) {
        $pid = $reviewId > 0 ? $productId : $prodId;
        updateProductRating($pid);
    }

    setFlashMessage('success', 'Review saved successfully!');
    redirect('product-reviews.php' . ($productId ? '?product_id=' . $productId : ''));
}

// Handle Delete Review
if (isset($_GET['delete'])) {
    $reviewId = intval($_GET['delete']);

    // Get product ID before deleting
    $db->query("SELECT product_id FROM product_reviews WHERE id = :id");
    $db->bind(':id', $reviewId);
    $review = $db->single();

    $db->query("DELETE FROM product_reviews WHERE id = :id");
    $db->bind(':id', $reviewId);
    $db->execute();

    // Update product rating
    if ($review) {
        updateProductRating($review['product_id']);
    }

    setFlashMessage('success', 'Review deleted!');
    redirect('product-reviews.php' . ($productId ? '?product_id=' . $productId : ''));
}

// Handle Toggle Approval
if (isset($_GET['toggle'])) {
    $reviewId = intval($_GET['toggle']);

    $db->query("SELECT product_id FROM product_reviews WHERE id = :id");
    $db->bind(':id', $reviewId);
    $review = $db->single();

    $db->query("UPDATE product_reviews SET is_approved = NOT is_approved WHERE id = :id");
    $db->bind(':id', $reviewId);
    $db->execute();

    // Update product rating
    if ($review) {
        updateProductRating($review['product_id']);
    }

    setFlashMessage('success', 'Review status updated!');
    redirect('product-reviews.php' . ($productId ? '?product_id=' . $productId : ''));
}

// Function to update product rating
function updateProductRating($pid) {
    global $db;
    $db->query("UPDATE products p 
               SET rating = (SELECT AVG(rating) FROM product_reviews WHERE product_id = :pid AND is_approved = 1),
                   review_count = (SELECT COUNT(*) FROM product_reviews WHERE product_id = :pid AND is_approved = 1)
               WHERE id = :pid");
    $db->bind(':pid', $pid);
    $db->execute();
}

// Get reviews
$query = "SELECT r.*, p.name as product_name, p.featured_image, 
          u.first_name, u.last_name, u.avatar, u.email
          FROM product_reviews r
          JOIN products p ON r.product_id = p.id
          JOIN users u ON r.user_id = u.id";

if ($productId) {
    $query .= " WHERE r.product_id = :product_id";
}

$query .= " ORDER BY r.created_at DESC";

$db->query($query);
if ($productId) {
    $db->bind(':product_id', $productId);
}
$reviews = $db->resultSet();

// Get all products for dropdown (for adding new review)
$db->query("SELECT id, name FROM products WHERE is_active = 1 ORDER BY name");
$products = $db->resultSet();

// Get all users for dropdown
$db->query("SELECT id, first_name, last_name, email FROM users ORDER BY first_name");
$users = $db->resultSet();

include 'includes/header.php';
?>

<div class="admin-wrapper">
    <?php include 'includes/sidebar.php'; ?>

    <div class="admin-main">
        <div class="admin-content">
            <header class="admin-header">
                <h1>Product Reviews & Ratings</h1>
                <div class="admin-header-actions">
                    <?php if ($productId): ?>
                    <a href="products.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Products
                    </a>
                    <?php endif; ?>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addReviewModal">
                        <i class="fas fa-plus"></i> Add Review
                    </button>
                </div>
            </header>

            <?php displayFlashMessage(); ?>

            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h3 class="text-primary"><?php echo count($reviews); ?></h3>
                            <p class="mb-0">Total Reviews</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <?php
                            $approvedCount = array_filter($reviews, function($r) { return $r['is_approved']; });
                            ?>
                            <h3 class="text-success"><?php echo count($approvedCount); ?></h3>
                            <p class="mb-0">Approved</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <?php
                            $pendingCount = array_filter($reviews, function($r) { return !$r['is_approved']; });
                            ?>
                            <h3 class="text-warning"><?php echo count($pendingCount); ?></h3>
                            <p class="mb-0">Pending</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <?php
                            $avgRating = count($reviews) > 0 ? array_sum(array_column($reviews, 'rating')) / count($reviews) : 0;
                            ?>
                            <h3 class="text-info"><?php echo number_format($avgRating, 1); ?> <small>/ 5</small></h3>
                            <p class="mb-0">Avg Rating</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Reviews Table -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <?php if (!$productId): ?>
                                    <th>Product</th>
                                    <?php endif; ?>
                                    <th>Customer</th>
                                    <th>Rating</th>
                                    <th>Title</th>
                                    <th>Comment</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reviews as $review): ?>
                                <tr>
                                    <td><?php echo $review['id']; ?></td>
                                    <?php if (!$productId): ?>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="<?php echo getProductImageUrl($review['featured_image']); ?>" style="width: 40px; height: 40px; object-fit: cover; border-radius: 4px;">
                                            <a href="?product_id=<?php echo $review['product_id']; ?>">
                                                <?php echo htmlspecialchars(substr($review['product_name'], 0, 30)); ?>
                                            </a>
                                        </div>
                                    </td>
                                    <?php endif; ?>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="<?php echo $review['avatar'] ? getProductImageUrl($review['avatar']) : 'https://ui-avatars.com/api/?name=' . urlencode($review['first_name']); ?>" style="width: 35px; height: 35px; border-radius: 50%; object-fit: cover;">
                                            <div>
                                                <?php echo $review['first_name'] . ' ' . $review['last_name']; ?>
                                                <small class="d-block text-muted"><?php echo $review['email']; ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-warning text-dark">
                                            <?php echo str_repeat('★', $review['rating']) . str_repeat('☆', 5 - $review['rating']); ?>
                                            (<?php echo $review['rating']; ?>)
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($review['title']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($review['comment'], 0, 50)) . (strlen($review['comment']) > 50 ? '...' : ''); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $review['is_approved'] ? 'success' : 'warning'; ?>">
                                            <?php echo $review['is_approved'] ? 'Approved' : 'Pending'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($review['created_at'])); ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline" data-bs-toggle="modal" data-bs-target="#editReview<?php echo $review['id']; ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a href="<?php echo ($productId ? '?product_id=' . $productId . '&' : '?'); ?>toggle=<?php echo $review['id']; ?>" class="btn btn-sm btn-<?php echo $review['is_approved'] ? 'warning' : 'success'; ?>">
                                            <i class="fas fa-<?php echo $review['is_approved'] ? 'times' : 'check'; ?>"></i>
                                        </a>
                                        <a href="<?php echo ($productId ? '?product_id=' . $productId . '&' : '?'); ?>delete=<?php echo $review['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this review?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>

                                <!-- Edit Review Modal -->
                                <div class="modal fade" id="editReview<?php echo $review['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <form method="POST">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Review #<?php echo $review['id']; ?></h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">

                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <label class="form-label">Rating *</label>
                                                            <select name="rating" class="form-control" required>
                                                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                                                <option value="<?php echo $i; ?>" <?php echo $review['rating'] == $i ? 'selected' : ''; ?>><?php echo $i; ?> Stars</option>
                                                                <?php endfor; ?>
                                                            </select>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-check-label d-block mt-4">
                                                                <input type="checkbox" name="is_approved" <?php echo $review['is_approved'] ? 'checked' : ''; ?>> Approved
                                                            </label>
                                                        </div>
                                                    </div>

                                                    <div class="mt-3">
                                                        <label class="form-label">Title</label>
                                                        <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($review['title']); ?>">
                                                    </div>

                                                    <div class="mt-3">
                                                        <label class="form-label">Comment</label>
                                                        <textarea name="comment" class="form-control" rows="3"><?php echo htmlspecialchars($review['comment']); ?></textarea>
                                                    </div>

                                                    <div class="mt-3">
                                                        <label class="form-label">Admin Reply (Optional)</label>
                                                        <textarea name="admin_reply" class="form-control" rows="2" placeholder="Reply to this review..."><?php echo htmlspecialchars($review['admin_reply'] ?? ''); ?></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" name="save_review" class="btn btn-primary">Save Changes</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Add Review Modal -->
<div class="modal fade" id="addReviewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Review</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="review_id" value="0">

                    <?php if (!$productId): ?>
                    <div class="mb-3">
                        <label class="form-label">Product *</label>
                        <select name="product_id" class="form-control" required>
                            <option value="">Select Product</option>
                            <?php foreach ($products as $prod): ?>
                            <option value="<?php echo $prod['id']; ?>"><?php echo htmlspecialchars($prod['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php else: ?>
                    <input type="hidden" name="product_id" value="<?php echo $productId; ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label">Customer *</label>
                        <select name="user_id" class="form-control" required>
                            <option value="">Select Customer</option>
                            <?php foreach ($users as $user): ?>
                            <option value="<?php echo $user['id']; ?>"><?php echo $user['first_name'] . ' ' . $user['last_name'] . ' (' . $user['email'] . ')'; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <label class="form-label">Rating *</label>
                            <select name="rating" class="form-control" required>
                                <option value="5">5 Stars - Excellent</option>
                                <option value="4">4 Stars - Very Good</option>
                                <option value="3">3 Stars - Good</option>
                                <option value="2">2 Stars - Fair</option>
                                <option value="1">1 Star - Poor</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-check-label d-block mt-4">
                                <input type="checkbox" name="is_approved" checked> Approve immediately
                            </label>
                        </div>
                    </div>

                    <div class="mt-3">
                        <label class="form-label">Title</label>
                        <input type="text" name="title" class="form-control" placeholder="Review title (optional)">
                    </div>

                    <div class="mt-3">
                        <label class="form-label">Comment</label>
                        <textarea name="comment" class="form-control" rows="3" placeholder="Write review..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="save_review" class="btn btn-primary">Add Review</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
