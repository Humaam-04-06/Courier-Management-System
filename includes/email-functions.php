<?php
/**
 * Email Notification Functions - UPDATED VERSION
 * Professional email sending with PHPMailer + SMTP
 * Courier Management System
 * 
 * INSTALLATION REQUIRED:
 * 1. Download PHPMailer from: https://github.com/PHPMailer/PHPMailer/archive/refs/tags/v6.9.1.zip
 * 2. Extract and copy these files to libs/PHPMailer/src/:
 *    - PHPMailer.php
 *    - SMTP.php
 *    - Exception.php
 */

// Prevent multiple inclusions
if (defined('EMAIL_FUNCTIONS_LOADED')) {
    return;
}
define('EMAIL_FUNCTIONS_LOADED', true);

// ============================================
// EMAIL CONFIGURATION
// ============================================

// Email settings
if (!defined('SMTP_ENABLED')) {
    define('SMTP_ENABLED', true); // ✅ ENABLED for real email sending
}
if (!defined('SMTP_HOST')) {
    define('SMTP_HOST', 'smtp.gmail.com');
}
if (!defined('SMTP_PORT')) {
    define('SMTP_PORT', 587); // Use 587 for TLS
}
if (!defined('SMTP_USERNAME')) {
    define('SMTP_USERNAME', 'humaamahmed40@gmail.com'); // Your Gmail address
}
if (!defined('SMTP_PASSWORD')) {
    define('SMTP_PASSWORD', 'wfdhuhwsujapifar'); // Your Gmail App Password
}
if (!defined('SMTP_FROM_EMAIL')) {
    define('SMTP_FROM_EMAIL', 'info@swiftcourier.pk'); // Company email
}
if (!defined('SMTP_FROM_NAME')) {
    define('SMTP_FROM_NAME', 'Swift Courier Pakistan');
}

// ============================================
// CHECK IF PHPMAILER IS AVAILABLE
// ============================================

$PHPMAILER_AVAILABLE = false;
$phpmailer_path = __DIR__ . '/../libs/PHPMailer/src/PHPMailer.php';

if (file_exists($phpmailer_path)) {
    require_once __DIR__ . '/../libs/PHPMailer/src/Exception.php';
    require_once __DIR__ . '/../libs/PHPMailer/src/PHPMailer.php';
    require_once __DIR__ . '/../libs/PHPMailer/src/SMTP.php';
    
    $PHPMAILER_AVAILABLE = true;
}

// ============================================
// CORE EMAIL SENDING FUNCTION
// ============================================

/**
 * Send email using PHPMailer with SMTP
 * 
 * @param string $to Recipient email address
 * @param string $subject Email subject
 * @param string $html_body HTML email body
 * @param string $recipient_name Recipient name (optional)
 * @return bool True if sent successfully
 */
