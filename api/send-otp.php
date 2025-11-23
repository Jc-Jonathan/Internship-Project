<?php
/**
 * Send OTP API Endpoint
 * POST /api/send-otp.php
 * 
 * Generates and sends an OTP to the provided email address
 * with rate limiting and security measures.
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../config_registration.php';
require_once __DIR__ . '/../vendor/autoload.php'; // PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method');
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
$email = $input['email'] ?? '';

// Validate email
if (empty($email) || !validateEmail($email)) {
    jsonResponse(false, 'Invalid email address');
}

$email = strtolower(trim($email));
$clientIp = getClientIp();

try {
    $pdo = getDbConnection();

    // ==================== RATE LIMITING ====================

    // Check email rate limit
    $stmt = $pdo->prepare("
        SELECT request_count, reset_at 
        FROM otp_rate_limits 
        WHERE identifier = :email AND reset_at > NOW()
    ");
    $stmt->execute(['email' => $email]);
    $emailLimit = $stmt->fetch();

    if ($emailLimit && $emailLimit['request_count'] >= OTP_RATE_LIMIT_COUNT) {
        $resetTime = strtotime($emailLimit['reset_at']);
        $waitMinutes = ceil(($resetTime - time()) / 60);
        jsonResponse(false, "Too many OTP requests. Please try again in {$waitMinutes} minutes.");
    }

    // Check IP rate limit
    $stmt = $pdo->prepare("
        SELECT request_count, reset_at 
        FROM otp_rate_limits 
        WHERE identifier = :ip AND reset_at > NOW()
    ");
    $stmt->execute(['ip' => $clientIp]);
    $ipLimit = $stmt->fetch();

    if ($ipLimit && $ipLimit['request_count'] >= OTP_RATE_LIMIT_COUNT * 2) {
        jsonResponse(false, 'Too many requests from your IP address. Please try again later.');
    }

    // Update or insert rate limit for email
    $resetAt = date('Y-m-d H:i:s', strtotime('+' . OTP_RATE_LIMIT_HOURS . ' hours'));
    $stmt = $pdo->prepare("
        INSERT INTO otp_rate_limits (identifier, request_count, reset_at)
        VALUES (:identifier, 1, :reset_at)
        ON DUPLICATE KEY UPDATE 
            request_count = request_count + 1,
            last_request_at = NOW(),
            reset_at = IF(reset_at < NOW(), :reset_at, reset_at)
    ");
    $stmt->execute([
        'identifier' => $email,
        'reset_at' => $resetAt
    ]);

    // Update rate limit for IP
    $stmt->execute([
        'identifier' => $clientIp,
        'reset_at' => $resetAt
    ]);

    // ==================== GENERATE OTP ====================

    // Generate 6-digit OTP
    $otp = str_pad(random_int(100000, 999999), OTP_LENGTH, '0', STR_PAD_LEFT);

    // Hash OTP for storage (using HMAC with secret key)
    $otpHash = hash_hmac('sha256', $otp, OTP_SECRET_KEY);

    // Calculate expiry time
    $expiresAt = date('Y-m-d H:i:s', strtotime('+' . OTP_EXPIRY_MINUTES . ' minutes'));

    // ==================== STORE OTP ====================

    // Invalidate old OTPs for this email
    $stmt = $pdo->prepare("
        UPDATE email_otps 
        SET verified = 1 
        WHERE email = :email AND verified = 0
    ");
    $stmt->execute(['email' => $email]);

    // Insert new OTP
    $stmt = $pdo->prepare("
        INSERT INTO email_otps (email, otp_hash, expires_at, ip_address, user_agent)
        VALUES (:email, :otp_hash, :expires_at, :ip_address, :user_agent)
    ");
    $stmt->execute([
        'email' => $email,
        'otp_hash' => $otpHash,
        'expires_at' => $expiresAt,
        'ip_address' => $clientIp,
        'user_agent' => getUserAgent()
    ]);

    // ==================== SEND EMAIL ====================

    $emailSent = sendOtpEmail($email, $otp, OTP_EXPIRY_MINUTES);

    if (!$emailSent) {
        error_log("Failed to send OTP email to: $email");
        jsonResponse(false, 'Failed to send OTP. Please try again or contact support.');
    }

    // Log success (don't log the actual OTP)
    error_log("OTP sent successfully to: $email (expires in " . OTP_EXPIRY_MINUTES . " minutes)");

    jsonResponse(true, 'OTP sent successfully to your email', [
        'expiry_minutes' => OTP_EXPIRY_MINUTES
    ]);

} catch (PDOException $e) {
    error_log("Database error in send-otp.php: " . $e->getMessage());
    jsonResponse(false, 'An error occurred. Please try again later.');
} catch (Exception $e) {
    error_log("Error in send-otp.php: " . $e->getMessage());
    jsonResponse(false, 'An error occurred. Please try again later.');
}

/**
 * Send OTP email using PHPMailer
 */
