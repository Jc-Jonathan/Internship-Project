# Changelog

All notable changes to the DS Diamonds project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [2.0.0] - 2025-11-10

### 🎉 Major Release - Role-Based System with Invite Functionality

This release completely transforms DS Diamonds from a simple admin panel to a comprehensive multi-role platform with secure customer sharing capabilities.

### Added

#### Public Pages

- **Landing Page** (`landing.php`)
  - Modern, gradient-based hero section
  - Feature highlights with icons
  - Diamond catalog preview
  - Contact section
  - Mobile-responsive navigation
  - Alpine.js for interactive components

#### Authentication & Authorization

- **Role-Based Access Control (RBAC)**
  - Three roles: Admin, Client, Customer
  - `auth_check.php` helper library with 15+ utility functions
  - Role-based redirects after login
  - Access control functions: `require_admin()`, `require_client()`, `require_auth()`
- **Enhanced Login** (`index.php`)
  - Role toggle (Client/Customer)
  - Admin vs Client differentiation
  - Account status checking (Enable/Disable)
  - Proper session management with role storage

#### Client Features

- **Client Dashboard** (`client_dashboard.php`)

  - Modern card-based diamond grid layout
  - Real-time search and filtering
  - Shape, status, and keyword filters
  - Interactive modals for diamond details
  - Responsive design (mobile, tablet, desktop)
  - Direct link to create invites from any diamond

- **Invite Creation** (`client_invite_create.php`)

  - Multi-select diamond picker
  - Customer name and contact fields
  - Configurable expiry (1-90 days)
  - Private notes for internal tracking
  - Token generation using `random_bytes()`
  - Rate limiting (configurable daily max)
  - Real-time selected diamond count
  - Copy-to-clipboard functionality

- **Invite Management** (`client_invites.php`)
  - List all invites created by client
  - Status indicators (Active, Expired, Revoked)
  - Invite analytics (views, last accessed)
  - One-click copy invite URL
  - Preview invite in new tab
  - Revoke functionality with confirmation
  - Filterable and sortable list

#### Public/Customer Features

- **Invite View** (`invite_view.php`)
  - Token-based access (no login required)
  - Read-only diamond display
  - Expiry and revocation checking
  - Access tracking and logging
  - Beautiful diamond detail modals
  - Certification indicators
  - "No online payments" disclaimer
  - Mobile-optimized layouts

#### Database

- **New Tables**

  - `invites`: Store invite links, tokens, expiry, analytics
  - `invite_access_log`: Track every invite access with IP/user agent
  - `system_settings`: Key-value configuration store

- **Table Modifications**

  - `staff`: Added `role` ENUM column (admin/client)
  - `customers`: Added `client_id` FK and `created_at` timestamp
  - `diamonds`: Added `created_at`, `updated_at`, `certificate_url`, `video_url`, `image_url`

- **Migration Script** (`migrations.sql`)
  - Safe ALTER TABLE statements with IF NOT EXISTS
  - Sample data for testing
  - Foreign key constraints
  - Indexes for performance
  - Verification queries

#### Utilities & Helpers

- **Security Functions**

  - `generate_secure_token()`: Cryptographically secure token generation
  - `is_valid_token()`: Token format validation
  - `h()`: XSS-safe output escaping
  - Prepared statements for all queries

- **Access Control**

  - `is_logged_in()`, `is_admin()`, `is_client()`, `is_customer()`
  - `get_user_role()`, `get_user_id()`, `get_user_name()`
  - `can_access_diamond()`: Diamond-level access checks

- **Configuration**

  - `get_setting()`: Fetch from system_settings table
  - `get_base_url()`: Auto-detect or retrieve base URL
  - `check_invite_rate_limit()`: Prevent invite spam

- **UI Helpers**
  - `set_flash_message()`: Session-based notifications
  - `get_flash_message()`: Display with auto-styling
  - `format_date()`: Consistent date formatting
  - `log_activity()`: Audit trail logging

#### Documentation

- **README.md**

  - Comprehensive setup instructions
  - Database schema overview
  - Security best practices
  - Troubleshooting guide
  - Future enhancement roadmap
  - 50+ sections covering all aspects

- **QUICK_START.md**

  - 5-minute setup guide
  - Step-by-step first invite creation
  - Test checklist
  - Common issues & fixes
  - Quick command reference

- **CHANGELOG.md** (this file)

  - Version history
  - Feature tracking

- **.gitignore**
  - Environment files
  - Logs and backups
  - OS-specific files
  - Sensitive data protection

### Changed

#### UI/UX

- **Design System**

  - Migrated to Tailwind CSS 3.x (from Bootstrap)
  - Added custom gradient color scheme (purple to pink)
  - Implemented Inter font for body, Playfair Display for headings
  - Added Alpine.js for interactive components

- **Navigation** (`sidebar.php`)

  - Role-based menu items
  - Client-specific navigation (Dashboard, Invites)
  - Admin-only sections (Masters, Admin Controls)
  - Improved visual hierarchy
  - Role indicator in sidebar header

