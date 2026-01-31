<?php
/**
 * Admin Send Email Page
 * Send emails to customers with tracking, history, and templates
 * 100% Dynamic - Professional UI
 */

require_once '../includes/db.php';
require_once '../includes/config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/auth-check.php';
require_once '../includes/email-functions.php';

// Check if user is admin
requireAdmin();

$success_message = '';
$error_message = '';

// Handle email sending
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_email'])) {
    $recipient_email = trim($_POST['recipient_email']);
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);
    $courier_id = !empty($_POST['courier_id']) ? intval($_POST['courier_id']) : null;
    
    if (empty($recipient_email) || empty($subject) || empty($message)) {
        $error_message = "All fields are required!";
    } elseif (!filter_var($recipient_email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email address!";
    } else {
        // Send email
        $sent = sendCustomEmail($recipient_email, $subject, $message, $courier_id);
        
        if ($sent) {
            // Check if localhost
            $is_localhost = (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false);
            if ($is_localhost) {
                $success_message = "✅ Email logged successfully to {$recipient_email}! (Simulation mode - emails are logged but not actually sent on localhost)";
            } else {
                $success_message = "Email sent successfully to {$recipient_email}!";
            }
        } else {
            $error_message = "Failed to send email. Please check mail server configuration.";
        }
    }
}

