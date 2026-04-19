<?php
/**
 * LUXEHOME - Admin Pages Content Management
 * Manage Shipping, Returns, Terms, Privacy pages content
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/pages-content.php';
    redirect('../login.php');
}

$pageTitle = 'Pages Content';
$currentPage = 'pages-content';

// Ensure pages_content table exists
$db->query("CREATE TABLE IF NOT EXISTS pages_content (
    id INT AUTO_INCREMENT PRIMARY KEY,
    page_key VARCHAR(50) UNIQUE NOT NULL,
    page_title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    meta_title VARCHAR(255) NULL,
    meta_description TEXT NULL,
    is_active TINYINT(1) DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");
$db->execute();

// Insert default pages if not exist
$defaultPages = [
    'shipping' => ['Shipping Information', 'Shipping Info', ''],
    'returns' => ['Returns & Exchanges', 'Returns & Exchanges', ''],
    'terms' => ['Terms & Conditions', 'Terms & Conditions', ''],
    'privacy' => ['Privacy Policy', 'Privacy Policy', '']
];

foreach ($defaultPages as $key => $data) {
    $db->query("INSERT IGNORE INTO pages_content (page_key, page_title, content, meta_title) 
                VALUES (:key, :title, :content, :meta)");
    $db->bind(':key', $key);
    $db->bind(':title', $data[0]);
    $db->bind(':content', $data[2]);
    $db->bind(':meta', $data[1]);
    $db->execute();
}

// Handle Save
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pageKey = sanitize($_POST['page_key'] ?? '');
    $pageTitle = sanitize($_POST['page_title'] ?? '');
    $content = $_POST['content'] ?? '';
    $metaTitle = sanitize($_POST['meta_title'] ?? '');
    $metaDescription = sanitize($_POST['meta_description'] ?? '');
    
    $db->query("UPDATE pages_content SET 
        page_title = :page_title, content = :content,
        meta_title = :meta_title, meta_description = :meta_description
        WHERE page_key = :page_key");
    $db->bind(':page_key', $pageKey);
    $db->bind(':page_title', $pageTitle);
    $db->bind(':content', $content);
    $db->bind(':meta_title', $metaTitle);
    $db->bind(':meta_description', $metaDescription);
    $db->execute();
    
    $_SESSION['success'] = 'Page content updated successfully';
    redirect('pages-content.php?page=' . $pageKey);
}

// Get current page
$currentPageKey = isset($_GET['page']) ? sanitize($_GET['page']) : 'shipping';
$allowedPages = ['shipping', 'returns', 'terms', 'privacy'];
if (!in_array($currentPageKey, $allowedPages)) {
    $currentPageKey = 'shipping';
}

// Get page content
$db->query("SELECT * FROM pages_content WHERE page_key = :key");
$db->bind(':key', $currentPageKey);
$pageContent = $db->single();

// Get all pages for sidebar
$db->query("SELECT page_key, page_title FROM pages_content ORDER BY id ASC");
$allPages = $db->resultSet();

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="admin-main">
    <div class="admin-content">
        <div class="content-header">
            <h1>Pages Content Management</h1>
        </div>

        <?php displayFlashMessage(); ?>

        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-3">
                <div class="card">
                    <div class="card-header">
                        <h5>Pages</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <?php foreach ($allPages as $page): ?>
                            <a href="?page=<?php echo $page['page_key']; ?>" 
                               class="list-group-item list-group-item-action <?php echo $currentPageKey === $page['page_key'] ? 'active' : ''; ?>">
                                <?php echo $page['page_title']; ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Editor -->
            <div class="col-lg-9">
                <div class="card">
                    <div class="card-header">
                        <h3>Edit: <?php echo $pageContent['page_title']; ?></h3>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="page_key" value="<?php echo $pageContent['page_key']; ?>">

                            <div class="form-group">
                                <label>Page Title</label>
                                <input type="text" name="page_title" class="form-control" 
                                    value="<?php echo $pageContent['page_title']; ?>">
                            </div>

                            <div class="form-group">
                                <label>Meta Title</label>
                                <input type="text" name="meta_title" class="form-control" 
                                    value="<?php echo $pageContent['meta_title']; ?>">
                            </div>

                            <div class="form-group">
                                <label>Meta Description</label>
                                <textarea name="meta_description" class="form-control" rows="2"><?php echo $pageContent['meta_description']; ?></textarea>
                            </div>

                            <div class="form-group">
                                <label>Page Content (HTML allowed)</label>
                                <textarea name="content" class="form-control" rows="20" id="pageContent"><?php echo htmlspecialchars($pageContent['content']); ?></textarea>
                            </div>

                            <div class="form-group">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-save"></i> Save Changes
                                </button>
                                <a href="../<?php echo $pageContent['page_key']; ?>.php" target="_blank" class="btn btn-outline-secondary btn-lg">
                                    <i class="fas fa-eye"></i> View Page
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
