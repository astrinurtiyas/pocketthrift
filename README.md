# PocketThrift — Curated 1-of-1 Preloved Fashion Store

PocketThrift is a server-rendered **CodeIgniter 4 (MVC)** curated thrift fashion e-commerce application built around strict **1-of-1 stock scarcity ("First Pay First Get / Siapa Cepat Dia Dapat")** with automated **Midtrans Snap** payment processing.

- **Backend:** PHP 8.1+ (verified on PHP 8.5.8), CodeIgniter 4.7, MySQL 8 (`InnoDB`, `utf8mb4_unicode_ci`)
- **Frontend:** Server-rendered CI4 views, **Bootstrap 5.3.3** via jsDelivr (CSS + `bootstrap.bundle.min.js` with Subresource Integrity, no npm/Sass build step), custom design-system stylesheet (`public/assets/css/pocketthrift.css`), Google Fonts (`Anton`, `Sora`, `Space Mono`), Material Symbols Outlined, and Vanilla JS (Fetch API)
  - To customize the monochrome + accent theme tokens (`--pt-charcoal`, `--pt-surface`, `--pt-gray`, `--pt-gray-text`, `--pt-white`, `--pt-accent`) or Bootstrap overrides (`--bs-*`), edit the `:root` block at the top of `public/assets/css/pocketthrift.css`.
- **Auth:** Google OAuth 2.0 via `google/apiclient`
- **Payments:** Midtrans Snap (`midtrans/midtrans-php`) with SHA-512 webhook verification, server-side Status API polling, 15-minute atomic stock lock alignment, and `payment_notifications` audit logging

---

## 1. Quick Start & Setup

### Prerequisites
- PHP 8.1+ with `mysqli`, `intl`, `mbstring`, `curl`, `fileinfo`, and `gd` extensions enabled
- Composer 2.x
- MySQL 8.0+ (e.g., Laragon)

### Installation
```bash
# 1. Install PHP dependencies
composer install

# 2. Create your environment file
cp .env.example .env

# 3. Create the MySQL databases (application + isolated test DB)
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS db_thrift_shop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS db_thrift_shop_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 4. Run migrations and seed sample categories & 16 curated 1-of-1 items
php spark migrate:refresh --seed

# 5. Start the local development server
php spark serve
```

Visit `http://localhost:8080`.

---

## 2. Environment Configuration (`.env`)

Copy `.env.example` to `.env` and configure the following keys (never commit `.env`):

| Key | Example / Default | Purpose |
|---|---|---|
| `CI_ENVIRONMENT` | `development` / `production` | Enables debug toolbar in dev; disables debug output and enforces `Secure` cookies in production |
| `app.baseURL` | `http://localhost:8080/` | Base application URL (include trailing slash) |
| `database.default.hostname` | `localhost` | MySQL host |
| `database.default.database` | `db_thrift_shop` | Primary database name |
| `database.default.username` | `root` | MySQL username |
| `database.default.password` | *(your password)* | MySQL password |
| `database.default.DBDriver` | `MySQLi` | Database driver |
| `database.default.charset` | `utf8mb4` | Character set |
| `database.default.DBCollat` | `utf8mb4_unicode_ci` | Collation |
| `GOOGLE_CLIENT_ID` | *(from Google Cloud)* | Google OAuth 2.0 Client ID |
| `GOOGLE_CLIENT_SECRET` | *(from Google Cloud)* | Google OAuth 2.0 Client Secret |
| `GOOGLE_REDIRECT_URI` | `http://localhost:8080/auth/google/callback` | Exact OAuth callback URI |
| `STOCK_LOCK_MINUTES` | `15` | Checkout reservation lock duration in minutes |
| `SHIPPING_FLAT_FEE` | `18000` | Flat domestic shipping fee in integer Rupiah |
| `MIDTRANS_SERVER_KEY` | `SB-Mid-server-...` | Midtrans Server Key (**server-side only**; never exposed to views/JS/logs) |
| `MIDTRANS_CLIENT_KEY` | `SB-Mid-client-...` | Midtrans Client Key (used by `snap.js` on checkout and My Orders) |
| `MIDTRANS_IS_PRODUCTION` | `false` | `false` for Midtrans Sandbox; `true` for Midtrans Production |

---

## 3. Google Cloud OAuth 2.0 Setup

1. Go to **Google Cloud Console → APIs & Services → Credentials**.
2. Configure the **OAuth consent screen** (External, scopes: `openid`, `email`, `profile`).
3. Create an **OAuth 2.0 Client ID** of type **Web application**.
4. Under **Authorized JavaScript origins**, add:
   - `http://localhost:8080`
5. Under **Authorized redirect URIs**, add the exact callback URL:
   - `http://localhost:8080/auth/google/callback`
6. Copy the generated Client ID and Client Secret into `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET` in `.env`.

