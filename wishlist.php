<?php
/**
 * LUXEHOME - Wishlist Page
 */
require_once 'includes/config.php';

$pageTitle = 'My Wishlist';
$currentPage = 'wishlist';

// Redirect if not logged in
if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = 'wishlist.php';
    setFlashMessage('error', 'Please login to view your wishlist.');
    redirect('login.php');
}

$userId = $_SESSION['user_id'];

// Determine source page for back navigation
$wishlistSource = 'shop';
if (isset($_GET['src'])) {
    $srcCandidate = sanitize($_GET['src']);
    if (in_array($srcCandidate, ['home', 'shop', 'product'])) {
        $wishlistSource = $srcCandidate;
        $_SESSION['wishlist_source'] = $wishlistSource;
    }
} elseif (isset($_SESSION['wishlist_source'])) {
    $wishlistSource = $_SESSION['wishlist_source'];
}

// Handle adding/removing product to/from wishlist
if (isset($_GET['action']) && isset($_GET['product_id'])) {
    $productId = intval($_GET['product_id']);
    
    // Check if product exists and is active
    $db->query("SELECT id, name FROM products WHERE id = :id AND is_active = 1");
    $db->bind(':id', $productId);
    $product = $db->single();
    
    if ($product) {
        if ($_GET['action'] === 'add') {
            // Check if already in wishlist
            $db->query("SELECT id FROM wishlist WHERE user_id = :user_id AND product_id = :product_id");
            $db->bind(':user_id', $userId);
            $db->bind(':product_id', $productId);
            $existing = $db->single();
            
            if (!$existing) {
                // Add to wishlist
                $db->query("INSERT INTO wishlist (user_id, product_id) VALUES (:user_id, :product_id)");
                $db->bind(':user_id', $userId);
                $db->bind(':product_id', $productId);
                $db->execute();
                setFlashMessage('success', '"' . $product['name'] . '" has been added to your wishlist.');
            } else {
                setFlashMessage('info', '"' . $product['name'] . '" is already in your wishlist.');
            }
        } elseif ($_GET['action'] === 'remove') {
            // Remove from wishlist
            $db->query("DELETE FROM wishlist WHERE user_id = :user_id AND product_id = :product_id");
            $db->bind(':user_id', $userId);
            $db->bind(':product_id', $productId);
            $db->execute();
            setFlashMessage('success', '"' . $product['name'] . '" has been removed from your wishlist.');
        }
    } else {
        setFlashMessage('error', 'Product not found.');
    }
    
    // On add, remember source; on remove, redirect using source (session or explicit src)
    if ($_GET['action'] === 'add') {
        if (isset($_GET['src']) && in_array($_GET['src'], ['home', 'shop', 'product'])) {
            $_SESSION['wishlist_source'] = sanitize($_GET['src']);
        }
        redirect('wishlist.php');
    }

    if ($_GET['action'] === 'remove') {
        $target = 'shop';
        if (isset($_GET['src']) && in_array($_GET['src'], ['home', 'shop', 'product'])) {
            $target = sanitize($_GET['src']);
        } elseif (!empty($_SESSION['wishlist_source']) && in_array($_SESSION['wishlist_source'], ['home', 'shop', 'product'])) {
            $target = $_SESSION['wishlist_source'];
        }

        unset($_SESSION['wishlist_source']);

        if ($target === 'home') {
            redirect('index.php');
        } elseif ($target === 'product' && isset($_GET['product_id'])) {
            // If product link is desired, redirect to product detail
            $redirectSlug = $product['slug'] ?? '';
            if ($redirectSlug) {
                redirect('product.php?slug=' . urlencode($redirectSlug));
            }
        }

        redirect('shop.php');
    }

    // Fallback
    redirect('shop.php');
}

// Get wishlist items
$db->query("SELECT p.*, c.name as category_name, c.slug as category_slug 
            FROM wishlist w 
            JOIN products p ON w.product_id = p.id 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE w.user_id = :user_id AND p.is_active = 1");
$db->bind(':user_id', $userId);
$wishlistItems = $db->resultSet();

include 'includes/header.php';
?>

<!-- Breadcrumb -->
<section class="breadcrumb-section">
    <div class="container">
        <div class="breadcrumb">
            <a href="index.php">Home</a>
            <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
            <span class="breadcrumb-current">Wishlist</span>
        </div>
        <h1 class="page-title">My Wishlist</h1>
    </div>
</section>

<!-- Wishlist Section -->
<section class="section">
    <div class="container">
        <?php if (count($wishlistItems) > 0): ?>
        <div class="products-grid">
            <?php foreach ($wishlistItems as $product): ?>
            <div class="product-card">
                <div class="product-card-image">
                    <?php if ($product['sale_price'] && $product['sale_price'] < $product['price']): ?>
                    <span class="product-card-badge sale">Sale</span>
                    <?php endif; ?>
                    
                    <img src="<?php echo getProductImageUrl($product['featured_image']); ?>" alt="<?php echo $product['name']; ?>">
                    
                    <div class="product-card-actions">
                        <a href="wishlist.php?action=remove&product_id=<?php echo $product['id']; ?>&src=<?php echo $wishlistSource; ?>" class="product-card-action add-to-wishlist active" title="Remove from Wishlist">
                            <i class="fas fa-heart"></i>
                        </a>
                        <a href="<?php echo getProductUrl($product['slug']); ?>" class="product-card-action view-product-btn" title="View Product">
                            <i class="fas fa-eye"></i>
                        </a>
                    </div>
                    
                    <a href="#" class="product-card-quickview add-to-cart" data-product-id="<?php echo $product['id']; ?>">Add to Cart</a>
                </div>
                <div class="product-card-content">
                    <span class="product-card-category"><?php echo $product['category_name']; ?></span>
                    <h3 class="product-card-title">
                        <a href="<?php echo getProductUrl($product['slug']); ?>"><?php echo $product['name']; ?></a>
                    </h3>
                    <div class="product-card-rating">
                        <?php echo getStarRating($product['rating']); ?>
                        <span>(<?php echo $product['review_count']; ?>)</span>
                    </div>
                    <div class="product-card-price">
                        <?php if ($product['sale_price'] && $product['sale_price'] < $product['price']): ?>
                        <span class="current"><?php echo formatPrice($product['sale_price']); ?></span>
                        <span class="original"><?php echo formatPrice($product['price']); ?></span>
                        <?php else: ?>
                        <span class="current"><?php echo formatPrice($product['price']); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-wishlist">
            <i class="far fa-heart"></i>
            <h2>Your wishlist is empty</h2>
            <p>Save your favorite products to your wishlist and find them easily later.</p>
            <a href="shop.php" class="btn btn-primary">Start Shopping</a>
        </div>
        <?php endif; ?>
    </div>
</section>

<style>
.empty-wishlist {
    text-align: center;
    padding: 80px 20px;
}

.empty-wishlist i {
    font-size: 64px;
    color: var(--color-gray-lighter);
    margin-bottom: 25px;
}

.empty-wishlist h2 {
    font-size: 1.75rem;
    margin-bottom: 10px;
}

.empty-wishlist p {
    color: var(--color-gray);
    margin-bottom: 25px;
}
</style>

<?php include 'includes/footer.php'; ?>
