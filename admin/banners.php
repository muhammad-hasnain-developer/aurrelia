<?php
/**
 * LUXEHOME - Admin Banners Management
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/banners.php';
    redirect('../login.php');
}

$pageTitle = 'Banners';

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $db->query("SELECT image FROM banners WHERE id = ?");
    $banner = $db->single([$id]);
    if ($banner && file_exists('../' . $banner['image'])) {
        unlink('../' . $banner['image']);
    }
    $db->query("DELETE FROM banners WHERE id = ?");
    $db->execute([$id]);
    $_SESSION['success'] = 'Banner deleted successfully';
    redirect('banners.php');
}

// Get all banners
$db->query("SELECT * FROM banners ORDER BY created_at DESC");
$banners = $db->resultSet();

include 'includes/header.php';
?>

<div class="admin-wrapper">
    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="admin-main">
        <!-- Header -->
        <header class="admin-header">
            <h1>Banners Management</h1>
            <div class="admin-user">
                <a href="../index.php" class="btn btn-sm btn-primary me-2">
                    <i class="fas fa-home"></i> Back to Website
                </a>
                <span><?php echo $_SESSION['user_first_name']; ?></span>
                <a href="../logout.php" class="btn btn-sm btn-outline">Logout</a>
            </div>
        </header>
        
        <!-- Content -->
        <div class="admin-content">
            <div class="content-card">
                <div class="card-header">
                    <h3>All Banners</h3>
                    <a href="banner-add.php" class="btn btn-primary">+ Add Banner</a>
                </div>

                <!-- Banners Grid -->
                <div class="banners-grid">
                    <?php if (!empty($banners)): ?>
                        <?php foreach ($banners as $banner): ?>
                        <div class="banner-card">
                            <div class="banner-image">
                                <img src="../<?php echo htmlspecialchars($banner['image']); ?>" alt="Banner">
                            </div>
                            <div class="banner-info">
                                <h4><?php echo htmlspecialchars($banner['title']); ?></h4>
                                <p><?php echo htmlspecialchars($banner['description']); ?></p>
                                <p><strong>Position:</strong> <?php echo htmlspecialchars($banner['position']); ?> | <strong>Order:</strong> <?php echo intval($banner['sort_order']); ?> | <strong>Status:</strong> <?php echo $banner['is_active'] ? 'Active' : 'Inactive'; ?></p>
                                <p><strong>Link:</strong> <?php echo htmlspecialchars($banner['link'] ?: 'n/a'); ?> | <strong>Button:</strong> <?php echo htmlspecialchars($banner['button_text'] ?: '-'); ?></p>
                                <small>Created: <?php echo date('M d, Y', strtotime($banner['created_at'])); ?></small>
                            </div>
                            <div class="banner-actions">
                                <a href="banner-edit.php?id=<?php echo $banner['id']; ?>" class="btn btn-sm btn-info">Edit</a>
                                <a href="banners.php?delete=<?php echo $banner['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center" style="padding: 40px;">
                            <p>No banners found</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.banners-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 20px;
}

.banner-card {
    border: 1px solid #ddd;
    border-radius: 4px;
    overflow: hidden;
    background: #fff;
}

.banner-image {
    width: 100%;
    height: 150px;
    overflow: hidden;
    background: #f5f5f5;
}

.banner-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.banner-info {
    padding: 15px;
}

.banner-info h4 {
    margin: 0 0 5px 0;
    font-size: 14px;
}

.banner-info p {
    margin: 0 0 10px 0;
    font-size: 12px;
    color: #666;
}

.banner-actions {
    padding: 10px 15px;
    border-top: 1px solid #eee;
    display: flex;
    gap: 5px;
}

.banner-actions .btn {
    flex: 1;
    text-align: center;
}
</style>

<?php include 'includes/footer.php'; ?>
