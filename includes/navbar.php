<?php
/**
 * Navigation Bar - Courier Management System
 * Dynamic navigation based on user role
 */

// Get current page for active state
$current_page = basename($_SERVER['PHP_SELF']);

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$userRole = isset($_SESSION['role']) ? $_SESSION['role'] : null;
$userName = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : 'Guest';
?>

<nav class="navbar">
    <div class="navbar-container">
        <!-- Logo/Brand -->
        <div class="navbar-brand" style="text-align: center;">
            <a href="<?php echo BASE_URL; ?>index.php" class="brand-link">
                <span class="brand-text">Swift<span class="brand-highlight">Courier</span></span>
            </a>
        </div>

        <!-- Mobile Menu Toggle -->
        <button class="navbar-toggle" id="navbarToggle" aria-label="Toggle navigation">
            <span class="toggle-line"></span>
            <span class="toggle-line"></span>
            <span class="toggle-line"></span>
        </button>

        <!-- Dashboard Menu Button (Only on dashboard pages, hidden above 1492px) -->
        <!-- <?php if ($isLoggedIn): ?>
        <button class="dashboard-menu-btn" id="dashboardMenuBtn">
            <i class="fas fa-bars"></i>
        </button>
        <?php endif; ?> -->
        
        <!-- Navigation Links -->
        <div class="navbar-menu" id="navbarMenu">
            <ul class="navbar-nav">
                <!-- Public Navigation Links (Always Show) -->
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>index.php" 
                       class="nav-link <?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">
                        Home
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>about.php" 
                       class="nav-link <?php echo ($current_page == 'about.php') ? 'active' : ''; ?>">
                        About
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>services.php" 
                       class="nav-link <?php echo ($current_page == 'services.php') ? 'active' : ''; ?>">
                        Services
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>track.php" 
                       class="nav-link <?php echo ($current_page == 'track.php') ? 'active' : ''; ?>">
                        Track Order
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?php echo BASE_URL; ?>contact.php" 
                       class="nav-link <?php echo ($current_page == 'contact.php') ? 'active' : ''; ?>">
                        Contact
                    </a>
                </li>
                
                <?php if ($isLoggedIn): ?>
                <?php endif; ?>
            </ul>

            <!-- Auth Buttons -->
            <div class="navbar-auth">
                <?php if (!$isLoggedIn): ?>
                    <a href="<?php echo BASE_URL; ?>login.php" class="btn-nav btn-nav-outline">Login</a>
                    <a href="<?php echo BASE_URL; ?>register.php" class="btn-nav btn-nav-primary">Register</a>
                <?php else: ?>
                    <!-- User Dropdown -->
                    <div class="user-dropdown">
                        <button class="user-dropdown-toggle" id="userDropdownToggle">
                            <span class="user-name"><?php echo htmlspecialchars($userName); ?></span>
                            <span class="user-role-badge"><?php echo ucfirst($userRole); ?></span>
                        </button>
                        <div class="user-dropdown-menu" id="userDropdownMenu">
                            <div class="dropdown-header">
                                <p class="dropdown-user-name"><?php echo htmlspecialchars($userName); ?></p>
                                <p class="dropdown-user-email"><?php echo htmlspecialchars($_SESSION['email']); ?></p>
                            </div>
                            <div class="dropdown-divider"></div>

                            <!-- Always show Dashboard link in dropdown (regardless of screen width) -->
                            <?php if ($userRole == 'admin'): ?>
                                <a href="<?php echo BASE_URL; ?>admin/dashboard.php" class="dropdown-item">
                                    <i class="fas fa-chart-line"></i> Dashboard
                                </a>
                            <?php elseif ($userRole == 'agent'): ?>
                                <a href="<?php echo BASE_URL; ?>agent/dashboard.php" class="dropdown-item">
                                    <i class="fas fa-chart-line"></i> Dashboard
                                </a>
                            <?php elseif ($userRole == 'customer'): ?>
                                <a href="<?php echo BASE_URL; ?>customer/dashboard.php" class="dropdown-item">
                                    <i class="fas fa-chart-line"></i> Dashboard
                                </a>
                            <?php endif; ?>
                            <div class="dropdown-divider"></div>
                            
                            <!-- Sidebar Navigation Links (Shown below 1600px) -->
                            <div class="dropdown-sidebar-nav" id="dropdownSidebarNav">
                                <?php if ($userRole == 'admin'): ?>
                                    <!-- Admin Navigation (dashboard shown above to avoid duplicates) -->
                                    <a href="<?php echo BASE_URL; ?>admin/new-courier.php" class="dropdown-item">
                                        <i class="fas fa-plus-circle"></i> New Courier
                                    </a>
                                    <a href="<?php echo BASE_URL; ?>admin/manage-couriers.php" class="dropdown-item">
                                        <i class="fas fa-box"></i> Manage Couriers
                                    </a>
                                    <a href="<?php echo BASE_URL; ?>admin/approve-couriers.php" class="dropdown-item">
                                        <i class="fas fa-box"></i> Approve Couriers
                                    </a>
                                    <a href="<?php echo BASE_URL; ?>admin/agents.php" class="dropdown-item">
                                        <i class="fas fa-user-tie"></i> Agents
                                    </a>
                                    <a href="<?php echo BASE_URL; ?>admin/customers.php" class="dropdown-item">
                                        <i class="fas fa-users"></i> Customers
                                    </a>
                                    <a href="<?php echo BASE_URL; ?>admin/reports.php" class="dropdown-item">
                                        <i class="fas fa-file-chart"></i> Reports
                                    </a>
                                    <a href="<?php echo BASE_URL; ?>admin/send-email.php" class="dropdown-item">
                                        <i class="fas fa-envelope"></i> Send Email
                                    </a>
                                    <div class="dropdown-divider"></div>
                                    <a href="<?php echo BASE_URL; ?>admin/profile.php" class="dropdown-item">
                                        <i class="fas fa-user-circle"></i> My Profile
                                    </a>
                                    
                                <?php elseif ($userRole == 'agent'): ?>
                                    <!-- Agent Navigation (dashboard shown above to avoid duplicates) -->
                                    <a href="<?php echo BASE_URL; ?>agent/my-couriers.php" class="dropdown-item">
                                        <i class="fas fa-box"></i> My Couriers
                                    </a>
                                    <a href="<?php echo BASE_URL; ?>agent/send-email.php" class="dropdown-item">
                                        <i class="fas fa-envelope"></i> Send Email
                                    </a>
                                    <div class="dropdown-divider"></div>
                                    <a href="<?php echo BASE_URL; ?>agent/profile.php" class="dropdown-item">
                                        <i class="fas fa-user-circle"></i> My Profile
                                    </a>
                                    
                                <?php elseif ($userRole == 'customer'): ?>
                                    <!-- Customer Navigation (dashboard shown above to avoid duplicates) -->
                                    <a href="<?php echo BASE_URL; ?>customer/book-courier.php" class="dropdown-item">
                                        <i class="fas fa-plus-circle"></i> Book Courier
                                    </a>
                                    <a href="<?php echo BASE_URL; ?>customer/my-bookings.php" class="dropdown-item">
                                        <i class="fas fa-box"></i> My Bookings
                                    </a>
                                    <a href="<?php echo BASE_URL; ?>customer/track-courier.php" class="dropdown-item">
                                        <i class="fas fa-search"></i> Track Courier
                                    </a>
                                    <div class="dropdown-divider"></div>
                                    <a href="<?php echo BASE_URL; ?>customer/profile.php" class="dropdown-item">
                                        <i class="fas fa-user-circle"></i> My Profile
                                    </a>
                                <?php endif; ?>
                                
                                <div class="dropdown-divider"></div>
                            </div>
                            
                            <!-- Logout -->
                            <a href="<?php echo BASE_URL; ?>logout.php" class="dropdown-item dropdown-item-danger">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<!-- Navbar JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Mobile menu toggle
    const navbarToggle = document.getElementById('navbarToggle');
    const navbarMenu = document.getElementById('navbarMenu');
    
    if (navbarToggle) {
        navbarToggle.addEventListener('click', function() {
            navbarMenu.classList.toggle('active');
            navbarToggle.classList.toggle('active');
        });
    }
    
    // User dropdown toggle
    const userDropdownToggle = document.getElementById('userDropdownToggle');
    const userDropdownMenu = document.getElementById('userDropdownMenu');
    
    if (userDropdownToggle) {
        userDropdownToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            userDropdownMenu.classList.toggle('active');
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!userDropdownToggle.contains(e.target)) {
                userDropdownMenu.classList.remove('active');
            }
        });
    }
    
    // Close mobile menu when clicking on a link (mobile only)
    const navLinks = document.querySelectorAll('.nav-link');
    navLinks.forEach(link => {
        link.addEventListener('click', function() {
            if (window.innerWidth <= 768) {
                navbarMenu.classList.remove('active');
                navbarToggle.classList.remove('active');
            }
        });
    });
    
    // Ensure brand link always works
    const brandLinks = document.querySelectorAll('.brand-link');
    brandLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            // Allow default navigation
            if (window.innerWidth <= 768) {
                navbarMenu.classList.remove('active');
                navbarToggle.classList.remove('active');
            }
        });
    });
});
</script>