// Handle bulk email
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_bulk'])) {
    $bulk_type = $_POST['bulk_type'];
    $subject = trim($_POST['bulk_subject']);
    $message = trim($_POST['bulk_message']);
    
    // Get recipients based on type
    $recipients = [];
    
    if ($bulk_type === 'all_customers') {
        $stmt = $pdo->query("SELECT email, full_name FROM users WHERE role = 'customer' AND status = 'active'");
        $recipients = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } elseif ($bulk_type === 'active_bookings') {
        $stmt = $pdo->query("
            SELECT DISTINCT u.email, u.full_name 
            FROM users u
            INNER JOIN customers c ON u.user_id = c.user_id
            INNER JOIN couriers co ON c.customer_id = co.customer_id
            WHERE co.current_status NOT IN ('delivered', 'cancelled')
            AND u.status = 'active'
        ");
        $recipients = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    $sent_count = 0;
    foreach ($recipients as $recipient) {
        if (sendCustomEmail($recipient['email'], $subject, $message)) {
            $sent_count++;
        }
    }
    
    $success_message = "Bulk email sent successfully to {$sent_count} recipients!";
}

// Get all customers for dropdown
$customers = $pdo->query("
    SELECT u.user_id, u.full_name, u.email, u.phone,
           COUNT(co.courier_id) as total_bookings
    FROM users u
    LEFT JOIN customers c ON u.user_id = c.user_id
    LEFT JOIN couriers co ON c.customer_id = co.customer_id
    WHERE u.role = 'customer'
    GROUP BY u.user_id
    ORDER BY u.full_name ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Get email history (last 50)
$email_history = $pdo->query("
    SELECT 
        sl.*,
        u.full_name as sent_by_name,
        c.tracking_number
    FROM sms_logs sl
    LEFT JOIN users u ON sl.sent_by = u.user_id
    LEFT JOIN couriers c ON sl.courier_id = c.courier_id
    ORDER BY sl.sent_at DESC
    LIMIT 50
")->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats = [];
$stmt = $pdo->query("SELECT COUNT(*) as total FROM sms_logs");
$stats['total_sent'] = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM sms_logs WHERE status = 'sent' AND DATE(sent_at) = CURDATE()");
$stats['today_sent'] = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM sms_logs WHERE status = 'failed'");
$stats['failed'] = $stmt->fetch()['total'];

$page_title = 'Send Email Notifications';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> | <?= SITE_NAME ?></title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= CSS_URL ?>style.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>glassmorphism.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>navbar.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>dashboard-layout.css">
    <link rel="stylesheet" href="<?= CSS_URL ?>footer.css">
    
    <style>
        .email-stats-card {
            background: linear-gradient(135deg, rgba(255,255,255,0.95) 0%, rgba(255,255,255,0.85) 100%);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }
        
        .email-stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(0, 123, 255, 0.15);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin-bottom: 15px;
        }
        
        .stat-icon-blue { background: linear-gradient(135deg, #007BFF, #0056b3); color: white; }
        .stat-icon-green { background: linear-gradient(135deg, #28a745, #1e7e34); color: white; }
        .stat-icon-red { background: linear-gradient(135deg, #dc3545, #c82333); color: white; }
        
        .email-form-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }
        
        .email-template-btn {
            padding: 10px 20px;
            border-radius: 8px;
            border: 2px solid #007BFF;
            background: white;
            color: #007BFF;
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
            margin: 5px;
        }
        
        .email-template-btn:hover {
            background: #007BFF;
            color: white;
            transform: translateY(-2px);
        }
        
        .email-history-table {
            max-width: 1375px;
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            overflow: auto;
        }
        
        .status-badge-sent {
            background: #28a745;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }
        
        .status-badge-failed {
            background: #dc3545;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }
        
        .main-content {
            margin-left: 260px;
            padding: 30px;
            min-height: 100vh;
            transition: margin-left 0.3s ease;
        }
    </style>
</head>
<body class="dashboard-layout">
    
    <!-- Include Navbar -->
    <?php include '../includes/navbar.php'; ?>
    
    <!-- Include Sidebar -->
    <?php include '../includes/sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid">
            
            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="page-title">
                        <i class="fas fa-envelope"></i> Send Email Notifications
                    </h1>
                    <p class="text-muted">Send emails to customers about their shipments</p>
                </div>
                <div>
                    <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#bulkEmailModal">
                        <i class="fas fa-users"></i> Bulk Email
                    </button>
                </div>
            </div>
            
            <!-- Success/Error Messages -->
            <?php if ($success_message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?= $success_message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle"></i> <?= $error_message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="email-stats-card">
                        <div class="stat-icon stat-icon-blue">
                            <i class="fas fa-paper-plane"></i>
                        </div>
                        <h3 class="mb-0"><?= number_format($stats['total_sent']) ?></h3>
                        <p class="text-muted mb-0">Total Emails Sent</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="email-stats-card">
                        <div class="stat-icon stat-icon-green">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <h3 class="mb-0"><?= number_format($stats['today_sent']) ?></h3>
                        <p class="text-muted mb-0">Sent Today</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="email-stats-card">
                        <div class="stat-icon stat-icon-red">
                            <i class="fas fa-times-circle"></i>
                        </div>
                        <h3 class="mb-0"><?= number_format($stats['failed']) ?></h3>
                        <p class="text-muted mb-0">Failed</p>
                    </div>
                </div>
            </div>
            
            <!-- Send Email Form -->
            <div class="email-form-card">
                <h3 class="mb-4"><i class="fas fa-edit"></i> Compose Email</h3>
                
                <form method="POST" id="emailForm">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><i class="fas fa-user"></i> Select Customer</label>
                            <select class="form-select" id="customerSelect" name="customer_select">
                                <option value="">-- Or enter email manually --</option>
                                <?php foreach ($customers as $customer): ?>
                                <option value="<?= htmlspecialchars($customer['email']) ?>" 
                                        data-name="<?= htmlspecialchars($customer['full_name']) ?>">
                                    <?= htmlspecialchars($customer['full_name']) ?> (<?= htmlspecialchars($customer['email']) ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><i class="fas fa-envelope"></i> Recipient Email *</label>
                            <input type="email" class="form-control" id="recipientEmail" 
                                   name="recipient_email" placeholder="customer@example.com" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label"><i class="fas fa-heading"></i> Subject *</label>
                            <input type="text" class="form-control" name="subject" 
                                   placeholder="Email subject" required>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label class="form-label"><i class="fas fa-barcode"></i> Courier ID (Optional)</label>
                            <input type="number" class="form-control" name="courier_id" 
                                   placeholder="Courier ID">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-file-alt"></i> Email Templates</label>
                        <div>
                            <button type="button" class="email-template-btn" onclick="loadTemplate('booking')">
                                📦 Booking Confirmation
                            </button>
                            <button type="button" class="email-template-btn" onclick="loadTemplate('update')">
                                🚚 Status Update
                            </button>
                            <button type="button" class="email-template-btn" onclick="loadTemplate('delivery')">
                                ✅ Delivery Notification
                            </button>
                            <button type="button" class="email-template-btn" onclick="loadTemplate('reminder')">
                                ⏰ Payment Reminder
                            </button>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-comment"></i> Message *</label>
                        <textarea class="form-control" name="message" id="messageBox" rows="8" 
                                  placeholder="Write your message here..." required></textarea>
                        <small class="text-muted">HTML formatting is supported</small>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" name="send_email" class="btn btn-primary btn-lg">
                            <i class="fas fa-paper-plane"></i> Send Email
                        </button>
                        <button type="reset" class="btn btn-outline-secondary btn-lg">
                            <i class="fas fa-eraser"></i> Clear
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Email History -->
            <div class="email-history-table">
                <h3 class="mb-4"><i class="fas fa-history"></i> Email History</h3>
                
                <table id="emailHistoryTable" class="table table-hover">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Recipient</th>
                            <th>Message</th>
                            <th>Tracking #</th>
                            <th>Sent By</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($email_history as $email): ?>
                        <tr>
                            <td><?= date('d M Y, h:i A', strtotime($email['sent_at'])) ?></td>
                            <td><?= htmlspecialchars($email['recipient_phone']) ?></td>
                            <td><?= htmlspecialchars(substr($email['message'], 0, 50)) ?>...</td>
                            <td>
                                <?php if ($email['tracking_number']): ?>
                                    <a href="courier-details.php?id=<?= $email['courier_id'] ?>">
                                        <?= $email['tracking_number'] ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">N/A</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($email['sent_by_name']) ?></td>
                            <td>
                                <?php if ($email['status'] === 'sent'): ?>
                                    <span class="status-badge-sent">✓ Sent</span>
                                <?php else: ?>
                                    <span class="status-badge-failed">✗ Failed</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
        </div>
    </div>
    
    <!-- Bulk Email Modal -->
    <div class="modal fade" id="bulkEmailModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-users"></i> Send Bulk Email</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Select Recipients</label>
                            <select class="form-select" name="bulk_type" required>
                                <option value="all_customers">All Active Customers</option>
                                <option value="active_bookings">Customers with Active Bookings</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Subject</label>
                            <input type="text" class="form-control" name="bulk_subject" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Message</label>
                            <textarea class="form-control" name="bulk_message" rows="6" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="send_bulk" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Send to All
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Include Footer -->
    <?php include '../includes/footer.php'; ?>
    
    <!-- Include NLP Chat Widget -->
    <?php include '../includes/nlp-chat-widget.php'; ?>
    
    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        // Initialize DataTables
        $(document).ready(function() {
            $('#emailHistoryTable').DataTable({
                order: [[0, 'desc']],
                pageLength: 25,
                language: {
                    search: "Search emails:",
                    lengthMenu: "Show _MENU_ emails"
                }
            });
        });
        
        // Customer select auto-fill
        document.getElementById('customerSelect').addEventListener('change', function() {
            const email = this.value;
            if (email) {
                document.getElementById('recipientEmail').value = email;
            }
        });
        
        // Email templates
        function loadTemplate(type) {
            const templates = {
                booking: {
                    subject: 'Booking Confirmation - Your Shipment Details',
                    message: 'Dear Customer,\n\nYour courier booking has been confirmed successfully.\n\nTracking Number: [Your Tracking Number]\nService: [Service Type]\nEstimated Delivery: [Delivery Date]\n\nThank you for choosing Fast Courier Service!\n\nBest regards,\nFast Courier Team'
                },
                update: {
                    subject: 'Shipment Status Update',
                    message: 'Dear Customer,\n\nYour shipment status has been updated.\n\nTracking Number: [Your Tracking Number]\nCurrent Status: [Status]\nLocation: [Current Location]\n\nYou can track your shipment anytime at: http://localhost/F_-CMS/track.php\n\nBest regards,\nFast Courier Team'
                },
                delivery: {
                    subject: 'Package Delivered Successfully',
                    message: 'Dear Customer,\n\nGreat news! Your package has been delivered successfully.\n\nTracking Number: [Your Tracking Number]\nDelivered On: [Delivery Date]\nDelivered To: [Receiver Name]\n\nThank you for choosing Fast Courier Service. We hope to serve you again!\n\nBest regards,\nFast Courier Team'
                },
                reminder: {
                    subject: 'Payment Reminder - Courier Booking',
                    message: 'Dear Customer,\n\nThis is a friendly reminder about your pending payment.\n\nTracking Number: [Your Tracking Number]\nAmount Due: Rs. [Amount]\nDue Date: [Due Date]\n\nPlease complete your payment at your earliest convenience.\n\nBest regards,\nFast Courier Team'
                }
            };
            
            if (templates[type]) {
                document.querySelector('input[name="subject"]').value = templates[type].subject;
                document.getElementById('messageBox').value = templates[type].message;
            }
        }
        
        // Form validation
        document.getElementById('emailForm').addEventListener('submit', function(e) {
            const email = document.getElementById('recipientEmail').value;
            if (!email || !email.match(/^[^\s@]+@[^\s@]+\.[^\s@]+$/)) {
                e.preventDefault();
                alert('Please enter a valid email address!');
                return false;
            }
        });
    </script>
    
</body>
</html>
