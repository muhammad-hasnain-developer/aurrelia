<?php
/**
 * LUXEHOME - Add Banner
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/banner-add.php';
    redirect('../login.php');
}

$pageTitle = 'Add Banner';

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

    // Handle image choice/upload
    $image_path = '';
    $upload_dir = '../uploads/banners/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    if (!empty($existing_image) && file_exists($upload_dir . basename($existing_image))) {
        $image_path = 'uploads/banners/' . basename($existing_image);
    }

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/banners/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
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

    if (empty($image_path)) {
        $errors[] = 'Banner image is required';
    }

    if (empty($errors)) {
        $db->query("INSERT INTO banners (title, description, image, link, button_text, position, sort_order, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
        $db->bind(1, $title);
        $db->bind(2, $description);
        $db->bind(3, $image_path);
        $db->bind(4, $link);
        $db->bind(5, $button_text);
        $db->bind(6, $position);
        $db->bind(7, $sort_order);
        $db->bind(8, $is_active);

        if ($db->execute()) {
            $_SESSION['success'] = 'Banner added successfully';
            redirect('banners.php');
        } else {
            $errors[] = 'Failed to add banner';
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
            <h1>Add Banner</h1>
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
                        <input type="text" id="title" name="title" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" class="form-control" rows="3"></textarea>
                    </div>

                    <div class="form-group">
                        <label for="link">Link URL</label>
                        <input type="url" id="link" name="link" class="form-control" placeholder="https://example.com">
                        <small class="form-text">Optional: Where the banner should link to</small>
                    </div>

                    <div class="form-group">
                        <label for="button_text">Button Text</label>
                        <input type="text" id="button_text" name="button_text" class="form-control" placeholder="Shop Now">
                    </div>

                    <div class="form-group">
                        <label for="position">Banner Position</label>
                        <select id="position" name="position" class="form-control">
                            <option value="home_main">Home Main</option>
                            <option value="home_secondary">Home Secondary</option>
                            <option value="category">Category</option>
                            <option value="promo">Promo</option>
                        </select>
                        <small class="form-text">Where this banner should be displayed</small>
                    </div>

                    <div class="form-group">
                        <label for="sort_order">Sort Order</label>
                        <input type="number" id="sort_order" name="sort_order" class="form-control" value="0">
                    </div>

                    <div class="form-group">
                        <label for="existing_image">Choose Existing Banner Image</label>
                        <select id="existing_image" name="existing_image" class="form-control">
                            <option value="">-- Upload New Image --</option>
                            <?php foreach ($bannerImages as $existingImg): ?>
                                <option value="<?php echo htmlspecialchars($existingImg); ?>" <?php echo (isset($_POST['existing_image']) && $_POST['existing_image'] === $existingImg) ? 'selected' : ''; ?>><?php echo htmlspecialchars($existingImg); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text">Select an existing banner image or upload a new one</small>
                    </div>

                    <div class="form-group">
                        <label for="image">Upload Banner Image</label>
                        <input type="file" id="image" name="image" class="form-control" accept="image/*">
                        <small class="form-text">Recommended size: 1920x600px (16:5). Formats: JPG, PNG, GIF</small>
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="is_active" checked>
                            Active
                        </label>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Add Banner</button>
                        <a href="banners.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
