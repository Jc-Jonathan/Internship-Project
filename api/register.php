<?php
/**
 * Client Registration API Endpoint
 * POST /api/register.php
 * 
 * Handles final registration submission after OTP verification
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../config_registration.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method');
}

// Start session to check verification
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    $pdo = getDbConnection();

    // ==================== VALIDATE CSRF TOKEN ====================

    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!validateCsrfToken($csrfToken)) {
        jsonResponse(false, 'Invalid security token. Please refresh and try again.');
    }

    // ==================== VERIFY EMAIL VERIFICATION ====================

    $email = $_POST['email'] ?? '';
    $verificationToken = $_POST['verification_token'] ?? '';

    if (empty($email) || !validateEmail($email)) {
        jsonResponse(false, 'Invalid email address');
    }

    $email = strtolower(trim($email));

    // Check if email was verified in session
    if (!isset($_SESSION['email_verified']) || $_SESSION['email_verified'] !== $email) {
        jsonResponse(false, 'Email not verified. Please complete email verification first.');
    }

    if (!isset($_SESSION['verification_token']) || $_SESSION['verification_token'] !== $verificationToken) {
        jsonResponse(false, 'Invalid verification token. Please verify your email again.');
    }

    // Check verification age (must be within 30 minutes)
    if (!isset($_SESSION['verification_time']) || (time() - $_SESSION['verification_time']) > 1800) {
        jsonResponse(false, 'Email verification expired. Please verify your email again.');
    }

    // ==================== CHECK IF EMAIL ALREADY REGISTERED ====================

    $stmt = $pdo->prepare("SELECT id, status FROM clients WHERE email = :email");
    $stmt->execute(['email' => $email]);
    $existingClient = $stmt->fetch();

    if ($existingClient) {
        $status = $existingClient['status'];
        if ($status === 'approved') {
            jsonResponse(false, 'This email is already registered and approved. Please login.');
        } elseif ($status === 'pending') {
            jsonResponse(false, 'A registration request with this email is already pending review.');
        } elseif ($status === 'rejected') {
            jsonResponse(false, 'A previous registration request was rejected. Please contact support.');
        }
    }

    // ==================== VALIDATE INPUT FIELDS ====================

    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $dob = $_POST['dob'] ?? null;
    $gender = $_POST['gender'] ?? null;
    $notes = trim($_POST['notes'] ?? '');

    // Required fields
    if (empty($fullName)) {
        jsonResponse(false, 'Full name is required');
    }

    if (empty($phone)) {
        jsonResponse(false, 'Phone number is required');
    }

    // Validate phone format (basic)
    if (!preg_match('/^[0-9\+\-\(\)\s]+$/', $phone)) {
        jsonResponse(false, 'Invalid phone number format');
    }

    // Validate DOB if provided
    if (!empty($dob)) {
        $dobDate = DateTime::createFromFormat('Y-m-d', $dob);
        if (!$dobDate) {
            jsonResponse(false, 'Invalid date of birth format');
        }

        // Check if not in future
        if ($dobDate > new DateTime()) {
            jsonResponse(false, 'Date of birth cannot be in the future');
        }

        // Check reasonable age (at least 18 years old)
        $age = $dobDate->diff(new DateTime())->y;
        if ($age < 18) {
            jsonResponse(false, 'You must be at least 18 years old to register');
        }
    }

    // Validate gender if provided
    $validGenders = ['male', 'female', 'other'];
    if (!empty($gender) && !in_array($gender, $validGenders)) {
        jsonResponse(false, 'Invalid gender value');
    }

    // ==================== HANDLE PHOTO UPLOAD ====================

    $photoPath = null;
    $thumbnailPath = null;

    if (!isset($_FILES['photo']) || $_FILES['photo']['error'] === UPLOAD_ERR_NO_FILE) {
        jsonResponse(false, 'Profile photo is required');
    }

    $uploadResult = handlePhotoUpload($_FILES['photo']);
    if (!$uploadResult['success']) {
        jsonResponse(false, $uploadResult['message']);
    }

    $photoPath = $uploadResult['photo_path'];
    $thumbnailPath = $uploadResult['thumbnail_path'];

    // ==================== INSERT CLIENT RECORD ====================

    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare("
            INSERT INTO clients (
                full_name, email, email_verified, phone, address, 
                dob, gender, photo_path, thumbnail_path, notes, status
            ) VALUES (
                :full_name, :email, 1, :phone, :address,
                :dob, :gender, :photo_path, :thumbnail_path, :notes, 'pending'
            )
        ");

        $stmt->execute([
            'full_name' => $fullName,
            'email' => $email,
            'phone' => $phone,
            'address' => $address,
            'dob' => $dob ?: null,
            'gender' => $gender ?: null,
            'photo_path' => $photoPath,
            'thumbnail_path' => $thumbnailPath,
            'notes' => $notes
        ]);

        $clientId = $pdo->lastInsertId();

        // Log the registration
        $stmt = $pdo->prepare("
            INSERT INTO registration_audit_log (client_id, action, new_status, ip_address)
            VALUES (:client_id, 'submitted', 'pending', :ip_address)
        ");
        $stmt->execute([
            'client_id' => $clientId,
            'ip_address' => getClientIp()
        ]);

        $pdo->commit();

        // Clear email verification session
        unset($_SESSION['email_verified']);
        unset($_SESSION['verification_token']);
        unset($_SESSION['verification_time']);

        // Send confirmation email
        sendRegistrationConfirmationEmail($email, $fullName);

        error_log("New client registration: ID=$clientId, Email=$email, Name=$fullName");

        jsonResponse(true, 'Registration submitted successfully! Please wait for admin approval.', [
            'client_id' => $clientId
        ]);

    } catch (Exception $e) {
        $pdo->rollBack();

        // Clean up uploaded files on error
        if ($photoPath && file_exists($photoPath)) {
            unlink($photoPath);
        }
        if ($thumbnailPath && file_exists($thumbnailPath)) {
            unlink($thumbnailPath);
        }

        throw $e;
    }

} catch (PDOException $e) {
    error_log("Database error in register.php: " . $e->getMessage());
    jsonResponse(false, 'An error occurred during registration. Please try again later.');
} catch (Exception $e) {
    error_log("Error in register.php: " . $e->getMessage());
    jsonResponse(false, 'An error occurred. Please try again later.');
}

/**
 * Handle photo upload with validation and thumbnail creation
 */