- **Header** (`header.php`)

  - Added role detection logic
  - Dynamic page titles based on role
  - Improved user avatar/initials display

- **Login Page** (`index.php`)
  - Modern glassmorphic design
  - Split layout with illustration
  - Role toggle with visual feedback
  - Better error messaging
  - Mobile-responsive

#### Backend

- **Session Management**

  - Store numeric user ID (`$_SESSION['userid']`)
  - Store string user_id for reference (`$_SESSION['user_id_string']`)
  - Store role explicitly (`$_SESSION['role']`)
  - Store client_name for display

- **Database Queries**

  - All queries now use prepared statements
  - Added status checking (Enable/Disable)
  - Role-based filtering where appropriate

- **Redirects**
  - Admin → `home.php`
  - Client → `client_dashboard.php`
  - Customer → `home.php` (limited view)

### Fixed

- SQL injection vulnerabilities (all queries now use prepared statements)
- XSS vulnerabilities (all output uses `htmlspecialchars()`)
- Session fixation risks (proper session initialization)
- Weak token generation (now uses `random_bytes()`)
- Missing role enforcement on protected pages

### Security

- **Authentication**

  - Role validation on every protected page
  - Session-based authentication
  - Status checking (disabled accounts can't login)

- **Authorization**

  - Granular access control per role
  - Client ID ownership validation on invites
  - Token-based access for public invites

- **Input Validation**

  - Token format validation (64 hex chars)
  - Expiry range validation (1-90 days)
  - Diamond ID validation (integers only)
  - Rate limiting on invite creation

- **Output Sanitization**
  - All user input escaped via `h()` helper
  - JSON encoding for diamond IDs
  - Prepared statements prevent SQL injection

### Performance

- **Database**

  - Added indexes on `invites.token`, `invites.client_id`, `invites.expires_at`
  - Added index on `invite_access_log.invite_id`
  - Optimized queries with WHERE clauses

- **Frontend**
  - Lazy-loaded modals (hidden until needed)
  - Efficient Alpine.js reactivity
  - Minimal JavaScript (mostly vanilla JS + Alpine)

### Dependencies

- **Frontend**

  - Tailwind CSS 3.x (via CDN)
  - Alpine.js 3.x (via CDN)
  - Font Awesome 6.4.0 (via CDN)
  - Google Fonts: Inter, Playfair Display

- **Backend**
  - Existing vendor packages (PhpSpreadsheet, HTMLPurifier)
  - No new PHP dependencies

---

## [1.0.0] - 2025-08-11

### Initial Release (Legacy System)

#### Features

- Admin panel for diamond management
- Staff management
- Customer management (basic)
- Master data tables (Shape, Color, Clarity, Cut, Polish, Symmetry)
- Diamond upload/download via Excel
- Shared links (legacy system)
- Basic authentication (no roles)
- Configuration management

#### Database

- `staff` table (no role column)
- `diamonds` table
- `customers` table (no client_id)
- `shared_links` table (legacy sharing)
- Master tables (shapes, colors, clarities, cuts, polishes, symmetries)

---

## Migration Guide: 1.0.0 → 2.0.0

### Breaking Changes

- **Login behavior changed**: Admin users are now redirected to `home.php`, clients to `client_dashboard.php`
- **Session structure changed**: `role` key now required, numeric `userid` stored
- **Database schema changed**: Run `migrations.sql` to add new columns and tables

### Steps to Upgrade

1. **Backup everything**

   ```bash
   mysqldump -u root -p ds_diamonds_db > backup_v1.sql
   cp -r ds_diamonds ds_diamonds_backup
   ```

2. **Run migrations**

   ```bash
   mysql -u root -p ds_diamonds_db < migrations.sql
   ```

3. **Set admin role**

   ```sql
   UPDATE staff SET role = 'admin' WHERE id = 1;
   ```

4. **Update base URL**

   ```sql
   UPDATE system_settings SET setting_value = 'http://yoursite.com/ds_diamonds' WHERE setting_key = 'app_base_url';
   ```

5. **Test all functionality**
   - Login as admin
   - Login as client
   - Create test invite
   - Verify legacy features still work

### Deprecations

- `shared_links` table still exists but may be deprecated in future versions in favor of new invite system
- Customer table login (via index.php) still works but is less used now

---

## Roadmap

### [2.1.0] - Planned

- [ ] Email notifications for invite access
- [ ] QR code generation for invites
- [ ] PDF export of diamond details
- [ ] Enhanced analytics dashboard

### [2.2.0] - Planned

- [ ] Password hashing (bcrypt)
- [ ] Password reset via email
- [ ] Two-factor authentication (2FA)
- [ ] Activity log viewer (UI)

### [3.0.0] - Future

- [ ] REST API for mobile apps
- [ ] Multi-language support
- [ ] Dark mode
- [ ] Advanced search with facets
- [ ] Client branding (white-label)

---

## Contributors

- **DS Diamonds Development Team**
- Built with assistance from GitHub Copilot
- Special thanks to all testers and early adopters

---

## License

© 2025 DS Diamonds. All rights reserved.
