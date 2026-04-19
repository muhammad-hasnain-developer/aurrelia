<?php
/**
 * AURELIA - Admin Shades Management
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/shades.php';
    redirect('../login.php');
}

$pageTitle = 'Manage Shades';
$currentPage = 'shades';

// Handle Add Shade
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_shade'])) {
    $shadeName = sanitize($_POST['shade_name']);
    $shadeColor = sanitize($_POST['shade_color']);
    $sortOrder = intval($_POST['sort_order']);

    try {
        $db->query("INSERT INTO product_shades (shade_name, shade_color_code, sort_order) VALUES (:name, :color, :sort)");
        $db->bind(':name', $shadeName);
        $db->bind(':color', $shadeColor);
        $db->bind(':sort', $sortOrder);
        $db->execute();
        setFlashMessage('success', 'Shade added successfully!');
    } catch (Exception $e) {
        setFlashMessage('danger', 'Failed to add shade. Table may not exist yet.');
    }
    redirect('shades.php');
}

// Handle Edit Shade
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_shade'])) {
    $shadeId = intval($_POST['shade_id']);
    $shadeName = sanitize($_POST['shade_name']);
    $shadeColor = sanitize($_POST['shade_color']);
    $sortOrder = intval($_POST['sort_order']);

    try {
        $db->query("UPDATE product_shades SET shade_name = :name, shade_color_code = :color, sort_order = :sort WHERE id = :id");
        $db->bind(':name', $shadeName);
        $db->bind(':color', $shadeColor);
        $db->bind(':sort', $sortOrder);
        $db->bind(':id', $shadeId);
        $db->execute();
        setFlashMessage('success', 'Shade updated successfully!');
    } catch (Exception $e) {
        setFlashMessage('danger', 'Failed to update shade.');
    }
    redirect('shades.php');
}

// Handle Toggle Status
if (isset($_GET['action']) && $_GET['action'] === 'toggle' && isset($_GET['id'])) {
    $shadeId = intval($_GET['id']);
    try {
        $db->query("UPDATE product_shades SET is_active = NOT is_active WHERE id = :id");
        $db->bind(':id', $shadeId);
        $db->execute();
        setFlashMessage('success', 'Shade status updated!');
    } catch (Exception $e) {
        setFlashMessage('danger', 'Failed to update status.');
    }
    redirect('shades.php');
}

// Handle Delete
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $shadeId = intval($_GET['id']);
    try {
        $db->query("DELETE FROM product_shades WHERE id = :id");
        $db->bind(':id', $shadeId);
        $db->execute();
        setFlashMessage('success', 'Shade deleted successfully!');
    } catch (Exception $e) {
        setFlashMessage('danger', 'Failed to delete shade. It may be linked to products.');
    }
    redirect('shades.php');
}

// Get all shades with product count
try {
    $db->query("SELECT ps.*, COUNT(psl.product_id) as product_count 
               FROM product_shades ps
               LEFT JOIN product_shade_links psl ON ps.id = psl.shade_id
               GROUP BY ps.id
               ORDER BY ps.sort_order, ps.shade_name");
    $shades = $db->resultSet();

    // Get total counts
    $db->query("SELECT COUNT(*) as total FROM product_shades");
    $totalShades = $db->single()['total'];

    $db->query("SELECT COUNT(*) as active FROM product_shades WHERE is_active = 1");
    $activeShades = $db->single()['active'];

    $db->query("SELECT COUNT(*) as linked FROM product_shade_links");
    $linkedProducts = $db->single()['linked'];

} catch (Exception $e) {
    $shades = [];
    $tableError = true;
    $totalShades = 0;
    $activeShades = 0;
    $linkedProducts = 0;
}

include 'includes/header.php';
?>

<div class="admin-wrapper">
    <?php include 'includes/sidebar.php'; ?>

    <div class="admin-main">
        <div class="admin-content">
            <header class="admin-header">
                <h1>Manage Shades</h1>
                <div class="admin-header-actions">
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addShadeModal">
                        <i class="fas fa-plus"></i> Add Shade
                    </button>
                </div>
            </header>

            <?php displayFlashMessage(); ?>

            <?php if (isset($tableError)): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                <strong>Table Missing!</strong> Please run the SQL file <code>setup_shades.sql</code> in phpMyAdmin first.
            </div>
            <?php endif; ?>

            <!-- Stats Cards -->
            <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 25px;">
                <div class="stat-card" style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <div style="color: #666; font-size: 14px; margin-bottom: 5px;">Total Shades</div>
                    <div style="font-size: 28px; font-weight: bold; color: #333;"><?php echo $totalShades; ?></div>
                </div>
                <div class="stat-card" style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); border-left: 4px solid #28a745;">
                    <div style="color: #666; font-size: 14px; margin-bottom: 5px;">Active Shades</div>
                    <div style="font-size: 28px; font-weight: bold; color: #333;"><?php echo $activeShades; ?></div>
                </div>
                <div class="stat-card" style="background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); border-left: 4px solid #C9A227;">
                    <div style="color: #666; font-size: 14px; margin-bottom: 5px;">Linked to Products</div>
                    <div style="font-size: 28px; font-weight: bold; color: #333;"><?php echo $linkedProducts; ?></div>
                </div>
            </div>

            <!-- Shades Cards Grid -->
            <div class="row">
                <?php foreach ($shades as $shade): ?>
                <div class="col-md-4 col-lg-3 mb-4">
                    <div class="card h-100" style="border-radius: 12px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                        <div style="height: 100px; background: <?php echo $shade['shade_color_code']; ?>; display: flex; align-items: center; justify-content: center;">
                            <div style="width: 60px; height: 60px; border-radius: 50%; background: white; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 8px rgba(0,0,0,0.2);">
                                <div style="width: 50px; height: 50px; border-radius: 50%; background: <?php echo $shade['shade_color_code']; ?>;"></div>
                            </div>
                        </div>
                        <div class="card-body text-center">
                            <h5 class="card-title mb-1"><?php echo htmlspecialchars($shade['shade_name']); ?></h5>
                            <p class="text-muted mb-2"><code><?php echo $shade['shade_color_code']; ?></code></p>
                            <div class="d-flex justify-content-center gap-2 mb-2">
                                <span class="badge bg-<?php echo $shade['is_active'] ? 'success' : 'secondary'; ?>">
                                    <?php echo $shade['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                                <span class="badge bg-info" title="Products using this shade">
                                    <i class="fas fa-box"></i> <?php echo $shade['product_count']; ?>
                                </span>
                            </div>
                            <p class="small text-muted mb-3">Order: <?php echo $shade['sort_order']; ?></p>
                            <div class="btn-group w-100">
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editShadeModal<?php echo $shade['id']; ?>">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <a href="?action=toggle&id=<?php echo $shade['id']; ?>" class="btn btn-sm btn-<?php echo $shade['is_active'] ? 'warning' : 'success'; ?>">
                                    <i class="fas fa-<?php echo $shade['is_active'] ? 'eye-slash' : 'eye'; ?>"></i>
                                </a>
                                <a href="?action=delete&id=<?php echo $shade['id']; ?>" class="btn btn-sm btn-danger confirm-delete">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <?php if (empty($shades) && !isset($tableError)): ?>
            <div class="text-center py-5">
                <i class="fas fa-palette fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No Shades Found</h5>
                <p class="text-muted">Click "Add Shade" to create your first shade.</p>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<!-- Add Shade Modal -->
<div class="modal fade" id="addShadeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Shade</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Shade Name</label>
                        <input type="text" name="shade_name" class="form-control" placeholder="e.g., Page Vine, Peach Pit" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Color Code</label>
                        <input type="color" name="shade_color" class="form-control form-control-color" value="#722F37" required>
                        <small class="text-muted">Click to select shade color</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Sort Order</label>
                        <input type="number" name="sort_order" class="form-control" value="0" min="0">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_shade" class="btn btn-primary">Add Shade</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Shade Modals -->
<?php foreach ($shades as $shade): ?>
<div class="modal fade" id="editShadeModal<?php echo $shade['id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Shade</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="shade_id" value="<?php echo $shade['id']; ?>">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Shade Name</label>
                        <input type="text" name="shade_name" class="form-control" value="<?php echo htmlspecialchars($shade['shade_name']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Color Code</label>
                        <input type="color" name="shade_color" class="form-control form-control-color" value="<?php echo $shade['shade_color_code']; ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Sort Order</label>
                        <input type="number" name="sort_order" class="form-control" value="<?php echo $shade['sort_order']; ?>" min="0">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_shade" class="btn btn-primary">Update Shade</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php include 'includes/footer.php'; ?>
