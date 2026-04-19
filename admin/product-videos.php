<?php
/**
 * AURELIA - Product Videos Management
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/product-videos.php';
    redirect('../login.php');
}

$pageTitle = 'Product Videos';
$currentPage = 'products';

// Get product ID
$productId = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;

if (!$productId) {
    setFlashMessage('danger', 'No product selected.');
    redirect('products.php');
}

// Get product details
$db->query("SELECT * FROM products WHERE id = :id");
$db->bind(':id', $productId);
$product = $db->single();

if (!$product) {
    setFlashMessage('danger', 'Product not found.');
    redirect('products.php');
}

// Handle Add Video
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_video'])) {
    $videoType = sanitize($_POST['video_type']);
    $videoTitle = sanitize($_POST['video_title']);
    $sortOrder = intval($_POST['sort_order'] ?? 0);
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    $videoPath = '';
    $thumbnailPath = '';

    if ($videoType === 'upload') {
        // Handle video upload
        if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/videos/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            $file_extension = pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION);
            $file_name = 'video_' . uniqid() . '.' . $file_extension;
            $target_path = $upload_dir . $file_name;

            if (move_uploaded_file($_FILES['video_file']['tmp_name'], $target_path)) {
                $videoPath = 'uploads/videos/' . $file_name;
            }
        }

        // Handle thumbnail upload
        if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/products/';
            $file_extension = pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION);
            $file_name = 'thumb_' . uniqid() . '.' . $file_extension;
            $target_path = $upload_dir . $file_name;

            if (move_uploaded_file($_FILES['thumbnail']['tmp_name'], $target_path)) {
                $thumbnailPath = 'uploads/products/' . $file_name;
            }
        }
    } else {
        // External video (YouTube/Vimeo)
        $videoPath = sanitize($_POST['video_url']);
        $thumbnailPath = sanitize($_POST['thumbnail_url'] ?? '');
    }

    if ($videoPath) {
        $db->query("INSERT INTO product_videos (product_id, video_path, video_type, thumbnail_path, title, sort_order, is_active) VALUES (:product_id, :path, :type, :thumb, :title, :sort, :active)");
        $db->bind(':product_id', $productId);
        $db->bind(':path', $videoPath);
        $db->bind(':type', $videoType);
        $db->bind(':thumb', $thumbnailPath);
        $db->bind(':title', $videoTitle);
        $db->bind(':sort', $sortOrder);
        $db->bind(':active', $isActive);
        $db->execute();

        setFlashMessage('success', 'Video added successfully!');
    } else {
        setFlashMessage('danger', 'Failed to upload video.');
    }
    redirect('product-videos.php?product_id=' . $productId);
}

// Handle Delete Video
if (isset($_GET['delete'])) {
    $videoId = intval($_GET['delete']);
    $db->query("DELETE FROM product_videos WHERE id = :id AND product_id = :product_id");
    $db->bind(':id', $videoId);
    $db->bind(':product_id', $productId);
    $db->execute();
    setFlashMessage('success', 'Video deleted!');
    redirect('product-videos.php?product_id=' . $productId);
}

// Handle Toggle Status
if (isset($_GET['toggle'])) {
    $videoId = intval($_GET['toggle']);
    $db->query("UPDATE product_videos SET is_active = NOT is_active WHERE id = :id AND product_id = :product_id");
    $db->bind(':id', $videoId);
    $db->bind(':product_id', $productId);
    $db->execute();
    setFlashMessage('success', 'Status updated!');
    redirect('product-videos.php?product_id=' . $productId);
}

// Get videos
$videos = [];
try {
    $db->query("SELECT * FROM product_videos WHERE product_id = :product_id ORDER BY sort_order, id");
    $db->bind(':product_id', $productId);
    $videos = $db->resultSet();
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
                <h1>Manage Product Videos</h1>
                <div class="admin-header-actions">
                    <a href="products.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Products
                    </a>
                </div>
            </header>

            <?php displayFlashMessage(); ?>

            <?php if (isset($tableError)): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                <strong>Table Missing!</strong> Please run <code>setup_product_videos.sql</code> first.
            </div>
            <?php endif; ?>

            <!-- Product Info -->
            <div class="card mb-4">
                <div class="card-body d-flex align-items-center gap-3">
                    <img src="<?php echo getProductImageUrl($product['featured_image'] ?? 'product-default.jpg'); ?>"
                         alt="<?php echo htmlspecialchars($product['name']); ?>"
                         style="width: 80px; height: 80px; object-fit: cover; border-radius: 8px;">
                    <div>
                        <h5 class="mb-1"><?php echo htmlspecialchars($product['name']); ?></h5>
                        <p class="mb-0 text-muted">SKU: <?php echo $product['sku']; ?></p>
                    </div>
                </div>
            </div>

            <!-- Add Video Form -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-video"></i> Add Video</h5>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data" id="videoForm">
                        <div class="row">
                            <div class="col-md-3">
                                <label class="form-label">Video Type</label>
                                <select name="video_type" class="form-control" id="videoType" onchange="toggleVideoType()">
                                    <option value="upload">Upload Video</option>
                                    <option value="youtube">YouTube URL</option>
                                    <option value="vimeo">Vimeo URL</option>
                                </select>
                            </div>

                            <div class="col-md-3" id="uploadSection">
                                <label class="form-label">Video File</label>
                                <input type="file" name="video_file" class="form-control" accept="video/*">
                            </div>

                            <div class="col-md-3" id="urlSection" style="display: none;">
                                <label class="form-label">Video URL</label>
                                <input type="url" name="video_url" class="form-control" placeholder="https://youtube.com/watch?v=...">
                            </div>

                            <div class="col-md-3">
                                <label class="form-label">Video Title</label>
                                <input type="text" name="video_title" class="form-control" placeholder="Optional title">
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-md-3" id="thumbnailUploadSection">
                                <label class="form-label">Thumbnail (Optional)</label>
                                <input type="file" name="thumbnail" class="form-control" accept="image/*">
                            </div>

                            <div class="col-md-3" id="thumbnailUrlSection" style="display: none;">
                                <label class="form-label">Thumbnail URL</label>
                                <input type="url" name="thumbnail_url" class="form-control" placeholder="https://...">
                            </div>

                            <div class="col-md-3">
                                <label class="form-label">Sort Order</label>
                                <input type="number" name="sort_order" class="form-control" value="0" min="0">
                            </div>

                            <div class="col-md-3">
                                <label class="form-check-label d-block mt-4">
                                    <input type="checkbox" name="is_active" checked> Active
                                </label>
                            </div>
                        </div>

                        <div class="mt-3">
                            <button type="submit" name="add_video" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Add Video
                            </button>
                        </div>
                    </form>

                    <script>
                    function toggleVideoType() {
                        const type = document.getElementById('videoType').value;
                        const uploadSection = document.getElementById('uploadSection');
                        const urlSection = document.getElementById('urlSection');
                        const thumbUpload = document.getElementById('thumbnailUploadSection');
                        const thumbUrl = document.getElementById('thumbnailUrlSection');

                        if (type === 'upload') {
                            uploadSection.style.display = 'block';
                            urlSection.style.display = 'none';
                            thumbUpload.style.display = 'block';
                            thumbUrl.style.display = 'none';
                        } else {
                            uploadSection.style.display = 'none';
                            urlSection.style.display = 'block';
                            thumbUpload.style.display = 'none';
                            thumbUrl.style.display = 'block';
                        }
                    }
                    </script>
                </div>
            </div>

            <!-- Videos List -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Product Videos (<?php echo count($videos); ?>)</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($videos)): ?>
                        <p class="text-muted">No videos added yet.</p>
                    <?php else: ?>
                    <div class="row">
                        <?php foreach ($videos as $video): ?>
                        <div class="col-md-4 mb-3">
                            <div class="card">
                                <div class="position-relative">
                                    <?php if ($video['video_type'] === 'upload'): ?>
                                    <video controls style="width: 100%; height: 200px; object-fit: cover;">
                                        <source src="../<?php echo $video['video_path']; ?>" type="video/mp4">
                                    </video>
                                    <?php else: ?>
                                    <img src="<?php echo $video['thumbnail_path'] ?: 'https://img.icons8.com/color/96/video.png'; ?>" style="width: 100%; height: 200px; object-fit: cover;">
                                    <div class="position-absolute top-50 start-50 translate-middle">
                                        <a href="<?php echo $video['video_path']; ?>" target="_blank" class="btn btn-light">
                                            <i class="fas fa-external-link-alt"></i> View
                                        </a>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <div class="card-body">
                                    <h6 class="card-title"><?php echo $video['title'] ?: 'Untitled Video'; ?></h6>
                                    <p class="card-text">
                                        <span class="badge bg-<?php echo $video['video_type'] === 'upload' ? 'primary' : 'info'; ?>">
                                            <?php echo ucfirst($video['video_type']); ?>
                                        </span>
                                        <span class="badge bg-<?php echo $video['is_active'] ? 'success' : 'secondary'; ?>">
                                            <?php echo $video['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </p>
                                    <a href="?product_id=<?php echo $productId; ?>&toggle=<?php echo $video['id']; ?>" class="btn btn-sm btn-outline">
                                        <i class="fas fa-eye<?php echo $video['is_active'] ? '-slash' : ''; ?>"></i>
                                    </a>
                                    <a href="?product_id=<?php echo $productId; ?>&delete=<?php echo $video['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this video?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
