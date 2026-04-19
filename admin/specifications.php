<?php
/**
 * AURELIA - Admin Specifications Management
 * Manage product specifications/specs
 */
require_once '../includes/config.php';

// Check admin login
if (!isAdmin()) {
    redirect('login.php');
}

$pageTitle = 'Specifications';
$currentPage = 'specifications';

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = sanitize($_POST['name']);
        $displayName = sanitize($_POST['display_name']);
        $type = sanitize($_POST['type']);
        $categoryId = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($name && $displayName) {
            try {
                $db->query("INSERT INTO product_specifications (name, display_name, type, category_id, is_active) VALUES (:name, :display_name, :type, :category_id, :is_active)");
                $db->bind(':name', $name);
                $db->bind(':display_name', $displayName);
                $db->bind(':type', $type);
                $db->bind(':category_id', $categoryId);
                $db->bind(':is_active', $isActive);
                $db->execute();
                setFlashMessage('success', 'Specification added successfully!');
            } catch (Exception $e) {
                setFlashMessage('error', 'Error adding specification: ' . $e->getMessage());
            }
        } else {
            setFlashMessage('error', 'Name and display name are required.');
        }
    } elseif ($action === 'edit') {
        $id = intval($_POST['id']);
        $name = sanitize($_POST['name']);
        $displayName = sanitize($_POST['display_name']);
        $type = sanitize($_POST['type']);
        $categoryId = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($id && $name && $displayName) {
            try {
                $db->query("UPDATE product_specifications SET name = :name, display_name = :display_name, type = :type, category_id = :category_id, is_active = :is_active WHERE id = :id");
                $db->bind(':id', $id);
                $db->bind(':name', $name);
                $db->bind(':display_name', $displayName);
                $db->bind(':type', $type);
                $db->bind(':category_id', $categoryId);
                $db->bind(':is_active', $isActive);
                $db->execute();
                setFlashMessage('success', 'Specification updated successfully!');
            } catch (Exception $e) {
                setFlashMessage('error', 'Error updating specification: ' . $e->getMessage());
            }
        } else {
            setFlashMessage('error', 'All fields are required.');
        }
    }
    redirect('specifications.php');
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    try {
        $db->query("DELETE FROM product_specifications WHERE id = :id");
        $db->bind(':id', $id);
        $db->execute();
        setFlashMessage('success', 'Specification deleted successfully!');
    } catch (Exception $e) {
        setFlashMessage('error', 'Error deleting specification: ' . $e->getMessage());
    }
    redirect('specifications.php');
}

// Handle toggle status
if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    try {
        $db->query("UPDATE product_specifications SET is_active = NOT is_active WHERE id = :id");
        $db->bind(':id', $id);
        $db->execute();
        setFlashMessage('success', 'Specification status updated!');
    } catch (Exception $e) {
        setFlashMessage('error', 'Error updating status: ' . $e->getMessage());
    }
    redirect('specifications.php');
}

