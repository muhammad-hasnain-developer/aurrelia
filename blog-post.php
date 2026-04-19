<?php
/**
 * LUXEHOME - Individual Blog Post Page
 */
require_once 'includes/config.php';

$slug = isset($_GET['slug']) ? sanitize($_GET['slug']) : '';

// Get blog post
$post = null;
try {
    $db->query("SELECT * FROM blog_posts WHERE slug = :slug AND is_active = 1 LIMIT 1");
    $db->bind(':slug', $slug);
    $post = $db->single();
    
    if ($post) {
        $pageTitle = $post['title'];
        
        // Increment views
        $db->query("UPDATE blog_posts SET views = views + 1 WHERE id = :id");
        $db->bind(':id', $post['id']);
        $db->execute();
        
        // Get related posts
        $db->query("SELECT * FROM blog_posts WHERE is_active = 1 AND id != :id AND category = :category ORDER BY created_at DESC LIMIT 3");
        $db->bind(':id', $post['id']);
        $db->bind(':category', $post['category']);
        $relatedPosts = $db->resultSet();
        
        // Get previous and next posts
        $db->query("SELECT * FROM blog_posts WHERE is_active = 1 AND created_at < :created_at ORDER BY created_at DESC LIMIT 1");
        $db->bind(':created_at', $post['created_at']);
        $prevPost = $db->single();
        
        $db->query("SELECT * FROM blog_posts WHERE is_active = 1 AND created_at > :created_at ORDER BY created_at ASC LIMIT 1");
        $db->bind(':created_at', $post['created_at']);
        $nextPost = $db->single();
        
        // Calculate reading time
        $wordCount = str_word_count(strip_tags($post['content']));
        $readingTime = ceil($wordCount / 200);
    } else {
        $pageTitle = 'Blog Post Not Found';
    }
} catch (Exception $e) {
    $pageTitle = 'Blog';
}

$currentPage = 'blog';
include 'includes/header.php';
?>

<?php if (!$post): ?>
<!-- Not Found -->
<section class="section">
    <div class="container text-center">
        <h1>Blog Post Not Found</h1>
        <p>The blog post you're looking for doesn't exist or has been removed.</p>
        <a href="blog.php" class="btn btn-primary"><i class="fas fa-arrow-left"></i> Back to Blog</a>
    </div>
</section>
<?php else: ?>

<!-- Blog Post Hero -->
<section class="post-hero">
    <?php if (!empty($post['featured_image'])): ?>
    <div class="post-hero-image">
        <img src="<?php echo htmlspecialchars($post['featured_image']); ?>" alt="<?php echo htmlspecialchars($post['title']); ?>">
        <div class="post-hero-overlay"></div>
    </div>
    <?php endif; ?>
    <div class="container">
        <div class="post-hero-content">
            <!-- Breadcrumb -->
            <nav class="post-breadcrumb">
                <a href="index.php">Home</a>
                <i class="fas fa-chevron-right"></i>
                <a href="blog.php">Blog</a>
                <i class="fas fa-chevron-right"></i>
                <span><?php echo htmlspecialchars($post['category'] ?? 'General'); ?></span>
            </nav>
            
            <!-- Title -->
            <h1 class="post-hero-title"><?php echo htmlspecialchars($post['title']); ?></h1>
            
            <!-- Meta -->
            <div class="post-hero-meta">
                <span class="meta-item"><i class="far fa-calendar-alt"></i> <?php echo date('F j, Y', strtotime($post['created_at'])); ?></span>
                <span class="meta-item"><i class="far fa-eye"></i> <?php echo number_format($post['views']); ?> views</span>
                <span class="meta-item"><i class="far fa-clock"></i> <?php echo $readingTime; ?> min read</span>
                <?php if ($post['is_featured']): ?>
                <span class="meta-item featured-badge"><i class="fas fa-star"></i> Featured</span>
                <?php endif; ?>
            </div>
            
            <!-- Author -->
            <?php if (!empty($post['author_name'])): ?>
            <div class="post-hero-author">
                <div class="author-avatar">
                    <?php if (!empty($post['author_avatar'])): ?>
                    <img src="<?php echo htmlspecialchars($post['author_avatar']); ?>" alt="<?php echo htmlspecialchars($post['author_name']); ?>">
                    <?php else: ?>
                    <div class="author-avatar-placeholder"><?php echo strtoupper(substr($post['author_name'], 0, 1)); ?></div>
                    <?php endif; ?>
                </div>
                <div class="author-details">
                    <span class="author-name"><?php echo htmlspecialchars($post['author_name']); ?></span>
                    <span class="author-role"><?php echo htmlspecialchars($post['author_role'] ?? 'Furniture Expert'); ?></span>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Blog Post Content -->
