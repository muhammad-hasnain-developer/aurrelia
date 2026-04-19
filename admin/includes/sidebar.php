<?php
/**
 * LUXEHOME - Admin Sidebar (Improved)
 */
$currentPage = basename($_SERVER['PHP_SELF'], '.php');

// Helper function to check active state
function isActive($pages, $currentPage) {
    return in_array($currentPage, (array)$pages) ? 'active' : '';
}

// Get unread contact messages count
$unreadContacts = 0;
if (isset($_SESSION['user_id'])) {
    try {
        $db->query("SELECT COUNT(*) as count FROM contact_messages WHERE is_read = 0");
        $db->execute();
        $unreadContacts = $db->single()['count'] ?? 0;
    } catch (Exception $e) {
        // Table might not exist yet
        $unreadContacts = 0;
    }
}
?>
<!-- Sidebar -->
<!-- Mobile Toggle Button -->
<button class="sidebar-toggle" id="sidebarToggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>

<aside class="admin-sidebar" id="adminSidebar">
    <div class="mobile-sidebar-header">
        <a href="index.php" class="logo">
            <div class="logo-icon">
                <i class="fas fa-crown"></i>
            </div>
            <div class="logo-text">
                <span style="color: #C9A227;"><?php echo SITE_NAME; ?></span>
            </div>
        </a>
        <button class="close-sidebar" onclick="closeSidebar()">
            <i class="fas fa-times"></i>
        </button>
    </div>
    
    <div class="sidebar-header">
        <a href="index.php" class="logo">
            <div class="logo-icon">
                <i class="fas fa-crown"></i>
            </div>
            <div class="logo-text">
                <span style="color: #C9A227;"><?php echo SITE_NAME; ?></span>
            </div>
        </a>
    </div>
    
    <nav class="sidebar-nav">
        <!-- Dashboard -->
        <a href="index.php" class="nav-item <?php echo $currentPage === 'index' ? 'active' : ''; ?>">
            <i class="fas fa-tachometer-alt"></i>
            <span>Dashboard</span>
        </a>

        <!-- Sales Section -->
        <div class="nav-section">
            <div class="section-title">Sales</div>
            <a href="orders.php" class="nav-item <?php echo isActive(['orders', 'order-view', 'order-edit'], $currentPage); ?>">
                <i class="fas fa-shopping-cart"></i>
                <span>Orders</span>
            </a>
            <a href="coupons.php" class="nav-item <?php echo isActive('coupons', $currentPage); ?>">
                <i class="fas fa-ticket-alt"></i>
                <span>Coupons</span>
            </a>
        </div>

        <!-- Catalog Section -->
        <div class="nav-section">
            <div class="section-title">Catalog</div>
            <a href="products.php" class="nav-item <?php echo isActive(['products', 'product-edit', 'product-add'], $currentPage); ?>">
                <i class="fas fa-box"></i>
                <span>Products</span>
            </a>
            <a href="categories.php" class="nav-item <?php echo isActive('categories', $currentPage); ?>">
                <i class="fas fa-tags"></i>
                <span>Categories</span>
            </a>
            <a href="shades.php" class="nav-item <?php echo isActive('shades', $currentPage); ?>">
                <i class="fas fa-palette"></i>
                <span>Shades</span>
            </a>
            <a href="sizes.php" class="nav-item <?php echo isActive('sizes', $currentPage); ?>">
                <i class="fas fa-ruler"></i>
                <span>Sizes</span>
            </a>
            <a href="specifications.php" class="nav-item <?php echo isActive('specifications', $currentPage); ?>">
                <i class="fas fa-list-check"></i>
                <span>Specifications</span>
            </a>
            <a href="banners.php" class="nav-item <?php echo isActive('banners', $currentPage); ?>">
                <i class="fas fa-image"></i>
                <span>Banners</span>
            </a>
        </div>

        <!-- Content Section -->
        <div class="nav-section">
            <div class="section-title">Content</div>
            <a href="sliders.php" class="nav-item <?php echo isActive(['sliders', 'slider-edit', 'slider-add'], $currentPage); ?>">
                <i class="fas fa-images"></i>
                <span>Hero Sliders</span>
            </a>
            <a href="promo-banner.php" class="nav-item <?php echo isActive('promo-banner', $currentPage); ?>">
                <i class="fas fa-percent"></i>
                <span>Promo Banner</span>
            </a>
            <a href="testimonials.php" class="nav-item <?php echo isActive(['testimonials', 'testimonial-edit', 'testimonial-add'], $currentPage); ?>">
                <i class="fas fa-quote-right"></i>
                <span>Testimonials</span>
            </a>
            <a href="blog-posts.php" class="nav-item <?php echo isActive(['blog-posts', 'blog-edit', 'blog-add'], $currentPage); ?>">
                <i class="fas fa-newspaper"></i>
                <span>Blog Posts</span>
            </a>
            <a href="faq.php" class="nav-item <?php echo isActive(['faq', 'faq-edit', 'faq-add'], $currentPage); ?>">
                <i class="fas fa-question-circle"></i>
                <span>FAQ</span>
            </a>
            <a href="pages-content.php" class="nav-item <?php echo isActive('pages-content', $currentPage); ?>">
                <i class="fas fa-file-alt"></i>
                <span>Pages Content</span>
            </a>
        </div>

        <!-- Customers Section -->
        <div class="nav-section">
            <div class="section-title">Customers</div>
            <a href="customers.php" class="nav-item <?php echo isActive(['customers', 'customer-view', 'customer-edit'], $currentPage); ?>">
                <i class="fas fa-users"></i>
                <span>Customers</span>
            </a>
            <a href="contacts.php" class="nav-item <?php echo isActive('contacts', $currentPage); ?>">
                <i class="fas fa-envelope"></i>
                <span>Contact Messages</span>
                <?php if ($unreadContacts > 0): ?>
                <span class="notification-badge"><?php echo $unreadContacts; ?></span>
                <?php endif; ?>
            </a>
            <a href="newsletter.php" class="nav-item <?php echo isActive('newsletter', $currentPage); ?>">
                <i class="fas fa-paper-plane"></i>
                <span>Newsletter</span>
            </a>
            <a href="reviews.php" class="nav-item <?php echo isActive('reviews', $currentPage); ?>">
                <i class="fas fa-star"></i>
                <span>Reviews</span>
            </a>
        </div>

        <!-- Payments Section -->
        <div class="nav-section">
            <div class="section-title">Payments</div>
            <a href="payment-methods.php" class="nav-item <?php echo isActive('payment-methods', $currentPage); ?>">
                <i class="fas fa-credit-card"></i>
                <span>Payment Methods</span>
            </a>
            <a href="transactions.php" class="nav-item <?php echo isActive('transactions', $currentPage); ?>">
                <i class="fas fa-exchange-alt"></i>
                <span>Transactions</span>
            </a>
            <a href="bank-accounts.php" class="nav-item <?php echo isActive('bank-accounts', $currentPage); ?>">
                <i class="fas fa-university"></i>
                <span>Bank Accounts</span>
            </a>
        </div>

        <!-- Reports & Settings -->
        <div class="nav-section">
            <div class="section-title">System</div>
            <a href="reports.php" class="nav-item <?php echo isActive('reports', $currentPage); ?>">
                <i class="fas fa-chart-bar"></i>
                <span>Reports</span>
            </a>
            <a href="settings.php" class="nav-item <?php echo isActive(['settings', 'order-settings'], $currentPage); ?>">
                <i class="fas fa-cog"></i>
                <span>Settings</span>
            </a>
        </div>

        <!-- Footer Links -->
        <div class="sidebar-footer">
            <a href="../index.php" target="_blank" class="view-store">
                <i class="fas fa-external-link-alt"></i>
                <span>View Store</span>
            </a>
            <div class="sidebar-user">
                <i class="fas fa-user-circle"></i>
                <span><?php echo $_SESSION['user_first_name'] ?? 'Admin'; ?></span>
            </div>
        </div>
    </nav>
