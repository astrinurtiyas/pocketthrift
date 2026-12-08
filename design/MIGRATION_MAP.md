# PocketThrift — Tailwind CSS to Bootstrap 5.3 Migration Map

Reference cheat sheet for migrating PocketThrift views (`app/Views/`) from Tailwind CSS (CDN) to **Bootstrap 5.3.3** + `public/assets/css/pocketthrift.css`.

---

## 1. Breakpoints

| Concept | Tailwind | Bootstrap 5.3 | Notes |
|---|---|---|---|
| Extra small | *(default)* `<640px` | *(default)* `<576px` | Base mobile styles |
| Small | `sm:` `>=640px` | `-sm-` `>=576px` | Slightly wider mobile / phablet |
| Medium | `md:` `>=768px` | `-md-` `>=768px` | Exact match (tablet) |
| Large | `lg:` `>=1024px` | `-lg-` `>=992px` | Small desktop |
| Extra large | `xl:` `>=1280px` | `-xl-` `>=1200px` | Desktop |
| 2XL | `2xl:` `>=1536px` | `-xxl-` `>=1400px` | Wide desktop (`1440px` target) |

---

## 2. Layout, Containers & Flexbox

| Tailwind | Bootstrap 5.3 / Custom |
|---|---|
| `max-w-7xl mx-auto px-6` | `container-xl px-4` (or `container-xxl px-4`) |
| `flex` / `inline-flex` | `d-flex` / `d-inline-flex` |
| `flex-col` / `md:flex-row` | `flex-column` / `flex-md-row` |
| `flex-wrap` | `flex-wrap` |
| `flex-1` | `flex-grow-1` (or `flex-fill`) |
| `flex-shrink-0` | `flex-shrink-0` |
| `items-center` / `items-start` / `items-end` | `align-items-center` / `align-items-start` / `align-items-end` |
| `justify-between` / `justify-center` / `justify-end` | `justify-content-between` / `justify-content-center` / `justify-content-end` |
| `min-h-screen` | `min-vh-100` |
| `w-full` / `h-full` | `w-100` / `h-100` |
| `min-w-0` | `min-w-0` (or `style="min-width: 0;"` — note: BS5 has no `min-w-0` utility by default; add `overflow-hidden` or inline style if needed for flex truncation) |
| `overflow-hidden` / `overflow-x-hidden` / `overflow-y-auto` | `overflow-hidden` / `overflow-x-hidden` / `overflow-y-auto` |

---

## 3. Grid (`grid-cols-N`)

Bootstrap 5.3 uses the 12-column `.row` + `.col-*` grid and `.row-cols-*` for uniform card grids.

| Tailwind | Bootstrap 5.3 |
|---|---|
| `grid grid-cols-2 md:grid-cols-4 gap-4` | `row row-cols-2 row-cols-md-4 g-3` (wrap each item in `<div class="col">`) |
| `grid grid-cols-1 lg:grid-cols-12 gap-6` | `row g-4` with children `col-12 col-lg-4`, `col-12 col-lg-8`, etc. |
| `grid grid-cols-1 md:grid-cols-2 gap-3` | `row row-cols-1 row-cols-md-2 g-3` |
| `lg:col-span-4` / `lg:col-span-2` | `col-lg-4` / `col-lg-2` |
| `gap-1` / `gap-2` / `gap-3` / `gap-4` / `gap-6` / `gap-8` | `gap-1` (4px) / `gap-2` (8px) / `gap-3` (16px) / `gap-4` (24px) / `gap-5` (48px) (for grid rows use `g-1`..`g-5`) |

---

## 4. Spacing

Bootstrap 5.3 spacing scale: `0 = 0`, `1 = 0.25rem (4px)`, `2 = 0.5rem (8px)`, `3 = 1rem (16px)`, `4 = 1.5rem (24px)`, `5 = 3rem (48px)`.
**Rule:** Snap Tailwind spacers (`1=4px`, `2=8px`, `3=12px`, `4=16px`, `6=24px`, `8=32px`) to the nearest Bootstrap spacer; add a tiny custom utility only when the difference exceeds `4px`.

| Tailwind | Bootstrap 5.3 / Custom |
|---|---|
| `p-1` / `p-2` / `p-4` / `p-6` | `p-1` / `p-2` / `p-3` / `p-4` |
| `px-4` / `py-2` | `px-3` / `py-2` |
| `mx-auto` | `mx-auto` |
| `ml-2` / `mr-2` | `ms-2` / `me-2` (logical start/end in BS5) |
| `pl-4` / `pr-4` | `ps-3` / `pe-3` |
| `space-y-4` / `space-y-6` | `d-flex flex-column gap-3` / `d-flex flex-column gap-4` (or `vstack gap-3`) |
| `py-16 lg:py-24` (`section-md` / `section-lg`) | `.pt-section` (`64px` vertical, `96px` on `lg+`) |

