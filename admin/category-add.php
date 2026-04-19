<?php
/**
 * LUXEHOME - Add Category
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/category-add.php';
    redirect('../login.php');
}

$pageTitle = 'Add Category';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name']);
    $slug = sanitize($_POST['slug']);
    $description = sanitize($_POST['description']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // Validate
    $errors = [];
    if (empty($name)) $errors[] = 'Category name is required';
    if (empty($slug)) $errors[] = 'Category slug is required';

    // Check if slug exists
    $db->query("SELECT id FROM categories WHERE slug = ?");
    $db->bind(1, $slug);
    if ($db->single()) {
        $errors[] = 'Category slug already exists';
    }

    $is_featured = isset($_POST['is_featured']) ? 1 : 0;

    // Handle image upload
    $image_path = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = uploadImage($_FILES['image'], 'categories');
        if ($uploadResult['success']) {
            $image_path = 'uploads/categories/' . $uploadResult['filename'];
        } else {
            $errors[] = $uploadResult['message'];
        }
    }

    if (empty($errors)) {
        $db->query("INSERT INTO categories (name, slug, description, image, is_active, is_featured, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())");
        $db->bind(1, $name);
        $db->bind(2, $slug);
        $db->bind(3, $description);
        $db->bind(4, $image_path);
        $db->bind(5, $is_active);
        $db->bind(6, $is_featured);

        if ($db->execute()) {
            $_SESSION['success'] = 'Category added successfully';
            redirect('categories.php');
        } else {
            $errors[] = 'Failed to add category';
        }
    }
}

include 'includes/header.php';
?>

<div class="admin-wrapper">
    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="admin-main">
        <!-- Header -->
        <header class="admin-header">
            <h1>Add Category</h1>
            <div class="admin-user">
                <span><?php echo $_SESSION['user_first_name']; ?></span>
                <a href="../logout.php" class="btn btn-sm btn-outline">Logout</a>
            </div>
        </header>

        <!-- Content -->
        <div class="admin-content">
            <div class="content-card">
                <form method="POST" enctype="multipart/form-data" class="admin-form">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul>
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo $error; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="name">Category Name *</label>
                        <input type="text" id="name" name="name" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="slug">Slug *</label>
                        <input type="text" id="slug" name="slug" class="form-control" required>
                        <small class="form-text">URL-friendly version of the name</small>
                    </div>

                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" class="form-control" rows="4"></textarea>
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="is_active" checked>
                            Active
                        </label>
                    </div>

                    <div class="form-group">
                        <label for="image">Category Image</label>
                        <input type="file" id="image" name="image" class="form-control" accept="image/*">
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="is_featured">
                            Show in Shop by Category
                        </label>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Add Category</button>
                        <a href="categories.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-generate slug from name
document.getElementById('name').addEventListener('input', function() {
    const name = this.value;
    const slug = name.toLowerCase()
        .replace(/[^a-z0-9\s]/g, '')
        .replace(/\s+/g, '-')
        .replace(/-+/g, '-')
        .replace(/^-|-$/g, '');
    document.getElementById('slug').value = slug;
});
</script>

<?php include 'includes/footer.php'; ?>
