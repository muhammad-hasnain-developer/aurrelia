<?php
/**
 * AURELIA - Product Variants Management
 * Manage size/shade combinations with different prices
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/product-variants.php';
    redirect('../login.php');
}

$pageTitle = 'Product Variants';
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

// Handle form submission - Add/Update Variant
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_variant'])) {
    $variantId = intval($_POST['variant_id'] ?? 0);
    $sizeId = !empty($_POST['size_id']) ? intval($_POST['size_id']) : null;
    $shade1Id = !empty($_POST['shade_1_id']) ? intval($_POST['shade_1_id']) : null;
    $shade2Id = !empty($_POST['shade_2_id']) ? intval($_POST['shade_2_id']) : null;
    $variantSku = sanitize($_POST['variant_sku']);
    $variantPrice = floatval($_POST['variant_price']);
    $variantSalePrice = !empty($_POST['variant_sale_price']) ? floatval($_POST['variant_sale_price']) : null;
    $variantQty = intval($_POST['variant_quantity']);
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    // Handle variant image upload
    $variantImage = null;
    if (isset($_FILES['variant_image']) && $_FILES['variant_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/products/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        $file_extension = pathinfo($_FILES['variant_image']['name'], PATHINFO_EXTENSION);
        $file_name = 'variant_' . uniqid() . '.' . $file_extension;
        $target_path = $upload_dir . $file_name;
        if (move_uploaded_file($_FILES['variant_image']['tmp_name'], $target_path)) {
            $variantImage = 'uploads/products/' . $file_name;
        }
    }

    if ($variantId > 0) {
        // Update existing variant
        if ($variantImage) {
            $db->query("UPDATE product_variant_shades 
                       SET size_id = :size_id, shade_1_id = :shade1, shade_2_id = :shade2,
                           variant_sku = :sku, variant_price = :price, variant_sale_price = :sale_price,
                           variant_quantity = :qty, variant_image = :image, is_active = :active
                       WHERE id = :id");
            $db->bind(':image', $variantImage);
        } else {
            $db->query("UPDATE product_variant_shades 
                       SET size_id = :size_id, shade_1_id = :shade1, shade_2_id = :shade2,
                           variant_sku = :sku, variant_price = :price, variant_sale_price = :sale_price,
                           variant_quantity = :qty, is_active = :active
                       WHERE id = :id");
        }
        $db->bind(':id', $variantId);
    } else {
        // Insert new variant
        $db->query("INSERT INTO product_variant_shades 
                   (product_id, size_id, shade_1_id, shade_2_id, variant_sku, variant_price, 
                    variant_sale_price, variant_quantity, variant_image, is_active)
                   VALUES 
                   (:product_id, :size_id, :shade1, :shade2, :sku, :price, :sale_price, :qty, :image, :active)");
        $db->bind(':product_id', $productId);
        $db->bind(':image', $variantImage);
    }

    $db->bind(':size_id', $sizeId);
    $db->bind(':shade1', $shade1Id);
    $db->bind(':shade2', $shade2Id);
    $db->bind(':sku', $variantSku);
    $db->bind(':price', $variantPrice);
    $db->bind(':sale_price', $variantSalePrice);
    $db->bind(':qty', $variantQty);
    $db->bind(':active', $isActive);
    $db->execute();

    setFlashMessage('success', 'Variant saved successfully!');
    redirect('product-variants.php?product_id=' . $productId);
}

// Handle delete variant
if (isset($_GET['delete_variant'])) {
    $variantId = intval($_GET['delete_variant']);
    $db->query("DELETE FROM product_variant_shades WHERE id = :id AND product_id = :product_id");
    $db->bind(':id', $variantId);
    $db->bind(':product_id', $productId);
    $db->execute();
    setFlashMessage('success', 'Variant deleted!');
    redirect('product-variants.php?product_id=' . $productId);
}

// Get all sizes
try {
    $db->query("SELECT * FROM product_sizes WHERE is_active = 1 ORDER BY sort_order");
    $sizes = $db->resultSet();
} catch (Exception $e) {
    $sizes = [];
}

// Get all shades
try {
    $db->query("SELECT * FROM product_shades WHERE is_active = 1 ORDER BY shade_name");
    $shades = $db->resultSet();
} catch (Exception $e) {
    $shades = [];
}

// Get existing variants for this product
$variants = [];
try {
    $db->query("SELECT pvs.*, 
                ps1.shade_name as shade1_name, ps1.shade_color_code as shade1_color,
                ps2.shade_name as shade2_name, ps2.shade_color_code as shade2_color,
                psz.size_name, psz.size_value
               FROM product_variant_shades pvs
               LEFT JOIN product_shades ps1 ON pvs.shade_1_id = ps1.id
               LEFT JOIN product_shades ps2 ON pvs.shade_2_id = ps2.id
               LEFT JOIN product_sizes psz ON pvs.size_id = psz.id
               WHERE pvs.product_id = :product_id
               ORDER BY pvs.id DESC");
    $db->bind(':product_id', $productId);
    $variants = $db->resultSet();
} catch (Exception $e) {
    // Table might not exist
    $tableError = true;
}

include 'includes/header.php';
?>

<div class="admin-wrapper">
    <?php include 'includes/sidebar.php'; ?>

    <div class="admin-main">
        <div class="admin-content">
            <header class="admin-header">
                <h1>Manage Product Variants</h1>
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
                <strong>Table Missing!</strong> Please run SQL files to create variant tables.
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
                        <p class="mb-0 text-muted">Base Price: <?php echo formatPrice($product['price']); ?> | SKU: <?php echo $product['sku']; ?></p>
                    </div>
                </div>
            </div>

            <!-- Add/Edit Variant Form -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-plus-circle"></i> Add New Variant</h5>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="row">
                            <!-- Size -->
                            <div class="col-md-3">
                                <label class="form-label">Size</label>
                                <select name="size_id" class="form-control">
                                    <option value="">-- No Size --</option>
                                    <?php foreach ($sizes as $size): ?>
                                    <option value="<?php echo $size['id']; ?>"><?php echo $size['size_value']; ?> (<?php echo $size['size_name']; ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Shade 1 -->
                            <div class="col-md-3">
                                <label class="form-label">Shade 1</label>
                                <select name="shade_1_id" class="form-control">
                                    <option value="">-- No Shade 1 --</option>
                                    <?php foreach ($shades as $shade): ?>
                                    <option value="<?php echo $shade['id']; ?>" data-color="<?php echo $shade['shade_color_code']; ?>">
                                        <?php echo $shade['shade_name']; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Shade 2 -->
                            <div class="col-md-3">
                                <label class="form-label">Shade 2</label>
                                <select name="shade_2_id" class="form-control">
                                    <option value="">-- No Shade 2 --</option>
                                    <?php foreach ($shades as $shade): ?>
                                    <option value="<?php echo $shade['id']; ?>" data-color="<?php echo $shade['shade_color_code']; ?>">
                                        <?php echo $shade['shade_name']; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Variant SKU -->
                            <div class="col-md-3">
                                <label class="form-label">Variant SKU *</label>
                                <div class="input-group">
                                    <input type="text" name="variant_sku" id="variant_sku" class="form-control" placeholder="PROD-SIZE-COLOR" required>
                                    <button type="button" class="btn btn-outline-secondary" onclick="generateVariantSKU()">
                                        <i class="fas fa-magic"></i> Auto
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <!-- Price -->
                            <div class="col-md-3">
                                <label class="form-label">Variant Price (Rs.) *</label>
                                <input type="number" name="variant_price" class="form-control" step="0.01" min="0" required>
                            </div>

                            <!-- Sale Price -->
                            <div class="col-md-3">
                                <label class="form-label">Sale Price (Rs.)</label>
                                <input type="number" name="variant_sale_price" class="form-control" step="0.01" min="0">
                            </div>

                            <!-- Quantity -->
                            <div class="col-md-3">
                                <label class="form-label">Stock Quantity</label>
                                <input type="number" name="variant_quantity" class="form-control" min="0" value="0">
                            </div>

                            <!-- Variant Image -->
                            <div class="col-md-3">
                                <label class="form-label">Variant Image</label>
                                <input type="file" name="variant_image" class="form-control" accept="image/*">
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-md-12">
                                <label class="form-check-label">
                                    <input type="checkbox" name="is_active" checked> Active
                                </label>
                            </div>
                        </div>

                        <div class="mt-3">
                            <button type="submit" name="save_variant" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Variant
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <script>
            // Auto-generate Variant SKU
            function generateVariantSKU() {
                const baseSKU = '<?php echo $product['sku']; ?>';
                const sizeSelect = document.querySelector('select[name="size_id"]');
                const shade1Select = document.querySelector('select[name="shade_1_id"]');
                const shade2Select = document.querySelector('select[name="shade_2_id"]');

                let sku = baseSKU;

                // Add size code
                if (sizeSelect && sizeSelect.value) {
                    const sizeText = sizeSelect.options[sizeSelect.selectedIndex].text;
                    const sizeCode = sizeText.split(' ')[0].toUpperCase();
                    sku += '-' + sizeCode;
                }

                // Add shade 1 code
                if (shade1Select && shade1Select.value) {
                    const shade1Text = shade1Select.options[shade1Select.selectedIndex].text;
                    const shade1Code = shade1Text.substring(0, 3).toUpperCase().replace(/[^A-Z]/g, '');
                    sku += '-' + shade1Code;
                }

                // Add shade 2 code
                if (shade2Select && shade2Select.value) {
                    const shade2Text = shade2Select.options[shade2Select.selectedIndex].text;
                    const shade2Code = shade2Text.substring(0, 3).toUpperCase().replace(/[^A-Z]/g, '');
                    sku += '-' + shade2Code;
                }

                // Add random suffix if no selections
                if (sku === baseSKU) {
                    sku += '-VAR-' + Math.floor(Math.random() * 1000);
                }

                document.getElementById('variant_sku').value = sku;
            }
            </script>

            <!-- Existing Variants -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Existing Variants (<?php echo count($variants); ?>)</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($variants)): ?>
                        <p class="text-muted">No variants created yet. Add variants with different sizes/shades and prices above.</p>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Image</th>
                                    <th>Size</th>
                                    <th>Shade 1</th>
                                    <th>Shade 2</th>
                                    <th>SKU</th>
                                    <th>Price</th>
                                    <th>Stock</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($variants as $variant): ?>
                                <tr>
                                    <td>
                                        <?php if ($variant['variant_image']): ?>
                                        <img src="<?php echo getProductImageUrl($variant['variant_image']); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;">
                                        <?php else: ?>
                                        <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $variant['size_value'] ?? '-'; ?></td>
                                    <td>
                                        <?php if ($variant['shade1_name']): ?>
                                        <div class="d-flex align-items-center gap-2">
                                            <span style="width: 20px; height: 20px; border-radius: 50%; background: <?php echo $variant['shade1_color']; ?>; display: inline-block; border: 1px solid #ddd;"></span>
                                            <?php echo $variant['shade1_name']; ?>
                                        </div>
                                        <?php else: echo '-'; endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($variant['shade2_name']): ?>
                                        <div class="d-flex align-items-center gap-2">
                                            <span style="width: 20px; height: 20px; border-radius: 50%; background: <?php echo $variant['shade2_color']; ?>; display: inline-block; border: 1px solid #ddd;"></span>
                                            <?php echo $variant['shade2_name']; ?>
                                        </div>
                                        <?php else: echo '-'; endif; ?>
                                    </td>
                                    <td><code><?php echo $variant['variant_sku']; ?></code></td>
                                    <td>
                                        <?php if ($variant['variant_sale_price']): ?>
                                        <span class="text-danger font-weight-bold"><?php echo formatPrice($variant['variant_sale_price']); ?></span>
                                        <small class="text-muted text-decoration-line-through"><?php echo formatPrice($variant['variant_price']); ?></small>
                                        <?php else: ?>
                                        <?php echo formatPrice($variant['variant_price']); ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $variant['variant_quantity']; ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $variant['is_active'] ? 'success' : 'secondary'; ?>">
                                            <?php echo $variant['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="?product_id=<?php echo $productId; ?>&delete_variant=<?php echo $variant['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this variant?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
