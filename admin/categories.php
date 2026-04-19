<?php
/**
 * LUXEHOME - Admin Categories Management
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/categories.php';
    redirect('../login.php');
}

$pageTitle = 'Categories';

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $db->query("DELETE FROM categories WHERE id = ?");
    $db->execute([$id]);
    $_SESSION['success'] = 'Category deleted successfully';
    redirect('categories.php');
}

// Get all categories
$db->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $db->resultSet();

include 'includes/header.php';
?>

<div class="admin-wrapper">
    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="admin-main">
        <!-- Header -->
        <header class="admin-header">
            <h1>Categories Management</h1>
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
                    <h3>All Categories</h3>
                    <a href="category-add.php" class="btn btn-primary">+ Add Category</a>
                </div>

                <!-- Categories Table -->
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Image</th>
                                <th>Name</th>
                                <th>Slug</th>
                                <th>Description</th>
                                <th>Products</th>
                                <th>Featured</th>
                                <th>Created</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($categories)): ?>
                                <?php foreach ($categories as $cat): ?>
                                <tr>
                                    <td><?php echo $cat['id']; ?></td>
                                    <td>
                                        <img src="<?php echo getCategoryImageUrl($cat['image']); ?>" alt="<?php echo htmlspecialchars($cat['name']); ?>" style="width: 60px; height: 40px; object-fit: cover;">
                                    </td>
                                    <td><strong><?php echo htmlspecialchars($cat['name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($cat['slug']); ?></td>
                                    <td><?php echo substr(htmlspecialchars($cat['description']), 0, 50); ?>...</td>
                                    <td>
                                        <?php
                                        $db->query("SELECT COUNT(*) as total FROM products WHERE category_id = ?");
                                        $db->bind(1, $cat['id']);
                                        $count = $db->single()['total'];
                                        echo $count;
                                        ?>
                                    </td>
                                    <td><?php echo (isset($cat['is_featured']) && $cat['is_featured']) ? 'Yes' : 'No'; ?></td>
                                    <td><?php echo date('M d, Y', strtotime($cat['created_at'])); ?></td>
                                    <td>
                                        <a href="category-edit.php?id=<?php echo $cat['id']; ?>" class="btn btn-sm btn-info">Edit</a>
                                        <a href="categories.php?delete=<?php echo $cat['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center">No categories found</td>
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
