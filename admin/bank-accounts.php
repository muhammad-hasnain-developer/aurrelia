<?php
/**
 * LUXEHOME - Admin Bank Accounts Management
 * CRUD for bank transfer payment methods
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/bank-accounts.php';
    redirect('../login.php');
}

$pageTitle = 'Bank Accounts';
$currentPage = 'bank-accounts';

// Ensure bank_accounts table exists
$db->query("CREATE TABLE IF NOT EXISTS bank_accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bank_name VARCHAR(100) NOT NULL,
    account_title VARCHAR(100) NOT NULL,
    account_number VARCHAR(50) NOT NULL,
    iban VARCHAR(50) NULL,
    branch_code VARCHAR(20) NULL,
    branch_name VARCHAR(100) NULL,
    account_type ENUM('current', 'savings', 'digital', 'commercial') DEFAULT 'current',
    bank_logo VARCHAR(255) NULL,
    instructions TEXT NULL,
    is_active TINYINT(1) DEFAULT 1,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");
$db->execute();

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $bankName = sanitize($_POST['bank_name'] ?? '');
    $accountTitle = sanitize($_POST['account_title'] ?? '');
    $accountNumber = sanitize($_POST['account_number'] ?? '');
    $iban = sanitize($_POST['iban'] ?? '');
    $branchCode = sanitize($_POST['branch_code'] ?? '');
    $branchName = sanitize($_POST['branch_name'] ?? '');
    $accountType = sanitize($_POST['account_type'] ?? 'current');
    $instructions = sanitize($_POST['instructions'] ?? '');
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $sortOrder = intval($_POST['sort_order'] ?? 0);
    
    // Handle logo upload
    $bankLogo = '';
    if (isset($_FILES['bank_logo']) && $_FILES['bank_logo']['error'] === 0) {
        $uploadDir = '../uploads/bank-logos/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $filename = time() . '_' . basename($_FILES['bank_logo']['name']);
        $targetFile = $uploadDir . $filename;
        if (move_uploaded_file($_FILES['bank_logo']['tmp_name'], $targetFile)) {
            $bankLogo = 'uploads/bank-logos/' . $filename;
        }
    }
    
    if ($id > 0) {
        // Update
        if ($bankLogo) {
            $db->query("UPDATE bank_accounts SET 
                bank_name = :bank_name, account_title = :account_title, 
                account_number = :account_number, iban = :iban,
                branch_code = :branch_code, branch_name = :branch_name,
                account_type = :account_type, bank_logo = :bank_logo,
                instructions = :instructions, is_active = :is_active,
                sort_order = :sort_order WHERE id = :id");
            $db->bind(':bank_logo', $bankLogo);
        } else {
            $db->query("UPDATE bank_accounts SET 
                bank_name = :bank_name, account_title = :account_title, 
                account_number = :account_number, iban = :iban,
                branch_code = :branch_code, branch_name = :branch_name,
                account_type = :account_type,
                instructions = :instructions, is_active = :is_active,
                sort_order = :sort_order WHERE id = :id");
        }
        $db->bind(':id', $id);
        $db->bind(':bank_name', $bankName);
        $db->bind(':account_title', $accountTitle);
        $db->bind(':account_number', $accountNumber);
        $db->bind(':iban', $iban);
        $db->bind(':branch_code', $branchCode);
        $db->bind(':branch_name', $branchName);
        $db->bind(':account_type', $accountType);
        $db->bind(':instructions', $instructions);
        $db->bind(':is_active', $isActive);
        $db->bind(':sort_order', $sortOrder);
        $db->execute();
        
        $_SESSION['success'] = 'Bank account updated successfully';
    } else {
        // Insert
        $db->query("INSERT INTO bank_accounts 
            (bank_name, account_title, account_number, iban, branch_code, branch_name, 
             account_type, bank_logo, instructions, is_active, sort_order)
            VALUES 
            (:bank_name, :account_title, :account_number, :iban, :branch_code, :branch_name,
             :account_type, :bank_logo, :instructions, :is_active, :sort_order)");
        $db->bind(':bank_name', $bankName);
        $db->bind(':account_title', $accountTitle);
        $db->bind(':account_number', $accountNumber);
        $db->bind(':iban', $iban);
        $db->bind(':branch_code', $branchCode);
        $db->bind(':branch_name', $branchName);
        $db->bind(':account_type', $accountType);
        $db->bind(':bank_logo', $bankLogo);
        $db->bind(':instructions', $instructions);
        $db->bind(':is_active', $isActive);
        $db->bind(':sort_order', $sortOrder);
        $db->execute();
        
        $_SESSION['success'] = 'Bank account added successfully';
    }
    
    redirect('bank-accounts.php');
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $db->query("DELETE FROM bank_accounts WHERE id = :id");
    $db->bind(':id', $id);
    $db->execute();
    $_SESSION['success'] = 'Bank account deleted successfully';
    redirect('bank-accounts.php');
}

// Get all bank accounts
$db->query("SELECT * FROM bank_accounts ORDER BY sort_order ASC, id DESC");
$bankAccounts = $db->resultSet();

// Get account for editing
$editAccount = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $db->query("SELECT * FROM bank_accounts WHERE id = :id");
    $db->bind(':id', $id);
    $editAccount = $db->single();
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="admin-main">
    <div class="admin-content">
        <div class="content-header">
            <h1>Bank Accounts Management</h1>
            <p>Manage bank accounts for bank transfer payments</p>
        </div>

        <?php displayFlashMessage(); ?>

        <div class="row">
            <!-- Bank Accounts List -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h3>Bank Accounts (<?php echo count($bankAccounts); ?>)</h3>
                    </div>
                    <div class="card-body">
                        <?php if (count($bankAccounts) > 0): ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Bank</th>
                                        <th>Account Title</th>
                                        <th>Account Number</th>
                                        <th>Type</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bankAccounts as $account): ?>
                                    <tr>
                                        <td>
                                            <?php if ($account['bank_logo']): ?>
                                            <img src="../<?php echo $account['bank_logo']; ?>" alt="" style="width: 40px; height: 40px; object-fit: contain; margin-right: 10px;">
                                            <?php endif; ?>
                                            <?php echo $account['bank_name']; ?>
                                        </td>
                                        <td><?php echo $account['account_title']; ?></td>
                                        <td><?php echo $account['account_number']; ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo $account['account_type'] === 'digital' ? 'info' : ($account['account_type'] === 'commercial' ? 'primary' : 'secondary'); ?>">
                                                <?php echo ucfirst($account['account_type']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?php echo $account['is_active'] ? 'success' : 'danger'; ?>">
                                                <?php echo $account['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="?edit=<?php echo $account['id']; ?>" class="btn btn-sm btn-primary">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="?delete=<?php echo $account['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-info">No bank accounts added yet.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Add/Edit Form -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h3><?php echo $editAccount ? 'Edit Account' : 'Add New Account'; ?></h3>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <?php if ($editAccount): ?>
                            <input type="hidden" name="id" value="<?php echo $editAccount['id']; ?>">
                            <?php endif; ?>

                            <div class="form-group">
                                <label>Bank Name *</label>
                                <input type="text" name="bank_name" class="form-control" required
                                    value="<?php echo $editAccount['bank_name'] ?? ''; ?>"
                                    placeholder="e.g. HBL, UBL, Allied Bank">
                            </div>

                            <div class="form-group">
                                <label>Account Title *</label>
                                <input type="text" name="account_title" class="form-control" required
                                    value="<?php echo $editAccount['account_title'] ?? ''; ?>"
                                    placeholder="Account holder name">
                            </div>

                            <div class="form-group">
                                <label>Account Number *</label>
                                <input type="text" name="account_number" class="form-control" required
                                    value="<?php echo $editAccount['account_number'] ?? ''; ?>"
                                    placeholder="Account number">
                            </div>

                            <div class="form-group">
                                <label>IBAN</label>
                                <input type="text" name="iban" class="form-control"
                                    value="<?php echo $editAccount['iban'] ?? ''; ?>"
                                    placeholder="PK00ABCD0000000000000000">
                            </div>

                            <div class="form-group">
                                <label>Branch Code</label>
                                <input type="text" name="branch_code" class="form-control"
                                    value="<?php echo $editAccount['branch_code'] ?? ''; ?>">
                            </div>

                            <div class="form-group">
                                <label>Branch Name</label>
                                <input type="text" name="branch_name" class="form-control"
                                    value="<?php echo $editAccount['branch_name'] ?? ''; ?>">
                            </div>

                            <div class="form-group">
                                <label>Account Type</label>
                                <select name="account_type" class="form-control">
                                    <option value="current" <?php echo ($editAccount['account_type'] ?? '') === 'current' ? 'selected' : ''; ?>>Current</option>
                                    <option value="savings" <?php echo ($editAccount['account_type'] ?? '') === 'savings' ? 'selected' : ''; ?>>Savings</option>
                                    <option value="digital" <?php echo ($editAccount['account_type'] ?? '') === 'digital' ? 'selected' : ''; ?>>Digital Bank</option>
                                    <option value="commercial" <?php echo ($editAccount['account_type'] ?? '') === 'commercial' ? 'selected' : ''; ?>>Commercial Bank</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Bank Logo</label>
                                <input type="file" name="bank_logo" class="form-control" accept="image/*">
                                <?php if ($editAccount && $editAccount['bank_logo']): ?>
                                <small>Current: <img src="../<?php echo $editAccount['bank_logo']; ?>" style="width: 30px;"></small>
                                <?php endif; ?>
                            </div>

                            <div class="form-group">
                                <label>Payment Instructions</label>
                                <textarea name="instructions" class="form-control" rows="3"
                                    placeholder="Instructions for customers"><?php echo $editAccount['instructions'] ?? ''; ?></textarea>
                            </div>

                            <div class="form-group">
                                <label>Sort Order</label>
                                <input type="number" name="sort_order" class="form-control"
                                    value="<?php echo $editAccount['sort_order'] ?? 0; ?>">
                            </div>

                            <div class="form-group">
                                <label class="d-block">
                                    <input type="checkbox" name="is_active" value="1" 
                                        <?php echo !isset($editAccount) || ($editAccount['is_active'] ?? 1) ? 'checked' : ''; ?>>
                                    Active
                                </label>
                            </div>

                            <button type="submit" class="btn btn-primary btn-block">
                                <?php echo $editAccount ? 'Update Account' : 'Add Account'; ?>
                            </button>

                            <?php if ($editAccount): ?>
                            <a href="bank-accounts.php" class="btn btn-secondary btn-block mt-2">Cancel</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
