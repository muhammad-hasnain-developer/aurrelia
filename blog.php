<?php
/**
 * LUXEHOME - Blog Page
 */
require_once 'includes/config.php';

$pageTitle = 'Blog';
$currentPage = 'blog';

// Get category filter
$categoryFilter = isset($_GET['category']) ? sanitize($_GET['category']) : '';
$searchQuery = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$postsPerPage = 9;
$offset = ($page - 1) * $postsPerPage;

// Get blog posts from database if table exists
$posts = [];
$totalPosts = 0;
try {
    $whereClause = "is_active = 1";
    $params = [];
    
    if ($categoryFilter) {
        $whereClause .= " AND category = :category";
        $params[':category'] = $categoryFilter;
    }
    
    if ($searchQuery) {
        $whereClause .= " AND (title LIKE :search OR content LIKE :search OR excerpt LIKE :search)";
        $params[':search'] = '%' . $searchQuery . '%';
    }
    
    // Get total count
    $countSql = "SELECT COUNT(*) as total FROM blog_posts WHERE " . $whereClause;
    $db->query($countSql);
    foreach ($params as $key => $value) {
        $db->bind($key, $value);
    }
    $totalResult = $db->single();
    $totalPosts = $totalResult['total'];
    $totalPages = ceil($totalPosts / $postsPerPage);
    
    // Get posts with pagination
    $sql = "SELECT * FROM blog_posts WHERE " . $whereClause . " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
    $db->query($sql);
    foreach ($params as $key => $value) {
        $db->bind($key, $value);
    }
    $db->bind(':limit', $postsPerPage, PDO::PARAM_INT);
    $db->bind(':offset', $offset, PDO::PARAM_INT);
    $posts = $db->resultSet();
} catch (Exception $e) {
    // Table may not exist yet
    $totalPages = 1;
}

// Get featured post
$featuredPost = null;
try {
    $db->query("SELECT * FROM blog_posts WHERE is_active = 1 AND is_featured = 1 ORDER BY created_at DESC LIMIT 1");
    $featuredResult = $db->single();
    if ($featuredResult) {
        $featuredPost = $featuredResult;
    }
} catch (Exception $e) {
    // Ignore
}

// Get unique categories for filter
$categories = [];
try {
    $db->query("SELECT DISTINCT category FROM blog_posts WHERE is_active = 1 ORDER BY category");
    $categories = $db->resultSet();
} catch (Exception $e) {
    // Table may not exist
}

include 'includes/header.php';
?>

<!-- Breadcrumb -->
<section class="breadcrumb-section">
    <div class="container">
        <div class="breadcrumb">
            <a href="index.php">Home</a>
            <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
            <span class="breadcrumb-current">Blog</span>
        </div>
        <h1 class="page-title">Our Blog</h1>
        <p class="page-subtitle">Discover furniture trends, interior design tips, and home decor inspiration</p>
    </div>
</section>

