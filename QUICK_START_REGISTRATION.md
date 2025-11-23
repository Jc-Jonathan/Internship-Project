# 🚀 Quick Start Guide - DS Diamonds Client Registration System

## 5-Minute Setup

### Step 1: Install Dependencies (2 minutes)

```bash
cd c:\wamp64\www\ds_diamonds
composer install
```

This installs PHPMailer for email sending.

### Step 2: Run Database Schema (1 minute)

Open phpMyAdmin or MySQL command line:

```bash
mysql -u root -p ds_diamonds_db < schema_registration.sql
```

OR import `schema_registration.sql` via phpMyAdmin.

**Creates:**
- `clients` table (registration data)
- `email_otps` table (OTP verification)
- `otp_rate_limits` table (rate limiting)
- `registration_audit_log` table (audit trail)

### Step 3: Configure Email (2 minutes)

Edit `config_registration.php`:

**For Gmail:**

```php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'sartiahkarpeh2002@gmail.com');
define('SMTP_PASSWORD', 'your-gmail-app-password');
```

Get Gmail App Password:
1. https://myaccount.google.com/security
2. Enable 2FA
3. Create "App Password" for Mail
4. Use generated 16-char password

**For Testing (Mailtrap):**

```php
define('SMTP_HOST', 'smtp.mailtrap.io');
define('SMTP_PORT', 2525);
define('SMTP_USERNAME', 'your-mailtrap-username');
define('SMTP_PASSWORD', 'your-mailtrap-password');
```

Sign up free at: https://mailtrap.io

**⚠️ CRITICAL: Change OTP Secret Key**

```php
define('OTP_SECRET_KEY', 'change-to-random-32-char-string');
```

Generate:
```bash
php -r "echo bin2hex(random_bytes(32));"
```

### Step 4: Test It! ✅

1. **Test Registration:**
   - Visit: `http://localhost/ds_diamonds/client_register.php`
   - Enter email and request OTP
   - Check email (or Mailtrap inbox)
   - Verify OTP
   - Upload photo
   - Submit registration

2. **Test Admin Panel:**
   - Login: `http://localhost/ds_diamonds/index.php`
   - Username: `admin`
   - Password: `admin123` ⚠️ **CHANGE THIS!**
   - Go to: `http://localhost/ds_diamonds/admin/clients.php`
   - View and approve/reject registrations

## 📁 Key Files Created/Updated

| File | Purpose |
|------|---------|
| `schema_registration.sql` | Database tables |
| `config_registration.php` | Configuration (OTP, email, uploads) |
| `api/send-otp.php` | Send OTP via email |
| `api/verify-otp.php` | Verify OTP code |
| `api/register.php` | Final registration submission |
| `client_register.php` | Modern registration form UI |
| `js/client-registration.js` | Frontend interactivity |
| `admin/clients.php` | List registrations |
| `admin/client_view.php` | View registration details |
| `admin/client_action.php` | Approve/reject endpoint |

## 🔑 Default Credentials

**Admin Account:**
- URL: `http://localhost/ds_diamonds/index.php`
- Username: `admin`
- Password: `admin123`

**⚠️ CHANGE PASSWORD IMMEDIATELY:**

```sql
-- Run in phpMyAdmin or MySQL
UPDATE staff 
SET password = '$2y$10$NEW_HASHED_PASSWORD' 
WHERE user_id = 'admin';
```

Or use PHP:
```php
echo password_hash('your-new-password', PASSWORD_DEFAULT);
```

## 🧪 Quick Test Checklist

- [ ] Composer dependencies installed
- [ ] Database tables created
- [ ] SMTP configured (Gmail or Mailtrap)
- [ ] OTP secret key changed
- [ ] Can access registration page
- [ ] Can send OTP email
- [ ] Can verify OTP
- [ ] Can upload photo
- [ ] Can submit registration
- [ ] Admin can login
- [ ] Admin can view registrations
- [ ] Admin can approve/reject
- [ ] Client receives decision email

## 🆘 Quick Fixes

### OTP Not Sending

```php
// Test SMTP connection
require 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;

$mail = new PHPMailer(true);
$mail->isSMTP();
$mail->Host = 'smtp.gmail.com';
$mail->SMTPAuth = true;
$mail->Username = 'your-email@gmail.com';
$mail->Password = 'app-password';
$mail->SMTPSecure = 'tls';
$mail->Port = 587;
$mail->SMTPDebug = 2; // Enable debug output
```

### Upload Errors

```bash
# Create directory
mkdir uploads\clients\pending

# Set permissions (Windows)
icacls uploads /grant Everyone:(OI)(CI)F /T
```

### Database Connection Failed

Check `config.php` and `config_registration.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'ds_diamonds_db');
define('DB_USER', 'root');
define('DB_PASS', '');
```

## 📧 Email Testing with Mailtrap

1. Sign up: https://mailtrap.io (free)
2. Get credentials from dashboard
3. Update `config_registration.php`:

```php
define('SMTP_HOST', 'smtp.mailtrap.io');
define('SMTP_PORT', 2525);
define('SMTP_USERNAME', 'your-username');
define('SMTP_PASSWORD', 'your-password');
```

4. All emails will appear in Mailtrap inbox (no real emails sent)

## 🎯 What's Next?

1. **Test the flow end-to-end**
2. **Change default admin password**
3. **Configure production SMTP** (when ready to go live)
4. **Review security settings** in `config_registration.php`
5. **Customize email templates** (in `api/` files)
6. **Add more admins** (via staff_master.php or database)

## 📖 Full Documentation

See `REGISTRATION_README.md` for:
- Complete installation guide
- Security best practices
- Troubleshooting
- Database queries
- Production deployment checklist

## 🔗 Important URLs

- **Registration Form:** `http://localhost/ds_diamonds/client_register.php`
- **Admin Panel:** `http://localhost/ds_diamonds/admin/clients.php`
- **Admin Login:** `http://localhost/ds_diamonds/index.php`

---

**Questions?** Email: sartiahkarpeh2002@gmail.com

**⚡ You're ready to go! Start testing now.**
