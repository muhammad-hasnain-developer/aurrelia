<?php
/**
 * AURELIA - Assign Shades to Products
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/product-shades.php';
    redirect('../login.php');
}

$pageTitle = 'Assign Shades to Products';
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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Clear existing shades for this product
        $db->query("DELETE FROM product_shade_links WHERE product_id = :product_id");
        $db->bind(':product_id', $productId);
        $db->execute();

        // Add new shade links
        if (isset($_POST['shades']) && is_array($_POST['shades'])) {
            foreach ($_POST['shades'] as $shadeId) {
                $additionalPrice = isset($_POST['shade_price'][$shadeId]) ? floatval($_POST['shade_price'][$shadeId]) : 0;
                $stockQty = isset($_POST['shade_stock'][$shadeId]) ? intval($_POST['shade_stock'][$shadeId]) : 0;
                $isDefault = (isset($_POST['default_shade']) && $_POST['default_shade'] == $shadeId) ? 1 : 0;

                $db->query("INSERT INTO product_shade_links (product_id, shade_id, additional_price, stock_quantity, is_default) 
                           VALUES (:product_id, :shade_id, :price, :stock, :is_default)");
                $db->bind(':product_id', $productId);
                $db->bind(':shade_id', $shadeId);
                $db->bind(':price', $additionalPrice);
                $db->bind(':stock', $stockQty);
                $db->bind(':is_default', $isDefault);
                $db->execute();
            }
        }

        setFlashMessage('success', 'Shades assigned successfully!');
        redirect('product-shades.php?product_id=' . $productId);
    } catch (Exception $e) {
        setFlashMessage('danger', 'Failed to assign shades. Tables may not exist yet.');
    }
}

// Get all available shades
try {
    $db->query("SELECT * FROM product_shades WHERE is_active = 1 ORDER BY sort_order, shade_name");
    $allShades = $db->resultSet();
} catch (Exception $e) {
    $allShades = [];
    $tableError = true;
}

// Get currently assigned shades
try {
    $db->query("SELECT psl.*, ps.shade_name, ps.shade_color_code 
               FROM product_shade_links psl
               JOIN product_shades ps ON psl.shade_id = ps.id
               WHERE psl.product_id = :product_id");
    $db->bind(':product_id', $productId);
    $assignedShades = $db->resultSet();
    $assignedShadeIds = array_column($assignedShades, 'shade_id');
} catch (Exception $e) {
    $assignedShades = [];
    $assignedShadeIds = [];
}

include 'includes/header.php';
?>

<div class="admin-wrapper">
    <?php include 'includes/sidebar.php'; ?>

    <div class="admin-main">
        <div class="admin-content">
            <header class="admin-header">
                <h1>Assign Shades to Product</h1>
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
                <strong>Table Missing!</strong> Please run the SQL file <code>setup_shades.sql</code> in phpMyAdmin first.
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
                        <p class="mb-0 text-muted">SKU: <?php echo $product['sku']; ?> | Price: <?php echo formatPrice($product['price']); ?></p>
                    </div>
                </div>
            </div>

            <!-- Shades Assignment Form -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Select Shades for this Product</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($allShades)): ?>
                        <div class="alert alert-info">
                            No shades available. <a href="shades.php">Create shades first</a>.
                        </div>
                    <?php else: ?>
                        <form method="POST">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Select</th>
                                            <th>Shade Preview</th>
                                            <th>Shade Name</th>
                                            <th>Additional Price</th>
                                            <th>Stock Qty</th>
                                            <th>Default</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($allShades as $shade):
                                            $isAssigned = in_array($shade['id'], $assignedShadeIds);
                                            $assignedData = $isAssigned ? array_filter($assignedShades, fn($s) => $s['shade_id'] == $shade['id'])[0] ?? null : null;
                                        ?>
                                        <tr>
                                            <td>
                                                <input type="checkbox" name="shades[]" value="<?php echo $shade['id']; ?>"
                                                       <?php echo $isAssigned ? 'checked' : ''; ?> class="form-check-input">
                                            </td>
                                            <td>
                                                <div style="width: 40px; height: 40px; border-radius: 50%; 
                                                            background: <?php echo $shade['shade_color_code']; ?>; 
                                                            border: 2px solid #ddd;"></div>
                                            </td>
                                            <td><strong><?php echo htmlspecialchars($shade['shade_name']); ?></strong></td>
                                            <td>
                                                <input type="number" name="shade_price[<?php echo $shade['id']; ?>]" 
                                                       class="form-control" style="width: 120px;"
                                                       value="<?php echo $assignedData ? $assignedData['additional_price'] : '0'; ?>" 
                                                       step="0.01" min="0">
                                            </td>
                                            <td>
                                                <input type="number" name="shade_stock[<?php echo $shade['id']; ?>]" 
                                                       class="form-control" style="width: 100px;"
                                                       value="<?php echo $assignedData ? $assignedData['stock_quantity'] : '0'; ?>" 
                                                       min="0">
                                            </td>
                                            <td>
                                                <input type="radio" name="default_shade" value="<?php echo $shade['id']; ?>"
                                                       <?php echo ($assignedData && $assignedData['is_default']) ? 'checked' : ''; ?> 
                                                       class="form-check-input">
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="mt-3">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Save Shade Assignments
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
