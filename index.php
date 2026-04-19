<?php
/**
 * AURELIA - Home Page
 * Cosmetics, Undergarments & Baskets Store
 */
require_once 'includes/config.php';

$pageTitle = 'Cosmetics, Undergarments & Baskets - Pakistan\'s Trusted Store';
$currentPage = 'home';

// Get banners
$db->query("SELECT * FROM banners WHERE position = 'home_main' AND is_active = 1 ORDER BY sort_order");
$banners = $db->resultSet();

// Get main categories (Shop by Category) - Show parent categories only
$db->query("SELECT c.*, COUNT(p.id) as product_count 
            FROM categories c 
            LEFT JOIN products p ON c.id = p.category_id AND p.is_active = 1
            WHERE c.is_active = 1 AND c.parent_id IS NULL
            GROUP BY c.id 
            ORDER BY c.sort_order 
            LIMIT 6");
$featuredCategories = $db->resultSet();

// Get featured products
$db->query("SELECT p.*, c.name as category_name, c.slug as category_slug" . 
           (isLoggedIn() ? ", w.id as wishlist_id" : "") . "
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id" . 
            (isLoggedIn() ? " LEFT JOIN wishlist w ON p.id = w.product_id AND w.user_id = " . intval($_SESSION['user_id']) : "") . "
            WHERE p.is_featured = 1 AND p.is_active = 1 
            ORDER BY p.created_at DESC 
            LIMIT 8");
$featuredProducts = $db->resultSet();

// Get new arrivals
$db->query("SELECT p.*, c.name as category_name, c.slug as category_slug" . 
           (isLoggedIn() ? ", w2.id as wishlist_id" : "") . "
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id" . 
            (isLoggedIn() ? " LEFT JOIN wishlist w2 ON p.id = w2.product_id AND w2.user_id = " . intval($_SESSION['user_id']) : "") . "
            WHERE p.is_new_arrival = 1 AND p.is_active = 1 
            ORDER BY p.created_at DESC 
            LIMIT 4");
$newArrivals = $db->resultSet();

// Get best sellers
$db->query("SELECT p.*, c.name as category_name, c.slug as category_slug" . 
           (isLoggedIn() ? ", w3.id as wishlist_id" : "") . "
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id" . 
            (isLoggedIn() ? " LEFT JOIN wishlist w3 ON p.id = w3.product_id AND w3.user_id = " . intval($_SESSION['user_id']) : "") . "
            WHERE p.is_best_seller = 1 AND p.is_active = 1 
            ORDER BY p.rating DESC 
            LIMIT 4");
$bestSellers = $db->resultSet();

// Get testimonials
$db->query("SELECT * FROM testimonials WHERE is_active = 1 ORDER BY created_at DESC LIMIT 4");
$testimonials = $db->resultSet();

// Get live product reviews
$db->query("SELECT r.*, u.first_name, u.last_name, p.name AS product_name FROM product_reviews r 
            LEFT JOIN users u ON r.user_id = u.id 
            LEFT JOIN products p ON r.product_id = p.id 
            WHERE r.is_approved = 1 
            ORDER BY r.created_at DESC 
            LIMIT 6");
$liveReviews = $db->resultSet();

// Get latest blog posts
$latestBlogs = [];
try {
    $db->query("SELECT * FROM blog_posts WHERE is_active = 1 ORDER BY created_at DESC LIMIT 3");
    $latestBlogs = $db->resultSet();
} catch (Exception $e) {
    // Table may not exist
}

// Get promo banner settings
$db->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'promo_%'");
$promoSettings = $db->resultSet();
$promo = [];
foreach ($promoSettings as $setting) {
    $promo[$setting['setting_key']] = $setting['setting_value'];
}
$promo['promo_enabled'] = isset($promo['promo_enabled']) ? $promo['promo_enabled'] : 1;
$promo['promo_subtitle'] = $promo['promo_subtitle'] ?? 'Limited Time Offer';
$promo['promo_title'] = $promo['promo_title'] ?? 'Beauty & Fashion Sale';
$promo['promo_description'] = $promo['promo_description'] ?? 'Up to 50% off on cosmetics, undergarments, and gift baskets. Shop Pakistan\'s best beauty and fashion products!';
$promo['promo_end_date'] = $promo['promo_end_date'] ?? '2025-12-31 23:59:59';
$promo['promo_button_text'] = $promo['promo_button_text'] ?? 'Shop Now';
$promo['promo_button_link'] = $promo['promo_button_link'] ?? 'shop.php?sale=1';

include 'includes/header.php';
?>

<!-- Main Content -->
<main id="main-content">
    <!-- Hero Slider -->
    <section class="hero-slider">
    <?php foreach ($banners as $index => $banner): ?>
    <div class="hero-slide <?php echo $index === 0 ? 'active' : ''; ?>">
        <div class="hero-slide-bg" style="background-image: url('<?php echo getBannerImageUrl($banner['image']); ?>');"></div>
        <div class="hero-slide-overlay"></div>
        <div class="hero-slide-content">
            <?php if ($banner['subtitle']): ?>
            <span class="hero-slide-subtitle"><?php echo $banner['subtitle']; ?></span>
            <?php endif; ?>
            <h1 class="hero-slide-title"><?php echo $banner['title']; ?></h1>
            <?php if ($banner['description']): ?>
            <p class="hero-slide-description"><?php echo $banner['description']; ?></p>
            <?php endif; ?>
            <div class="hero-slide-buttons">
                <a href="<?php echo $banner['link']; ?>" class="btn btn-outline-white"><?php echo $banner['button_text'] ?: 'Shop Now'; ?></a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    
    <!-- Slider Navigation -->
    <div class="hero-slider-nav">
        <?php foreach ($banners as $index => $banner): ?>
        <div class="hero-slider-dot <?php echo $index === 0 ? 'active' : ''; ?>" data-slide="<?php echo $index; ?>"></div>
        <?php endforeach; ?>
    </div>
    
    <!-- Slider Arrows -->
    <div class="hero-slider-arrows">
        <div class="hero-slider-arrow prev"><i class="fas fa-chevron-left"></i></div>
        <div class="hero-slider-arrow next"><i class="fas fa-chevron-right"></i></div>
    </div>
</section>

<!-- Featured Categories -->
<section class="section">
    <div class="container">
        <span class="section-subtitle">Browse</span>
        <h2 class="section-title">Our Collections</h2>
        
        <div class="categories-grid">
            <?php foreach ($featuredCategories as $category): ?>
            <div class="category-card animate-slide-up stagger-1">
                <div class="category-card-image">
                    <?php $categoryImageUrl = getCategoryImageUrl($category['image']); ?>
                    <?php if ($categoryImageUrl): ?>
                        <img src="<?php echo $categoryImageUrl; ?>" alt="<?php echo $category['name']; ?>">
                    <?php else: ?>
                        <div class="category-no-image">
                            <i class="fas fa-image"></i>
                            <span><?php echo $category['name']; ?></span>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="category-card-overlay">
                    <h3 class="category-card-title"><?php echo $category['name']; ?></h3>
                    <span class="category-card-count"><?php echo $category['product_count']; ?> Products</span>
                </div>
                <a href="shop.php?category=<?php echo $category['slug']; ?>" class="category-card-link"></a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Featured Products -->
<section class="section section-bg">
    <div class="container">
        <span class="section-subtitle">Best Sellers</span>
        <h2 class="section-title">Featured Products</h2>
        
        <div class="products-grid">
            <?php foreach ($featuredProducts as $product): ?>
            <div class="product-card animate-slide-up stagger-<?php echo ($index % 6) + 1; ?>">
                <div class="product-card-image">
                    <?php if ($product['sale_price'] && $product['sale_price'] < $product['price']): ?>
                    <span class="product-card-badge sale">Sale</span>
                    <?php elseif ($product['is_new_arrival']): ?>
                    <span class="product-card-badge new">New</span>
                    <?php endif; ?>

                    <?php
                    $imagePath = $product['featured_image'] ?: 'product-default.jpg';
                    $imageUrl = getProductImageUrl($imagePath);
                    ?>
                    <a href="<?php echo getProductUrl($product['slug']); ?>">
                        <img src="<?php echo $imageUrl; ?>" alt="<?php echo $product['name']; ?>" onerror="this.style.display='none'; this.parentElement.querySelector('.product-no-image').style.display='flex';">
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
        
        <div class="text-center mt-5">
            <a href="shop.php" class="btn btn-outline">View All Products</a>
        </div>
    </div>
</section>

<!-- Promo Banner -->
<?php if ($promo['promo_enabled']): ?>
<section class="promo-banner" style="background-image: url('<?php echo ASSETS_URL; ?>/images/<?php echo file_exists(ROOT_PATH . '/assets/images/promo-bg.jpg') ? 'promo-bg.jpg' : 'banner-1.jpg'; ?>');">
    <div class="promo-banner-overlay"></div>
    <div class="container">
        <div class="promo-banner-content">
            <span class="promo-banner-subtitle"><?php echo htmlspecialchars($promo['promo_subtitle']); ?></span>
            <h2 class="promo-banner-title"><?php echo htmlspecialchars($promo['promo_title']); ?></h2>
            <p class="promo-banner-text"><?php echo htmlspecialchars($promo['promo_description']); ?></p>
            
            <div class="countdown" data-end="<?php echo date('Y-m-d\TH:i:s', strtotime($promo['promo_end_date'])); ?>">
                <div class="countdown-item days">
                    <div class="number">00</div>
                    <div class="label">Days</div>
                </div>
                <div class="countdown-item hours">
                    <div class="number">00</div>
                    <div class="label">Hours</div>
                </div>
                <div class="countdown-item minutes">
                    <div class="number">00</div>
                    <div class="label">Minutes</div>
                </div>
                <div class="countdown-item seconds">
                    <div class="number">00</div>
                    <div class="label">Seconds</div>
                </div>
            </div>
            
            <a href="<?php echo htmlspecialchars($promo['promo_button_link']); ?>" class="btn btn-gold"><?php echo htmlspecialchars($promo['promo_button_text']); ?></a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- New Arrivals -->
<section class="section">
    <div class="container">
        <span class="section-subtitle">Just In</span>
        <h2 class="section-title">New Arrivals</h2>
        
        <div class="products-grid">
            <?php foreach ($newArrivals as $product): ?>
            <div class="product-card animate-slide-up stagger-<?php echo ($index % 6) + 1; ?>">
                <div class="product-card-image">
                    <span class="product-card-badge new">New</span>
                    <?php
                    $naImagePath = $product['featured_image'] ?: 'product-default.jpg';
                    $naImageUrl = getProductImageUrl($naImagePath);
                    ?>
                    <a href="<?php echo getProductUrl($product['slug']); ?>">
                        <img src="<?php echo $naImageUrl; ?>" alt="<?php echo $product['name']; ?>" onerror="this.style.display='none'; this.parentElement.querySelector('.product-no-image').style.display='flex';">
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
                        <span class="current"><?php echo formatPrice($product['price']); ?></span>
                    </div>
                    <button class="btn-add-cart add-to-cart" data-product-id="<?php echo $product['id']; ?>">
                        <i class="fas fa-shopping-cart"></i> Add to Cart
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Best Sellers -->
<section class="section section-bg">
    <div class="container">
        <span class="section-subtitle">Most Popular</span>
        <h2 class="section-title">Best Sellers</h2>
        
        <div class="products-grid">
            <?php foreach ($bestSellers as $product): ?>
            <div class="product-card animate-slide-up stagger-<?php echo ($index % 6) + 1; ?>">
                <div class="product-card-image">
                    <?php if ($product['sale_price'] && $product['sale_price'] < $product['price']): ?>
                    <span class="product-card-badge sale">Sale</span>
                    <?php endif; ?>
                    <?php
                    $bsImagePath = $product['featured_image'] ?: 'product-default.jpg';
                    $bsImageUrl = getProductImageUrl($bsImagePath);
                    ?>
                    <a href="<?php echo getProductUrl($product['slug']); ?>">
                        <img src="<?php echo $bsImageUrl; ?>" alt="<?php echo $product['name']; ?>" onerror="this.style.display='none'; this.parentElement.querySelector('.product-no-image').style.display='flex';">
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
    </div>
</section>

<!-- Testimonials -->
<section class="section testimonials-section">
    <div class="container">
        <span class="section-subtitle">Testimonials</span>
        <h2 class="section-title">What Our Customers Say</h2>
        
        <div class="testimonials-carousel">
            <div class="testimonials-track">
                <?php if (!empty($testimonials)): ?>
                    <?php foreach ($testimonials as $testimonial): ?>
                    <div class="testimonial-slide">
                        <div class="testimonial-card">
                            <div class="testimonial-card-avatar">
                                <img src="<?php echo ASSETS_URL; ?>/images/testimonials/<?php echo $testimonial['avatar'] ?: 'avatar-default.jpg'; ?>" alt="<?php echo htmlspecialchars($testimonial['name']); ?>">
                            </div>
                            <div class="testimonial-card-rating">
                                <?php echo getStarRating($testimonial['rating']); ?>
                            </div>
                            <p class="testimonial-card-text">"<?php echo htmlspecialchars($testimonial['comment']); ?>"</p>
                            <h4 class="testimonial-card-author"><?php echo htmlspecialchars($testimonial['name']); ?></h4>
                            <span class="testimonial-card-role">Verified Customer</span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="testimonial-slide">
                        <div class="testimonial-card">
                            <div class="testimonial-card-avatar">
                                <img src="<?php echo ASSETS_URL; ?>/images/testimonials/avatar-default.jpg" alt="Customer">
                            </div>
                            <div class="testimonial-card-rating">
                                <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                            </div>
                            <p class="testimonial-card-text">"No testimonials available yet. Please check back soon."</p>
                            <h4 class="testimonial-card-author">LuxeHome Team</h4>
                            <span class="testimonial-card-role">Coming Soon</span>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <button class="testimonial-nav testimonial-prev" aria-label="Previous testimonial">
                <i class="fas fa-chevron-left"></i>
            </button>
            <button class="testimonial-nav testimonial-next" aria-label="Next testimonial">
                <i class="fas fa-chevron-right"></i>
            </button>
            
            <div class="testimonial-dots"></div>
        </div>
    </div>
</section>

<!-- Latest Blog Posts -->
<?php if (!empty($latestBlogs)): ?>
<section class="section blog-section">
    <div class="container">
        <span class="section-subtitle">From Our Blog</span>
        <h2 class="section-title">Latest Articles & Tips</h2>
        
        <div class="products-grid">
            <?php foreach ($latestBlogs as $blog): 
                $blogImage = !empty($blog['featured_image']) ? $blog['featured_image'] : 'assets/images/blog-default.jpg';
            ?>
            <article class="blog-card product-card">
                <div class="product-card-image">
                    <a href="blog-post.php?slug=<?php echo $blog['slug']; ?>">
                        <img src="<?php echo $blogImage; ?>" alt="<?php echo htmlspecialchars($blog['title']); ?>" loading="lazy" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        <div class="no-image" style="display:none;"><i class="fas fa-image"></i></div>
                    </a>
                    <?php if ($blog['is_featured']): ?>
                    <span class="product-card-badge featured">Featured</span>
                    <?php endif; ?>
                </div>
                <div class="product-card-content">
                    <div class="product-card-category">
                        <i class="fas fa-folder"></i> <?php echo htmlspecialchars($blog['category'] ?? 'General'); ?>
                        <span class="blog-date"><i class="far fa-calendar-alt"></i> <?php echo date('M j, Y', strtotime($blog['created_at'])); ?></span>
                    </div>
                    <h3 class="product-card-title">
                        <a href="blog-post.php?slug=<?php echo $blog['slug']; ?>"><?php echo htmlspecialchars($blog['title']); ?></a>
                    </h3>
                    <p class="blog-excerpt"><?php echo htmlspecialchars(substr(strip_tags($blog['excerpt'] ?? $blog['content']), 0, 100)) . '...'; ?></p>
                    <div class="product-card-footer">
                        <a href="blog-post.php?slug=<?php echo $blog['slug']; ?>" class="btn btn-outline btn-sm">Read More <i class="fas fa-arrow-right"></i></a>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        
        <div class="text-center mt-4">
            <a href="blog.php" class="btn btn-outline">View All Articles <i class="fas fa-arrow-right"></i></a>
        </div>
    </div>
</section>
<style>
.blog-section .product-card-content {
    display: flex;
    flex-direction: column;
}
.blog-section .blog-excerpt {
    color: #666;
    font-size: 14px;
    line-height: 1.5;
    margin-bottom: 15px;
    flex-grow: 1;
}
.blog-section .product-card-footer {
    margin-top: auto;
}
</style>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const carousel = document.querySelector('.testimonials-carousel');
    if (!carousel) return;
    
    const track = carousel.querySelector('.testimonials-track');
    const slides = carousel.querySelectorAll('.testimonial-slide');
    const prevBtn = carousel.querySelector('.testimonial-prev');
    const nextBtn = carousel.querySelector('.testimonial-next');
    const dotsContainer = carousel.querySelector('.testimonial-dots');
    
    if (slides.length <= 1) {
        prevBtn.style.display = 'none';
        nextBtn.style.display = 'none';
        return;
    }
    
    let currentSlide = 0;
    let autoPlayInterval;
    let progressInterval;
    let isPaused = false;
    const autoPlayDelay = 4000; // 4 seconds
    let touchStartX = 0;
    let touchStartY = 0;
    let isDragging = false;
    
    // Create dots
    slides.forEach((_, index) => {
        const dot = document.createElement('button');
        dot.classList.add('testimonial-dot');
        dot.setAttribute('aria-label', `Go to slide ${index + 1}`);
        if (index === 0) dot.classList.add('active');
        dot.addEventListener('click', () => goToSlide(index));
        dotsContainer.appendChild(dot);
    });
    
    const dots = carousel.querySelectorAll('.testimonial-dot');
    
    function updateSlides() {
        track.style.transform = `translateX(-${currentSlide * 100}%)`;
        dots.forEach((dot, index) => {
            dot.classList.toggle('active', index === currentSlide);
        });
    }
    
    function goToSlide(index) {
        if (index < 0) index = slides.length - 1;
        if (index >= slides.length) index = 0;
        currentSlide = index;
        updateSlides();
        resetAutoPlay();
    }
    
    function nextSlide() {
        goToSlide(currentSlide + 1);
    }
    
    function prevSlide() {
        goToSlide(currentSlide - 1);
    }
    
    function startAutoPlay() {
        if (isPaused) return;
        clearInterval(autoPlayInterval);
        autoPlayInterval = setInterval(() => {
            if (!isPaused) nextSlide();
        }, autoPlayDelay);
    }
    
    function stopAutoPlay() {
        clearInterval(autoPlayInterval);
    }
    
    function resetAutoPlay() {
        stopAutoPlay();
        startAutoPlay();
    }
    
    // Navigation buttons
    prevBtn.addEventListener('click', () => {
        prevSlide();
        resetAutoPlay();
    });
    
    nextBtn.addEventListener('click', () => {
        nextSlide();
        resetAutoPlay();
    });
    
    // Keyboard navigation
    document.addEventListener('keydown', (e) => {
        if (!carousel.matches(':hover')) return;
        if (e.key === 'ArrowLeft') {
            prevSlide();
            resetAutoPlay();
        } else if (e.key === 'ArrowRight') {
            nextSlide();
            resetAutoPlay();
        }
    });
    
    // Pause on hover/focus
    carousel.addEventListener('mouseenter', () => {
        isPaused = true;
        stopAutoPlay();
    });
    
    carousel.addEventListener('mouseleave', () => {
        isPaused = false;
        startAutoPlay();
    });
    
    // Touch/Swipe support with momentum
    track.addEventListener('touchstart', (e) => {
        touchStartX = e.changedTouches[0].screenX;
        touchStartY = e.changedTouches[0].screenY;
        isDragging = true;
        stopAutoPlay();
    }, {passive: true});
    
    track.addEventListener('touchmove', (e) => {
        if (!isDragging) return;
        const touchX = e.changedTouches[0].screenX;
        const diff = touchStartX - touchX;
        // Optional: Add drag visual feedback here
    }, {passive: true});
    
    track.addEventListener('touchend', (e) => {
        if (!isDragging) return;
        isDragging = false;
        
        const touchEndX = e.changedTouches[0].screenX;
        const touchEndY = e.changedTouches[0].screenY;
        const diffX = touchStartX - touchEndX;
        const diffY = Math.abs(touchStartY - touchEndY);
        
        // Only trigger if horizontal swipe is greater than vertical
        if (Math.abs(diffX) > diffY && Math.abs(diffX) > 50) {
            if (diffX > 0) {
                nextSlide();
            } else {
                prevSlide();
            }
        }
        startAutoPlay();
    }, {passive: true});
    
    // Visibility API - pause when tab is hidden
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stopAutoPlay();
        } else {
            startAutoPlay();
        }
    });
    
    // Initialize
    updateSlides();
    startAutoPlay();
});
</script>

</main>

<?php include 'includes/footer.php'; ?>
