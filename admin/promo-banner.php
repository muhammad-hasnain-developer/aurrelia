<?php
/**
 * LUXEHOME - Promo Banner Management
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/promo-banner.php';
    redirect('../login.php');
}

$pageTitle = 'Promo Banner';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $promo_enabled = isset($_POST['promo_enabled']) ? 1 : 0;
    $promo_subtitle = sanitize($_POST['promo_subtitle']);
    $promo_title = sanitize($_POST['promo_title']);
    $promo_description = sanitize($_POST['promo_description']);
    $promo_end_date = sanitize($_POST['promo_end_date']);
    $promo_button_text = sanitize($_POST['promo_button_text']);
    $promo_button_link = sanitize($_POST['promo_button_link']);

    // Update settings
    $settings = [
        'promo_enabled' => $promo_enabled,
        'promo_subtitle' => $promo_subtitle,
        'promo_title' => $promo_title,
        'promo_description' => $promo_description,
        'promo_end_date' => $promo_end_date,
        'promo_button_text' => $promo_button_text,
        'promo_button_link' => $promo_button_link
    ];

    foreach ($settings as $key => $value) {
        $db->query("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        $db->bind(1, $key);
        $db->bind(2, $value);
        $db->bind(3, $value);
        $db->execute();
    }

    // Handle image upload
    if (isset($_FILES['promo_image']) && $_FILES['promo_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../assets/images/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $file_extension = pathinfo($_FILES['promo_image']['name'], PATHINFO_EXTENSION);
        $file_name = 'promo-bg.' . $file_extension;
        $target_path = $upload_dir . $file_name;

        // Delete old image if exists
        if (file_exists($target_path)) {
            unlink($target_path);
        }

        if (move_uploaded_file($_FILES['promo_image']['tmp_name'], $target_path)) {
            $_SESSION['success'] = 'Promo banner updated successfully';
        } else {
            $_SESSION['error'] = 'Failed to upload image';
        }
    } else {
        $_SESSION['success'] = 'Promo banner updated successfully';
    }

    redirect('promo-banner.php');
}

// Get current settings
$db->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'promo_%'");
$settings = $db->resultSet();
$promo = [];
foreach ($settings as $setting) {
    $promo[$setting['setting_key']] = $setting['setting_value'];
}

// Default values
$promo['promo_enabled'] = $promo['promo_enabled'] ?? 1;
$promo['promo_subtitle'] = $promo['promo_subtitle'] ?? 'Limited Time Offer';
$promo['promo_title'] = $promo['promo_title'] ?? 'Summer Collection Sale';
$promo['promo_description'] = $promo['promo_description'] ?? 'Up to 50% off on selected items. Transform your home with our exclusive summer collection of luxury furniture and decor.';
$promo['promo_end_date'] = $promo['promo_end_date'] ?? date('Y-m-d H:i:s', strtotime('+30 days'));
$promo['promo_button_text'] = $promo['promo_button_text'] ?? 'Shop the Sale';
$promo['promo_button_link'] = $promo['promo_button_link'] ?? 'shop.php?sale=1';

include 'includes/header.php';
?>

<div class="admin-wrapper">
    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="admin-main">
        <!-- Header -->
        <header class="admin-header">
            <h1>Promo Banner Management</h1>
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
                <form method="POST" enctype="multipart/form-data" class="admin-form">
                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                    <?php endif; ?>
                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="promo_enabled" <?php echo $promo['promo_enabled'] ? 'checked' : ''; ?>>
                            Enable Promo Banner
                        </label>
                    </div>

                    <div class="form-group">
                        <label for="promo_subtitle">Subtitle</label>
                        <input type="text" id="promo_subtitle" name="promo_subtitle" class="form-control" value="<?php echo htmlspecialchars($promo['promo_subtitle']); ?>">
                    </div>

                    <div class="form-group">
                        <label for="promo_title">Title *</label>
                        <input type="text" id="promo_title" name="promo_title" class="form-control" value="<?php echo htmlspecialchars($promo['promo_title']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="promo_description">Description</label>
                        <textarea id="promo_description" name="promo_description" class="form-control" rows="3"><?php echo htmlspecialchars($promo['promo_description']); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="promo_end_date">Offer End Date & Time</label>
                        <input type="datetime-local" id="promo_end_date" name="promo_end_date" class="form-control" 
                               value="<?php echo date('Y-m-d\TH:i', strtotime($promo['promo_end_date'])); ?>" required>
                        <small>Countdown timer will show time remaining until this date</small>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="promo_button_text">Button Text</label>
                            <input type="text" id="promo_button_text" name="promo_button_text" class="form-control" value="<?php echo htmlspecialchars($promo['promo_button_text']); ?>">
                        </div>

                        <div class="form-group">
                            <label for="promo_button_link">Button Link</label>
                            <input type="text" id="promo_button_link" name="promo_button_link" class="form-control" value="<?php echo htmlspecialchars($promo['promo_button_link']); ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="promo_image">Background Image</label>
                        <input type="file" id="promo_image" name="promo_image" class="form-control" accept="image/*">
                        <?php if (file_exists('../assets/images/promo-bg.jpg')): ?>
                            <div class="current-image mt-2">
                                <p>Current Image:</p>
                                <img src="../assets/images/promo-bg.jpg" alt="Promo Background" style="max-width: 300px; max-height: 150px;">
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Save Promo Banner</button>
                        <a href="index.php" class="btn btn-secondary">Back to Dashboard</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
