<?php
/**
 * New Courier - Admin Panel
 * Create new courier/consignment with auto-calculation
 */

require_once '../includes/db.php';
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/auth-check.php';

// Check if user is admin
requireAdmin();

$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_courier'])) {
    try {
        // Sender Information
        $sender_name = sanitizeInput($_POST['sender_name']);
        $sender_phone = sanitizeInput($_POST['sender_phone']);
        $sender_email = sanitizeInput($_POST['sender_email']);
        $sender_address = sanitizeInput($_POST['sender_address']);
        $sender_city_id = (int)$_POST['sender_city_id'];
        
        // Receiver Information
        $receiver_name = sanitizeInput($_POST['receiver_name']);
        $receiver_phone = sanitizeInput($_POST['receiver_phone']);
        $receiver_email = sanitizeInput($_POST['receiver_email']);
        $receiver_address = sanitizeInput($_POST['receiver_address']);
        $receiver_city_id = (int)$_POST['receiver_city_id'];
        
        // Package Details
        $weight = (float)$_POST['weight'];
        $length = isset($_POST['length']) ? (float)$_POST['length'] : null;
        $width = isset($_POST['width']) ? (float)$_POST['width'] : null;
        $height = isset($_POST['height']) ? (float)$_POST['height'] : null;
        $package_type = sanitizeInput($_POST['package_type']);
        $description = sanitizeInput($_POST['description']);
        
        // Service & Pricing
        $service_id = (int)$_POST['service_id'];
        $total_amount = (float)$_POST['total_amount'];
        $payment_status = sanitizeInput($_POST['payment_status']);
        $payment_method = sanitizeInput($_POST['payment_method']);
        $paid_amount = $payment_status === 'paid' ? $total_amount : 0;
        
        // Additional
        $is_fragile = isset($_POST['is_fragile']) ? 1 : 0;
        $insurance_value = isset($_POST['insurance_value']) ? (float)$_POST['insurance_value'] : 0;
        $notes = sanitizeInput($_POST['notes']);
        
        // Generate unique tracking number
        $tracking_number = generateTrackingNumber();
        
        // Calculate estimated delivery
        $stmt = $pdo->prepare("SELECT estimated_days FROM services WHERE service_id = ?");
        $stmt->execute([$service_id]);
        $estimated_days = $stmt->fetchColumn();
        $estimated_delivery = date('Y-m-d H:i:s', strtotime("+{$estimated_days} days"));
        
        // Insert courier (admin-created couriers are auto-approved)
        $sql = "INSERT INTO couriers (
            tracking_number, sender_name, sender_phone, sender_email, sender_address, sender_city_id,
            receiver_name, receiver_phone, receiver_email, receiver_address, receiver_city_id,
            weight, length, width, height, package_type, description,
            service_id, total_amount, paid_amount, payment_status, payment_method,
            current_status, approval_status, approved_by, approved_at, created_by, estimated_delivery, is_fragile, insurance_value, notes
        ) VALUES (
            ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?,
            'pending', 'approved', ?, NOW(), ?, ?, ?, ?, ?
        )";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $tracking_number, $sender_name, $sender_phone, $sender_email, $sender_address, $sender_city_id,
            $receiver_name, $receiver_phone, $receiver_email, $receiver_address, $receiver_city_id,
            $weight, $length, $width, $height, $package_type, $description,
            $service_id, $total_amount, $paid_amount, $payment_status, $payment_method,
            $_SESSION['user_id'], $_SESSION['user_id'], $estimated_delivery, $is_fragile, $insurance_value, $notes
        ]);
        
        $courier_id = $pdo->lastInsertId();
        
        // Insert tracking history
        $stmt = $pdo->prepare("INSERT INTO courier_tracking (courier_id, status, location, remarks, updated_by) VALUES (?, 'pending', 'Booking created', 'New courier created by admin', ?)");
        $stmt->execute([$courier_id, $_SESSION['user_id']]);
        
        $success = "Courier created successfully! Tracking Number: <strong>{$tracking_number}</strong>";
        
    } catch (PDOException $e) {
        $error = "Error creating courier: " . $e->getMessage();
        error_log($error);
    }
}

