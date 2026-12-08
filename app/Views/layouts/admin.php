<?php
$authUser       = session()->get('user') ?? [];
$activeAdminNav = $activeAdminNav ?? 'overview';
$stats          = $stats ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= csrf_hash() ?>">
  <meta name="csrf-header" content="<?= csrf_header() ?>">
  <title><?= esc($title ?? 'Admin Console — PocketThrift') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&amp;family=Sora:wght@400;500;600;700&amp;family=Space+Mono:ital,wght@0,400;0,700;1,400&amp;display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= base_url('assets/css/pocketthrift.css') ?>" rel="stylesheet">
</head>
<body class="bg-surface text-charcoal min-vh-100 d-flex flex-column flex-md-row">

  <!-- LEFT SIDEBAR NAVIGATION -->
  <aside class="pt-admin-sidebar d-flex flex-column">

    <!-- ADMIN LOGO HEADER -->
    <div class="px-4 d-flex flex-column justify-content-center border-bottom border-white border-opacity-10" style="height: 80px;">
      <a href="<?= site_url('admin') ?>" class="d-flex align-items-center text-decoration-none">
        <span class="font-display fw-bold fs-5 text-white text-uppercase lh-1">
          POCKET
        </span>
        <span class="font-display fw-bold fs-5 bg-accent text-charcoal px-1 ms-1 text-uppercase lh-1">
          VAULT
        </span>
      </a>
      <div class="d-flex align-items-center justify-content-between mt-1">
        <span class="text-mono-sm text-uppercase text-white text-opacity-75">
          Admin Console
        </span>
        <span class="pt-ping-dot"></span>
      </div>
    </div>

    <!-- NAVIGATION LINKS -->
    <nav class="flex-grow-1 px-3 py-4 d-flex flex-column gap-1" aria-label="Admin navigation">

      <a href="<?= site_url('admin') ?>"
         class="admin-nav-item pt-admin-nav-link text-label-md text-uppercase fw-bold <?= $activeAdminNav === 'overview' ? 'is-active' : '' ?>">
        <div class="d-flex align-items-center gap-3">
          <span class="material-symbols-outlined text-body-lg">dashboard</span>
          <span>Overview</span>
        </div>
        <span class="text-mono-sm bg-accent text-charcoal px-1 fw-bold">LIVE</span>
      </a>

      <a href="<?= site_url('admin/products') ?>"
         class="admin-nav-item pt-admin-nav-link text-label-md text-uppercase fw-bold <?= $activeAdminNav === 'products' ? 'is-active' : '' ?>">
        <div class="d-flex align-items-center gap-3">
          <span class="material-symbols-outlined text-body-lg">app_registration</span>
          <span>Products (1-of-1)</span>
        </div>
        <span class="text-mono-sm text-white text-opacity-75"><?= esc((string) ($stats['totalProducts'] ?? 0)) ?> pcs</span>
      </a>

      <a href="<?= site_url('admin/orders') ?>"
         class="admin-nav-item pt-admin-nav-link text-label-md text-uppercase fw-bold <?= $activeAdminNav === 'orders' ? 'is-active' : '' ?>">
        <div class="d-flex align-items-center gap-3">
          <span class="material-symbols-outlined text-body-lg">local_shipping</span>
          <span>Orders</span>
        </div>
        <span class="text-mono-sm bg-white text-charcoal px-1 fw-bold"><?= esc((string) ($stats['actionOrdersTotal'] ?? 0)) ?> Act</span>
      </a>

      <a href="<?= site_url('admin/categories') ?>"
         class="admin-nav-item pt-admin-nav-link text-label-md text-uppercase fw-bold <?= $activeAdminNav === 'categories' ? 'is-active' : '' ?>">
        <div class="d-flex align-items-center gap-3">
          <span class="material-symbols-outlined text-body-lg">category</span>
          <span>Categories</span>
        </div>
        <span class="text-mono-sm text-white text-opacity-75"><?= esc((string) ($stats['totalCategories'] ?? 0)) ?></span>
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
      <div class="d-flex align-items-center gap-2 min-w-0">
        <div class="rounded-circle bg-accent text-charcoal fw-bold d-flex align-items-center justify-content-center text-label-sm flex-shrink-0" style="width: 32px; height: 32px;">
          HQ
        </div>
        <div class="min-w-0">
          <div class="fw-bold text-label-sm text-white text-uppercase text-truncate">
            <?= esc($authUser['name'] ?? 'Vault Master') ?>
          </div>
          <div class="text-mono-sm text-white text-opacity-50 text-truncate">
            <?= esc($authUser['email'] ?? 'admin@pocketthrift.id') ?>
          </div>
        </div>
      </div>
      <form action="<?= site_url('logout') ?>" method="POST">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-sm text-white text-opacity-75 font-mono-pt text-label-sm text-uppercase px-2 py-1 border border-white border-opacity-25 rounded-0" title="Sign out">
          Exit
        </button>
      </form>
    </div>
  </aside>

  <!-- MAIN ADMIN WORKSPACE AREA -->
  <div class="flex-grow-1 d-flex flex-column min-w-0 overflow-y-auto">

    <!-- TOP ADMIN TOOLBAR -->
    <header class="pt-sticky-header bg-white border-bottom border-charcoal-soft px-4 px-lg-5 d-flex align-items-center justify-content-between gap-3" style="height: 80px;">
      <div class="d-flex align-items-center gap-3">
        <div class="text-mono-sm text-uppercase text-charcoal">
          Terminal: <strong class="text-charcoal fw-bold">Jakarta Fulfillment Center</strong>
        </div>
        <span class="text-charcoal fw-bold d-none d-sm-inline">/</span>
        <div class="d-none d-sm-flex align-items-center gap-2 text-mono-sm text-charcoal">
          <span class="bg-charcoal rounded-circle d-inline-block" style="width: 8px; height: 8px;"></span>
          <span>1-of-1 Lock Synchronization: Active</span>
        </div>
      </div>

      <div class="d-flex align-items-center gap-2">
        <a href="<?= site_url('admin/products?open=create') ?>" class="btn btn-pt btn-pt-primary d-inline-flex align-items-center gap-2 text-label-sm">
          <span class="material-symbols-outlined text-body-lg">add</span>
          <span>Add 1-of-1 Piece</span>
        </a>

        <div class="d-none d-sm-block bg-surface border border-charcoal-soft px-3 py-2 text-mono-sm text-charcoal">
          <?= esc(date('H:i')) ?> WIB
        </div>
      </div>
    </header>

    <?= $this->include('partials/flash') ?>

    <main class="p-4 p-lg-5 flex-grow-1">
      <?= $this->renderSection('content') ?>
    </main>
  </div>

  <!-- ADMIN TOAST -->
  <div id="admin-toast" class="pt-toast"></div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    (function () {
      let timer = null;
      window.showAdminToast = function (msg) {
        const el = document.getElementById('admin-toast');
        if (!el) return;
        el.textContent = msg;
        el.classList.add('is-visible');
        if (timer) clearTimeout(timer);
        timer = setTimeout(function () {
          el.classList.remove('is-visible');
        }, 2500);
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
