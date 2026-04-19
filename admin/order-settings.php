<?php
/**
 * LUXEHOME - Admin Order Settings (Tax, Shipping, Free Shipping)
 * CRUD operations for order summary settings
 */
require_once __DIR__ . '/../includes/config.php';

// Check if admin is logged in
if (!isAdmin()) {
    redirect('login.php');
}

$pageTitle = 'Order Settings';
$currentPage = 'settings';
$errors = [];
$success = '';

// Get all settings
$db->query("SELECT * FROM order_settings ORDER BY setting_key ASC");
$settings = $db->resultSet();
$settingsMap = [];
foreach ($settings as $setting) {
    $settingsMap[$setting['setting_key']] = $setting;
}

// Default settings if not exists
$defaultSettings = [
    'tax_rate' => ['value' => '0', 'label' => 'Tax Rate', 'unit' => '%', 'description' => 'Tax percentage applied to orders'],
    'shipping_flat_rate' => ['value' => '25', 'label' => 'Flat Shipping Rate', 'unit' => '$', 'description' => 'Default shipping cost'],
    'free_shipping_threshold' => ['value' => '500', 'label' => 'Free Shipping Threshold', 'unit' => '$', 'description' => 'Minimum order amount for free shipping'],
    'enable_tax' => ['value' => '1', 'label' => 'Enable Tax', 'unit' => '', 'description' => 'Toggle tax on/off (1=on, 0=off)'],
    'enable_shipping' => ['value' => '1', 'label' => 'Enable Shipping', 'unit' => '', 'description' => 'Toggle shipping on/off (1=on, 0=off)'],
    'enable_free_shipping' => ['value' => '1', 'label' => 'Enable Free Shipping', 'unit' => '', 'description' => 'Toggle free shipping on/off (1=on, 0=off)']
];

// Ensure all settings exist in database
foreach ($defaultSettings as $key => $default) {
    if (!isset($settingsMap[$key])) {
        $db->query("INSERT INTO order_settings (setting_key, setting_value, setting_label, unit, description) 
                   VALUES (:key, :value, :label, :unit, :desc)");
        $db->bind(':key', $key);
        $db->bind(':value', $default['value']);
        $db->bind(':label', $default['label']);
        $db->bind(':unit', $default['unit']);
        $db->bind(':desc', $default['description']);
        $db->execute();
    }
}

// Reload settings after insert
$db->query("SELECT * FROM order_settings ORDER BY setting_key ASC");
$settings = $db->resultSet();
$settingsMap = [];
foreach ($settings as $setting) {
    $settingsMap[$setting['setting_key']] = $setting;
}

// Handle form submission - Update settings
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_settings'])) {
    foreach ($_POST['settings'] as $key => $value) {
        $value = sanitize($value);
        
        $db->query("UPDATE order_settings SET setting_value = :value, updated_at = NOW() WHERE setting_key = :key");
        $db->bind(':value', $value);
        $db->bind(':key', $key);
        $db->execute();
    }
    
    setFlashMessage('success', 'Settings updated successfully!');
    redirect('order-settings.php');
}

// Handle delete setting
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $key = sanitize($_GET['delete']);
    
    // Don't allow deletion of default settings
    if (isset($defaultSettings[$key])) {
        setFlashMessage('error', 'Cannot delete default settings. You can only modify them.');
    } else {
        $db->query("DELETE FROM order_settings WHERE setting_key = :key");
        $db->bind(':key', $key);
        $db->execute();
        setFlashMessage('success', 'Setting deleted successfully!');
    }
    redirect('order-settings.php');
}