// Fetch cities for dropdown
$cities = $pdo->query("SELECT * FROM cities WHERE is_active = 1 ORDER BY city_name ASC")->fetchAll();

// Fetch services for dropdown
$services = $pdo->query("SELECT * FROM services WHERE is_active = 1 ORDER BY service_name ASC")->fetchAll();

$pageTitle = 'New Courier - ' . SITE_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    
    <!-- CSS Files -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/glassmorphism.css">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>navbar.css">
    <link rel="stylesheet" href="../assets/css/dashboard-layout.css">
    <link rel="stylesheet" href="../assets/css/footer.css">
    <link rel="stylesheet" href="../assets/css/new-courier.css">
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
        <div class="courier-container">
        <div class="container">
            
            <!-- Page Header -->
            <div class="page-header">
                <div class="header-content">
                    <h1><i class="fas fa-plus-circle"></i> Create New Courier</h1>
                    <p>Fill in the details to create a new shipment</p>
                </div>
                <div class="header-actions">
                    <a href="manage-couriers.php" class="btn-secondary">
                        <i class="fas fa-list"></i> View All Couriers
                    </a>
                </div>
            </div>
            
            <!-- Alert Messages -->
            <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show glass-card" role="alert">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                <a href="manage-couriers.php" class="btn btn-sm btn-primary ms-3">View Courier</a>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show glass-card" role="alert">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <!-- Courier Form -->
            <form method="POST" action="" id="courierForm" class="needs-validation" novalidate>
                <input type="hidden" name="create_courier" value="1">
                
                <div class="form-sections">
                    
                    <!-- Section 1: Sender Details -->
                    <div class="form-section glass-card">
                        <div class="section-header">
                            <h3><i class="fas fa-user"></i> Sender Information</h3>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Sender Name <span class="required">*</span></label>
                                <input type="text" class="form-control glass-input" name="sender_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Sender Phone <span class="required">*</span></label>
                                <input type="tel" class="form-control glass-input" name="sender_phone" placeholder="+92-300-1234567" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Sender Email</label>
                                <input type="email" class="form-control glass-input" name="sender_email">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Sender City <span class="required">*</span></label>
                                <select class="form-select glass-input" name="sender_city_id" required>
                                    <option value="">Select City</option>
                                    <?php foreach ($cities as $city): ?>
                                        <option value="<?php echo $city['city_id']; ?>">
                                            <?php echo htmlspecialchars($city['city_name'] . ', ' . $city['province']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label">Sender Address <span class="required">*</span></label>
                                <textarea class="form-control glass-input" name="sender_address" rows="2" required></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Section 2: Receiver Details -->
                    <div class="form-section glass-card">
                        <div class="section-header">
                            <h3><i class="fas fa-map-marker-alt"></i> Receiver Information</h3>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Receiver Name <span class="required">*</span></label>
                                <input type="text" class="form-control glass-input" name="receiver_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Receiver Phone <span class="required">*</span></label>
                                <input type="tel" class="form-control glass-input" name="receiver_phone" placeholder="+92-300-1234567" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Receiver Email</label>
                                <input type="email" class="form-control glass-input" name="receiver_email">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Receiver City <span class="required">*</span></label>
                                <select class="form-select glass-input" name="receiver_city_id" id="receiverCity" required>
                                    <option value="">Select City</option>
                                    <?php foreach ($cities as $city): ?>
                                        <option value="<?php echo $city['city_id']; ?>">
                                            <?php echo htmlspecialchars($city['city_name'] . ', ' . $city['province']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label">Receiver Address <span class="required">*</span></label>
                                <textarea class="form-control glass-input" name="receiver_address" rows="2" required></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Section 3: Package Details -->
                    <div class="form-section glass-card">
                        <div class="section-header">
                            <h3><i class="fas fa-box"></i> Package Details</h3>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Weight (KG) <span class="required">*</span></label>
                                <input type="number" step="0.01" class="form-control glass-input" name="weight" id="weight" min="0.1" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Length (CM)</label>
                                <input type="number" step="0.01" class="form-control glass-input" name="length" min="0">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Width (CM)</label>
                                <input type="number" step="0.01" class="form-control glass-input" name="width" min="0">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Height (CM)</label>
                                <input type="number" step="0.01" class="form-control glass-input" name="height" min="0">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Package Type <span class="required">*</span></label>
                                <select class="form-select glass-input" name="package_type" required>
                                    <option value="Document">Document</option>
                                    <option value="Parcel">Parcel</option>
                                    <option value="Box">Box</option>
                                    <option value="Electronics">Electronics</option>
                                    <option value="Fragile">Fragile Item</option>
                                    <option value="Clothing">Clothing</option>
                                    <option value="Food">Food Items</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Service Type <span class="required">*</span></label>
                                <select class="form-select glass-input" name="service_id" id="serviceType" required>
                                    <option value="">Select Service</option>
                                    <?php foreach ($services as $service): ?>
                                        <option value="<?php echo $service['service_id']; ?>" 
                                                data-base-rate="<?php echo $service['base_rate']; ?>"
                                                data-per-kg="<?php echo $service['rate_per_kg']; ?>"
                                                data-days="<?php echo $service['estimated_days']; ?>">
                                            <?php echo htmlspecialchars($service['service_name']) . ' - PKR ' . number_format($service['base_rate'], 2) . ' + PKR ' . number_format($service['rate_per_kg'], 2) . '/kg'; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label">Package Description</label>
                                <textarea class="form-control glass-input" name="description" rows="2" placeholder="Describe the package contents..."></textarea>
                            </div>
                            
                            <!-- Checkboxes -->
                            <div class="col-md-6 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_fragile" id="isFragile">
                                    <label class="form-check-label" for="isFragile">
                                        <i class="fas fa-exclamation-triangle text-warning"></i> Fragile Item
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Insurance Value (PKR)</label>
                                <input type="number" step="0.01" class="form-control glass-input" name="insurance_value" min="0" value="0">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Section 4: Payment Details -->
                    <div class="form-section glass-card">
                        <div class="section-header">
                            <h3><i class="fas fa-credit-card"></i> Payment Details</h3>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Payment Status <span class="required">*</span></label>
                                <select class="form-select glass-input" name="payment_status" required>
                                    <option value="pending">Pending</option>
                                    <option value="paid">Paid</option>
                                    <option value="partial">Partial</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Payment Method</label>
                                <select class="form-select glass-input" name="payment_method">
                                    <option value="">Select Method</option>
                                    <option value="Cash">Cash</option>
                                    <option value="Card">Credit/Debit Card</option>
                                    <option value="Bank Transfer">Bank Transfer</option>
                                    <option value="JazzCash">JazzCash</option>
                                    <option value="EasyPaisa">EasyPaisa</option>
                                    <option value="COD">Cash on Delivery</option>
                                </select>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label">Additional Notes</label>
                                <textarea class="form-control glass-input" name="notes" rows="2" placeholder="Any special instructions..."></textarea>
                            </div>
                        </div>
                        
                        <!-- Price Calculation Display -->
                        <div class="price-calculation">
                            <div class="calculation-row">
                                <span>Base Rate:</span>
                                <span id="baseRate">PKR 0.00</span>
                            </div>
                            <div class="calculation-row">
                                <span>Weight Charge:</span>
                                <span id="weightCharge">PKR 0.00</span>
                            </div>
                            <div class="calculation-divider"></div>
                            <div class="calculation-row total">
                                <span>Total Amount:</span>
                                <span id="totalAmount">PKR 0.00</span>
                            </div>
                            <input type="hidden" name="total_amount" id="totalAmountInput" value="0">
                            <p class="estimated-delivery">
                                <i class="fas fa-clock"></i> Estimated Delivery: <span id="estimatedDelivery">-</span>
                            </p>
                        </div>
                    </div>
                    
                </div>
                
                <!-- Submit Buttons -->
                <div class="form-actions glass-card">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-check-circle"></i> Create Courier
                    </button>
                    <a href="manage-couriers.php" class="btn btn-secondary btn-lg">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
                
            </form>
            
        </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    
    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/new-courier.js"></script>
    
    <!-- Include NLP Chat Widget -->
    <?php include '../includes/nlp-chat-widget.php'; ?>
    
</body>
</html>
