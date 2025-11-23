# DS Diamonds 2.0 - Testing Guide

Complete testing checklist to verify all features work correctly.

---

## 🧪 Pre-Testing Setup

### 1. Environment Verification

- [ ] WAMP/XAMPP running (Apache + MySQL)
- [ ] Database `ds_diamonds_db` created
- [ ] Base schema imported from `SQL Commads to create all tables..txt`
- [ ] Migrations imported from `migrations.sql`
- [ ] At least one admin user exists with `role = 'admin'`
- [ ] At least one client user exists with `role = 'client'`
- [ ] Several diamonds in database (at least 5)

### 2. Browser Setup

- [ ] Primary browser (Chrome/Firefox/Edge)
- [ ] Incognito/Private window available
- [ ] Browser console accessible (F12)
- [ ] Responsive design view available (F12 → Toggle device toolbar)

---

## 🌐 Public Pages Testing

### Landing Page (`landing.php`)

**URL:** `http://localhost/ds_diamonds/landing.php`

#### Visual Checks

- [ ] Page loads without errors
- [ ] Hero section displays with gradient background
- [ ] "DS Diamonds" logo/text visible
- [ ] CTA buttons present ("Client Portal", "Browse Catalog")
- [ ] Stats boxes show (500+ Diamonds, 100% Certified, 24/7 Support)
- [ ] Feature cards display (3 cards with icons)
- [ ] Sample diamond cards visible (4 cards)
- [ ] Contact section displays
- [ ] Footer displays with links

#### Functionality Checks