---

## 5. Visibility & Display

| Tailwind | Bootstrap 5.3 |
|---|---|
| `hidden` | `d-none` |
| `block` / `inline-block` / `inline` | `d-block` / `d-inline-block` / `d-inline` |
| `hidden sm:inline` | `d-none d-sm-inline` |
| `hidden md:flex` | `d-none d-md-flex` |
| `hidden lg:block` | `d-none d-lg-block` |
| `md:hidden` | `d-md-none` |
| `sr-only` | `visually-hidden` |

---

## 6. Typography

| Tailwind | Bootstrap 5.3 / `pocketthrift.css` |
|---|---|
| `font-display` | `.font-display` (Syne) |
| `font-body` / `font-headline` | *(inherited from `--bs-body-font-family: 'Sora'`)* |
| `font-mono` | `.font-mono-pt` (Space Mono) |
| `text-display-lg` / `text-display-md` | `.text-display-lg` / `.text-display-md` (auto-scales below `768px`) |
| `text-headline-lg` / `md` / `sm` | `.text-headline-lg` / `.text-headline-md` / `.text-headline-sm` |
| `text-body-lg` / `md` / `sm` | `.text-body-lg` / `.text-body-md` / `.text-body-sm` |
| `text-label-lg` / `md` / `sm` | `.text-label-lg` / `.text-label-md` / `.text-label-sm` |
| `text-mono-md` / `sm` | `.text-mono-md` / `.text-mono-sm` |
| `font-normal` / `font-medium` / `font-semibold` / `font-bold` | `fw-normal` / `fw-medium` / `fw-semibold` / `fw-bold` |
| `uppercase` / `lowercase` / `capitalize` | `text-uppercase` / `text-lowercase` / `text-capitalize` |
| `text-left` / `text-center` / `text-right` | `text-start` / `text-center` / `text-end` |
| `truncate` | `text-truncate` |
| `leading-none` / `leading-tight` | `lh-1` / `lh-sm` |
| `underline decoration-accent` | `.pt-underline` |

---

## 7. Colours & Surfaces

| Tailwind | Bootstrap 5.3 / `pocketthrift.css` |
|---|---|
| `bg-charcoal` | `.bg-charcoal` (`#141414`) |
| `bg-light-surface` / `bg-light-gray` | `.bg-surface` (`#F4F4F6`) |
| `bg-pure-white` | `bg-white` (`#FFFFFF`) |
| `bg-accent` | `.bg-accent` (`#89CFF0`) |
| `text-charcoal` | `.text-charcoal` |
| `text-medium-gray` | `.text-gray-pt` (`#8E8E93`) |
| `text-pure-white` | `text-white` |
| `text-accent` | `.text-accent` |
| `text-pure-white/75` / `text-pure-white/50` | `text-white text-opacity-75` / `text-white text-opacity-50` |

---

## 8. Borders & Radius

| Tailwind | Bootstrap 5.3 / `pocketthrift.css` |
|---|---|
| `border` / `border-2` | `border` / `border border-2` |
| `border-t` / `border-b` / `border-l` / `border-r` | `border-top` / `border-bottom` / `border-start` / `border-end` |
| `border-charcoal` | `.border-charcoal` |
| `border-charcoal/30` / `border-charcoal/20` | `.border-charcoal-soft` |
| `border-accent` | `.border-accent` |
| `rounded-none` | `rounded-0` |
| `rounded-sm` / `rounded` / `rounded-md` | `rounded-1` / `rounded-2` / `rounded-3` |
| `rounded-full` | `rounded-pill` (badges) or `rounded-circle` (avatars/dots) |

---

## 9. Aspect Ratios & Media

| Tailwind | Bootstrap 5.3 / Custom |
|---|---|
| `aspect-square` | `ratio ratio-1x1` |
| `aspect-[3/4]` | `ratio` with `--bs-aspect-ratio: 133.3333%;` (or helper class if repeated in M1/M2) |
| `aspect-[4/3]` | `ratio ratio-4x3` |
| `object-cover` / `object-contain` | `object-fit-cover` / `object-fit-contain` |
| `.photo-swap-card` + `.photo-front` / `.photo-back` | `.pt-photo` + `.pt-photo-hover` |

---

## 10. Hover, Focus, Group Hover & Transitions

