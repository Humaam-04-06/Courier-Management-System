<?php
/**
 * Contact Page - Courier Management System
 * Get in touch with us
 * 100% Dynamic Data from Database
 * Fully Responsive Design
 */

// Start session and include required files
session_start();
require_once 'includes/db.php';
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Page title
$page_title = "Contact Us - Get in Touch with Our Team";

// Initialize variables
$success_message = '';
$error_message = '';
$form_data = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_contact'])) {
    // Get and sanitize form data
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    // Store form data for repopulation on error
    $form_data = compact('full_name', 'email', 'phone', 'subject', 'message');
    
    // Validation
    $errors = [];
    
    if (empty($full_name)) {
        $errors[] = "Full name is required";
    } elseif (strlen($full_name) < 3) {
        $errors[] = "Full name must be at least 3 characters";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (!empty($phone)) {
        // Validate Pakistani phone format
        $phone_clean = preg_replace('/[^0-9+]/', '', $phone);
        if (strlen($phone_clean) < 10) {
            $errors[] = "Invalid phone number";
        }
    }
    
    if (empty($subject)) {
        $errors[] = "Subject is required";
    } elseif (strlen($subject) < 5) {
        $errors[] = "Subject must be at least 5 characters";
    }
    
    if (empty($message)) {
        $errors[] = "Message is required";
    } elseif (strlen($message) < 20) {
        $errors[] = "Message must be at least 20 characters";
    }
    
    // If no errors, insert into database
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO contact_submissions 
                (full_name, email, phone, subject, message, ip_address, user_agent) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
            
            $stmt->execute([
                $full_name,
                $email,
                $phone,
                $subject,
                $message,
                $ip_address,
                $user_agent
            ]);
            
            $success_message = "Thank you for contacting us! We'll get back to you within 24 hours.";
            $form_data = []; // Clear form data on success
            
        } catch (PDOException $e) {
            error_log("Contact form error: " . $e->getMessage());
            $errors[] = "An error occurred. Please try again later.";
        }
    }
    
    if (!empty($errors)) {
        $error_message = implode('<br>', $errors);
    }
}

