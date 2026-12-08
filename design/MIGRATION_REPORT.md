# PocketThrift — Tailwind CSS to Bootstrap 5.3 Migration Report

## Overview
- **Branch:** `bootstrap-migration`
- **Scope:** Presentation-only migration across `app/Views/` and `public/assets/css/pocketthrift.css` (zero changes to controllers, services, models, routes, migrations, or Midtrans Snap payment logic).
- **Stack:** Bootstrap `5.3.3` via jsDelivr (`bootstrap.min.css` + `bootstrap.bundle.min.js`, with SHA-384 Subresource Integrity and `crossorigin="anonymous"`), `public/assets/css/pocketthrift.css`, Google Fonts (`Anton`, `Sora`, `Space Mono`), Material Symbols Outlined.
- **Intentional constants preserved:** Indonesian UI copy across public pages and `Anton` display font (plus `Sora` body/headings and `Space Mono` codes/prices).

---

## Per-Page Baseline (`design/baseline/`) vs. After (`design/after/`) Comparison

All public routes were captured at **375 px**, **768 px**, and **1440 px** before (Tailwind CDN) and after (Bootstrap 5.3.3 + `pocketthrift.css`) with zero horizontal overflow and zero console/asset errors.

| Page / State | Viewports Verified | Differences vs. Baseline | Status |
|---|---|---|---|
| **Home (`/`)** | 375 / 768 / 1440 | Same 6 sections in exact order: 2-col Hero (`Anton` display headline + `#89CFF0` underline + 3 stats + lookbook), Shop by Category (live counts), Shop by Style, Shop by Price (`Under Rp100k` highlighted via `.pt-price-steal`), Fresh Drops scroll-snap `.pt-carousel` with arrow buttons, Policy block. Mobile header adds Bootstrap `offcanvas` drawer (`#mobile-nav-offcanvas`) and wraps search bar cleanly onto row 2. | Acceptable |
| **Catalog (`/catalog`, `/catalog?style=y2k`, `/catalog?q=no_such_item_xyz`)** | 375 / 768 / 1440 | Filter bar uses Bootstrap `dropdown` (`data-bs-auto-close="outside"`), `form-switch` for `#toggle-available-only`, `form-select` for `#catalog-sort`, and removable `.pt-chip` active filter pills (`×`). Grid uses `row row-cols-2 row-cols-md-3 row-cols-xl-4 g-3` with identical server-rendered `<div class="col">` markup in `catalog_grid.php` for both first load and AJAX `GET /catalog/grid`. | Acceptable |
| **Item Detail (Available, Booked, Sold)** | 375 / 768 / 1440 | 7/5 `lg` split layout preserved; garment measurements upgraded from 2×2 cards to a bordered Bootstrap `table` (Chest/LD, Length, Shoulder, Tag Size); zoom lightbox upgraded to Bootstrap `modal` (`#zoom-modal`); sold `.pt-stamp`, booked badge, wishlist toggle, and guest Checkout → login modal preserved. | Acceptable |
| **Cart & Checkout (Empty, Bag, Active, Expired)** | 375 / 768 / 1440 | Sticky `col-lg-4` summary card on desktop, stacked on mobile. Active state uses Bootstrap `.progress` bar (`#lock-progress-bar`), `form-control`/`form-select`/`invalid-feedback` validation, `spinner-border` busy state on `#btn-pay-now`, and static-backdrop Bootstrap modal for `#payment-polling-modal`. Midtrans Snap `<script>`, `snap.pay(...)`, `/pay` fetch, `/status` polling, and server-time countdown unchanged. | Acceptable |
| **My Orders (`/orders`)** | Tested via PHPUnit feature suite (`OrderLifecycleTest`, `AdminOrdersAndBuyerLifecycleFeatureTest`) | Bootstrap `nav-pills` filter tabs, 5/7 `lg` split layout, `.pt-stepper` 4-step progress tracker, copy-to-clipboard via Bootstrap Toast, `#receipt-modal` as Bootstrap modal. Auth-gated via Google OAuth (`GOOGLE_CLIENT_ID` not set in `.env`), so live screenshots require local OAuth sign-in. | Acceptable |
| **Admin (`/admin`, `/admin/products`, `/admin/orders`, `/admin/categories`)** | Tested via PHPUnit feature suite (`Phase4AdminTest`, `AdminOrdersAndBuyerLifecycleFeatureTest`) | Charcoal sidebar uses Bootstrap `offcanvas-lg` (fixed sidebar `>=992px`, slide-in offcanvas `<992px`); `#admin-toast` uses Bootstrap Toast; tables use `table table-hover align-middle` inside `.table-responsive`; `#product-form-modal` (`modal-lg modal-dialog-scrollable`) renders server validation via `is-invalid` + `invalid-feedback`; `#payment-details-modal` is a read-only Bootstrap modal. Auth-gated via Google OAuth + `ADMIN_EMAILS`. | Acceptable |
| **404 (`/item/does-not-exist-slug`) & 403 (`forbidden.php`)** | 375 / 768 / 1440 | Sharp-bordered centered cards with identical copy and CTAs. | Acceptable |

---

## Accessibility & Contrast Adjustments
- **WCAG AA gray text:** `#8E8E93` on `#F4F4F6` (~2.96:1) and `#FFFFFF` (~3.25:1) fell below WCAG AA (4.5:1) for small/body text. Kept `--pt-gray: #8E8E93` for borders and muted surfaces, and introduced `--pt-gray-text: #59595E` for `.text-gray-pt` (contrast ratio **6.37:1** on `#F4F4F6` and **7.00:1** on `#FFFFFF`).
- **Focus & ARIA:** Focus rings use `--bs-focus-ring-color: rgba(137, 207, 240, 0.5)` with `2px` outline on `.btn-pt:focus-visible`; icon-only buttons carry explicit `aria-label` attributes; Bootstrap modals, offcanvas drawers, dropdowns, alerts, and toasts use standard Bootstrap ARIA attributes.

---

## Final JS-Toggled Class Inventory
All `classList.*` calls across `app/Views/` now exclusively toggle Bootstrap 5.3 or `pocketthrift.css` classes:
- **Bootstrap 5.3:** `d-none`, `d-block`, `is-invalid`, `was-validated`, `bg-white`, `opacity-50`, `border`, `border-2`, `fw-bold`, `fw-semibold`, `active`
- **`pocketthrift.css`:** `bg-accent`, `border-charcoal`, `border-charcoal-soft`, `text-charcoal`, `text-gray-pt`, `is-active`