// Get all specifications
$specs = [];
try {
    $db->query("SELECT ps.*, c.name as category_name 
                FROM product_specifications ps 
                LEFT JOIN categories c ON ps.category_id = c.id 
                ORDER BY ps.display_name");
    $specs = $db->resultSet();
} catch (Exception $e) {
    // Table might not exist - create it
    try {
        $db->query("CREATE TABLE IF NOT EXISTS product_specifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            display_name VARCHAR(100) NOT NULL,
            type ENUM('text', 'number', 'select', 'boolean') DEFAULT 'text',
            category_id INT NULL,
            is_active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_category (category_id),
            INDEX idx_active (is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->execute();
    } catch (Exception $e2) {
        // Ignore
    }
}

// Get categories for dropdown
$categories = [];
try {
    $db->query("SELECT id, name FROM categories WHERE is_active = 1 ORDER BY name");
    $categories = $db->resultSet();
} catch (Exception $e) {
    $categories = [];
}

// Get specification for edit
$editSpec = null;
if (isset($_GET['edit'])) {
    $editId = intval($_GET['edit']);
    try {
        $db->query("SELECT * FROM product_specifications WHERE id = :id");
        $db->bind(':id', $editId);
        $editSpec = $db->single();
    } catch (Exception $e) {
        $editSpec = null;
    }
}

include 'includes/header.php';
?>

<div class="admin-wrapper">
    <?php include 'includes/sidebar.php'; ?>

    <div class="admin-main">
        <div class="admin-content">
            <header class="admin-header">
                <h1>Product Specifications</h1>
                <div class="admin-header-actions">
                    <button class="btn btn-primary" onclick="openModal('addSpecModal')">
                        <i class="fas fa-plus"></i> Add Specification
                    </button>
                </div>
            </header>

            <?php displayFlashMessage(); ?>

            <!-- Stats -->
            <div class="stats-row">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-list"></i></div>
                    <div class="stat-info">
                        <span class="stat-value"><?php echo count($specs); ?></span>
                        <span class="stat-label">Total Specifications</span>
                    </div>
                </div>
                <div class="stat-card success">
                    <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                    <div class="stat-info">
                        <span class="stat-value"><?php echo count(array_filter($specs, fn($s) => $s['is_active'])); ?></span>
                        <span class="stat-label">Active</span>
                    </div>
                </div>
            </div>

            <!-- Specifications Table -->
            <div class="admin-card">
                <div class="card-header">
                    <h3>All Specifications</h3>
                </div>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Display Name</th>
                                <th>Type</th>
                                <th>Category</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($specs) > 0): ?>
                                <?php foreach ($specs as $spec): ?>
                                <tr>
                                    <td><?php echo $spec['id']; ?></td>
                                    <td><?php echo htmlspecialchars($spec['name']); ?></td>
                                    <td><?php echo htmlspecialchars($spec['display_name']); ?></td>
                                    <td>
                                        <span class="badge badge-info"><?php echo ucfirst($spec['type']); ?></span>
                                    </td>
                                    <td><?php echo $spec['category_name'] ? htmlspecialchars($spec['category_name']) : '<em>All Categories</em>'; ?></td>
                                    <td>
                                        <a href="?toggle=<?php echo $spec['id']; ?>" class="badge <?php echo $spec['is_active'] ? 'badge-success' : 'badge-danger'; ?>">
                                            <?php echo $spec['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </a>
                                    </td>
                                    <td>
                                        <a href="?edit=<?php echo $spec['id']; ?>" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i></a>
                                        <a href="?delete=<?php echo $spec['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this specification?')"><i class="fas fa-trash"></i></a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center">No specifications found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Specification Modal -->
<div id="addSpecModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Add Specification</h3>
            <button class="modal-close" onclick="closeModal('addSpecModal')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <div class="form-group">
                    <label>Name (Slug) *</label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. material" required>
                    <small>Unique identifier, lowercase with underscores</small>
                </div>
                <div class="form-group">
                    <label>Display Name *</label>
                    <input type="text" name="display_name" class="form-control" placeholder="e.g. Material" required>
                    <small>Label shown to customers</small>
                </div>
                <div class="form-group">
                    <label>Type</label>
                    <select name="type" class="form-control">
                        <option value="text">Text</option>
                        <option value="number">Number</option>
                        <option value="select">Select/Dropdown</option>
                        <option value="boolean">Yes/No</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Category (Optional)</label>
                    <select name="category_id" class="form-control">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="is_active" checked> Active
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('addSpecModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Specification</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Specification Modal -->
<?php if ($editSpec): ?>
<div id="editSpecModal" class="modal" style="display: block;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Edit Specification</h3>
            <a href="specifications.php" class="modal-close">&times;</a>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" value="<?php echo $editSpec['id']; ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label>Name (Slug) *</label>
                    <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($editSpec['name']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Display Name *</label>
                    <input type="text" name="display_name" class="form-control" value="<?php echo htmlspecialchars($editSpec['display_name']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Type</label>
                    <select name="type" class="form-control">
                        <option value="text" <?php echo $editSpec['type'] === 'text' ? 'selected' : ''; ?>>Text</option>
                        <option value="number" <?php echo $editSpec['type'] === 'number' ? 'selected' : ''; ?>>Number</option>
                        <option value="select" <?php echo $editSpec['type'] === 'select' ? 'selected' : ''; ?>>Select/Dropdown</option>
                        <option value="boolean" <?php echo $editSpec['type'] === 'boolean' ? 'selected' : ''; ?>>Yes/No</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Category (Optional)</label>
                    <select name="category_id" class="form-control">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo $editSpec['category_id'] == $cat['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="is_active" <?php echo $editSpec['is_active'] ? 'checked' : ''; ?>> Active
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <a href="specifications.php" class="btn btn-outline">Cancel</a>
                <button type="submit" class="btn btn-primary">Update Specification</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
function openModal(id) {
    document.getElementById(id).style.display = 'block';
}
function closeModal(id) {
    document.getElementById(id).style.display = 'none';
}
</script>

<?php include 'includes/footer.php'; ?>
