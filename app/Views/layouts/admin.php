<?php
$adminSession   = session()->get('admin') ?? [];
$activeAdminNav = $activeAdminNav ?? 'overview';
$stats          = $stats ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex,nofollow">
  <meta name="csrf-token" content="<?= csrf_hash() ?>">
  <meta name="csrf-header" content="<?= csrf_header() ?>">
  <title><?= esc($title ?? 'Admin Console — PocketThrift') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Anton&amp;family=Sora:wght@400;500;600;700&amp;family=Space+Mono:ital,wght@0,400;0,700;1,400&amp;display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <link href="<?= base_url('assets/css/pocketthrift.css') ?>" rel="stylesheet">
</head>
<body class="bg-surface text-charcoal min-vh-100 d-flex flex-column flex-lg-row overflow-x-hidden">

  <!-- LEFT SIDEBAR NAVIGATION (Offcanvas below lg, fixed sidebar lg+) -->
  <aside id="admin-sidebar-offcanvas"
         tabindex="-1"
         aria-labelledby="admin-sidebar-label"
         class="offcanvas-lg offcanvas-start pt-admin-sidebar d-flex flex-column d-print-none">

    <!-- ADMIN LOGO HEADER -->
    <div class="px-4 d-flex align-items-center justify-content-between border-bottom border-white border-opacity-10" style="height: 80px;">
      <div>
        <a href="<?= site_url('admin') ?>" id="admin-sidebar-label" class="d-flex align-items-center text-decoration-none">
          <span class="font-display fw-bold fs-5 text-white text-uppercase lh-1">
            POCKET
          </span>
          <span class="font-display fw-bold fs-5 bg-accent text-charcoal px-1 ms-1 text-uppercase lh-1">
            VAULT
          </span>
        </a>
        <div class="d-flex align-items-center gap-2 mt-1">
          <span class="text-mono-sm text-uppercase text-white text-opacity-75">
            Admin Console
          </span>
          <span class="pt-ping-dot"></span>
        </div>
      </div>
      <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#admin-sidebar-offcanvas" aria-label="Close navigation"></button>
    </div>

    <!-- NAVIGATION LINKS -->
    <nav class="flex-grow-1 px-3 py-4 d-flex flex-column gap-1 overflow-y-auto" aria-label="Admin navigation">

      <a id="nav-btn-overview"
         href="<?= site_url('admin') ?>"
         class="admin-nav-item pt-admin-nav-link text-label-md text-uppercase fw-bold <?= $activeAdminNav === 'overview' ? 'is-active' : '' ?>">
        <div class="d-flex align-items-center gap-3">
          <span class="material-symbols-outlined text-body-lg">dashboard</span>
          <span>Overview</span>
        </div>
        <span class="text-mono-sm bg-accent text-charcoal px-1 fw-bold">LIVE</span>
      </a>

      <a id="nav-btn-reports"
         href="<?= site_url('admin/reports') ?>"
         class="admin-nav-item pt-admin-nav-link text-label-md text-uppercase fw-bold <?= $activeAdminNav === 'reports' ? 'is-active' : '' ?>">
        <div class="d-flex align-items-center gap-3">
          <span class="material-symbols-outlined text-body-lg">bar_chart</span>
          <span>Laporan</span>
        </div>
      </a>

      <a id="nav-btn-products"
         href="<?= site_url('admin/products') ?>"
         class="admin-nav-item pt-admin-nav-link text-label-md text-uppercase fw-bold <?= $activeAdminNav === 'products' ? 'is-active' : '' ?>">
        <div class="d-flex align-items-center gap-3">
          <span class="material-symbols-outlined text-body-lg">app_registration</span>
          <span>Products (1-of-1)</span>
        </div>
        <span class="text-mono-sm text-white text-opacity-75"><?= esc((string) ($stats['totalProducts'] ?? 0)) ?> pcs</span>
      </a>

      <a id="nav-btn-orders"
         href="<?= site_url('admin/orders') ?>"
         class="admin-nav-item pt-admin-nav-link text-label-md text-uppercase fw-bold <?= $activeAdminNav === 'orders' ? 'is-active' : '' ?>">
        <div class="d-flex align-items-center gap-3">
          <span class="material-symbols-outlined text-body-lg">local_shipping</span>
          <span>Orders</span>
        </div>
        <span class="text-mono-sm bg-white text-charcoal px-1 fw-bold"><?= esc((string) ($stats['actionOrdersTotal'] ?? 0)) ?> Act</span>
      </a>

      <a id="nav-btn-categories"
         href="<?= site_url('admin/categories') ?>"
         class="admin-nav-item pt-admin-nav-link text-label-md text-uppercase fw-bold <?= $activeAdminNav === 'categories' ? 'is-active' : '' ?>">
        <div class="d-flex align-items-center gap-3">
          <span class="material-symbols-outlined text-body-lg">category</span>
          <span>Categories</span>
        </div>
        <span class="text-mono-sm text-white text-opacity-75"><?= esc((string) ($stats['totalCategories'] ?? 0)) ?></span>
      </a>

      <a id="nav-btn-account"
         href="<?= site_url('admin/account') ?>"
         class="admin-nav-item pt-admin-nav-link text-label-md text-uppercase fw-bold <?= $activeAdminNav === 'account' ? 'is-active' : '' ?>">
        <div class="d-flex align-items-center gap-3">
          <span class="material-symbols-outlined text-body-lg">manage_accounts</span>
          <span>Account</span>
        </div>
      </a>

      <div class="pt-4 pb-2">
        <div class="border-top border-white border-opacity-10 mx-2"></div>
      </div>

      <div class="px-3 py-1 text-mono-sm text-uppercase text-white text-opacity-50">
        Storefront Shortcuts
      </div>

      <a href="<?= site_url('catalog') ?>" target="_blank" rel="noopener noreferrer" class="d-flex align-items-center gap-3 px-3 py-2 text-label-sm text-uppercase fw-semibold text-white text-opacity-75 text-decoration-none">
        <span class="material-symbols-outlined text-body-lg">open_in_new</span>
        <span>View Live Catalog</span>
      </a>

      <a href="<?= site_url('/') ?>" target="_blank" rel="noopener noreferrer" class="d-flex align-items-center gap-3 px-3 py-2 text-label-sm text-uppercase fw-semibold text-white text-opacity-75 text-decoration-none">
        <span class="material-symbols-outlined text-body-lg">storefront</span>
        <span>View Live Home</span>
      </a>
    </nav>

    <!-- ADMIN FOOTER ACCOUNT -->
    <div class="p-3 border-top border-white border-opacity-10 bg-white bg-opacity-10 d-flex align-items-center justify-content-between gap-2">
      <a href="<?= site_url('admin/account') ?>" class="d-flex align-items-center gap-2 overflow-hidden text-decoration-none">
        <div class="rounded-circle bg-accent text-charcoal fw-bold d-flex align-items-center justify-content-center text-label-sm flex-shrink-0" style="width: 32px; height: 32px;">
          <?= esc(strtoupper(substr((string) ($adminSession['name'] ?? 'AD'), 0, 2))) ?>
        </div>
        <div class="overflow-hidden">
          <div class="fw-bold text-label-sm text-white text-uppercase text-truncate">
            <?= esc($adminSession['name'] ?? 'Admin') ?>
          </div>
          <div class="text-mono-sm text-white text-opacity-50 text-truncate">
            @<?= esc($adminSession['username'] ?? '-') ?>
          </div>
        </div>
      </a>
      <form action="<?= site_url('admin/logout') ?>" method="POST">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-sm text-white text-opacity-75 font-mono-pt text-label-sm text-uppercase px-2 py-1 border border-white border-opacity-25 rounded-0" title="Logout admin">
          Logout
        </button>
      </form>
    </div>
  </aside>

  <!-- MAIN ADMIN WORKSPACE AREA -->
  <div class="flex-grow-1 d-flex flex-column overflow-x-hidden">

    <!-- TOP ADMIN TOOLBAR -->
    <header class="pt-sticky-header bg-white border-bottom border-charcoal-soft px-3 px-lg-4 d-flex align-items-center justify-content-between gap-3 d-print-none" style="height: 76px;">
      <div class="d-flex align-items-center gap-3 overflow-hidden">
        <button type="button"
                id="btn-admin-sidebar-toggle"
                class="btn btn-pt btn-pt-icon border-charcoal-soft d-lg-none flex-shrink-0"
                data-bs-toggle="offcanvas"
                data-bs-target="#admin-sidebar-offcanvas"
                aria-controls="admin-sidebar-offcanvas"
                aria-label="Open admin menu">
          <span class="material-symbols-outlined text-headline-sm">menu</span>
        </button>
        <div class="text-mono-sm text-uppercase text-charcoal text-truncate">
          Terminal: <strong class="text-charcoal fw-bold">Jakarta Fulfillment Center</strong>
        </div>
        <span class="text-charcoal fw-bold d-none d-md-inline">/</span>
        <div class="d-none d-md-flex align-items-center gap-2 text-mono-sm text-charcoal text-nowrap">
          <span class="bg-charcoal rounded-circle d-inline-block" style="width: 8px; height: 8px;"></span>
          <span>1-of-1 Lock Synchronization: Active</span>
        </div>
      </div>

      <div class="d-flex align-items-center gap-2 flex-shrink-0">
        <a href="<?= site_url('admin/products?open=create') ?>" class="btn btn-pt btn-pt-primary d-inline-flex align-items-center gap-1 text-label-sm text-decoration-none">
          <span class="material-symbols-outlined text-body-lg">add</span>
          <span class="d-none d-sm-inline">Add 1-of-1 Piece</span>
        </a>

        <div class="d-none d-sm-block bg-surface border border-charcoal-soft px-3 py-2 text-mono-sm text-charcoal">
          <?= esc(date('H:i')) ?> WIB
        </div>
      </div>
    </header>

    <?= $this->include('partials/flash') ?>

    <main class="container-fluid p-3 p-lg-4 d-flex flex-column gap-4 flex-grow-1">
      <?= $this->renderSection('content') ?>
    </main>
  </div>

  <!-- ADMIN BOOTSTRAP TOAST CONTAINER -->
  <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1080;">
    <div id="admin-toast"
         class="toast rounded-0 bg-charcoal text-accent border border-2 border-accent"
         role="status"
         aria-live="polite"
         aria-atomic="true"
         data-bs-delay="2500">
      <div id="admin-toast-body" class="toast-body font-mono-pt text-mono-sm text-uppercase fw-bold py-2 px-3"></div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
  <script>
    (function () {
      window.showAdminToast = function (msg) {
        const el = document.getElementById('admin-toast');
        if (!el) return;
        const body = document.getElementById('admin-toast-body') || el;
        body.textContent = msg;
        if (window.bootstrap && window.bootstrap.Toast) {
          window.bootstrap.Toast.getOrCreateInstance(el, { delay: 2500 }).show();
        }
      };

      window.getAdminCsrfToken = function () {
        const m = document.querySelector('meta[name="csrf-token"]');
        return m ? m.getAttribute('content') || '' : '';
      };

      window.getAdminCsrfHeader = function () {
        const m = document.querySelector('meta[name="csrf-header"]');
        return m ? m.getAttribute('content') || 'X-CSRF-TOKEN' : 'X-CSRF-TOKEN';
      };

      window.syncAdminCsrf = function (nextToken) {
        if (!nextToken) return;
        const m = document.querySelector('meta[name="csrf-token"]');
        if (m) m.setAttribute('content', nextToken);
        const tokenName = <?= json_encode(csrf_token()) ?>;
        document.querySelectorAll('input[name="' + tokenName + '"]').forEach(function (inp) {
          inp.value = nextToken;
        });
      };
    })();
  </script>
  <?= $this->renderSection('scripts') ?>
</body>
</html>
