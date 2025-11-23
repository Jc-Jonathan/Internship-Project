# DS Diamonds - Modern Client Registration System

## Overview

A modernized client registration system with:
- ✅ Email verification via OTP (One-Time Password)
- ✅ Photo upload with thumbnail generation
- ✅ Admin approval workflow
- ✅ Security features (CSRF, rate-limiting, input validation)
- ✅ Email notifications at each stage
- ✅ Responsive, modern UI with Tailwind CSS

## 📋 Features

### Client-Side
- Modern registration form with real-time validation
- Email verification with 6-digit OTP
- Photo upload with preview and validation
- Responsive design (mobile-first)
- Progress indicators and helpful messages

### Admin-Side
- Dashboard to review pending registrations
- View detailed client information with photos
- Approve/reject with custom messages
- Audit logging of all actions
- Search and filter capabilities

### Security
- CSRF protection on all forms
- Rate limiting (max 3 OTP requests per hour per email/IP)
- OTP hashing with HMAC-SHA256
- SQL injection prevention with prepared statements
- Secure file uploads with type/size validation
- Session-based email verification tracking

## 🚀 Installation

### Prerequisites
- PHP 8.0 or higher
- MySQL 5.7+ or MariaDB 10.2+
- Composer (for dependencies)
- SMTP server or Gmail account for sending emails

### Step 1: Install Dependencies

```bash
cd c:\wamp64\www\ds_diamonds
composer install
```

This will install:
- PHPOffice/PhpSpreadsheet (existing)
- **PHPMailer** (for email sending)

### Step 2: Database Setup

1. Run the SQL schema to create required tables:

```bash
# Using MySQL command line
mysql -u root -p ds_diamonds_db < schema_registration.sql

# Or import via phpMyAdmin
```

This creates the following tables:
- `clients` - Registration data and approval status
- `email_otps` - OTP codes with expiry tracking
- `otp_rate_limits` - Rate limiting for OTP requests
- `registration_audit_log` - Audit trail for compliance

**Default Admin Account Created:**
- Username: `admin`
- Password: `admin123`
- **⚠️ CHANGE THIS IMMEDIATELY!**

### Step 3: Configuration

1. Copy the sample configuration (if not already done):

```bash
# The config_registration.php should already exist with samples
```

2. Edit `config_registration.php` with your settings:

#### Database Configuration (lines 8-12)
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'ds_diamonds_db');  // Your database name
define('DB_USER', 'root');            // Your MySQL user
define('DB_PASS', '');                // Your MySQL password
```

#### Email Configuration (lines 40-52)

**For Gmail (Production):**

```php
define('SMTP_ENABLED', true);
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_SECURE', 'tls');
define('SMTP_USERNAME', 'sartiahkarpeh2002@gmail.com');
define('SMTP_PASSWORD', 'your-gmail-app-password-here');  // See below
define('SMTP_FROM_EMAIL', 'sartiahkarpeh2002@gmail.com');
define('SMTP_FROM_NAME', 'DS Diamonds');
```

**How to get Gmail App Password:**
1. Go to Google Account settings: https://myaccount.google.com/security
2. Enable 2-Step Verification if not already enabled
3. Go to "App passwords" (search for it)
4. Generate a new app password for "Mail"
5. Copy the 16-character password (no spaces)
6. Use this in `SMTP_PASSWORD`

**For Mailtrap (Testing/Development):**

```php
define('SMTP_ENABLED', true);
define('SMTP_HOST', 'smtp.mailtrap.io');
define('SMTP_PORT', 2525);
define('SMTP_SECURE', 'tls');
define('SMTP_USERNAME', 'your-mailtrap-username');
define('SMTP_PASSWORD', 'your-mailtrap-password');
define('SMTP_FROM_EMAIL', 'noreply@dsdiamonds.com');
define('SMTP_FROM_NAME', 'DS Diamonds');
```

**Get Mailtrap Credentials:**
1. Sign up at https://mailtrap.io (free account)
2. Go to "Email Testing" → "Inboxes"
3. Click on your inbox
4. Find "SMTP Settings" and copy credentials

#### Security Configuration

**⚠️ IMPORTANT: Change the OTP Secret Key!**

```php
define('OTP_SECRET_KEY', 'change-this-to-random-string-min-32-chars');
```

Generate a secure key:
```bash
# PHP command
php -r "echo bin2hex(random_bytes(32));"