<section class="section blog-post-section">
    <div class="container">
        <div class="row">
            <!-- Main Content -->
            <div class="col-lg-8">
                <article class="blog-post-article">
                    
                    <!-- Post Content -->
                    <div class="post-content">
                        <?php if (!empty($post['excerpt'])): ?>
                        <div class="lead-excerpt">
                            <?php echo htmlspecialchars($post['excerpt']); ?>
                        </div>
                        <?php endif; ?>
                        
                        <div class="post-body formatted-content">
                            <?php 
                            // Convert newlines to paragraphs for better formatting
                            $paragraphs = explode("\n\n", $post['content']);
                            foreach ($paragraphs as $paragraph):
                                if (trim($paragraph)):
                            ?>
                            <p><?php echo nl2br(htmlspecialchars(trim($paragraph))); ?></p>
                            <?php 
                                endif;
                            endforeach; 
                            ?>
                        </div>
                    </div>
                    
                    <!-- Post Footer -->
                    <div class="post-footer">
                        <div class="post-tags">
                            <?php if (!empty($post['tags'])): 
                                $tags = explode(',', $post['tags']);
                                foreach ($tags as $tag): 
                                    $tag = trim($tag);
                                    if ($tag):
                            ?>
                            <span class="tag"><i class="fas fa-tag"></i> <?php echo htmlspecialchars($tag); ?></span>
                            <?php endif; endforeach; endif; ?>
                        </div>
                        
                        <!-- Social Share -->
                        <div class="post-share">
                            <span>Share this article:</span>
                            <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode(SITE_URL . '/blog-post.php?slug=' . $post['slug']); ?>" target="_blank" class="share-btn facebook"><i class="fab fa-facebook-f"></i></a>
                            <a href="https://twitter.com/intent/tweet?text=<?php echo urlencode($post['title']); ?>&url=<?php echo urlencode(SITE_URL . '/blog-post.php?slug=' . $post['slug']); ?>" target="_blank" class="share-btn twitter"><i class="fab fa-twitter"></i></a>
                            <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?php echo urlencode(SITE_URL . '/blog-post.php?slug=' . $post['slug']); ?>" target="_blank" class="share-btn linkedin"><i class="fab fa-linkedin-in"></i></a>
                            <a href="mailto:?subject=<?php echo urlencode($post['title']); ?>&body=<?php echo urlencode('Check out this article: ' . SITE_URL . '/blog-post.php?slug=' . $post['slug']); ?>" class="share-btn email"><i class="fas fa-envelope"></i></a>
                        </div>
                    </div>
                </article>
                
                <!-- Post Navigation -->
                <div class="post-prev-next">
                    <div class="prev-next-grid">
                        <?php if ($prevPost): ?>
                        <a href="blog-post.php?slug=<?php echo $prevPost['slug']; ?>" class="prev-post">
                            <span class="nav-label"><i class="fas fa-arrow-left"></i> Previous Article</span>
                            <span class="nav-title"><?php echo htmlspecialchars($prevPost['title']); ?></span>
                        </a>
                        <?php else: ?>
                        <div class="prev-post empty"></div>
                        <?php endif; ?>
                        
                        <?php if ($nextPost): ?>
                        <a href="blog-post.php?slug=<?php echo $nextPost['slug']; ?>" class="next-post">
                            <span class="nav-label">Next Article <i class="fas fa-arrow-right"></i></span>
                            <span class="nav-title"><?php echo htmlspecialchars($nextPost['title']); ?></span>
                        </a>
                        <?php else: ?>
                        <div class="next-post empty"></div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Back to Blog -->
                <div class="post-navigation">
                    <a href="blog.php" class="back-to-blog">
                        <i class="fas fa-th-large"></i> View All Articles
                    </a>
                </div>
            </div>
            
            <!-- Sidebar -->
            <div class="col-lg-4">
                <aside class="blog-sidebar">
                    <!-- Search Widget -->
                    <div class="sidebar-widget">
                        <h4>Search</h4>
                        <form action="blog.php" method="GET" class="search-form">
                            <input type="text" name="search" placeholder="Search articles...">
                            <button type="submit"><i class="fas fa-search"></i></button>
                        </form>
                    </div>
                    
                    <!-- Related Posts Widget -->
                    <?php if (!empty($relatedPosts)): ?>
                    <div class="sidebar-widget">
                        <h4>Related Articles</h4>
                        <div class="related-posts-list">
                            <?php foreach ($relatedPosts as $related): 
                                $relImage = !empty($related['featured_image']) ? $related['featured_image'] : 'assets/images/blog-default.jpg';
                            ?>
                            <a href="blog-post.php?slug=<?php echo $related['slug']; ?>" class="related-post-item">
                                <div class="related-post-image">
                                    <img src="<?php echo $relImage; ?>" alt="<?php echo htmlspecialchars($related['title']); ?>">
                                </div>
                                <div class="related-post-info">
                                    <h5><?php echo htmlspecialchars($related['title']); ?></h5>
                                    <span class="related-post-date"><i class="far fa-calendar-alt"></i> <?php echo date('M j, Y', strtotime($related['created_at'])); ?></span>
                                </div>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Newsletter Widget -->
                    <div class="sidebar-widget">
                        <h4>Newsletter</h4>
                        <p>Subscribe to get the latest furniture trends and design tips.</p>
                        <form action="newsletter-subscribe.php" method="POST" class="newsletter-form">
                            <input type="email" name="email" placeholder="Your email address" required>
                            <button type="submit" class="btn btn-primary btn-block">Subscribe</button>
                        </form>
                    </div>
                </aside>
            </div>
        </div>
    </div>
