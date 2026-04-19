<?php
/**
 * LUXEHOME - Add New Slider
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/slider-add.php';
    redirect('../login.php');
}

$pageTitle = 'Add New Slider';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($_POST['title'] ?? '');
    $subtitle = sanitize($_POST['subtitle'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $button_text = sanitize($_POST['button_text'] ?? 'Shop Now');
    $link = sanitize($_POST['link'] ?? '#');
    $sort_order = intval($_POST['sort_order'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Validation
    if (empty($title)) {
        $errors[] = 'Title is required';
    }
    
    // Handle image upload
    $image = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $filename = $_FILES['image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (!in_array($ext, $allowed)) {
            $errors[] = 'Invalid image format. Allowed: JPG, PNG, WEBP';
        } else {
            $newName = 'slider_' . time() . '.' . $ext;
            $uploadDir = '../uploads/banners/';
            
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $newName)) {
                $image = $newName;
            } else {
                $errors[] = 'Failed to upload image';
            }
        }
    }
    
    if (empty($errors)) {
        $db->query("INSERT INTO banners (title, subtitle, description, image, button_text, link, position, sort_order, is_active) 
                    VALUES (:title, :subtitle, :description, :image, :button_text, :link, 'home_main', :sort_order, :is_active)");
        
        $db->bind(':title', $title);
        $db->bind(':subtitle', $subtitle);
        $db->bind(':description', $description);
        $db->bind(':image', $image);
        $db->bind(':button_text', $button_text);
        $db->bind(':link', $link);
        $db->bind(':sort_order', $sort_order);
        $db->bind(':is_active', $is_active);
        
        if ($db->execute()) {
            logActivity('slider_created', 'Created new slider: ' . $title);
            $_SESSION['success'] = 'Slider created successfully!';
            redirect('sliders.php');
        } else {
            $errors[] = 'Failed to save slider';
        }
    }
}

include 'includes/header.php';
?>

<div class="admin-wrapper">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="admin-main">
        <header class="admin-header">
            <h1><i class="fas fa-plus-circle"></i> Add New Slider</h1>
            <div class="admin-user">
                <a href="sliders.php" class="btn btn-sm btn-secondary me-2">
                    <i class="fas fa-arrow-left"></i> Back to Sliders
                </a>
                <span><?php echo $_SESSION['user_first_name']; ?></span>
                <a href="../logout.php" class="btn btn-sm btn-outline">Logout</a>
            </div>
        </header>

        <div class="admin-content">
            <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?>
                <p><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="content-card slider-form">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Slider Title <span class="required">*</span></label>
                        <input type="text" name="title" class="form-control" required 
                               placeholder="Enter main title" value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Subtitle</label>
                        <input type="text" name="subtitle" class="form-control" 
                               placeholder="Enter subtitle" value="<?php echo isset($_POST['subtitle']) ? htmlspecialchars($_POST['subtitle']) : ''; ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="3" 
                              placeholder="Enter description text"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                </div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>Button Text</label>
                        <input type="text" name="button_text" class="form-control" 
                               placeholder="Shop Now" value="<?php echo isset($_POST['button_text']) ? htmlspecialchars($_POST['button_text']) : 'Shop Now'; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Button Link</label>
                        <input type="text" name="link" class="form-control" 
                               placeholder="shop.php or #" value="<?php echo isset($_POST['link']) ? htmlspecialchars($_POST['link']) : '#'; ?>">
                    </div>
                </div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>Slider Image <span class="required">*</span></label>
                        <div class="file-upload">
                            <input type="file" name="image" id="image" accept="image/*" required class="form-control">
                            <small class="text-muted">Recommended size: 1920x800 pixels. Max 2MB.</small>
                        </div>
                        <div class="image-preview" id="imagePreview"></div>
                    </div>
                    
                    <div class="form-group">
                        <label>Sort Order</label>
                        <input type="number" name="sort_order" class="form-control" 
                               value="<?php echo isset($_POST['sort_order']) ? intval($_POST['sort_order']) : '0'; ?>">
                        <small class="text-muted">Lower number = appears first</small>
                    </div>
                </div>
                
                <div class="form-group checkbox-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="is_active" checked value="1">
                        <span>Active (Show on website)</span>
                    </label>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-save"></i> Create Slider
                    </button>
                    <a href="sliders.php" class="btn btn-outline btn-lg">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.slider-form {
    max-width: 800px;
}
.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}
.form-group {
    margin-bottom: 20px;
}
.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
}
.required {
    color: #e74c3c;
}
.file-upload {
    border: 2px dashed #ddd;
    padding: 20px;
    border-radius: 8px;
    text-align: center;
}
.file-upload input {
    margin-bottom: 10px;
}
.image-preview {
    margin-top: 15px;
    max-width: 300px;
}
.image-preview img {
    width: 100%;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}
.checkbox-group {
    display: flex;
    align-items: center;
}
.checkbox-label {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
}
.checkbox-label input {
    width: 20px;
    height: 20px;
}
.form-actions {
    display: flex;
    gap: 15px;
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #eee;
}
@media (max-width: 768px) {
    .form-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
document.getElementById('image').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('imagePreview').innerHTML = '<img src="' + e.target.result + '">';
        }
        reader.readAsDataURL(file);
    }
});
</script>

<?php include 'includes/footer.php'; ?>
