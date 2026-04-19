<?php
/**
 * LUXEHOME - User Account Page
 */
require_once 'includes/config.php';

// Redirect if not logged in
if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = 'account.php';
    setFlashMessage('error', 'Please login to access your account.');
    redirect('login.php');
}

$pageTitle = 'My Account';
$currentPage = 'account';

$userId = $_SESSION['user_id'];

// Get user details
$db->query("SELECT * FROM users WHERE id = :id");
$db->bind(':id', $userId);
$user = $db->single();

// Get user addresses
$db->query("SELECT * FROM addresses WHERE user_id = :user_id ORDER BY is_default DESC");
$db->bind(':user_id', $userId);
$addresses = $db->resultSet();

// Get user orders
$db->query("SELECT * FROM orders WHERE user_id = :user_id ORDER BY created_at DESC");
$db->bind(':user_id', $userId);
$orders = $db->resultSet();

// Get wishlist items
$db->query("SELECT p.*, c.name as category_name FROM wishlist w 
            JOIN products p ON w.product_id = p.id 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE w.user_id = :user_id");
$db->bind(':user_id', $userId);
$wishlistItems = $db->resultSet();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $firstName = sanitize($_POST['first_name']);
        $lastName = sanitize($_POST['last_name']);
        $phone = sanitize($_POST['phone']);
        
        $db->query("UPDATE users SET first_name = :first_name, last_name = :last_name, phone = :phone WHERE id = :id");
        $db->bind(':first_name', $firstName);
        $db->bind(':last_name', $lastName);
        $db->bind(':phone', $phone);
        $db->bind(':id', $userId);
        
        if ($db->execute()) {
            $_SESSION['user_first_name'] = $firstName;
            $_SESSION['user_last_name'] = $lastName;
            setFlashMessage('success', 'Profile updated successfully!');
        } else {
            setFlashMessage('error', 'Failed to update profile.');
        }
        redirect('account.php');
    }
    
    if (isset($_POST['change_password'])) {
        $currentPassword = $_POST['current_password'];
        $newPassword = $_POST['new_password'];
        $confirmPassword = $_POST['confirm_password'];
        
        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            setFlashMessage('error', 'Please fill in all password fields.');
        } elseif ($newPassword !== $confirmPassword) {
            setFlashMessage('error', 'New passwords do not match.');
        } elseif (strlen($newPassword) < 6) {
            setFlashMessage('error', 'Password must be at least 6 characters.');
        } elseif (!password_verify($currentPassword, $user['password'])) {
            setFlashMessage('error', 'Current password is incorrect.');
        } else {
            $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
            $db->query("UPDATE users SET password = :password WHERE id = :id");
            $db->bind(':password', $hashedPassword);
            $db->bind(':id', $userId);
            
            if ($db->execute()) {
                setFlashMessage('success', 'Password changed successfully!');
            } else {
                setFlashMessage('error', 'Failed to change password.');
            }
        }
        redirect('account.php?tab=security');
    }
    
    if (isset($_POST['add_address'])) {
        $addressData = [
            ':user_id' => $userId,
            ':first_name' => sanitize($_POST['address_first_name']),
            ':last_name' => sanitize($_POST['address_last_name']),
            ':address_line1' => sanitize($_POST['address_line1']),
            ':address_line2' => sanitize($_POST['address_line2']),
            ':city' => sanitize($_POST['city']),
            ':state' => sanitize($_POST['state']),
            ':postal_code' => sanitize($_POST['postal_code']),
            ':country' => sanitize($_POST['country']),
            ':phone' => sanitize($_POST['address_phone']),
            ':is_default' => isset($_POST['is_default']) ? 1 : 0
        ];
        
        if ($addressData[':is_default']) {
            $db->query("UPDATE addresses SET is_default = 0 WHERE user_id = :user_id");
            $db->bind(':user_id', $userId);
            $db->execute();
        }
        
        $db->query("INSERT INTO addresses (user_id, type, first_name, last_name, address_line1, address_line2, city, state, postal_code, country, phone, is_default) 
                    VALUES (:user_id, 'shipping', :first_name, :last_name, :address_line1, :address_line2, :city, :state, :postal_code, :country, :phone, :is_default)");
        foreach ($addressData as $key => $value) {
            $db->bind($key, $value);
        }
        
        if ($db->execute()) {
            setFlashMessage('success', 'Address added successfully!');
        } else {
            setFlashMessage('error', 'Failed to add address.');
        }
        redirect('account.php?tab=addresses');
    }
}

