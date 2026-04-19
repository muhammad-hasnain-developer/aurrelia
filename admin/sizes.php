<?php
/**
 * AURELIA - Product Sizes Management
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/sizes.php';
    redirect('../login.php');
}

$pageTitle = 'Manage Sizes';
$currentPage = 'sizes';

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sizeId = intval($_POST['size_id'] ?? 0);
    $sizeName = sanitize($_POST['size_name']);
    $sizeValue = sanitize($_POST['size_value']);
    $sortOrder = intval($_POST['sort_order'] ?? 0);
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    if ($sizeId > 0) {
        // Update
        $db->query("UPDATE product_sizes SET size_name = :name, size_value = :value, sort_order = :sort, is_active = :active WHERE id = :id");
        $db->bind(':id', $sizeId);
    } else {
        // Insert
        $db->query("INSERT INTO product_sizes (size_name, size_value, sort_order, is_active) VALUES (:name, :value, :sort, :active)");
    }
    $db->bind(':name', $sizeName);
    $db->bind(':value', $sizeValue);
    $db->bind(':sort', $sortOrder);
    $db->bind(':active', $isActive);
    $db->execute();

    setFlashMessage('success', 'Size saved successfully!');
    redirect('sizes.php');
}

// Handle Delete
if (isset($_GET['delete'])) {
    $sizeId = intval($_GET['delete']);
    $db->query("DELETE FROM product_sizes WHERE id = :id");
    $db->bind(':id', $sizeId);
    $db->execute();
    setFlashMessage('success', 'Size deleted!');
    redirect('sizes.php');
}

// Handle Toggle
if (isset($_GET['toggle'])) {
    $sizeId = intval($_GET['toggle']);
    $db->query("UPDATE product_sizes SET is_active = NOT is_active WHERE id = :id");
    $db->bind(':id', $sizeId);
    $db->execute();
    setFlashMessage('success', 'Status updated!');
    redirect('sizes.php');
}

// Get all sizes
$sizes = [];
try {
    $db->query("SELECT * FROM product_sizes ORDER BY sort_order, size_value");
    $sizes = $db->resultSet();
} catch (Exception $e) {
    $tableError = true;
}

include 'includes/header.php';
?>

<div class="admin-wrapper">
    <?php include 'includes/sidebar.php'; ?>

    <div class="admin-main">
        <div class="admin-content">
            <header class="admin-header">
                <h1>Manage Product Sizes</h1>
                <div class="admin-header-actions">
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSizeModal">
                        <i class="fas fa-plus"></i> Add Size
                    </button>
                </div>
            </header>

            <?php displayFlashMessage(); ?>

            <?php if (isset($tableError)): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                <strong>Table Missing!</strong> Please run <code>setup_product_variants.sql</code> first.
            </div>
            <?php endif; ?>

            <!-- Sizes Table -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Size Name</th>
                                    <th>Size Value</th>
                                    <th>Sort Order</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($sizes as $size): ?>
                                <tr>
                                    <td><?php echo $size['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($size['size_name']); ?></strong></td>
                                    <td><span class="badge bg-primary"><?php echo $size['size_value']; ?></span></td>
                                    <td><?php echo $size['sort_order']; ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $size['is_active'] ? 'success' : 'secondary'; ?>">
                                            <?php echo $size['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline" onclick="editSize(<?php echo $size['id']; ?>, '<?php echo htmlspecialchars($size['size_name']); ?>', '<?php echo $size['size_value']; ?>', <?php echo $size['sort_order']; ?>, <?php echo $size['is_active']; ?>)" data-bs-toggle="modal" data-bs-target="#addSizeModal">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a href="?toggle=<?php echo $size['id']; ?>" class="btn btn-sm btn-<?php echo $size['is_active'] ? 'warning' : 'success'; ?>">
                                            <i class="fas fa-<?php echo $size['is_active'] ? 'eye-slash' : 'eye'; ?>"></i>
                                        </a>
                                        <a href="?delete=<?php echo $size['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this size?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Add/Edit Size Modal -->
<div class="modal fade" id="addSizeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Add Size</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="size_id" id="sizeId" value="0">
                    <div class="mb-3">
                        <label class="form-label">Size Name *</label>
                        <input type="text" name="size_name" id="sizeName" class="form-control" placeholder="e.g. Extra Large" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Size Value *</label>
                        <input type="text" name="size_value" id="sizeValue" class="form-control" placeholder="e.g. XL" required>
                        <small class="text-muted">Short code shown to customers</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Sort Order</label>
                        <input type="number" name="sort_order" id="sortOrder" class="form-control" value="0" min="0">
                    </div>
                    <div class="form-check">
                        <input type="checkbox" name="is_active" id="isActive" class="form-check-input" value="1" checked>
                        <label class="form-check-label" for="isActive">Active</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Size</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editSize(id, name, value, sort, active) {
    document.getElementById('modalTitle').textContent = 'Edit Size';
    document.getElementById('sizeId').value = id;
    document.getElementById('sizeName').value = name;
    document.getElementById('sizeValue').value = value;
    document.getElementById('sortOrder').value = sort;
    document.getElementById('isActive').checked = active == 1;
}

// Reset modal on open
document.getElementById('addSizeModal').addEventListener('show.bs.modal', function (event) {
    if (event.relatedTarget && !event.relatedTarget.onclick) {
        document.getElementById('modalTitle').textContent = 'Add Size';
        document.getElementById('sizeId').value = 0;
        document.getElementById('sizeName').value = '';
        document.getElementById('sizeValue').value = '';
        document.getElementById('sortOrder').value = 0;
        document.getElementById('isActive').checked = true;
    }
});
</script>

<?php include 'includes/footer.php'; ?>
