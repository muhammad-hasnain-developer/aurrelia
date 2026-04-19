<?php
/**
 * Payment Methods Management
 * Admin can CRUD payment methods
 */

require_once __DIR__ . '/../includes/config.php';

// Admin authentication check
if (!isAdmin()) {
    redirect('login.php');
}

$pageTitle = 'Payment Methods';
$action = isset($_GET['action']) ? sanitize($_GET['action']) : 'list';
$message = '';
$error = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_payment_method'])) {
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $name = sanitize($_POST['name']);
        $code = sanitize($_POST['code']);
        $type = sanitize($_POST['type']);
        $description = sanitize($_POST['description']);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $test_mode = isset($_POST['test_mode']) ? 1 : 0;
        $display_order = intval($_POST['display_order']);
        $icon = sanitize($_POST['icon']);
        
        // Build config array based on type
        $config = [];
        switch ($type) {
            case 'card':
            case 'stripe':
                $config = [
                    'publishable_key' => sanitize($_POST['publishable_key'] ?? ''),
                    'secret_key' => sanitize($_POST['secret_key'] ?? ''),
                    'webhook_secret' => sanitize($_POST['webhook_secret'] ?? '')
                ];
                break;
            case 'paypal':
                $config = [
                    'client_id' => sanitize($_POST['client_id'] ?? ''),
                    'client_secret' => sanitize($_POST['client_secret'] ?? ''),
                    'sandbox_mode' => isset($_POST['sandbox_mode']) ? true : false
                ];
                break;
            case 'bank_transfer':
                $config = [
                    'account_name' => sanitize($_POST['account_name'] ?? ''),
                    'account_number' => sanitize($_POST['account_number'] ?? ''),
                    'bank_name' => sanitize($_POST['bank_name'] ?? ''),
                    'routing_number' => sanitize($_POST['routing_number'] ?? ''),
                    'instructions' => sanitize($_POST['instructions'] ?? '')
                ];
                break;
            case 'cash_on_delivery':
                $config = [
                    'extra_fee' => floatval($_POST['extra_fee'] ?? 0),
                    'instructions' => sanitize($_POST['instructions'] ?? '')
                ];
                break;
        }
        
        // Validate: Check for duplicate code
        if ($id > 0) {
            $stmt = $pdo->prepare("SELECT id FROM payment_methods WHERE code = ? AND id != ?");
            $stmt->execute([$code, $id]);
        } else {
            $stmt = $pdo->prepare("SELECT id FROM payment_methods WHERE code = ?");
            $stmt->execute([$code]);
        }
        
        if ($stmt->rowCount() > 0) {
            $error = "Payment method with code '{$code}' already exists. Please use a unique code.";
        } else {
        
        $config_json = json_encode($config);
        
        try {
            if ($id > 0) {
                // Update existing
                $stmt = $pdo->prepare("UPDATE payment_methods SET name = ?, code = ?, type = ?, description = ?, config = ?, is_active = ?, test_mode = ?, display_order = ?, icon = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$name, $code, $type, $description, $config_json, $is_active, $test_mode, $display_order, $icon, $id]);
                $message = 'Payment method updated successfully!';
            } else {
                // Create new
                $stmt = $pdo->prepare("INSERT INTO payment_methods (name, code, type, description, config, is_active, test_mode, display_order, icon) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $code, $type, $description, $config_json, $is_active, $test_mode, $display_order, $icon]);
                $message = 'Payment method created successfully!';
            }
        } catch (PDOException $e) {
            $error = 'Error: ' . $e->getMessage();
        }
        
        }
    }
}