<!-- Blog Section -->
<section class="section blog-section">
    <div class="container">
        <!-- Search & Filter Bar -->
        <div class="blog-toolbar">
            <form class="blog-search-form" method="GET" action="blog.php">
                <?php if ($categoryFilter): ?>
                <input type="hidden" name="category" value="<?php echo htmlspecialchars($categoryFilter); ?>">
                <?php endif; ?>
                <div class="search-input-wrapper">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" name="search" class="blog-search-input" placeholder="Search articles..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                    <?php if ($searchQuery): ?>
                    <a href="blog.php<?php echo $categoryFilter ? '?category=' . urlencode($categoryFilter) : ''; ?>" class="search-clear"><i class="fas fa-times"></i></a>
                    <?php endif; ?>
                </div>
                <button type="submit" class="btn btn-primary btn-search">Search</button>
            </form>
            
            <?php if (count($categories) > 0): ?>
            <div class="blog-categories">
                <a href="blog.php<?php echo $searchQuery ? '?search=' . urlencode($searchQuery) : ''; ?>" class="category-btn <?php echo !$categoryFilter ? 'active' : ''; ?>">All</a>
                <?php foreach ($categories as $cat): ?>
                <a href="blog.php?category=<?php echo urlencode($cat['category']); ?><?php echo $searchQuery ? '&search=' . urlencode($searchQuery) : ''; ?>" class="category-btn <?php echo $categoryFilter === $cat['category'] ? 'active' : ''; ?>">
                    <?php echo htmlspecialchars($cat['category']); ?>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Results Count -->
        <?php if ($searchQuery || $categoryFilter): ?>
        <div class="blog-results-info">
            <span class="results-count"><?php echo $totalPosts; ?> article<?php echo $totalPosts != 1 ? 's' : ''; ?> found</span>
            <?php if ($searchQuery): ?>
            <span class="search-term">for "<?php echo htmlspecialchars($searchQuery); ?>"</span>
            <?php endif; ?>
            <?php if ($categoryFilter): ?>
            <span class="filter-term">in "<?php echo htmlspecialchars($categoryFilter); ?>"</span>
            <?php endif; ?>
            <a href="blog.php" class="clear-filters">Clear filters <i class="fas fa-times"></i></a>
        </div>
        <?php endif; ?>
        
        <!-- Featured Post -->
        <?php if ($featuredPost && !$searchQuery && !$categoryFilter && $page == 1): ?>
        <div class="featured-post">
            <div class="featured-post-image">
                <a href="blog-post.php?slug=<?php echo $featuredPost['slug']; ?>">
                    <img src="<?php echo !empty($featuredPost['featured_image']) ? $featuredPost['featured_image'] : 'assets/images/blog-default.jpg'; ?>" alt="<?php echo htmlspecialchars($featuredPost['title']); ?>">
                </a>
                <span class="featured-badge"><i class="fas fa-star"></i> Featured</span>
            </div>
            <div class="featured-post-content">
                <div class="featured-post-meta">
                    <span class="post-category"><i class="fas fa-folder"></i> <?php echo htmlspecialchars($featuredPost['category'] ?? 'General'); ?></span>
                    <span class="post-date"><i class="far fa-calendar-alt"></i> <?php echo date('M j, Y', strtotime($featuredPost['created_at'])); ?></span>
                    <span class="post-views"><i class="far fa-eye"></i> <?php echo number_format($featuredPost['views'] ?? 0); ?> views</span>
                </div>
                <h2 class="featured-post-title">
                    <a href="blog-post.php?slug=<?php echo $featuredPost['slug']; ?>"><?php echo htmlspecialchars($featuredPost['title']); ?></a>
                </h2>
                <p class="featured-post-excerpt"><?php echo htmlspecialchars(substr(strip_tags($featuredPost['excerpt'] ?? $featuredPost['content']), 0, 200)) . '...'; ?></p>
                <a href="blog-post.php?slug=<?php echo $featuredPost['slug']; ?>" class="btn btn-primary">Read Full Article <i class="fas fa-arrow-right"></i></a>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if (count($posts) > 0): ?>
        <div class="blog-grid">
            <?php foreach ($posts as $post): 
                $imageUrl = !empty($post['featured_image']) ? $post['featured_image'] : 'assets/images/blog-default.jpg';
            ?>
            <article class="blog-card-modern">
                <div class="blog-card-image-wrapper">
                    <a href="blog-post.php?slug=<?php echo $post['slug']; ?>" class="blog-card-image-link">
                        <img src="<?php echo $imageUrl; ?>" alt="<?php echo htmlspecialchars($post['title']); ?>" loading="lazy">
                        <div class="blog-card-overlay">
                            <span class="read-more-btn">Read Article <i class="fas fa-arrow-right"></i></span>
                        </div>
                    </a>
                    <div class="blog-card-meta-top">
                        <span class="blog-category"><i class="fas fa-folder"></i> <?php echo htmlspecialchars($post['category'] ?? 'General'); ?></span>
                    </div>
                </div>
                <div class="blog-card-content">
                    <div class="blog-card-meta">
                        <span class="blog-date"><i class="far fa-calendar-alt"></i> <?php echo date('M j, Y', strtotime($post['created_at'])); ?></span>
                        <span class="blog-views"><i class="far fa-eye"></i> <?php echo number_format($post['views'] ?? 0); ?></span>
                    </div>
                    <h3 class="blog-card-title">
                        <a href="blog-post.php?slug=<?php echo $post['slug']; ?>"><?php echo htmlspecialchars($post['title']); ?></a>
                    </h3>
                    <p class="blog-card-excerpt"><?php echo htmlspecialchars(substr(strip_tags($post['excerpt'] ?? $post['content']), 0, 120)) . '...'; ?></p>
                    <div class="blog-card-footer">
                        <a href="blog-post.php?slug=<?php echo $post['slug']; ?>" class="blog-read-link">Read More <i class="fas fa-long-arrow-alt-right"></i></a>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="blog-pagination">
            <?php if ($page > 1): ?>
            <a href="blog.php?page=<?php echo $page - 1; ?><?php echo $categoryFilter ? '&category=' . urlencode($categoryFilter) : ''; ?><?php echo $searchQuery ? '&search=' . urlencode($searchQuery) : ''; ?>" class="pagination-btn pagination-prev">
                <i class="fas fa-chevron-left"></i> Previous
            </a>
            <?php endif; ?>
            
            <div class="pagination-numbers">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <?php if ($i == 1 || $i == $totalPages || ($i >= $page - 1 && $i <= $page + 1)): ?>
                <a href="blog.php?page=<?php echo $i; ?><?php echo $categoryFilter ? '&category=' . urlencode($categoryFilter) : ''; ?><?php echo $searchQuery ? '&search=' . urlencode($searchQuery) : ''; ?>" class="pagination-number <?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                <?php elseif ($i == $page - 2 || $i == $page + 2): ?>
                <span class="pagination-dots">...</span>
                <?php endif; ?>
                <?php endfor; ?>
            </div>
            
            <?php if ($page < $totalPages): ?>
            <a href="blog.php?page=<?php echo $page + 1; ?><?php echo $categoryFilter ? '&category=' . urlencode($categoryFilter) : ''; ?><?php echo $searchQuery ? '&search=' . urlencode($searchQuery) : ''; ?>" class="pagination-btn pagination-next">
                Next <i class="fas fa-chevron-right"></i>
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon"><i class="fas fa-newspaper"></i></div>
            <h3>Coming Soon</h3>
            <p>Our blog is being updated with exciting content about furniture trends, interior design tips, and home decor inspiration. Stay tuned!</p>
        </div>
        <?php endif; ?>
    </div>
