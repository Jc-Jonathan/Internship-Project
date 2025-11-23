<?php
/**
 * Admin - Client Action Endpoint
 * Handle approve/reject actions for client registrations
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../config_registration.php';
require_once __DIR__ . '/../auth_check.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method');
}

// Check if user is admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    jsonResponse(false, 'Unauthorized access');
}

try {
    $pdo = getDbConnection();

    // Get input
    $clientId = intval($_POST['client_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $adminMessage = trim($_POST['admin_message'] ?? '');

    // Validate input
    if ($clientId <= 0) {
        jsonResponse(false, 'Invalid client ID');
    }

    if (!in_array($action, ['approve', 'reject'])) {
        jsonResponse(false, 'Invalid action');
    }

    $newStatus = $action === 'approve' ? 'approved' : 'rejected';

    // Get client details
    $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = :id");
    $stmt->execute(['id' => $clientId]);
    $client = $stmt->fetch();

    if (!$client) {
        jsonResponse(false, 'Client not found');
    }

    if ($client['status'] !== 'pending') {
        jsonResponse(false, 'This registration has already been reviewed');
    }

    // Get admin ID
    $adminId = $_SESSION['id'] ?? null;

    // Start transaction
    $pdo->beginTransaction();

    try {
        // Update client status
        $stmt = $pdo->prepare("
            UPDATE clients 
            SET status = :status,
                admin_message = :admin_message,
                approved_by = :admin_id,
                reviewed_at = NOW()
            WHERE id = :id
        ");

        $stmt->execute([
            'status' => $newStatus,
            'admin_message' => $adminMessage,
            'admin_id' => $adminId,
            'id' => $clientId
        ]);

        // Log the action
        $stmt = $pdo->prepare("
            INSERT INTO registration_audit_log (
                client_id, admin_id, action, old_status, new_status, message, ip_address
            ) VALUES (
                :client_id, :admin_id, :action, :old_status, :new_status, :message, :ip_address
            )
        ");

        $stmt->execute([
            'client_id' => $clientId,
            'admin_id' => $adminId,
            'action' => $action === 'approve' ? 'approved' : 'rejected',
            'old_status' => 'pending',
            'new_status' => $newStatus,
            'message' => $adminMessage,
            'ip_address' => getClientIp()
        ]);

        $pdo->commit();

        // Send email notification to client
        $emailSent = sendDecisionEmail(
            $client['email'],
            $client['full_name'],
            $newStatus,
            $adminMessage
        );

        if (!$emailSent) {
            error_log("Failed to send decision email to: " . $client['email']);
        }

        // Return success
        $actionText = $action === 'approve' ? 'approved' : 'rejected';
        jsonResponse(true, "Registration has been $actionText successfully.", [
            'new_status' => $newStatus,
            'client_id' => $clientId
        ]);

    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }

} catch (PDOException $e) {
    error_log("Database error in client_action.php: " . $e->getMessage());
    jsonResponse(false, 'A database error occurred. Please try again.');
} catch (Exception $e) {
    error_log("Error in client_action.php: " . $e->getMessage());
    jsonResponse(false, 'An error occurred. Please try again.');
}

/**
 * Send decision email to client
 */
function sendDecisionEmail($toEmail, $fullName, $status, $adminMessage)
{
    $mail = new PHPMailer(true);

    try {
        // Server settings
        if (SMTP_ENABLED) {
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USERNAME;
            $mail->Password = SMTP_PASSWORD;
            $mail->SMTPSecure = SMTP_SECURE;
            $mail->Port = SMTP_PORT;
        }

        // Recipients
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($toEmail);

        // Content
        $mail->isHTML(true);

        if ($status === 'approved') {
            $mail->Subject = 'Registration Approved - ' . COMPANY_NAME;
            $mail->Body = getApprovalEmailTemplate($fullName, $adminMessage);
            $mail->AltBody = getApprovalEmailPlainText($fullName, $adminMessage);
        } else {
            $mail->Subject = 'Registration Update - ' . COMPANY_NAME;
            $mail->Body = getRejectionEmailTemplate($fullName, $adminMessage);
            $mail->AltBody = getRejectionEmailPlainText($fullName, $adminMessage);
        }

        $mail->send();
        return true;

    } catch (Exception $e) {
        error_log("PHPMailer error: " . $mail->ErrorInfo);
        return false;
    }
}