// Handle toggle status (AJAX)
if ($action === 'toggle' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    try {
        $stmt = $pdo->prepare("SELECT is_active FROM payment_methods WHERE id = ?");
        $stmt->execute([$id]);
        $method = $stmt->fetch();
        
        if ($method) {
            $new_status = $method['is_active'] ? 0 : 1;
            $stmt = $pdo->prepare("UPDATE payment_methods SET is_active = ? WHERE id = ?");
            $stmt->execute([$new_status, $id]);
            
            // Return JSON response for AJAX
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'status' => $new_status]);
            exit;
        }
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// Handle toggle mode (AJAX)
if ($action === 'toggle_mode' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    try {
        $stmt = $pdo->prepare("SELECT test_mode FROM payment_methods WHERE id = ?");
        $stmt->execute([$id]);
        $method = $stmt->fetch();
        
        if ($method) {
            $new_mode = $method['test_mode'] ? 0 : 1;
            $stmt = $pdo->prepare("UPDATE payment_methods SET test_mode = ? WHERE id = ?");
            $stmt->execute([$new_mode, $id]);
            
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'mode' => $new_mode]);
            exit;
        }
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// Handle delete
if ($action === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    try {
        // Check if payment method has transactions
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM transactions WHERE payment_method_id = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        
        if ($result['count'] > 0) {
            // Soft delete - just disable
            $stmt = $pdo->prepare("UPDATE payment_methods SET is_active = 0 WHERE id = ?");
            $stmt->execute([$id]);
            $message = 'Payment method has transactions. It has been disabled instead of deleted.';
        } else {
            // Hard delete
            $stmt = $pdo->prepare("DELETE FROM payment_methods WHERE id = ?");
            $stmt->execute([$id]);
            $message = 'Payment method deleted successfully!';
        }
    } catch (PDOException $e) {
        $error = 'Error: ' . $e->getMessage();
    }
    $action = 'list';
}

// Get payment method for edit
$edit_method = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $pdo->prepare("SELECT * FROM payment_methods WHERE id = ?");
    $stmt->execute([$id]);
    $edit_method = $stmt->fetch();
    if ($edit_method) {
        $edit_method['config'] = json_decode($edit_method['config'], true);
    }
}

// Get all payment methods
$stmt = $pdo->query("SELECT * FROM payment_methods ORDER BY display_order, id");
$payment_methods = $stmt->fetchAll();

// Get transaction counts per method
$method_stats = [];
try {
    foreach ($payment_methods as $method) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count, SUM(amount) as total FROM transactions WHERE payment_method_id = ? AND status = 'completed'");
        $stmt->execute([$method['id']]);
        $method_stats[$method['id']] = $stmt->fetch();
    }
} catch (PDOException $e) {
    // Transactions table may not exist yet - skip stats
    foreach ($payment_methods as $method) {
        $method_stats[$method['id']] = ['count' => 0, 'total' => 0];
    }
}

include 'includes/header.php';
?>

