<?php
/**
 * LUXEHOME - Edit Product
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/product-edit.php';
    redirect('../login.php');
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) {
    redirect('products.php');
}

$pageTitle = 'Edit Product';

// Get product
$db->query("SELECT * FROM products WHERE id = ?");
$db->bind(1, $id);
$product = $db->single();

if (!$product) {
    redirect('products.php');
}

// Get product additional images
try {
    $db->query("SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order, id");
    $db->bind(1, $id);
    $productImages = $db->resultSet();
} catch (Exception $e) {
    $productImages = [];
}

// Get all categories with hierarchy
function getAllCategories($db, $parentId = null, $prefix = '') {
    $db->query("SELECT * FROM categories WHERE is_active = 1 AND parent_id " . ($parentId ? "= :parent_id" : "IS NULL") . " ORDER BY name");
    if ($parentId) {
        $db->bind(':parent_id', $parentId);
    }
    $categories = $db->resultSet();
    $result = [];
    
    foreach ($categories as $cat) {
        $cat['display_name'] = $prefix . $cat['name'];
        $result[] = $cat;
        $subcats = getAllCategories($db, $cat['id'], $prefix . '&nbsp;&nbsp;&nbsp;└ ');
        $result = array_merge($result, $subcats);
    }
    
    return $result;
}

$categories = getAllCategories($db);

// Get available specifications (for this product's category or all categories)
$specifications = [];
try {
    $db->query("SELECT * FROM product_specifications WHERE is_active = 1 AND (category_id IS NULL OR category_id = ?) ORDER BY display_name");
    $db->bind(1, $product['category_id']);
    $specifications = $db->resultSet();
} catch (Exception $e) {
    $specifications = [];
}

// Get current product specification values
$productSpecs = [];
try {
    $db->query("SELECT * FROM product_specification_values WHERE product_id = ?");
    $db->bind(1, $id);
    $specValues = $db->resultSet();
    foreach ($specValues as $sv) {
        $productSpecs[$sv['specification_id']] = $sv['value'];
    }
} catch (Exception $e) {
    $productSpecs = [];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name']);
    $sku = sanitize($_POST['sku']);
    $description = sanitize($_POST['description']);
    $short_description = sanitize($_POST['short_description']);
    $category_id = intval($_POST['category_id']);
    $price = floatval($_POST['price']);
    $sale_price = !empty($_POST['sale_price']) ? floatval($_POST['sale_price']) : null;
    $stock_quantity = intval($_POST['stock_quantity']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $is_new_arrival = isset($_POST['is_new_arrival']) ? 1 : 0;
    $is_best_seller = isset($_POST['is_best_seller']) ? 1 : 0;

    // Validate
    $errors = [];
    if (empty($name)) $errors[] = 'Product name is required';
    if (empty($sku)) $errors[] = 'SKU is required';
    if ($price <= 0) $errors[] = 'Price must be greater than 0';

    // Generate slug from name
    $slug = generateSlug($name);
    
    // Check if slug already exists (excluding current product), append number if needed
    $originalSlug = $slug;
    $counter = 1;
    while (true) {
        $db->query("SELECT id FROM products WHERE slug = ? AND id != ?");
        $db->bind(1, $slug);
        $db->bind(2, $id);
        if (!$db->single()) break;
        $slug = $originalSlug . '-' . $counter;
        $counter++;
    }

    // Check if SKU exists (excluding current product)
    $db->query("SELECT id FROM products WHERE sku = ? AND id != ?");
    $db->bind(1, $sku);
    $db->bind(2, $id);
    if ($db->single()) {
        $errors[] = 'SKU already exists';
    }

    // Handle image upload
    $image_path = $product['featured_image'];
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/products/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        // Delete old image
        if ($product['featured_image'] && file_exists('../' . $product['featured_image'])) {
            unlink('../' . $product['featured_image']);
        }

        $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $file_name = uniqid() . '.' . $file_extension;
        $target_path = $upload_dir . $file_name;

        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
            $image_path = 'uploads/products/' . $file_name;
        } else {
            $errors[] = 'Failed to upload featured image';
        }
    }

    // Handle additional images upload
    if (!empty($errors) === false && isset($_FILES['additional_images']) && !empty($_FILES['additional_images']['name'][0])) {
        $upload_dir = '../uploads/products/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $file_count = count($_FILES['additional_images']['name']);
        for ($i = 0; $i < $file_count; $i++) {
            if ($_FILES['additional_images']['error'][$i] === UPLOAD_ERR_OK) {
                $file_extension = pathinfo($_FILES['additional_images']['name'][$i], PATHINFO_EXTENSION);
                $file_name = uniqid() . '_' . $i . '.' . $file_extension;
                $target_path = $upload_dir . $file_name;

                if (move_uploaded_file($_FILES['additional_images']['tmp_name'][$i], $target_path)) {
                    // Insert into product_images table
                    try {
                        $db->query("INSERT INTO product_images (product_id, image_path, alt_text, sort_order) VALUES (?, ?, ?, ?)");
                        $db->bind(1, $id);
                        $db->bind(2, 'uploads/products/' . $file_name);
                        $db->bind(3, $name . ' - Image ' . ($i + 1));
                        $db->bind(4, $i);
                        $db->execute();
                    } catch (Exception $e) {
                        // Table might not exist, ignore
                    }
                }
            }
        }
    }

    // Handle deleted images
    if (isset($_POST['delete_images']) && is_array($_POST['delete_images'])) {
        foreach ($_POST['delete_images'] as $imageId) {
            try {
                // Get image path
                $db->query("SELECT image_path FROM product_images WHERE id = ? AND product_id = ?");
                $db->bind(1, $imageId);
                $db->bind(2, $id);
                $img = $db->single();

                if ($img) {
                    // Delete physical file
                    if (file_exists('../' . $img['image_path'])) {
                        unlink('../' . $img['image_path']);
                    }
                    // Delete from database
                    $db->query("DELETE FROM product_images WHERE id = ?");
                    $db->bind(1, $imageId);
                    $db->execute();
                }
            } catch (Exception $e) {
                // Ignore errors
            }
        }
    }

    if (empty($errors)) {
        $db->query("UPDATE products SET name = ?, slug = ?, sku = ?, description = ?, short_description = ?, category_id = ?, price = ?, sale_price = ?, quantity = ?, featured_image = ?, is_active = ?, is_featured = ?, is_new_arrival = ?, is_best_seller = ?, updated_at = NOW() WHERE id = ?");
        $db->bind(1, $name);
        $db->bind(2, $slug);
        $db->bind(3, $sku);
        $db->bind(4, $description);
        $db->bind(5, $short_description);
        $db->bind(6, $category_id);
        $db->bind(7, $price);
        $db->bind(8, $sale_price);
        $db->bind(9, $stock_quantity);
        $db->bind(10, $image_path);
        $db->bind(11, $is_active);
        $db->bind(12, $is_featured);
        $db->bind(13, $is_new_arrival);
        $db->bind(14, $is_best_seller);
        $db->bind(15, $id);

        if ($db->execute()) {
            // Handle specifications
            if (isset($_POST['specifications']) && is_array($_POST['specifications'])) {
                foreach ($_POST['specifications'] as $specId => $value) {
                    if (!empty($value)) {
                        // Check if spec value exists
                        $db->query("SELECT id FROM product_specification_values WHERE product_id = ? AND specification_id = ?");
                        $db->bind(1, $id);
                        $db->bind(2, $specId);
                        $existing = $db->single();

                        if ($existing) {
                            $db->query("UPDATE product_specification_values SET value = ? WHERE id = ?");
                            $db->bind(1, sanitize($value));
                            $db->bind(2, $existing['id']);
                        } else {
                            $db->query("INSERT INTO product_specification_values (product_id, specification_id, value) VALUES (?, ?, ?)");
                            $db->bind(1, $id);
                            $db->bind(2, $specId);
                            $db->bind(3, sanitize($value));
                        }
                        $db->execute();
                    } else {
                        // Delete empty spec values
                        $db->query("DELETE FROM product_specification_values WHERE product_id = ? AND specification_id = ?");
                        $db->bind(1, $id);
                        $db->bind(2, $specId);
                        $db->execute();
                    }
                }
            }

            $_SESSION['success'] = 'Product updated successfully';
            redirect('products.php');
        } else {
            $errors[] = 'Failed to update product';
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
            <h1>Edit Product</h1>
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

                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">Product Name *</label>
                            <input type="text" id="name" name="name" class="form-control" value="<?php echo htmlspecialchars($product['name']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="sku">SKU *</label>
                            <input type="text" id="sku" name="sku" class="form-control" value="<?php echo htmlspecialchars($product['sku']); ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="category_id">Category *</label>
                        <select id="category_id" name="category_id" class="form-control" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $cat['id'] == $product['category_id'] ? 'selected' : ''; ?>><?php echo $cat['display_name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="price">Price (Rs.) *</label>
                            <input type="number" id="price" name="price" step="0.01" class="form-control" value="<?php echo $product['price']; ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="sale_price">Sale Price (Rs.)</label>
                            <input type="number" id="sale_price" name="sale_price" step="0.01" class="form-control" value="<?php echo $product['sale_price'] ?? ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="stock_quantity">Stock Quantity</label>
                            <input type="number" id="stock_quantity" name="stock_quantity" class="form-control" value="<?php echo $product['stock_quantity'] ?? ''; ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="short_description">Short Description</label>
                        <textarea id="short_description" name="short_description" class="form-control" rows="2"><?php echo htmlspecialchars($product['short_description']); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" class="form-control" rows="4"><?php echo htmlspecialchars($product['description']); ?></textarea>
                    </div>

                    <!-- Featured Image -->
                    <div class="form-group">
                        <label for="image">Featured Image (Primary)</label>
                        <input type="file" id="image" name="image" class="form-control" accept="image/*">
                        <?php if ($product['featured_image']): ?>
                            <div class="current-image" style="margin-top: 10px; padding: 10px; border: 1px solid #ddd; border-radius: 8px; display: inline-block;">
                                <img src="<?php echo getProductImageUrl($product['featured_image']); ?>" alt="Current Image" style="max-width: 200px; max-height: 200px; object-fit: cover; border-radius: 4px;">
                                <p class="text-muted small mt-2 mb-0">Leave empty to keep current image</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Gallery Images -->
                    <div class="form-group">
                        <label>Product Gallery Images</label>

                        <!-- Existing Gallery Images -->
                        <?php if (!empty($productImages)): ?>
                            <div class="mb-3">
                                <p class="text-muted small">Current Gallery Images:</p>
                                <div class="d-flex flex-wrap gap-2" style="gap: 10px;">
                                    <?php foreach ($productImages as $img): ?>
                                        <div class="position-relative" style="width: 120px; border: 1px solid #ddd; border-radius: 8px; padding: 5px;">
                                            <img src="<?php echo getProductImageUrl($img['image_path']); ?>" alt="<?php echo htmlspecialchars($img['alt_text']); ?>" style="width: 100%; height: 100px; object-fit: cover; border-radius: 4px;">
                                            <div class="form-check mt-2">
                                                <input type="checkbox" name="delete_images[]" value="<?php echo $img['id']; ?>" class="form-check-input" id="delete_img_<?php echo $img['id']; ?>">
                                                <label class="form-check-label small text-danger" for="delete_img_<?php echo $img['id']; ?>">Delete</label>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Add New Gallery Images -->
                        <div class="mt-3">
                            <p class="text-muted small">Add New Gallery Images:</p>
                            <input type="file" name="additional_images[]" class="form-control" accept="image/*" multiple id="galleryInput" onchange="previewGalleryImages(this)">
                            <div id="galleryPreview" class="d-flex flex-wrap gap-2 mt-2" style="gap: 10px;"></div>
                        </div>

                        <script>
                        function previewGalleryImages(input) {
                            const preview = document.getElementById('galleryPreview');
                            preview.innerHTML = '';

                            if (input.files) {
                                for (let i = 0; i < input.files.length; i++) {
                                    const reader = new FileReader();
                                    reader.onload = function(e) {
                                        const div = document.createElement('div');
                                        div.style.cssText = 'width: 120px; border: 1px solid #ddd; border-radius: 8px; padding: 5px;';
                                        div.innerHTML = '<img src="' + e.target.result + '" style="width: 100%; height: 100px; object-fit: cover; border-radius: 4px;">';
                                        preview.appendChild(div);
                                    }
                                    reader.readAsDataURL(input.files[i]);
                                }
                            }
                        }
                        </script>
                    </div>

                    <!-- Product Specifications -->
                    <?php if (!empty($specifications)): ?>
                    <div class="form-group">
                        <label><i class="fas fa-list-check"></i> Product Specifications</label>
                        <div class="specifications-box" style="border: 1px solid #ddd; border-radius: 8px; padding: 15px; background: #f9f9f9;">
                            <?php foreach ($specifications as $spec): ?>
                            <div class="form-group" style="margin-bottom: 15px;">
                                <label for="spec_<?php echo $spec['id']; ?>" style="font-weight: 500; margin-bottom: 5px; display: block;">
                                    <?php echo htmlspecialchars($spec['display_name']); ?>
                                    <small style="color: #666; font-weight: normal;">(<?php echo $spec['name']; ?>)</small>
                                </label>
                                <?php if ($spec['type'] === 'boolean'): ?>
                                    <select name="specifications[<?php echo $spec['id']; ?>]" id="spec_<?php echo $spec['id']; ?>" class="form-control">
                                        <option value="">-- Select --</option>
                                        <option value="Yes" <?php echo (isset($productSpecs[$spec['id']]) && $productSpecs[$spec['id']] === 'Yes') ? 'selected' : ''; ?>>Yes</option>
                                        <option value="No" <?php echo (isset($productSpecs[$spec['id']]) && $productSpecs[$spec['id']] === 'No') ? 'selected' : ''; ?>>No</option>
                                    </select>
                                <?php elseif ($spec['type'] === 'select'): ?>
                                    <input type="text" name="specifications[<?php echo $spec['id']; ?>]" id="spec_<?php echo $spec['id']; ?>" class="form-control" value="<?php echo isset($productSpecs[$spec['id']]) ? htmlspecialchars($productSpecs[$spec['id']]) : ''; ?>" placeholder="Enter options separated by comma">
                                    <small style="color: #666;">Enter comma-separated options</small>
                                <?php elseif ($spec['type'] === 'number'): ?>
                                    <input type="number" name="specifications[<?php echo $spec['id']; ?>]" id="spec_<?php echo $spec['id']; ?>" class="form-control" value="<?php echo isset($productSpecs[$spec['id']]) ? htmlspecialchars($productSpecs[$spec['id']]) : ''; ?>" placeholder="Enter numeric value">
                                <?php else: ?>
                                    <input type="text" name="specifications[<?php echo $spec['id']; ?>]" id="spec_<?php echo $spec['id']; ?>" class="form-control" value="<?php echo isset($productSpecs[$spec['id']]) ? htmlspecialchars($productSpecs[$spec['id']]) : ''; ?>" placeholder="Enter value">
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="is_active" <?php echo $product['is_active'] ? 'checked' : ''; ?>>
                                Active
                            </label>
                        </div>

                        <div class="form-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="is_featured" <?php echo $product['is_featured'] ? 'checked' : ''; ?>>
                                Featured Product
                            </label>
                        </div>

                        <div class="form-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="is_new_arrival" <?php echo $product['is_new_arrival'] ? 'checked' : ''; ?>>
                                New Arrival
                            </label>
                        </div>

                        <div class="form-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="is_best_seller" <?php echo $product['is_best_seller'] ? 'checked' : ''; ?>>
                                Best Seller
                            </label>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Update Product</button>
                        <a href="products.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
