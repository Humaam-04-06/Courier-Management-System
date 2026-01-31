<?php
/**
 * Customer Book Courier
 * Professional courier booking form with auto-calculation and validation
 */

require_once '../includes/db.php';
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/email-functions.php';

// Check if user is logged in and is a customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header('Location: ../login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];
$email = $_SESSION['email'];

// Get customer details (sender info)
$stmt = $pdo->prepare("
    SELECT c.*, u.phone, ci.city_name, ci.city_id
    FROM customers c
    JOIN users u ON c.user_id = u.user_id
    LEFT JOIN cities ci ON c.city_id = ci.city_id
    WHERE c.user_id = ?
");
$stmt->execute([$user_id]);
$customer = $stmt->fetch();
$customer_id = $customer['customer_id'] ?? null;

// Get all cities for dropdown
$cities = getAllCities();

// Get all services
$services = getAllServices();

// Initialize variables
$errors = [];
$success = false;
$tracking_number = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Sanitize inputs
    $receiver_name = trim($_POST['receiver_name'] ?? '');
    $receiver_phone = trim($_POST['receiver_phone'] ?? '');
    $receiver_email = trim($_POST['receiver_email'] ?? '');
    $receiver_address = trim($_POST['receiver_address'] ?? '');
    $receiver_city_id = intval($_POST['receiver_city_id'] ?? 0);
    
    $weight = floatval($_POST['weight'] ?? 0);
    $length = floatval($_POST['length'] ?? 0);
    $width = floatval($_POST['width'] ?? 0);
    $height = floatval($_POST['height'] ?? 0);
    $package_type = trim($_POST['package_type'] ?? 'Package');
    $description = trim($_POST['description'] ?? '');
    $is_fragile = isset($_POST['is_fragile']) ? 1 : 0;
    $has_insurance = isset($_POST['has_insurance']) ? 1 : 0;
    
    $service_id = intval($_POST['service_id'] ?? 0);
    $payment_method = trim($_POST['payment_method'] ?? 'cash');
    
    // Validation
    if (empty($receiver_name) || strlen($receiver_name) < 3) {
        $errors[] = "Receiver name must be at least 3 characters.";
    }
    
    if (empty($receiver_phone)) {
        $errors[] = "Receiver phone number is required.";
    }
    
    if (empty($receiver_address) || strlen($receiver_address) < 10) {
        $errors[] = "Receiver address must be at least 10 characters.";
    }
    
    if ($receiver_city_id <= 0) {
        $errors[] = "Please select a receiver city.";
    }
    
    if ($weight <= 0 || $weight > 1000) {
        $errors[] = "Weight must be between 0.1 and 1000 KG.";
    }
    
    if ($service_id <= 0) {
        $errors[] = "Please select a service type.";
    }
    
    // If no errors, create courier
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Generate tracking number
            $tracking_number = generateTrackingNumber();
            
            // Calculate price
            $sender_city_id = $customer['city_id'];
            $price_data = calculateCourierPrice($sender_city_id, $receiver_city_id, $service_id, $weight, $is_fragile, $has_insurance);
            $total_amount = $price_data['total'];
            
            // Get service estimated days
            $stmt = $pdo->prepare("SELECT estimated_days FROM services WHERE service_id = ?");
            $stmt->execute([$service_id]);
            $service = $stmt->fetch();
            $estimated_days = $service['estimated_days'] ?? 3;
            
            // Calculate estimated delivery
            $estimated_delivery = date('Y-m-d H:i:s', strtotime("+$estimated_days days"));
            
            // Insert courier with pending approval
            $stmt = $pdo->prepare("
                INSERT INTO couriers (
                    tracking_number,
                    sender_name, sender_phone, sender_email, sender_address, sender_city_id,
                    receiver_name, receiver_phone, receiver_email, receiver_address, receiver_city_id,
                    weight, length, width, height, package_type, description,
                    service_id, total_amount, paid_amount, payment_status, payment_method,
                    current_status, approval_status, created_by, customer_id,
                    booking_date, estimated_delivery,
                    is_fragile, insurance_value
                ) VALUES (
                    ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?,
                    ?, ?, 0, 'pending', ?,
                    'pending', 'pending_approval', ?, ?,
                    NOW(), ?,
                    ?, ?
                )
            ");
            
            $stmt->execute([
                $tracking_number,
                $full_name, $customer['phone'], $email, $customer['address'], $sender_city_id,
                $receiver_name, $receiver_phone, $receiver_email, $receiver_address, $receiver_city_id,
                $weight, $length, $width, $height, $package_type, $description,
                $service_id, $total_amount, $payment_method,
                $user_id, $customer_id,
                $estimated_delivery,
                $is_fragile, ($has_insurance ? INSURANCE_CHARGE : 0)
            ]);
            
            $courier_id = $pdo->lastInsertId();
            
            // Insert initial tracking record with approval note
            $sender_city_name = $customer['city_name'] ?? 'Unknown';
            $stmt = $pdo->prepare("
                INSERT INTO courier_tracking (courier_id, status, location, remarks, updated_by, created_at)
                VALUES (?, 'pending', ?, 'Booking submitted - Awaiting admin approval', ?, NOW())
            ");
            $stmt->execute([$courier_id, $sender_city_name, $user_id]);
            
            $pdo->commit();
            $success = true;
            
            // Send booking confirmation email (best-effort)
            try {
                @sendBookingConfirmationEmail((int)$courier_id);
            } catch (Throwable $e) {
                // do not block UX
            }
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Failed to create courier booking. Please try again.";
            error_log("Courier creation error: " . $e->getMessage());
        }
    }
}