<div class="admin-wrapper">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="admin-main">
        <header class="admin-header">
            <h1 class="admin-title">
                <i class="fas fa-credit-card"></i> Payment Methods
            </h1>
            <div class="admin-actions">
                <?php if ($action === 'list'): ?>
                    <a href="?action=add" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Payment Method
                    </a>
                <?php else: ?>
                    <a href="payment-methods.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to List
                    </a>
                <?php endif; ?>
            </div>
        </header>
        
        <?php if ($message): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $message; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($action === 'list'): ?>
        <!-- Payment Methods List -->
        <div class="admin-card">
            <div class="admin-table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th width="50">#</th>
                            <th>Method</th>
                            <th>Type</th>
                            <th>Transactions</th>
                            <th>Total Revenue</th>
                            <th>Status</th>
                            <th>Mode</th>
                            <th width="150">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payment_methods as $index => $method): 
                            $stats = $method_stats[$method['id']] ?? ['count' => 0, 'total' => 0];
                        ?>
                        <tr>
                            <td><?php echo $index + 1; ?></td>
                            <td>
                                <div class="payment-method-info">
                                    <i class="fas <?php echo $method['icon']; ?> payment-icon"></i>
                                    <div>
                                        <strong><?php echo $method['name']; ?></strong>
                                        <small><?php echo $method['code']; ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-info"><?php echo ucfirst(str_replace('_', ' ', $method['type'])); ?></span>
                            </td>
                            <td>
                                <strong><?php echo number_format($stats['count']); ?></strong>
                            </td>
                            <td>
                                <strong><?php echo formatPrice($stats['total'] ?? 0); ?></strong>
                            </td>
                            <td>
                                <?php if ($method['is_active']): ?>
                                    <span class="badge badge-success">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($method['test_mode']): ?>
                                    <span class="badge badge-warning">Test</span>
                                <?php else: ?>
                                    <span class="badge badge-success">Live</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-dropdown">
                                    <button class="btn btn-sm btn-outline dropdown-toggle" data-dropdown="action-<?php echo $method['id']; ?>">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                    <div class="dropdown-menu" id="action-<?php echo $method['id']; ?>">
                                        <a href="?action=edit&id=<?php echo $method['id']; ?>" class="dropdown-item">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <a href="transactions.php?method=<?php echo $method['id']; ?>" class="dropdown-item">
                                            <i class="fas fa-list"></i> View Transactions
                                        </a>
                                        <div class="dropdown-divider"></div>
                                        <a href="#" class="dropdown-item toggle-status" data-id="<?php echo $method['id']; ?>" data-status="<?php echo $method['is_active']; ?>">
                                            <i class="fas fa-<?php echo $method['is_active'] ? 'toggle-on' : 'toggle-off'; ?>"></i> 
                                            <?php echo $method['is_active'] ? 'Disable' : 'Enable'; ?>
                                        </a>
                                        <a href="#" class="dropdown-item toggle-mode" data-id="<?php echo $method['id']; ?>" data-mode="<?php echo $method['test_mode']; ?>">
                                            <i class="fas fa-<?php echo $method['test_mode'] ? 'flask' : 'globe'; ?>"></i> 
                                            Switch to <?php echo $method['test_mode'] ? 'Live' : 'Test'; ?>
                                        </a>
                                        <div class="dropdown-divider"></div>
                                        <a href="?action=delete&id=<?php echo $method['id']; ?>" class="dropdown-item text-danger" onclick="return confirm('Are you sure?')">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <?php elseif ($action === 'add' || $action === 'edit'): ?>
        <!-- Payment Method Form -->
        <div class="admin-card">
            <form method="POST" class="admin-form">
                <input type="hidden" name="id" value="<?php echo $edit_method['id'] ?? ''; ?>">
                
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Name <span class="required">*</span></label>
                        <input type="text" name="name" class="form-control" value="<?php echo $edit_method['name'] ?? ''; ?>" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label>Code <span class="required">*</span></label>
                        <input type="text" name="code" class="form-control" value="<?php echo $edit_method['code'] ?? ''; ?>" required placeholder="e.g. stripe, paypal">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label>Type <span class="required">*</span></label>
                        <select name="type" class="form-control" id="payment-type" required>
                            <option value="card" <?php echo ($edit_method['type'] ?? '') === 'card' ? 'selected' : ''; ?>>Credit Card (Stripe)</option>
                            <option value="paypal" <?php echo ($edit_method['type'] ?? '') === 'paypal' ? 'selected' : ''; ?>>PayPal</option>
                            <option value="bank_transfer" <?php echo ($edit_method['type'] ?? '') === 'bank_transfer' ? 'selected' : ''; ?>>Bank Transfer</option>
                            <option value="cash_on_delivery" <?php echo ($edit_method['type'] ?? '') === 'cash_on_delivery' ? 'selected' : ''; ?>>Cash on Delivery</option>
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label>Icon Class <small class="text-muted">(Font Awesome)</small></label>
                        <div class="icon-input-wrapper">
                            <input type="text" name="icon" class="form-control" id="icon-input" value="<?php echo $edit_method['icon'] ?? 'fa-credit-card'; ?>" placeholder="e.g. fa-credit-card">
                            <div class="icon-preview" id="icon-preview">
                                <i class="fas <?php echo $edit_method['icon'] ?? 'fa-credit-card'; ?>"></i>
                            </div>
                        </div>
                        <small class="form-text">Preview updates as you type</small>
                    </div>
                    <div class="form-group col-md-4">
                        <label>Display Order</label>
                        <input type="number" name="display_order" class="form-control" value="<?php echo $edit_method['display_order'] ?? 0; ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="2"><?php echo $edit_method['description'] ?? ''; ?></textarea>
                </div>
                
                <!-- Stripe Configuration -->
                <div id="stripe-config" class="config-section" style="display: <?php echo ($edit_method['type'] ?? '') === 'card' ? 'block' : 'none'; ?>">
                    <h4><i class="fab fa-stripe"></i> Stripe Configuration</h4>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label>Publishable Key</label>
                            <input type="text" name="publishable_key" class="form-control" value="<?php echo $edit_method['config']['publishable_key'] ?? ''; ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label>Secret Key</label>
                            <input type="password" name="secret_key" class="form-control" value="<?php echo $edit_method['config']['secret_key'] ?? ''; ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label>Webhook Secret</label>
                            <input type="password" name="webhook_secret" class="form-control" value="<?php echo $edit_method['config']['webhook_secret'] ?? ''; ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Webhook URL <small class="text-muted">(Copy this to your Stripe Dashboard)</small></label>
                        <div class="input-group">
                            <input type="text" class="form-control" value="<?php echo SITE_URL; ?>/payment/stripe-webhook.php" readonly id="webhook-url">
                            <button type="button" class="btn btn-outline" onclick="copyWebhookUrl()">
                                <i class="fas fa-copy"></i> Copy
                            </button>
                        </div>
                        <small class="form-text">Paste this URL in your Stripe Dashboard → Developers → Webhooks</small>
                    </div>
                </div>
                
                <!-- PayPal Configuration -->
                <div id="paypal-config" class="config-section" style="display: <?php echo ($edit_method['type'] ?? '') === 'paypal' ? 'block' : 'none'; ?>">
                    <h4><i class="fab fa-paypal"></i> PayPal Configuration</h4>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Client ID</label>
                            <input type="text" name="client_id" class="form-control" value="<?php echo $edit_method['config']['client_id'] ?? ''; ?>">
                        </div>
                        <div class="form-group col-md-6">
                            <label>Client Secret</label>
                            <input type="password" name="client_secret" class="form-control" value="<?php echo $edit_method['config']['client_secret'] ?? ''; ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="sandbox_mode" <?php echo ($edit_method['config']['sandbox_mode'] ?? false) ? 'checked' : ''; ?>>
                            Sandbox Mode
                        </label>
                    </div>
                </div>
                
                <!-- Bank Transfer Configuration -->
                <div id="bank-config" class="config-section" style="display: <?php echo ($edit_method['type'] ?? '') === 'bank_transfer' ? 'block' : 'none'; ?>">
                    <h4><i class="fas fa-university"></i> Bank Details</h4>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Account Name</label>
                            <input type="text" name="account_name" class="form-control" value="<?php echo $edit_method['config']['account_name'] ?? ''; ?>">
                        </div>
                        <div class="form-group col-md-6">
                            <label>Account Number</label>
                            <input type="text" name="account_number" class="form-control" value="<?php echo $edit_method['config']['account_number'] ?? ''; ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Bank Name</label>
                            <input type="text" name="bank_name" class="form-control" value="<?php echo $edit_method['config']['bank_name'] ?? ''; ?>">
                        </div>
                        <div class="form-group col-md-6">
                            <label>Routing Number</label>
                            <input type="text" name="routing_number" class="form-control" value="<?php echo $edit_method['config']['routing_number'] ?? ''; ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Payment Instructions</label>
                        <textarea name="instructions" class="form-control" rows="3"><?php echo $edit_method['config']['instructions'] ?? ''; ?></textarea>
                    </div>
                </div>
                
                <!-- Cash on Delivery Configuration -->
                <div id="cod-config" class="config-section" style="display: <?php echo ($edit_method['type'] ?? '') === 'cash_on_delivery' ? 'block' : 'none'; ?>">
                    <h4><i class="fas fa-money-bill-wave"></i> COD Settings</h4>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Extra Fee</label>
                            <input type="number" name="extra_fee" class="form-control" step="0.01" value="<?php echo $edit_method['config']['extra_fee'] ?? 0; ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Instructions</label>
                        <textarea name="instructions" class="form-control" rows="3"><?php echo $edit_method['config']['instructions'] ?? ''; ?></textarea>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label class="checkbox-label">
                            <input type="checkbox" name="is_active" <?php echo ($edit_method['is_active'] ?? 1) ? 'checked' : ''; ?>>
                            Active
                        </label>
                    </div>
                    <div class="form-group col-md-4">
                        <label class="checkbox-label">
                            <input type="checkbox" name="test_mode" <?php echo ($edit_method['test_mode'] ?? 1) ? 'checked' : ''; ?>>
                            Test Mode
                        </label>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="save_payment_method" class="btn btn-primary btn-lg">
                        <i class="fas fa-save"></i> Save Payment Method
                    </button>
                    <a href="payment-methods.php" class="btn btn-outline btn-lg">Cancel</a>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
