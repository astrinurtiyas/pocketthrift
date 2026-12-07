# PocketThrift — Curated 1-of-1 Preloved Fashion Store

PocketThrift is a server-rendered **CodeIgniter 4 (MVC)** curated thrift fashion e-commerce application built around strict **1-of-1 stock scarcity ("First Pay First Get / Siapa Cepat Dia Dapat")**.

- **Backend:** PHP 8.1+ (verified on PHP 8.5.8), CodeIgniter 4.7, MySQL 8 (`InnoDB`, `utf8mb4_unicode_ci`)
- **Frontend:** Server-rendered CI4 views, Tailwind CSS CDN with shared Acubi Streetech config (`#141414`, `#F4F4F6`, `#8E8E93`, `#FFFFFF`, `#89CFF0`), Google Fonts (`Syne`, `Sora`, `Space Mono`), Material Symbols Outlined, and Vanilla JS (Fetch API)
- **Auth:** Google OAuth 2.0 via `google/apiclient`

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
| `ADMIN_EMAILS` | `admin@pocketthrift.id` | Comma-separated email allowlist promoted to `admin` on Google login |
| `STOCK_LOCK_MINUTES` | `15` | Checkout reservation lock duration in minutes |
| `SHIPPING_FLAT_FEE` | `18000` | Flat domestic shipping fee in integer Rupiah |
| `BANK_BCA_NUMBER` | `8040192833` | Store BCA bank account shown during checkout |
| `BANK_BCA_NAME` | `'PT SAKU THRIFT NUSANTARA'` | Account holder name (quote values containing spaces in CI4 `.env`) |
| `QRIS_IMAGE_PATH` | `/assets/images/qris-placeholder.svg` | Public path to store QRIS code image |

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

## 4. Creating the First Admin Account

PocketThrift assigns roles automatically on Google sign-in:
1. Add your Google email address to `ADMIN_EMAILS` in `.env` (comma-separated for multiple admins, e.g. `ADMIN_EMAILS = you@gmail.com,ops@pocketthrift.id`).
2. Sign in once via **Login with Google** (`GET /auth/google`).
3. Your user row in `users` is automatically upserted with `role = 'admin'`, unlocking `/admin`, `/admin/products`, `/admin/orders`, and `/admin/categories`.

---

## 5. Scheduling Automatic Lock Release (`locks:release`)

Expired unpaid 15-minute locks are released lazily on catalog, item, cart, and checkout requests **and** via the CLI command `php spark locks:release`.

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

## 6. Folder Structure

```text
app/
├── Commands/
│   └── ReleaseExpiredLocks.php      # php spark locks:release
├── Config/                          # App (Asia/Jakarta), Cookie, Database, Filters, Routes, Security, Session
├── Controllers/
│   ├── Admin/                       # DashboardController, ProductController, OrderController, CategoryController
│   ├── AuthController.php           # Google OAuth & logout
│   ├── CartController.php           # Session bag (does not lock stock)
│   ├── CatalogController.php        # SSR catalog + JSON /catalog/grid AJAX
│   ├── CheckoutController.php       # Atomic checkout lock & payment proof upload
│   ├── Home.php                     # Homepage
│   ├── ItemController.php           # Product detail + 404
│   ├── NotFoundController.php       # Branded 404 override
│   └── OrderController.php          # Buyer My Orders & private proof streaming
├── Database/
│   ├── Migrations/                  # 7 InnoDB migrations (tables, FKs, cancel_reason, composite indexes)
│   └── Seeds/                       # CategorySeeder, ItemSeeder (16 items), DatabaseSeeder
├── Filters/                         # AuthFilter, AdminFilter, SecurityHeadersFilter
├── Helpers/                         # currency_helper.php (rupiah(), item_image_url())
├── Models/                          # UserModel, CategoryModel, ItemModel, OrderModel, OrderItemModel
├── Services/                        # GoogleAuthService, CartService, StockLockService, OrderService, ImageService
└── Views/
    ├── admin/                       # overview.php, products.php, orders.php, categories.php
    ├── errors/html/                 # Branded 404, 403, and production 500 error pages
    ├── layouts/                     # main.php (storefront), admin.php (admin console)
    ├── pages/                       # home.php, catalog.php, item_detail.php, cart_checkout.php, orders.php, not_found.php, forbidden.php
    └── partials/                    # header, footer, flash, product_card, catalog_grid, login_modal, order_detail, checkout/state_*
public/
├── assets/images/                   # Neutral item placeholder & QRIS placeholder SVG
└── uploads/items/                   # Public item photos (max 1200px long side, .htaccess blocks script execution)
writable/
└── uploads/proofs/                  # Private payment proofs (outside web root, served only to owner or admin)
tests/
├── unit/                            # Helper, model contracts, filter sanitization, security, image resize, view rendering
└── feature/                         # Public pages, ItemModel MySQL filters, StockLockService, OrderService & RBAC
```

---

## 7. Running Tests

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

## 8. Intentionally Deferred (Next Iteration Backlog)

The following items were intentionally kept out of scope for v1 to preserve focus on 1-of-1 stock integrity:
- [ ] **Server-side Wishlist Persistence:** Heart icon currently persists per browser in `localStorage` (`pocketthrift_wishlist`); move to a `wishlists` table synced per logged-in user.
- [ ] **Dynamic Shipping Cost API:** Currently uses a flat domestic fee (`SHIPPING_FLAT_FEE = 18000`); integrate RajaOngkir / Biteship for destination-based courier rates.
- [ ] **Vouchers & Promo Codes:** Voucher input was intentionally removed from checkout (`orders.discount` defaults to `0`); add a `vouchers` table and validation service when promotions launch.
- [ ] **Automated Email / WhatsApp Notifications:** Add transactional notifications for payment received, order confirmed, shipment resi issued, and lock expiry reminders.
- [ ] **Drop Alert Newsletter Persistence:** Footer drop alert input is currently UI-only; back with a `drop_subscribers` table and export/webhook.
