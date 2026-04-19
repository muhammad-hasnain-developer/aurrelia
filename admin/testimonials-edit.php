<?php
// Admin Testimonials Management - Edit Page
require_once '../includes/config.php';

// Check if user is logged in and is admin
if (!isAdmin()) {
    redirect('../login.php');
}

// Ensure testimonials table has required columns
try {
    $db->query("ALTER TABLE testimonials ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
    $db->execute();
} catch (Exception $e) {
    // Column may already exist
}

require_once 'includes/header.php';

// Get testimonial ID
$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    setFlashMessage('Invalid testimonial ID.', 'danger');
    redirect('testimonials.php');
}

// Get testimonial data
$db->query("SELECT * FROM testimonials WHERE id = :id");
$db->bind(':id', $id);
$testimonial = $db->single();

if (!$testimonial) {
    setFlashMessage('Testimonial not found.', 'danger');
    redirect('testimonials.php');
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
        $avatar = $testimonial['avatar'];
        
        // Handle avatar upload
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
                    // Delete old avatar if not default
                    if ($avatar !== 'avatar-default.jpg' && file_exists($uploadDir . $avatar)) {
                        unlink($uploadDir . $avatar);
                    }
                    
                    $avatar = $fileName;
                } else {
                    $error = 'Failed to upload image.';
                }
            }
        }
        
        if (empty($error)) {
            // Update testimonial
            $db->query("UPDATE testimonials SET 
                        name = :name, 
                        email = :email, 
                        avatar = :avatar, 
                        rating = :rating, 
                        comment = :comment, 
                        is_active = :is_active, 
                        is_featured = :is_featured,
                        updated_at = NOW()
                       WHERE id = :id");
            
            $db->bind(':id', $id);
            $db->bind(':name', $name);
            $db->bind(':email', $email);
            $db->bind(':avatar', $avatar);
            $db->bind(':rating', $rating);
            $db->bind(':comment', $comment);
            $db->bind(':is_active', $is_active);
            $db->bind(':is_featured', $is_featured);
            
            if ($db->execute()) {
                setFlashMessage('Testimonial updated successfully!', 'success');
                redirect('testimonials.php');
            } else {
                $error = 'Failed to update testimonial. Please try again.';
            }
        }
    }
}
?>

<div class="admin-content">
    <div class="admin-header">
        <div>
            <h1><i class="fas fa-edit"></i> Edit Testimonial</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="testimonials.php">Testimonials</a></li>
                    <li class="breadcrumb-item active">Edit #<?php echo $id; ?></li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2">
            <a href="testimonials.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> Back to List
            </a>
            <a href="testimonials-add.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add New
            </a>
        </div>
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
                                       value="<?php echo htmlspecialchars($testimonial['name']); ?>"
                                       placeholder="Enter customer name">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control"
                                       value="<?php echo htmlspecialchars($testimonial['email'] ?? ''); ?>"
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
                                           <?php echo ($testimonial['rating'] == $i) ? 'checked' : ''; ?>>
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
                                      placeholder="Enter customer's testimonial..."><?php echo htmlspecialchars($testimonial['comment']); ?></textarea>
                                </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Customer Avatar</label>
                            <div class="d-flex align-items-center gap-3 mb-2">
                                <img src="../assets/images/testimonials/<?php echo htmlspecialchars($testimonial['avatar'] ?: 'avatar-default.jpg'); ?>" 
                                     alt="Current Avatar" 
                                     class="rounded-circle"
                                     style="width: 80px; height: 80px; object-fit: cover; border: 3px solid var(--color-gold, #d4af37);">
                                <div>
                                    <input type="file" name="avatar" class="form-control" accept="image/*">
                                    <div class="form-text">Current avatar shown. Upload new to replace.</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" 
                                           id="is_active" <?php echo $testimonial['is_active'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_active">
                                        <i class="fas fa-eye text-success"></i> Active (visible on website)
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_featured" 
                                           id="is_featured" <?php echo $testimonial['is_featured'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_featured">
                                        <i class="fas fa-star text-warning"></i> Featured (show in carousel)
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Testimonial
                            </button>
                            <a href="testimonials.php" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-info-circle"></i> Info</h5>
                </div>
                <div class="card-body">
                    <p class="mb-1"><strong>ID:</strong> #<?php echo $testimonial['id']; ?></p>
                    <p class="mb-1"><strong>Created:</strong> <?php echo date('M d, Y H:i', strtotime($testimonial['created_at'])); ?></p>
                    <p class="mb-0"><strong>Updated:</strong> <?php echo date('M d, Y H:i', strtotime($testimonial['updated_at'])); ?></p>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-lightbulb"></i> Tips</h5>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Keep comments authentic</li>
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Update rating if needed</li>
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Replace avatar if quality is poor</li>
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Toggle featured for carousel</li>
                        <li><i class="fas fa-check text-success me-2"></i> Deactivate to hide temporarily</li>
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
    
    .admin-header > div:last-child {
        width: 100%;
    }
    
    .admin-header .btn {
        width: 100%;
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