# Or use online generator: https://randomkeygen.com/
```

### Step 4: File Permissions

Ensure upload directories exist and are writable:

```bash
# Create directories
mkdir -p uploads/clients/pending
chmod -R 755 uploads
```

**On Windows (if using WAMP):**
- Right-click on `uploads` folder → Properties → Security
- Ensure `Everyone` has Read & Write permissions (or your PHP user)

### Step 5: Verify Installation

1. **Test Database Connection:**

Navigate to: `http://localhost/ds_diamonds/`

If you see the login page without errors, database connection works.

2. **Test Email Sending:**

Navigate to: `http://localhost/ds_diamonds/client_register.php`

- Enter an email address
- Click "Send Verification Code"
- Check if email arrives (or check Mailtrap inbox)

3. **Test Admin Access:**

Navigate to: `http://localhost/ds_diamonds/admin/clients.php`

- Login with `admin` / `admin123`
- You should see the client registrations page

## 📖 How to Use

### For Clients

1. **Start Registration**
   - Visit: `http://localhost/ds_diamonds/client_register.php`
   - Fill in basic information

2. **Email Verification**
   - Enter email address
   - Click "Send Verification Code"
   - Check your email for 6-digit OTP
   - Enter OTP in the modal (10-minute expiry)
   - OTP verified ✓

3. **Complete Registration**
   - Upload passport-size photo (JPG/PNG, max 2MB)
   - Fill in remaining details (phone, address, DOB, etc.)
   - Submit registration

4. **Wait for Approval**
   - You'll receive a confirmation email
   - Admin will review your application
   - You'll receive approval/rejection email

### For Admins

1. **Review Pending Registrations**
   - Login to admin panel
   - Navigate to: Admin → Client Registrations
   - Filter by "Pending Review"

2. **View Client Details**
   - Click "View" on any registration
   - Review all submitted information
   - View uploaded photo

3. **Approve or Reject**
   - Click "Approve" or "Reject" button
   - Optionally add a message for the client
   - Client receives email notification

## 🧪 Testing Guide

### Test Scenario 1: Happy Path

1. **Register a new client:**
   - Email: `test@example.com`
   - Name: `Test User`
   - Phone: `1234567890`
   - Upload a test photo

2. **Verify OTP:**
   - Check email/Mailtrap for OTP
   - Enter the 6-digit code
   - Should show "Email verified"

3. **Submit registration:**
   - Should see success message
   - Check `clients` table - status should be `pending`

4. **Admin approval:**
   - Login as admin
   - View pending registration
   - Approve with message
   - Check client email for approval notification

### Test Scenario 2: OTP Expiry

1. Request OTP
2. Wait 11 minutes (or change OTP_EXPIRY_MINUTES to 1 for testing)
3. Try to verify - should show "OTP expired"
4. Request new OTP - should work

### Test Scenario 3: Rate Limiting

1. Request OTP 3 times in a row for same email
2. 4th request should be blocked with message
3. Wait 1 hour (or change OTP_RATE_LIMIT_HOURS for testing)
4. Should work again

### Test Scenario 4: File Upload Validation

1. Try uploading:
   - PDF file → Should reject
   - Image over 2MB → Should reject
   - Image under 200x200px → Should reject
   - Valid JPG/PNG → Should work

### Test Scenario 5: Duplicate Email

1. Complete registration with email `test@example.com`
2. Try registering again with same email
3. Should show "Email already registered" error

## 📁 File Structure

```
ds_diamonds/
├── api/
│   ├── register.php           # Final registration endpoint
│   ├── send-otp.php           # OTP generation and sending
│   └── verify-otp.php         # OTP verification
├── admin/
│   ├── clients.php            # List all registrations
│   ├── client_view.php        # View/approve/reject details
│   └── client_action.php      # Approve/reject endpoint
├── js/
│   └── client-registration.js # Frontend interactivity
├── uploads/
│   └── clients/
│       └── pending/           # Uploaded photos before approval
├── config.php                 # Database connection (existing)
├── config_registration.php    # Registration system config
├── client_register.php        # Registration frontend
└── schema_registration.sql    # Database schema
```

## 🔧 Configuration Reference

### OTP Settings