---

## 4. Midtrans Snap Setup (Sandbox & Production)

### A. Sandbox Keys
1. Sign in to the [Midtrans Dashboard](https://dashboard.sandbox.midtrans.com/) and switch the environment toggle to **Sandbox**.
2. Go to **Settings → Access Keys** and copy:
   - **Server Key** (`SB-Mid-server-...`) → `MIDTRANS_SERVER_KEY` in `.env`
   - **Client Key** (`SB-Mid-client-...`) → `MIDTRANS_CLIENT_KEY` in `.env`
3. Keep `MIDTRANS_IS_PRODUCTION = false`.

### B. Local Webhook Tunnel (`ngrok` or `cloudflared`)
Midtrans webhooks cannot reach `http://localhost:8080` directly. PocketThrift supports **both**:
- **Without a tunnel (localhost):** After Snap `onSuccess` / `onPending`, the browser polls `GET /checkout/{order_number}/status`, which calls Midtrans Status API server-side and updates the order automatically.
- **With a public tunnel (full webhook testing):**
  ```bash
  # Option 1: ngrok
  ngrok http 8080

  # Option 2: Cloudflare Tunnel
  cloudflared tunnel --url http://localhost:8080
  ```
  Copy the HTTPS tunnel URL and set it in **Midtrans Sandbox Dashboard → Settings → Configuration → Payment Notification URL**:
  ```text
  https://<your-tunnel-domain>/payment/midtrans/notification
  ```
  > Only `POST /payment/midtrans/notification` is exempted from CI4's global CSRF filter; it is authenticated via `SHA512(order_id + status_code + gross_amount + MIDTRANS_SERVER_KEY)` using `hash_equals`.

### C. Testing with the Midtrans Payment Simulator
1. Sign in as a buyer, add a 1-of-1 item to bag, click **Proceed to Checkout**, fill shipping details, and click **Bayar Sekarang**.
2. Inside the Midtrans Snap popup:
   - **QRIS / GoPay:** Choose QRIS or GoPay, copy the QR image URL / payment code, open the [Midtrans Payment Simulator](https://simulator.sandbox.midtrans.com/), paste/scan, and confirm payment. The order automatically transitions to `order_created` (`Pesanan Dibuat`) and items become `sold` without any admin action.
   - **Virtual Account (BCA / BNI / BRI / Mandiri):** Choose a VA channel, copy the Virtual Account number, verify the order remains `awaiting_payment` with `Pembayaran sedang diproses`, then pay the VA in the Midtrans Payment Simulator → order settles to `order_created` and items become `sold`.
   - **Resume Payment:** Close the Snap popup before paying (toast appears), then click **Bayar Sekarang** again or open **My Orders → Lanjutkan Pembayaran** to reopen Snap with the same stored `snap_token`.
3. Sign in as an admin, open `/admin/orders`, inspect read-only **Payment Details**, input courier + tracking number (`Mark as Shipped`), then return as buyer to click **Pesanan Diterima (Selesai)**.

### D. Going to Production Checklist
- [ ] Switch Midtrans Dashboard to **Production** and replace `MIDTRANS_SERVER_KEY` and `MIDTRANS_CLIENT_KEY` with live `Mid-server-...` / `Mid-client-...` keys.
- [ ] Set `MIDTRANS_IS_PRODUCTION = true` and `CI_ENVIRONMENT = production` in `.env`.
- [ ] Set `app.baseURL` to your HTTPS production domain and enable `app.forceGlobalSecureRequests = true`.
- [ ] Configure the Production **Payment Notification URL** in Midtrans Dashboard to `https://<your-domain>/payment/midtrans/notification`.
- [ ] Verify `php spark locks:release` is scheduled every minute (section 6 below).
- [ ] Monitor `/admin` for any **Needs Refund** alerts (late settlement conflicts or gross-amount mismatches) and process refunds inside **Midtrans Dashboard → Transactions**.

---

## 5. Creating Admin Accounts

Admin authentication uses a dedicated `admins` table (separate from buyer Google/email accounts) and is accessible at `/admin/login`. Admin accounts can only be created via Spark CLI where you type the password interactively (minimum 12 characters, maximum 72 characters):

```bash
php spark admin:create [username]
```

Other admin management commands:
- `php spark admin:list` — list admin accounts (`username`, `name`, `active`, `last login`)
- `php spark admin:reset-password {username}` — reset an admin password and clear lockout
- `php spark admin:disable {username}` / `php spark admin:enable {username}` — toggle account access

---

## 6. Scheduling Automatic Lock Release (`locks:release`)

Expired unpaid 15-minute locks are released lazily on catalog, item, cart, checkout, orders, and admin requests **and** via the CLI command `php spark locks:release`. Before expiring an order with a `midtrans_order_id`, `StockLockService::releaseExpired()` queries Midtrans Status API once and settles the order if payment already succeeded.

### Linux / macOS Crontab (every minute)
```cron
* * * * * cd /path/to/thrift-shop && php spark locks:release >> writable/logs/locks.log 2>&1
```

### Windows Task Scheduler
Create a Basic Task repeating every **1 minute**:
- **Program/script:** `php.exe`
- **Arguments:** `spark locks:release`
- **Start in:** `C:\laragon\www\thrift-shop`

---

## 7. Folder Structure

```text
app/
├── Commands/
│   └── ReleaseExpiredLocks.php          # php spark locks:release
├── Config/                              # App, ContentSecurityPolicy, Cookie, Database, Exceptions, Filters, Routes, Security, Services, Session
├── Controllers/
│   ├── Admin/                           # DashboardController, ProductController, OrderController, CategoryController
│   ├── AuthController.php               # Google OAuth & logout
│   ├── CartController.php               # Session bag (does not lock stock)
│   ├── CatalogController.php            # SSR catalog + JSON /catalog/grid AJAX
│   ├── CheckoutController.php           # Atomic checkout lock, Snap /pay, and /status polling
│   ├── Home.php                         # Homepage
│   ├── ItemController.php               # Product detail + 404
│   ├── NotFoundController.php           # Branded 404 override
│   ├── OrderController.php              # Buyer My Orders, Snap resume, and legacy proof streaming
│   └── PaymentNotificationController.php # Public Midtrans HTTP webhook (SHA-512 verified)
├── Database/
│   ├── Migrations/                      # 8 InnoDB migrations (core tables, indexes, Midtrans fields & payment_notifications)
│   └── Seeds/                           # CategorySeeder, ItemSeeder (16 items), DatabaseSeeder
├── Filters/                             # AuthFilter, AdminFilter, SecurityHeadersFilter
├── Helpers/                             # currency_helper.php (rupiah(), item_image_url())
├── Models/                              # UserModel, CategoryModel, ItemModel, OrderModel, OrderItemModel, PaymentNotificationModel
├── Services/                            # GoogleAuthService, CartService, MidtransService, PaymentService, StockLockService, OrderService, ImageService
└── Views/
    ├── admin/                           # overview.php, products.php, orders.php, categories.php
    ├── errors/html/                     # Branded 404, 403, and production 500 error pages
    ├── layouts/                         # main.php (storefront), admin.php (admin console)
    ├── pages/                           # home.php, catalog.php, item_detail.php, cart_checkout.php, orders.php, not_found.php, forbidden.php
    └── partials/                        # header, footer, flash, product_card, catalog_grid, login_modal, order_detail, checkout/state_*
public/
├── assets/images/                       # Neutral item placeholder SVG
└── uploads/items/                       # Public item photos (max 1200px long side, .htaccess blocks script execution)
writable/
└── uploads/proofs/                      # Legacy private payment proofs (outside web root, served read-only to owner or admin)
tests/
├── unit/                                # Helper, model contracts, Midtrans payload/signature, security, image resize, view rendering
└── feature/                             # Public pages, MySQL filters, StockLock, PaymentGateway, Snap checkout/webhook, Admin & My Orders
```

---

## 8. Running Tests

Tests run against the isolated MySQL database `db_thrift_shop_test` (never `db_thrift_shop`):

```bash
# Run all unit and feature tests
php vendor/phpunit/phpunit/phpunit --no-coverage tests/unit tests/feature

# Run unit tests only
php vendor/phpunit/phpunit/phpunit --no-coverage tests/unit

# Run database/feature tests only
php vendor/phpunit/phpunit/phpunit --no-coverage tests/feature
```

---

## 9. Intentionally Left Out (Deferred Backlog)

The following items are intentionally excluded from this release:
- [ ] **Automatic Refund via Midtrans API:** Orders flagged `needs_refund = 1` (late settlement conflict or gross-amount mismatch) are highlighted in `/admin` and `/admin/orders` for manual refund inside the Midtrans Dashboard.
- [ ] **Cancelling Pending Midtrans Transactions from Admin:** Pending gateway transactions expire automatically via the 15-minute lock window and Midtrans expiry settings rather than manual admin cancellation.
- [ ] **Automated Email / WhatsApp Notifications:** No outbound transactional email/WhatsApp alerts yet for payment settled, shipment resi issued, or lock expiry reminders.
- [ ] **Server-side Wishlist Persistence:** Heart icon currently persists per browser in `localStorage` (`pocketthrift_wishlist`).
- [ ] **Dynamic Shipping Cost API:** Currently uses a flat domestic fee (`SHIPPING_FLAT_FEE = 18000`).
- [ ] **Vouchers & Promo Codes:** Voucher input was intentionally removed from checkout (`orders.discount` defaults to `0`).
