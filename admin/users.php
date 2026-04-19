<?php
/**
 * LUXEHOME - Admin Users Management (CRUD)
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/users.php';
    redirect('../login.php');
}

$pageTitle = 'Users Management';

// Handle Delete Action
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $userId = (int)$_GET['id'];
    
    // Don't allow deleting yourself
    if ($userId === (int)$_SESSION['user_id']) {
        setError('You cannot delete your own account!');
    } else {
        try {
            $db->query("DELETE FROM users WHERE id = ? AND role != 'admin'");
            $db->bind(1, $userId);
            $db->execute();
            
            if ($db->rowCount() > 0) {
                setSuccess('User deleted successfully!');
            } else {
                setError('Cannot delete admin users or user not found!');
            }
        } catch (Exception $e) {
            setError('Error deleting user: ' . $e->getMessage());
        }
    }
    
    redirect('users.php');
    exit;
}

// Handle Add/Edit User
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
    
    $firstName = sanitize($_POST['first_name'] ?? '');
    $lastName = sanitize($_POST['last_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $role = sanitize($_POST['role'] ?? 'customer');
    $status = sanitize($_POST['status'] ?? 'active');
    $password = $_POST['password'] ?? '';
    
    // Validation
    $errors = [];
    if (empty($firstName)) $errors[] = 'First name is required';
    if (empty($lastName)) $errors[] = 'Last name is required';
    if (empty($email)) $errors[] = 'Email is required';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format';
    
    // Check email uniqueness
    if ($action === 'add') {
        $db->query("SELECT id FROM users WHERE email = ? LIMIT 1");
        $db->bind(1, $email);
        $db->execute();
        if ($db->single()) {
            $errors[] = 'Email already exists';
        }
        if (empty($password)) $errors[] = 'Password is required for new users';
    } else {
        $db->query("SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1");
        $db->bind(1, $email);
        $db->bind(2, $userId);
        $db->execute();
        if ($db->single()) {
            $errors[] = 'Email already exists';
        }
    }
    
    if (empty($errors)) {
        try {
            if ($action === 'add') {
                // Create new user
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                $db->query("INSERT INTO users (first_name, last_name, email, phone, password, role, status, created_at) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
                $db->bind(1, $firstName);
                $db->bind(2, $lastName);
                $db->bind(3, $email);
                $db->bind(4, $phone);
                $db->bind(5, $hashedPassword);
                $db->bind(6, $role);
                $db->bind(7, $status);
                $db->execute();
                
                setSuccess('User created successfully!');
            } else {
                // Update existing user
                if (!empty($password)) {
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $db->query("UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ?, password = ?, role = ?, status = ? WHERE id = ?");
                    $db->bind(1, $firstName);
                    $db->bind(2, $lastName);
                    $db->bind(3, $email);
                    $db->bind(4, $phone);
                    $db->bind(5, $hashedPassword);
                    $db->bind(6, $role);
                    $db->bind(7, $status);
                    $db->bind(8, $userId);
                } else {
                    $db->query("UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ?, role = ?, status = ? WHERE id = ?");
                    $db->bind(1, $firstName);
                    $db->bind(2, $lastName);
                    $db->bind(3, $email);
                    $db->bind(4, $phone);
                    $db->bind(5, $role);
                    $db->bind(6, $status);
                    $db->bind(7, $userId);
                }
                $db->execute();
                
                setSuccess('User updated successfully!');
            }
            
            redirect('users.php');
            exit;
        } catch (Exception $e) {
            setError('Database error: ' . $e->getMessage());
        }
    } else {
        $errorMsg = implode('<br>', $errors);
        setError($errorMsg);
    }
}

// Get filters
$search = isset($_GET['search']) ? $_GET['search'] : '';
$roleFilter = isset($_GET['role']) ? $_GET['role'] : '';
$statusFilter = isset($_GET['status']) ? $_GET['status'] : '';

// Build query
$query = "SELECT * FROM users WHERE 1=1";
$params = [];
$paramIndex = 1;

if ($search) {
    $query .= " AND (email LIKE ? OR first_name LIKE ? OR last_name LIKE ? OR phone LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $paramIndex += 4;
}

if ($roleFilter) {
    $query .= " AND role = ?";
    $params[] = $roleFilter;
    $paramIndex++;
}

if ($statusFilter) {
    $query .= " AND status = ?";
    $params[] = $statusFilter;
    $paramIndex++;
}

$query .= " ORDER BY created_at DESC";

// Execute query
$db->query($query);
foreach ($params as $i => $param) {
    $db->bind($i + 1, $param);
}
$db->execute();
$users = $db->resultSet();

// Get user counts by role
$db->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
$db->execute();
$roleCounts = $db->resultSet();

// Get user for editing
$editUser = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $db->query("SELECT * FROM users WHERE id = ? LIMIT 1");
    $db->bind(1, (int)$_GET['id']);
    $db->execute();
    $editUser = $db->single();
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
            <h1>Users Management</h1>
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
            <?php if (isset($_GET['action']) && ($_GET['action'] === 'add' || ($_GET['action'] === 'edit' && $editUser))): ?>
            
            <!-- Add/Edit User Form -->
            <div class="content-card">
                <div class="card-header">
                    <h3><?php echo $_GET['action'] === 'add' ? 'Add New User' : 'Edit User'; ?></h3>
                    <a href="users.php" class="btn btn-sm btn-secondary">Cancel</a>
                </div>
                
                <?php if (getError()): ?>
                <div class="alert alert-danger"><?php echo getError(); ?></div>
                <?php endif; ?>
                
                <form method="POST" class="admin-form">
                    <input type="hidden" name="action" value="<?php echo $_GET['action']; ?>">
                    <?php if ($editUser): ?>
                    <input type="hidden" name="user_id" value="<?php echo $editUser['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>First Name *</label>
                            <input type="text" name="first_name" class="form-control" 
                                   value="<?php echo htmlspecialchars($editUser['first_name'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label>Last Name *</label>
                            <input type="text" name="last_name" class="form-control" 
                                   value="<?php echo htmlspecialchars($editUser['last_name'] ?? ''); ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Email *</label>
                            <input type="email" name="email" class="form-control" 
                                   value="<?php echo htmlspecialchars($editUser['email'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label>Phone</label>
                            <input type="tel" name="phone" class="form-control" 
                                   value="<?php echo htmlspecialchars($editUser['phone'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Role</label>
                            <select name="role" class="form-control">
                                <option value="customer" <?php echo ($editUser['role'] ?? '') === 'customer' ? 'selected' : ''; ?>>Customer</option>
                                <option value="admin" <?php echo ($editUser['role'] ?? '') === 'admin' ? 'selected' : ''; ?>>Admin</option>
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label>Status</label>
                            <select name="status" class="form-control">
                                <option value="active" <?php echo ($editUser['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo ($editUser['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                <option value="banned" <?php echo ($editUser['status'] ?? '') === 'banned' ? 'selected' : ''; ?>>Banned</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Password <?php echo $_GET['action'] === 'edit' ? '(Leave empty to keep current)' : '*'; ?></label>
                        <input type="password" name="password" class="form-control" 
                               <?php echo $_GET['action'] === 'add' ? 'required' : ''; ?>>
                    </div>
                    
                    <?php if ($editUser && ($editUser['google_id'] || $editUser['facebook_id'])): ?>
                    <div class="form-group">
                        <label>Social Login</label>
                        <div class="social-info">
                            <?php if ($editUser['google_id']): ?>
                            <span class="badge badge-info"><i class="fab fa-google"></i> Google</span>
                            <?php endif; ?>
                            <?php if ($editUser['facebook_id']): ?>
                            <span class="badge badge-primary"><i class="fab fa-facebook"></i> Facebook</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> <?php echo $_GET['action'] === 'add' ? 'Create User' : 'Update User'; ?>
                        </button>
                        <a href="users.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
            
            <?php else: ?>
            
            <!-- Users List -->
            <div class="content-card">
                <!-- Stats -->
                <div class="stats-row mb-3">
                    <?php foreach ($roleCounts as $role): ?>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-users"></i></div>
                        <div class="stat-info">
                            <h4><?php echo $role['count']; ?></h4>
                            <p><?php echo ucfirst($role['role']); ?>s</p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Filters -->
                <div class="filter-section">
                    <form method="GET" class="filter-form">
                        <input type="text" name="search" placeholder="Search by name, email, phone..." 
                               value="<?php echo htmlspecialchars($search); ?>" class="form-control">
                        <select name="role" class="form-control">
                            <option value="">All Roles</option>
                            <option value="customer" <?php echo $roleFilter === 'customer' ? 'selected' : ''; ?>>Customer</option>
                            <option value="admin" <?php echo $roleFilter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                        </select>
                        <select name="status" class="form-control">
                            <option value="">All Status</option>
                            <option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $statusFilter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            <option value="banned" <?php echo $statusFilter === 'banned' ? 'selected' : ''; ?>>Banned</option>
                        </select>
                        <button type="submit" class="btn btn-primary">Filter</button>
                        <a href="users.php" class="btn btn-secondary">Reset</a>
                        <a href="users.php?action=add" class="btn btn-success"><i class="fas fa-plus"></i> Add User</a>
                    </form>
                </div>
                
                <?php if (getSuccess()): ?>
                <div class="alert alert-success"><?php echo getSuccess(); ?></div>
                <?php endif; ?>
                
                <?php if (getError()): ?>
                <div class="alert alert-danger"><?php echo getError(); ?></div>
                <?php endif; ?>
                
                <!-- Users Table -->
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>User</th>
                                <th>Contact</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Social</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($users)): ?>
                                <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo $user['id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></strong>
                                    </td>
                                    <td>
                                        <small><?php echo htmlspecialchars($user['email']); ?></small><br>
                                        <small><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></small>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo $user['role'] === 'admin' ? 'danger' : 'info'; ?>">
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php 
                                            echo $user['status'] === 'active' ? 'success' : 
                                                 ($user['status'] === 'inactive' ? 'warning' : 'danger'); 
                                        ?>">
                                            <?php echo ucfirst($user['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($user['google_id']): ?>
                                        <i class="fab fa-google text-info" title="Google"></i>
                                        <?php endif; ?>
                                        <?php if ($user['facebook_id']): ?>
                                        <i class="fab fa-facebook text-primary" title="Facebook"></i>
                                        <?php endif; ?>
                                        <?php if (!$user['google_id'] && !$user['facebook_id']): ?>
                                        <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <a href="users.php?action=edit&id=<?php echo $user['id']; ?>" class="btn btn-sm btn-primary" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php if ($user['id'] !== (int)$_SESSION['user_id']): ?>
                                        <a href="users.php?action=delete&id=<?php echo $user['id']; ?>" 
                                           class="btn btn-sm btn-danger" 
                                           onclick="return confirm('Are you sure you want to delete this user?')"
                                           title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center">No users found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.stats-row {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}
.stat-card {
    background: #fff;
    border-radius: 8px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    min-width: 150px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}
.stat-icon {
    width: 50px;
    height: 50px;
    background: var(--color-gold);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 20px;
}
.stat-info h4 {
    margin: 0;
    font-size: 24px;
}
.stat-info p {
    margin: 0;
    color: #666;
}
.filter-section {
    margin-bottom: 20px;
}
.filter-form {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}
.filter-form .form-control {
    flex: 1;
    min-width: 150px;
}
.badge-success { background: #28a745; color: #fff; }
.badge-warning { background: #ffc107; color: #000; }
.badge-danger { background: #dc3545; color: #fff; }
.badge-info { background: #17a2b8; color: #fff; }
.badge-primary { background: #007bff; color: #fff; }
.social-info .badge {
    margin-right: 5px;
}
</style>

<?php include 'includes/footer.php'; ?>