</section>

<?php endif; ?>

<style>
/* Blog Post Hero */
.post-hero {
    position: relative;
    min-height: 500px;
    display: flex;
    align-items: flex-end;
    padding: 60px 0;
    margin-bottom: 0;
    background: linear-gradient(135deg, var(--color-charcoal) 0%, var(--color-black) 100%);
    overflow: hidden;
}

.post-hero-image {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: 1;
}

.post-hero-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    opacity: 0.6;
}

.post-hero-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(to bottom, rgba(0,0,0,0.3) 0%, rgba(0,0,0,0.7) 100%);
    z-index: 2;
}

.post-hero .container {
    position: relative;
    z-index: 3;
}

.post-hero-content {
    max-width: 800px;
    color: #fff;
}

.post-breadcrumb {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
    font-size: 14px;
}

.post-breadcrumb a {
    color: rgba(255,255,255,0.8);
    text-decoration: none;
    transition: color 0.3s;
}

.post-breadcrumb a:hover {
    color: var(--color-gold);
}

.post-breadcrumb i {
    font-size: 10px;
    color: rgba(255,255,255,0.5);
}

.post-breadcrumb span {
    color: var(--color-gold);
    font-weight: 500;
}

.post-hero-title {
    font-size: 3rem;
    font-weight: 600;
    line-height: 1.2;
    margin-bottom: 25px;
    color: #fff;
}

.post-hero-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 25px;
    margin-bottom: 30px;
}

.meta-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
    color: rgba(255,255,255,0.9);
}

.meta-item i {
    color: var(--color-gold);
}

