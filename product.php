<?php
/**
 * LUXEHOME - Product Details Page
 */
require_once 'includes/config.php';

$slug = isset($_GET['slug']) ? sanitize($_GET['slug']) : '';

if (!$slug) {
    redirect('shop.php');
}

// Get product
$db->query("SELECT p.*, c.name as category_name, c.slug as category_slug 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.slug = :slug AND p.is_active = 1");
$db->bind(':slug', $slug);
$product = $db->single();

if (!$product) {
    setFlashMessage('error', 'Product not found.');
    redirect('shop.php');
}

$pageTitle = $product['name'];
$currentPage = 'product';

// Handle review submission FIRST (before fetching reviews)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!isLoggedIn()) {
        setFlashMessage('error', 'Please login to submit a review.');
        redirect('login.php');
    }

    $rating = intval($_POST['rating']);
    $title = sanitize($_POST['title']);
    $comment = sanitize($_POST['comment']);

    if ($rating < 1 || $rating > 5) {
        setFlashMessage('error', 'Please select a valid rating.');
    } elseif (empty($comment)) {
        setFlashMessage('error', 'Please enter your review.');
    } else {
        // Create table if not exists
        try {
            $db->query("CREATE TABLE IF NOT EXISTS product_reviews (
                id INT AUTO_INCREMENT PRIMARY KEY,
                product_id INT NOT NULL,
                user_id INT NOT NULL,
                rating INT NOT NULL,
                title VARCHAR(255) NULL,
                comment TEXT NOT NULL,
                is_approved TINYINT DEFAULT 1,
                admin_reply TEXT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_product (product_id),
                INDEX idx_user (user_id)
            )");
            $db->execute();
        } catch (Exception $e) {
            // Ignore
        }

        // Check if user already reviewed
        $db->query("SELECT id FROM product_reviews WHERE product_id = :product_id AND user_id = :user_id LIMIT 1");
        $db->bind(':product_id', $product['id']);
        $db->bind(':user_id', $_SESSION['user_id']);
        $existingReview = $db->single();

        if ($existingReview) {
            $db->query("UPDATE product_reviews SET rating = :rating, title = :title, comment = :comment, is_approved = 1 WHERE id = :id");
            $db->bind(':id', $existingReview['id']);
            $db->bind(':rating', $rating);
            $db->bind(':title', $title);
            $db->bind(':comment', $comment);
            $reviewMsg = 'updated';
        } else {
            $db->query("INSERT INTO product_reviews (product_id, user_id, rating, title, comment, is_approved) VALUES (:product_id, :user_id, :rating, :title, :comment, 1)");
            $db->bind(':product_id', $product['id']);
            $db->bind(':user_id', $_SESSION['user_id']);
            $db->bind(':rating', $rating);
            $db->bind(':title', $title);
            $db->bind(':comment', $comment);
            $reviewMsg = 'submitted';
        }

        try {
            $executeResult = $db->execute();
            if ($executeResult) {
                $lastId = $db->lastInsertId();

                // Update product stats
                $db->query("SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews FROM product_reviews WHERE product_id = :product_id AND is_approved = 1");
                $db->bind(':product_id', $product['id']);
                $stats = $db->single();

                $db->query("UPDATE products SET rating = :rating, review_count = :review_count WHERE id = :id");
                $db->bind(':rating', number_format($stats['avg_rating'] ?: 0, 1));
                $db->bind(':review_count', $stats['total_reviews']);
                $db->bind(':id', $product['id']);
                $db->execute();

                $_SESSION['review_debug'] = 'Review ' . $reviewMsg . ' successfully. ID: ' . $lastId;
                setFlashMessage('success', 'Thank you! Your review has been ' . $reviewMsg . ' successfully.');
            } else {
                $_SESSION['review_debug'] = 'Review save failed. execute() returned false.';
                setFlashMessage('error', 'Failed to submit review. Please try again.');
            }
        } catch (Exception $e) {
            $_SESSION['review_debug'] = 'Review save error: ' . $e->getMessage();
            setFlashMessage('error', 'Error saving review: ' . $e->getMessage());
        }
    }
    redirect('product.php?slug=' . $slug);
}

// Increment view count
$db->query("UPDATE products SET view_count = view_count + 1 WHERE id = :id");
$db->bind(':id', $product['id']);
$db->execute();

// Get gallery images from JSON field (legacy) and product_images table (new)
$gallery = json_decode($product['gallery_images'], true) ?: [];

// Also fetch from product_images table
try {
    $db->query("SELECT image_path, 'image' as type FROM product_images WHERE product_id = :product_id ORDER BY sort_order, id");
    $db->bind(':product_id', $product['id']);
    $dbImages = $db->resultSet();
    foreach ($dbImages as $img) {
        $gallery[] = ['path' => $img['image_path'], 'type' => 'image'];
    }
} catch (Exception $e) {
    // Table might not exist
}

// Get product videos
try {
    $db->query("SELECT * FROM product_videos WHERE product_id = :product_id AND is_active = 1 ORDER BY sort_order, id");
    $db->bind(':product_id', $product['id']);
    $videos = $db->resultSet();
    foreach ($videos as $video) {
        $gallery[] = [
            'path' => $video['video_path'],
            'type' => 'video',
            'video_type' => $video['video_type'],
            'thumbnail' => $video['thumbnail_path']
        ];
    }
} catch (Exception $e) {
    // Table might not exist
    $videos = [];
}

// Handle legacy string format
$normalizedGallery = [];
foreach ($gallery as $item) {
    if (is_string($item)) {
        $normalizedGallery[] = ['path' => $item, 'type' => 'image'];
    } else {
        $normalizedGallery[] = $item;
    }
}
$gallery = $normalizedGallery;

// Add featured image at beginning
if ($product['featured_image']) {
    array_unshift($gallery, ['path' => $product['featured_image'], 'type' => 'image']);
}

// Remove duplicates based on path
$seen = [];
$uniqueGallery = [];
foreach ($gallery as $item) {
    if (!in_array($item['path'], $seen)) {
        $seen[] = $item['path'];
        $uniqueGallery[] = $item;
    }
}
$gallery = $uniqueGallery;