```php
define('OTP_LENGTH', 6);               // 6-digit OTP
define('OTP_EXPIRY_MINUTES', 10);      // 10 minutes validity
define('OTP_MAX_ATTEMPTS', 5);         // Max wrong attempts
define('OTP_RATE_LIMIT_COUNT', 3);     // Max 3 OTPs per hour
define('OTP_RATE_LIMIT_HOURS', 1);
```

### Upload Settings

```php
define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024);  // 2MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/jpg']);
define('THUMBNAIL_WIDTH', 200);
define('THUMBNAIL_HEIGHT', 200);
```

### Email Settings

All email templates are in:
- `api/send-otp.php` - OTP email
- `api/register.php` - Registration confirmation
- `admin/client_action.php` - Approval/rejection emails

## 🐛 Troubleshooting

### Problem: OTP emails not sending

**Solutions:**
1. Check SMTP credentials in `config_registration.php`
2. For Gmail: Use App Password, not regular password
3. Check error logs: `error_log` in PHP or WAMP logs
4. Test with Mailtrap first (easier for development)
5. Verify firewall allows outbound SMTP connections

### Problem: File upload fails

**Solutions:**
1. Check directory permissions: `uploads/clients/` must be writable
2. Verify PHP settings in `php.ini`:
   ```ini
   upload_max_filesize = 2M
   post_max_size = 3M
   file_uploads = On
   ```
3. Restart WAMP after changing `php.ini`

### Problem: "Database connection failed"

**Solutions:**
1. Verify MySQL is running (green icon in WAMP)
2. Check database name in `config.php` and `config_registration.php`
3. Ensure database exists: `ds_diamonds_db`
4. Test MySQL connection: `mysql -u root -p`

### Problem: "CSRF token invalid"

**Solutions:**
1. Clear browser cookies/cache
2. Ensure sessions are working:
   ```php
   // Check in config.php
   if (session_status() == PHP_SESSION_NONE) {
       session_start();
   }
   ```
3. Check session save path permissions

### Problem: Thumbnail not created

**Solutions:**
1. Ensure GD library is enabled in PHP:
   ```bash
   php -m | grep gd
   ```
2. In `php.ini`, uncomment:
   ```ini
   extension=gd2
   ```
3. Restart WAMP

## 📊 Database Queries for Monitoring

### View pending registrations

```sql
SELECT id, full_name, email, phone, created_at 
FROM clients 
WHERE status = 'pending' 
ORDER BY created_at DESC;
```

### View OTP statistics

```sql
SELECT 
    DATE(created_at) as date,
    COUNT(*) as total_otps,
    SUM(verified = 1) as verified_count,
    SUM(verified = 0 AND expires_at < NOW()) as expired_count
FROM email_otps
GROUP BY DATE(created_at)
ORDER BY date DESC;
```

### View approval rate

```sql
SELECT 
    status,
    COUNT(*) as count,
    ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM clients), 2) as percentage
FROM clients
GROUP BY status;
```

### Audit log

```sql
SELECT 
    a.*, 
    c.full_name as client_name,
    s.name as admin_name
FROM registration_audit_log a
LEFT JOIN clients c ON a.client_id = c.id
LEFT JOIN staff s ON a.admin_id = s.id
ORDER BY a.created_at DESC
LIMIT 50;
```

## 🔒 Security Best Practices

1. **Change default admin password immediately**
2. **Use strong OTP secret key (32+ characters)**
3. **Use HTTPS in production** (configure SSL certificate)
4. **Implement rate limiting at server level** (e.g., mod_security)
5. **Regular database backups**
6. **Keep dependencies updated:** `composer update`
7. **Don't log sensitive data** (OTPs, passwords)
8. **Implement admin 2FA** (future enhancement)

## 🚀 Production Deployment Checklist

- [ ] Change database credentials
- [ ] Change OTP secret key
- [ ] Change default admin password
- [ ] Configure production SMTP (not Mailtrap)
- [ ] Enable HTTPS/SSL
- [ ] Set proper file permissions
- [ ] Disable PHP error display (`display_errors = Off`)
- [ ] Enable error logging
- [ ] Test email sending
- [ ] Test file uploads
- [ ] Configure backups
- [ ] Set up monitoring/alerts

## 📧 Support

For issues or questions:
- Email: sartiahkarpeh2002@gmail.com
- Check error logs: `c:\wamp64\logs\php_error.log`

## 📝 License

Proprietary - DS Diamonds

---

**Version:** 1.0.0  
**Last Updated:** November 2025  
**Author:** DS Diamonds Development Team