</aside>


<script>
function toggleSidebar() {
    const sidebar = document.getElementById('adminSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    
    // Check if mobile view
    if (window.innerWidth <= 992) {
        sidebar.classList.toggle('active');
        overlay.classList.toggle('active');
        document.body.style.overflow = sidebar.classList.contains('active') ? 'hidden' : '';
    } else {
        // Desktop - collapse/expand
        sidebar.classList.toggle('collapsed');
        document.querySelector('.admin-main').classList.toggle('expanded');
        
        // Store preference
        localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
    }
}

function closeSidebar() {
    const sidebar = document.getElementById('adminSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    
    sidebar.classList.remove('active');
    overlay.classList.remove('active');
    document.body.style.overflow = '';
}

// Close sidebar when clicking on a link (mobile)
document.querySelectorAll('.sidebar-nav a').forEach(link => {
    link.addEventListener('click', () => {
        if (window.innerWidth <= 992) {
            closeSidebar();
        }
    });
});

// Handle window resize
window.addEventListener('resize', () => {
    const sidebar = document.getElementById('adminSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    
    if (window.innerWidth > 992) {
        // Reset mobile classes when switching to desktop
        sidebar.classList.remove('active');
        overlay.classList.remove('active');
        document.body.style.overflow = '';
        
        // Restore collapsed state
        if (localStorage.getItem('sidebarCollapsed') === 'true') {
            sidebar.classList.add('collapsed');
        }
    }
});

// Initialize on load
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('adminSidebar');
    
    // Restore collapsed state on desktop
    if (window.innerWidth > 992 && localStorage.getItem('sidebarCollapsed') === 'true') {
        sidebar.classList.add('collapsed');
    }
});
</script>