function sendEmail($to, $subject, $html_body, $recipient_name = '') {
    global $pdo, $PHPMAILER_AVAILABLE;
    
    $sent = false;
    $error_message = '';
    
    // ========================================
    // METHOD 1: Use PHPMailer (RECOMMENDED)
    // ========================================
    if ($PHPMAILER_AVAILABLE && SMTP_ENABLED) {
        try {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            
            // Server settings
            $mail->isSMTP();
            $mail->SMTPDebug  = 0; // Disable debug output (set to 2 for troubleshooting)
            $mail->Debugoutput = function($str, $level) { error_log("SMTP Debug: $str"); };
            $mail->Host       = SMTP_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = SMTP_USERNAME;
            $mail->Password   = SMTP_PASSWORD;
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS; // TLS encryption
            $mail->Port       = SMTP_PORT;
            
            // Optional: Disable SSL verification for localhost (remove in production)
            $mail->SMTPOptions = array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                )
            );
            
            // Recipients
            $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
            $mail->addAddress($to, $recipient_name);
            $mail->addReplyTo(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
            
            // Content
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $html_body;
            $mail->AltBody = strip_tags($html_body); // Plain text version
            
            // Send email
            $sent = $mail->send();
            
            if ($sent) {
                error_log("✅ Email sent successfully to: {$to}");
            }
            
        } catch (\Exception $e) {
            $error_message = "PHPMailer Error: " . (isset($mail) ? $mail->ErrorInfo : $e->getMessage());
            error_log("❌ Email sending failed: {$error_message}");
            $sent = false;
        }
    }
    // ========================================
    // METHOD 2: Fallback to PHP mail() function
    // ========================================
    else {
        // Email headers for HTML
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: " . SMTP_FROM_NAME . " <" . SMTP_FROM_EMAIL . ">" . "\r\n";
        $headers .= "Reply-To: " . SMTP_FROM_EMAIL . "\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion();
        
        // Try PHP mail() function (may not work on localhost)
        try {
            ini_set('SMTP', SMTP_HOST);
            ini_set('smtp_port', SMTP_PORT);
            ini_set('sendmail_from', SMTP_FROM_EMAIL);
            
            $sent = @mail($to, $subject, $html_body, $headers);
            
            if (!$sent) {
                $error_message = "PHP mail() function failed. PHPMailer recommended.";
                error_log("⚠️ Warning: {$error_message}");
            }
        } catch (Exception $e) {
            $error_message = "Email error: " . $e->getMessage();
            error_log("❌ {$error_message}");
            $sent = false;
        }
    }
    
    // LOG EMAIL ATTEMPT (reuse sms_logs as generic log)
    try {
        $status = $sent ? 'sent' : 'failed';
        $log_message = $sent ? "Email sent: {$subject}" : "Email failed: {$subject} - {$error_message}";
        
        $stmt = $pdo->prepare("
            INSERT INTO sms_logs 
            (courier_id, recipient_phone, message, status, sent_by, sent_at) 
            VALUES (NULL, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $to,
            substr($log_message, 0, 500),
            $status,
            $_SESSION['user_id'] ?? 1
        ]);
    } catch (Exception $e) {
        error_log("Email log failed: " . $e->getMessage());
    }
    
    return $sent;
}

/**
 * Log email to database with courier reference
 */
function logEmail($courier_id, $recipient_email, $message, $status = 'sent', $sent_by = null) {
    global $pdo;
    
    if ($sent_by === null) {
        $sent_by = $_SESSION['user_id'] ?? 1;
    }
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO sms_logs 
            (courier_id, recipient_phone, message, status, sent_by, sent_at) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$courier_id, $recipient_email, $message, $status, $sent_by]);
        return true;
    } catch (Exception $e) {
        error_log("Email log error: " . $e->getMessage());
        return false;
    }
}

// ============================================
// EMAIL TEMPLATES
// ============================================

/**
 * Get base HTML template wrapper
 */
