<?php
/**
 * Sidebar Navigation - Dashboard Pages
 * Vertical sidebar for Admin/Agent/Customer dashboards
 */

// Get current page for active state
$current_page = basename($_SERVER['PHP_SELF']);

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userRole = isset($_SESSION['role']) ? $_SESSION['role'] : null;
$userName = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : 'Guest';

// Get current directory to determine role
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
?>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <!-- Sidebar Header -->
    <div class="sidebar-header">
        <!-- Hamburger Toggle Button (Inside Sidebar) -->
        <button class="sidebar-hamburger" id="sidebarHamburger">
            <i class="fas fa-bars"></i>
        </button>
        
        <div class="sidebar-brand">
            <a href="<?php echo BASE_URL; ?>index.php" class="brand-link">
                <span class="brand-text">Swift<span class="brand-highlight">Courier</span></span>
            </a>
        </div>
        
        <!-- Close Button (Mobile Only) -->
        <button class="sidebar-close" id="sidebarClose">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <!-- Sidebar Menu -->
    <nav class="sidebar-nav">
        <ul class="sidebar-menu">
            <?php if ($userRole == 'admin'): ?>
                <!-- Admin Menu -->
                <li class="sidebar-item <?php echo (strpos($current_page, 'dashboard') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo BASE_URL; ?>admin/dashboard.php" class="sidebar-link">
                        <i class="fas fa-chart-line"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                
                <li class="sidebar-item <?php echo (strpos($current_page, 'new-courier') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo BASE_URL; ?>admin/new-courier.php" class="sidebar-link">
                        <i class="fas fa-plus-circle"></i>
                        <span>New Courier</span>
                    </a>
                </li>
                
                <li class="sidebar-item <?php echo (strpos($current_page, 'approve-courier') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo BASE_URL; ?>admin/approve-couriers.php" class="sidebar-link">
                        <i class="fas fa-gavel"></i>
                        <span>Approve Couriers</span>
                    </a>
                </li>
                
                <li class="sidebar-item <?php echo (strpos($current_page, 'manage-courier') !== false || strpos($current_page, 'courier-details') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo BASE_URL; ?>admin/manage-couriers.php" class="sidebar-link">
                        <i class="fas fa-box"></i>
                        <span>Manage Couriers</span>
                    </a>
                </li>
                
                <li class="sidebar-item <?php echo (strpos($current_page, 'agent') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo BASE_URL; ?>admin/agents.php" class="sidebar-link">
                        <i class="fas fa-user-tie"></i>
                        <span>Agents</span>
                    </a>
                </li>
                
                <li class="sidebar-item <?php echo (strpos($current_page, 'customer') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo BASE_URL; ?>admin/customers.php" class="sidebar-link">
                        <i class="fas fa-users"></i>
                        <span>Customers</span>
                    </a>
                </li>
                
                <li class="sidebar-item <?php echo (strpos($current_page, 'report') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo BASE_URL; ?>admin/reports.php" class="sidebar-link">
                        <i class="fas fa-file-chart"></i>
                        <span>Reports</span>
                    </a>
                </li>
                
                <li class="sidebar-item <?php echo (strpos($current_page, 'send-email') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo BASE_URL; ?>admin/send-email.php" class="sidebar-link">
                        <i class="fas fa-envelope"></i>
                        <span>Send Email</span>
                    </a>
                </li>
                
                <li class="sidebar-divider"></li>
                
                <li class="sidebar-item <?php echo (strpos($current_page, 'profile') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo BASE_URL; ?>admin/profile.php" class="sidebar-link">
                        <i class="fas fa-user-circle"></i>
                        <span>My Profile</span>
                    </a>
                </li>
                
            <?php elseif ($userRole == 'agent'): ?>
                <!-- Agent Menu -->
                <li class="sidebar-item <?php echo (strpos($current_page, 'dashboard') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo BASE_URL; ?>agent/dashboard.php" class="sidebar-link">
                        <i class="fas fa-chart-line"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                
                <li class="sidebar-item <?php echo (strpos($current_page, 'my-courier') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo BASE_URL; ?>agent/my-couriers.php" class="sidebar-link">
                        <i class="fas fa-box"></i>
                        <span>My Couriers</span>
                    </a>
                </li>
                
                <li class="sidebar-item <?php echo (strpos($current_page, 'courier-details') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo BASE_URL; ?>agent/my-couriers.php" class="sidebar-link">
                        <i class="fas fa-search"></i>
                        <span>Track Courier</span>
                    </a>
                </li>
                
                <li class="sidebar-item <?php echo (strpos($current_page, 'send-email') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo BASE_URL; ?>agent/send-email.php" class="sidebar-link">
                        <i class="fas fa-envelope"></i>
                        <span>Send Email</span>
                    </a>
                </li>
                
                <li class="sidebar-divider"></li>
                
                <li class="sidebar-item <?php echo (strpos($current_page, 'profile') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo BASE_URL; ?>agent/profile.php" class="sidebar-link">
                        <i class="fas fa-user-circle"></i>
                        <span>My Profile</span>
                    </a>
                </li>
                
            <?php elseif ($userRole == 'customer'): ?>
                <!-- Customer Menu -->
                <li class="sidebar-item <?php echo (strpos($current_page, 'dashboard') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo BASE_URL; ?>customer/dashboard.php" class="sidebar-link">
                        <i class="fas fa-chart-line"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                
                <li class="sidebar-item <?php echo (strpos($current_page, 'book-courier') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo BASE_URL; ?>customer/book-courier.php" class="sidebar-link">
                        <i class="fas fa-plus-circle"></i>
                        <span>Book Courier</span>
                    </a>
                </li>
                
                <li class="sidebar-item <?php echo (strpos($current_page, 'my-booking') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo BASE_URL; ?>customer/my-bookings.php" class="sidebar-link">
                        <i class="fas fa-box"></i>
                        <span>My Bookings</span>
                    </a>
                </li>
                
                <li class="sidebar-item <?php echo (strpos($current_page, 'track-courier') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo BASE_URL; ?>customer/track-courier.php" class="sidebar-link">
                        <i class="fas fa-search"></i>
                        <span>Track Courier</span>
                    </a>
                </li>
                
                <li class="sidebar-item <?php echo (strpos($current_page, 'invoice') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo BASE_URL; ?>customer/my-bookings.php" class="sidebar-link">
                        <i class="fas fa-file-invoice"></i>
                        <span>Invoices</span>
                    </a>
                </li>
                
                <li class="sidebar-divider"></li>
                
                <li class="sidebar-item <?php echo (strpos($current_page, 'profile') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo BASE_URL; ?>customer/profile.php" class="sidebar-link">
                        <i class="fas fa-user-circle"></i>
                        <span>My Profile</span>
                    </a>
                </li>
            <?php endif; ?>
            
            <!-- Logout -->
            <li class="sidebar-divider"></li>
            <li class="sidebar-item">
                <a href="<?php echo BASE_URL; ?>logout.php" class="sidebar-link logout-link">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
    </nav>
    
    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-details">
                <p class="user-name"><?php echo htmlspecialchars($userName); ?></p>
                <p class="user-role"><?php echo ucfirst($userRole); ?></p>
            </div>
        </div>
    </div>