/**
 * Approval email HTML template
 */
function getApprovalEmailTemplate($fullName, $adminMessage)
{
    return '
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body {
                font-family: Arial, sans-serif;
                line-height: 1.6;
                color: #333;
                background-color: #f4f4f4;
            }
            .container {
                max-width: 600px;
                margin: 0 auto;
                background: white;
                border-radius: 10px;
                overflow: hidden;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            }
            .header {
                background: linear-gradient(135deg, #10b981 0%, #059669 100%);
                color: white;
                padding: 40px 30px;
                text-align: center;
            }
            .header h1 {
                margin: 0;
                font-size: 28px;
            }
            .header .icon {
                font-size: 60px;
                margin-bottom: 10px;
            }
            .content {
                padding: 40px 30px;
            }
            .success-box {
                background: #d1fae5;
                border-left: 4px solid #10b981;
                padding: 15px;
                margin: 20px 0;
                border-radius: 4px;
            }
            .message-box {
                background: #f3f4f6;
                border-left: 4px solid #6366f1;
                padding: 15px;
                margin: 20px 0;
                border-radius: 4px;
            }
            .button {
                display: inline-block;
                padding: 14px 28px;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                text-decoration: none;
                border-radius: 8px;
                font-weight: bold;
                margin-top: 20px;
            }
            .footer {
                background: #f8f9fa;
                padding: 20px 30px;
                text-align: center;
                font-size: 12px;
                color: #666;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <div class="icon">🎉</div>
                <h1>Congratulations!</h1>
                <p style="margin: 10px 0 0 0; font-size: 16px;">Your registration has been approved</p>
            </div>
            <div class="content">
                <p>Dear ' . htmlspecialchars($fullName) . ',</p>
                
                <div class="success-box">
                    <p style="margin: 0;"><strong>✓ Your registration with ' . COMPANY_NAME . ' has been approved!</strong></p>
                </div>
                
                <p>We are pleased to inform you that your registration request has been reviewed and approved by our team.</p>
                
                ' . ($adminMessage ? '
                <div class="message-box">
                    <p style="margin: 0 0 5px 0;"><strong>Message from our team:</strong></p>
                    <p style="margin: 0;">' . nl2br(htmlspecialchars($adminMessage)) . '</p>
                </div>
                ' : '') . '
                
                <h3 style="color: #1f2937; margin-top: 30px;">Next Steps:</h3>
                <ol style="padding-left: 20px; margin: 10px 0;">
                    <li style="margin-bottom: 10px;">You can now log in to your account</li>
                    <li style="margin-bottom: 10px;">Browse our exclusive diamond collection</li>
                    <li style="margin-bottom: 10px;">Contact our team for any assistance</li>
                </ol>
                
                <div style="text-align: center;">
                    <a href="' . COMPANY_WEBSITE . '" class="button">Access Your Account</a>
                </div>
                
                <p style="margin-top: 30px;">If you have any questions, please don\'t hesitate to contact us at 
                   <a href="mailto:' . SUPPORT_EMAIL . '" style="color: #667eea;">' . SUPPORT_EMAIL . '</a></p>
                
                <p style="margin-top: 30px;">Welcome to the ' . COMPANY_NAME . ' family!</p>
                
                <p style="margin-top: 20px;">Best regards,<br><strong>' . COMPANY_NAME . ' Team</strong></p>
            </div>
            <div class="footer">
                <p>This is an automated email from ' . COMPANY_NAME . '.<br>
                Please do not reply to this email.</p>
                <p style="margin-top: 10px;">
                    <a href="' . COMPANY_WEBSITE . '" style="color: #667eea;">Visit our website</a>
                </p>
            </div>
        </div>
    </body>
    </html>
    ';
}

/**
 * Rejection email HTML template
 */
function getRejectionEmailTemplate($fullName, $adminMessage)
{
    return '
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body {
                font-family: Arial, sans-serif;
                line-height: 1.6;
                color: #333;
                background-color: #f4f4f4;
            }
            .container {
                max-width: 600px;
                margin: 0 auto;
                background: white;
                border-radius: 10px;
                overflow: hidden;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            }
            .header {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                padding: 40px 30px;
                text-align: center;
            }
            .header h1 {
                margin: 0;
                font-size: 24px;
            }
            .content {
                padding: 40px 30px;
            }
            .message-box {
                background: #fef3c7;
                border-left: 4px solid #f59e0b;
                padding: 15px;
                margin: 20px 0;
                border-radius: 4px;
            }
            .footer {
                background: #f8f9fa;
                padding: 20px 30px;
                text-align: center;
                font-size: 12px;
                color: #666;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>Registration Update</h1>
            </div>
            <div class="content">
                <p>Dear ' . htmlspecialchars($fullName) . ',</p>
                
                <p>Thank you for your interest in ' . COMPANY_NAME . '.</p>
                
                <p>After careful review, we regret to inform you that we are unable to approve your registration at this time.</p>
                
                ' . ($adminMessage ? '
                <div class="message-box">
                    <p style="margin: 0 0 5px 0;"><strong>Additional Information:</strong></p>
                    <p style="margin: 0;">' . nl2br(htmlspecialchars($adminMessage)) . '</p>
                </div>
                ' : '') . '
                
                <p>If you believe this decision was made in error or if you have additional information that may help us reconsider, 
                   please don\'t hesitate to contact us at <a href="mailto:' . SUPPORT_EMAIL . '" style="color: #667eea;">' . SUPPORT_EMAIL . '</a></p>
                
                <p style="margin-top: 30px;">Thank you for your understanding.</p>
                
                <p style="margin-top: 20px;">Best regards,<br><strong>' . COMPANY_NAME . ' Team</strong></p>
            </div>
            <div class="footer">
                <p>This is an automated email from ' . COMPANY_NAME . '.<br>
                Please do not reply to this email.</p>
                <p style="margin-top: 10px;">
                    <a href="' . COMPANY_WEBSITE . '" style="color: #667eea;">Visit our website</a>
                </p>
            </div>
        </div>
    </body>
    </html>
    ';
}

/**
 * Plain text version of approval email
 */
function getApprovalEmailPlainText($fullName, $adminMessage)
{
    $text = "Dear $fullName,\n\n";
    $text .= "CONGRATULATIONS! Your registration with " . COMPANY_NAME . " has been approved!\n\n";
    
    if ($adminMessage) {
        $text .= "Message from our team:\n";
        $text .= "$adminMessage\n\n";
    }
    
    $text .= "Next Steps:\n";
    $text .= "1. You can now log in to your account\n";
    $text .= "2. Browse our exclusive diamond collection\n";
    $text .= "3. Contact our team for any assistance\n\n";
    
    $text .= "Visit: " . COMPANY_WEBSITE . "\n\n";
    $text .= "For support: " . SUPPORT_EMAIL . "\n\n";
    $text .= "Welcome to the " . COMPANY_NAME . " family!\n\n";
    $text .= "Best regards,\n" . COMPANY_NAME . " Team";
    
    return $text;
}

/**
 * Plain text version of rejection email
 */
function getRejectionEmailPlainText($fullName, $adminMessage)
{
    $text = "Dear $fullName,\n\n";
    $text .= "Thank you for your interest in " . COMPANY_NAME . ".\n\n";
    $text .= "After careful review, we regret to inform you that we are unable to approve your registration at this time.\n\n";
    
    if ($adminMessage) {
        $text .= "Additional Information:\n";
        $text .= "$adminMessage\n\n";
    }
    
    $text .= "If you believe this decision was made in error or if you have additional information, ";
    $text .= "please contact us at " . SUPPORT_EMAIL . "\n\n";
    $text .= "Thank you for your understanding.\n\n";
    $text .= "Best regards,\n" . COMPANY_NAME . " Team";
    
    return $text;
}