</section>

<style>
.blog-section {
    padding: 60px 0;
}

/* Blog Toolbar */
.blog-toolbar {
    display: flex;
    flex-direction: column;
    gap: 20px;
    margin-bottom: 30px;
    padding: 25px;
    background: var(--color-white);
    border-radius: 12px;
    box-shadow: var(--shadow-sm);
}

.blog-search-form {
    display: flex;
    gap: 12px;
    align-items: center;
}

.search-input-wrapper {
    position: relative;
    flex: 1;
    max-width: 400px;
}

.search-icon {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--color-gray);
    font-size: 14px;
}

.blog-search-input {
    width: 100%;
    padding: 12px 40px 12px 40px;
    border: 2px solid var(--color-gray-lighter);
    border-radius: 30px;
    font-size: 14px;
    transition: all 0.3s ease;
    background: var(--color-white);
}

.blog-search-input:focus {
    outline: none;
    border-color: var(--color-gold);
    box-shadow: 0 0 0 3px rgba(201, 169, 98, 0.1);
}

.search-clear {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--color-gray);
    font-size: 12px;
    width: 20px;
    height: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: var(--color-gray-lighter);
    transition: all 0.3s ease;
}

.search-clear:hover {
    background: var(--color-gold);
    color: var(--color-white);
}

.btn-search {
    padding: 12px 25px;
    border-radius: 30px;
}

/* Categories */
.blog-categories {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    justify-content: center;
}

.category-btn {
    padding: 10px 22px;
    border: 2px solid var(--color-gray-lighter);
    border-radius: 30px;
    text-decoration: none;
    color: var(--color-gray);
    font-size: 14px;
    font-weight: 500;
    transition: all 0.3s ease;
    background: var(--color-white);
}

.category-btn:hover, .category-btn.active {
    background: var(--color-gold);
    color: var(--color-white);
    border-color: var(--color-gold);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(201, 169, 98, 0.3);
}

