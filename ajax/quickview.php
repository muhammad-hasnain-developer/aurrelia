<?php
/**
 * LUXEHOME - AJAX Quick View Handler
 */
require_once '../includes/config.php';

$productId = intval($_GET['id'] ?? 0);

if (!$productId) {
    echo '<div class="text-center p-4">Product not found</div>';
    exit;
}

// Get product details
$db->query("SELECT p.*, c.name as category_name, c.slug as category_slug
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE p.id = :id AND p.is_active = 1");
$db->bind(':id', $productId);
$product = $db->single();

if (!$product) {
    echo '<div class="text-center p-4">Product not found</div>';
    exit;
}

// Get product images
$images = [];
if ($product['featured_image']) {
    $images[] = $product['featured_image'];
}
if ($product['gallery_images']) {
    $galleryImages = json_decode($product['gallery_images'], true);
    if (is_array($galleryImages)) {
        $images = array_merge($images, $galleryImages);
    }
}

// Check if in wishlist (for logged in users)
$wishlistClass = '';
$wishlistIcon = 'far';
if (isLoggedIn()) {
    $db->query("SELECT id FROM wishlist WHERE user_id = :user_id AND product_id = :product_id");
    $db->bind(':user_id', $_SESSION['user_id']);
    $db->bind(':product_id', $productId);
    if ($db->single()) {
        $wishlistClass = 'active';
        $wishlistIcon = 'fas';
    }
}
?>

<div class="quick-view-product">
    <div class="row">
        <!-- Product Images -->
        <div class="col-md-6">
            <div class="quick-view-gallery">
                <div class="quick-view-main-image">
                    <img src="<?php echo getProductImageUrl($images[0] ?? 'product-default.jpg'); ?>" alt="<?php echo $product['name']; ?>" id="quick-view-main-img">
                </div>
                <?php if (count($images) > 1): ?>
                <div class="quick-view-thumbnails">
                    <?php foreach ($images as $index => $image): ?>
                    <div class="quick-view-thumbnail <?php echo $index === 0 ? 'active' : ''; ?>" data-image="<?php echo getProductImageUrl($image); ?>">
                        <img src="<?php echo getProductImageUrl($image); ?>" alt="Thumbnail <?php echo $index + 1; ?>">
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Product Info -->
        <div class="col-md-6">
            <div class="quick-view-info">
                <div class="quick-view-category"><?php echo $product['category_name']; ?></div>
                <h2 class="quick-view-title"><?php echo $product['name']; ?></h2>

                <div class="quick-view-rating">
                    <?php echo getStarRating($product['rating']); ?>
                    <span>(<?php echo $product['review_count']; ?> reviews)</span>
                </div>

                <div class="quick-view-price">
                    <?php if ($product['sale_price'] && $product['sale_price'] < $product['price']): ?>
                    <span class="current"><?php echo formatPrice($product['sale_price']); ?></span>
                    <span class="original"><?php echo formatPrice($product['price']); ?></span>
                    <?php else: ?>
                    <span class="current"><?php echo formatPrice($product['price']); ?></span>
                    <?php endif; ?>
                </div>

                <div class="quick-view-description">
                    <?php echo nl2br($product['short_description'] ?: substr(strip_tags($product['description']), 0, 200) . '...'); ?>
                </div>

                <div class="quick-view-meta">
                    <?php if ($product['sku']): ?>
                    <div class="meta-item">
                        <strong>SKU:</strong> <?php echo $product['sku']; ?>
                    </div>
                    <?php endif; ?>

                    <?php if ($product['brand']): ?>
                    <div class="meta-item">
                        <strong>Brand:</strong> <?php echo $product['brand']; ?>
                    </div>
                    <?php endif; ?>

                    <?php if ($product['material']): ?>
                    <div class="meta-item">
                        <strong>Material:</strong> <?php echo $product['material']; ?>
                    </div>
                    <?php endif; ?>

                    <div class="meta-item">
                        <strong>Availability:</strong>
                        <span class="stock-status <?php echo $product['stock_status']; ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $product['stock_status'])); ?>
                        </span>
                    </div>
                </div>

                <div class="quick-view-actions">
                    <div class="quantity-selector">
                        <button class="quantity-btn minus">-</button>
                        <input type="number" class="quantity-input" value="1" min="1" max="<?php echo $product['quantity']; ?>">
                        <button class="quantity-btn plus">+</button>
                    </div>

                    <button class="btn btn-gold btn-lg add-to-cart" data-product-id="<?php echo $product['id']; ?>">
                        <i class="fas fa-shopping-cart"></i> Add to Cart
                    </button>

                    <button class="btn btn-outline wishlist-btn <?php echo $wishlistClass; ?>" data-product-id="<?php echo $product['id']; ?>">
                        <i class="<?php echo $wishlistIcon; ?> fa-heart"></i>
                        <span><?php echo $wishlistClass ? 'Remove from Wishlist' : 'Add to Wishlist'; ?></span>
                    </button>
                </div>

                <div class="quick-view-links">
                    <a href="<?php echo getProductUrl($product['slug']); ?>" class="view-full-details">
                        <i class="fas fa-external-link-alt"></i> View Full Details
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.quick-view-product {
    padding: 20px;
}

.quick-view-gallery {
    margin-bottom: 20px;
}

.quick-view-main-image {
    aspect-ratio: 1;
    background: var(--color-cream);
    margin-bottom: 15px;
    overflow: hidden;
}

.quick-view-main-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.quick-view-thumbnails {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.quick-view-thumbnail {
    width: 60px;
    height: 60px;
    border: 2px solid transparent;
    cursor: pointer;
    transition: var(--transition-fast);
    overflow: hidden;
}

.quick-view-thumbnail.active {
    border-color: var(--color-gold);
}

.quick-view-thumbnail img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.quick-view-info h2 {
    font-size: 24px;
    margin-bottom: 10px;
}

.quick-view-category {
    color: var(--color-gray);
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 5px;
}

.quick-view-rating {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 15px;
    font-size: 14px;
}

.quick-view-price {
    margin-bottom: 20px;
}

.quick-view-price .current {
    font-size: 24px;
    font-weight: 600;
    color: var(--color-black);
}

.quick-view-price .original {
    font-size: 18px;
    color: var(--color-gray);
    text-decoration: line-through;
    margin-left: 10px;
}

.quick-view-description {
    margin-bottom: 20px;
    line-height: 1.6;
}

.quick-view-meta {
    margin-bottom: 25px;
}

.meta-item {
    margin-bottom: 8px;
    font-size: 14px;
}

.stock-status.in_stock {
    color: #28a745;
}

.stock-status.out_of_stock {
    color: #dc3545;
}

.quick-view-actions {
    display: flex;
    flex-direction: column;
    gap: 15px;
    margin-bottom: 20px;
}

.quantity-selector {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 15px;
    margin-bottom: 15px;
}

.quantity-btn {
    width: 40px;
    height: 40px;
    border: 1px solid var(--color-gray-lighter);
    background: var(--color-white);
    cursor: pointer;
    transition: var(--transition-fast);
}

.quantity-btn:hover {
    background: var(--color-gold);
    color: var(--color-white);
}

.quantity-input {
    width: 80px;
    text-align: center;
    padding: 8px;
    border: 1px solid var(--color-gray-lighter);
}

.wishlist-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.wishlist-btn.active {
    background: var(--color-gold);
    color: var(--color-white);
    border-color: var(--color-gold);
}

.quick-view-links {
    text-align: center;
}

.view-full-details {
    color: var(--color-gold);
    text-decoration: none;
    font-weight: 500;
}

.view-full-details:hover {
    text-decoration: underline;
}

@media (max-width: 768px) {
    .quick-view-product {
        padding: 15px;
    }

    .quick-view-info h2 {
        font-size: 20px;
    }

    .quick-view-actions {
        flex-direction: column;
    }

    .quantity-selector {
        order: 1;
    }
}
</style>

<script>
// Quick view gallery functionality
document.querySelectorAll('.quick-view-thumbnail').forEach(thumb => {
    thumb.addEventListener('click', function() {
        const imageUrl = this.dataset.image;
        document.getElementById('quick-view-main-img').src = imageUrl;

        document.querySelectorAll('.quick-view-thumbnail').forEach(t => t.classList.remove('active'));
        this.classList.add('active');
    });
});

// Quantity selector
const quantityInput = document.querySelector('.quantity-input');
const minusBtn = document.querySelector('.quantity-btn.minus');
const plusBtn = document.querySelector('.quantity-btn.plus');

minusBtn?.addEventListener('click', () => {
    const current = parseInt(quantityInput.value);
    if (current > 1) {
        quantityInput.value = current - 1;
    }
});

plusBtn?.addEventListener('click', () => {
    const current = parseInt(quantityInput.value);
    const max = parseInt(quantityInput.max) || 999;
    if (current < max) {
        quantityInput.value = current + 1;
    }
});

// Add to cart from quick view
document.querySelector('.add-to-cart')?.addEventListener('click', function(e) {
    e.preventDefault();
    const productId = this.dataset.productId;
    const quantity = parseInt(document.querySelector('.quantity-input').value);

    fetch('ajax/cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=add&product_id=${productId}&quantity=${quantity}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateCartCount(data.cart_count);
            showNotification('Product added to cart!', 'success');
        } else {
            showNotification(data.message || 'Failed to add product', 'error');
        }
    })
    .catch(error => console.error('Error:', error));
});

// Wishlist from quick view
document.querySelector('.wishlist-btn')?.addEventListener('click', function(e) {
    e.preventDefault();
    const productId = this.dataset.productId;
    const btn = this;

    fetch('ajax/wishlist.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=toggle&product_id=${productId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateWishlistCount(data.wishlist_count);

            if (data.action === 'added') {
                btn.classList.add('active');
                btn.innerHTML = '<i class="fas fa-heart"></i><span>Remove from Wishlist</span>';
                showNotification('Added to wishlist!', 'success');
            } else {
                btn.classList.remove('active');
                btn.innerHTML = '<i class="far fa-heart"></i><span>Add to Wishlist</span>';
                showNotification('Removed from wishlist', 'info');
            }
        } else if (data.redirect) {
            window.location.href = data.redirect;
        }
    })
    .catch(error => console.error('Error:', error));
});
</script>