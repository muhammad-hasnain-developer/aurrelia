<?php
/**
 * LUXEHOME - Add Product
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/product-add.php';
    redirect('../login.php');
}

$pageTitle = 'Add Product';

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

// Get available specifications
$specifications = [];
try {
    $db->query("SELECT * FROM product_specifications WHERE is_active = 1 ORDER BY display_name");
    $specifications = $db->resultSet();
} catch (Exception $e) {
    $specifications = [];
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

    // Auto-generate SKU if empty
    if (empty($sku)) {
        $sku = 'LH-' . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 3)) . '-' . date('Ymd') . '-' . rand(100, 999);
    }
    
    // Validate
    $errors = [];
    if (empty($name)) $errors[] = 'Product name is required';
    if (empty($sku)) $errors[] = 'SKU is required';
    if ($price <= 0) $errors[] = 'Price must be greater than 0';

    // Generate slug from name
    $slug = generateSlug($name);
    
    // Check if slug already exists, append number if needed
    $originalSlug = $slug;
    $counter = 1;
    while (true) {
        $db->query("SELECT id FROM products WHERE slug = ?");
        $db->bind(1, $slug);
        if (!$db->single()) break;
        $slug = $originalSlug . '-' . $counter;
        $counter++;
    }

    // Check if SKU exists
    $db->query("SELECT id FROM products WHERE sku = ?");
    $db->bind(1, $sku);
    if ($db->single()) {
        $errors[] = 'SKU already exists';
    }

    // Handle image upload
    $image_path = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/products/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $file_name = uniqid() . '.' . $file_extension;
        $target_path = $upload_dir . $file_name;

        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
            $image_path = 'uploads/products/' . $file_name;
        } else {
            $errors[] = 'Failed to upload image';
        }
    }

    if (empty($errors)) {
        $db->query("INSERT INTO products (name, slug, sku, description, short_description, category_id, price, sale_price, quantity, featured_image, is_active, is_featured, is_new_arrival, is_best_seller, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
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

        if ($db->execute()) {
            $newProductId = $db->lastInsertId();

            // Handle specifications
            if (isset($_POST['specifications']) && is_array($_POST['specifications'])) {
                foreach ($_POST['specifications'] as $specId => $value) {
                    if (!empty($value)) {
                        $db->query("INSERT INTO product_specification_values (product_id, specification_id, value) VALUES (?, ?, ?)");
                        $db->bind(1, $newProductId);
                        $db->bind(2, $specId);
                        $db->bind(3, sanitize($value));
                        $db->execute();
                    }
                }
            }

            // Handle additional gallery images
            if (isset($_FILES['additional_images']) && !empty($_FILES['additional_images']['name'][0])) {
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
                                $db->bind(1, $newProductId);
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

            $_SESSION['success'] = 'Product added successfully';
            redirect('products.php');
        } else {
            $errors[] = 'Failed to add product';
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
            <h1>Add Product</h1>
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
                            <input type="text" id="name" name="name" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label for="sku">SKU <small>(Auto-generated if empty)</small></label>
                            <input type="text" id="sku" name="sku" class="form-control" placeholder="LH-XYZ-20250101-123">
                            <button type="button" class="btn btn-sm btn-outline" onclick="generateSKU()" style="margin-top: 5px;">
                                <i class="fas fa-magic"></i> Auto Generate
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="category_id">Category *</label>
                        <select id="category_id" name="category_id" class="form-control" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo $cat['display_name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="price">Price (Rs.) *</label>
                            <input type="number" id="price" name="price" step="0.01" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label for="sale_price">Sale Price (Rs.)</label>
                            <input type="number" id="sale_price" name="sale_price" step="0.01" class="form-control">
                        </div>

                        <div class="form-group">
                            <label for="stock_quantity">Stock Quantity</label>
                            <input type="number" id="stock_quantity" name="stock_quantity" class="form-control" value="0">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="short_description">Short Description</label>
                        <textarea id="short_description" name="short_description" class="form-control" rows="2"></textarea>
                    </div>

                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" class="form-control" rows="4"></textarea>
                    </div>

                    <!-- Featured Image -->
                    <div class="form-group">
                        <label for="image">Featured Image (Primary) *</label>
                        <input type="file" id="image" name="image" class="form-control" accept="image/*" required>
                    </div>

                    <!-- Gallery Images -->
                    <div class="form-group">
                        <label>Product Gallery Images <small>(Optional - Multiple allowed)</small></label>
                        <input type="file" name="additional_images[]" class="form-control" accept="image/*" multiple id="galleryInput" onchange="previewGalleryImages(this)">
                        <div id="galleryPreview" class="d-flex flex-wrap gap-2 mt-2" style="gap: 10px;"></div>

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
                                        <option value="Yes">Yes</option>
                                        <option value="No">No</option>
                                    </select>
                                <?php elseif ($spec['type'] === 'select'): ?>
                                    <input type="text" name="specifications[<?php echo $spec['id']; ?>]" id="spec_<?php echo $spec['id']; ?>" class="form-control" placeholder="Enter options separated by comma">
                                    <small style="color: #666;">Enter comma-separated options</small>
                                <?php elseif ($spec['type'] === 'number'): ?>
                                    <input type="number" name="specifications[<?php echo $spec['id']; ?>]" id="spec_<?php echo $spec['id']; ?>" class="form-control" placeholder="Enter numeric value">
                                <?php else: ?>
                                    <input type="text" name="specifications[<?php echo $spec['id']; ?>]" id="spec_<?php echo $spec['id']; ?>" class="form-control" placeholder="Enter value">
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="is_active" checked>
                                Active
                            </label>
                        </div>

                        <div class="form-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="is_featured">
                                Featured Product
                            </label>
                        </div>

                        <div class="form-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="is_new_arrival">
                                New Arrival
                            </label>
                        </div>

                        <div class="form-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="is_best_seller">
                                Best Seller
                            </label>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Add Product</button>
                        <a href="products.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function generateSKU() {
    const name = document.getElementById('name').value;
    if (!name) {
        alert('Please enter product name first');
        return;
    }
    const cleanName = name.replace(/[^A-Za-z0-9]/g, '').toUpperCase().substring(0, 3);
    const date = new Date();
    const dateStr = date.getFullYear() + String(date.getMonth() + 1).padStart(2, '0') + String(date.getDate()).padStart(2, '0');
    const random = Math.floor(100 + Math.random() * 900);
    const sku = 'LH-' + cleanName + '-' + dateStr + '-' + random;
    document.getElementById('sku').value = sku;
}
</script>

<?php include 'includes/footer.php'; ?>