function sendOtpEmail($toEmail, $otp, $expiryMinutes)
{
    $mail = new PHPMailer(true);

    try {
        // SMTP configuration
        if (SMTP_ENABLED) {
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USERNAME;
            $mail->Password = SMTP_PASSWORD;
            $mail->SMTPSecure = SMTP_SECURE;
            $mail->Port = SMTP_PORT;
        }

        // Email settings
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($toEmail);
        $mail->isHTML(true);

        // Email content
        $mail->Subject = 'Your ' . COMPANY_NAME . ' Verification Code';

        $mail->Body = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #7b2ff7, #f83077); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
                .otp-box { background: white; border: 2px dashed #7b2ff7; padding: 20px; text-align: center; margin: 20px 0; border-radius: 8px; }
                .otp-code { font-size: 32px; font-weight: bold; color: #7b2ff7; letter-spacing: 8px; }
                .warning { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0; }
                .footer { text-align: center; margin-top: 20px; font-size: 12px; color: #666; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1 style="margin: 0;">🔐 Email Verification</h1>
                    <p style="margin: 10px 0 0 0; opacity: 0.9;">Welcome to ' . COMPANY_NAME . '</p>
                </div>
                <div class="content">
                    <p>Hello,</p>
                    <p>Thank you for registering with <strong>' . COMPANY_NAME . '</strong>. To complete your registration, please use the verification code below:</p>
                    
                    <div class="otp-box">
                        <p style="margin: 0 0 10px 0; color: #666; font-size: 14px;">Your Verification Code</p>
                        <div class="otp-code">' . $otp . '</div>
                        <p style="margin: 10px 0 0 0; color: #666; font-size: 12px;">Valid for ' . $expiryMinutes . ' minutes</p>
                    </div>
                    
                    <div class="warning">
                        <strong>⚠️ Security Notice:</strong><br>
                        • This code expires in <strong>' . $expiryMinutes . ' minutes</strong><br>
                        • Never share this code with anyone<br>
                        • Our team will never ask for this code<br>
                        • If you didn\'t request this code, please ignore this email
                    </div>
                    
                    <p>If you need assistance, please contact us at <a href="mailto:' . SUPPORT_EMAIL . '">' . SUPPORT_EMAIL . '</a></p>
                    
                    <div class="footer">
                        <p>© ' . date('Y') . ' ' . COMPANY_NAME . '. All rights reserved.</p>
                        <p><a href="' . COMPANY_WEBSITE . '">' . COMPANY_WEBSITE . '</a></p>
                    </div>
                </div>
            </div>
        </body>
        </html>
        ';

        $mail->AltBody = "Your " . COMPANY_NAME . " verification code is: $otp\n\n"
            . "This code expires in $expiryMinutes minutes.\n\n"
            . "If you didn't request this code, please ignore this email.\n\n"
            . "For support, contact: " . SUPPORT_EMAIL;

        $mail->send();
        return true;

    } catch (Exception $e) {
        error_log("PHPMailer Error: " . $mail->ErrorInfo);
        return false;
    }
}
