<?php
/**
 * LUXEHOME - Admin Newsletter Subscribers
 */
require_once '../includes/config.php';

if (!isAdmin()) {
    $_SESSION['redirect_after_login'] = 'admin/newsletter.php';
    redirect('../login.php');
}

$pageTitle = 'Newsletter Subscribers';

// Handle single activate/deactivate
if (isset($_GET['activate'])) {
    $id = intval($_GET['activate']);
    $db->query("UPDATE newsletter_subscribers SET is_active = 1 WHERE id = :id");
    $db->bind(':id', $id);
    $db->execute();
    setFlashMessage('success', 'Subscriber activated successfully!');
    redirect('newsletter.php');
}

if (isset($_GET['deactivate'])) {
    $id = intval($_GET['deactivate']);
    $db->query("UPDATE newsletter_subscribers SET is_active = 0, unsubscribed_at = NOW() WHERE id = :id");
    $db->bind(':id', $id);
    $db->execute();
    setFlashMessage('success', 'Subscriber deactivated successfully!');
    redirect('newsletter.php');
}

// Handle bulk actions
if (isset($_POST['bulk_action']) && isset($_POST['selected'])) {
    $selected = $_POST['selected'];
    $action = $_POST['bulk_action'];
    
    if (!empty($selected)) {
        $ids = implode(',', array_map('intval', $selected));
        
        if ($action === 'delete') {
            $db->query("DELETE FROM newsletter_subscribers WHERE id IN ($ids)");
            $db->execute();
            setFlashMessage('success', 'Selected subscribers deleted successfully!');
        } elseif ($action === 'activate') {
            $db->query("UPDATE newsletter_subscribers SET is_active = 1 WHERE id IN ($ids)");
            $db->execute();
            setFlashMessage('success', 'Selected subscribers activated successfully!');
        } elseif ($action === 'deactivate') {
            $db->query("UPDATE newsletter_subscribers SET is_active = 0, unsubscribed_at = NOW() WHERE id IN ($ids)");
            $db->execute();
            setFlashMessage('success', 'Selected subscribers deactivated successfully!');
        }
        redirect('newsletter.php');
    }
}

// Handle export
if (isset($_GET['export'])) {
    $db->query("SELECT email, name, subscribed_at FROM newsletter_subscribers ORDER BY subscribed_at DESC");
    $subscribers = $db->resultSet();
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="newsletter_subscribers.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Email', 'Name', 'Subscribed Date']);
    
    foreach ($subscribers as $sub) {
        fputcsv($output, [$sub['email'], $sub['name'], $sub['subscribed_at']]);
    }
    
    fclose($output);
    exit;
}

// Get filter parameters
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$dateFrom = isset($_GET['date_from']) ? sanitize($_GET['date_from']) : '';
$dateTo = isset($_GET['date_to']) ? sanitize($_GET['date_to']) : '';
$status = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;

// Build query
$where = ['1=1'];
$params = [];

if ($search) {
    $where[] = '(email LIKE :search1 OR name LIKE :search2)';
    $params[':search1'] = '%' . $search . '%';
    $params[':search2'] = '%' . $search . '%';
}

if ($status !== '') {
    $where[] = 'is_active = :status';
    $params[':status'] = $status;
}

if ($dateFrom) {
    $where[] = 'DATE(subscribed_at) >= :date_from';
    $params[':date_from'] = $dateFrom;
}

if ($dateTo) {
    $where[] = 'DATE(subscribed_at) <= :date_to';
    $params[':date_to'] = $dateTo;
}

$whereClause = implode(' AND ', $where);

// Get total count
$countSql = "SELECT COUNT(*) as total FROM newsletter_subscribers WHERE $whereClause";
$db->query($countSql);
if (!empty($params)) {
    foreach ($params as $key => $value) {
        $db->bind($key, $value);
    }
}
$totalResult = $db->single();
$totalSubscribers = $totalResult ? $totalResult['total'] : 0;
$totalPages = ceil($totalSubscribers / ADMIN_PER_PAGE);
$offset = ($page - 1) * ADMIN_PER_PAGE;

// Get subscribers
$sql = "SELECT * FROM newsletter_subscribers WHERE $whereClause ORDER BY subscribed_at DESC LIMIT " . intval(ADMIN_PER_PAGE) . " OFFSET " . intval($offset);
$db->query($sql);
if (!empty($params)) {
    foreach ($params as $key => $value) {
        $db->bind($key, $value);
    }
}
$subscribers = $db->resultSet();

// Get stats
$db->query("SELECT COUNT(*) as total FROM newsletter_subscribers");
$totalAllResult = $db->single();
$totalAll = $totalAllResult ? $totalAllResult['total'] : 0;

$db->query("SELECT COUNT(*) as active FROM newsletter_subscribers WHERE is_active = 1");
$totalActiveResult = $db->single();
$totalActive = $totalActiveResult ? $totalActiveResult['active'] : 0;

$db->query("SELECT COUNT(*) as inactive FROM newsletter_subscribers WHERE is_active = 0");
$totalInactiveResult = $db->single();
$totalInactive = $totalInactiveResult ? $totalInactiveResult['inactive'] : 0;

