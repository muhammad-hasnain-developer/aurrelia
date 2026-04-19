<?php
/**
 * LUXEHOME - Admin Blog Posts Management
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/blog-posts.php';
    redirect('../login.php');
}

$pageTitle = 'Blog Posts';
$currentPage = 'blog-posts';

// Ensure blog_posts table exists
$db->query("CREATE TABLE IF NOT EXISTS blog_posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    content TEXT NOT NULL,
    excerpt TEXT NULL,
    featured_image VARCHAR(255) NULL,
    category VARCHAR(100) DEFAULT 'General',
    meta_title VARCHAR(255) NULL,
    meta_description TEXT NULL,
    is_active TINYINT(1) DEFAULT 1,
    is_featured TINYINT(1) DEFAULT 0,
    views INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");
$db->execute();

// Handle Delete
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // Delete featured image if exists
    $db->query("SELECT featured_image FROM blog_posts WHERE id = :id");
    $db->bind(':id', $id);
    $post = $db->single();
    
    if ($post && !empty($post['featured_image'])) {
        $imagePath = '../' . $post['featured_image'];
        if (file_exists($imagePath)) {
            unlink($imagePath);
        }
    }
    
    $db->query("DELETE FROM blog_posts WHERE id = :id");
    $db->bind(':id', $id);
    $db->execute();
    
    $_SESSION['success'] = 'Blog post deleted successfully';
    redirect('blog-posts.php');
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $title = sanitize($_POST['title'] ?? '');
    $slug = generateSlug($title);
    $content = $_POST['content'] ?? '';
    $excerpt = sanitize($_POST['excerpt'] ?? '');
    $category = sanitize($_POST['category'] ?? 'General');
    $metaTitle = sanitize($_POST['meta_title'] ?? '');
    $metaDescription = sanitize($_POST['meta_description'] ?? '');
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
    
    // Handle image upload
    $featuredImage = '';
    if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === 0) {
        $uploadDir = '../uploads/blog/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $filename = time() . '_' . basename($_FILES['featured_image']['name']);
        $targetFile = $uploadDir . $filename;
        if (move_uploaded_file($_FILES['featured_image']['tmp_name'], $targetFile)) {
            $featuredImage = 'uploads/blog/' . $filename;
        }
    }
    
    if ($id > 0) {
        // Update
        if ($featuredImage) {
            $db->query("UPDATE blog_posts SET 
                title = :title, slug = :slug, content = :content, excerpt = :excerpt,
                featured_image = :featured_image, category = :category,
                meta_title = :meta_title, meta_description = :meta_description,
                is_active = :is_active, is_featured = :is_featured 
                WHERE id = :id");
            $db->bind(':featured_image', $featuredImage);
        } else {
            $db->query("UPDATE blog_posts SET 
                title = :title, slug = :slug, content = :content, excerpt = :excerpt,
                category = :category, meta_title = :meta_title, meta_description = :meta_description,
                is_active = :is_active, is_featured = :is_featured 
                WHERE id = :id");
        }
        $db->bind(':id', $id);
        $db->bind(':title', $title);
        $db->bind(':slug', $slug);
        $db->bind(':content', $content);
        $db->bind(':excerpt', $excerpt);
        $db->bind(':category', $category);
        $db->bind(':meta_title', $metaTitle);
        $db->bind(':meta_description', $metaDescription);
        $db->bind(':is_active', $isActive);
        $db->bind(':is_featured', $isFeatured);
        $db->execute();
        
        $_SESSION['success'] = 'Blog post updated successfully';
    } else {
        // Insert
        $db->query("INSERT INTO blog_posts 
            (title, slug, content, excerpt, featured_image, category, meta_title, meta_description, is_active, is_featured)
            VALUES 
            (:title, :slug, :content, :excerpt, :featured_image, :category, :meta_title, :meta_description, :is_active, :is_featured)");
        $db->bind(':title', $title);
        $db->bind(':slug', $slug);
        $db->bind(':content', $content);
        $db->bind(':excerpt', $excerpt);
        $db->bind(':featured_image', $featuredImage);
        $db->bind(':category', $category);
        $db->bind(':meta_title', $metaTitle);
        $db->bind(':meta_description', $metaDescription);
        $db->bind(':is_active', $isActive);
        $db->bind(':is_featured', $isFeatured);
        $db->execute();
        
        $_SESSION['success'] = 'Blog post created successfully';
    }
    
    redirect('blog-posts.php');
}

// Get all blog posts
$db->query("SELECT * FROM blog_posts ORDER BY created_at DESC");
$blogPosts = $db->resultSet();

// Get post for editing
$editPost = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $db->query("SELECT * FROM blog_posts WHERE id = :id");
    $db->bind(':id', $id);
    $editPost = $db->single();
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="admin-main">
    <div class="admin-content">
        <div class="content-header">
            <h1>Blog Posts Management</h1>
            <a href="?add=1" class="btn btn-primary"><i class="fas fa-plus"></i> Add New Post</a>
        </div>

        <?php displayFlashMessage(); ?>

        <?php if (isset($_GET['add']) || $editPost): ?>
        <!-- Add/Edit Form -->
        <div class="card">
            <div class="card-header">
                <h3><?php echo $editPost ? 'Edit Blog Post' : 'Add New Blog Post'; ?></h3>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <?php if ($editPost): ?>
                    <input type="hidden" name="id" value="<?php echo $editPost['id']; ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label>Title *</label>
                        <input type="text" name="title" class="form-control" required
                            value="<?php echo $editPost['title'] ?? ''; ?>">
                    </div>

                    <div class="form-group">
                        <label>Content *</label>
                        <textarea name="content" class="form-control" rows="10" required><?php echo $editPost['content'] ?? ''; ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Excerpt</label>
                        <textarea name="excerpt" class="form-control" rows="3"><?php echo $editPost['excerpt'] ?? ''; ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Category</label>
                        <input type="text" name="category" class="form-control"
                            value="<?php echo $editPost['category'] ?? 'General'; ?>">
                    </div>

                    <div class="form-group">
                        <label>Featured Image</label>
                        <input type="file" name="featured_image" class="form-control" accept="image/*">
                        <?php if ($editPost && $editPost['featured_image']): ?>
                        <small>Current: <img src="../<?php echo $editPost['featured_image']; ?>" style="width: 100px; margin-top: 10px;"></small>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label>Meta Title</label>
                        <input type="text" name="meta_title" class="form-control"
                            value="<?php echo $editPost['meta_title'] ?? ''; ?>">
                    </div>

                    <div class="form-group">
                        <label>Meta Description</label>
                        <textarea name="meta_description" class="form-control" rows="2"><?php echo $editPost['meta_description'] ?? ''; ?></textarea>
                    </div>

                    <div class="form-group">
                        <label class="d-block">
                            <input type="checkbox" name="is_active" value="1" 
                                <?php echo !isset($editPost) || ($editPost['is_active'] ?? 1) ? 'checked' : ''; ?>>
                            Active
                        </label>
                        <label class="d-block">
                            <input type="checkbox" name="is_featured" value="1" 
                                <?php echo ($editPost['is_featured'] ?? 0) ? 'checked' : ''; ?>>
                            Featured Post
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <?php echo $editPost ? 'Update Post' : 'Create Post'; ?>
                    </button>
                    <a href="blog-posts.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
        <?php else: ?>
        <!-- List View -->
        <div class="card">
            <div class="card-header">
                <h3>All Blog Posts (<?php echo count($blogPosts); ?>)</h3>
            </div>
            <div class="card-body">
                <?php if (count($blogPosts) > 0): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Title</th>
                                <th>Category</th>
                                <th>Views</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($blogPosts as $post): ?>
                            <tr>
                                <td>
                                    <?php if ($post['featured_image']): ?>
                                    <img src="../<?php echo $post['featured_image']; ?>" alt="" style="width: 60px; height: 40px; object-fit: cover;">
                                    <?php else: ?>
                                    <span class="text-muted">No image</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo $post['title']; ?>
                                    <?php if ($post['is_featured']): ?>
                                    <span class="badge badge-warning">Featured</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $post['category']; ?></td>
                                <td><?php echo number_format($post['views']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $post['is_active'] ? 'success' : 'danger'; ?>">
                                        <?php echo $post['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($post['created_at'])); ?></td>
                                <td>
                                    <a href="?edit=<?php echo $post['id']; ?>" class="btn btn-sm btn-primary">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="?action=delete&id=<?php echo $post['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="alert alert-info">No blog posts yet. <a href="?add=1">Create your first post</a>.</div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