$activeTab = isset($_GET['tab']) ? sanitize($_GET['tab']) : 'dashboard';

include 'includes/header.php';
?>

<!-- Breadcrumb -->
<section class="breadcrumb-section">
    <div class="container">
        <div class="breadcrumb">
            <a href="index.php">Home</a>
            <span class="breadcrumb-separator"><i class="fas fa-chevron-right"></i></span>
            <span class="breadcrumb-current">My Account</span>
        </div>
        <h1 class="page-title">My Account</h1>
    </div>
</section>

<!-- Account Section -->
<section class="section">
    <div class="container">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-3">
                <div class="account-sidebar">
                    <div class="account-user">
                        <div class="user-avatar">
                            <i class="fas fa-user"></i>
                        </div>
                        <h4><?php echo $user['first_name'] . ' ' . $user['last_name']; ?></h4>
                        <p><?php echo $user['email']; ?></p>
                    </div>
                    
                    <nav class="account-nav">
                        <a href="account.php" class="<?php echo $activeTab === 'dashboard' ? 'active' : ''; ?>">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                        <a href="account.php?tab=orders" class="<?php echo $activeTab === 'orders' ? 'active' : ''; ?>">
                            <i class="fas fa-shopping-bag"></i> Orders
                        </a>
                        <a href="wishlist.php">
                            <i class="fas fa-heart"></i> Wishlist
                        </a>
                        <a href="account.php?tab=addresses" class="<?php echo $activeTab === 'addresses' ? 'active' : ''; ?>">
                            <i class="fas fa-map-marker-alt"></i> Addresses
                        </a>
                        <a href="account.php?tab=profile" class="<?php echo $activeTab === 'profile' ? 'active' : ''; ?>">
                            <i class="fas fa-user"></i> Profile
                        </a>
                        <a href="account.php?tab=security" class="<?php echo $activeTab === 'security' ? 'active' : ''; ?>">
                            <i class="fas fa-lock"></i> Security
                        </a>
                        <a href="logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </nav>
                </div>
            </div>
            
            <!-- Content -->
            <div class="col-lg-9">
                <div class="account-content">
                    <?php if ($activeTab === 'dashboard'): ?>
                    <!-- Dashboard -->
                    <h2>Dashboard</h2>
                    <div class="dashboard-stats">
                        <div class="stat-card">
                            <i class="fas fa-shopping-bag"></i>
                            <div class="stat-info">
                                <span class="stat-number"><?php echo count($orders); ?></span>
                                <span class="stat-label">Total Orders</span>
                            </div>
                        </div>
                        <div class="stat-card">
                            <i class="fas fa-heart"></i>
                            <div class="stat-info">
                                <span class="stat-number"><?php echo count($wishlistItems); ?></span>
                                <span class="stat-label">Wishlist Items</span>
                            </div>
                        </div>
                        <div class="stat-card">
                            <i class="fas fa-map-marker-alt"></i>
                            <div class="stat-info">
                                <span class="stat-number"><?php echo count($addresses); ?></span>
                                <span class="stat-label">Saved Addresses</span>
                            </div>
                        </div>
                    </div>
                    
                    <h3>Recent Orders</h3>
                    <?php if (count($orders) > 0): ?>
                    <div class="orders-table-wrapper">
                        <table class="orders-table">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Total</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($orders, 0, 5) as $order): ?>
                                <tr>
                                    <td><?php echo $order['order_number']; ?></td>
                                    <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $order['status']; ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo formatPrice($order['total_amount']); ?></td>
                                    <td>
                                        <a href="order-details.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline">View</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <p class="no-data">No orders yet. <a href="shop.php">Start shopping</a></p>
                    <?php endif; ?>
                    
                    <?php elseif ($activeTab === 'orders'): ?>
                    <!-- Orders -->
                    <h2>My Orders</h2>
                    <?php if (count($orders) > 0): ?>
                    <div class="orders-table-wrapper">
                        <table class="orders-table">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Total</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td><?php echo $order['order_number']; ?></td>
                                    <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $order['status']; ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo formatPrice($order['total_amount']); ?></td>
                                    <td>
                                        <a href="order-details.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline">View</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <p class="no-data">No orders yet. <a href="shop.php">Start shopping</a></p>
                    <?php endif; ?>
                    
                    <?php elseif ($activeTab === 'addresses'): ?>
                    <!-- Addresses -->
                    <h2>My Addresses</h2>
                    <div class="addresses-grid">
                        <?php foreach ($addresses as $address): ?>
                        <div class="address-card">
                            <?php if ($address['is_default']): ?>
                            <span class="default-badge">Default</span>
                            <?php endif; ?>
                            <h4><?php echo $address['first_name'] . ' ' . $address['last_name']; ?></h4>
                            <p><?php echo $address['address_line1']; ?></p>
                            <?php if ($address['address_line2']): ?>
                            <p><?php echo $address['address_line2']; ?></p>
                            <?php endif; ?>
                            <p><?php echo $address['city'] . ', ' . $address['state'] . ' ' . $address['postal_code']; ?></p>
                            <p><?php echo $address['country']; ?></p>
                            <p><?php echo $address['phone']; ?></p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <h3>Add New Address</h3>
                    <form method="POST" class="address-form">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>First Name *</label>
                                    <input type="text" name="address_first_name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Last Name *</label>
                                    <input type="text" name="address_last_name" required>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Address Line 1 *</label>
                            <input type="text" name="address_line1" required>
                        </div>
                        <div class="form-group">
                            <label>Address Line 2</label>
                            <input type="text" name="address_line2">
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>City *</label>
                                    <input type="text" name="city" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>State</label>
                                    <input type="text" name="state">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Postal Code *</label>
                                    <input type="text" name="postal_code" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Country *</label>
                                    <select name="country" required>
                                        <option value="USA">United States</option>
                                        <option value="CAN">Canada</option>
                                        <option value="UK">United Kingdom</option>
                                        <option value="AUS">Australia</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Phone *</label>
                            <input type="tel" name="address_phone" required>
                        </div>
                        <div class="form-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="is_default">
                                <span>Set as default address</span>
                            </label>
                        </div>
                        <button type="submit" name="add_address" class="btn btn-primary">Add Address</button>
                    </form>
                    
                    <?php elseif ($activeTab === 'profile'): ?>
                    <!-- Profile -->
                    <h2>Edit Profile</h2>
                    <form method="POST" class="profile-form">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>First Name *</label>
                                    <input type="text" name="first_name" value="<?php echo $user['first_name']; ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Last Name *</label>
                                    <input type="text" name="last_name" value="<?php echo $user['last_name']; ?>" required>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Email Address</label>
                            <input type="email" value="<?php echo $user['email']; ?>" disabled>
                            <small>Email cannot be changed</small>
                        </div>
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="tel" name="phone" value="<?php echo $user['phone']; ?>">
                        </div>
                        <button type="submit" name="update_profile" class="btn btn-primary">Save Changes</button>
                    </form>
                    
                    <?php elseif ($activeTab === 'security'): ?>
                    <!-- Security -->
                    <h2>Change Password</h2>
                    <form method="POST" class="password-form">
                        <div class="form-group">
                            <label>Current Password *</label>
                            <input type="password" name="current_password" required>
                        </div>
                        <div class="form-group">
                            <label>New Password *</label>
                            <input type="password" name="new_password" required minlength="6">
                        </div>
                        <div class="form-group">
                            <label>Confirm New Password *</label>
                            <input type="password" name="confirm_password" required>
                        </div>
                        <button type="submit" name="change_password" class="btn btn-primary">Change Password</button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