.meta-item.featured-badge {
    background: var(--color-gold);
    color: #fff;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
}

.post-hero-author {
    display: flex;
    align-items: center;
    gap: 15px;
}

.post-hero-author .author-avatar {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    overflow: hidden;
    background: var(--color-gold);
    display: flex;
    align-items: center;
    justify-content: center;
}

.post-hero-author .author-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.author-avatar-placeholder {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    font-weight: 600;
    color: #fff;
}

.author-details {
    display: flex;
    flex-direction: column;
}

.author-details .author-name {
    font-weight: 600;
    font-size: 16px;
    color: #fff;
}

.author-details .author-role {
    font-size: 13px;
    color: rgba(255,255,255,0.7);
}

/* Blog Post Content */
.blog-post-section {
    padding: 60px 0 80px;
}

.blog-post-article {
    background: #fff;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 30px rgba(0,0,0,0.08);
}

.post-content {
    padding: 50px;
}

.lead-excerpt {
    font-size: 1.25rem;
    line-height: 1.8;
    color: var(--color-gray);
    padding: 30px;
    background: var(--color-cream);
    border-radius: 8px;
    margin-bottom: 40px;
    border-left: 4px solid var(--color-gold);
}

.post-body.formatted-content {
    font-size: 1.1rem;
    line-height: 1.9;
    color: var(--color-charcoal);
}

.post-body.formatted-content p {
    margin-bottom: 25px;
}

.post-body.formatted-content p:last-child {
    margin-bottom: 0;
}

/* Post Navigation (Prev/Next) */
.post-prev-next {
    margin-top: 40px;
}

.prev-next-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.prev-post, .next-post {
    padding: 25px;
    background: #fff;
    border-radius: 12px;
    text-decoration: none;
    transition: all 0.3s ease;
    border: 2px solid var(--color-gray-lighter);
}

.prev-post:hover, .next-post:hover {
    border-color: var(--color-gold);
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

.next-post {
    text-align: right;
}

.nav-label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: var(--color-gold);
    margin-bottom: 10px;
}

.nav-title {
    display: block;
    font-size: 1rem;
    font-weight: 500;
    color: var(--color-charcoal);
    line-height: 1.4;
}

.prev-post:hover .nav-title,
.next-post:hover .nav-title {
    color: var(--color-gold);
}

.prev-post.empty, .next-post.empty {
    display: none;
}

.post-footer {
    padding: 30px 50px;
    border-top: 1px solid var(--color-gray-lighter);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
}

.post-tags {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.tag {
    background: var(--color-cream);
    padding: 8px 16px;
    border-radius: 20px;
    font-size: 13px;
    color: var(--color-gray);
    transition: all 0.3s;
}

.tag:hover {
    background: var(--color-gold);
    color: #fff;
}

.tag i {
    color: var(--color-gold);
    margin-right: 5px;
}

.tag:hover i {
    color: #fff;
}

.post-share {
    display: flex;
    align-items: center;
    gap: 12px;
}

.post-share span {
    font-weight: 500;
    color: var(--color-gray);
    font-size: 14px;
}

.share-btn {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 16px;
    transition: all 0.3s;
}

.share-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}

