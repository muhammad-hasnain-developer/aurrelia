<?php
/**
 * LUXEHOME - Admin FAQ Management
 */
require_once '../includes/config.php';

// Check if admin
if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/faq.php';
    redirect('../login.php');
}

$pageTitle = 'FAQ Management';
$currentPage = 'faq';

// Ensure faq table exists
$db->query("CREATE TABLE IF NOT EXISTS faq (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question TEXT NOT NULL,
    answer TEXT NOT NULL,
    category VARCHAR(100) DEFAULT 'General',
    sort_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");
$db->execute();

// Handle Delete
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $db->query("DELETE FROM faq WHERE id = :id");
    $db->bind(':id', $id);
    $db->execute();
    
    $_SESSION['success'] = 'FAQ deleted successfully';
    redirect('faq.php');
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $question = sanitize($_POST['question'] ?? '');
    $answer = $_POST['answer'] ?? '';
    $category = sanitize($_POST['category'] ?? 'General');
    $sortOrder = intval($_POST['sort_order'] ?? 0);
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    
    if ($id > 0) {
        // Update
        $db->query("UPDATE faq SET 
            question = :question, answer = :answer, category = :category,
            sort_order = :sort_order, is_active = :is_active 
            WHERE id = :id");
        $db->bind(':id', $id);
        $db->bind(':question', $question);
        $db->bind(':answer', $answer);
        $db->bind(':category', $category);
        $db->bind(':sort_order', $sortOrder);
        $db->bind(':is_active', $isActive);
        $db->execute();
        
        $_SESSION['success'] = 'FAQ updated successfully';
    } else {
        // Insert
        $db->query("INSERT INTO faq (question, answer, category, sort_order, is_active)
            VALUES (:question, :answer, :category, :sort_order, :is_active)");
        $db->bind(':question', $question);
        $db->bind(':answer', $answer);
        $db->bind(':category', $category);
        $db->bind(':sort_order', $sortOrder);
        $db->bind(':is_active', $isActive);
        $db->execute();
        
        $_SESSION['success'] = 'FAQ created successfully';
    }
    
    redirect('faq.php');
}

// Get all FAQs
$db->query("SELECT * FROM faq ORDER BY sort_order ASC, id DESC");
$faqs = $db->resultSet();

// Get FAQ for editing
$editFaq = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $db->query("SELECT * FROM faq WHERE id = :id");
    $db->bind(':id', $id);
    $editFaq = $db->single();
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="admin-main">
    <div class="admin-content">
        <div class="content-header">
            <h1>FAQ Management</h1>
            <a href="?add=1" class="btn btn-primary"><i class="fas fa-plus"></i> Add FAQ</a>
        </div>

        <?php displayFlashMessage(); ?>

        <?php if (isset($_GET['add']) || $editFaq): ?>
        <!-- Add/Edit Form -->
        <div class="card">
            <div class="card-header">
                <h3><?php echo $editFaq ? 'Edit FAQ' : 'Add New FAQ'; ?></h3>
            </div>
            <div class="card-body">
                <form method="POST">
                    <?php if ($editFaq): ?>
                    <input type="hidden" name="id" value="<?php echo $editFaq['id']; ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label>Question *</label>
                        <input type="text" name="question" class="form-control" required
                            value="<?php echo $editFaq['question'] ?? ''; ?>">
                    </div>

                    <div class="form-group">
                        <label>Answer *</label>
                        <textarea name="answer" class="form-control" rows="6" required><?php echo $editFaq['answer'] ?? ''; ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Category</label>
                        <input type="text" name="category" class="form-control"
                            value="<?php echo $editFaq['category'] ?? 'General'; ?>">
                    </div>

                    <div class="form-group">
                        <label>Sort Order</label>
                        <input type="number" name="sort_order" class="form-control"
                            value="<?php echo $editFaq['sort_order'] ?? 0; ?>">
                        <small>Lower numbers appear first</small>
                    </div>

                    <div class="form-group">
                        <label class="d-block">
                            <input type="checkbox" name="is_active" value="1" 
                                <?php echo !isset($editFaq) || ($editFaq['is_active'] ?? 1) ? 'checked' : ''; ?>>
                            Active
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <?php echo $editFaq ? 'Update FAQ' : 'Create FAQ'; ?>
                    </button>
                    <a href="faq.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
        <?php else: ?>
        <!-- List View -->
        <div class="card">
            <div class="card-header">
                <h3>All FAQs (<?php echo count($faqs); ?>)</h3>
            </div>
            <div class="card-body">
                <?php if (count($faqs) > 0): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Question</th>
                                <th>Category</th>
                                <th>Order</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($faqs as $faq): ?>
                            <tr>
                                <td><?php echo substr($faq['question'], 0, 80) . (strlen($faq['question']) > 80 ? '...' : ''); ?></td>
                                <td><?php echo $faq['category']; ?></td>
                                <td><?php echo $faq['sort_order']; ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $faq['is_active'] ? 'success' : 'danger'; ?>">
                                        <?php echo $faq['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="?edit=<?php echo $faq['id']; ?>" class="btn btn-sm btn-primary">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="?action=delete&id=<?php echo $faq['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="alert alert-info">No FAQs yet. <a href="?add=1">Add your first FAQ</a>.</div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
