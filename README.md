# Ashashach — Ethiopia Land Brokerage System

A web-based land marketplace for Ethiopia. Buyers browse and request land, sellers list properties, and an admin mediates the entire transaction including a secure fund hold flow.

**Stack:** PHP 8+, MySQL, Vanilla JS, CSS3 — no frameworks. Runs on XAMPP.

---

## Installation

1. Install [XAMPP](https://www.apachefriends.org/) and start Apache + MySQL
2. Clone/copy project to `C:\xampp\htdocs\ashashach`
3. Open `http://localhost/phpmyadmin` → create database `ashashach_db`
4. Run the SQL schema below
5. Visit `http://localhost/ashashach`

> `api/db_connect.php` auto-runs all migrations on every request (ALTER TABLE IF NOT EXISTS, settings seeds, one-time data fixes). No manual migration needed after initial schema import.

---

## Database Schema

```sql
CREATE DATABASE IF NOT EXISTS ashashach_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ashashach_db;

CREATE TABLE users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  fullName      VARCHAR(150) NOT NULL,
  email         VARCHAR(150) UNIQUE NOT NULL,
  phone         VARCHAR(20),
  region        VARCHAR(100),
  password      VARCHAR(255) NOT NULL,
  role          ENUM('admin','seller','buyer') DEFAULT 'buyer',
  status        ENUM('active','blocked') DEFAULT 'active',
  profile_photo VARCHAR(255),
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE properties (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  seller_id   INT NOT NULL,
  title       VARCHAR(200) NOT NULL,
  location    VARCHAR(200),
  price       DECIMAL(15,2) NOT NULL,
  size        VARCHAR(100),
  type        ENUM('residential','commercial','agricultural','industrial'),
  description TEXT,
  image       VARCHAR(255),
  document    VARCHAR(255),
  status      ENUM('pending','approved','pending_sale','sold','rejected') DEFAULT 'pending',
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE requests (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  buyer_id        INT NOT NULL,
  property_id     INT NOT NULL,
  status          ENUM('pending','seller_review','approved','rejected',
                       'payment_held','processing','ownership_verified','completed') DEFAULT 'pending',
  seller_feedback VARCHAR(20) DEFAULT NULL,
  fund_receipt    VARCHAR(255) DEFAULT NULL,
  buyer_receipt   VARCHAR(255) DEFAULT NULL,
  message         TEXT,
  created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (buyer_id)    REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
);

CREATE TABLE transactions (
  id                INT AUTO_INCREMENT PRIMARY KEY,
  property_id       INT NOT NULL,
  seller_id         INT NOT NULL,
  buyer_id          INT NOT NULL,
  sale_price        DECIMAL(15,2) NOT NULL,
  commission_rate   DECIMAL(5,2)  DEFAULT 2.00,
  commission_amount DECIMAL(15,2),
  seller_payout     DECIMAL(15,2),
  service_fee       DECIMAL(15,2) DEFAULT 0.00,
  service_fee_receipt VARCHAR(255) DEFAULT NULL,
  payment_status    ENUM('pending','paid') DEFAULT 'pending',
  escrow_status     ENUM('payment_held','processing','ownership_verified','completed') DEFAULT 'payment_held',
  payment_receipt   VARCHAR(255),
  payment_method    VARCHAR(50) DEFAULT 'bank_transfer',
  payment_note      TEXT,
  transfer_doc      VARCHAR(255),
  legal_doc         VARCHAR(255),
  confirmed_by      INT DEFAULT NULL,
  confirmed_at      TIMESTAMP NULL,
  funds_released_at TIMESTAMP NULL,
  created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (property_id) REFERENCES properties(id),
  FOREIGN KEY (seller_id)   REFERENCES users(id),
  FOREIGN KEY (buyer_id)    REFERENCES users(id)
);

CREATE TABLE messages (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  sender_id   INT NOT NULL,
  receiver_id INT NOT NULL,
  message     TEXT NOT NULL,
  is_read     TINYINT(1) DEFAULT 0,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (sender_id)   REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE favorites (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT NOT NULL,
  property_id INT NOT NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_fav (user_id, property_id),
  FOREIGN KEY (user_id)     REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
);

CREATE TABLE settings (
  setting_key   VARCHAR(100) PRIMARY KEY,
  setting_value TEXT NOT NULL
);

-- Default settings (auto-seeded by db_connect.php)
INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
  ('commission_rate',   '2.00'),
  ('service_fee_amount','1000.00'),
  ('bank_name',         'Commercial Bank of Ethiopia (CBE)'),
  ('account_number',    '1000123456789'),
  ('account_name',      'Ashashach Land Brokerage'),
  ('telebirr',          '+251 983 002 824'),
  ('cbe_birr',          '+251 983 002 824');
```

---

## Role System

Three roles: `admin`, `seller`, `buyer`. Set in `users.role`.

Login handled by `api/login_process.php`:
- Validates email + password, checks `status !== 'blocked'`
- Sets `$_SESSION['user_id']`, `$_SESSION['role']`, `$_SESSION['fullName']`, `$_SESSION['last_activity']`
- Calls `session_regenerate_id(true)` to prevent session fixation
- Redirects by role: admin → `admin/admin_dashboard.php`, seller → `seller/seller_dashboard.php`, buyer → `buyer/buyer_dashboard.php`

Every protected page starts with:
```php
session_start();
include '../api/db_connect.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'buyer') {
    header('Location: ../login.html'); exit;
}
check_session_timeout();
```

---

## Session & Security (`api/db_connect.php`)

```php
define('SESSION_TIMEOUT', 7200); // 2 hours inactivity

function check_session_timeout(): void {
    if (!isset($_SESSION['user_id'])) return;
    if (isset($_SESSION['last_activity']) &&
        (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
        $_SESSION = []; session_destroy();
        header('Location: ../login.html'); exit;
    }
    $_SESSION['last_activity'] = time();
}
```

- All DB queries use `$conn->prepare()` + `bind_param()` — no raw user input in SQL
- Passwords: `password_hash($p, PASSWORD_DEFAULT)` / `password_verify()`
- Session regenerated on login

### Auto-Migrations in `db_connect.php`

On every request, `db_connect.php` runs:
- `CREATE TABLE IF NOT EXISTS settings` + `INSERT IGNORE` for default keys
- `ALTER TABLE transactions ADD COLUMN IF NOT EXISTS service_fee ...`
- `ALTER TABLE transactions ADD COLUMN IF NOT EXISTS service_fee_receipt ...`
- `ALTER TABLE transactions ADD COLUMN IF NOT EXISTS fund_confirmed ...`
- `ALTER TABLE transactions ADD COLUMN IF NOT EXISTS payout_method/payout_note/payout_receipt/payout_confirmed ...`
- One-time migration `rates_migrated_v3`: removes old `service_fee_rate` key, ensures `service_fee_amount` exists
- Safety check: if `service_fee_amount > 50000` (land price accidentally saved), resets to `1000.00`
- One-time migration `tx_sf_fixed_v1`: resets all transaction `service_fee` to `1000.00` if wrong old data

---

## Registration Validation

| Field    | Rule |
|----------|------|
| fullName | Letters only (no numbers/symbols) |
| email    | Standard email regex |
| phone    | Ethiopian format: `+2519XXXXXXXX`, `+2517XXXXXXXX`, `09XXXXXXXX`, `07XXXXXXXX` |
| region   | Required dropdown |
| role     | `buyer` or `seller` only |
| password | Min 8 characters |
| confirm  | Must match password |

---

## Fee & Commission System

Two separate charges, stored as separate `settings` rows:

| Setting Key | Type | Who Pays | Description |
|-------------|------|----------|-------------|
| `commission_rate` | % (e.g. `2.00`) | Seller | Deducted from seller payout. `commission_amount = price × rate / 100` |
| `service_fee_amount` | Flat ETB (e.g. `1000.00`) | Buyer | Fixed fee added on top of land price. Buyer pays this separately to admin. Max capped at 50,000 ETB in form. |

### Payment Breakdown Example (3,000,000 ETB land)

| Item | Amount |
|------|--------|
| Land Price | 3,000,000 ETB |
| Service Fee (buyer pays) | + 1,000 ETB |
| **Buyer Total** | **3,001,000 ETB** |
| Commission (2%) | − 60,000 ETB |
| **Seller Receives** | **2,940,000 ETB** |

Admin updates both rates from `admin/admin_dashboard.php` or `admin/transactions.php`.

---

## Fund Hold Flow (7-Step Lifecycle)

Funds are held by admin until ownership is legally transferred.

| Step | `requests.status` | Who Acts | What Happens |
|------|-------------------|----------|--------------|
| 1 | `pending` | Admin | Buyer sends request → Admin notifies seller |
| 2 | `seller_review` | Seller | Seller reviews → approves or rejects |
| 3 | `approved` | Admin | Admin confirms seller approval → `finalize_sale.php` creates transaction, sets `escrow_status='payment_held'` |
| 4 | `payment_held` | Buyer | Buyer pays land price + service fee to admin → uploads receipt |
| 5 | `processing` | Admin | Admin verifies seller's transfer doc → approves (`ownership_verified`) or rejects |
| 6 | `ownership_verified` | Admin + Buyer | Admin uploads legal/court doc → Buyer downloads it → clicks "I received the document and land — Thank you!" |
| 7 | `completed` | System | `release_funds` → `escrow_status='completed'`, `payment_status='paid'`, property `status='sold'` |

### Files Handling Each Step

| Action | File |
|--------|------|
| Notify seller | `admin/buy_requests.php` → `action=notify_seller` |
| Seller approve/reject | `seller/view_requests.php` → `action=approve/reject` |
| Admin confirm + hold funds | `admin/finalize_sale.php` |
| Buyer upload payment receipt | `buyer/my_requests.php` + `buyer/buyer_dashboard.php` |
| Admin confirm receipt seen | `admin/buy_requests.php` → `action=confirm_payment_seen` |
| Seller upload transfer doc | `seller/view_requests.php` + `seller/seller_dashboard.php` |
| Admin approve/reject legal doc | `admin/buy_requests.php` → `action=approve_legal_doc / reject_legal_doc` |
| Admin upload court doc for buyer | `admin/buy_requests.php` → `action=upload_legal_doc` |
| Buyer release funds (Thank You) | `buyer/my_requests.php` → `action=release_funds` (redirects to dashboard) |

---

## CSS Design System (`css/style.css`)

### CSS Variables (`:root`)

| Variable | Value | Usage |
|----------|-------|-------|
| `--green` | `#1a7a3c` | Primary brand |
| `--green-light` | `#27ae60` | Hover, gradients |
| `--green-dark` | `#145c2e` | Footer, dark sections |
| `--accent` | `#f0a500` | Gold — topnav brand, active link |
| `--danger` | `#e53935` | Errors, delete |
| `--warning` | `#f59e0b` | Pending, caution |
| `--purple` | `#7c3aed` | Fund hold status |
| `--bg` | `#f4f7f6` | Page background |
| `--text` | `#1e293b` | Body text |
| `--muted` | `#64748b` | Secondary text |
| `--border` | `#e2e8f0` | Dividers |
| `--radius` | `14px` | Card radius |
| `--transition` | `.2s ease` | All transitions |

### Buttons

| Class | Style |
|-------|-------|
| `.btn-green` | Green gradient, white text |
| `.btn-outline` | Transparent, border, turns green on hover |
| `.btn-danger` | Red |
| `.btn-warning` | Amber |
| `.btn-sm` | `padding: 7px 16px; font-size: .8rem` |

### Stat Cards

| Class | Gradient |
|-------|----------|
| `.stat-blue` | `#1d4ed8 → #3b82f6` |
| `.stat-green` | `#145c2e → #27ae60` |
| `.stat-yellow` | `#b45309 → #f59e0b` |
| `.stat-purple` | `#5b21b6 → #8b5cf6` |

### Alerts

- `.alert-success` — green bg, left border
- `.alert-danger` — red bg, left border
- `data-auto-dismiss` attribute → auto-removed after 4000ms via `main.js`
- `.close-btn` inside alert removes it on click

---

## Image Carousel

### HTML Structure
```html
<div class="cube-scene" id="cube_42">
  <div class="cube-face cf-active"  style="background-image:url('img.jpg')"></div>
  <div class="cube-face cf-hidden"  style="background-image:url('img.jpg');filter:brightness(.85)"></div>
  <div class="cube-face cf-hidden"  style="background-image:url('img.jpg');filter:brightness(.7)"></div>
  <div class="cube-face cf-hidden"  style="background-image:url('img.jpg');filter:contrast(1.2)"></div>
  <button class="cube-arrow cube-prev" onclick="rotateCube('cube_42', 1)">&#8249;</button>
  <button class="cube-arrow cube-next" onclick="rotateCube('cube_42',-1)">&#8250;</button>
  <div class="cube-dots">
    <span class="cube-dot active"></span>
    <span class="cube-dot"></span>
    <span class="cube-dot"></span>
    <span class="cube-dot"></span>
  </div>
</div>
```

`rotateCube(id, dir)` — slides faces with `translateX`, updates dot indicators. Used in `index.php`, `search.php`, `buyer/buyer_dashboard.php`.

---

## Hero Marquee (`index.php`)

```css
@keyframes marqueeScroll {
  from { transform: translateX(0); }
  to   { transform: translateX(-50%); }
}
/* Text is doubled in HTML for seamless loop */
```

---

## Language Toggle (`js/main.js`)

- `TRANSLATIONS` object with `en` and `am` (Amharic) keys
- `localStorage` key: `ashLang`
- `applyLang()` — updates all `[data-t]` text content and `[data-t-placeholder]` placeholders
- Amharic active: sets `document.body.style.fontFamily` to `'Noto Sans Ethiopic', 'Nyala', 'Ebrima'`

---

## File Structure

```
ashashach/
├── index.php                   # Homepage (hero, featured, how it works, CTA)
├── search.php                  # Public land search + carousel
├── view_land.php               # Public land detail
├── about.php                   # About page
├── contact.php                 # Contact form → messages table
├── login.html                  # Login → api/login_process.php
├── register.html               # Register → api/register_process.php
├── forgot_password.php         # Password reset
├── update_profile_process.php  # Shared profile update handler
├── _setup_payment.php          # One-time payment settings setup
│
├── api/
│   ├── db_connect.php          # DB + session timeout + auto-migrations
│   ├── topnav.php              # Shared dashboard topnav
│   ├── login_process.php       # Login handler
│   ├── logout.php              # Session destroy
│   ├── register_process.php    # Registration handler
│   └── get_properties.php      # JSON API for listings
│
├── admin/
│   ├── admin_dashboard.php     # Stats, alerts, fund hold, payment settings (commission + service fee)
│   ├── buy_requests.php        # Full request lifecycle (notify/approve/legal doc/payout)
│   ├── finalize_sale.php       # Confirm payment + create transaction record
│   ├── manage_properties.php   # Approve/reject/delete properties
│   ├── manage_users.php        # Block/unblock/delete/role change
│   ├── transactions.php        # Commission % + service fee ETB settings + history
│   ├── review_property.php     # Property review before approve/reject
│   ├── messages.php            # Admin chat (with profile photos)
│   ├── edit_profile.php        # Admin profile edit
│   └── mark_notifs_read.php
│
├── seller/
│   ├── seller_dashboard.php    # Stats, fund hold active, commission calculator
│   ├── add_land.php            # Add listing (image + doc upload)
│   ├── manage_lands.php        # Filter tabs + delete with FK cleanup
│   ├── edit_land.php           # Edit land form
│   ├── update_land.php         # Edit land POST handler
│   ├── delete_land.php         # Delete land + FK cleanup
│   ├── view_requests.php       # Request flow + transfer doc upload + buyer receipt view
│   ├── approve_request.php     # Approve/reject handler
│   ├── update_status.php       # Status update handler
│   ├── request.php             # Request detail
│   ├── earnings.php            # Payout stats + calculator + history
│   ├── messages.php            # Seller chat (with profile photos)
│   ├── edit_profile.php        # Seller profile edit
│   ├── profile.php             # Seller public profile
│   └── mark_notifs_read.php
│
├── buyer/
│   ├── buyer_dashboard.php     # Stats, active requests, payment info, search, carousel
│   ├── my_requests.php         # Tab filter + step progress + all stage UIs + release_funds
│   ├── property_details.php    # Land detail + send request (doc hidden until approved)
│   ├── favorites.php           # Saved lands
│   ├── messages.php            # Buyer chat
│   ├── send_message.php        # Send message handler
│   ├── send_request_process.php # Submit buy request
│   ├── toggle_favorite.php     # Add/remove favorite
│   ├── edit_profile.php        # Buyer profile edit
│   ├── profile.php             # Buyer profile view
│   └── mark_notifs_read.php
│
├── css/style.css               # All styles (no Bootstrap)
├── js/main.js                  # Translations, carousel, hamburger, alerts
└── uploads/
    ├── images/                 # Property photos + profile photos
    └── documents/              # Receipts, transfer docs, legal/court docs
```

---

## Admin Pages

### `admin/admin_dashboard.php`
- Stats: users, properties, fund hold active (ETB total), total income (commission + service fee)
- Action alert banners for pending items
- Active fund hold transactions table
- Approved requests waiting payment confirmation
- Pending land approvals with inline approve/reject
- Payment Settings form: bank name, account number, account name, Telebirr, CBE Birr, commission rate (%), service fee (flat ETB, max 50,000)

### `admin/buy_requests.php`
POST actions:
- `notify_seller` — status → `seller_review`
- `confirm_payment_seen` — marks receipt seen, notifies seller to upload transfer doc
- `verify_ownership` — status → `ownership_verified`
- `approve_legal_doc` — uploads legal doc, notifies buyer to download and release funds
- `reject_legal_doc` — notifies seller to re-upload
- `upload_legal_doc` — uploads court doc for buyer
- `remind_court_doc` — sends reminder to seller
- `record_seller_payout` — records payout sent to seller

### `admin/finalize_sale.php`
- Reads `commission_rate` and `service_fee_amount` from `settings`
- Calculates: `commission_amount = price × rate/100`, `seller_payout = price − commission`, `service_fee = flat ETB`
- Creates `transactions` record with both receipts (land payment + service fee) stored separately
- Sets `requests.status = 'payment_held'`, `properties.status = 'pending_sale'`
- Notifies buyer (shows full breakdown) and seller

### `admin/transactions.php`
- Update commission rate (%) and service fee (flat ETB) independently
- Active fund hold table with progress steps
- Completed transactions table: sale price, commission (seller), service fee (buyer), seller payout

---

## Seller Pages

### `seller/seller_dashboard.php`
- Fund Hold Active section: per-request UI based on status
  - `payment_held` → admin notice + transfer doc upload form
  - `processing` → "Admin reviewing" message
  - `ownership_verified` → "Waiting for buyer to release funds"
- Commission calculator: live JS, `const rate = <?=$commission_rate?>;`

### `seller/view_requests.php`
- `payment_held` → shows buyer receipt (NEW badge if unseen) + confirm button + transfer doc upload
- `processing` → waiting admin
- `ownership_verified` → waiting buyer
- `completed` → payout shown

---

## Buyer Pages

### `buyer/buyer_dashboard.php`
**Stat cards:** Total Requests, Active Requests (approved + payment_held + processing + ownership_verified), Favorites, Unread Messages

**Active Requests panel** (shown when any active status exists):
- Left card: step progress bar (4 steps) + stage UI:
  - `approved` → 2-payment breakdown (land + service fee) + receipt upload form
  - `payment_held` → "Payment held — transfer in progress"
  - `processing` → "Ownership transfer in progress"
  - `ownership_verified`:
    - If `legal_doc` exists → green box with Download button + **"I received the document and land — Thank you!"** button (posts to `my_requests.php?action=release_funds`, redirects back to dashboard on success)
    - If no `legal_doc` yet → fund receipt upload form (if not uploaded) or "Waiting for admin" message
- Right card: Payment Info (bank details) + 2-payment summary + receipt upload (only when `approved`)

**Recent Requests panel** (shown when no active requests): last 5 completed/rejected requests with status badge and service fee breakdown.

**File upload buttons:** All use `<label for="id">` + `<input type="file" style="position:absolute;opacity:0;width:0;height:0">` pattern for reliable cross-browser file picker triggering.

### `buyer/my_requests.php`
Tab filter: All / Pending / Fund Hold / Transfer / Release Funds / Approved / Rejected / Completed

POST handlers:
- `delete_request` — removes completed/rejected/pending records
- `delete_receipt` — removes uploaded buyer receipt
- `upload_receipt` — uploads payment receipt, notifies admin
- `upload_fund_receipt` — uploads fund transfer receipt at `ownership_verified` stage
- `release_funds` — completes sale: updates transaction to `completed`, request to `completed`, property to `sold`, notifies seller + admin, redirects to `buyer_dashboard.php?msg=...`. No longer requires a separate status check query — validates status in the same JOIN query and returns a clear error if status is wrong.

### `buyer/property_details.php`
- Land document link only shown when `requests.status` is in `['approved','payment_held','processing','ownership_verified','completed']`

---

## Messages System

All three roles have a chat interface (`admin/messages.php`, `seller/messages.php`, `buyer/messages.php`):
- Contact list on left with profile photo (avatar or initial fallback)
- Chat bubbles on right with sender photo
- `is_read` flag updated when messages opened
- Unread count shown as badge on nav link

---

## Security Notes

- All file uploads: extension whitelist (`jpg`, `jpeg`, `png`, `pdf`, `docx`), stored with timestamp+uniqid names
- Service fee capped at 50,000 ETB in both form `max` attribute and PHP `min(50000, ...)`
- No raw `$_GET`/`$_POST` in SQL — all prepared statements
- Session timeout: 2 hours inactivity, auto-redirect to login
- Blocked users cannot log in