.share-btn.facebook { background: #1877f2; }
.share-btn.twitter { background: #1da1f2; }
.share-btn.linkedin { background: #0077b5; }
.share-btn.email { background: var(--color-gray); }

.post-navigation {
    margin-top: 40px;
    text-align: center;
}

.back-to-blog {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 15px 30px;
    background: var(--color-white);
    color: var(--color-charcoal);
    font-weight: 600;
    text-decoration: none;
    border-radius: 30px;
    border: 2px solid var(--color-gray-lighter);
    transition: all 0.3s;
}

.back-to-blog:hover {
    border-color: var(--color-gold);
    color: var(--color-gold);
    transform: translateY(-2px);
}

/* Blog Sidebar */
.blog-sidebar {
    position: sticky;
    top: 100px;
}

.sidebar-widget {
    background: #fff;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 4px 30px rgba(0,0,0,0.08);
    margin-bottom: 25px;
}

.sidebar-widget h4 {
    font-size: 1.1rem;
    font-weight: 600;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 3px solid var(--color-gold);
    color: var(--color-charcoal);
    text-transform: uppercase;
    letter-spacing: 1px;
}

.search-form {
    display: flex;
    gap: 10px;
}

.search-form input {
    flex: 1;
    padding: 14px 18px;
    border: 2px solid var(--color-gray-lighter);
    border-radius: 30px;
    font-size: 14px;
    transition: all 0.3s;
}

.search-form input:focus {
    outline: none;
    border-color: var(--color-gold);
}

.search-form button {
    width: 48px;
    height: 48px;
    background: var(--color-gold);
    border: none;
    border-radius: 50%;
    color: #fff;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
}

.search-form button:hover {
    background: var(--color-charcoal);
    transform: scale(1.05);
}

.related-posts-list {
    display: flex;
    flex-direction: column;
    gap: 18px;
}

.related-post-item {
    display: flex;
    gap: 15px;
    text-decoration: none;
    transition: all 0.3s;
    padding: 10px;
    border-radius: 8px;
}

.related-post-item:hover {
    background: var(--color-cream);
}

.related-post-item:hover .related-post-info h5 {
    color: var(--color-gold);
}

.related-post-image {
    width: 70px;
    height: 70px;
    border-radius: 8px;
    overflow: hidden;
    flex-shrink: 0;
}

.related-post-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s;
}

.related-post-item:hover .related-post-image img {
    transform: scale(1.1);
}

.related-post-info h5 {
    font-size: 14px;
    line-height: 1.5;
    margin-bottom: 8px;
    color: var(--color-charcoal);
    transition: all 0.3s;
    font-weight: 500;
}

.related-post-date {
    font-size: 12px;
    color: var(--color-gray);
    display: flex;
    align-items: center;
    gap: 5px;
}

.related-post-date i {
    color: var(--color-gold);
}

.newsletter-form p {
    font-size: 14px;
    color: var(--color-gray);
    margin-bottom: 15px;
    line-height: 1.6;
}

.newsletter-form input {
    width: 100%;
    padding: 14px 18px;
    border: 2px solid var(--color-gray-lighter);
    border-radius: 30px;
    margin-bottom: 12px;
    font-size: 14px;
    transition: all 0.3s;
}

.newsletter-form input:focus {
    outline: none;
    border-color: var(--color-gold);
}

.newsletter-form .btn-block {
    width: 100%;
    border-radius: 30px;
    padding: 14px;
}

/* Responsive */
@media (max-width: 1200px) {
    .post-hero-title {
        font-size: 2.5rem;
    }
}

@media (max-width: 992px) {
    .post-hero {
        min-height: 400px;
        padding: 40px 0;
    }
    
    .post-hero-title {
        font-size: 2rem;
    }
    
    .post-content {
        padding: 30px;
    }
    
    .lead-excerpt {
        padding: 20px;
        font-size: 1.1rem;
    }
    
    .post-footer {
        padding: 25px 30px;
    }
    
    .prev-next-grid {
        grid-template-columns: 1fr;
    }
    
    .next-post {
        text-align: left;
    }
    
    .blog-sidebar {
        position: relative;
        top: 0;
        margin-top: 40px;
    }
}

@media (max-width: 768px) {
    .post-hero {
        min-height: 350px;
    }
    
    .post-hero-content {
        padding: 0 15px;
    }
    
    .post-hero-title {
        font-size: 1.6rem;
    }
    
    .post-hero-meta {
        gap: 15px;
    }
    
    .post-content {
        padding: 25px;
    }
    
    .post-body.formatted-content {
        font-size: 1rem;
    }
    
    .post-footer {
        flex-direction: column;
        align-items: flex-start;
        gap: 20px;
    }
    
    .post-share {
        width: 100%;
        justify-content: flex-start;
    }
}
</style>

<?php include 'includes/footer.php'; ?>
