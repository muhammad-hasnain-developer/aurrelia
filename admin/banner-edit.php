<?php
/**
 * LUXEHOME - Edit Banner
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/banner-edit.php';
    redirect('../login.php');
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) {
    redirect('banners.php');
}

$pageTitle = 'Edit Banner';

// Get banner
$db->query("SELECT * FROM banners WHERE id = ?");
$db->bind(1, $id);
$banner = $db->single();

if (!$banner) {
    redirect('banners.php');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $link = sanitize($_POST['link']);
    $button_text = sanitize($_POST['button_text']);
    $position = sanitize($_POST['position'] ?? 'home_main');
    $sort_order = intval($_POST['sort_order'] ?? 0);
    $existing_image = isset($_POST['existing_image']) ? sanitize($_POST['existing_image']) : '';
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // Validate
    $errors = [];
    if (empty($title)) $errors[] = 'Banner title is required';
    if (!in_array($position, ['home_main', 'home_secondary', 'category', 'promo'])) {
        $errors[] = 'Invalid banner position selected';
    }

    // Handle image upload / existing image selection
    $image_path = $banner['image'];
    $upload_dir = '../uploads/banners/';
    if (!empty($existing_image) && file_exists($upload_dir . basename($existing_image))) {
        $image_path = 'uploads/banners/' . basename($existing_image);
    }

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        // Delete old image
        if ($banner['image'] && file_exists('../' . $banner['image'])) {
            unlink('../' . $banner['image']);
        }

        $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

        if (!in_array(strtolower($file_extension), $allowed_extensions)) {
            $errors[] = 'Invalid image format. Only JPG, PNG, GIF allowed.';
        } else {
            $file_name = uniqid() . '.' . $file_extension;
            $target_path = $upload_dir . $file_name;

            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
                $image_path = 'uploads/banners/' . $file_name;
            } else {
                $errors[] = 'Failed to upload image';
            }
        }
    }

    if (empty($errors)) {
        $db->query("UPDATE banners SET title = ?, description = ?, image = ?, link = ?, button_text = ?, position = ?, sort_order = ?, is_active = ?, updated_at = NOW() WHERE id = ?");
        $db->bind(1, $title);
        $db->bind(2, $description);
        $db->bind(3, $image_path);
        $db->bind(4, $link);
        $db->bind(5, $button_text);
        $db->bind(6, $position);
        $db->bind(7, $sort_order);
        $db->bind(8, $is_active);
        $db->bind(9, $id);

        if ($db->execute()) {
            $_SESSION['success'] = 'Banner updated successfully';
            redirect('banners.php');
        } else {
            $errors[] = 'Failed to update banner';
        }
    }
}

// Get existing banner images from directory
$bannerImages = [];
$bannerDir = '../uploads/banners/';
if (is_dir($bannerDir)) {
    foreach (glob($bannerDir . '*.{jpg,jpeg,png,gif}', GLOB_BRACE) as $imgPath) {
        $bannerImages[] = basename($imgPath);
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
            <h1>Edit Banner</h1>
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
                        <label for="title">Banner Title *</label>
                        <input type="text" id="title" name="title" class="form-control" value="<?php echo htmlspecialchars($banner['title']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" class="form-control" rows="3"><?php echo htmlspecialchars($banner['description']); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="link">Link URL</label>
                        <input type="url" id="link" name="link" class="form-control" value="<?php echo htmlspecialchars($banner['link']); ?>" placeholder="https://example.com">
                        <small class="form-text">Optional: Where the banner should link to</small>
                    </div>

                    <div class="form-group">
                        <label for="button_text">Button Text</label>
                        <input type="text" id="button_text" name="button_text" class="form-control" value="<?php echo htmlspecialchars($banner['button_text']); ?>" placeholder="Shop Now">
                    </div>

                    <div class="form-group">
                        <label for="position">Banner Position</label>
                        <select id="position" name="position" class="form-control">
                            <option value="home_main" <?php echo $banner['position'] === 'home_main' ? 'selected' : ''; ?>>Home Main</option>
                            <option value="home_secondary" <?php echo $banner['position'] === 'home_secondary' ? 'selected' : ''; ?>>Home Secondary</option>
                            <option value="category" <?php echo $banner['position'] === 'category' ? 'selected' : ''; ?>>Category</option>
                            <option value="promo" <?php echo $banner['position'] === 'promo' ? 'selected' : ''; ?>>Promo</option>
                        </select>
                        <small class="form-text">Where this banner should be displayed</small>
                    </div>

                    <div class="form-group">
                        <label for="sort_order">Sort Order</label>
                        <input type="number" id="sort_order" name="sort_order" class="form-control" value="<?php echo htmlspecialchars($banner['sort_order']); ?>">
                    </div>

                    <div class="form-group">
                        <label for="existing_image">Choose Existing Banner Image</label>
                        <select id="existing_image" name="existing_image" class="form-control">
                            <option value="">-- Keep current image / upload new --</option>
                            <?php foreach ($bannerImages as $existingImg): ?>
                                <option value="<?php echo htmlspecialchars($existingImg); ?>" <?php echo (isset($_POST['existing_image']) && $_POST['existing_image'] === $existingImg) ? 'selected' : ''; ?>><?php echo htmlspecialchars($existingImg); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text">Select an image from existing uploads to use as banner</small>
                    </div>

                    <div class="form-group">
                        <label for="image">Upload New Banner Image</label>
                        <input type="file" id="image" name="image" class="form-control" accept="image/*">
                        <small class="form-text">Leave empty to keep current image. Recommended size: 1920x600px</small>
                    </div>

                    <?php if ($banner['image']): ?>
                        <div class="form-group current-image">
                            <label>Current Banner Image</label>
                            <div><img src="../<?php echo htmlspecialchars($banner['image']); ?>" alt="Current Banner" style="max-width: 400px; margin-top: 10px;"></div>
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="is_active" <?php echo $banner['is_active'] ? 'checked' : ''; ?>>
                            Active
                        </label>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Update Banner</button>
                        <a href="banners.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