| Tailwind | Bootstrap 5.3 / `pocketthrift.css` |
|---|---|
| `group` + `opacity-0 group-hover:opacity-100` | `.pt-group` + `.pt-group-show` |
| `hover:bg-accent hover:text-charcoal` (buttons) | `.btn .btn-pt .btn-pt-primary` / `.btn-pt-outline` / `.btn-pt-accent` / `.btn-pt-icon` |
| `focus:border-charcoal focus:ring-accent` | Automatic on `.form-control` and `.form-select` via `pocketthrift.css` |
| `transition-all duration-200` | Built into `.btn-pt`, `.pt-card`, `.pt-chip`, `.pt-photo`, `.pt-toast` using `200ms cubic-bezier(0.16, 1, 0.3, 1)` |

---

## 11. Positioning & Z-Index

| Tailwind | Bootstrap 5.3 / `pocketthrift.css` |
|---|---|
| `relative` / `absolute` / `fixed` | `position-relative` / `position-absolute` / `position-fixed` |
| `sticky top-0 z-40` | `.pt-sticky-header` (`position: sticky; top: 0; z-index: 1020;`) |
| `inset-0` | `top-0 start-0 end-0 bottom-0` |
| `top-0 right-0` | `top-0 end-0` |
| `z-10` / `z-30` / `z-50` | `z-1` / `z-2` / `z-3` (Bootstrap 5.3 z-index helpers) or Bootstrap modal/toast layers (`1055`/`1080`) |
| `pointer-events-none` | `pe-none` |

---

## 12. Inventory of JS-Toggled Tailwind Classes & Replacements

Every `classList.` call currently in `app/Views/` and its target Bootstrap 5.3 / `pocketthrift.css` replacement:

| File | Current JS-Toggled Classes | Replacement | Phase |
|---|---|---|---|
| `app/Views/layouts/main.php` | `hidden` (`#google-login-modal`, `#login-modal-item-preview`) | `d-none` | **Done in M0** |
| `app/Views/layouts/main.php` | `opacity-0`, `translate-y-20` (`#global-toast`) | `is-visible` (with `.pt-toast`) | **Done in M0** |
| `app/Views/layouts/main.php` | `bg-accent`, `border-charcoal`, `bg-pure-white/90`, `bg-pure-white` (`[data-wishlist-btn]`) | `bg-accent`, `border-charcoal`, `bg-white` | **Done in M0** |
| `app/Views/layouts/admin.php` | `opacity-0`, `translate-y-20` (`#admin-toast`) | `is-visible` (with `.pt-toast`) | **Done in M0** |
| `app/Views/partials/header.php` | `font-bold`, `text-[#141414]`, `hover:text-accent`, `font-semibold`, `text-[#141414]/75`, `hover:text-[#141414]` | `fw-bold`, `text-charcoal`, `is-active` / `fw-semibold`, `text-gray-pt` | M1 |
| `app/Views/pages/catalog.php` | `active`, `bg-accent`, `border-charcoal`, `bg-pure-white`, `border-charcoal/30` (filter chips/buttons) | `is-active` (on `.pt-chip`) or `bg-accent`, `border-charcoal`, `bg-white`, `border-charcoal-soft` | M2 |
| `app/Views/pages/catalog.php` | `hidden` (`errorEl`, `skeletonEl`, `gridEl`, `emptyEl`, `loadMoreWrap`), `opacity-50` (`gridEl`) | `d-none`, `opacity-50` *(BS5 has `.opacity-50` natively)* | M2 |
| `app/Views/pages/item_detail.php` | `active`, `border-2`, `border-charcoal`, `border`, `border-charcoal/30` (thumbnail selector) | `active`, `border-2`, `border-charcoal`, `border`, `border-charcoal-soft` | M2 |
| `app/Views/pages/item_detail.php` | `hidden` (`#zoom-modal`) | `d-none` (or Bootstrap `Modal` API) | M2 |
| `app/Views/pages/cart_checkout.php` | `hidden` (`errorAlert`, `pollingModal`) | `d-none` (or Bootstrap `Modal` API) | M3 |
| `app/Views/pages/orders.php` | `hidden` (`receiptModal`), `border-2`, `border-charcoal`, `shadow-sm`, `border`, `border-charcoal/30` (order cards) | `d-none`, `border-2`, `border-charcoal`, `border`, `border-charcoal-soft` | M3 |
| `app/Views/admin/products.php` | `hidden` (`bannerErr`, error `<p>`, `frontRequiredStar`, `modal`) | `d-none` (or Bootstrap `Modal` API) | M4 |
| `app/Views/admin/orders.php` | `hidden` (`modal`, `refundNotice`, `legacyWrap`) | `d-none` (or Bootstrap `Modal` API) | M4 |
