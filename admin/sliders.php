<?php
/**
 * LUXEHOME - Admin Sliders/Banners Management
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/sliders.php';
    redirect('../login.php');
}

$pageTitle = 'Manage Sliders';

// Handle delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // Get image to delete file
    $db->query("SELECT image FROM banners WHERE id = ?");
    $db->bind(1, $id);
    $banner = $db->single();
    
    if ($banner && $banner['image']) {
        $imagePath = '../uploads/banners/' . $banner['image'];
        if (file_exists($imagePath)) {
            unlink($imagePath);
        }
    }
    
    $db->query("DELETE FROM banners WHERE id = ?");
    $db->bind(1, $id);
    $db->execute();
    
    $_SESSION['success'] = 'Slider deleted successfully!';
    redirect('sliders.php');
}

// Handle status toggle
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    $db->query("UPDATE banners SET is_active = NOT is_active WHERE id = ?");
    $db->bind(1, $id);
    $db->execute();
    $_SESSION['success'] = 'Status updated!';
    redirect('sliders.php');
}

// Get all sliders
$db->query("SELECT * FROM banners WHERE position = 'home_main' ORDER BY sort_order ASC, id DESC");
$sliders = $db->resultSet();

include 'includes/header.php';
?>

<div class="admin-wrapper">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="admin-main">
        <header class="admin-header">
            <h1><i class="fas fa-images"></i> Manage Sliders</h1>
            <div class="admin-user">
                <a href="slider-add.php" class="btn btn-sm btn-success me-2">
                    <i class="fas fa-plus"></i> Add New Slider
                </a>
                <span><?php echo $_SESSION['user_first_name']; ?></span>
                <a href="../logout.php" class="btn btn-sm btn-outline">Logout</a>
            </div>
        </header>

        <div class="admin-content">
            <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
            <?php endif; ?>

            <div class="content-card">
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th width="60">Order</th>
                                <th width="120">Preview</th>
                                <th>Title & Subtitle</th>
                                <th>Link</th>
                                <th width="80">Status</th>
                                <th width="150">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($sliders)): ?>
                                <?php foreach ($sliders as $slider): ?>
                                <tr>
                                    <td>
                                        <span class="sort-order"><?php echo $slider['sort_order']; ?></span>
                                    </td>
                                    <td>
                                        <?php if ($slider['image']): ?>
                                        <img src="../uploads/banners/<?php echo htmlspecialchars($slider['image']); ?>" 
                                             alt="" class="slider-thumb">
                                        <?php else: ?>
                                        <div class="no-image">No Image</div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($slider['title']); ?></strong>
                                        <?php if ($slider['subtitle']): ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($slider['subtitle']); ?></small>
                                        <?php endif; ?>
                                        <?php if ($slider['description']): ?>
                                        <br><small class="text-gray"><?php echo substr(htmlspecialchars($slider['description']), 0, 80); ?>...</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($slider['link']): ?>
                                        <a href="<?php echo htmlspecialchars($slider['link']); ?>" target="_blank" class="text-info">
                                            <?php echo substr(htmlspecialchars($slider['link']), 0, 30); ?>
                                        </a>
                                        <?php else: ?>
                                        <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="sliders.php?toggle=<?php echo $slider['id']; ?>" 
                                           class="badge <?php echo $slider['is_active'] ? 'badge-success' : 'badge-danger'; ?>">
                                            <?php echo $slider['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </a>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="slider-edit.php?id=<?php echo $slider['id']; ?>" 
                                               class="btn btn-sm btn-primary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="sliders.php?delete=<?php echo $slider['id']; ?>" 
                                               class="btn btn-sm btn-danger" 
                                               onclick="return confirm('Are you sure you want to delete this slider?');"
                                               title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4">
                                        <div class="empty-state">
                                            <i class="fas fa-images fa-3x text-muted mb-3"></i>
                                            <p>No sliders found. <a href="slider-add.php">Create your first slider</a></p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.slider-thumb {
    width: 100px;
    height: 60px;
    object-fit: cover;
    border-radius: 6px;
    border: 1px solid #ddd;
}
.no-image {
    width: 100px;
    height: 60px;
    background: #f5f5f5;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #999;
    font-size: 12px;
}
.sort-order {
    display: inline-block;
    width: 30px;
    height: 30px;
    background: #667eea;
    color: white;
    border-radius: 50%;
    text-align: center;
    line-height: 30px;
    font-weight: 600;
}
.empty-state {
    padding: 40px;
    text-align: center;
}
.text-gray {
    color: #888;
}
</style>

<?php include 'includes/footer.php'; ?>
