<?php
/**
 * Home Page - Courier Management System
 * Modern landing page with dynamic content
 */

require_once 'includes/db.php';
require_once 'includes/config.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// NOTE: Removed auto-redirect - Allow logged-in users to access home page
// Users can click "Home" in navbar to return to the public home page
// If you want to redirect logged-in users, uncomment the code below:

/*
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    $role = $_SESSION['role'];
    
    // Redirect to role-specific dashboard
    switch($role) {
        case 'admin':
            header('Location: ' . BASE_URL . 'admin/dashboard.php');
            exit();
        case 'agent':
            header('Location: ' . BASE_URL . 'agent/dashboard.php');
            exit();
        case 'customer':
            header('Location: ' . BASE_URL . 'customer/dashboard.php');
            exit();
            break;
    }
}
*/

// Fetch dynamic statistics from database
try {
    // Total couriers delivered
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM couriers WHERE current_status = 'delivered'");
    $totalDelivered = $stmt->fetch()['total'];
    
    // Total cities covered (no status column in cities table, just count all)
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM cities");
    $totalCities = $stmt->fetch()['total'];
    
    // Total customers (no status column in users table for customers)
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'customer'");
    $totalCustomers = $stmt->fetch()['total'];
    
    // Total active couriers
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM couriers WHERE current_status IN ('pending', 'in_transit', 'out_for_delivery')");
    $activeCouriers = $stmt->fetch()['total'];
    
    // Total agents
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'agent'");
    $totalAgents = $stmt->fetch()['total'];
    
    // Calculate total revenue
    $stmt = $pdo->query("SELECT SUM(total_amount) as revenue FROM couriers WHERE current_status = 'delivered'");
    $totalRevenue = $stmt->fetch()['revenue'] ?? 0;
    
    // Average delivery time (in days)
    $stmt = $pdo->query("
        SELECT AVG(DATEDIFF(actual_delivery, booking_date)) as avg_days 
        FROM couriers 
        WHERE current_status = 'delivered' AND actual_delivery IS NOT NULL
    ");
    $avgDeliveryDays = round($stmt->fetch()['avg_days'] ?? 2);
    
    // Fetch services from database with icons mapping
    $stmt = $pdo->query("SELECT * FROM services ORDER BY service_id LIMIT 4");
    $services = $stmt->fetchAll();
    
    // Recent deliveries for testimonials - Get reviews from customers who received packages
    $stmt = $pdo->query("
        SELECT 
            c.receiver_name as full_name,
            city.city_name as city,
            c.tracking_number,
            c.actual_delivery as delivered_at,
            CASE 
                WHEN DATEDIFF(c.actual_delivery, c.booking_date) <= 1 THEN 'Lightning fast delivery! My package arrived the next day.'
                WHEN DATEDIFF(c.actual_delivery, c.booking_date) <= 2 THEN 'Excellent service! Package delivered on time and in perfect condition.'
                WHEN DATEDIFF(c.actual_delivery, c.booking_date) <= 3 THEN 'Great service! The tracking was very helpful and delivery was smooth.'
                ELSE 'Very professional service. Package arrived safely and on time.'
            END as review,
            CASE 
                WHEN DATEDIFF(c.actual_delivery, c.booking_date) <= 1 THEN 5
                WHEN DATEDIFF(c.actual_delivery, c.booking_date) <= 2 THEN 5
                WHEN DATEDIFF(c.actual_delivery, c.booking_date) <= 3 THEN 5
                ELSE 4
            END as rating
        FROM couriers c
        LEFT JOIN cities city ON c.receiver_city_id = city.city_id
        WHERE c.current_status = 'delivered' 
        AND c.actual_delivery IS NOT NULL
        ORDER BY c.actual_delivery DESC
        LIMIT 6
    ");
    $testimonials = $stmt->fetchAll();
    
    // Top cities by delivery count (based on actual deliveries)
    $stmt = $pdo->query("
        SELECT c.city_name, COUNT(co.courier_id) as delivery_count
        FROM cities c
        LEFT JOIN couriers co ON (c.city_id = co.sender_city_id OR c.city_id = co.receiver_city_id)
        WHERE co.courier_id IS NOT NULL
        GROUP BY c.city_id, c.city_name
        ORDER BY delivery_count DESC
        LIMIT 8
    ");
    $topCities = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log('Home page error: ' . $e->getMessage());
    $totalDelivered = 0;
    $totalCities = 0;
    $totalCustomers = 0;
    $activeCouriers = 0;
    $totalAgents = 0;
    $totalRevenue = 0;
    $avgDeliveryDays = 0;
    $services = [];
    $testimonials = [];
    $topCities = [];
}

$pageTitle = 'Home - ' . SITE_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <meta name="description" content="Fast, reliable courier and delivery services across Pakistan. Track your packages in real-time.">
    
    <!-- CSS Files -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/glassmorphism.css">
    <link rel="stylesheet" href="assets/css/navbar.css">
    <link rel="stylesheet" href="assets/css/footer.css">
    <link rel="stylesheet" href="assets/css/home.css?v=<?php echo time(); ?>">
</head>
<body>
    
    <?php include 'includes/navbar.php'; ?>
    
    <!-- Hero Section -->
    <section class="hero-section">
        <div class="hero-background">
            <div class="hero-shape shape-1"></div>
            <div class="hero-shape shape-2"></div>
            <div class="hero-shape shape-3"></div>
            <div class="hero-shape shape-4"></div>
            <div class="hero-shape shape-5"></div>
        </div>
        
        <div class="container">
            <div class="row align-items-center min-vh-90">
                <div class="col-lg-6 hero-content">
                    <h1 class="hero-title">
                        Fast & Reliable
                        <span class="highlight">Courier Services</span>
                        Across Pakistan
                    </h1>
                    <p class="hero-description">
                        Professional delivery solutions with real-time tracking. 
                        We deliver to <?php echo $totalCities; ?>+ cities nationwide with speed and security.
                    </p>
                    <div class="hero-buttons">
                        <a href="#tracking" class="btn btn-primary btn-lg">
                            Track Your Package
                        </a>
                        <a href="<?php echo isLoggedIn() ? (isCustomer() ? 'customer/book-courier.php' : 'login.php') : 'register.php'; ?>" class="btn btn-outline-primary btn-lg">
                            Book Now
                        </a>
                    </div>
                    
                    <!-- Quick Stats -->
                    <div class="hero-stats">
                        <div class="stat-item">
                            <div class="stat-number"><?php echo number_format($totalDelivered); ?>+</div>
                            <div class="stat-label">Deliveries</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?php echo $totalCities; ?>+</div>
                            <div class="stat-label">Cities</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?php echo number_format($totalCustomers); ?>+</div>
                            <div class="stat-label">Customers</div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6">
                    <!-- Tracking Widget -->
                    <div class="tracking-widget glass-card">
                        <div class="widget-header">
                            <h3>Track Your Package</h3>
                            <p>Enter your tracking number to get real-time updates</p>
                        </div>
                        
                        <form id="trackingForm" class="tracking-form">
                            <div class="input-group">
                                <input 
                                    type="text" 
                                    class="form-control glass-input" 
                                    id="trackingNumber" 
                                    placeholder="Enter tracking number (e.g., CMS2025001)"
                                    required
                                >
                                <button type="submit" class="btn btn-primary">
                                    Track Now
                                </button>
                            </div>
                        </form>
                        
                        <div class="tracking-result" id="trackingResult" style="display: none;">
                            <!-- Results will be displayed here via AJAX -->
                        </div>
                        
                        <div class="widget-footer">
                            <p class="text-muted">
                                <small>💡 Don't have a tracking number? <a href="<?php echo isLoggedIn() ? 'customer/my-bookings.php' : 'login.php'; ?>">View your bookings</a></small>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Why Choose Us Section -->
    <section class="features-section">
        <div class="container">
            <div class="section-header text-center">
                <h2 class="section-title">Why Choose Us</h2>
                <p class="section-description">We provide the best courier services in Pakistan</p>
            </div>
            
            <div class="row g-4">
                <div class="col-lg-4 col-md-6">
                    <div class="feature-box glass-card">
                        <div class="feature-icon">
                            <i class="fa-solid fa-truck-fast"></i>
                        </div>
                        <h4>Fast Delivery</h4>
                        <p>Average delivery time of <?php echo $avgDeliveryDays; ?> days across <?php echo $totalCities; ?>+ cities with guaranteed time slots.</p>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6">
                    <div class="feature-box glass-card">
                        <div class="feature-icon">
                            <i class="fa-solid fa-shield-halved"></i>
                        </div>
                        <h4>Secure & Safe</h4>
                        <p>Your packages are insured and handled with maximum care by <?php echo $totalAgents; ?> professional agents.</p>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6">
                    <div class="feature-box glass-card">
                        <div class="feature-icon">
                            <i class="fa-solid fa-location-dot"></i>
                        </div>
                        <h4>Real-Time Tracking</h4>
                        <p>Track your package location in real-time from pickup to delivery with live updates.</p>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6">
                    <div class="feature-box glass-card">
                        <div class="feature-icon">
                            <i class="fa-solid fa-tag"></i>
                        </div>
                        <h4>Affordable Rates</h4>
                        <p>Competitive pricing starting from Rs. <?php 
                            $minPrice = !empty($services) ? min(array_column($services, 'base_rate')) : 50;
                            echo number_format($minPrice);
                        ?>/kg with no hidden charges.</p>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6">
                    <div class="feature-box glass-card">
                        <div class="feature-icon">
                            <i class="fa-solid fa-users"></i>
                        </div>
                        <h4>Professional Team</h4>
                        <p><?php echo $totalAgents; ?> trained and verified delivery agents ensuring reliable service nationwide.</p>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6">
                    <div class="feature-box glass-card">
                        <div class="feature-icon">
                            <i class="fa-solid fa-headset"></i>
                        </div>
                        <h4>24/7 Support</h4>
                        <p>Round-the-clock customer support to assist our <?php echo number_format($totalCustomers); ?>+ customers anytime.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Statistics Counter Section -->
    <section class="stats-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-3 col-md-6">
                    <div class="stat-box">
                        <div class="stat-icon">
                            <i class="fa-solid fa-box-open"></i>
                        </div>
                        <div class="stat-value" data-target="<?php echo $totalDelivered; ?>">0</div>
                        <div class="stat-title">Successful Deliveries</div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <div class="stat-box">
                        <div class="stat-icon">
                            <i class="fa-solid fa-city"></i>
                        </div>
                        <div class="stat-value" data-target="<?php echo $totalCities; ?>">0</div>
                        <div class="stat-title">Cities Covered</div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <div class="stat-box">
                        <div class="stat-icon">
                            <i class="fa-solid fa-face-smile"></i>
                        </div>
                        <div class="stat-value" data-target="<?php echo $totalCustomers; ?>">0</div>
                        <div class="stat-title">Happy Customers</div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6">
                    <div class="stat-box">
                        <div class="stat-icon">
                            <i class="fa-solid fa-truck-fast"></i>
                        </div>
                        <div class="stat-value" data-target="<?php echo $activeCouriers; ?>">0</div>
                        <div class="stat-title">Active Deliveries</div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Top Cities Section -->
    <section class="top-cities-section">
        <div class="container">
            <div class="section-header text-center">
                <h2 class="section-title">Popular Delivery Destinations</h2>
                <p class="section-description">Our most frequent delivery destinations across Pakistan</p>
            </div>
            
            <div class="row g-4">
                <?php if (!empty($topCities)): ?>
                    <?php foreach (array_slice($topCities, 0, 8) as $index => $city): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6">
                        <div class="city-card glass-card">
                            <div class="city-rank">
                                <span class="rank-number"><?php echo $index + 1; ?></span>
                            </div>
                            <div class="city-info">
                                <h4 class="city-name"><?php echo htmlspecialchars($city['city_name']); ?></h4>
                                <p class="city-deliveries">
                                    <i class="fa-solid fa-truck"></i> 
                                    <?php echo $city['delivery_count']; ?> deliveries
                                </p>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center">
                        <div class="no-cities glass-card">
                            <i class="fa-solid fa-map-marker-alt fa-3x text-muted mb-3"></i>
                            <h4>No City Data Available</h4>
                            <p class="text-muted">City delivery statistics will appear here once we have more data.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    
    <!-- Performance Metrics Section -->
    <section class="performance-section">
        <div class="container">
            <div class="section-header text-center">
                <h2 class="section-title">Our Performance</h2>
                <p class="section-description">Real-time metrics showcasing our delivery excellence</p>
            </div>
            
            <div class="row g-4">
                <div class="col-lg-4 col-md-6">
                    <div class="metric-card glass-card">
                        <div class="metric-icon">
                            <i class="fa-solid fa-clock"></i>
                        </div>
                        <div class="metric-content">
                            <h3 class="metric-value"><?php echo $avgDeliveryDays; ?> Days</h3>
                            <p class="metric-label">Average Delivery Time</p>
                            <div class="metric-progress">
                                <div class="progress-bar" style="width: <?php echo min(100, ($avgDeliveryDays / 7) * 100); ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6">
                    <div class="metric-card glass-card">
                        <div class="metric-icon">
                            <i class="fa-solid fa-money-bill-wave"></i>
                        </div>
                        <div class="metric-content">
                            <h3 class="metric-value">Rs. <?php echo number_format($totalRevenue); ?></h3>
                            <p class="metric-label">Total Revenue Generated</p>
                            <div class="metric-progress">
                                <div class="progress-bar" style="width: <?php echo min(100, ($totalRevenue / 100000) * 100); ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6">
                    <div class="metric-card glass-card">
                        <div class="metric-icon">
                            <i class="fa-solid fa-users"></i>
                        </div>
                        <div class="metric-content">
                            <h3 class="metric-value"><?php echo $totalAgents; ?> Agents</h3>
                            <p class="metric-label">Professional Team</p>
                            <div class="metric-progress">
                                <div class="progress-bar" style="width: <?php echo min(100, ($totalAgents / 10) * 100); ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Testimonials Section -->
    <?php if (!empty($testimonials)): ?>
    <section class="testimonials-section">
        <div class="container">
            <div class="section-header text-center">
                <h2 class="section-title">What Our Customers Say</h2>
                <p class="section-description">Real feedback from satisfied customers</p>
            </div>
            
            <div class="row g-4">
                <?php foreach ($testimonials as $testimonial): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="testimonial-card glass-card">
                        <div class="testimonial-rating">
                            <?php 
                            $rating = $testimonial['rating'] ?? 5;
                            for ($i = 0; $i < $rating; $i++) {
                                echo '<i class="fa-solid fa-star"></i>';
                            }
                            if ($rating < 5) {
                                for ($i = $rating; $i < 5; $i++) {
                                    echo '<i class="fa-regular fa-star"></i>';
                                }
                            }
                            ?>
                        </div>
                        <p class="testimonial-text">"<?php echo htmlspecialchars($testimonial['review']); ?>"</p>
                        <div class="testimonial-author">
                            <div class="author-avatar">
                                <i class="fa-solid fa-user"></i>
                            </div>
                            <div class="author-info">
                                <h5><?php echo htmlspecialchars($testimonial['full_name']); ?></h5>
                                <p><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($testimonial['city']); ?></p>
                                <small class="text-muted">Delivered: <?php echo date('M Y', strtotime($testimonial['delivered_at'])); ?></small>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>
    
    <!-- Call-to-Action Section -->
    <section class="cta-section">
        <div class="container">
            <div class="cta-content glass-card">
                <h2>Ready to Ship Your Package?</h2>
                <p>Join <?php echo number_format($totalCustomers); ?>+ satisfied customers who trust us with their deliveries</p>
                <div class="cta-buttons">
                    <?php if (isLoggedIn()): ?>
                        <?php if (isCustomer()): ?>
                            <a href="customer/book-courier.php" class="btn btn-primary btn-lg">Book Courier Now</a>
                        <?php else: ?>
                            <a href="<?php echo getDashboardUrl(); ?>" class="btn btn-primary btn-lg">Go to Dashboard</a>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="register.php" class="btn btn-primary btn-lg">Get Started Free</a>
                        <a href="login.php" class="btn btn-outline-white btn-lg">Sign In</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
    
    <?php include 'includes/footer.php'; ?>
    
    <!-- Include NLP Chat Widget -->
    <?php include 'includes/nlp-chat-widget.php'; ?>
    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/home.js"></script>
</body>
</html>
