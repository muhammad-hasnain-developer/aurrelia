<?php
/**
 * LUXEHOME - Admin Products Management
 */
require_once '../includes/config.php';

if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/products.php';
    redirect('../login.php');
}

$pageTitle = 'Products';

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $db->query("DELETE FROM products WHERE id = :id");
    $db->bind(':id', $id);
    $db->execute();
    setFlashMessage('success', 'Product deleted successfully!');
    redirect('products.php');
}

// Get filter parameters
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$category = isset($_GET['category']) ? intval($_GET['category']) : 0;
$status = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;

// Build query
$where = ['1=1'];
$params = [];

if ($search) {
    $where[] = '(p.name LIKE :search OR p.sku LIKE :search)';
    $params[':search'] = '%' . $search . '%';
}

if ($category) {
    $where[] = 'p.category_id = :category';
    $params[':category'] = $category;
}

if ($status !== '') {
    $where[] = 'p.is_active = :status';
    $params[':status'] = $status;
}

$whereClause = implode(' AND ', $where);

// Get total count
$countSql = "SELECT COUNT(*) as total FROM products p WHERE $whereClause";
$db->query($countSql);
foreach ($params as $key => $value) {
    $db->bind($key, $value);
}
$totalProducts = $db->single()['total'];
$totalPages = ceil($totalProducts / ADMIN_PER_PAGE);
$offset = ($page - 1) * ADMIN_PER_PAGE;

// Get products
$sql = "SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE $whereClause 
        ORDER BY p.created_at DESC 
        LIMIT :limit OFFSET :offset";

$db->query($sql);
foreach ($params as $key => $value) {
    $db->bind($key, $value);
}
$db->bind(':limit', ADMIN_PER_PAGE, PDO::PARAM_INT);
$db->bind(':offset', $offset, PDO::PARAM_INT);
$products = $db->resultSet();

// Get all categories for filter (including subcategories)
function getAllCategories($db, $parentId = null, $prefix = '') {
    $db->query("SELECT * FROM categories WHERE parent_id " . ($parentId ? "= :parent_id" : "IS NULL") . " ORDER BY name");
    if ($parentId) {
        $db->bind(':parent_id', $parentId);
    }
    $categories = $db->resultSet();
    $result = [];
    
    foreach ($categories as $cat) {
        $cat['display_name'] = $prefix . $cat['name'];
        $result[] = $cat;
        // Get subcategories
        $subcats = getAllCategories($db, $cat['id'], $prefix . '&nbsp;&nbsp;&nbsp;');
        $result = array_merge($result, $subcats);
    }
    
    return $result;
}

$categories = getAllCategories($db);

include 'includes/header.php';
?>

<div class="admin-wrapper">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="admin-main">
        <header class="admin-header">
            <h1>Products</h1>
            <div class="admin-header-actions">
                <a href="../index.php" class="btn btn-sm btn-primary me-2">
                    <i class="fas fa-home"></i> Back to Website
                </a>
                <a href="product-add.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Product
                </a>
            </div>
        </header>
        
        <div class="admin-content">
            <?php displayFlashMessage(); ?>
            
            <!-- Filters -->
            <div class="admin-card">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <input type="text" name="search" class="form-control" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <select name="category" class="form-control">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo $cat['display_name']; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="status" class="form-control">
                            <option value="">All Status</option>
                            <option value="1" <?php echo $status === '1' ? 'selected' : ''; ?>>Active</option>
                            <option value="0" <?php echo $status === '0' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary btn-block">Filter</button>
                    </div>
                </form>
            </div>
            
            <!-- Products Table -->
            <div class="admin-card">
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Product</th>
                                <th>SKU</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product): ?>
                            <tr>
                                <td>
                                    <img src="<?php echo getProductImageUrl($product['featured_image'] ?: 'product-default.jpg'); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" style="width: 50px; height: 50px; object-fit: cover;">
                                </td>
                                <td>
                                    <strong><?php echo $product['name']; ?></strong>
                                    <?php if ($product['is_featured']): ?>
                                    <span class="badge bg-warning">Featured</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $product['sku']; ?></td>
                                <td><?php echo $product['category_name']; ?></td>
                                <td>
                                    <?php if ($product['sale_price'] && $product['sale_price'] < $product['price']): ?>
                                    <span style="text-decoration: line-through; color: #999;"><?php echo formatPrice($product['price']); ?></span><br>
                                    <span style="color: #28a745;"><?php echo formatPrice($product['sale_price']); ?></span>
                                    <?php else: ?>
                                    <?php echo formatPrice($product['price']); ?>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $product['quantity']; ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $product['is_active'] ? 'active' : 'inactive'; ?>">
                                        <?php echo $product['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="product-edit.php?id=<?php echo $product['id']; ?>" class="btn btn-sm btn-outline" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="product-variants.php?product_id=<?php echo $product['id']; ?>" class="btn btn-sm btn-success" title="Variants">
                                        <i class="fas fa-layer-group"></i>
                                    </a>
                                    <a href="product-videos.php?product_id=<?php echo $product['id']; ?>" class="btn btn-sm btn-info" title="Videos">
                                        <i class="fas fa-video"></i>
                                    </a>
                                    <a href="product-reviews.php?product_id=<?php echo $product['id']; ?>" class="btn btn-sm btn-warning" title="Reviews">
                                        <i class="fas fa-star"></i>
                                    </a>
                                    <a href="?delete=<?php echo $product['id']; ?>" class="btn btn-sm btn-danger confirm-delete" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" class="page-link">&laquo;</a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" class="page-link <?php echo $i === $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" class="page-link">&raquo;</a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
