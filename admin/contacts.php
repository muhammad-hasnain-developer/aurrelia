<?php
/**
 * LUXEHOME - Admin Contact Messages Management
 */
require_once '../includes/config.php';

// Check if user is logged in as admin
if (!isAdmin()) {
    redirect('../login.php');
}

$pageTitle = 'Contact Messages';

// Handle actions
$action = isset($_GET['action']) ? $_GET['action'] : '';
$messageId = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Mark as read
if ($action === 'mark_read' && $messageId) {
    $db->query("UPDATE contact_messages SET is_read = 1, status = 'read' WHERE id = ?");
    $db->execute([$messageId]);
    setSuccess('Message marked as read.');
    redirect('contacts.php');
}

// Mark as replied
if ($action === 'mark_replied' && $messageId) {
    $db->query("UPDATE contact_messages SET status = 'replied', is_read = 1 WHERE id = ?");
    $db->execute([$messageId]);
    setSuccess('Message marked as replied.');
    redirect('contacts.php');
}

// Archive message
if ($action === 'archive' && $messageId) {
    $db->query("UPDATE contact_messages SET status = 'archived' WHERE id = ?");
    $db->execute([$messageId]);
    setSuccess('Message archived.');
    redirect('contacts.php');
}

// Delete message
if ($action === 'delete' && $messageId) {
    $db->query("DELETE FROM contact_messages WHERE id = ?");
    $db->execute([$messageId]);
    setSuccess('Message deleted permanently.');
    redirect('contacts.php');
}

// Handle reply submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_message'])) {
    $replyId = intval($_POST['message_id']);
    $replyText = trim($_POST['reply_text']);
    
    if (empty($replyText)) {
        setError('Reply message cannot be empty.');
    } else {
        $db->query("UPDATE contact_messages SET admin_reply = ?, replied_at = NOW(), status = 'replied', is_read = 1 WHERE id = ?");
        $db->execute([$replyText, $replyId]);
        setSuccess('Reply saved successfully.');
    }
    redirect('contacts.php');
}

// Get filter
$status = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query
$whereClause = [];
$params = [];

if ($status) {
    $whereClause[] = "status = ?";
    $params[] = $status;
}

if ($search) {
    $whereClause[] = "(name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ?)";
    $searchPattern = "%$search%";
    $params[] = $searchPattern;
    $params[] = $searchPattern;
    $params[] = $searchPattern;
    $params[] = $searchPattern;
}

$where = !empty($whereClause) ? 'WHERE ' . implode(' AND ', $whereClause) : '';

// Pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Get total count
$db->query("SELECT COUNT(*) as total FROM contact_messages $where");
if (!empty($params)) {
    $db->execute($params);
} else {
    $db->execute();
}
$totalResult = $db->single();
$totalMessages = $totalResult['total'];
$totalPages = ceil($totalMessages / $perPage);

// Get messages with error handling
try {
    $db->query("SELECT * FROM contact_messages $where ORDER BY created_at DESC LIMIT ? OFFSET ?");
    $queryParams = array_merge($params, [$perPage, $offset]);
    $db->execute($queryParams);
    $messages = $db->resultSet();
} catch (Exception $e) {
    // Table might not exist
    $messages = [];
}

// Get unread count for notification
try {
    $db->query("SELECT COUNT(*) as count FROM contact_messages WHERE is_read = 0");
    $db->execute();
    $unreadCount = $db->single()['count'] ?? 0;
} catch (Exception $e) {
    $unreadCount = 0;
}

// Get message counts by status
try {
    $db->query("SELECT status, COUNT(*) as count FROM contact_messages GROUP BY status");
    $db->execute();
    $statusCounts = $db->resultSet();
} catch (Exception $e) {
    $statusCounts = [];
}
$counts = ['new' => 0, 'read' => 0, 'replied' => 0, 'archived' => 0];
foreach ($statusCounts as $sc) {
    $counts[$sc['status']] = $sc['count'];
}
$counts['all'] = array_sum($counts);

include 'includes/header.php';
?>

<style>
.contact-table .unread {
    font-weight: 600;
    background: #fff9e6;
}