function getEmailTemplate($content, $title = '') {
    $html = '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>' . htmlspecialchars($title) . '</title>
        <style>
            body {
                font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
                margin: 0;
                padding: 0;
                background-color: #f4f4f4;
            }
            .email-container {
                max-width: 600px;
                margin: 20px auto;
                background-color: #ffffff;
                border-radius: 10px;
                overflow: hidden;
                box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            }
            .email-header {
                background: linear-gradient(135deg, #007BFF 0%, #0056b3 100%);
                color: #ffffff;
                padding: 30px 20px;
                text-align: center;
            }
            .email-header h1 {
                margin: 0;
                font-size: 28px;
                font-weight: 600;
            }
            .email-body {
                padding: 30px 20px;
                color: #333333;
                line-height: 1.6;
            }
            .tracking-box {
                background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
                border-left: 4px solid #007BFF;
                padding: 20px;
                margin: 20px 0;
                border-radius: 5px;
            }
            .tracking-number {
                font-size: 24px;
                font-weight: bold;
                color: #007BFF;
                margin: 10px 0;
                letter-spacing: 1px;
            }
            .status-badge {
                display: inline-block;
                padding: 8px 16px;
                border-radius: 20px;
                font-weight: 600;
                font-size: 14px;
                margin: 10px 0;
            }
            .status-delivered {
                background-color: #28a745;
                color: white;
            }
            .status-in-transit {
                background-color: #007BFF;
                color: white;
            }
            .status-pending {
                background-color: #ffc107;
                color: #333;
            }
            .info-grid {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 15px;
                margin: 20px 0;
            }
            .info-item {
                padding: 15px;
                background-color: #f8f9fa;
                border-radius: 5px;
            }
            .info-label {
                font-size: 12px;
                color: #6c757d;
                text-transform: uppercase;
                font-weight: 600;
                margin-bottom: 5px;
            }
            .info-value {
                font-size: 16px;
                color: #333333;
                font-weight: 500;
            }
            .btn-primary {
                display: inline-block;
                padding: 12px 30px;
                background: linear-gradient(135deg, #007BFF 0%, #0056b3 100%);
                color: #ffffff;
                text-decoration: none;
                border-radius: 5px;
                font-weight: 600;
                margin: 20px 0;
                text-align: center;
            }
            .email-footer {
                background-color: #0E0E0E;
                color: #ffffff;
                padding: 20px;
                text-align: center;
                font-size: 14px;
            }
            .email-footer a {
                color: #007BFF;
                text-decoration: none;
            }
            @media only screen and (max-width: 600px) {
                .info-grid {
                    grid-template-columns: 1fr;
                }
            }
        </style>
    </head>
    <body>
        <div class="email-container">
            <div class="email-header">
                <h1>🚚 Swift Courier</h1>
            </div>
            <div class="email-body">
                ' . $content . '
            </div>
            <div class="email-footer">
                <p><strong>Swift Courier</strong></p>
                <p>📧 Email: info@fastcourier.com | 📞 Phone: +92-300-1234567</p>
                <p>🌐 <a href="http://localhost/F_-CMS">www.fastcourier.com</a></p>
                <p style="font-size: 12px; color: #999; margin-top: 15px;">
                    This is an automated message. Please do not reply to this email.
                </p>
            </div>
        </div>
    </body>
    </html>';
    
    return $html;
}

// ============================================
// BOOKING CONFIRMATION EMAIL
// ============================================

/**
 * Send booking confirmation email to customer
 * 
 * @param int $courier_id Courier ID
 * @return bool Success status
 */
function sendBookingConfirmationEmail($courier_id) {
    global $pdo;
    
    // Get courier details
    $stmt = $pdo->prepare("
        SELECT 
            c.*,
            sc.city_name as sender_city,
            rc.city_name as receiver_city,
            s.service_name,
            s.estimated_days,
            cu.full_name as customer_name,
            cu.email as customer_email
        FROM couriers c
        LEFT JOIN cities sc ON c.sender_city_id = sc.city_id
        LEFT JOIN cities rc ON c.receiver_city_id = rc.city_id
        LEFT JOIN services s ON c.service_id = s.service_id
        LEFT JOIN customers cust ON c.customer_id = cust.customer_id
        LEFT JOIN users cu ON cust.user_id = cu.user_id
        WHERE c.courier_id = ?
    ");
    $stmt->execute([$courier_id]);
    $courier = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$courier || empty($courier['customer_email'])) {
        return false;
    }
    
    // Build email content
    $content = '
        <h2>Booking Confirmed Successfully! ✅</h2>
        <p>Dear ' . htmlspecialchars($courier['customer_name']) . ',</p>
        <p>Thank you for choosing Swift Courier. Your shipment has been booked successfully.</p>
        
        <div class="tracking-box">
            <div class="info-label">TRACKING NUMBER</div>
            <div class="tracking-number">' . htmlspecialchars($courier['tracking_number']) . '</div>
            <p style="margin: 5px 0; color: #666;">Use this number to track your shipment</p>
        </div>
        
        <h3>Shipment Details</h3>
        <div class="info-grid">
            <div class="info-item">
                <div class="info-label">From</div>
                <div class="info-value">' . htmlspecialchars($courier['sender_city']) . '</div>
            </div>
            <div class="info-item">
                <div class="info-label">To</div>
                <div class="info-value">' . htmlspecialchars($courier['receiver_city']) . '</div>
            </div>
            <div class="info-item">
                <div class="info-label">Service</div>
                <div class="info-value">' . htmlspecialchars($courier['service_name']) . '</div>
            </div>
            <div class="info-item">
                <div class="info-label">Estimated Delivery</div>
                <div class="info-value">' . $courier['estimated_days'] . ' days</div>
            </div>
            <div class="info-item">
                <div class="info-label">Weight</div>
                <div class="info-value">' . number_format($courier['weight'], 2) . ' kg</div>
            </div>
            <div class="info-item">
                <div class="info-label">Total Amount</div>
                <div class="info-value">Rs. ' . number_format($courier['total_amount'], 2) . '</div>
            </div>
        </div>
        
        <div style="text-align: center;">
            <a href="http://localhost/F_-CMS/track.php" class="btn-primary">Track Your Shipment</a>
        </div>
        
        <p><strong>Receiver Information:</strong></p>
        <p>
            📦 Name: ' . htmlspecialchars($courier['receiver_name']) . '<br>
            📞 Phone: ' . htmlspecialchars($courier['receiver_phone']) . '<br>
            📍 Address: ' . htmlspecialchars($courier['receiver_address']) . ', ' . htmlspecialchars($courier['receiver_city']) . '
        </p>
        
        <p style="margin-top: 30px; color: #666; font-size: 14px;">
            If you have any questions, please contact our customer support at +92-300-1234567
        </p>
    ';
    
    $html = getEmailTemplate($content, 'Booking Confirmation');
    $subject = "Booking Confirmed - Tracking #" . $courier['tracking_number'];
    
    $sent = sendEmail($courier['customer_email'], $subject, $html, $courier['customer_name']);
    
    // Log to database
    logEmail($courier_id, $courier['customer_email'], "Booking confirmation sent", $sent ? 'sent' : 'failed');
    
    return $sent;
}

// ============================================
// STATUS UPDATE EMAIL
// ============================================

/**
 * Send status update email
 * 
 * @param int $courier_id Courier ID
 * @param string $new_status New status
 * @param string $location Current location
 * @param string $remarks Additional remarks
 * @return bool Success status
 */
function sendStatusUpdateEmail($courier_id, $new_status, $location = '', $remarks = '') {
    global $pdo;
    
    // Get courier and customer details
    $stmt = $pdo->prepare("
        SELECT 
            c.*,
            sc.city_name as sender_city,
            rc.city_name as receiver_city,
            cu.full_name as customer_name,
            cu.email as customer_email
        FROM couriers c
        LEFT JOIN cities sc ON c.sender_city_id = sc.city_id
        LEFT JOIN cities rc ON c.receiver_city_id = rc.city_id
        LEFT JOIN customers cust ON c.customer_id = cust.customer_id
        LEFT JOIN users cu ON cust.user_id = cu.user_id
        WHERE c.courier_id = ?
    ");
    $stmt->execute([$courier_id]);
    $courier = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$courier || empty($courier['customer_email'])) {
        return false;
    }
    
    // Status labels and colors
    $status_info = [
        'pending' => ['label' => 'Pending Pickup', 'class' => 'status-pending', 'icon' => '⏳'],
        'picked_up' => ['label' => 'Picked Up', 'class' => 'status-in-transit', 'icon' => '📦'],
        'in_transit' => ['label' => 'In Transit', 'class' => 'status-in-transit', 'icon' => '🚚'],
        'out_for_delivery' => ['label' => 'Out for Delivery', 'class' => 'status-in-transit', 'icon' => '🛵'],
        'delivered' => ['label' => 'Delivered', 'class' => 'status-delivered', 'icon' => '✅'],
        'cancelled' => ['label' => 'Cancelled', 'class' => 'status-pending', 'icon' => '❌'],
        'returned' => ['label' => 'Returned', 'class' => 'status-pending', 'icon' => '↩️']
    ];
    
    $status_data = $status_info[$new_status] ?? $status_info['pending'];
    
    // Build email content
    $content = '
        <h2>Shipment Status Update ' . $status_data['icon'] . '</h2>
        <p>Dear ' . htmlspecialchars($courier['customer_name']) . ',</p>
        <p>Your shipment status has been updated.</p>
        
        <div class="tracking-box">
            <div class="info-label">TRACKING NUMBER</div>
            <div class="tracking-number">' . htmlspecialchars($courier['tracking_number']) . '</div>
            <div class="status-badge ' . $status_data['class'] . '">' . $status_data['label'] . '</div>
        </div>
        
        <div class="info-grid">
            <div class="info-item">
                <div class="info-label">Current Status</div>
                <div class="info-value">' . $status_data['icon'] . ' ' . $status_data['label'] . '</div>
            </div>
            ' . ($location ? '<div class="info-item">
                <div class="info-label">Current Location</div>
                <div class="info-value">📍 ' . htmlspecialchars($location) . '</div>
            </div>' : '') . '
        </div>
        
        ' . ($remarks ? '<p><strong>Update Notes:</strong><br>' . nl2br(htmlspecialchars($remarks)) . '</p>' : '') . '
        
        <p><strong>Shipment Route:</strong><br>
        From: ' . htmlspecialchars($courier['sender_city']) . ' → To: ' . htmlspecialchars($courier['receiver_city']) . '</p>
        
        <div style="text-align: center;">
            <a href="http://localhost/F_-CMS/track.php" class="btn-primary">View Full Tracking History</a>
        </div>
        
        <p style="margin-top: 30px; color: #666; font-size: 14px;">
            You will receive further updates as your shipment progresses.
        </p>
    ';
    
    $html = getEmailTemplate($content, 'Status Update');
    $subject = "Status Update: " . $status_data['label'] . " - " . $courier['tracking_number'];
    
    $sent = sendEmail($courier['customer_email'], $subject, $html, $courier['customer_name']);
    
    // Log to database
    logEmail($courier_id, $courier['customer_email'], "Status update: {$status_data['label']}", $sent ? 'sent' : 'failed');
    
    return $sent;
}

// ============================================
// DELIVERY CONFIRMATION EMAIL
// ============================================

/**
 * Send delivery confirmation email
 * 
 * @param int $courier_id Courier ID
 * @return bool Success status
 */
function sendDeliveryConfirmationEmail($courier_id) {
    // Reuse status update with delivered status
    return sendStatusUpdateEmail($courier_id, 'delivered', '', 'Your package has been successfully delivered!');
}

// ============================================
// CUSTOM EMAIL FUNCTION
// ============================================

/**
 * Send custom email (for admin/agent manual sending)
 * 
 * @param string $to Recipient email
 * @param string $subject Email subject
 * @param string $message Email message
 * @param int $courier_id Optional courier ID for logging
 * @return bool Success status
 */
function sendCustomEmail($to, $subject, $message, $courier_id = null) {
    $html = getEmailTemplate($message, $subject);
    $sent = sendEmail($to, $subject, $html);
    
    if ($courier_id) {
        logEmail($courier_id, $to, $subject, $sent ? 'sent' : 'failed');
    }
    
    return $sent;
}

// ============================================
// REGISTRATION WELCOME EMAIL
// ============================================

/**
 * Send welcome email to new customer
 * 
 * @param string $email Customer email
 * @param string $name Customer name
 * @return bool Success status
 */
function sendWelcomeEmail($email, $name) {
    $content = '
        <h2>Welcome to Swift Courier! 🎉</h2>
        <p>Dear ' . htmlspecialchars($name) . ',</p>
        <p>Thank you for registering with Swift Courier. Your account has been created successfully!</p>
        
        <div class="tracking-box">
            <h3>What You Can Do:</h3>
            <ul>
                <li>📦 Book courier services online</li>
                <li>🔍 Track your shipments in real-time</li>
                <li>📊 View booking history and invoices</li>
                <li>💳 Manage payments and billing</li>
            </ul>
        </div>
        
        <div style="text-align: center;">
            <a href="http://localhost/F_-CMS/customer/dashboard.php" class="btn-primary">Go to Dashboard</a>
        </div>
        
        <p style="margin-top: 30px; color: #666; font-size: 14px;">
            If you have any questions, feel free to contact our support team at +92-300-1234567
        </p>
    ';
    
    $html = getEmailTemplate($content, 'Welcome to Swift Courier');
    $subject = "Welcome to Swift Courier!";
    
    return sendEmail($email, $subject, $html, $name);
}

?>
