<?php
/**
 * LUXEHOME - Shop Page
 */
require_once 'includes/config.php';

$pageTitle = 'Shop';
$currentPage = 'shop';

// Get filter parameters
$category = isset($_GET['category']) ? sanitize($_GET['category']) : '';
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$minPrice = isset($_GET['min_price']) ? floatval($_GET['min_price']) : 0;
$maxPrice = isset($_GET['max_price']) ? floatval($_GET['max_price']) : 10000;
$sort = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'latest';
$collection = isset($_GET['collection']) ? sanitize($_GET['collection']) : '';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;

// Build query
$where = ['p.is_active = 1'];
$params = [];

if ($category) {
    $where[] = '(c.slug = ? OR c2.slug = ?)';
    $params[] = $category;
    $params[] = $category;
}

if ($search) {
    $where[] = '(p.name LIKE ? OR p.description LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

if ($minPrice > 0) {
    $where[] = 'COALESCE(p.sale_price, p.price) >= ?';
    $params[] = $minPrice;
}

if ($maxPrice < 10000) {
    $where[] = 'COALESCE(p.sale_price, p.price) <= ?';
    $params[] = $maxPrice;
}

if ($collection === 'featured') {
    $where[] = 'p.is_featured = 1';
} elseif ($collection === 'new') {
    $where[] = 'p.is_new_arrival = 1';
} elseif ($collection === 'sale') {
    $where[] = 'p.sale_price IS NOT NULL AND p.sale_price < p.price';
}

$whereClause = implode(' AND ', $where);

// Sort options
$orderBy = 'p.created_at DESC';
switch ($sort) {
    case 'price_low':
        $orderBy = 'COALESCE(p.sale_price, p.price) ASC';
        break;
    case 'price_high':
        $orderBy = 'COALESCE(p.sale_price, p.price) DESC';
        break;
    case 'popularity':
        $orderBy = 'p.view_count DESC';
        break;
    case 'rating':
        $orderBy = 'p.rating DESC';
        break;
}

// Get total count
$countSql = "SELECT COUNT(*) as total FROM products p 
             LEFT JOIN categories c ON p.category_id = c.id 
             LEFT JOIN categories c2 ON c.parent_id = c2.id 
             WHERE $whereClause";
$db->query($countSql);
$totalResult = $db->single($params);
$totalProducts = $totalResult['total'];
$totalPages = ceil($totalProducts / PRODUCTS_PER_PAGE);
$offset = ($page - 1) * PRODUCTS_PER_PAGE;

// Get products
$sql = "SELECT p.*, c.name as category_name, c.slug as category_slug" . 
       (isLoggedIn() ? ", w.id as wishlist_id" : "") . "
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        LEFT JOIN categories c2 ON c.parent_id = c2.id" . 
        (isLoggedIn() ? " LEFT JOIN wishlist w ON p.id = w.product_id AND w.user_id = " . intval($_SESSION['user_id']) : "") . "
        WHERE $whereClause 
        ORDER BY $orderBy 
        LIMIT ? OFFSET ?";

$db->query($sql);
$allParams = array_merge($params, [PRODUCTS_PER_PAGE, $offset]);
$products = $db->resultSet($allParams);

// Get categories for filter
$db->query("SELECT c.*, COUNT(p.id) as product_count 
            FROM categories c 
            LEFT JOIN products p ON c.id = p.category_id AND p.is_active = 1
            WHERE c.parent_id IS NULL AND c.is_active = 1 
            GROUP BY c.id 
            ORDER BY c.sort_order");
$categories = $db->resultSet();

// Get price range
$db->query("SELECT MIN(COALESCE(sale_price, price)) as min_price, MAX(COALESCE(sale_price, price)) as max_price FROM products WHERE is_active = 1");
$priceRange = $db->single();

include 'includes/header.php';
?>

<!-- Breadcrumb -->
<section class="breadcrumb-section">
    <div class="container">
        <div class="breadcrumb">
            <a href="index.php">Home</a>
            <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
            <span class="breadcrumb-current">Shop</span>
        </div>
        <h1 class="page-title">
            <?php 
            if ($collection === 'featured') echo 'Featured Products';
            elseif ($collection === 'new') echo 'New Arrivals';
            elseif ($collection === 'sale') echo 'Sale Items';
            elseif ($search) echo 'Search Results: ' . htmlspecialchars($search);
            // elseif ($category) echo 'Category: ' . ucfirst($category);
            else echo 'All Products';
            ?>
        </h1>
    </div>
</section>

<!-- Shop Section -->
<section class="section">
    <div class="container">
        <div class="row">
            <!-- Sidebar Filters -->
            <div class="col-lg-3">
                <div class="shop-sidebar">
                    <!-- Search -->
                    <div class="sidebar-widget">
                        <h4>Search</h4>
                        <form action="shop.php" method="GET" class="sidebar-search">
                            <input type="text" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit"><i class="fas fa-search"></i></button>
                        </form>
                    </div>
                    
                    <!-- Categories -->
                    <div class="sidebar-widget">
                        <h4>Categories</h4>
                        <ul class="sidebar-categories">
                            <li>
                                <a href="shop.php" class="<?php echo !$category ? 'active' : ''; ?>">
                                    All Categories
                                    <span>(<?php echo $totalProducts; ?>)</span>
                                </a>
                            </li>
                            <?php foreach ($categories as $cat): ?>
                            <li>
                                <a href="shop.php?category=<?php echo $cat['slug']; ?>" class="<?php echo $category === $cat['slug'] ? 'active' : ''; ?>">
                                    <?php echo $cat['name']; ?>
                                    <span>(<?php echo $cat['product_count']; ?>)</span>
                                </a>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    
                    <!-- Price Filter -->
                    <div class="sidebar-widget">
                        <h4>Price Range</h4>
                        <form action="shop.php" method="GET" class="price-filter">
                            <?php if ($category): ?>
                            <input type="hidden" name="category" value="<?php echo $category; ?>">
                            <?php endif; ?>
                            <?php if ($search): ?>
                            <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                            <?php endif; ?>
                            <div class="price-inputs">
                                <input type="number" name="min_price" placeholder="Min" value="<?php echo $minPrice ?: ''; ?>">
                                <span>-</span>
                                <input type="number" name="max_price" placeholder="Max" value="<?php echo $maxPrice < 10000 ? $maxPrice : ''; ?>">
                            </div>
                            <button type="submit" class="btn btn-sm btn-outline btn-block mt-2">Apply Filter</button>
                        </form>
                    </div>
                    
                    <!-- Collections -->
                    <div class="sidebar-widget">
                        <h4>Collections</h4>
                        <ul class="sidebar-collections">
                            <li><a href="shop.php?collection=featured" class="<?php echo $collection === 'featured' ? 'active' : ''; ?>">Featured Products</a></li>
                            <li><a href="shop.php?collection=new" class="<?php echo $collection === 'new' ? 'active' : ''; ?>">New Arrivals</a></li>
                            <li><a href="shop.php?collection=sale" class="<?php echo $collection === 'sale' ? 'active' : ''; ?>">Sale Items</a></li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <!-- Products Grid -->
            <div class="col-lg-9">
                <!-- Toolbar -->
                <div class="shop-toolbar">
                    <div class="shop-results">
                        Showing <?php echo $offset + 1; ?> - <?php echo min($offset + PRODUCTS_PER_PAGE, $totalProducts); ?> of <?php echo $totalProducts; ?> results
                    </div>
                    <div class="shop-sorting">
                        <label>Sort by:</label>
                        <select name="sort" onchange="window.location.href=this.value">
                            <?php 
                            $baseUrl = 'shop.php?' . http_build_query(array_diff_key($_GET, ['sort' => 1, 'page' => 1]));
                            $baseUrl = $baseUrl ? $baseUrl . '&' : 'shop.php?';
                            ?>
                            <option value="<?php echo $baseUrl; ?>sort=latest" <?php echo $sort === 'latest' ? 'selected' : ''; ?>>Latest</option>
                            <option value="<?php echo $baseUrl; ?>sort=price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                            <option value="<?php echo $baseUrl; ?>sort=price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                            <option value="<?php echo $baseUrl; ?>sort=popularity" <?php echo $sort === 'popularity' ? 'selected' : ''; ?>>Popularity</option>
                            <option value="<?php echo $baseUrl; ?>sort=rating" <?php echo $sort === 'rating' ? 'selected' : ''; ?>>Rating</option>
                        </select>
                    </div>
                </div>
                
                <!-- Products -->
                <?php if (count($products) > 0): ?>
                <div class="products-grid">
                    <?php foreach ($products as $product): ?>
                    <div class="product-card">
                        <div class="product-card-image">
                            <?php if ($product['sale_price'] && $product['sale_price'] < $product['price']): ?>
                            <span class="product-card-badge sale">Sale</span>
                            <?php elseif ($product['is_new_arrival']): ?>
                            <span class="product-card-badge new">New</span>
                            <?php endif; ?>

                            <?php
                            $shopImagePath = $product['featured_image'] ?: 'product-default.jpg';
                            $shopImageUrl = getProductImageUrl($shopImagePath);
                            ?>
                            <a href="<?php echo getProductUrl($product['slug']); ?>">
                                <img src="<?php echo $shopImageUrl; ?>" alt="<?php echo $product['name']; ?>" onerror="this.style.display='none'; this.parentElement.querySelector('.product-no-image').style.display='flex';">
                            </a>
                            <div class="product-no-image" style="display: none;">
                                <i class="fas fa-image"></i>
                                <span><?php echo $product['name']; ?></span>
                            </div>

                            <?php
                            $isInWishlist = isLoggedIn() && $product['wishlist_id'];
                            $wishlistAction = $isInWishlist ? 'remove' : 'add';
                            $wishlistTitle = $isInWishlist ? 'Remove from Wishlist' : 'Add to Wishlist';
                            ?>
                            <a href="<?php echo isLoggedIn() ? 'wishlist.php?action=' . $wishlistAction . '&product_id=' . $product['id'] : 'login.php?redirect=wishlist.php'; ?>" class="product-card-wishlist add-to-wishlist <?php echo $isInWishlist ? 'active' : ''; ?>" title="<?php echo $wishlistTitle; ?>">
                                <i class="fa<?php echo $isInWishlist ? 's' : 'r'; ?> fa-heart"></i>
                            </a>
                        </div>
                        <div class="product-card-content">
                            <span class="product-card-category"><?php echo $product['category_name']; ?></span>
                            <h3 class="product-card-title">
                                <a href="<?php echo getProductUrl($product['slug']); ?>"><?php echo $product['name']; ?></a>
                            </h3>
                            <div class="product-card-price">
                                <?php if ($product['sale_price'] && $product['sale_price'] < $product['price']): ?>
                                <span class="current"><?php echo formatPrice($product['sale_price']); ?></span>
                                <span class="original"><?php echo formatPrice($product['price']); ?></span>
                                <?php else: ?>
                                <span class="current"><?php echo formatPrice($product['price']); ?></span>
                                <?php endif; ?>
                            </div>
                            <button class="btn-add-cart add-to-cart" data-product-id="<?php echo $product['id']; ?>">
                                <i class="fas fa-shopping-cart"></i> Add to Cart
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div class="pagination-wrapper">
                    <nav class="pagination">
                        <?php if ($page > 1): ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" class="page-link prev">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <?php if ($i == 1 || $i == $totalPages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" class="page-link <?php echo $i === $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                            <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                            <span class="page-dots">...</span>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" class="page-link next">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                        <?php endif; ?>
                    </nav>
                </div>
                <?php endif; ?>
                
                <?php else: ?>
                <div class="no-products">
                    <i class="fas fa-search"></i>
                    <h3>No products found</h3>
                    <p>Try adjusting your search or filter criteria.</p>
                    <a href="shop.php" class="btn btn-outline mt-3">View All Products</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<style>
/* Shop Page Styles */
.shop-sidebar {
    position: sticky;
    top: 160px;
}

.sidebar-widget {
    background: var(--color-white);
    padding: 25px;
    margin-bottom: 25px;
    border: 1px solid var(--color-gray-lighter);
}

.sidebar-widget h4 {
    font-size: 14px;
    text-transform: uppercase;
    letter-spacing: 2px;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid var(--color-gray-lighter);
}

.sidebar-search {
    position: relative;
}

.sidebar-search input {
    padding-right: 45px;
}

.sidebar-search button {
    position: absolute;
    right: 0;
    top: 0;
    height: 100%;
    width: 45px;
    background: var(--color-black);
    color: var(--color-white);
    border: none;
}

.sidebar-categories li,
.sidebar-collections li {
    margin-bottom: 12px;
}

.sidebar-categories a,
.sidebar-collections a {
    display: flex;
    justify-content: space-between;
    align-items: center;
    color: var(--color-gray);
    font-size: 13px;
    transition: var(--transition-fast);
}

.sidebar-categories a:hover,
.sidebar-categories a.active,
.sidebar-collections a:hover,
.sidebar-collections a.active {
    color: var(--color-gold);
}

.sidebar-categories a span {
    color: var(--color-gray-light);
    font-size: 12px;
}

.price-filter .price-inputs {
    display: flex;
    align-items: center;
    gap: 10px;
}

.price-filter .price-inputs input {
    flex: 1;
    padding: 10px;
}

.price-filter .price-inputs span {
    color: var(--color-gray);
}

.shop-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
    background: var(--color-off-white);
    margin-bottom: 30px;
}

.shop-results {
    font-size: 13px;
    color: var(--color-gray);
}

.shop-sorting {
    display: flex;
    align-items: center;
    gap: 10px;
}

.shop-sorting label {
    font-size: 13px;
    color: var(--color-gray);
}

.shop-sorting select {
    width: auto;
    padding: 10px 15px;
    font-size: 13px;
    border: 1px solid var(--color-gray-lighter);
    background: var(--color-white);
}

.pagination-wrapper {
    margin-top: 50px;
    display: flex;
    justify-content: center;
}

.pagination {
    display: flex;
    gap: 5px;
}

.page-link {
    width: 45px;
    height: 45px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--color-white);
    border: 1px solid var(--color-gray-lighter);
    color: var(--color-charcoal);
    font-size: 13px;
    font-weight: 500;
    transition: var(--transition-fast);
}

.page-link:hover,
.page-link.active {
    background: var(--color-black);
    border-color: var(--color-black);
    color: var(--color-white);
}

.page-dots {
    display: flex;
    align-items: center;
    padding: 0 10px;
    color: var(--color-gray);
}

.no-products {
    text-align: center;
    padding: 80px 20px;
}

.no-products i {
    font-size: 48px;
    color: var(--color-gray-lighter);
    margin-bottom: 20px;
}

.no-products h3 {
    font-size: 1.5rem;
    margin-bottom: 10px;
}

.no-products p {
    color: var(--color-gray);
}

@media (max-width: 992px) {
    .shop-sidebar {
        position: static;
        margin-bottom: 40px;
    }
    
    .shop-toolbar {
        flex-direction: column;
        gap: 15px;
        align-items: flex-start;
    }
}
</style>

<?php include 'includes/footer.php'; ?>