.account-sidebar {
    background: var(--color-off-white);
    padding: 30px;
}

.account-user {
    text-align: center;
    padding-bottom: 25px;
    margin-bottom: 25px;
    border-bottom: 1px solid var(--color-gray-lighter);
}

.user-avatar {
    width: 80px;
    height: 80px;
    background: var(--color-gold);
    color: var(--color-white);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 32px;
    margin: 0 auto 15px;
}

.account-user h4 {
    font-size: 16px;
    margin-bottom: 5px;
}

.account-user p {
    font-size: 13px;
    color: var(--color-gray);
    margin: 0;
}

.account-nav {
    display: flex;
    flex-direction: column;
}

.account-nav a {
    padding: 12px 0;
    font-size: 14px;
    color: var(--color-charcoal);
    display: flex;
    align-items: center;
    gap: 12px;
    border-bottom: 1px solid var(--color-gray-lighter);
}

.account-nav a:last-child {
    border-bottom: none;
}

.account-nav a:hover,
.account-nav a.active {
    color: var(--color-gold);
}

.account-nav a i {
    width: 20px;
    text-align: center;
}

.account-content {
    background: var(--color-white);
    border: 1px solid var(--color-gray-lighter);
    padding: 40px;
}

.account-content h2 {
    font-size: 1.5rem;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 1px solid var(--color-gray-lighter);
}

