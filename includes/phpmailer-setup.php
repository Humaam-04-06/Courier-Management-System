<?php
/**
 * PHPMailer Setup for Real Email Sending
 * This file configures PHPMailer to send emails via Gmail SMTP
 */

// Download PHPMailer if not exists
$phpmailer_path = __DIR__ . '/../libs/PHPMailer';

if (!file_exists($phpmailer_path)) {
    // PHPMailer will be downloaded manually
    // For now, use a lightweight alternative
}

/**
 * Send email using SMTP (Manual implementation)
 * Works with Gmail SMTP
 */
function sendEmailViaSMTP($to, $subject, $html_body, $from_email, $from_name) {
    // Gmail SMTP settings
    $smtp_host = 'smtp.gmail.com';
    $smtp_port = 587; // TLS port
    $smtp_username = SMTP_USERNAME;
    $smtp_password = SMTP_PASSWORD;
    
    // Prepare email headers
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: {$from_name} <{$from_email}>\r\n";
    $headers .= "Reply-To: {$from_email}\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
    
    // Try different sending methods
    
    // Method 1: Use fsockopen to connect directly to Gmail SMTP
    try {
        $socket = @fsockopen('ssl://' . $smtp_host, 465, $errno, $errstr, 30);
        
        if ($socket) {
            // SMTP handshake
            fgets($socket, 515);
            fputs($socket, "EHLO " . $_SERVER['SERVER_NAME'] . "\r\n");
            $response = fgets($socket, 515);
            
            // Authenticate
            fputs($socket, "AUTH LOGIN\r\n");
            fgets($socket, 515);
            
            fputs($socket, base64_encode($smtp_username) . "\r\n");
            fgets($socket, 515);
            
            fputs($socket, base64_encode($smtp_password) . "\r\n");
            $auth_response = fgets($socket, 515);
            
            if (strpos($auth_response, '235') !== false) {
                // Authentication successful
                
                // Send MAIL FROM
                fputs($socket, "MAIL FROM: <{$from_email}>\r\n");
                fgets($socket, 515);
                
                // Send RCPT TO
                fputs($socket, "RCPT TO: <{$to}>\r\n");
                fgets($socket, 515);
                
                // Send DATA
                fputs($socket, "DATA\r\n");
                fgets($socket, 515);
                
                // Send email content
                $email_content = "From: {$from_name} <{$from_email}>\r\n";
                $email_content .= "To: {$to}\r\n";
                $email_content .= "Subject: {$subject}\r\n";
                $email_content .= $headers . "\r\n";
                $email_content .= $html_body . "\r\n";
                $email_content .= ".\r\n";
                
                fputs($socket, $email_content);
                $send_response = fgets($socket, 515);
                
                // QUIT
                fputs($socket, "QUIT\r\n");
                fclose($socket);
                
                return strpos($send_response, '250') !== false;
            }
            
            fclose($socket);
        }
    } catch (Exception $e) {
        error_log("SMTP Error: " . $e->getMessage());
    }
    
    // Method 2: Fallback to PHP mail() with SMTP ini settings
    ini_set('SMTP', $smtp_host);
    ini_set('smtp_port', $smtp_port);
    ini_set('sendmail_from', $from_email);
    
    return @mail($to, $subject, $html_body, $headers);
}
?>