/* Results Info */
.blog-results-info {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 25px;
    padding: 15px 20px;
    background: var(--color-cream);
    border-radius: 8px;
    font-size: 14px;
}

.results-count {
    font-weight: 600;
    color: var(--color-charcoal);
}

.search-term, .filter-term {
    color: var(--color-gray);
}

.clear-filters {
    margin-left: auto;
    color: var(--color-gold);
    font-weight: 500;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 5px;
    transition: all 0.3s ease;
}

.clear-filters:hover {
    color: var(--color-charcoal);
}

/* Featured Post */
.featured-post {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 40px;
    margin-bottom: 50px;
    background: var(--color-white);
    border-radius: 16px;
    overflow: hidden;
    box-shadow: var(--shadow-md);
    border: 1px solid var(--color-gray-lighter);
}

.featured-post-image {
    position: relative;
    overflow: hidden;
}

.featured-post-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    min-height: 400px;
    transition: transform 0.5s ease;
}

.featured-post:hover .featured-post-image img {
    transform: scale(1.05);
}

.featured-badge {
    position: absolute;
    top: 20px;
    left: 20px;
    background: var(--color-gold);
    color: var(--color-white);
    padding: 8px 16px;
    border-radius: 30px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    display: flex;
    align-items: center;
    gap: 6px;
}

.featured-post-content {
    padding: 40px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.featured-post-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    margin-bottom: 20px;
    font-size: 13px;
    color: var(--color-gray);
}

.featured-post-meta i {
    color: var(--color-gold);
    margin-right: 5px;
}

.featured-post-title {
    font-size: 28px;
    font-weight: 600;
    line-height: 1.3;
    margin-bottom: 20px;
    color: var(--color-charcoal);
}

.featured-post-title a:hover {
    color: var(--color-gold);
}

.featured-post-excerpt {
    font-size: 15px;
    line-height: 1.8;
    color: var(--color-gray);
    margin-bottom: 30px;
}

/* Page Subtitle */
.page-subtitle {
    text-align: center;
    color: var(--color-gray);
    margin-top: -20px;
    margin-bottom: 30px;
}

/* Pagination */
.blog-pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 15px;
    margin-top: 50px;
    padding-top: 30px;
    border-top: 1px solid var(--color-gray-lighter);
}

.pagination-btn {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 12px 20px;
    border: 2px solid var(--color-gray-lighter);
    border-radius: 30px;
    text-decoration: none;
    color: var(--color-charcoal);
    font-size: 14px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.pagination-btn:hover {
    border-color: var(--color-gold);
    color: var(--color-gold);
}

.pagination-numbers {
    display: flex;
    gap: 8px;
}

.pagination-number {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 2px solid var(--color-gray-lighter);
    border-radius: 50%;
    text-decoration: none;
    color: var(--color-charcoal);
    font-size: 14px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.pagination-number:hover,
.pagination-number.active {
    background: var(--color-gold);
    border-color: var(--color-gold);
    color: var(--color-white);
}

.pagination-dots {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    color: var(--color-gray);
}

/* Responsive */
@media (max-width: 992px) {
    .featured-post {
        grid-template-columns: 1fr;
    }
    
    .featured-post-image img {
        min-height: 300px;
    }
    
    .featured-post-content {
        padding: 30px;
    }
    
    .featured-post-title {
        font-size: 24px;
    }
}

@media (max-width: 768px) {
    .blog-toolbar {
        padding: 20px;
    }
    
    .blog-search-form {
        flex-direction: column;
    }
    
    .search-input-wrapper {
        max-width: 100%;
    }
    
    .btn-search {
        width: 100%;
    }
    
    .blog-categories {
        justify-content: flex-start;
        overflow-x: auto;
        padding-bottom: 10px;
        flex-wrap: nowrap;
    }
    
    .category-btn {
        white-space: nowrap;
    }
    
    .blog-results-info {
        flex-wrap: wrap;
    }
    
    .clear-filters {
        margin-left: 0;
        width: 100%;
        margin-top: 10px;
    }
    
    .featured-post-content {
        padding: 25px;
    }
    
    .featured-post-title {
        font-size: 20px;
    }
    
    .blog-pagination {
        flex-wrap: wrap;
    }
}
</style>

<?php include 'includes/footer.php'; ?>
