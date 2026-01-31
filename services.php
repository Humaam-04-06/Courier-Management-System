<?php
/**
 * Services Page - Courier Management System
 * Display all available courier services with features
 * 100% Dynamic Data from Database
 * Fully Responsive Design
 */

// Start session and include required files
session_start();
require_once 'includes/db.php';
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Page title
$page_title = "Our Services - Fast & Reliable Courier Delivery";

// Fetch all active services from database
try {
    $stmt = $pdo->query("
        SELECT 
            service_id,
            service_name,
            description,
            base_rate,
            rate_per_kg,
            estimated_days,
            icon
        FROM services 
        WHERE is_active = 1 
        ORDER BY estimated_days ASC, base_rate ASC
    ");
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Fetch service features
    $features_stmt = $pdo->query("
        SELECT 
            sf.service_id,
            sf.feature_title,
            sf.feature_icon,
            sf.display_order
        FROM service_features sf
        WHERE sf.is_active = 1
        ORDER BY sf.service_id, sf.display_order ASC
    ");
    $all_features = $features_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Group features by service_id
    $service_features = [];
    foreach ($all_features as $feature) {
        $service_features[$feature['service_id']][] = $feature;
    }
    
    // Fetch service statistics
    $stats_stmt = $pdo->query("
        SELECT 
            service_id,
            total_deliveries,
            successful_deliveries,
            average_rating
        FROM service_stats
    ");
    $service_stats = [];
    while ($stat = $stats_stmt->fetch(PDO::FETCH_ASSOC)) {
        $service_stats[$stat['service_id']] = $stat;
    }
    
    // Get total cities covered
    $cities_stmt = $pdo->query("SELECT COUNT(*) as total FROM cities WHERE is_active = 1");
    $total_cities = $cities_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Get total successful deliveries
    $deliveries_stmt = $pdo->query("
        SELECT COUNT(*) as total 
        FROM couriers 
        WHERE current_status = 'delivered'
    ");
    $total_deliveries = $deliveries_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Calculate average rating across all services
    $rating_stmt = $pdo->query("
        SELECT AVG(average_rating) as avg_rating 
        FROM service_stats
    ");
    $avg_rating_result = $rating_stmt->fetch(PDO::FETCH_ASSOC);
    $overall_avg_rating = $avg_rating_result['avg_rating'] ? number_format($avg_rating_result['avg_rating'], 1) : '4.8';
    
} catch (PDOException $e) {
    error_log("Services page error: " . $e->getMessage());
    $services = [];
    $service_features = [];
    $service_stats = [];
    $total_cities = 0;
    $total_deliveries = 0;
    $overall_avg_rating = '4.8'; // Fallback value
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Explore our fast and reliable courier services across Pakistan. Express, Standard, Economy, Same Day, and Overnight delivery options available.">
    <title><?php echo $page_title; ?></title>
    
    <!-- Bootstrap 5.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome 6.4.0 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- AOS Animation Library CSS -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/glassmorphism.css">
    <link rel="stylesheet" href="assets/css/navbar.css">
    <link rel="stylesheet" href="assets/css/footer.css">
    <link rel="stylesheet" href="assets/css/services.css">
</head>
<body>
    
    <?php include 'includes/navbar.php'; ?>
    
    <!-- Hero Section -->
    <section class="services-hero">
        <div class="hero-overlay"></div>
        <div class="container">
            <div class="row justify-content-center text-center">
                <div class="col-lg-8">
                    <h1 class="hero-title" data-aos="fade-up">Our Courier Services</h1>
                    <p class="hero-subtitle" data-aos="fade-up" data-aos-delay="100">
                        Fast, reliable, and affordable delivery solutions across <?php echo $total_cities; ?>+ cities in Pakistan
                    </p>
                    <div class="hero-stats" data-aos="fade-up" data-aos-delay="200">
                        <div class="stat-item">
                            <i class="fas fa-box-open"></i>
                            <span class="stat-number"><?php echo number_format($total_deliveries); ?>+</span>
                            <span class="stat-label">Deliveries</span>
                        </div>
                        <div class="stat-item">
                            <i class="fas fa-city"></i>
                            <span class="stat-number"><?php echo $total_cities; ?>+</span>
                            <span class="stat-label">Cities</span>
                        </div>
                        <div class="stat-item">
                            <i class="fas fa-star"></i>
                            <span class="stat-number"><?php echo $overall_avg_rating; ?></span>
                            <span class="stat-label">Rating</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Services Grid Section -->
    <section class="services-section py-5">
        <div class="container">
            
            <?php if (empty($services)): ?>
                <!-- No Services Available -->
                <div class="row">
                    <div class="col-12">
                        <div class="alert alert-info text-center glass-card">
                            <i class="fas fa-info-circle fa-3x mb-3"></i>
                            <h4>No Services Available</h4>
                            <p>Please check back later for our courier services.</p>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                
                <!-- Services Cards -->
                <div class="row g-4">
                    <?php foreach ($services as $index => $service): 
                        $service_id = $service['service_id'];
                        $features = isset($service_features[$service_id]) ? $service_features[$service_id] : [];
                        $stats = isset($service_stats[$service_id]) ? $service_stats[$service_id] : null;
                        
                        // Calculate success rate
                        $success_rate = 0;
                        if ($stats && $stats['total_deliveries'] > 0) {
                            $success_rate = round(($stats['successful_deliveries'] / $stats['total_deliveries']) * 100, 1);
                        }
                        
                        // Determine icon
                        $icon_map = [
                            'rocket' => 'fa-rocket',
                            'truck' => 'fa-truck-fast',
                            'box' => 'fa-box',
                            'lightning' => 'fa-bolt',
                            'moon' => 'fa-moon'
                        ];
                        $icon_class = isset($icon_map[$service['icon']]) ? $icon_map[$service['icon']] : 'fa-box';
                        
                        // Popular badge for fastest service
                        $is_popular = ($index === 0);
                    ?>
                    
                    <div class="col-lg-6 col-xl-4" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                        <div class="service-card glass-card h-100">
                            
                            <?php if ($is_popular): ?>
                            <div class="popular-badge">
                                <i class="fas fa-crown"></i> Most Popular
                            </div>
                            <?php endif; ?>
                            
                            <!-- Service Header -->
                            <div class="service-header">
                                <div class="service-icon">
                                    <i class="fas <?php echo $icon_class; ?>"></i>
                                </div>
                                <h3 class="service-name"><?php echo htmlspecialchars($service['service_name']); ?></h3>
                                <p class="service-description"><?php echo htmlspecialchars($service['description']); ?></p>
                            </div>
                            
                            <!-- Pricing -->
                            <div class="service-pricing">
                                <div class="price-row">
                                    <span class="price-label">Starting from</span>
                                    <span class="price-value">PKR <?php echo number_format($service['base_rate'], 0); ?></span>
                                </div>
                                <div class="price-row">
                                    <span class="price-label">Per KG Rate</span>
                                    <span class="price-value">PKR <?php echo number_format($service['rate_per_kg'], 0); ?></span>
                                </div>
                                <div class="delivery-time">
                                    <i class="fas fa-clock"></i>
                                    Delivery in <?php echo $service['estimated_days']; ?> 
                                    <?php echo $service['estimated_days'] == 1 ? 'day' : 'days'; ?>
                                </div>
                            </div>
                            
                            <!-- Features List -->
                            <?php if (!empty($features)): ?>
                            <div class="service-features">
                                <h5 class="features-title">Key Features</h5>
                                <ul class="features-list">
                                    <?php foreach ($features as $feature): ?>
                                    <li>
                                        <i class="fas fa-<?php echo htmlspecialchars($feature['feature_icon']); ?>"></i>
                                        <?php echo htmlspecialchars($feature['feature_title']); ?>
                                    </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Statistics -->
                            <?php if ($stats): ?>
                            <div class="service-stats">
                                <div class="stat-badge">
                                    <i class="fas fa-box-open"></i>
                                    <?php echo number_format($stats['total_deliveries']); ?>+ Deliveries
                                </div>
                                <div class="stat-badge">
                                    <i class="fas fa-check-circle"></i>
                                    <?php echo $success_rate; ?>% Success
                                </div>
                                <div class="stat-badge">
                                    <i class="fas fa-star"></i>
                                    <?php echo number_format($stats['average_rating'], 2); ?> Rating
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Action Button -->
                            <div class="service-action">
                                <?php if (isLoggedIn() && isCustomer()): ?>
                                    <a href="customer/book-courier.php?service=<?php echo $service_id; ?>" class="btn btn-primary btn-book">
                                        <i class="fas fa-paper-plane"></i> Book Now
                                    </a>
                                <?php else: ?>
                                    <a href="<?php echo isLoggedIn() ? 'track.php' : 'register.php'; ?>" class="btn btn-primary btn-book">
                                        <i class="fas fa-user-plus"></i> Get Started
                                    </a>
                                <?php endif; ?>
                            </div>
                            
                        </div>
                    </div>
                    
                    <?php endforeach; ?>
                </div>
                
            <?php endif; ?>
            
        </div>
    </section>
    
    <!-- Why Choose Us Section -->
    <section class="why-choose-section py-5">
        <div class="container">
            <div class="row justify-content-center text-center mb-5">
                <div class="col-lg-8">
                    <h2 class="section-title" data-aos="fade-up">Why Choose Our Services?</h2>
                    <p class="section-subtitle" data-aos="fade-up" data-aos-delay="100">
                        We provide the best courier solutions with professional handling and timely delivery
                    </p>
                </div>
            </div>
            
            <div class="row g-4">
                <div class="col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="0">
                    <div class="benefit-card glass-card text-center h-100">
                        <div class="benefit-icon">
                            <i class="fas fa-shield-halved"></i>
                        </div>
                        <h5>Secure Handling</h5>
                        <p>Your packages are handled with utmost care and security throughout the journey</p>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="100">
                    <div class="benefit-card glass-card text-center h-100">
                        <div class="benefit-icon">
                            <i class="fas fa-location-dot"></i>
                        </div>
                        <h5>Real-Time Tracking</h5>
                        <p>Track your shipments in real-time with our advanced tracking system</p>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="200">
                    <div class="benefit-card glass-card text-center h-100">
                        <div class="benefit-icon">
                            <i class="fas fa-headset"></i>
                        </div>
                        <h5>24/7 Support</h5>
                        <p>Our dedicated support team is available round the clock to assist you</p>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="300">
                    <div class="benefit-card glass-card text-center h-100">
                        <div class="benefit-icon">
                            <i class="fas fa-tag"></i>
                        </div>
                        <h5>Affordable Rates</h5>
                        <p>Competitive pricing with no hidden charges for all our services</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- CTA Section -->
    <section class="cta-section py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="cta-card glass-card text-center" data-aos="zoom-in">
                        <h2 class="cta-title">Ready to Ship Your Package?</h2>
                        <p class="cta-text">Join thousands of satisfied customers who trust us for their delivery needs</p>
                        <div class="cta-buttons">
                            <?php if (isLoggedIn() && isCustomer()): ?>
                                <a href="customer/book-courier.php" class="btn btn-primary btn-lg">
                                    <i class="fas fa-paper-plane"></i> Book a Courier
                                </a>
                                <a href="customer/track-courier.php" class="btn btn-outline-light btn-lg">
                                    <i class="fas fa-location-dot"></i> Track Shipment
                                </a>
                            <?php elseif (isLoggedIn()): ?>
                                <a href="<?php echo strtolower($_SESSION['role']); ?>/dashboard.php" class="btn btn-primary btn-lg">
                                    <i class="fas fa-tachometer-alt"></i> Go to Dashboard
                                </a>
                            <?php else: ?>
                                <a href="register.php" class="btn btn-primary btn-lg">
                                    <i class="fas fa-user-plus"></i> Get Started Free
                                </a>
                                <a href="login.php" class="btn btn-outline-light btn-lg">
                                    <i class="fas fa-sign-in-alt"></i> Sign In
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <?php include 'includes/footer.php'; ?>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- AOS Animation Library -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    
    <!-- Custom JS -->
    <script src="assets/js/services.js"></script>
    
    <!-- Include NLP Chat Widget -->
    <?php include 'includes/nlp-chat-widget.php'; ?>
    
</body>
</html>
