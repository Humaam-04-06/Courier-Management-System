<?php
/**
 * About Us Page - Courier Management System
 * Dynamic about page with company information, mission, vision, and statistics
 */

require_once 'includes/db.php';
require_once 'includes/config.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// Fetch dynamic data from database
try {
    // Fetch company information
    $stmt = $pdo->query("SELECT * FROM company_info LIMIT 1");
    $companyInfo = $stmt->fetch();
    
    // Calculate years in service
    $yearsInService = date('Y') - ($companyInfo['founded_year'] ?? 2020);
    
    // Fetch statistics
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM couriers WHERE current_status = 'delivered'");
    $totalDelivered = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'customer' AND status = 'active'");
    $totalCustomers = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM cities WHERE is_active = 1");
    $totalCities = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'agent' AND status = 'active'");
    $totalAgents = $stmt->fetch()['total'];
    
    // Fetch company milestones (deduplicated in case of repeated imports)
    $stmt = $pdo->query("SELECT year, title, description, achievement_type, icon, display_order 
                         FROM company_milestones 
                         WHERE is_active = 1 
                         ORDER BY display_order ASC, year ASC");
    $milestonesRaw = $stmt->fetchAll();
    // Deduplicate by year+title
    $uniq = [];
    foreach ($milestonesRaw as $m) {
        $key = ($m['year'] ?? '') . '|' . ($m['title'] ?? '');
        if (!isset($uniq[$key])) {
            $uniq[$key] = $m;
        }
    }
    $milestones = array_values($uniq);
    
    // Fetch core values
    $stmt = $pdo->query("SELECT * FROM company_values WHERE is_active = 1 ORDER BY display_order LIMIT 6");
    $coreValues = $stmt->fetchAll();
    
    // Fetch team members (top agents)
    $stmt = $pdo->query("
        SELECT 
            u.full_name,
            u.email,
            a.employee_code,
            c.city_name,
            a.total_handled,
            a.performance_rating
        FROM users u
        INNER JOIN agents a ON u.user_id = a.user_id
        LEFT JOIN cities c ON a.city_id = c.city_id
        WHERE u.role = 'agent' AND u.status = 'active'
        ORDER BY a.performance_rating DESC, a.total_handled DESC
        LIMIT 4
    ");
    $teamMembers = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log('About page error: ' . $e->getMessage());
    $companyInfo = [
        'company_name' => 'SwiftCourier',
        'tagline' => 'Pakistan\'s Most Trusted Delivery Partner',
        'about_text' => '',
        'mission' => '',
        'vision' => '',
        'founded_year' => 2020
    ];
    $yearsInService = 1;
    $totalDelivered = 0;
    $totalCustomers = 0;
    $totalCities = 0;
    $totalAgents = 0;
    $milestones = [];
    $coreValues = [];
    $teamMembers = [];
}

$pageTitle = 'About Us - ' . SITE_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <meta name="description" content="Learn about our professional courier delivery service across Pakistan. Fast, reliable, and secure shipping solutions.">
    
    <!-- CSS Files -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/glassmorphism.css">
    <link rel="stylesheet" href="assets/css/navbar.css">
    <link rel="stylesheet" href="assets/css/footer.css">
    <link rel="stylesheet" href="assets/css/about.css">
</head>
<body>
    
    <?php include 'includes/navbar.php'; ?>
    
    <!-- Hero/Story Section -->
    <section class="about-story-section">
        <div class="container">
            <div class="text-center mb-5">
                <div class="company-badge">
                    <i class="fas fa-history"></i>
                    <span>Est. <?php echo $companyInfo['founded_year'] ?? 2020; ?></span>
                </div>
                <h1 class="page-title">
                    About <span class="highlight"><?php echo htmlspecialchars($companyInfo['company_name'] ?? 'SwiftCourier'); ?></span>
                </h1>
                <p class="page-subtitle"><?php echo htmlspecialchars($companyInfo['tagline'] ?? 'Pakistan\'s Most Trusted Delivery Partner'); ?></p>
            </div>
            
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <div class="story-card glass-card">
                        <div class="story-content">
                            <h2 class="story-title"><i class="fas fa-book-open"></i> Our Story</h2>
                            <p class="story-text">
                                <?php echo nl2br(htmlspecialchars($companyInfo['about_text'] ?? 'SwiftCourier was founded with a vision to revolutionize the courier and logistics industry in Pakistan.')); ?>
                            </p>
                            <div class="company-info-grid">
                                <div class="info-item">
                                    <i class="fas fa-user-tie"></i>
                                    <div>
                                        <strong>CEO</strong>
                                        <p><?php echo htmlspecialchars($companyInfo['ceo_name'] ?? 'N/A'); ?></p>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <div>
                                        <strong>Headquarters</strong>
                                        <p><?php echo htmlspecialchars($companyInfo['headquarters'] ?? 'Pakistan'); ?></p>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <i class="fas fa-calendar-alt"></i>
                                    <div>
                                        <strong>Founded</strong>
                                        <p><?php echo $companyInfo['founded_year'] ?? 2020; ?></p>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <i class="fas fa-clock"></i>
                                    <div>
                                        <strong>Experience</strong>
                                        <p><?php echo $yearsInService; ?>+ Years</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Statistics Section -->
    <section class="statistics-section">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card glass-card">
                        <div class="stat-icon">
                            <i class="fas fa-box"></i>
                        </div>
                        <div class="stat-content">
                            <h3 class="stat-number" data-target="<?php echo $totalDelivered; ?>">0</h3>
                            <p class="stat-label">Successful Deliveries</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card glass-card">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-content">
                            <h3 class="stat-number" data-target="<?php echo $totalCustomers; ?>">0</h3>
                            <p class="stat-label">Happy Customers</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card glass-card">
                        <div class="stat-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div class="stat-content">
                            <h3 class="stat-number" data-target="<?php echo $totalCities; ?>">0</h3>
                            <p class="stat-label">Cities Covered</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card glass-card">
                        <div class="stat-icon">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        <div class="stat-content">
                            <h3 class="stat-number" data-target="<?php echo $totalAgents; ?>">0</h3>
                            <p class="stat-label">Professional Agents</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Mission & Vision Section -->
    <section class="mission-vision-section">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="mission-card glass-card">
                        <div class="card-icon">
                            <i class="fas fa-bullseye"></i>
                        </div>
                        <h2 class="card-title">Our Mission</h2>
                        <p class="card-text">
                            <?php echo nl2br(htmlspecialchars($companyInfo['mission'] ?? 'To provide fast, reliable, and affordable courier services across Pakistan.')); ?>
                        </p>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="vision-card glass-card">
                        <div class="card-icon">
                            <i class="fas fa-eye"></i>
                        </div>
                        <h2 class="card-title">Our Vision</h2>
                        <p class="card-text">
                            <?php echo nl2br(htmlspecialchars($companyInfo['vision'] ?? 'To become Pakistan\'s leading courier and logistics company.')); ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Company Milestones Section -->
    <?php if (!empty($milestones)): ?>
    <section class="milestones-section">
        <div class="container">
            <div class="section-header text-center">
                <h2 class="section-title">Our Journey</h2>
                <p class="section-subtitle">Key milestones that shaped our success story</p>
            </div>
            
            <div class="timeline">
                <?php foreach ($milestones as $index => $milestone): ?>
                <div class="timeline-item <?php echo $index % 2 == 0 ? 'left' : 'right'; ?>">
                    <div class="timeline-content glass-card">
                        <div class='timeline-custom'>
                        <div class="timeline-year"><?php echo $milestone['year']; ?></div>
                        <div class="timeline-icon">
                            <i class="fas fa-<?php echo htmlspecialchars($milestone['icon']); ?>"></i>
                        </div>
                        </div>
                        <h3 class="timeline-title"><?php echo htmlspecialchars($milestone['title']); ?></h3>
                        <p class="timeline-description">
                            <?php echo htmlspecialchars($milestone['description']); ?>
                        </p>
                        <span class="achievement-badge badge-<?php echo $milestone['achievement_type']; ?>">
                            <?php echo ucfirst($milestone['achievement_type']); ?>
                        </span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>
    
    <!-- Core Values Section -->
    <?php if (!empty($coreValues)): ?>
    <section class="core-values-section">
        <div class="container">
            <div class="section-header text-center">
                <h2 class="section-title">Our Core Values</h2>
                <p class="section-subtitle">The principles that guide everything we do</p>
            </div>
            
            <div class="row g-4">
                <?php foreach ($coreValues as $value): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="value-card glass-card">
                        <div class="value-icon">
                            <i class="fas fa-<?php echo htmlspecialchars($value['icon']); ?>"></i>
                        </div>
                        <h3 class="value-title"><?php echo htmlspecialchars($value['value_name']); ?></h3>
                        <p class="value-description">
                            <?php echo htmlspecialchars($value['description']); ?>
                        </p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>
    
    
    <!-- Our Team Section -->
    <?php if (!empty($teamMembers)): ?>
    <section class="team-section">
        <div class="container">
            <div class="section-header text-center">
                <h2 class="section-title">Meet Our Team</h2>
                <p class="section-subtitle">
                    Professional agents dedicated to delivering excellence
                </p>
            </div>
            
            <div class="row g-4">
                <?php foreach ($teamMembers as $member): ?>
                <div class="col-lg-3 col-md-6">
                    <div class="team-card glass-card">
                        <div class="team-avatar">
                            <?php 
                            $nameParts = explode(' ', $member['full_name']);
                            $initials = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));
                            ?>
                            <div class="avatar-circle">
                                <span><?php echo $initials; ?></span>
                            </div>
                        </div>
                        <div class="team-info">
                            <h4 class="team-name"><?php echo htmlspecialchars($member['full_name']); ?></h4>
                            <p class="team-role">Courier Agent</p>
                            <p class="team-location">
                                <i class="fas fa-map-marker-alt"></i>
                                <?php echo htmlspecialchars($member['city_name'] ?? 'Pakistan'); ?>
                            </p>
                            <div class="team-stats">
                                <div class="team-stat">
                                    <span class="stat-value"><?php echo $member['total_handled']; ?></span>
                                    <span class="stat-label">Deliveries</span>
                                </div>
                                <div class="team-stat">
                                    <span class="stat-value"><?php echo number_format($member['performance_rating'], 1); ?></span>
                                    <span class="stat-label">Rating</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>
    
    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container">
            <div class="cta-card glass-card">
                <div class="row align-items-center">
                    <div class="col-lg-8">
                        <h2 class="cta-title">Ready to Ship with Us?</h2>
                        <p class="cta-description">
                            Join <?php echo number_format($totalCustomers); ?>+ satisfied customers and experience 
                            the best courier service in Pakistan. Fast, reliable, and affordable.
                        </p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <a href="<?php echo isLoggedIn() ? (isCustomer() ? 'customer/book-courier.php' : 'login.php') : 'register.php'; ?>" 
                           class="btn btn-primary btn-lg">
                            Get Started Now
                            <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <?php include 'includes/footer.php'; ?>
    
    <!-- Include NLP Chat Widget -->
    <?php include 'includes/nlp-chat-widget.php'; ?>
    
    <!-- JavaScript Files -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/about.js"></script>
    
</body>
</html>