</aside>

<!-- Sidebar Overlay for Mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Sidebar JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const sidebarHamburger = document.getElementById('sidebarHamburger');
    const sidebarClose = document.getElementById('sidebarClose');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const dashboardHeader = document.querySelector('.dashboard-header');
    const mainContent = document.querySelector('.main-content');
    
    // Check for saved sidebar state
    const sidebarCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
    if (sidebarCollapsed && window.innerWidth > 1200) {
        sidebar.classList.add('collapsed');
        if (dashboardHeader) dashboardHeader.classList.add('sidebar-collapsed');
        if (mainContent) mainContent.classList.add('sidebar-collapsed');
    }
    
    // Hamburger toggle (inside sidebar)
    if (sidebarHamburger) {
        sidebarHamburger.addEventListener('click', function() {
            if (window.innerWidth > 1200) {
                // Desktop: Toggle collapse
                sidebar.classList.toggle('collapsed');
                if (dashboardHeader) dashboardHeader.classList.toggle('sidebar-collapsed');
                if (mainContent) mainContent.classList.toggle('sidebar-collapsed');
                
                // Save state
                const isCollapsed = sidebar.classList.contains('collapsed');
                localStorage.setItem('sidebarCollapsed', isCollapsed);
            } else if (window.innerWidth > 768) {
                // Tablet: Toggle sidebar minimize (icon-only state)
                sidebar.classList.toggle('collapsed');
                if (dashboardHeader) dashboardHeader.classList.toggle('sidebar-collapsed');
                if (mainContent) mainContent.classList.toggle('sidebar-collapsed');
                
                // Remove any mobile classes
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
                document.body.style.overflow = '';
                
                // Save state for tablet
                const isCollapsed = sidebar.classList.contains('collapsed');
                localStorage.setItem('sidebarCollapsed', isCollapsed);
            } else {
                // Mobile: Toggle sidebar with overlay
                sidebar.classList.toggle('active');
                sidebarOverlay.classList.toggle('active');
                document.body.style.overflow = sidebar.classList.contains('active') ? 'hidden' : '';
                // Remove collapsed state on mobile
                sidebar.classList.remove('collapsed');
            }
        });
    }
    
    // Close button (mobile only)
    if (sidebarClose) {
        sidebarClose.addEventListener('click', function() {
            sidebar.classList.remove('active');
            sidebarOverlay.classList.remove('active');
            document.body.style.overflow = '';
        });
    }
    
    // Mobile menu toggle (from header on mobile)
    const mobileMenuToggle = document.getElementById('mobileMenuToggle');
    if (mobileMenuToggle) {
        mobileMenuToggle.addEventListener('click', function() {
            sidebar.classList.add('active');
            sidebarOverlay.classList.add('active');
            document.body.style.overflow = 'hidden';
        });
    }
    
    // Close sidebar when clicking overlay
    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', function() {
            sidebar.classList.remove('active');
            sidebarOverlay.classList.remove('active');
            document.body.style.overflow = '';
        });
    }
    
    // Close sidebar when clicking on a link (mobile only)
    const sidebarLinks = document.querySelectorAll('.sidebar-link');
    sidebarLinks.forEach(link => {
        link.addEventListener('click', function() {
            if (window.innerWidth <= 768) {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
                document.body.style.overflow = '';
            }
        });
    });
    
    // Ensure brand link always navigates properly
    const sidebarBrandLink = document.querySelector('.sidebar-brand .brand-link');
    if (sidebarBrandLink) {
        sidebarBrandLink.addEventListener('click', function(e) {
            // Allow default navigation, just close mobile menu if needed
            if (window.innerWidth <= 768) {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
                document.body.style.overflow = '';
            }
        });
    }
    
    // Handle window resize
    window.addEventListener('resize', function() {
        const currentWidth = window.innerWidth;
        
        if (currentWidth > 1200) {
            // Desktop: Remove mobile classes, restore desktop behavior
            sidebar.classList.remove('active');
            sidebarOverlay.classList.remove('active');
            document.body.style.overflow = '';
        } else if (currentWidth > 768) {
            // Tablet: Remove mobile classes, keep tablet minimize behavior
            sidebar.classList.remove('active');
            sidebarOverlay.classList.remove('active');
            document.body.style.overflow = '';
            // Keep collapsed state for tablet minimize behavior
            // Don't remove collapsed class - let it minimize to icon-only state
        } else {
            // Mobile: Remove desktop collapse and tablet classes
            sidebar.classList.remove('collapsed');
            if (dashboardHeader) dashboardHeader.classList.remove('sidebar-collapsed');
            if (mainContent) mainContent.classList.remove('sidebar-collapsed');
            // Ensure mobile behavior
            if (!sidebar.classList.contains('active')) {
                sidebarOverlay.classList.remove('active');
                document.body.style.overflow = '';
            }
        }
    });
});
</script>