// Get reviews
$reviews = [];
$reviewsError = '';
$rawReviewCount = 0;
try {
    // First check if table exists
    $db->query("SHOW TABLES LIKE 'product_reviews'");
    $tableExists = $db->single();

    if (!$tableExists) {
        // Create table
        $db->query("CREATE TABLE IF NOT EXISTS product_reviews (
            id INT AUTO_INCREMENT PRIMARY KEY,
            product_id INT NOT NULL,
            user_id INT NOT NULL,
            rating INT NOT NULL,
            title VARCHAR(255) NULL,
            comment TEXT NOT NULL,
            is_approved TINYINT DEFAULT 1,
            admin_reply TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_product (product_id),
            INDEX idx_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->execute();
        $_SESSION['review_debug'] = 'Created product_reviews table';
    }

    // Get raw count first (without is_approved filter)
    $db->query("SELECT COUNT(*) as count FROM product_reviews WHERE product_id = :product_id");
    $db->bind(':product_id', $product['id']);
    $rawCountResult = $db->single();
    $rawReviewCount = $rawCountResult ? $rawCountResult['count'] : 0;

    // Get approved count
    $db->query("SELECT COUNT(*) as count FROM product_reviews WHERE product_id = :product_id AND is_approved = 1");
    $db->bind(':product_id', $product['id']);
    $approvedCountResult = $db->single();
    $approvedReviewCount = $approvedCountResult ? $approvedCountResult['count'] : 0;

    // Now fetch reviews with user data
    $db->query("SELECT r.*, u.first_name, u.last_name, u.avatar
                FROM product_reviews r
                LEFT JOIN users u ON r.user_id = u.id
                WHERE r.product_id = :product_id AND r.is_approved = 1
                ORDER BY r.created_at DESC");
    $db->bind(':product_id', $product['id']);
    $reviews = $db->resultSet();

    // Debug info
    if ($rawReviewCount > 0) {
        $_SESSION['review_debug'] = 'Total reviews: ' . $rawReviewCount . ', Approved: ' . $approvedReviewCount . ', Fetched: ' . count($reviews);
    }
} catch (Exception $e) {
    $reviewsError = $e->getMessage();
    $reviews = [];
    $_SESSION['review_debug'] = 'Error fetching reviews: ' . $e->getMessage();
}

// Get current user's review (for edit/update behavior)
$userReview = null;
if (isLoggedIn()) {
    $db->query("SELECT * FROM product_reviews WHERE product_id = :product_id AND user_id = :user_id LIMIT 1");
    $db->bind(':product_id', $product['id']);
    $db->bind(':user_id', $_SESSION['user_id']);
    $userReview = $db->single();
}

// Get product specifications
$productSpecifications = [];
try {
    $db->query("SELECT ps.display_name, ps.name, psv.value, ps.type
                FROM product_specification_values psv
                JOIN product_specifications ps ON psv.specification_id = ps.id
                WHERE psv.product_id = :product_id AND ps.is_active = 1
                ORDER BY ps.display_name");
    $db->bind(':product_id', $product['id']);
    $productSpecifications = $db->resultSet();
} catch (Exception $e) {
    $productSpecifications = [];
}

// Get related products
$db->query("SELECT p.*, c.name as category_name" . 
           (isLoggedIn() ? ", w.id as wishlist_id" : "") . "
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id" . 
            (isLoggedIn() ? " LEFT JOIN wishlist w ON p.id = w.product_id AND w.user_id = " . intval($_SESSION['user_id']) : "") . "
            WHERE p.category_id = :category_id AND p.id != :product_id AND p.is_active = 1 
            ORDER BY RAND() 
            LIMIT 4");
$db->bind(':category_id', $product['category_id']);
$db->bind(':product_id', $product['id']);
$relatedProducts = $db->resultSet();

// Check if in wishlist
$inWishlist = false;
if (isLoggedIn()) {
    $db->query("SELECT id FROM wishlist WHERE user_id = :user_id AND product_id = :product_id");
    $db->bind(':user_id', $_SESSION['user_id']);
    $db->bind(':product_id', $product['id']);
    $inWishlist = $db->single() !== false;
}

// Get product variants (sizes and colors)
$variants = [];
$colors = [];
$sizes = [];
$variantData = [];

try {
    $db->query("SELECT pv.*, pc.color_name, pc.color_code, ps.size_name, ps.size_value
               FROM product_variants pv
               LEFT JOIN product_colors pc ON pv.color_id = pc.id
               LEFT JOIN product_sizes ps ON pv.size_id = ps.id
               WHERE pv.product_id = :product_id AND pv.is_active = 1
               ORDER BY ps.sort_order, pc.sort_order");
    $db->bind(':product_id', $product['id']);
    $variants = $db->resultSet();

    // Organize variants by color and size
    foreach ($variants as $variant) {
        if ($variant['color_id'] && !isset($colors[$variant['color_id']])) {
            $colors[$variant['color_id']] = [
                'name' => $variant['color_name'],
                'code' => $variant['color_code']
            ];
        }
        if ($variant['size_id'] && !isset($sizes[$variant['size_id']])) {
            $sizes[$variant['size_id']] = [
                'name' => $variant['size_name'],
                'value' => $variant['size_value']
            ];
        }
        $variantData[$variant['id']] = $variant;
    }
} catch (PDOException $e) {
    // Tables don't exist yet - variants will be empty
    $variants = [];
}

// Get shades from database table (preferred) or from product color field
$shades = [];
try {
    $db->query("SELECT ps.* FROM product_shades ps
               INNER JOIN product_shade_links psl ON ps.id = psl.shade_id
               WHERE psl.product_id = :product_id AND ps.is_active = 1
               ORDER BY psl.is_default DESC, ps.sort_order");
    $db->bind(':product_id', $product['id']);
    $shadeResults = $db->resultSet();

    if (!empty($shadeResults)) {
        $shades = $shadeResults;
    }
} catch (PDOException $e) {
    // Table doesn't exist, fall back to color field
    $shadeResults = [];
}

// Fallback: Get shades from product color field (for cosmetics)
if (empty($shades) && !empty($product['color']) && strpos($product['color'], '/') !== false) {
    $shadeNames = array_map('trim', explode('/', $product['color']));
    foreach ($shadeNames as $name) {
        $shades[] = ['shade_name' => $name, 'shade_color_code' => null];
    }
}

// Get product variants with Shade 1, Shade 2, and Size with pricing
$productVariants = [];
$variantSizes = [];
$variantShade1 = [];
$variantShade2 = [];
try {
    $db->query("SELECT pvs.*, 
                ps1.id as shade1_id, ps1.shade_name as shade1_name, ps1.shade_color_code as shade1_color,
                ps2.id as shade2_id, ps2.shade_name as shade2_name, ps2.shade_color_code as shade2_color,
                psz.id as size_id, psz.size_name, psz.size_value
               FROM product_variant_shades pvs
               LEFT JOIN product_shades ps1 ON pvs.shade_1_id = ps1.id
               LEFT JOIN product_shades ps2 ON pvs.shade_2_id = ps2.id
               LEFT JOIN product_sizes psz ON pvs.size_id = psz.id
               WHERE pvs.product_id = :product_id AND pvs.is_active = 1
               ORDER BY psz.sort_order, ps1.shade_name, ps2.shade_name");
    $db->bind(':product_id', $product['id']);
    $productVariants = $db->resultSet();

    // Organize variants for display
    foreach ($productVariants as $variant) {
        // Collect sizes
        if ($variant['size_id'] && !isset($variantSizes[$variant['size_id']])) {
            $variantSizes[$variant['size_id']] = [
                'id' => $variant['size_id'],
                'name' => $variant['size_name'],
                'value' => $variant['size_value']
            ];
        }
        // Collect shade 1 options
        if ($variant['shade1_id'] && !isset($variantShade1[$variant['shade1_id']])) {
            $variantShade1[$variant['shade1_id']] = [
                'id' => $variant['shade1_id'],
                'name' => $variant['shade1_name'],
                'color' => $variant['shade1_color']
            ];
        }
        // Collect shade 2 options
        if ($variant['shade2_id'] && !isset($variantShade2[$variant['shade2_id']])) {
            $variantShade2[$variant['shade2_id']] = [
                'id' => $variant['shade2_id'],
                'name' => $variant['shade2_name'],
                'color' => $variant['shade2_color']
            ];
        }
    }
} catch (Exception $e) {
    // Table might not exist
    $productVariants = [];
}

include 'includes/header.php';
?>

<!-- Breadcrumb -->
<section class="breadcrumb-section">
    <div class="container">
        <div class="breadcrumb">
            <a href="index.php">Home</a>
            <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
            <a href="shop.php">Shop</a>
            <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
            <?php if ($product['category_slug']): ?>
            <a href="shop.php?category=<?php echo $product['category_slug']; ?>"><?php echo $product['category_name']; ?></a>
            <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
            <?php endif; ?>
            <span class="breadcrumb-current"><?php echo $product['name']; ?></span>
        </div>
    </div>
</section>

<!-- Product Details -->
<section class="section">
    <div class="container">
        <div class="row">
            <!-- Product Images & Videos Gallery -->
            <div class="col-lg-6">
                <div class="product-images">
                    <div class="product-image-main">
                        <div class="product-image-zoom" id="mainMediaContainer">
                            <?php if (!empty($gallery) && $gallery[0]['type'] === 'video'): ?>
                            <video controls class="product-main-video" id="mainVideo" style="width: 100%; max-height: 500px;">
                                <source src="<?php echo $gallery[0]['path']; ?>" type="video/mp4">
                                Your browser does not support the video tag.
                            </video>
                            <?php else: ?>
                            <img src="<?php echo getProductImageUrl($gallery[0]['path'] ?? 'product-default.jpg'); ?>" alt="<?php echo $product['name']; ?>" class="product-main-image" id="mainImage">
                            <?php endif; ?>
                        </div>
                        <?php if ($product['sale_price'] && $product['sale_price'] < $product['price']): ?>
                        <span class="product-badge sale">Sale</span>
                        <?php endif; ?>
                    </div>

                    <?php if (count($gallery) > 1): ?>
                    <div class="product-image-thumbnails">
                        <?php foreach ($gallery as $index => $item): ?>
                        <?php if ($item['type'] === 'video'): ?>
                        <div class="product-thumbnail video-thumbnail <?php echo $index === 0 ? 'active' : ''; ?>" data-type="video" data-video="<?php echo $item['path']; ?>" data-index="<?php echo $index; ?>">
                            <img src="<?php echo $item['thumbnail'] ? getProductImageUrl($item['thumbnail']) : 'https://img.icons8.com/color/96/video.png'; ?>" alt="Video <?php echo $index + 1; ?>">
                            <div class="video-play-icon"><i class="fas fa-play-circle"></i></div>
                        </div>
                        <?php else: ?>
                        <div class="product-thumbnail <?php echo $index === 0 ? 'active' : ''; ?>" data-type="image" data-image="<?php echo getProductImageUrl($item['path']); ?>" data-index="<?php echo $index; ?>">
                            <img src="<?php echo getProductImageUrl($item['path']); ?>" alt="<?php echo $product['name']; ?> - <?php echo $index + 1; ?>">
                        </div>
                        <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Product Info -->
            <div class="col-lg-6">
                <div class="product-info">
                    <span class="product-category"><?php echo $product['category_name']; ?></span>
                    <h1 class="product-title"><?php echo $product['name']; ?></h1>
                    
                    <div class="product-rating">
                        <?php echo getStarRating($product['rating']); ?>
                        <span class="rating-count"><?php echo $product['review_count']; ?> Reviews</span>
                    </div>
                    
                    <div class="product-price">
                        <?php if ($product['sale_price'] && $product['sale_price'] < $product['price']): ?>
                        <span class="current-price"><?php echo formatPrice($product['sale_price']); ?></span>
                        <span class="original-price"><?php echo formatPrice($product['price']); ?></span>
                        <span class="discount">Save <?php echo round((1 - $product['sale_price'] / $product['price']) * 100); ?>%</span>
                        <?php else: ?>
                        <span class="current-price"><?php echo formatPrice($product['price']); ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="product-short-description">
                        <?php echo $product['short_description']; ?>
                    </div>

                <div class="product-meta">
                    <div class="meta-item">
                        <span class="label">SKU:</span>
                        <span class="value"><?php echo $product['sku']; ?></span>
                    </div>
                        <div class="meta-item">
                            <span class="label">Availability:</span>
                            <span class="value <?php echo $product['stock_status'] === 'in_stock' ? 'in-stock' : 'out-of-stock'; ?>" id="stock-status">
                                <?php echo $product['stock_status'] === 'in_stock' ? 'In Stock' : 'Out of Stock'; ?>
                            </span>
                        </div>
                        <?php if ($product['brand']): ?>
                        <div class="meta-item">
                            <span class="label">Brand:</span>
                            <span class="value"><?php echo $product['brand']; ?></span>
                        </div>
                        <?php endif; ?>
                    </div>

                    <form class="product-add-to-cart" action="cart.php" method="POST" id="product-form">
                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                        <input type="hidden" name="variant_id" id="variant-id" value="">
                        <input type="hidden" name="selected_shade" id="selected-shade" value="">

                        <!-- Dynamic Price Display -->
                        <div class="variant-price-display mb-3" id="variantPriceDisplay" style="display: none;">
                            <span class="current-price" id="variantPrice"></span>
                            <span class="original-price text-muted text-decoration-line-through" id="variantBasePrice"></span>
                        </div>

                        <!-- Size Selection -->
                        <?php if (!empty($variantSizes)): ?>
                        <div class="product-option-group">
                            <label class="option-label">
                                Size: <span id="selected-size-name" class="selected-option">Select a size</span>
                            </label>
                            <div class="size-selector">
                                <?php foreach ($variantSizes as $sizeId => $size): ?>
                                <button type="button" class="size-btn"
                                        data-size-id="<?php echo $sizeId; ?>"
                                        data-size-name="<?php echo htmlspecialchars($size['name']); ?>"
                                        onclick="selectVariantSize(this, '<?php echo $sizeId; ?>', '<?php echo htmlspecialchars($size['value']); ?>')">
                                    <?php echo htmlspecialchars($size['value']); ?>
                                </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Shade 1 Selection -->
                        <?php if (!empty($variantShade1)): ?>
                        <div class="product-option-group">
                            <label class="option-label">
                                Shade 1: <span id="selected-shade1-name" class="selected-option">Select shade</span>
                            </label>
                            <div class="shade-selector">
                                <?php foreach ($variantShade1 as $shadeId => $shade): ?>
                                <button type="button" class="shade-btn"
                                        data-shade-id="<?php echo $shadeId; ?>"
                                        data-shade-name="<?php echo htmlspecialchars($shade['name']); ?>"
                                        data-shade-color="<?php echo $shade['color']; ?>"
                                        onclick="selectVariantShade1(this, '<?php echo $shadeId; ?>', '<?php echo htmlspecialchars($shade['name']); ?>')">
                                    <span class="shade-color-dot" style="background: <?php echo $shade['color']; ?>"></span>
                                    <?php echo htmlspecialchars($shade['name']); ?>
                                </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Shade 2 Selection -->
                        <?php if (!empty($variantShade2)): ?>
                        <div class="product-option-group">
                            <label class="option-label">
                                Shade 2: <span id="selected-shade2-name" class="selected-option">Select shade</span>
                            </label>
                            <div class="shade-selector">
                                <?php foreach ($variantShade2 as $shadeId => $shade): ?>
                                <button type="button" class="shade-btn shade2-btn"
                                        data-shade2-id="<?php echo $shadeId; ?>"
                                        data-shade2-name="<?php echo htmlspecialchars($shade['name']); ?>"
                                        data-shade2-color="<?php echo $shade['color']; ?>"
                                        onclick="selectVariantShade2(this, '<?php echo $shadeId; ?>', '<?php echo htmlspecialchars($shade['name']); ?>')">
                                    <span class="shade-color-dot" style="background: <?php echo $shade['color']; ?>"></span>
                                    <?php echo htmlspecialchars($shade['name']); ?>
                                </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Legacy Shade Support (for backward compatibility) -->
                        <?php if (!empty($shades) && empty($variantShade1)): ?>
                        <div class="product-option-group">
                            <label class="option-label">
                                Shade: <span id="selected-shade-name" class="selected-option">
                                    <?php echo isset($shades[0]['shade_name']) ? htmlspecialchars($shades[0]['shade_name']) : htmlspecialchars($shades[0]); ?>
                                </span>
                            </label>
                            <div class="shade-selector">
                                <?php foreach ($shades as $index => $shade):
                                    $shadeName = is_array($shade) ? $shade['shade_name'] : $shade;
                                    $shadeColor = is_array($shade) ? ($shade['shade_color_code'] ?? null) : null;
                                    $isActive = $index === 0 ? 'active' : '';
                                ?>
                                <button type="button" class="shade-btn <?php echo $isActive; ?>"
                                        data-shade="<?php echo htmlspecialchars($shadeName); ?>"
                                        data-shade-color="<?php echo $shadeColor ?? ''; ?>"
                                        onclick="selectShade(this)">
                                    <?php if ($shadeColor): ?>
                                    <span class="shade-color-dot" style="background: <?php echo $shadeColor; ?>"></span>
                                    <?php endif; ?>
                                    <?php echo htmlspecialchars($shadeName); ?>
                                </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="quantity-wrapper">
                            <label>Quantity:</label>
                            <div class="quantity-selector">
                                <button type="button" class="quantity-decrease">-</button>
                                <input type="number" name="quantity" value="1" min="1" max="<?php echo $product['quantity']; ?>" id="quantity-input">
                                <button type="button" class="quantity-increase">+</button>
                            </div>
                        </div>

                        <div class="product-actions">
                            <button type="button" name="add_to_cart" class="btn btn-primary btn-lg add-to-cart-btn" data-product-id="<?php echo $product['id']; ?>" <?php echo $product['stock_status'] !== 'in_stock' ? 'disabled' : ''; ?>>
                                <i class="fas fa-shopping-bag"></i> Add to Cart
                            </button>
                            <a href="#" class="btn btn-outline add-to-wishlist <?php echo $inWishlist ? 'active' : ''; ?>" data-product-id="<?php echo $product['id']; ?>">
                                <i class="<?php echo $inWishlist ? 'fas' : 'far'; ?> fa-heart"></i>
                            </a>
                        </div>
                    </form>
                    
                    <div class="product-share">
                        <span>Share:</span>
                        <a href="#" class="share-facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="share-twitter"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="share-pinterest"><i class="fab fa-pinterest-p"></i></a>
                        <a href="#" class="share-email"><i class="fas fa-envelope"></i></a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Product Sections - All Visible -->
        <div class="product-sections-wrapper">

            <!-- Description Section -->
            <section class="product-section">
                <h3 class="section-heading"><i class="fas fa-info-circle"></i> Description</h3>
                <div class="product-description">
                    <?php echo nl2br($product['description']); ?>
                </div>
            </section>

            <!-- Specifications Section -->
            <section class="product-section">
                <h3 class="section-heading"><i class="fas fa-list-alt"></i> Specifications</h3>
                <table class="specifications-table">
                    <?php if (!empty($productSpecifications)): ?>
                        <?php foreach ($productSpecifications as $spec): ?>
                        <tr>
                            <th><?php echo htmlspecialchars($spec['display_name']); ?></th>
                            <td><?php echo htmlspecialchars($spec['value']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="2" style="text-align: center; color: #666;">No specifications available for this product.</td>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <th>SKU</th>
                        <td><?php echo $product['sku']; ?></td>
                    </tr>
                </table>
            </section>

            <!-- Reviews Section -->
            <section class="product-section">
                <h3 class="section-heading"><i class="fas fa-star"></i> Customer Reviews (<?php echo count($reviews); ?>)</h3>
                <?php if ($reviewsError): ?>
                <div class="alert alert-danger" style="padding: 15px; background: #f8d7da; color: #721c24; border-radius: 8px; margin-bottom: 20px;">
                    <strong>Debug:</strong> <?php echo $reviewsError; ?>
                </div>
                <?php endif; ?>
                <?php if (isset($_SESSION['review_debug'])): ?>
                <div class="alert alert-info" style="padding: 15px; background: #d1ecf1; color: #0c5460; border-radius: 8px; margin-bottom: 20px;">
                    <strong>Review Debug:</strong> <?php echo $_SESSION['review_debug']; unset($_SESSION['review_debug']); ?>
                </div>
                <?php endif; ?>
                <!-- Debug: Raw count: <?php echo $rawReviewCount; ?>, Filtered count: <?php echo count($reviews); ?> -->
                <?php if ($rawReviewCount > 0 && count($reviews) === 0): ?>
                <div class="alert alert-warning" style="padding: 15px; background: #fff3cd; color: #856404; border-radius: 8px; margin-bottom: 20px;">
                    <strong>Note:</strong> <?php echo $rawReviewCount; ?> review(s) exist but may not be approved yet.
                </div>
                <?php endif; ?>
                <div class="reviews-wrapper">
                    <div class="row">
                        <div class="col-lg-6">
                            <?php if (count($reviews) > 0): ?>
                            <div class="reviews-list">
                                <?php foreach ($reviews as $review): ?>
                                <div class="review-item">
                                    <div class="review-header">
                                        <div class="reviewer-info">
                                            <img src="<?php echo $review['avatar'] ? getProductImageUrl($review['avatar']) : 'https://ui-avatars.com/api/?name=' . urlencode($review['first_name'] . '+' . $review['last_name']) . '&background=8B1E3F&color=fff'; ?>" alt="<?php echo $review['first_name']; ?>" class="reviewer-avatar">
                                            <div>
                                                <span class="reviewer-name"><?php echo $review['first_name'] . ' ' . $review['last_name']; ?></span>
                                                <span class="review-date"><?php echo date('M d, Y', strtotime($review['created_at'])); ?></span>
                                            </div>
                                        </div>
                                        <div class="review-rating">
                                            <?php echo getStarRating($review['rating']); ?>
                                        </div>
                                    </div>
                                    <?php if ($review['title']): ?>
                                    <h4 class="review-title"><?php echo $review['title']; ?></h4>
                                    <?php endif; ?>
                                    <p class="review-text"><?php echo $review['comment']; ?></p>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php else: ?>
                            <p class="no-reviews">No reviews yet. Be the first to review this product!</p>
                            <?php endif; ?>
                        </div>

                        <div class="col-lg-6">
                            <div class="review-form-wrapper">
                                <h4>Write a Review</h4>
                                <?php if (isLoggedIn()): ?>
                                <form class="review-form" method="POST">
                                    <div class="form-group">
                                        <label>Your Rating *</label>
                                        <div class="rating-input">
                                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                            <input type="radio" name="rating" id="star<?php echo $i; ?>" value="<?php echo $i; ?>" required <?php echo ($userReview && $userReview['rating'] == $i) ? 'checked' : ''; ?>>
                                            <label for="star<?php echo $i; ?>"><i class="fas fa-star"></i></label>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label>Review Title</label>
                                        <input type="text" name="title" value="<?php echo $userReview ? htmlspecialchars($userReview['title']) : ''; ?>" placeholder="Summarize your experience">
                                    </div>
                                    <div class="form-group">
                                        <label>Your Review *</label>
                                        <textarea name="comment" rows="5" placeholder="Share your thoughts about this product" required><?php echo $userReview ? htmlspecialchars($userReview['comment']) : ''; ?></textarea>
                                    </div>
                                    <button type="submit" name="submit_review" class="btn btn-primary"><?php echo $userReview ? 'Update Review' : 'Submit Review'; ?></button>
                                </form>
                                <?php else: ?>
                                <p>Please <a href="login.php">login</a> to write a review.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

        </div>
        
        <!-- Related Products -->
        <?php if (count($relatedProducts) > 0): ?>
        <div class="related-products">
            <h2 class="section-title">Related Products</h2>
            <div class="products-grid">
                <?php foreach ($relatedProducts as $related): ?>
                <div class="product-card">
                    <div class="product-card-image">
                        <img src="<?php echo getProductImageUrl($related['featured_image']); ?>" alt="<?php echo $related['name']; ?>">
                        <div class="product-card-actions">
                            <?php 
                            $isInWishlist = isLoggedIn() && $related['wishlist_id'];
                            $wishlistAction = $isInWishlist ? 'remove' : 'add';
                            $wishlistTitle = $isInWishlist ? 'Remove from Wishlist' : 'Add to Wishlist';
                            ?>
                            <a href="<?php echo isLoggedIn() ? 'wishlist.php?action=' . $wishlistAction . '&product_id=' . $related['id'] : 'login.php?redirect=wishlist.php'; ?>" class="product-card-action add-to-wishlist <?php echo $isInWishlist ? 'active' : ''; ?>" title="<?php echo $wishlistTitle; ?>">
                                <i class="fa<?php echo $isInWishlist ? 's' : 'r'; ?> fa-heart"></i>
                            </a>
                            <a href="<?php echo getProductUrl($related['slug']); ?>" class="product-card-action" title="View Product">
                                <i class="fas fa-eye"></i>
                            </a>
                        </div>
                        <a href="#" class="product-card-quickview add-to-cart" data-product-id="<?php echo $related['id']; ?>">Add to Cart</a>
                    </div>
                    <div class="product-card-content">
                        <span class="product-card-category"><?php echo $related['category_name']; ?></span>
                        <h3 class="product-card-title">
                            <a href="<?php echo getProductUrl($related['slug']); ?>"><?php echo $related['name']; ?></a>
                        </h3>
                        <div class="product-card-price">
                            <?php if ($related['sale_price'] && $related['sale_price'] < $related['price']): ?>
                            <span class="current"><?php echo formatPrice($related['sale_price']); ?></span>
                            <span class="original"><?php echo formatPrice($related['price']); ?></span>
                            <?php else: ?>
                            <span class="current"><?php echo formatPrice($related['price']); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<style>
/* CSS Variables for Product Page */
:root {
    --color-maroon: #8B1E3F;
    --color-maroon-dark: #6B1530;
    --color-gold: #C9A227;
}

/* Product Page Styles */
.product-images {
    position: sticky;
    top: 160px;
}

.product-image-main {
    position: relative;
    background: var(--color-off-white);
    margin-bottom: 15px;
    overflow: hidden;
}

.product-image-zoom {
    overflow: hidden;
}

.product-image-zoom img {
    width: 100%;
    height: auto;
    transition: transform 0.5s ease;
}

.product-badge {
    position: absolute;
    top: 15px;
    left: 15px;
    background: var(--color-gold);
    color: var(--color-white);
    padding: 8px 16px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.product-image-thumbnails {
    display: flex;
    gap: 10px;
}

.product-thumbnail {
    width: 80px;
    height: 80px;
    background: var(--color-off-white);
    cursor: pointer;
    border: 2px solid transparent;
    overflow: hidden;
}

.product-thumbnail.active,
.product-thumbnail:hover {
    border-color: var(--color-gold);
}

.product-thumbnail img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

/* Video Thumbnail Styles */
.video-thumbnail {
    position: relative;
}

.video-thumbnail .video-play-icon {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    font-size: 24px;
    color: white;
    background: rgba(0,0,0,0.6);
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.video-thumbnail .video-play-icon i {
    font-size: 20px;
}

.product-main-video {
    width: 100%;
    max-height: 500px;
    border-radius: 10px;
}

/* Reviewer Avatar */
.reviewer-avatar {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    object-fit: cover;
    margin-right: 15px;
}

.reviewer-info {
    display: flex;
    flex-direction: row;
    align-items: center;
}

.product-info {
    padding-left: 30px;
}

.product-category {
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 2px;
    color: var(--color-gold);
    margin-bottom: 10px;
    display: block;
}

.product-title {
    font-size: 2.5rem;
    margin-bottom: 15px;
}

.product-rating {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
    color: var(--color-gold);
}

.rating-count {
    color: var(--color-gray);
    font-size: 13px;
}

.product-price {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
}

.current-price {
    font-size: 2rem;
    font-weight: 600;
    color: var(--color-black);
}

.original-price {
    font-size: 1.25rem;
    color: var(--color-gray-light);
    text-decoration: line-through;
}

.discount {
    background: var(--color-gold);
    color: var(--color-white);
    padding: 5px 12px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
}

.product-short-description {
    color: var(--color-gray);
    line-height: 1.8;
    margin-bottom: 25px;
    padding-bottom: 25px;
    border-bottom: 1px solid var(--color-gray-lighter);
}

.product-meta {
    margin-bottom: 25px;
}

.meta-item {
    display: flex;
    gap: 10px;
    margin-bottom: 10px;
    font-size: 13px;
}

.meta-item .label {
    color: var(--color-gray);
    min-width: 80px;
}

.meta-item .value {
    color: var(--color-charcoal);
    font-weight: 500;
}

.meta-item .in-stock {
    color: #28a745;
}

.meta-item .out-of-stock {
    color: #dc3545;
}

.quantity-wrapper {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
}

.quantity-wrapper label {
    font-size: 13px;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.quantity-selector {
    display: flex;
    align-items: center;
    border: 1px solid var(--color-gray-lighter);
}

.quantity-selector button {
    width: 40px;
    height: 45px;
    background: var(--color-off-white);
    border: none;
    font-size: 16px;
    transition: var(--transition-fast);
}

.quantity-selector button:hover {
    background: var(--color-gold);
    color: var(--color-white);
}

.quantity-selector input {
    width: 60px;
    height: 45px;
    border: none;
    text-align: center;
    font-weight: 600;
}

.product-actions {
    display: flex;
    gap: 15px;
    margin-bottom: 30px;
}

.product-actions .btn-primary {
    flex: 1;
}

.product-actions .btn-outline {
    width: 60px;
    padding: 0;
}

.product-actions .btn-outline.active {
    background: var(--color-gold);
    border-color: var(--color-gold);
    color: var(--color-white);
}

.product-share {
    display: flex;
    align-items: center;
    gap: 15px;
    padding-top: 25px;
    border-top: 1px solid var(--color-gray-lighter);
}

.product-share span {
    font-size: 13px;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.product-share a {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--color-off-white);
    color: var(--color-charcoal);
    transition: var(--transition-fast);
}

.product-share a:hover {
    background: var(--color-gold);
    color: var(--color-white);
}

/* Product Tabs */
.product-tabs-wrapper {
    margin-top: 80px;
    padding-top: 50px;
    border-top: 1px solid var(--color-gray-lighter);
}

.product-tabs-nav {
    display: flex;
    gap: 40px;
    border-bottom: 1px solid var(--color-gray-lighter);
    margin-bottom: 40px;
}

.product-tabs-nav li a {
    display: block;
    padding: 15px 0;
    font-size: 14px;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 2px;
    color: var(--color-gray);
    position: relative;
}

.product-tabs-nav li a::after {
    content: '';
    position: absolute;
    bottom: -1px;
    left: 0;
    width: 0;
    height: 2px;
    background: var(--color-gold);
    transition: var(--transition-medium);
}

.product-tabs-nav li.active a,
.product-tabs-nav li a:hover {
    color: var(--color-black);
}

.product-tabs-nav li.active a::after {
    width: 100%;
}

.tab-pane {
    display: none;
}

.tab-pane.active {
    display: block;
}

/* Product Sections - Stacked Layout */
.product-sections-wrapper {
    margin-top: 60px;
}

.product-section {
    margin-bottom: 50px;
    padding-bottom: 40px;
    border-bottom: 1px solid var(--color-gray-lighter);
}

.product-section:last-child {
    border-bottom: none;
}

.section-heading {
    font-size: 1.5rem;
    color: var(--color-charcoal);
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid var(--color-primary);
    display: flex;
    align-items: center;
    gap: 10px;
}

.section-heading i {
    color: var(--color-primary);
}

.product-description {
    line-height: 1.8;
    color: var(--color-gray);
}

.specifications-table {
    width: 100%;
    max-width: 600px;
}

.specifications-table th,
.specifications-table td {
    padding: 15px 20px;
    text-align: left;
    border-bottom: 1px solid var(--color-gray-lighter);
}

.specifications-table th {
    font-weight: 500;
    color: var(--color-charcoal);
    width: 150px;
}

.specifications-table td {
    color: var(--color-gray);
}

/* Reviews */
.reviews-list {
    margin-top: 30px;
}

.review-item {
    padding: 25px 0;
    border-bottom: 1px solid var(--color-gray-lighter);
}

.review-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.reviewer-info {
    display: flex;
    flex-direction: column;
}

.reviewer-name {
    font-weight: 600;
    color: var(--color-charcoal);
}

.review-date {
    font-size: 12px;
    color: var(--color-gray-light);
}

.review-rating {
    color: var(--color-gold);
}

.review-title {
    font-size: 16px;
    margin-bottom: 10px;
}

.review-text {
    color: var(--color-gray);
    line-height: 1.6;
}

.no-reviews {
    color: var(--color-gray);
    margin-top: 20px;
}

.review-form-wrapper {
    background: var(--color-off-white);
    padding: 30px;
}

.review-form-wrapper h3 {
    margin-bottom: 25px;
}

.review-form .form-group {
    margin-bottom: 20px;
}

.review-form label {
    display: block;
    font-size: 13px;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 10px;
}

.rating-input {
    display: flex;
    flex-direction: row-reverse;
    justify-content: flex-end;
    gap: 5px;
}

.rating-input input {
    display: none;
}

.rating-input label {
    cursor: pointer;
    color: var(--color-gray-lighter);
    font-size: 20px;
    margin: 0;
}

.rating-input input:checked ~ label,
.rating-input label:hover,
.rating-input label:hover ~ label {
    color: var(--color-gold);
}

/* Related Products */
.related-products {
    margin-top: 80px;
    padding-top: 50px;
    border-top: 1px solid var(--color-gray-lighter);
}

@media (max-width: 992px) {
    .product-info {
        padding-left: 0;
        margin-top: 40px;
    }
    
    .product-images {
        position: static;
    }
    
    .product-title {
        font-size: 1.75rem;
    }
}

/* ==========================================
   SHADE, COLOR & SIZE SELECTORS
   Like Rhode Lip Tint Style
   ========================================== */

.product-option-group {
    margin-bottom: 25px;
}

.option-label {
    display: block;
    font-size: 14px;
    font-weight: 600;
    color: var(--color-black);
    margin-bottom: 12px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.selected-option {
    color: var(--color-dark-gray);
    font-weight: 500;
    text-transform: none;
    margin-left: 8px;
}

/* Shade Selector - Pill Buttons */
.shade-selector {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.shade-btn {
    padding: 10px 20px;
    border: 1px solid var(--color-light-gray);
    border-radius: 25px;
    background: white;
    font-size: 13px;
    font-weight: 500;
    color: var(--color-dark-gray);
    cursor: pointer;
    transition: all 0.3s ease;
    white-space: nowrap;
}

.shade-btn:hover {
    border-color: var(--color-maroon);
    color: var(--color-maroon);
}

.shade-btn.active {
    background: var(--color-maroon);
    border-color: var(--color-maroon);
    color: white;
}

.shade-btn .shade-color-dot {
    display: inline-block;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    margin-right: 8px;
    border: 1px solid rgba(0,0,0,0.1);
    vertical-align: middle;
}

.shade-btn.active .shade-color-dot {
    border-color: rgba(255,255,255,0.3);
}

/* Color Selector - Circular Buttons */
.color-selector {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}

.color-btn {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    border: 2px solid transparent;
    cursor: pointer;
    position: relative;
    transition: all 0.3s ease;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.color-btn:hover {
    transform: scale(1.1);
    box-shadow: 0 3px 8px rgba(0,0,0,0.2);
}

.color-btn.active {
    border-color: var(--color-maroon);
    transform: scale(1.15);
    box-shadow: 0 0 0 3px rgba(139, 30, 63, 0.2);
}

.color-btn .color-check {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    opacity: 0;
    transition: opacity 0.3s ease;
    color: white;
    font-size: 14px;
    text-shadow: 0 1px 3px rgba(0,0,0,0.5);
}

.color-btn.active .color-check {
    opacity: 1;
}

/* Size Selector - Rounded Rectangle Buttons */
.size-selector {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.size-btn {
    min-width: 60px;
    padding: 12px 18px;
    border: 1px solid var(--color-light-gray);
    border-radius: 8px;
    background: white;
    font-size: 14px;
    font-weight: 500;
    color: var(--color-dark-gray);
    cursor: pointer;
    transition: all 0.3s ease;
}

.size-btn:hover {
    border-color: var(--color-maroon);
    color: var(--color-maroon);
}

.size-btn.active {
    background: var(--color-maroon);
    border-color: var(--color-maroon);
    color: white;
}

.size-btn:disabled,
.size-btn.out-of-stock {
    opacity: 0.4;
    cursor: not-allowed;
    background: var(--color-off-white);
}

/* Responsive */
@media (max-width: 768px) {
    .shade-selector,
    .color-selector,
    .size-selector {
        gap: 8px;
    }

    .shade-btn {
        padding: 8px 16px;
        font-size: 12px;
    }

    .color-btn {
        width: 36px;
        height: 36px;
    }

    .size-btn {
        min-width: 50px;
        padding: 10px 14px;
        font-size: 13px;
    }
}
</style>

<script>
// Shade Selection
function selectShade(btn) {
    // Remove active from all shade buttons
    document.querySelectorAll('.shade-btn').forEach(b => b.classList.remove('active'));
    // Add active to clicked button
    btn.classList.add('active');
    // Update selected shade name
    document.getElementById('selected-shade-name').textContent = btn.dataset.shade;
    // Update hidden input
    document.getElementById('selected-shade').value = btn.dataset.shade;
}

// Color Selection
function selectColor(btn, colorId, colorName) {
    // Remove active from all color buttons
    document.querySelectorAll('.color-btn').forEach(b => b.classList.remove('active'));
    // Add active to clicked button
    btn.classList.add('active');
    // Update selected color name
    document.getElementById('selected-color-name').textContent = colorName;
    // Update hidden input if needed
    checkVariantSelection();
}

// Size Selection
function selectSize(btn, sizeId, sizeName) {
    // Remove active from all size buttons
    document.querySelectorAll('.size-btn').forEach(b => b.classList.remove('active'));
    // Add active to clicked button
    btn.classList.add('active');
    // Update selected size name
    document.getElementById('selected-size-name').textContent = sizeName;
    // Check variant availability
    checkVariantSelection();
}

// Check if variant combination is selected
function checkVariantSelection() {
    const selectedColor = document.querySelector('.color-btn.active');
    const selectedSize = document.querySelector('.size-btn.active');

    if (selectedColor && selectedSize) {
        // Find matching variant
        const colorId = selectedColor.dataset.colorId;
        const sizeId = selectedSize.dataset.sizeId;

        // Update variant ID for cart
        document.getElementById('variant-id').value = colorId + '-' + sizeId;

        // Update stock status based on variant (you can enhance this with AJAX)
        document.getElementById('stock-status').textContent = 'In Stock';
        document.getElementById('stock-status').className = 'value in-stock';
    }
}

// Auto-select first options
window.addEventListener('DOMContentLoaded', function() {
    // Select first shade if exists
    const firstShade = document.querySelector('.shade-btn');
    if (firstShade && !firstShade.classList.contains('active')) {
        firstShade.click();
    }
});

// ==========================================
// NEW VARIANT-BASED SELECTION WITH DYNAMIC PRICING
// ==========================================

// Variant data from PHP
const productVariants = <?php echo json_encode($productVariants); ?>;
const basePrice = <?php echo $product['price']; ?>;
const baseSalePrice = <?php echo $product['sale_price'] ?? 'null'; ?>;

let selectedSizeId = null;
let selectedShade1Id = null;
let selectedShade2Id = null;

// Format price with Rs.
function formatPrice(price) {
    return 'Rs. ' + parseFloat(price).toFixed(2);
}

// Update price display based on selected variant
function updateVariantPrice() {
    if (!selectedSizeId && !selectedShade1Id && !selectedShade2Id) {
        // No selection - show base price
        document.getElementById('variantPriceDisplay').style.display = 'none';
        return;
    }

    // Find matching variant
    let matchingVariant = null;
    for (const variant of productVariants) {
        const sizeMatch = !selectedSizeId || variant.size_id == selectedSizeId;
        const shade1Match = !selectedShade1Id || variant.shade_1_id == selectedShade1Id;
        const shade2Match = !selectedShade2Id || variant.shade_2_id == selectedShade2Id;

        if (sizeMatch && shade1Match && shade2Match) {
            matchingVariant = variant;
            break;
        }
    }

    const priceDisplay = document.getElementById('variantPriceDisplay');
    const priceElement = document.getElementById('variantPrice');
    const basePriceElement = document.getElementById('variantBasePrice');

    if (matchingVariant) {
        // Show variant price
        priceDisplay.style.display = 'block';

        const variantPrice = parseFloat(matchingVariant.variant_price);
        const variantSalePrice = matchingVariant.variant_sale_price ? parseFloat(matchingVariant.variant_sale_price) : null;

        if (variantSalePrice && variantSalePrice < variantPrice) {
            priceElement.innerHTML = '<span class="text-danger">' + formatPrice(variantSalePrice) + '</span>';
            basePriceElement.textContent = formatPrice(variantPrice);
            basePriceElement.style.display = 'inline';
        } else {
            priceElement.textContent = formatPrice(variantPrice);
            basePriceElement.style.display = 'none';
        }

        // Update hidden inputs
        document.getElementById('variant-id').value = matchingVariant.id;
    } else {
        // Show base price
        priceDisplay.style.display = 'none';
    }
}

// Select Size
function selectVariantSize(btn, sizeId, sizeValue) {
    // Remove active from all size buttons
    document.querySelectorAll('.size-btn').forEach(b => b.classList.remove('active'));
    // Add active to clicked button
    btn.classList.add('active');
    // Update selected size name
    document.getElementById('selected-size-name').textContent = sizeValue;
    // Update state
    selectedSizeId = sizeId;
    // Update price
    updateVariantPrice();
}

// Select Shade 1
function selectVariantShade1(btn, shadeId, shadeName) {
    // Remove active from shade1 buttons only (not shade2)
    document.querySelectorAll('.shade-btn:not(.shade2-btn)').forEach(b => b.classList.remove('active'));
    // Add active to clicked button
    btn.classList.add('active');
    // Update selected shade name
    document.getElementById('selected-shade1-name').textContent = shadeName;
    // Update hidden input
    document.getElementById('selected-shade').value = shadeName;
    // Update state
    selectedShade1Id = shadeId;
    // Update price
    updateVariantPrice();
}

// Select Shade 2
function selectVariantShade2(btn, shadeId, shadeName) {
    // Remove active from shade2 buttons only
    document.querySelectorAll('.shade2-btn').forEach(b => b.classList.remove('active'));
    // Add active to clicked button
    btn.classList.add('active');
    // Update selected shade name
    document.getElementById('selected-shade2-name').textContent = shadeName;
    // Update state
    selectedShade2Id = shadeId;
    // Update price
    updateVariantPrice();
}

// ==========================================
// PRODUCT GALLERY - IMAGES & VIDEOS
// ==========================================

// Handle thumbnail clicks for images and videos
document.addEventListener('DOMContentLoaded', function() {
    const thumbnails = document.querySelectorAll('.product-thumbnail');
    const mainContainer = document.getElementById('mainMediaContainer');

    thumbnails.forEach(thumb => {
        thumb.addEventListener('click', function() {
            const type = this.dataset.type;

            // Update active state
            thumbnails.forEach(t => t.classList.remove('active'));
            this.classList.add('active');

            if (type === 'video') {
                const videoPath = this.dataset.video;
                mainContainer.innerHTML = `
                    <video controls class="product-main-video" id="mainVideo" style="width: 100%; max-height: 500px;">
                        <source src="${videoPath}" type="video/mp4">
                        Your browser does not support the video tag.
                    </video>
                `;
            } else {
                const imagePath = this.dataset.image;
                mainContainer.innerHTML = `
                    <img src="${imagePath}" alt="Product Image" class="product-main-image" id="mainImage">
                `;
            }
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>