.payment-method-info {
    display: flex;
    align-items: center;
    gap: 12px;
}
.payment-icon {
    width: 40px;
    height: 40px;
    background: var(--color-gold);
    color: var(--color-black);
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
}
.config-section {
    background: var(--color-gray-lightest);
    padding: 20px;
    border-radius: 8px;
    margin: 20px 0;
}
.config-section h4 {
    margin-bottom: 15px;
    color: var(--color-black);
}
.checkbox-label {
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
}
.checkbox-label input[type="checkbox"] {
    width: 18px;
    height: 18px;
}

/* Action Dropdown Styles */
.action-dropdown {
    position: relative;
    display: inline-block;
}

.dropdown-menu {
    display: none;
    position: absolute;
    right: 0;
    top: 100%;
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    min-width: 180px;
    z-index: 1000;
    padding: 8px 0;
}

.dropdown-menu.show {
    display: block;
}

.dropdown-item {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 16px;
    color: #374151;
    text-decoration: none;
    font-size: 14px;
    transition: background 0.2s;
}

.dropdown-item:hover {
    background: #f3f4f6;
}

.dropdown-item.text-danger {
    color: #dc2626;
}

.dropdown-divider {
    height: 1px;
    background: #e5e7eb;
    margin: 8px 0;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Payment Type Toggle
    var paymentType = document.getElementById('payment-type');
    if (paymentType) {
        paymentType.addEventListener('change', function() {
            document.querySelectorAll('.config-section').forEach(section => {
                section.style.display = 'none';
            });
            var type = this.value;
            if (type === 'card') {
                document.getElementById('stripe-config').style.display = 'block';
            } else if (type === 'paypal') {
                document.getElementById('paypal-config').style.display = 'block';
            } else if (type === 'bank_transfer') {
                document.getElementById('bank-config').style.display = 'block';
            } else if (type === 'cash_on_delivery') {
                document.getElementById('cod-config').style.display = 'block';
            }
        });
    }

    // Icon Preview
    var iconInput = document.getElementById('icon-input');
    if (iconInput) {
        iconInput.addEventListener('input', function() {
            var iconClass = this.value.trim();
            var preview = document.querySelector('#icon-preview i');
            if (preview) {
                preview.className = 'fas ' + iconClass;
            }
        });
    }

    // Quick Status Toggle
    document.querySelectorAll('.toggle-status').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            var id = this.dataset.id;
            fetch('?action=toggle&id=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + data.error);
                    }
                })
                .catch(error => {
                    alert('Error: ' + error.message);
                });
        });
    });

    // Quick Mode Toggle
    document.querySelectorAll('.toggle-mode').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            var id = this.dataset.id;
            fetch('?action=toggle_mode&id=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + data.error);
                    }
                })
                .catch(error => {
                    alert('Error: ' + error.message);
                });
        });
    });

    // Dropdown Toggle
    document.querySelectorAll('.dropdown-toggle').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            var dropdownId = this.dataset.dropdown;
            var dropdown = document.getElementById(dropdownId);
            document.querySelectorAll('.dropdown-menu').forEach(menu => {
                if (menu.id !== dropdownId) {
                    menu.classList.remove('show');
                }
            });
            if (dropdown) {
                dropdown.classList.toggle('show');
            }
        });
    });

    // Close dropdowns when clicking outside
    document.addEventListener('click', function() {
        document.querySelectorAll('.dropdown-menu').forEach(menu => {
            menu.classList.remove('show');
        });
    });
});

// Copy Webhook URL
function copyWebhookUrl() {
    var urlInput = document.getElementById('webhook-url');
    if (urlInput) {
        urlInput.select();
        document.execCommand('copy');
        var btn = document.querySelector('button[onclick="copyWebhookUrl()"]');
        if (btn) {
            var originalHTML = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check"></i> Copied';
            setTimeout(function() {
                btn.innerHTML = originalHTML;
            }, 2000);
        }
    }
}
</script>

<?php include 'includes/footer.php'; ?>