.account-content h3 {
    font-size: 1.25rem;
    margin: 30px 0 20px;
}

.dashboard-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 40px;
}

.stat-card {
    background: var(--color-off-white);
    padding: 25px;
    display: flex;
    align-items: center;
    gap: 15px;
}

.stat-card i {
    font-size: 28px;
    color: var(--color-gold);
}

.stat-info {
    display: flex;
    flex-direction: column;
}

.stat-number {
    font-size: 24px;
    font-weight: 600;
}

.stat-label {
    font-size: 12px;
    color: var(--color-gray);
    text-transform: uppercase;
    letter-spacing: 1px;
}

.orders-table-wrapper {
    overflow-x: auto;
}

.orders-table {
    width: 100%;
}

.orders-table th,
.orders-table td {
    padding: 15px;
    text-align: left;
    border-bottom: 1px solid var(--color-gray-lighter);
}

.orders-table th {
    font-size: 12px;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.status-badge {
    padding: 5px 12px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.status-pending {
    background: #fff3cd;
    color: #856404;
}

.status-processing {
    background: #cce5ff;
    color: #004085;
}

.status-shipped {
    background: #d1ecf1;
    color: #0c5460;
}

.status-delivered {
    background: #d4edda;
    color: #155724;
}

.status-cancelled {
    background: #f8d7da;
    color: #721c24;
}

.no-data {
    color: var(--color-gray);
    padding: 40px 0;
}

.no-data a {
    color: var(--color-gold);
}

.addresses-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin-bottom: 40px;
}

.address-card {
    background: var(--color-off-white);
    padding: 25px;
    position: relative;
}

.default-badge {
    position: absolute;
    top: 15px;
    right: 15px;
    background: var(--color-gold);
    color: var(--color-white);
    padding: 4px 10px;
    font-size: 10px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.address-card h4 {
    font-size: 14px;
    margin-bottom: 10px;
}

.address-card p {
    font-size: 13px;
    color: var(--color-gray);
    margin-bottom: 3px;
}

.account-content .form-group {
    margin-bottom: 20px;
}

.account-content label {
    display: block;
    font-size: 13px;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 8px;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
}

.checkbox-label input {
    width: auto;
}

.checkbox-label span {
    font-size: 13px;
    text-transform: none;
    letter-spacing: normal;
    font-weight: 400;
}

@media (max-width: 992px) {
    .dashboard-stats {
        grid-template-columns: 1fr;
    }
    
    .addresses-grid {
        grid-template-columns: 1fr;
    }
    
    .account-sidebar {
        margin-bottom: 30px;
    }
}
</style>

<?php include 'includes/footer.php'; ?>