// Fetch contact information
try {
    // Get company contacts
    $contacts_stmt = $pdo->query("
        SELECT contact_type, contact_label, contact_value, icon, is_primary
        FROM company_contacts
        WHERE is_active = 1
        ORDER BY display_order ASC
    ");
    $contacts = $contacts_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Group contacts by type
    $grouped_contacts = [];
    foreach ($contacts as $contact) {
        $grouped_contacts[$contact['contact_type']][] = $contact;
    }
    
    // Get office locations
    $offices_stmt = $pdo->query("
        SELECT 
            o.office_id,
            o.office_name,
            o.address,
            o.phone,
            o.email,
            o.opening_hours,
            o.map_latitude,
            o.map_longitude,
            o.is_headquarters,
            c.city_name
        FROM company_offices o
        LEFT JOIN cities c ON o.city_id = c.city_id
        WHERE o.is_active = 1
        ORDER BY o.display_order ASC
    ");
    $offices = $offices_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get social links
    $social_stmt = $pdo->query("
        SELECT platform_name, platform_url, icon
        FROM social_links
        WHERE is_active = 1
        ORDER BY display_order ASC
    ");
    $social_links = $social_stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("Contact page data error: " . $e->getMessage());
    $contacts = [];
    $grouped_contacts = [];
    $offices = [];
    $social_links = [];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Contact us for courier services, customer support, and business inquiries. Available 24/7 across Pakistan.">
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
    <link rel="stylesheet" href="assets/css/contact.css">
</head>
<body>
    
    <?php include 'includes/navbar.php'; ?>
    
    <!-- Hero Section -->
    <section class="contact-hero">
        <div class="hero-overlay"></div>
        <div class="container">
            <div class="row justify-content-center text-center">
                <div class="col-lg-8">
                    <h1 class="hero-title" data-aos="fade-up">Get in Touch</h1>
                    <p class="hero-subtitle" data-aos="fade-up" data-aos-delay="100">
                        We're here to help! Reach out to us for any queries, support, or business inquiries
                    </p>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Contact Info Cards -->
    <section class="contact-info-section py-5">
        <div class="container">
            <div class="row g-4">
                
                <!-- Phone Contacts -->
                <?php if (isset($grouped_contacts['phone'])): ?>
                    <div class="col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="0">
                        <div class="contact-info-card glass-card h-100">
                            <div class="info-icon">
                                <i class="fas fa-phone-alt"></i>
                            </div>
                            <h4>Call Us</h4>
                            <?php foreach ($grouped_contacts['phone'] as $phone): ?>
                                <p class="contact-detail">
                                    <strong><?php echo htmlspecialchars($phone['contact_label']); ?>:</strong><br>
                                    <a href="tel:<?php echo htmlspecialchars($phone['contact_value']); ?>">
                                        <?php echo htmlspecialchars($phone['contact_value']); ?>
                                    </a>
                                </p>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Email Contacts -->
                <?php if (isset($grouped_contacts['email'])): ?>
                    <div class="col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="100">
                        <div class="contact-info-card glass-card h-100">
                            <div class="info-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <h4>Email Us</h4>
                            <?php foreach ($grouped_contacts['email'] as $email): ?>
                                <p class="contact-detail">
                                    <strong><?php echo htmlspecialchars($email['contact_label']); ?>:</strong><br>
                                    <a href="mailto:<?php echo htmlspecialchars($email['contact_value']); ?>">
                                        <?php echo htmlspecialchars($email['contact_value']); ?>
                                    </a>
                                </p>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- WhatsApp Contact -->
                <?php if (isset($grouped_contacts['whatsapp'])): ?>
                    <div class="col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="200">
                        <div class="contact-info-card glass-card h-100">
                            <div class="info-icon whatsapp">
                                <i class="fab fa-whatsapp"></i>
                            </div>
                            <h4>WhatsApp</h4>
                            <?php foreach ($grouped_contacts['whatsapp'] as $whatsapp): ?>
                                <p class="contact-detail">
                                    <strong><?php echo htmlspecialchars($whatsapp['contact_label']); ?>:</strong><br>
                                    <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $whatsapp['contact_value']); ?>" target="_blank">
                                        <?php echo htmlspecialchars($whatsapp['contact_value']); ?>
                                    </a>
                                </p>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Address -->
                <?php if (isset($grouped_contacts['address'])): ?>
                    <div class="col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="300">
                        <div class="contact-info-card glass-card h-100">
                            <div class="info-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <h4>Visit Us</h4>
                            <?php foreach ($grouped_contacts['address'] as $address): ?>
                                <p class="contact-detail">
                                    <strong><?php echo htmlspecialchars($address['contact_label']); ?>:</strong><br>
                                    <?php echo nl2br(htmlspecialchars($address['contact_value'])); ?>
                                </p>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                
            </div>
        </div>
    </section>
    
    <!-- Contact Form & Map Section -->
    <section class="contact-form-section py-5">
        <div class="container">
            <div class="row g-5">
                
                <!-- Contact Form -->
                <div class="col-lg-6" data-aos="fade-right">
                    <div class="form-wrapper glass-card">
                        <h2 class="section-title">Send Us a Message</h2>
                        <p class="section-subtitle">Fill out the form below and we'll get back to you within 24 hours</p>
                        
                        <?php if ($success_message): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($error_message): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="" id="contactForm" class="contact-form" novalidate>
                            
                            <div class="mb-4">
                                <label for="full_name" class="form-label">
                                    <i class="fas fa-user"></i> Full Name <span class="text-danger">*</span>
                                </label>
                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                       value="<?php echo htmlspecialchars($form_data['full_name'] ?? ''); ?>" 
                                       placeholder="Enter your full name" required>
                                <div class="invalid-feedback">Please enter your full name (minimum 3 characters)</div>
                            </div>
                            
                            <div class="mb-4">
                                <label for="email" class="form-label">
                                    <i class="fas fa-envelope"></i> Email Address <span class="text-danger">*</span>
                                </label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($form_data['email'] ?? ''); ?>" 
                                       placeholder="your.email@example.com" required>
                                <div class="invalid-feedback">Please enter a valid email address</div>
                            </div>
                            
                            <div class="mb-4">
                                <label for="phone" class="form-label">
                                    <i class="fas fa-phone"></i> Phone Number (Optional)
                                </label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($form_data['phone'] ?? ''); ?>" 
                                       placeholder="+92-XXX-XXXXXXX">
                                <small class="form-text text-muted">Format: +92-XXX-XXXXXXX</small>
                            </div>
                            
                            <div class="mb-4">
                                <label for="subject" class="form-label">
                                    <i class="fas fa-tag"></i> Subject <span class="text-danger">*</span>
                                </label>
                                <input type="text" class="form-control" id="subject" name="subject" 
                                       value="<?php echo htmlspecialchars($form_data['subject'] ?? ''); ?>" 
                                       placeholder="Brief subject of your message" required>
                                <div class="invalid-feedback">Please enter a subject (minimum 5 characters)</div>
                            </div>
                            
                            <div class="mb-4">
                                <label for="message" class="form-label">
                                    <i class="fas fa-comment-dots"></i> Message <span class="text-danger">*</span>
                                </label>
                                <textarea class="form-control" id="message" name="message" rows="6" 
                                          placeholder="Type your message here..." required><?php echo htmlspecialchars($form_data['message'] ?? ''); ?></textarea>
                                <div class="invalid-feedback">Please enter your message (minimum 20 characters)</div>
                                <small class="form-text text-muted"><span id="charCount">0</span> / 500 characters</small>
                            </div>
                            
                            <button type="submit" name="submit_contact" class="btn btn-primary btn-lg w-100">
                                <i class="fas fa-paper-plane"></i> Send Message
                            </button>
                            
                        </form>
                    </div>
                </div>
                
                <!-- Office Locations -->
                <div class="col-lg-6" data-aos="fade-left">
                    <div class="offices-wrapper">
                        <h2 class="section-title">Our Offices</h2>
                        <p class="section-subtitle mb-4">Visit us at any of our locations across Pakistan</p>
                        
                        <?php if (!empty($offices)): ?>
                            <div class="offices-list">
                                <?php foreach ($offices as $index => $office): ?>
                                    <div class="office-card glass-card mb-3" data-aos="fade-up" data-aos-delay="<?php echo $index * 100; ?>">
                                        <div class="office-header">
                                            <h5 class="office-name">
                                                <?php if ($office['is_headquarters']): ?>
                                                    <i class="fas fa-crown text-warning"></i>
                                                <?php else: ?>
                                                    <i class="fas fa-building"></i>
                                                <?php endif; ?>
                                                <?php echo htmlspecialchars($office['office_name']); ?>
                                            </h5>
                                            <span class="office-city">
                                                <i class="fas fa-map-marker-alt"></i> 
                                                <?php echo htmlspecialchars($office['city_name']); ?>
                                            </span>
                                        </div>
                                        
                                        <div class="office-details">
                                            <p class="office-address">
                                                <i class="fas fa-location-dot"></i>
                                                <?php echo htmlspecialchars($office['address']); ?>
                                            </p>
                                            
                                            <?php if ($office['phone']): ?>
                                                <p class="office-contact">
                                                    <i class="fas fa-phone"></i>
                                                    <a href="tel:<?php echo htmlspecialchars($office['phone']); ?>">
                                                        <?php echo htmlspecialchars($office['phone']); ?>
                                                    </a>
                                                </p>
                                            <?php endif; ?>
                                            
                                            <?php if ($office['email']): ?>
                                                <p class="office-contact">
                                                    <i class="fas fa-envelope"></i>
                                                    <a href="mailto:<?php echo htmlspecialchars($office['email']); ?>">
                                                        <?php echo htmlspecialchars($office['email']); ?>
                                                    </a>
                                                </p>
                                            <?php endif; ?>
                                            
                                            <p class="office-hours">
                                                <i class="fas fa-clock"></i>
                                                <?php echo htmlspecialchars($office['opening_hours']); ?>
                                            </p>
                                            
                                            <?php if ($office['map_latitude'] && $office['map_longitude']): ?>
                                                <a href="https://www.google.com/maps?q=<?php echo $office['map_latitude']; ?>,<?php echo $office['map_longitude']; ?>" 
                                                   target="_blank" class="btn btn-sm btn-outline-primary mt-2">
                                                    <i class="fas fa-map"></i> Get Directions
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i> Office locations will be updated soon.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
            </div>
        </div>
    </section>
    
    <!-- Social Media Section -->
    <?php if (!empty($social_links)): ?>
    <section class="social-section py-5">
        <div class="container">
            <div class="row justify-content-center text-center">
                <div class="col-lg-8" data-aos="fade-up">
                    <h2 class="section-title">Connect With Us</h2>
                    <p class="section-subtitle mb-4">Follow us on social media for updates and news</p>
                    
                    <div class="social-links-1">
                        <?php foreach ($social_links as $social): ?>
                            <a href="<?php echo htmlspecialchars($social['platform_url']); ?>" 
                               target="_blank" 
                               rel="noopener noreferrer"
                               class="social-link-1"
                               data-bs-toggle="tooltip"
                               title="Follow us on <?php echo htmlspecialchars($social['platform_name']); ?>">
                                <i class="fab fa-<?php echo htmlspecialchars($social['icon']); ?>"></i>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>
    
    <!-- FAQ Section -->
    <section id="faq" class="faq-section py-5">
        <div class="container">
            <div class="row justify-content-center text-center mb-5">
                <div class="col-lg-8" data-aos="fade-up">
                    <h2 class="section-title">Frequently Asked Questions</h2>
                    <p class="section-subtitle">Quick answers to common questions</p>
                </div>
            </div>
            
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="accordion" id="faqAccordion" data-aos="fade-up" data-aos-delay="100">
                        
                        <div class="accordion-item glass-card mb-3">
                            <h3 class="accordion-header">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                    <i class="fas fa-question-circle me-2"></i>
                                    What are your business hours?
                                </button>
                            </h3>
                            <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Our main office operates Monday to Saturday, 9:00 AM - 7:00 PM. Customer support is available 24/7 via phone and WhatsApp for urgent inquiries.
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item glass-card mb-3">
                            <h3 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                    <i class="fas fa-question-circle me-2"></i>
                                    How quickly will you respond to my inquiry?
                                </button>
                            </h3>
                            <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    We aim to respond to all inquiries within 24 hours during business days. Urgent matters are typically addressed within 2-4 hours.
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item glass-card mb-3">
                            <h3 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                    <i class="fas fa-question-circle me-2"></i>
                                    Can I visit your office without an appointment?
                                </button>
                            </h3>
                            <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Yes, you can visit any of our offices during business hours. However, we recommend calling ahead to ensure the relevant staff member is available to assist you.
                                </div>
                            </div>
                        </div>
                        
                        <div class="accordion-item glass-card">
                            <h3 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">
                                    <i class="fas fa-question-circle me-2"></i>
                                    Do you provide customer support in Urdu?
                                </button>
                            </h3>
                            <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Yes! Our customer support team is fluent in both English and Urdu. Feel free to communicate in whichever language you're most comfortable with.
                                </div>
                            </div>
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
    <script src="assets/js/contact.js"></script>
    
    <!-- Include NLP Chat Widget -->
    <?php include 'includes/nlp-chat-widget.php'; ?>
    
</body>
</html>