.contact-table .message-preview {
    max-width: 300px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.badge-new {
    background: #dc3545;
    color: white;
}

.badge-read {
    background: #6c757d;
    color: white;
}

.badge-replied {
    background: #28a745;
    color: white;
}

.badge-archived {
    background: #6c757d;
    color: white;
}

.status-filter {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.status-filter a {
    padding: 8px 16px;
    border-radius: 20px;
    background: #f8f9fa;
    color: #333;
    text-decoration: none;
    font-size: 13px;
    transition: all 0.3s;
}

.status-filter a.active,
.status-filter a:hover {
    background: #C9A962;
    color: white;
}

.status-filter .count {
    background: #fff;
    color: #333;
    padding: 2px 8px;
    border-radius: 10px;
    margin-left: 5px;
    font-size: 11px;
}

.search-box {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
}

.search-box input {
    flex: 1;
    padding: 10px 15px;
    border: 1px solid #ddd;
    border-radius: 4px;
}

.message-detail {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    margin-top: 20px;
}

.message-detail h4 {
    margin-bottom: 15px;
    color: #333;
}

.reply-section {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #ddd;
}

.reply-history {
    background: #e8f5e9;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 15px;
}

.notification-badge {
    background: #dc3545;
    color: white;
    font-size: 10px;
    padding: 2px 6px;
    border-radius: 10px;
    margin-left: 5px;
}
</style>

<div class="admin-wrapper">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="admin-main">
        <div class="admin-content">

<header class="admin-header">
    <h1>Contact Messages</h1>
    <div class="admin-header-actions">
        <?php if ($unreadCount > 0): ?>
        <span class="notification-badge"><?php echo $unreadCount; ?> new</span>
        <?php endif; ?>
    </div>
</header>

<?php echo displayFlashMessage(); ?>

<!-- Status Filters -->
<div class="status-filter">
    <a href="contacts.php" class="<?php echo !$status ? 'active' : ''; ?>">
        All <span class="count"><?php echo $counts['all']; ?></span>
    </a>
    <a href="contacts.php?status=new" class="<?php echo $status === 'new' ? 'active' : ''; ?>">
        New <span class="count"><?php echo $counts['new']; ?></span>
    </a>
    <a href="contacts.php?status=read" class="<?php echo $status === 'read' ? 'active' : ''; ?>">
        Read <span class="count"><?php echo $counts['read']; ?></span>
    </a>
    <a href="contacts.php?status=replied" class="<?php echo $status === 'replied' ? 'active' : ''; ?>">
        Replied <span class="count"><?php echo $counts['replied']; ?></span>
    </a>
    <a href="contacts.php?status=archived" class="<?php echo $status === 'archived' ? 'active' : ''; ?>">
        Archived <span class="count"><?php echo $counts['archived']; ?></span>
    </a>
</div>

<!-- Search -->
<div class="admin-card">
    <form method="GET" class="search-box">
        <input type="hidden" name="status" value="<?php echo htmlspecialchars($status); ?>">
        <input type="text" name="search" placeholder="Search by name, email, subject or message..." value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
        <?php if ($search): ?>
        <a href="contacts.php?status=<?php echo htmlspecialchars($status); ?>" class="btn btn-secondary">Clear</a>
        <?php endif; ?>
    </form>
</div>

<!-- Messages Table -->
<div class="admin-card">
    <div class="table-responsive">
        <table class="table admin-table contact-table">
            <thead>
                <tr>
                    <th>Status</th>
                    <th>From</th>
                    <th>Subject</th>
                    <th>Message</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($messages)): ?>
                <tr>
                    <td colspan="6" class="text-center">No messages found.</td>
                </tr>
                <?php else: ?>
                <?php foreach ($messages as $msg): ?>
                <tr class="<?php echo $msg['is_read'] ? '' : 'unread'; ?>">
                    <td>
                        <?php
                        $badgeClass = 'badge-' . $msg['status'];
                        echo '<span class="badge ' . $badgeClass . '">' . ucfirst($msg['status']) . '</span>';
                        ?>
                    </td>
                    <td>
                        <strong><?php echo htmlspecialchars($msg['name']); ?></strong><br>
                        <small><?php echo htmlspecialchars($msg['email']); ?></small><br>
                        <?php if ($msg['phone']): ?>
                        <small><i class="fas fa-phone"></i> <?php echo htmlspecialchars($msg['phone']); ?></small>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($msg['subject']); ?></td>
                    <td class="message-preview" title="<?php echo htmlspecialchars($msg['message']); ?>">
                        <?php echo htmlspecialchars(substr($msg['message'], 0, 60)) . (strlen($msg['message']) > 60 ? '...' : ''); ?>
                    </td>
                    <td>
                        <?php echo date('M j, Y', strtotime($msg['created_at'])); ?><br>
                        <small><?php echo date('g:i A', strtotime($msg['created_at'])); ?></small>
                    </td>
                    <td>
                        <div style="display: flex; gap: 5px;">
                            <a href="#" onclick="toggleDetail(<?php echo $msg['id']; ?>); return false;" class="btn btn-sm btn-info">
                                <i class="fas fa-eye"></i> View
                            </a>
                            <?php if ($msg['status'] !== 'replied'): ?>
                            <a href="?action=mark_replied&id=<?php echo $msg['id']; ?>" class="btn btn-sm btn-success" onclick="return confirm('Mark as replied?');">
                                <i class="fas fa-reply"></i> Reply
                            </a>
                            <?php endif; ?>
                            <?php if ($msg['status'] !== 'archived'): ?>
                            <a href="?action=archive&id=<?php echo $msg['id']; ?>" class="btn btn-sm btn-warning" onclick="return confirm('Archive this message?');">
                                <i class="fas fa-archive"></i>
                            </a>
                            <?php endif; ?>
                            <a href="?action=delete&id=<?php echo $msg['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this message permanently?');">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                        
                        <!-- Message Detail View -->
                        <div id="detail-<?php echo $msg['id']; ?>" style="display: none;">
                            <div class="message-detail">
                                <h4><i class="fas fa-envelope-open"></i> Message Details</h4>
                                <p><strong>From:</strong> <?php echo htmlspecialchars($msg['name']); ?> (<?php echo htmlspecialchars($msg['email']); ?>)</p>
                                <p><strong>Subject:</strong> <?php echo htmlspecialchars($msg['subject']); ?></p>
                                <p><strong>Date:</strong> <?php echo date('F j, Y g:i A', strtotime($msg['created_at'])); ?></p>
                                <?php if ($msg['phone']): ?>
                                <p><strong>Phone:</strong> <?php echo htmlspecialchars($msg['phone']); ?></p>
                                <?php endif; ?>
                                <p><strong>IP Address:</strong> <?php echo htmlspecialchars($msg['ip_address']); ?></p>
                                <hr>
                                <p><strong>Message:</strong></p>
                                <p style="white-space: pre-wrap;"><?php echo nl2br(htmlspecialchars($msg['message'])); ?></p>
                                
                                <?php if ($msg['admin_reply']): ?>
                                <div class="reply-history">
                                    <p><strong><i class="fas fa-reply"></i> Your Reply (<?php echo date('M j, Y g:i A', strtotime($msg['replied_at'])); ?>):</strong></p>
                                    <p style="white-space: pre-wrap;"><?php echo nl2br(htmlspecialchars($msg['admin_reply'])); ?></p>
                                </div>
                                <?php endif; ?>
                                
                                <!-- Reply Form -->
                                <div class="reply-section">
                                    <h5><i class="fas fa-reply"></i> Send Reply</h5>
                                    <form method="POST">
                                        <input type="hidden" name="message_id" value="<?php echo $msg['id']; ?>">
                                        <textarea name="reply_text" rows="4" class="form-control" placeholder="Type your reply here..." required><?php echo htmlspecialchars($msg['admin_reply'] ?? ''); ?></textarea>
                                        <div style="margin-top: 10px;">
                                            <button type="submit" name="reply_message" class="btn btn-primary">
                                                <i class="fas fa-paper-plane"></i> Save Reply
                                            </button>
                                            <?php if (!$msg['is_read']): ?>
                                            <a href="?action=mark_read&id=<?php echo $msg['id']; ?>" class="btn btn-secondary">Mark as Read</a>
                                            <?php endif; ?>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
        <a href="?page=<?php echo $page - 1; ?>&status=<?php echo $status; ?>&search=<?php echo urlencode($search); ?>" class="btn btn-sm btn-secondary">&laquo; Prev</a>
        <?php endif; ?>
        
        <span>Page <?php echo $page; ?> of <?php echo $totalPages; ?></span>
        
        <?php if ($page < $totalPages): ?>
        <a href="?page=<?php echo $page + 1; ?>&status=<?php echo $status; ?>&search=<?php echo urlencode($search); ?>" class="btn btn-sm btn-secondary">Next &raquo;</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

        </div><!-- admin-content -->
    </div><!-- admin-main -->
</div><!-- admin-wrapper -->

<script>
function toggleDetail(id) {
    const detail = document.getElementById('detail-' + id);
    const allDetails = document.querySelectorAll('[id^="detail-"]');
    
    // Hide all other details
    allDetails.forEach(d => {
        if (d.id !== 'detail-' + id) {
            d.style.display = 'none';
        }
    });
    
    // Toggle current
    detail.style.display = detail.style.display === 'none' ? 'block' : 'none';
}
</script>

<?php include 'includes/footer.php'; ?>
