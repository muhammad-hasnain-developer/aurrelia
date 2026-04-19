<?php
// Admin Testimonials Management - List Page
ob_start();
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
require_once '../includes/config.php';

// Check if user is logged in and is admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/testimonials.php';
    redirect('../login.php');
}

$pageTitle = 'Manage Testimonials';
$currentPage = 'testimonials';

// Ensure testimonials table has required columns
try {
    $db->query("ALTER TABLE testimonials ADD COLUMN IF NOT EXISTS is_active TINYINT(1) DEFAULT 1");
    $db->execute();
} catch (Exception $e) {
    // Column may already exist
}
try {
    $db->query("ALTER TABLE testimonials ADD COLUMN IF NOT EXISTS is_featured TINYINT(1) DEFAULT 0");
    $db->execute();
} catch (Exception $e) {
    // Column may already exist
}

// Handle delete action (must be before header.php)
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // Delete testimonial image if exists
    $db->query("SELECT avatar FROM testimonials WHERE id = :id");
    $db->bind(':id', $id);
    $testimonial = $db->single();
    
    if ($testimonial && !empty($testimonial['avatar'])) {
        $imagePath = '../assets/images/testimonials/' . $testimonial['avatar'];
        if (file_exists($imagePath) && $testimonial['avatar'] !== 'avatar-default.jpg') {
            unlink($imagePath);
        }
    }
    
    $db->query("DELETE FROM testimonials WHERE id = :id");
    $db->bind(':id', $id);
    if ($db->execute()) {
        setFlashMessage('Testimonial deleted successfully!', 'success');
    } else {
        setFlashMessage('Failed to delete testimonial.', 'danger');
    }
    redirect('testimonials.php');
    exit();
}

// Handle toggle status (must be before header.php)
if (isset($_GET['action']) && $_GET['action'] === 'toggle' && isset($_GET['id']) && isset($_GET['field'])) {
    $id = intval($_GET['id']);
    $field = $_GET['field'] === 'is_active' ? 'is_active' : 'is_featured';
    
    $db->query("UPDATE testimonials SET {$field} = NOT {$field} WHERE id = :id");
    $db->bind(':id', $id);
    if ($db->execute()) {
        setFlashMessage('Status updated successfully!', 'success');
    } else {
        setFlashMessage('Failed to update status.', 'danger');
    }
    redirect('testimonials.php');
    exit();
}

require_once 'includes/header.php';

// Get all testimonials
$db->query("SELECT * FROM testimonials ORDER BY created_at DESC");
$testimonials = $db->resultSet();

// Get counts
$db->query("SELECT COUNT(*) as total FROM testimonials");
$totalCount = $db->single()['total'];

$db->query("SELECT COUNT(*) as featured FROM testimonials WHERE is_featured = 1");
$featuredCount = $db->single()['featured'];

$db->query("SELECT COUNT(*) as active FROM testimonials WHERE is_active = 1");
$activeCount = $db->single()['active'];
?>

<div class="admin-wrapper">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="admin-main">
        <div class="admin-content">
            <header class="admin-header">
                <h1>Manage Testimonials</h1>
                <div class="admin-header-actions">
                    <a href="testimonials-add.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Testimonial
                    </a>
                </div>
            </header>
    
    <?php if ($flash = getFlashMessage()): ?>
    <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show">
        <?php echo $flash['message']; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    
    <!-- Stats Cards -->
    <div class="stats-grid mb-4">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <i class="fas fa-comments"></i>
            </div>
            <div class="stat-info">
                <span class="stat-value"><?php echo $totalCount; ?></span>
                <span class="stat-label">Total Testimonials</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                <i class="fas fa-star"></i>
            </div>
            <div class="stat-info">
                <span class="stat-value"><?php echo $featuredCount; ?></span>
                <span class="stat-label">Featured</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-info">
                <span class="stat-value"><?php echo $activeCount; ?></span>
                <span class="stat-label">Active</span>
            </div>
        </div>
    </div>
    
    <!-- Testimonials Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-list"></i> All Testimonials</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th width="80">Avatar</th>
                            <th>Customer</th>
                            <th>Comment</th>
                            <th width="100">Rating</th>
                            <th width="100">Status</th>
                            <th width="120">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($testimonials)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                <i class="fas fa-inbox fa-2x mb-2"></i>
                                <p>No testimonials found. <a href="testimonials-add.php">Add your first testimonial</a>.</p>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($testimonials as $testimonial): ?>
                        <tr>
                            <td>
                                <img src="../assets/images/testimonials/<?php echo htmlspecialchars($testimonial['avatar'] ?: 'avatar-default.jpg'); ?>" 
                                     alt="<?php echo htmlspecialchars($testimonial['name']); ?>" 
                                     class="rounded-circle" 
                                     style="width: 50px; height: 50px; object-fit: cover;">
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($testimonial['name']); ?></strong>
                                <?php if ($testimonial['email']): ?>
                                <br><small class="text-muted"><?php echo htmlspecialchars($testimonial['email']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <p class="mb-0 text-truncate" style="max-width: 300px;" title="<?php echo htmlspecialchars($testimonial['comment']); ?>">
                                    "<?php echo htmlspecialchars(substr($testimonial['comment'], 0, 80)) . (strlen($testimonial['comment']) > 80 ? '...' : ''); ?>"
                                </p>
                            </td>
                            <td>
                                <span class="badge bg-warning text-dark">
                                    <?php echo str_repeat('<i class="fas fa-star"></i>', $testimonial['rating']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="d-flex flex-column gap-1">
                                    <a href="testimonials-action.php?action=toggle&field=is_active&id=<?php echo $testimonial['id']; ?>" 
                                       class="badge <?php echo $testimonial['is_active'] ? 'bg-success' : 'bg-secondary'; ?> text-decoration-none">
                                        <?php echo $testimonial['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </a>
                                    <a href="testimonials-action.php?action=toggle&field=is_featured&id=<?php echo $testimonial['id']; ?>" 
                                       class="badge <?php echo $testimonial['is_featured'] ? 'bg-info' : 'bg-light text-dark'; ?> text-decoration-none">
                                        <?php echo $testimonial['is_featured'] ? 'Featured' : 'Not Featured'; ?>
                                    </a>
                                </div>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="testimonials-edit.php?id=<?php echo $testimonial['id']; ?>" 
                                       class="btn btn-outline-primary" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="testimonials-action.php?action=delete&id=<?php echo $testimonial['id']; ?>" 
                                       class="btn btn-outline-danger" 
                                       title="Delete"
                                       onclick="return confirm('Are you sure you want to delete this testimonial?');">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
.admin-content {
    padding: 20px;
}

.admin-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

.admin-header h1 {
    font-size: 1.8rem;
    margin: 0;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}

.stat-card {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
}

.stat-icon {
    width: 50px;
    height: 50px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 20px;
}

.stat-value {
    font-size: 24px;
    font-weight: 700;
    display: block;
    color: #333;
}

.stat-label {
    font-size: 13px;
    color: #888;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .admin-header {
        flex-direction: column;
        gap: 15px;
        text-align: center;
    }
}
</style>

    </div><!-- admin-content -->
    </div><!-- admin-main -->
</div><!-- admin-wrapper -->

<?php require_once 'includes/footer.php'; ?>