$db->query("SELECT COUNT(*) as this_month FROM newsletter_subscribers WHERE MONTH(subscribed_at) = MONTH(CURRENT_DATE) AND YEAR(subscribed_at) = YEAR(CURRENT_DATE)");
$thisMonthResult = $db->single();
$thisMonth = $thisMonthResult ? $thisMonthResult['this_month'] : 0;

$db->query("SELECT COUNT(*) as today FROM newsletter_subscribers WHERE DATE(subscribed_at) = CURDATE()");
$todayResult = $db->single();
$today = $todayResult ? $todayResult['today'] : 0;

include 'includes/header.php';
?>

<div class="admin-wrapper">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="admin-main">
        <header class="admin-header">
            <h1>Newsletter Subscribers</h1>
            <div class="admin-header-actions">
                <a href="newsletter.php?export=1" class="btn btn-success">
                    <i class="fas fa-download"></i> Export CSV
                </a>
            </div>
        </header>
        
        <div class="admin-content">
            <?php displayFlashMessage(); ?>
            
            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background: #667eea;">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-number"><?php echo number_format($totalAll); ?></span>
                        <span class="stat-label">Total</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background: #10b981;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-number"><?php echo number_format($totalActive); ?></span>
                        <span class="stat-label">Active</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background: #dc3545;">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-number"><?php echo number_format($totalInactive); ?></span>
                        <span class="stat-label">Inactive</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background: #f59e0b;">
                        <i class="fas fa-sun"></i>
                    </div>
                    <div class="stat-info">
                        <span class="stat-number"><?php echo number_format($today); ?></span>
                        <span class="stat-label">Today</span>
                    </div>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="admin-card">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">Search</label>
                        <input type="text" name="search" class="form-control" placeholder="Email or name..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-control">
                            <option value="">All</option>
                            <option value="1" <?php echo $status === '1' ? 'selected' : ''; ?>>Active</option>
                            <option value="0" <?php echo $status === '0' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Date From</label>
                        <input type="date" name="date_from" class="form-control" value="<?php echo htmlspecialchars($dateFrom); ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Date To</label>
                        <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($dateTo); ?>">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary btn-block">Filter</button>
                        <a href="newsletter.php" class="btn btn-light btn-block mt-2">Clear</a>
                    </div>
                </form>
            </div>
            
            <!-- Bulk Actions -->
            <form method="POST" id="bulkForm">
                <div class="admin-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="d-flex gap-2">
                            <select name="bulk_action" class="form-control" style="width: auto;">
                                <option value="">Bulk Actions</option>
                                <option value="activate">Activate</option>
                                <option value="deactivate">Deactivate</option>
                                <option value="delete">Delete Selected</option>
                            </select>
                            <button type="submit" class="btn btn-secondary" onclick="return confirm('Are you sure?');">Apply</button>
                        </div>
                        <span class="text-muted"><?php echo $totalSubscribers; ?> subscriber(s) found</span>
                    </div>
                    
                    <!-- Table -->
                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th style="width: 40px;">
                                        <input type="checkbox" class="select-all" data-target="subscriber">
                                    </th>
                                    <th>Email</th>
                                    <th>Name</th>
                                    <th>Status</th>
                                    <th>Subscribed Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($subscribers)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4">No subscribers found</td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($subscribers as $subscriber): ?>
                                    <tr class="<?php echo $subscriber['is_active'] ? '' : 'table-secondary'; ?>">
                                        <td>
                                            <input type="checkbox" name="selected[]" value="<?php echo $subscriber['id']; ?>" class="subscriber-check">
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($subscriber['email']); ?></strong>
                                        </td>
                                        <td><?php echo htmlspecialchars($subscriber['name'] ?? '-'); ?></td>
                                        <td>
                                            <?php if ($subscriber['is_active']): ?>
                                                <span class="badge" style="background: #10b981; color: #fff; padding: 5px 10px; border-radius: 4px;">Active</span>
                                            <?php else: ?>
                                                <span class="badge" style="background: #dc3545; color: #fff; padding: 5px 10px; border-radius: 4px;">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('M j, Y g:i A', strtotime($subscriber['subscribed_at'])); ?></td>
                                        <td>
                                            <?php if ($subscriber['is_active']): ?>
                                                <a href="?deactivate=<?php echo $subscriber['id']; ?>" class="btn btn-sm btn-warning" onclick="return confirm('Deactivate this subscriber?');">
                                                    <i class="fas fa-ban"></i>
                                                </a>
                                            <?php else: ?>
                                                <a href="?activate=<?php echo $subscriber['id']; ?>" class="btn btn-sm btn-success" onclick="return confirm('Activate this subscriber?');">
                                                    <i class="fas fa-check"></i>
                                                </a>
                                            <?php endif; ?>
                                            <a href="?delete=<?php echo $subscriber['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?');">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                    <nav class="mt-3">
                        <ul class="pagination justify-content-center">
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status); ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>"><?php echo $i; ?></a>
                            </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Select all checkboxes
document.querySelector('.select-all').addEventListener('change', function() {
    const target = this.dataset.target;
    const checkboxes = document.querySelectorAll('.' + target + '-check');
    checkboxes.forEach(cb => cb.checked = this.checked);
});
</script>

<?php include 'includes/footer.php'; ?>
