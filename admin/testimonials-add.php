<?php
// Admin Testimonials Management - Add Page
require_once '../includes/config.php';

// Check if user is logged in and is admin
if (!isAdmin()) {
    redirect('../login.php');
}

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $comment = sanitize($_POST['comment'] ?? '');
    $rating = intval($_POST['rating'] ?? 5);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    
    // Validate required fields
    if (empty($name)) {
        $error = 'Customer name is required.';
    } elseif (empty($comment)) {
        $error = 'Testimonial comment is required.';
    } else {
        // Handle avatar upload
        $avatar = 'avatar-default.jpg';
        
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../assets/images/testimonials/';
            
            // Create directory if doesn't exist
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $fileName = time() . '_' . basename($_FILES['avatar']['name']);
            $targetPath = $uploadDir . $fileName;
            
            // Validate image
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $fileType = mime_content_type($_FILES['avatar']['tmp_name']);
            
            if (!in_array($fileType, $allowedTypes)) {
                $error = 'Invalid file type. Only JPG, PNG, GIF, and WEBP images are allowed.';
            } elseif ($_FILES['avatar']['size'] > 5 * 1024 * 1024) {
                $error = 'File size too large. Maximum size is 5MB.';
            } else {
                // Simple file upload (no resizing - GD not available)
                if (move_uploaded_file($_FILES['avatar']['tmp_name'], $targetPath)) {
                    $avatar = $fileName;
                } else {
                    $error = 'Failed to upload image.';
                }
            }
        }
        
        if (empty($error)) {
            // Insert testimonial
            $db->query("INSERT INTO testimonials (name, email, avatar, rating, comment, is_active, is_featured, created_at, updated_at) 
                       VALUES (:name, :email, :avatar, :rating, :comment, :is_active, :is_featured, NOW(), NOW())");
            
            $db->bind(':name', $name);
            $db->bind(':email', $email);
            $db->bind(':avatar', $avatar);
            $db->bind(':rating', $rating);
            $db->bind(':comment', $comment);
            $db->bind(':is_active', $is_active);
            $db->bind(':is_featured', $is_featured);
            
            if ($db->execute()) {
                setFlashMessage('Testimonial added successfully!', 'success');
                redirect('testimonials.php');
            } else {
                $error = 'Failed to add testimonial. Please try again.';
            }
        }
    }
}
?>

<div class="admin-content">
    <div class="admin-header">
        <div>
            <h1><i class="fas fa-plus-circle"></i> Add Testimonial</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="testimonials.php">Testimonials</a></li>
                    <li class="breadcrumb-item active">Add</li>
                </ol>
            </nav>
        </div>
        <a href="testimonials.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left"></i> Back to List
        </a>
    </div>
    
    <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-comment-dots"></i> Testimonial Details</h5>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Customer Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" required 
                                       value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                                       placeholder="Enter customer name">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control"
                                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                       placeholder="customer@example.com">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Rating</label>
                            <div class="rating-stars">
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="rating" 
                                           id="rating<?php echo $i; ?>" value="<?php echo $i; ?>" 
                                           <?php echo (($_POST['rating'] ?? 5) == $i) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="rating<?php echo $i; ?>">
                                        <?php echo str_repeat('<i class="fas fa-star text-warning"></i>', $i); ?>
                                    </label>
                                </div>
                                <?php endfor; ?>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Testimonial Comment <span class="text-danger">*</span></label>
                            <textarea name="comment" class="form-control" rows="5" required
                                      placeholder="Enter customer's testimonial..."><?php echo htmlspecialchars($_POST['comment'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Customer Avatar</label>
                            <input type="file" name="avatar" class="form-control" accept="image/*">
                            <div class="form-text">Recommended: Square image, 200x200px or larger. Max 5MB.</div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" 
                                           id="is_active" <?php echo isset($_POST['is_active']) || !$_SERVER['REQUEST_METHOD'] === 'POST' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_active">
                                        <i class="fas fa-eye text-success"></i> Active (visible on website)
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_featured" 
                                           id="is_featured" <?php echo isset($_POST['is_featured']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_featured">
                                        <i class="fas fa-star text-warning"></i> Featured (show in carousel)
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Testimonial
                            </button>
                            <a href="testimonials.php" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-info-circle"></i> Guidelines</h5>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Use real customer names</li>
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Keep comments authentic</li>
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Use 5-star for best reviews</li>
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Upload square avatar images</li>
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Mark featured to show in slider</li>
                        <li><i class="fas fa-check text-success me-2"></i> Activate to make visible</li>
                    </ul>
                </div>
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
    align-items: flex-start;
    margin-bottom: 25px;
}

.admin-header h1 {
    font-size: 1.8rem;
    margin: 0 0 5px 0;
}

.rating-stars .form-check-inline {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-right: 15px;
}

.rating-stars input[type="radio"] {
    cursor: pointer;
}

@media (max-width: 768px) {
    .admin-header {
        flex-direction: column;
        gap: 15px;
    }
    
    .rating-stars .form-check-inline {
        display: block;
        margin-bottom: 5px;
    }
}
</style>

<script>
// Form validation
(function() {
    'use strict';
    var forms = document.querySelectorAll('.needs-validation');
    Array.prototype.slice.call(forms).forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
})();
</script>

<?php require_once 'includes/footer.php'; ?>