$page_title = "Book New Courier";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - <?= SITE_NAME ?></title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/glassmorphism.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>navbar.css">
    <link rel="stylesheet" href="../assets/css/dashboard-layout.css">
    <link rel="stylesheet" href="../assets/css/footer.css">
    <link rel="stylesheet" href="../assets/css/book-courier.css">
</head>
<body class="dashboard-layout">
    
    <!-- Include Public Navbar -->
    <?php include '../includes/navbar.php'; ?>
    
    <!-- Include Sidebar -->
    <?php include '../includes/sidebar.php'; ?>
    
    <!-- Include Header -->
    <?php // include '../includes/dashboard-header.php'; ?>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Book Courier Content -->
        <div class="book-wrapper">
        <div class="container">
            
            <!-- Page Header -->
            <div class="page-header">
                <h1 class="page-title">
                    <i class="fas fa-box-open me-3"></i>Book New Courier
                </h1>
                <p class="page-subtitle">Fill in the details below to book your courier shipment</p>
            </div>
            
            <?php if ($success): ?>
            <!-- Success Message -->
            <div class="glass-card success-card">
                <div class="success-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h3>Booking Submitted!</h3>
                <p>Your booking request has been submitted and is waiting for admin approval.</p>
                <div class="alert alert-info mt-3 mb-3">
                    <i class="fas fa-info-circle"></i> 
                    <strong>Status:</strong> Your booking is pending admin approval. You will be notified once it's approved.
                </div>
                <div class="tracking-display">
                    <label>Tracking Number:</label>
                    <div class="tracking-number-box" onclick="copyTracking('<?= $tracking_number ?>')">
                        <i class="fas fa-barcode me-2"></i>
                        <span><?= $tracking_number ?></span>
                        <i class="fas fa-copy ms-2"></i>
                    </div>
                </div>
                <div class="success-actions">
                    <a href="../track.php?tracking=<?= $tracking_number ?>" class="btn btn-primary">
                        <i class="fas fa-location-dot me-2"></i>Track Shipment
                    </a>
                    <a href="my-bookings.php" class="btn btn-outline-primary">
                        <i class="fas fa-list me-2"></i>View All Bookings
                    </a>
                    <a href="book-courier.php" class="btn btn-outline-secondary">
                        <i class="fas fa-plus me-2"></i>Book Another
                    </a>
                </div>
            </div>
            <?php else: ?>
            
            <!-- Booking Form -->
            <form method="POST" action="" id="bookCourierForm" class="needs-validation" novalidate>
                
                <!-- Error Messages -->
                <?php if (!empty($errors)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <div class="row">
                    
                    <!-- Left Column - Main Form -->
                    <div class="col-lg-8 mb-4">
                        
                        <!-- Sender Information (Auto-filled) -->
                        <div class="glass-card mb-4">
                            <div class="card-header-section">
                                <h4 class="section-title">
                                    <i class="fas fa-user me-2"></i>Sender Information
                                </h4>
                                <span class="badge bg-success">Auto-filled from Profile</span>
                            </div>
                            <div class="card-body-section">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Full Name</label>
                                        <input type="text" class="form-control glass-input" value="<?= htmlspecialchars($full_name) ?>" readonly>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Phone Number</label>
                                        <input type="text" class="form-control glass-input" value="<?= htmlspecialchars($customer['phone']) ?>" readonly>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control glass-input" value="<?= htmlspecialchars($email) ?>" readonly>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">City</label>
                                        <input type="text" class="form-control glass-input" value="<?= htmlspecialchars($customer['city_name']) ?>" readonly>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Address</label>
                                        <textarea class="form-control glass-input" rows="2" readonly><?= htmlspecialchars($customer['address']) ?></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Receiver Information -->
                        <div class="glass-card mb-4">
                            <div class="card-header-section">
                                <h4 class="section-title">
                                    <i class="fas fa-user-check me-2"></i>Receiver Information
                                </h4>
                                <span class="badge bg-primary">Required</span>
                            </div>
                            <div class="card-body-section">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">
                                            Full Name <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" class="form-control glass-input" name="receiver_name" 
                                               placeholder="Enter receiver's full name" required 
                                               value="<?= htmlspecialchars($_POST['receiver_name'] ?? '') ?>">
                                        <div class="invalid-feedback">Please enter receiver's name.</div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">
                                            Phone Number <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" class="form-control glass-input" name="receiver_phone" 
                                               placeholder="+92-XXX-XXXXXXX" required 
                                               value="<?= htmlspecialchars($_POST['receiver_phone'] ?? '') ?>">
                                        <div class="invalid-feedback">Please enter receiver's phone.</div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Email (Optional)</label>
                                        <input type="email" class="form-control glass-input" name="receiver_email" 
                                               placeholder="receiver@example.com" 
                                               value="<?= htmlspecialchars($_POST['receiver_email'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">
                                            City <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select glass-input" name="receiver_city_id" id="receiverCity" required>
                                            <option value="">Select destination city</option>
                                            <?php foreach ($cities as $city): ?>
                                                <option value="<?= $city['city_id'] ?>" 
                                                    <?= (isset($_POST['receiver_city_id']) && $_POST['receiver_city_id'] == $city['city_id']) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($city['city_name']) ?> (<?= htmlspecialchars($city['province']) ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="invalid-feedback">Please select a city.</div>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">
                                            Complete Address <span class="text-danger">*</span>
                                        </label>
                                        <textarea class="form-control glass-input" name="receiver_address" rows="3" 
                                                  placeholder="House/Flat No, Street, Area" required><?= htmlspecialchars($_POST['receiver_address'] ?? '') ?></textarea>
                                        <div class="invalid-feedback">Please enter complete address.</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Package Details -->
                        <div class="glass-card mb-4">
                            <div class="card-header-section">
                                <h4 class="section-title">
                                    <i class="fas fa-box me-2"></i>Package Details
                                </h4>
                            </div>
                            <div class="card-body-section">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">
                                            Weight (KG) <span class="text-danger">*</span>
                                        </label>
                                        <input type="number" class="form-control glass-input" name="weight" id="weight" 
                                               placeholder="e.g., 2.5" step="0.1" min="0.1" max="1000" required 
                                               value="<?= htmlspecialchars($_POST['weight'] ?? '') ?>">
                                        <small class="text-muted">Maximum 1000 KG</small>
                                        <div class="invalid-feedback">Please enter package weight.</div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Package Type</label>
                                        <select class="form-select glass-input" name="package_type">
                                            <option value="Package">Package</option>
                                            <option value="Document">Document</option>
                                            <option value="Electronics">Electronics</option>
                                            <option value="Clothing">Clothing</option>
                                            <option value="Food Items">Food Items</option>
                                            <option value="Other">Other</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Length (CM)</label>
                                        <input type="number" class="form-control glass-input" name="length" 
                                               placeholder="Length" step="0.1" min="0" 
                                               value="<?= htmlspecialchars($_POST['length'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Width (CM)</label>
                                        <input type="number" class="form-control glass-input" name="width" 
                                               placeholder="Width" step="0.1" min="0" 
                                               value="<?= htmlspecialchars($_POST['width'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Height (CM)</label>
                                        <input type="number" class="form-control glass-input" name="height" 
                                               placeholder="Height" step="0.1" min="0" 
                                               value="<?= htmlspecialchars($_POST['height'] ?? '') ?>">
                                    </div>
                                    <div class="col-12 mb-3">
                                        <label class="form-label">Description</label>
                                        <textarea class="form-control glass-input" name="description" rows="2" 
                                                  placeholder="Brief description of package contents"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-check glass-checkbox">
                                            <input class="form-check-input" type="checkbox" name="is_fragile" id="isFragile" 
                                                <?= isset($_POST['is_fragile']) ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="isFragile">
                                                <i class="fas fa-wine-glass-crack me-1"></i> Fragile Item
                                                <small class="text-muted d-block">Extra care required (+PKR <?= FRAGILE_CHARGE ?>)</small>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-check glass-checkbox">
                                            <input class="form-check-input" type="checkbox" name="has_insurance" id="hasInsurance" 
                                                <?= isset($_POST['has_insurance']) ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="hasInsurance">
                                                <i class="fas fa-shield-halved me-1"></i> Add Insurance
                                                <small class="text-muted d-block">Coverage protection (+PKR <?= INSURANCE_CHARGE ?>)</small>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                    </div>
                    
                    <!-- Right Column - Service & Summary -->
                    <div class="col-lg-4 mb-4">
                        
                        <!-- Service Selection -->
                        <div class="glass-card mb-4">
                            <div class="card-header-section">
                                <h4 class="section-title">
                                    <i class="fas fa-truck-fast me-2"></i>Service Type
                                </h4>
                            </div>
                            <div class="card-body-section">
                                <?php foreach ($services as $service): ?>
                                <div class="service-option">
                                    <input type="radio" class="btn-check" name="service_id" 
                                           id="service<?= $service['service_id'] ?>" 
                                           value="<?= $service['service_id'] ?>" 
                                           data-base-rate="<?= $service['base_rate'] ?>" 
                                           data-per-kg="<?= $service['rate_per_kg'] ?>" 
                                           data-days="<?= $service['estimated_days'] ?>"
                                           <?= (isset($_POST['service_id']) && $_POST['service_id'] == $service['service_id']) ? 'checked' : '' ?>
                                           required>
                                    <label class="service-label" for="service<?= $service['service_id'] ?>">
                                        <div class="service-header">
                                            <i class="fas fa-<?= $service['icon'] ?>"></i>
                                            <strong><?= htmlspecialchars($service['service_name']) ?></strong>
                                        </div>
                                        <p class="service-desc"><?= htmlspecialchars($service['description']) ?></p>
                                        <div class="service-info">
                                            <span><i class="fas fa-clock me-1"></i><?= $service['estimated_days'] ?> days</span>
                                            <span><i class="fas fa-tag me-1"></i>PKR <?= number_format($service['base_rate'], 0) ?></span>
                                        </div>
                                    </label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- Price Summary -->
                        <div class="glass-card price-summary-card">
                            <div class="card-header-section">
                                <h4 class="section-title">
                                    <i class="fas fa-calculator me-2"></i>Price Summary
                                </h4>
                            </div>
                            <div class="card-body-section">
                                <div class="price-row">
                                    <span>Base Rate:</span>
                                    <strong id="baseRate">PKR 0</strong>
                                </div>
                                <div class="price-row">
                                    <span>Weight Charge:</span>
                                    <strong id="weightCharge">PKR 0</strong>
                                </div>
                                <div class="price-row" id="fragileRow" style="display: none;">
                                    <span>Fragile Charge:</span>
                                    <strong>PKR <?= FRAGILE_CHARGE ?></strong>
                                </div>
                                <div class="price-row" id="insuranceRow" style="display: none;">
                                    <span>Insurance:</span>
                                    <strong id="insuranceCharge">PKR 0</strong>
                                </div>
                                <div class="price-divider"></div>
                                <div class="price-row price-total">
                                    <span>Total Amount:</span>
                                    <strong id="totalAmount">PKR 0</strong>
                                </div>
                                <div class="estimate-delivery">
                                    <i class="fas fa-calendar-check me-2"></i>
                                    <span id="deliveryEstimate">Select service to see estimate</span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Payment Method -->
                        <div class="glass-card mb-4">
                            <div class="card-header-section">
                                <h4 class="section-title">
                                    <i class="fas fa-credit-card me-2"></i>Payment
                                </h4>
                            </div>
                            <div class="card-body-section">
                                <select class="form-select glass-input" name="payment_method" required>
                                    <option value="cash">Cash on Delivery</option>
                                    <option value="online">Online Payment</option>
                                    <option value="bank_transfer">Bank Transfer</option>
                                </select>
                            </div>
                        </div>
                        
                        <!-- Submit Button -->
                        <button type="submit" class="btn btn-primary btn-lg w-100 submit-btn">
                            <i class="fas fa-check-circle me-2"></i>Confirm Booking
                        </button>
                        <button type="reset" class="btn btn-outline-secondary w-100 mt-2">
                            <i class="fas fa-undo me-2"></i>Reset Form
                        </button>
                        
                    </div>
                    
                </div>
                
            </form>
            
            <?php endif; ?>
            
        </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script>
        // Pass PHP constants to JavaScript
        const FRAGILE_CHARGE = <?= FRAGILE_CHARGE ?>;
        const INSURANCE_CHARGE = <?= INSURANCE_CHARGE ?>;
        const INSURANCE_RATE = <?= INSURANCE_RATE ?>;
        const SENDER_CITY_ID = <?= $customer['city_id'] ?>;
    </script>
    <script src="../assets/js/book-courier.js"></script>
    
    <script>
    // Copy tracking number function
    function copyTracking(trackingNumber) {
        navigator.clipboard.writeText(trackingNumber).then(() => {
            const toast = document.createElement('div');
            toast.className = 'copy-toast';
            toast.textContent = 'Tracking number copied!';
            document.body.appendChild(toast);
            setTimeout(() => toast.remove(), 2000);
        });
    }
    </script>
</body>
</html>
