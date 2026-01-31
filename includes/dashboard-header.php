<?php
/**
 * Dashboard Header - Top Navigation Bar
 * For Admin/Agent/Customer dashboard pages
 */

$userName = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : 'Guest';
$userRole = isset($_SESSION['role']) ? $_SESSION['role'] : null;
$userEmail = isset($_SESSION['email']) ? $_SESSION['email'] : '';
?>

<!-- Dashboard Header -->
<header class="dashboard-header">
    <div class="header-container">
        <!-- Mobile Menu Toggle (Mobile Only) -->
        <button class="mobile-menu-toggle" id="mobileMenuToggle">
            <i class="fas fa-bars"></i>
        </button>
        
        <!-- Page Title (optional, can be overridden) -->
        <div class="header-title">
            <h1 class="page-title"><?php echo isset($pageTitle) ? $pageTitle : 'Dashboard'; ?></h1>
        </div>
        
        <!-- Header Actions -->
        <div class="header-actions">
            <!-- Notifications (optional) -->
            <button class="header-btn notifications-btn" title="Notifications">
                <i class="fas fa-bell"></i>
                <span class="notification-badge">3</span>
            </button>
            
            <!-- User Profile Dropdown -->
            <div class="user-dropdown">
                <button class="user-dropdown-toggle" id="dashboardUserDropdownToggle">
                    <div class="user-avatar-small">
                        <?php 
                            $initials = '';
                            $nameParts = explode(' ', $userName);
                            foreach ($nameParts as $part) {
                                $initials .= strtoupper(substr($part, 0, 1));
                                if (strlen($initials) >= 2) break;
                            }
                            echo $initials;
                        ?>
                    </div>
                    <div class="user-info-small">
                        <span class="user-name-small"><?php echo htmlspecialchars($userName); ?></span>
                        <span class="user-role-badge"><?php echo strtoupper($userRole); ?></span>
                    </div>
                    <i class="fas fa-chevron-down"></i>
                </button>
                
                <div class="user-dropdown-menu" id="dashboardUserDropdownMenu">
                    <div class="dropdown-header">
                        <div class="user-avatar-dropdown">
                            <?php echo $initials; ?>
                        </div>
                        <div>
                            <p class="dropdown-user-name"><?php echo htmlspecialchars($userName); ?></p>
                            <p class="dropdown-user-email"><?php echo htmlspecialchars($userEmail); ?></p>
                        </div>
                    </div>
                    
                    <div class="dropdown-divider"></div>
                    
                    <a href="<?php echo BASE_URL . $userRole; ?>/profile.php" class="dropdown-item">
                        <i class="fas fa-user"></i>
                        <span>My Profile</span>
                    </a>
                    
                    <?php if ($userRole == 'admin'): ?>
                        <a href="<?php echo BASE_URL; ?>admin/settings.php" class="dropdown-item">
                            <i class="fas fa-cog"></i>
                            <span>Settings</span>
                        </a>
                    <?php endif; ?>
                    
                    <div class="dropdown-divider"></div>
                    
                    <a href="<?php echo BASE_URL; ?>logout.php" class="dropdown-item dropdown-item-danger">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</header>

<!-- Header JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Dashboard user dropdown toggle (different from navbar dropdown)
    const dashboardUserDropdownToggle = document.getElementById('dashboardUserDropdownToggle');
    const dashboardUserDropdownMenu = document.getElementById('dashboardUserDropdownMenu');
    
    if (dashboardUserDropdownToggle) {
        dashboardUserDropdownToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            dashboardUserDropdownMenu.classList.toggle('active');
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!dashboardUserDropdownToggle.contains(e.target) && !dashboardUserDropdownMenu.contains(e.target)) {
                dashboardUserDropdownMenu.classList.remove('active');
            }
        });
    }
});
</script>
