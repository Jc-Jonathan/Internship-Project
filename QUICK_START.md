# DS Diamonds - Quick Setup Guide

## ⚡ 5-Minute Setup

### Step 1: Start Your Server (30 seconds)

```bash
# Start WAMP/XAMPP
# - Click WAMP icon → Start All Services
# - OR open XAMPP Control Panel → Start Apache + MySQL
```

### Step 2: Create Database (1 minute)

1. Open phpMyAdmin: `http://localhost/phpmyadmin`
2. Click "New" to create database
3. Database name: `ds_diamonds_db`
4. Collation: `utf8mb4_general_ci`
5. Click "Create"

### Step 3: Import Base Schema (1 minute)

1. Select `ds_diamonds_db` database
2. Click "Import" tab
3. Choose file: `SQL Commads to create all tables..txt`
4. Click "Go" at bottom
5. Wait for success message

### Step 4: Import Migrations (1 minute)

1. Still in `ds_diamonds_db` database
2. Click "Import" tab again
3. Choose file: `migrations.sql`
4. Click "Go"
5. Verify no errors

### Step 5: Set Admin User (30 seconds)

1. In phpMyAdmin, click "SQL" tab
2. Paste and run:

```sql
UPDATE staff SET role = 'admin' WHERE id = 1;
```

3. Click "Go"

### Step 6: Update Base URL (30 seconds)

1. Still in SQL tab, run:

```sql
UPDATE system_settings
SET setting_value = 'http://localhost/ds_diamonds'
WHERE setting_key = 'app_base_url';
```

2. Adjust URL if your path is different

### Step 7: Test Access (1 minute)

**Landing Page:**

```
http://localhost/ds_diamonds/landing.php
```

Should see: Beautiful homepage with "DS Diamonds" branding

**Login Page:**

```
http://localhost/ds_diamonds/index.php
```

Should see: Login form with role toggle (Client/Customer)

**Login as Admin:**

- Role: Client (toggle to left)
- UserID: (check staff table for your user_id)
- Password: (your existing password)
- Should redirect to `home.php` or `client_dashboard.php`

---

## 🎯 Create Your First Invite

### 1. Login as Client

- Go to `http://localhost/ds_diamonds/index.php`
- Choose "Client" role
- Enter credentials
- You'll land on Client Dashboard

### 2. View Diamonds

- See grid of available diamonds
- Use filters to search by shape, color, etc.
- Click "View Details" on any diamond

### 3. Create Invite

- Click "Create Invite" button (top-right or sidebar)
- OR click "Create Invite Link" in diamond modal
- Fill form:
  - Customer name: "John Doe" (optional)
  - Select diamonds: Check 2-3 diamonds
  - Expiry: 7 days (default)
  - Note: "VIP customer" (optional)
- Click "Generate Invite Link"

### 4. Copy & Share

- You'll be redirected to "My Invites" page
- New invite appears at top
- Click "Copy" button to copy invite URL
- Open URL in incognito window to test

### 5. View as Customer

- Paste invite URL in new browser tab
- No login required!
- See read-only diamond view
- Try clicking "View Full Details"

---

## 🧪 Test Checklist

- [ ] Landing page loads without errors
- [ ] Login page shows role toggle
- [ ] Admin login redirects to home.php
- [ ] Client login redirects to client_dashboard.php
- [ ] Client can see diamond grid
- [ ] Client can filter/search diamonds
- [ ] Client can open diamond detail modal
- [ ] Client can create invite
- [ ] Invite link is copyable
- [ ] Invite link opens in incognito (no login)
- [ ] Customer sees diamonds in read-only mode
- [ ] Invite can be revoked
- [ ] Revoked invite shows error message
- [ ] Expired invite (change expires_at to past) shows error

---

## 🔧 Common Issues & Fixes

### Issue: "Connection failed" error

**Fix:** Check `config.php` database credentials match your MySQL setup

### Issue: "Table doesn't exist"

**Fix:** Run both SQL files in correct order:

1. First: `SQL Commads to create all tables..txt`
2. Second: `migrations.sql`

### Issue: Login says "Invalid UserID or Password"

**Fix:** Check staff table has your user:

```sql
SELECT * FROM staff WHERE status = 'Enable';
```

### Issue: Client sees blank dashboard

**Fix:** Add some diamonds first via `diamond_master.php` or import sample data

### Issue: Invite link shows wrong domain

**Fix:** Update system_settings:

```sql
UPDATE system_settings
SET setting_value = 'http://your-correct-domain.com/path'
WHERE setting_key = 'app_base_url';
```

### Issue: Can't access client_dashboard.php

**Fix:** Your role might not be set. Run:

```sql
UPDATE staff SET role = 'client' WHERE user_id = 'your_userid';
```

---

## 📝 Quick Commands Reference

### MySQL Commands (via phpMyAdmin SQL tab)

**Check your admin user:**

```sql
SELECT id, name, user_id, role, status FROM staff WHERE id = 1;
```

**Create test client:**

```sql
INSERT INTO staff (client_name, name, user_id, password, status, role)
VALUES ('Test Company', 'Test User', 'testuser', 'password123', 'Enable', 'client');
```

**View all invites:**

```sql
SELECT id, customer_name, token, expires_at, used, access_count
FROM invites
ORDER BY created_at DESC;
```

**Manually create test invite:**

```sql
INSERT INTO invites (client_id, token, customer_name, diamonds_shared, expires_at)
VALUES (1, 'test1234567890abcdef1234567890abcdef1234567890abcdef1234567890ab', 'Test Customer', '[1,2,3]', DATE_ADD(NOW(), INTERVAL 7 DAY));
```

**Check system settings:**

```sql
SELECT * FROM system_settings;
```

**Reset invite access count:**

```sql
UPDATE invites SET access_count = 0, last_accessed_at = NULL WHERE id = 1;
```

---

## 🚀 Next Steps

After successful setup:

1. **Populate Data**

   - Add real diamonds via Diamond Master
   - Add reseller clients via Staff Master
   - Configure shapes, colors, cuts, etc. in Masters menu

2. **Customize Branding**

   - Update `app_name` and `app_tagline` in system_settings
   - Replace logo/icons in landing.php
   - Adjust color scheme in CSS variables

3. **Security Hardening** (Before Production)

   - Implement password hashing (bcrypt)
   - Enable HTTPS
   - Change default passwords
   - Set strong MySQL root password
   - Review README "Security Best Practices" section

4. **Create Backups**

   ```bash
   # Database backup
   mysqldump -u root -p ds_diamonds_db > backup.sql

   # File backup
   # Copy entire ds_diamonds folder
   ```

5. **Train Users**
   - Show clients how to create invites
   - Explain invite expiry and revocation
   - Demo the customer view
   - Provide support contact

---

## 📞 Need Help?

1. Read full README.md
2. Check Troubleshooting section
3. Verify all steps completed
4. Check browser console (F12) for JavaScript errors
5. Check PHP error log: `c:\wamp64\logs\php_error.log`

---

## ✅ You're Done!

Your DS Diamonds platform is ready for:

- ✨ Modern landing page to attract clients
- 🔐 Secure role-based access (admin, client, customer)
- 💎 Full diamond inventory management
- 🔗 Secure invite link generation
- 📊 Invite tracking and analytics
- 🎨 Beautiful, responsive UI

**Start sharing diamonds with confidence! 💎**