- [ ] Clicking "Client Sign In" redirects to `index.php`
- [ ] Clicking "Client Portal" redirects to `index.php`
- [ ] Navigation links scroll to sections (#home, #about, #catalog, #contact)
- [ ] Mobile menu toggle works (hamburger icon)
- [ ] All icons render (Font Awesome)
- [ ] Hover effects work on cards and buttons

#### Responsive Checks

- [ ] Mobile view (< 768px): Stacked layout, mobile menu visible
- [ ] Tablet view (768-1024px): Proper spacing
- [ ] Desktop view (> 1024px): Full grid layout

---

## 🔐 Authentication Testing

### Login Page (`index.php`)

**URL:** `http://localhost/ds_diamonds/index.php`

#### Visual Checks

- [ ] Page loads with modern design
- [ ] Role toggle visible (Client / Customer)
- [ ] Username/password fields visible
- [ ] "Forgot password?" link visible
- [ ] "Sign in" button visible
- [ ] Error messages display properly

#### Admin Login Test

1. [ ] Toggle to "Client" role
2. [ ] Enter admin credentials (user_id with `role = 'admin'`)
3. [ ] Click "Sign in"
4. [ ] Should redirect to `home.php`
5. [ ] Check session: `$_SESSION['role']` should be 'admin'
6. [ ] Sidebar should show "Administrator Panel"

#### Client Login Test

1. [ ] Toggle to "Client" role
2. [ ] Enter client credentials (user_id with `role = 'client'`)
3. [ ] Click "Sign in"
4. [ ] Should redirect to `client_dashboard.php`
5. [ ] Check session: `$_SESSION['role']` should be 'client'
6. [ ] Sidebar should show "Client Panel"

#### Customer Login Test (Legacy)

1. [ ] Toggle to "Customer" role
2. [ ] Enter customer name from `customers` table
3. [ ] Enter contact number
4. [ ] Click "Sign in"
5. [ ] Should redirect to `home.php`
6. [ ] Check session: `$_SESSION['role']` should be 'customer'

#### Error Handling

- [ ] Invalid credentials show error message
- [ ] Disabled account (`status = 'Disable'`) shows error
- [ ] Empty fields show validation error
- [ ] Error messages are user-friendly

---

## 💎 Client Dashboard Testing

### Dashboard (`client_dashboard.php`)

**Requires:** Client login

#### Visual Checks

- [ ] Page loads with diamond grid
- [ ] Sidebar shows: Dashboard, My Invites, Create Invite, Home, Logout
- [ ] Top bar shows: Welcome message with client name
- [ ] Search box visible
- [ ] Filter dropdowns visible (Shape, Status)
- [ ] Filter/Clear buttons visible
- [ ] Diamond cards display in grid (responsive columns)

#### Diamond Card Checks

Each card should have:

- [ ] Diamond icon/visual
- [ ] Status badge (Available/Sold) with correct color
- [ ] Shape label (e.g., "Round", "Emerald")
- [ ] Carat size prominently displayed
- [ ] Stock number
- [ ] Color, Clarity, Cut, Polish displayed
- [ ] "View Details" button

#### Search & Filter Tests

**Search Test:**

1. [ ] Enter stock number in search → Click Filter
2. [ ] Matching diamond(s) appear
3. [ ] Non-matching diamonds hidden
4. [ ] Click "Clear" → All diamonds reappear

**Shape Filter Test:**

1. [ ] Select shape from dropdown (e.g., "Round")
2. [ ] Click Filter
3. [ ] Only matching shapes appear
4. [ ] Other shapes hidden

**Status Filter Test:**

1. [ ] Select "Available" → Click Filter
2. [ ] Only available diamonds appear
3. [ ] Select "Sold" → Only sold diamonds appear
4. [ ] Select "All" → All diamonds appear

**Combined Filter Test:**

1. [ ] Enter search term + select shape + select status
2. [ ] Click Filter
3. [ ] Results match ALL criteria
4. [ ] Click Clear → Reset to all diamonds

#### Modal Tests

**Open Modal:**

1. [ ] Click "View Details" on any diamond
2. [ ] Modal opens with overlay
3. [ ] Modal shows:
   - [ ] Large diamond icon
   - [ ] All specifications in grid layout
   - [ ] "Create Invite Link" button
   - [ ] "Close" button
4. [ ] Click outside modal → Modal closes
5. [ ] Click "Close" button → Modal closes
6. [ ] Click X icon → Modal closes

**Create Invite from Modal:**

1. [ ] Open diamond modal
2. [ ] Click "Create Invite Link"
3. [ ] Should redirect to `client_invite_create.php`
4. [ ] Diamond should be pre-selected in form

#### Navigation Tests

- [ ] Click "My Invites" → Redirects to `client_invites.php`
- [ ] Click "Create Invite" → Redirects to `client_invite_create.php`
- [ ] Click "Home" → Redirects to `home.php`
- [ ] Click "Logout" → Logs out and redirects to `index.php`

---

## 🔗 Invite System Testing

### Create Invite (`client_invite_create.php`)

**Requires:** Client login

#### Visual Checks

- [ ] Page loads with two-column layout
- [ ] Left column: Customer info form + settings
- [ ] Right column: Diamond selection list
- [ ] All form fields visible
- [ ] Submit button visible

#### Form Field Tests

**Customer Info (Optional):**

- [ ] Customer name field accepts text (max 255 chars)
- [ ] Contact number field accepts text (max 100 chars)
- [ ] Internal note field accepts text (max 500 chars)
- [ ] All fields can be left empty

**Expiry Settings:**

- [ ] Expiry days field shows default (7)
- [ ] Can change to any value 1-90
- [ ] Values outside range rejected
- [ ] Required field (can't be empty)

**Diamond Selection:**

- [ ] All available diamonds listed
- [ ] Each diamond shows: stock no, shape, size, color, clarity
- [ ] Checkbox for each diamond
- [ ] Selected count updates in real-time
- [ ] Can select multiple diamonds
- [ ] At least 1 diamond must be selected

#### Submission Tests

**Valid Submission:**

1. [ ] Leave customer info empty
2. [ ] Set expiry to 7 days
3. [ ] Select 2-3 diamonds
4. [ ] Click "Generate Invite Link"
5. [ ] Redirects to `client_invites.php`
6. [ ] Success message appears
7. [ ] New invite appears at top of list

**Pre-selected Diamond:**

1. [ ] Access via `client_invite_create.php?diamond_id=1`
2. [ ] Diamond with ID 1 should be pre-checked
3. [ ] Selected count should be 1
4. [ ] Can deselect and select others

**Validation Tests:**

- [ ] Submit with no diamonds selected → Error message
- [ ] Submit with expiry < 1 → Error message
- [ ] Submit with expiry > 90 → Error message
- [ ] Submit with customer name > 255 chars → Truncates or errors

**Rate Limit Test:**

1. [ ] Create 20 invites in succession (default limit)
2. [ ] Attempt 21st invite
3. [ ] Should show rate limit error
4. [ ] Wait until next day → Can create again

---

### Manage Invites (`client_invites.php`)

**Requires:** Client login

#### Visual Checks

- [ ] Page loads with invite list
- [ ] "Create New" button visible (top-right)
- [ ] If no invites: "No invites yet" message + CTA

#### Invite Card Checks

Each invite card should show:

- [ ] Customer name (or "Unnamed Customer")
- [ ] Contact number (if provided)
- [ ] Status badge (Active/Expired/Revoked) with correct color
- [ ] Internal note (if provided)
- [ ] Diamond count
- [ ] Created date
- [ ] Expiry date
- [ ] View count (if > 0)
- [ ] Invite URL in readonly input field
- [ ] Copy button
- [ ] Preview button
- [ ] Revoke button (if active)

#### Functionality Tests

**Copy Invite URL:**

1. [ ] Click copy button on any invite
2. [ ] Toast notification appears: "Link copied to clipboard!"
3. [ ] Paste in notepad → URL is correct
4. [ ] URL format: `http://localhost/ds_diamonds/invite_view.php?token=...`
5. [ ] Token is 64 hex characters

**Preview Invite:**

1. [ ] Click "Preview" button
2. [ ] Opens in new tab
3. [ ] Shows `invite_view.php` with diamonds
4. [ ] Read-only view visible

**Revoke Invite:**

1. [ ] Click "Revoke" on active invite
2. [ ] Confirmation dialog appears
3. [ ] Confirm revocation
4. [ ] Invite status changes to "Revoked"
5. [ ] "Revoke" button disappears
6. [ ] Verify invite URL no longer works (shows error)

**Status Tests:**

- [ ] **Active invite**: Green badge, revoke button visible
- [ ] **Expired invite**: Red badge, no revoke button
- [ ] **Revoked invite**: Gray badge, no revoke button

**Create New Invite:**

- [ ] Click "Create New" button
- [ ] Redirects to `client_invite_create.php`

---

### Public Invite View (`invite_view.php`)

**Requires:** Valid invite token (no login)

#### Access Tests

**Valid Active Invite:**

1. [ ] Copy invite URL from client_invites.php
2. [ ] Open in incognito/private window (to test no-auth)
3. [ ] Page loads successfully
4. [ ] Shows diamonds shared in invite
5. [ ] Welcome message displays (with customer name if provided)
6. [ ] Info banner displays
7. [ ] Diamond count displays

**Expired Invite:**

1. [ ] Manually set `expires_at` to past in database:
   ```sql
   UPDATE invites SET expires_at = '2025-01-01 00:00:00' WHERE id = 1;
   ```
2. [ ] Access invite URL
3. [ ] Shows "This invite link has expired" error
4. [ ] No diamonds visible
5. [ ] Friendly error message with instructions

**Revoked Invite:**

1. [ ] Revoke an active invite via `client_invites.php`
2. [ ] Access invite URL
3. [ ] Shows "This invite link has been revoked" error
4. [ ] No diamonds visible

**Invalid Token:**

1. [ ] Access with malformed token: `invite_view.php?token=abc123`
2. [ ] Shows "Invalid invite link" error
3. [ ] Access with empty token: `invite_view.php?token=`
4. [ ] Shows error

#### Visual Checks (Valid Invite)

- [ ] Header shows "DS Diamonds" logo
- [ ] "Secure View-Only Access" indicator visible
- [ ] Welcome message with customer name (if provided)
- [ ] Info banner with important notes
- [ ] Expiry date displayed
- [ ] Diamond count displayed
- [ ] Diamond grid displays

#### Diamond Display Tests

Each diamond card should show:

- [ ] Diamond icon
- [ ] "Certified" badge
- [ ] Shape label
- [ ] Carat size (large, prominent)
- [ ] Stock number
- [ ] Color, Clarity, Cut, Polish in grid
- [ ] "View Full Details" button

#### Modal Tests (Public View)

1. [ ] Click "View Full Details" on any diamond
2. [ ] Modal opens with:
   - [ ] Large diamond icon
   - [ ] All specifications in grid
   - [ ] "To purchase" disclaimer
   - [ ] "Close" button
3. [ ] Click outside modal → Closes
4. [ ] Click "Close" button → Closes

#### Access Logging Tests

1. [ ] Access invite for first time
2. [ ] Check database:
   ```sql
   SELECT access_count, last_accessed_at FROM invites WHERE token = 'your_token';
   ```
3. [ ] `access_count` should be 1
4. [ ] `last_accessed_at` should be recent timestamp
5. [ ] Access again → `access_count` increments
6. [ ] Check `invite_access_log` table:
   ```sql
   SELECT * FROM invite_access_log WHERE invite_id = 1;
   ```
7. [ ] Should have rows with IP address and user agent

---

## 🛡️ Security Testing

### Authentication Tests

**Unauthorized Access:**

- [ ] Access `client_dashboard.php` without login → Redirects to `index.php`
- [ ] Access `client_invite_create.php` without login → Redirects
- [ ] Access `client_invites.php` without login → Redirects

**Role-Based Access:**

- [ ] Login as customer → Try to access `client_dashboard.php` → Denied
- [ ] Login as client → Try to access admin-only pages → Check access
- [ ] Login as admin → Can access all pages

### SQL Injection Tests

**Input Fields:**

1. [ ] Login username: `' OR '1'='1`
2. [ ] Should not bypass authentication
3. [ ] Search field: `'; DROP TABLE diamonds; --`
4. [ ] Should not execute (query uses prepared statements)
5. [ ] Customer name in invite: `<script>alert('XSS')</script>`
6. [ ] Should be escaped in output

### XSS Prevention Tests

**Output Escaping:**

1. [ ] Create invite with customer name: `<script>alert('XSS')</script>`
2. [ ] View invite in `client_invites.php`
3. [ ] Script should NOT execute
4. [ ] Should display as text: `&lt;script&gt;...`
5. [ ] Check HTML source → Should be properly escaped

### Token Security Tests

**Token Format:**

- [ ] Generate invite → Check token in database
- [ ] Token should be exactly 64 hex characters
- [ ] Token should be unique (no duplicates)
- [ ] Token should be random (not sequential)

**Token Validation:**

- [ ] Short token: `invite_view.php?token=abc` → Error
- [ ] Invalid chars: `invite_view.php?token=xyz123...` → Error
- [ ] SQL injection: `invite_view.php?token='OR'1'='1` → Error

---

## 📱 Responsive Design Testing

### Mobile Testing (< 768px)

**Landing Page:**

- [ ] Hero section stacks vertically
- [ ] Stats boxes stack (1 column)
- [ ] Feature cards stack (1 column)
- [ ] Diamond catalog cards stack (1 column)
- [ ] Mobile menu works (hamburger icon)
- [ ] CTA buttons full-width

**Client Dashboard:**

- [ ] Sidebar hidden on mobile (consider adding toggle)
- [ ] Diamond cards stack (1 column)
- [ ] Filters stack vertically
- [ ] Modals fit screen

**Invite Create:**

- [ ] Two columns stack vertically
- [ ] Form fields full-width
- [ ] Diamond checkboxes easy to tap

**Invite View (Public):**

- [ ] Header responsive
- [ ] Info banner readable
- [ ] Diamond cards stack (1 column)
- [ ] Modals full-screen on mobile

### Tablet Testing (768-1024px)

- [ ] Landing page: 2-column grids
- [ ] Dashboard: 2-column diamond grid
- [ ] Invite list: Full-width cards
- [ ] Modals: Centered, reasonable width

### Desktop Testing (> 1024px)

- [ ] Landing page: Full multi-column layout
- [ ] Dashboard: 3-4 column diamond grid
- [ ] Invite create: Side-by-side layout
- [ ] All elements properly spaced

---

## 🎨 UI/UX Testing

### Visual Consistency

- [ ] All pages use same color scheme (purple #7b2ff7, pink #f83077)
- [ ] All buttons have consistent styling
- [ ] All form inputs have consistent styling
- [ ] All cards have consistent rounded corners + shadows
- [ ] Font sizes are hierarchical (h1 > h2 > p)
- [ ] Icons are consistent (Font Awesome)

### Interaction Feedback

- [ ] Buttons show hover effects
- [ ] Cards show hover effects
- [ ] Form fields show focus rings
- [ ] Loading states visible (if applicable)
- [ ] Success messages appear after actions
- [ ] Error messages appear and are dismissible

### Accessibility

- [ ] Tab navigation works through forms
- [ ] Focus indicators visible
- [ ] Alt text on important icons (if image-based)
- [ ] Color contrast meets WCAG standards
- [ ] Text is readable (not too small)

---

## ⚡ Performance Testing

### Page Load Times

- [ ] Landing page loads in < 2 seconds
- [ ] Client dashboard loads in < 3 seconds
- [ ] Invite view loads in < 2 seconds
- [ ] No console errors on any page

### Database Performance

- [ ] Diamond listing query fast (< 500ms for 100 diamonds)
- [ ] Invite creation fast (< 200ms)
- [ ] Token validation fast (< 100ms)
- [ ] Access logging doesn't slow page load

### Browser Compatibility

- [ ] Chrome/Chromium (latest)
- [ ] Firefox (latest)
- [ ] Edge (latest)
- [ ] Safari (if Mac available)
- [ ] Mobile browsers (Chrome Android, Safari iOS)

---

## 📊 Data Integrity Testing

### Database Tests

**Invite Creation:**

```sql
-- After creating invite, check:
SELECT * FROM invites WHERE client_id = YOUR_CLIENT_ID ORDER BY created_at DESC LIMIT 1;
```

- [ ] Token is 64 chars
- [ ] `diamonds_shared` is valid JSON array
- [ ] `expires_at` is correct (now + expiry_days)
- [ ] `created_at` is current timestamp
- [ ] `used` is 0 (active)
- [ ] `access_count` is 0

**Invite Access:**

```sql
-- After accessing invite:
SELECT access_count, last_accessed_at FROM invites WHERE token = 'YOUR_TOKEN';
SELECT COUNT(*) FROM invite_access_log WHERE invite_id = YOUR_INVITE_ID;
```

- [ ] `access_count` incremented
- [ ] `last_accessed_at` updated
- [ ] Access log entry created

**Invite Revocation:**

```sql
-- After revoking:
SELECT used FROM invites WHERE id = YOUR_INVITE_ID;
```

- [ ] `used` is 1

### Foreign Key Tests

- [ ] Delete client → Their invites are deleted (CASCADE)
- [ ] Delete invite → Access log entries deleted (CASCADE)
- [ ] Delete diamond → Invites referencing it remain (JSON not FK)

---

## 🐛 Bug Testing

### Common Scenarios

**Concurrent Access:**

1. [ ] Open invite in 2 browser tabs simultaneously
2. [ ] Verify both can view
3. [ ] Verify access count increments properly

**Session Expiry:**

1. [ ] Login as client
2. [ ] Wait for session to expire (or manually clear cookies)
3. [ ] Try to access protected page
4. [ ] Should redirect to login

**Long Text Handling:**

1. [ ] Create invite with 500-char note
2. [ ] Verify it displays without overflow
3. [ ] Verify it saves completely

**Special Characters:**

1. [ ] Use customer name: `O'Brien & Sons`
2. [ ] Should handle apostrophes and ampersands
3. [ ] Should display correctly everywhere

**Empty State:**

1. [ ] Login as new client with 0 invites
2. [ ] Visit `client_invites.php`
3. [ ] Should show "No invites yet" message
4. [ ] CTA button should be visible

---

## ✅ Final Checklist

Before marking complete, ensure:

- [ ] All database migrations ran successfully
- [ ] Admin account has `role = 'admin'`
- [ ] Test client account created with `role = 'client'`
- [ ] At least 5 diamonds in database
- [ ] `app_base_url` set correctly in system_settings
- [ ] All pages load without PHP errors
- [ ] All pages load without JavaScript errors (check console)
- [ ] All forms submit successfully
- [ ] All CRUD operations work
- [ ] All security checks passed
- [ ] All responsive breakpoints tested
- [ ] All user flows completed end-to-end
- [ ] Documentation matches actual implementation

---

## 📝 Test Report Template

```markdown
# DS Diamonds 2.0 - Test Report

**Date:** YYYY-MM-DD
**Tester:** Your Name
**Environment:** WAMP/XAMPP, PHP 7.4, MySQL 5.7, Chrome 120

## Summary

- Total Tests: XX
- Passed: XX
- Failed: XX
- Not Applicable: XX

## Detailed Results

### Public Pages

- Landing Page: ✅ PASS / ❌ FAIL
- Login Page: ✅ PASS / ❌ FAIL

### Authentication

- Admin Login: ✅ PASS / ❌ FAIL
- Client Login: ✅ PASS / ❌ FAIL
- Customer Login: ✅ PASS / ❌ FAIL

### Client Features

- Dashboard: ✅ PASS / ❌ FAIL
- Invite Creation: ✅ PASS / ❌ FAIL
- Invite Management: ✅ PASS / ❌ FAIL
- Invite View (Public): ✅ PASS / ❌ FAIL

### Security

- SQL Injection: ✅ PASS / ❌ FAIL
- XSS Prevention: ✅ PASS / ❌ FAIL
- Token Security: ✅ PASS / ❌ FAIL

### Performance

- Page Load Times: ✅ PASS / ❌ FAIL
- Database Queries: ✅ PASS / ❌ FAIL

## Issues Found

1. [Issue description]
2. [Issue description]

## Recommendations

1. [Recommendation]
2. [Recommendation]
```

---

**Happy Testing! 🧪**

If you find any bugs, refer to README.md Troubleshooting section or QUICK_START.md Common Issues.