function handlePhotoUpload($file)
{
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload failed. Please try again.'];
    }

    // Check file size
    if ($file['size'] > MAX_UPLOAD_SIZE) {
        $maxSizeMB = MAX_UPLOAD_SIZE / (1024 * 1024);
        return ['success' => false, 'message' => "File size must not exceed {$maxSizeMB}MB"];
    }

    // Verify MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, ALLOWED_IMAGE_TYPES)) {
        return ['success' => false, 'message' => 'Invalid file type. Only JPG and PNG images are allowed.'];
    }

    // Verify image dimensions
    $imageInfo = getimagesize($file['tmp_name']);
    if ($imageInfo === false) {
        return ['success' => false, 'message' => 'Invalid image file.'];
    }

    // Check minimum dimensions (200x200)
    if ($imageInfo[0] < 200 || $imageInfo[1] < 200) {
        return ['success' => false, 'message' => 'Image must be at least 200x200 pixels.'];
    }

    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    if (!in_array(strtolower($extension), ALLOWED_EXTENSIONS)) {
        $extension = 'jpg';
    }

    $uniqueId = uniqid('client_', true);
    $filename = $uniqueId . '.' . $extension;
    $thumbnailFilename = $uniqueId . '_thumb.' . $extension;

    // Create client directory
    $clientDir = UPLOAD_BASE_DIR . 'pending/';
    if (!is_dir($clientDir)) {
        mkdir($clientDir, 0755, true);
    }

    $photoPath = $clientDir . $filename;
    $thumbnailPath = $clientDir . $thumbnailFilename;

    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $photoPath)) {
        return ['success' => false, 'message' => 'Failed to save uploaded file.'];
    }

    // Set proper permissions
    chmod($photoPath, 0644);

    // Create thumbnail
    $thumbResult = createThumbnail($photoPath, $thumbnailPath, THUMBNAIL_WIDTH, THUMBNAIL_HEIGHT);
    if (!$thumbResult) {
        return ['success' => false, 'message' => 'Failed to create thumbnail.'];
    }

    return [
        'success' => true,
        'photo_path' => $photoPath,
        'thumbnail_path' => $thumbnailPath
    ];
}