// Handle add new setting
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_setting'])) {
    $key = sanitize($_POST['setting_key']);
    $value = sanitize($_POST['setting_value']);
    $label = sanitize($_POST['setting_label']);
    $unit = sanitize($_POST['setting_unit']);
    $description = sanitize($_POST['setting_description']);
    
    // Validate
    if (empty($key)) {
        $errors[] = 'Setting key is required';
    }
    if (empty($label)) {
        $errors[] = 'Setting label is required';
    }
    
    // Check if key already exists
    if (empty($errors)) {
        $db->query("SELECT id FROM order_settings WHERE setting_key = :key");
        $db->bind(':key', $key);
        $db->execute();
        if ($db->rowCount() > 0) {
            $errors[] = 'Setting key already exists';
        }
    }
    
    if (empty($errors)) {
        $db->query("INSERT INTO order_settings (setting_key, setting_value, setting_label, unit, description) 
                   VALUES (:key, :value, :label, :unit, :desc)");
        $db->bind(':key', $key);
        $db->bind(':value', $value);
        $db->bind(':label', $label);
        $db->bind(':unit', $unit);
        $db->bind(':desc', $description);
        $db->execute();
        
        setFlashMessage('success', 'New setting added successfully!');
        redirect('order-settings.php');
    }
}

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<div class="admin-main">
    <div class="admin-content">
        <div class="content-header">
            <h1><i class="fas fa-cog"></i> Order Settings</h1>
            <p class="text-muted">Manage tax rates, shipping costs, and free shipping thresholds</p>
        </div>
        
        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                <li><?php echo $error; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
        
        <?php $flash = getFlashMessage(); if ($flash): ?>
        <div class="alert alert-<?php echo $flash['type']; ?>">
            <?php echo $flash['message']; ?>
        </div>
        <?php endif; ?>
        
        <div class="row">
            <!-- Settings Form -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-sliders-h"></i> Configure Settings</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="settings-list">
                                <?php foreach ($settings as $setting): ?>
                                <div class="setting-item">
                                    <div class="row align-items-center">
                                        <div class="col-md-4">
                                            <label class="setting-label">
                                                <?php echo $setting['setting_label']; ?>
                                                <?php if ($setting['unit']): ?>
                                                <span class="unit">(<?php echo $setting['unit']; ?>)</span>
                                                <?php endif; ?>
                                            </label>
                                            <small class="text-muted d-block"><?php echo $setting['description']; ?></small>
                                        </div>
                                        <div class="col-md-6">
                                            <input type="text" 
                                                   name="settings[<?php echo $setting['setting_key']; ?>]" 
                                                   value="<?php echo htmlspecialchars($setting['setting_value']); ?>" 
                                                   class="form-control">
                                        </div>
                                        <div class="col-md-2 text-right">
                                            <?php if (!isset($defaultSettings[$setting['setting_key']])): ?>
                                            <a href="?delete=<?php echo $setting['setting_key']; ?>" 
                                               class="btn btn-sm btn-danger"
                                               onclick="return confirm('Are you sure you want to delete this setting?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                            <?php else: ?>
                                            <span class="badge badge-primary">Default</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <div class="form-actions mt-4">
                                <button type="submit" name="update_settings" class="btn btn-primary btn-lg">
                                    <i class="fas fa-save"></i> Save All Settings
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Add New Setting -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-plus"></i> Add New Setting</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="form-group">
                                <label>Setting Key <span class="text-danger">*</span></label>
                                <input type="text" name="setting_key" class="form-control" placeholder="e.g., custom_fee" required>
                                <small class="text-muted">Unique identifier (lowercase, no spaces)</small>
                            </div>
                            
                            <div class="form-group">
                                <label>Setting Label <span class="text-danger">*</span></label>
                                <input type="text" name="setting_label" class="form-control" placeholder="e.g., Custom Fee" required>
                            </div>
                            
                            <div class="form-group">
                                <label>Value</label>
                                <input type="text" name="setting_value" class="form-control" placeholder="0">
                            </div>
                            
                            <div class="form-group">
                                <label>Unit</label>
                                <input type="text" name="setting_unit" class="form-control" placeholder="e.g., $ or %">
                            </div>
                            
                            <div class="form-group">
                                <label>Description</label>
                                <textarea name="setting_description" class="form-control" rows="2" placeholder="Description of this setting"></textarea>
                            </div>
                            
                            <button type="submit" name="add_setting" class="btn btn-success btn-block">
                                <i class="fas fa-plus"></i> Add Setting
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Quick Info -->
                <div class="card mt-3">
                    <div class="card-header">
                        <h3><i class="fas fa-info-circle"></i> Quick Guide</h3>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled mb-0">
                            <li><strong>Tax Rate:</strong> Percentage tax (e.g., 8.5)</li>
                            <li><strong>Flat Shipping:</strong> Fixed shipping cost</li>
                            <li><strong>Free Shipping:</strong> Min amount for free shipping</li>
                            <li><strong>Enable Tax:</strong> 1 = On, 0 = Off</li>
                            <li><strong>Enable Shipping:</strong> 1 = On, 0 = Off</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.settings-list {
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    overflow: hidden;
}

.setting-item {
    padding: 20px;
    border-bottom: 1px solid #e0e0e0;
    background: #fff;
}

.setting-item:last-child {
    border-bottom: none;
}

.setting-item:hover {
    background: #f8f9fa;
}

.setting-label {
    font-weight: 600;
    margin-bottom: 5px;
    display: block;
}

.setting-label .unit {
    font-weight: normal;
    color: #6c757d;
}

.form-actions {
    border-top: 1px solid #e0e0e0;
    padding-top: 20px;
}

.card {
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    margin-bottom: 20px;
}

.card-header {
    background: #f8f9fa;
    padding: 15px 20px;
    border-bottom: 1px solid #e0e0e0;
}

.card-header h3 {
    font-size: 16px;
    margin: 0;
}

.card-body {
    padding: 20px;
}

.badge-primary {
    background: #007bff;
    color: white;
    padding: 5px 10px;
    border-radius: 4px;
    font-size: 12px;
}
</style>

<?php include __DIR__ . '/includes/footer.php'; ?>
