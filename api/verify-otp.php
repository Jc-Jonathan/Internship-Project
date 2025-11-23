<?php
/**
 * Verify OTP API Endpoint
 * POST /api/verify-otp.php
 * 
 * Verifies the OTP code provided by the user
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../config_registration.php';

header('Content-Type: application/json');

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method');
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
$email = $input['email'] ?? '';
$otp = $input['otp'] ?? '';

// Validate inputs
if (empty($email) || !validateEmail($email)) {
    jsonResponse(false, 'Invalid email address');
}

if (empty($otp) || !preg_match('/^\d{' . OTP_LENGTH . '}$/', $otp)) {
    jsonResponse(false, 'Invalid OTP format');
}

$email = strtolower(trim($email));
$clientIp = getClientIp();

try {
    $pdo = getDbConnection();

    // ==================== FETCH LATEST OTP ====================

    $stmt = $pdo->prepare("
        SELECT id, otp_hash, expires_at, attempts, verified
        FROM email_otps
        WHERE email = :email 
        AND verified = 0
        ORDER BY created_at DESC
        LIMIT 1
    ");
    $stmt->execute(['email' => $email]);
    $otpRecord = $stmt->fetch();

    if (!$otpRecord) {
        jsonResponse(false, 'No valid OTP found. Please request a new one.');
    }

    // ==================== CHECK EXPIRY ====================

    if (strtotime($otpRecord['expires_at']) < time()) {
        jsonResponse(false, 'OTP has expired. Please request a new one.');
    }

    // ==================== CHECK ATTEMPTS ====================

    if ($otpRecord['attempts'] >= OTP_MAX_ATTEMPTS) {
        jsonResponse(false, 'Maximum attempts exceeded. Please request a new OTP.');
    }

    // ==================== VERIFY OTP ====================

    // Hash the provided OTP
    $providedHash = hash_hmac('sha256', $otp, OTP_SECRET_KEY);

    // Increment attempts
    $stmt = $pdo->prepare("
        UPDATE email_otps 
        SET attempts = attempts + 1 
        WHERE id = :id
    ");
    $stmt->execute(['id' => $otpRecord['id']]);

    // Compare hashes using timing-safe comparison
    if (!hash_equals($otpRecord['otp_hash'], $providedHash)) {
        $remainingAttempts = OTP_MAX_ATTEMPTS - ($otpRecord['attempts'] + 1);

        if ($remainingAttempts > 0) {
            jsonResponse(false, "Invalid OTP. You have $remainingAttempts attempt(s) remaining.");
        } else {
            jsonResponse(false, 'Invalid OTP. Maximum attempts exceeded. Please request a new OTP.');
        }
    }

    // ==================== SUCCESS ====================

    // Mark OTP as verified
    $stmt = $pdo->prepare("
        UPDATE email_otps 
        SET verified = 1 
        WHERE id = :id
    ");
    $stmt->execute(['id' => $otpRecord['id']]);

    // Create session token for verified email
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $verificationToken = bin2hex(random_bytes(32));
    $_SESSION['email_verified'] = $email;
    $_SESSION['verification_token'] = $verificationToken;
    $_SESSION['verification_time'] = time();

    error_log("OTP verified successfully for email: $email");

    jsonResponse(true, 'Email verified successfully', [
        'email' => $email,
        'verification_token' => $verificationToken
    ]);

} catch (PDOException $e) {
    error_log("Database error in verify-otp.php: " . $e->getMessage());
    jsonResponse(false, 'An error occurred. Please try again later.');
} catch (Exception $e) {
    error_log("Error in verify-otp.php: " . $e->getMessage());
    jsonResponse(false, 'An error occurred. Please try again later.');
}