/**
 * Create thumbnail image
 */
function createThumbnail($srcPath, $destPath, $maxWidth, $maxHeight)
{
    try {
        $imageInfo = getimagesize($srcPath);
        $srcWidth = $imageInfo[0];
        $srcHeight = $imageInfo[1];
        $mimeType = $imageInfo['mime'];

        // Create source image
        switch ($mimeType) {
            case 'image/jpeg':
                $srcImage = imagecreatefromjpeg($srcPath);
                break;
            case 'image/png':
                $srcImage = imagecreatefrompng($srcPath);
                break;
            default:
                return false;
        }

        if (!$srcImage) {
            return false;
        }

        // Calculate dimensions maintaining aspect ratio
        $aspectRatio = $srcWidth / $srcHeight;

        if ($aspectRatio > 1) {
            $thumbWidth = $maxWidth;
            $thumbHeight = $maxWidth / $aspectRatio;
        } else {
            $thumbHeight = $maxHeight;
            $thumbWidth = $maxHeight * $aspectRatio;
        }

        // Create thumbnail
        $thumbImage = imagecreatetruecolor($thumbWidth, $thumbHeight);

        // Preserve transparency for PNG
        if ($mimeType === 'image/png') {
            imagealphablending($thumbImage, false);
            imagesavealpha($thumbImage, true);
            $transparent = imagecolorallocatealpha($thumbImage, 255, 255, 255, 127);
            imagefilledrectangle($thumbImage, 0, 0, $thumbWidth, $thumbHeight, $transparent);
        }

        // Resample
        imagecopyresampled(
            $thumbImage,
            $srcImage,
            0,
            0,
            0,
            0,
            $thumbWidth,
            $thumbHeight,
            $srcWidth,
            $srcHeight
        );

        // Save thumbnail
        $saved = false;
        switch ($mimeType) {
            case 'image/jpeg':
                $saved = imagejpeg($thumbImage, $destPath, 85);
                break;
            case 'image/png':
                $saved = imagepng($thumbImage, $destPath, 8);
                break;
        }

        imagedestroy($srcImage);
        imagedestroy($thumbImage);

        if ($saved) {
            chmod($destPath, 0644);
        }

        return $saved;

    } catch (Exception $e) {
        error_log("Thumbnail creation error: " . $e->getMessage());
        return false;
    }
}

/**
 * Send registration confirmation email
 */
function sendRegistrationConfirmationEmail($toEmail, $fullName)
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

        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($toEmail);
        $mail->isHTML(true);

        $mail->Subject = 'Registration Received - ' . COMPANY_NAME;

        $mail->Body = '
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #7b2ff7, #f83077); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
                .info-box { background: #e7f3ff; border-left: 4px solid #2196F3; padding: 15px; margin: 20px 0; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1 style="margin: 0;">✅ Registration Received!</h1>
                </div>
                <div class="content">
                    <p>Dear ' . htmlspecialchars($fullName) . ',</p>
                    <p>Thank you for submitting your registration request to <strong>' . COMPANY_NAME . '</strong>.</p>
                    
                    <div class="info-box">
                        <h3 style="margin-top: 0;">📋 Next Steps:</h3>
                        <ol>
                            <li>Our admin team will review your registration</li>
                            <li>You will receive an email notification with the decision</li>
                            <li>If approved, you will receive login credentials</li>
                        </ol>
                    </div>
                    
                    <p><strong>Review Time:</strong> Typically 1-2 business days</p>
                    
                    <p>If you have any questions, please contact us at <a href="mailto:' . SUPPORT_EMAIL . '">' . SUPPORT_EMAIL . '</a></p>
                    
                    <p style="margin-top: 30px;">Best regards,<br><strong>' . COMPANY_NAME . ' Team</strong></p>
                </div>
            </div>
        </body>
        </html>
        ';

        $mail->AltBody = "Dear $fullName,\n\n"
            . "Thank you for submitting your registration request to " . COMPANY_NAME . ".\n\n"
            . "Our admin team will review your application and notify you via email.\n\n"
            . "For support: " . SUPPORT_EMAIL;

        $mail->send();
        return true;

    } catch (Exception $e) {
        error_log("Failed to send confirmation email: " . $mail->ErrorInfo);
        return false;
    }
}
