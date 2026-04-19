<?php
/**
 * LUXEHOME - Admin Settings
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/settings.php';
    redirect('../login.php');
}

$pageTitle = 'Settings';

// Get current settings
try {
    $db->query("SELECT * FROM settings");
    $settings = $db->resultSet();
    $settingsArray = [];
    foreach ($settings as $setting) {
        $settingsArray[$setting['setting_key']] = $setting['setting_value'];
    }
} catch (Exception $e) {
    // Table doesn't exist - auto-create
    $db->getConnection()->exec("
        CREATE TABLE IF NOT EXISTS settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            setting_key VARCHAR(100) NOT NULL UNIQUE,
            setting_value TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // Insert defaults
    $defaults = [
        'site_name' => 'Aurelia',
        'site_email' => 'info@aurelia.com',
        'site_phone' => '',
        'site_address' => '',
        'currency' => 'Rs',
        'tax_rate' => '0',
        'shipping_flat_rate' => '199',
        'instagram_url' => ''
    ];

    foreach ($defaults as $key => $value) {
        $db->query("INSERT INTO settings (setting_key, setting_value) VALUES (:key, :value)");
        $db->bind(':key', $key);
        $db->bind(':value', $value);
        $db->execute();
    }

    // Reload settings
    $db->query("SELECT * FROM settings");
    $settings = $db->resultSet();
    $settingsArray = [];
    foreach ($settings as $setting) {
        $settingsArray[$setting['setting_key']] = $setting['setting_value'];
    }
}

// Handle General Settings
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'general_settings') {
    try {
        $keys = ['site_name', 'site_email', 'site_phone', 'site_address', 'currency', 'tax_rate', 'shipping_flat_rate', 'instagram_url'];

        foreach ($keys as $key) {
            $value = isset($_POST[$key]) ? trim($_POST[$key]) : '';

            try {
                // Check if setting exists
                $db->query("SELECT id FROM settings WHERE setting_key = :key");
                $db->bind(':key', $key);
                $exists = $db->single();

                if ($exists) {
                    // Update
                    $db->query("UPDATE settings SET setting_value = :value, updated_at = NOW() WHERE setting_key = :key");
                    $db->bind(':value', $value);
                    $db->bind(':key', $key);
                    $db->execute();
                } else {
                    // Insert
                    $db->query("INSERT INTO settings (setting_key, setting_value, created_at, updated_at) VALUES (:key, :value, NOW(), NOW())");
                    $db->bind(':key', $key);
                    $db->bind(':value', $value);
                    $db->execute();
                }
            } catch (Exception $e) {
                // Table might not exist, try to create it
                $db->getConnection()->exec("
                    CREATE TABLE IF NOT EXISTS settings (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        setting_key VARCHAR(100) NOT NULL UNIQUE,
                        setting_value TEXT,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
                ");

                // Try inserting again
                $db->query("INSERT INTO settings (setting_key, setting_value) VALUES (:key, :value)");
                $db->bind(':key', $key);
                $db->bind(':value', $value);
                $db->execute();
            }
        }

        $_SESSION['success'] = 'Settings updated successfully!';
    } catch (Exception $e) {
        $_SESSION['error'] = 'Error: ' . $e->getMessage();
    }
    redirect('settings.php');
}

// Handle Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    // Verify current password
    $db->query("SELECT password FROM users WHERE id = ?");
    $user = $db->single([$_SESSION['user_id']]);
    
    if (!$user || !password_verify($currentPassword, $user['password'])) {
        $_SESSION['error'] = 'Current password is incorrect';
    } elseif (strlen($newPassword) < 6) {
        $_SESSION['error'] = 'New password must be at least 6 characters long';
    } elseif ($newPassword !== $confirmPassword) {
        $_SESSION['error'] = 'New password and confirm password do not match';
    } else {
        // Update password
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $db->query("UPDATE users SET password = ? WHERE id = ?");
        $db->execute([$hashedPassword, $_SESSION['user_id']]);
        $_SESSION['success'] = 'Password changed successfully';
    }
    redirect('settings.php');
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
            <h1>Settings</h1>
            <div class="admin-user">
                <a href="../index.php" class="btn btn-sm btn-primary me-2">
                    <i class="fas fa-home"></i> Back to Website
                </a>
                <span><?php echo $_SESSION['user_first_name']; ?></span>
                <a href="../logout.php" class="btn btn-sm btn-outline">Logout</a>
            </div>
        </header>
        
        <!-- Content -->
        <div class="admin-content">
            <?php displayFlashMessage(); ?>

            <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <div class="content-card">
                <h3>General Settings</h3>
                
                <form method="POST" class="settings-form">
                    <input type="hidden" name="action" value="general_settings">
                    
                    <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div class="form-group">
                            <label>Site Name</label>
                            <input type="text" name="site_name" value="<?php echo htmlspecialchars($settingsArray['site_name'] ?? 'Aurelia'); ?>" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label>Site Email</label>
                            <input type="email" name="site_email" value="<?php echo htmlspecialchars($settingsArray['site_email'] ?? ''); ?>" class="form-control" required>
                        </div>
                    </div>

                    <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div class="form-group">
                            <label>Site Phone</label>
                            <input type="text" name="site_phone" value="<?php echo htmlspecialchars($settingsArray['site_phone'] ?? ''); ?>" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label>Currency</label>
                            <input type="text" name="currency" value="<?php echo htmlspecialchars($settingsArray['currency'] ?? 'Rs'); ?>" class="form-control" required>
                        </div>
                    </div>

                    <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div class="form-group">
                            <label>Tax Rate (%)</label>
                            <input type="number" name="tax_rate" step="0.01" value="<?php echo htmlspecialchars($settingsArray['tax_rate'] ?? '0'); ?>" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label>Shipping Cost</label>
                            <input type="number" name="shipping_flat_rate" step="0.01" value="<?php echo htmlspecialchars($settingsArray['shipping_flat_rate'] ?? '0'); ?>" class="form-control" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Site Address</label>
                        <textarea name="site_address" class="form-control" rows="2" required><?php echo htmlspecialchars($settingsArray['site_address'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Instagram URL</label>
                        <input type="url" name="instagram_url" value="<?php echo htmlspecialchars($settingsArray['instagram_url'] ?? 'https://www.instagram.com/'); ?>" class="form-control" placeholder="https://www.instagram.com/yourusername/">
                        <small class="form-text text-muted">Paste your full Instagram profile URL here</small>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Settings</button>
                    </div>
                </form>
            </div>
            
            <!-- Password Change Card -->
            <div class="content-card" style="margin-top: 30px;">
                <h3><i class="fas fa-lock"></i> Change Password</h3>
                
                <form method="POST" class="password-form" style="max-width: 500px;">
                    <input type="hidden" name="action" value="change_password">
                    
                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" name="current_password" class="form-control" required placeholder="Enter your current password">
                    </div>

                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" class="form-control" required placeholder="Min 6 characters" minlength="6">
                    </div>

                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" required placeholder="Confirm new password" minlength="6">
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-warning"><i class="fas fa-key"></i> Change Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.settings-form {
    max-width: 500px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #333;
}

.form-control {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-family: 'Montserrat', sans-serif;
}

.form-control:focus {
    outline: none;
    border-color: #007bff;
    box-shadow: 0 0 0 3px rgba(0,123,255,.25);
}

.form-actions {
    padding-top: 20px;
    border-top: 1px solid #eee;
}
</style>

<?php include 'includes/footer.php'; ?>
