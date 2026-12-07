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
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <script id="tailwind-config">/** @type {import('tailwindcss').Config} */
globalThis.tailwind = globalThis.tailwind || {};
globalThis.tailwind.config = {
  darkMode: 'class',
  theme: {
    extend: {
      colors: {
        'accent': '#89CFF0',
        'on-accent': '#141414',
        'charcoal': '#141414',
        'light-gray': '#F4F4F6',
        'medium-gray': '#8E8E93',
        'pure-white': '#FFFFFF',
        'light-primary': '#141414',
        'light-on-primary': '#FFFFFF',
        'light-secondary': '#8E8E93',
        'light-on-secondary': '#282828',
        'light-surface': '#F4F4F6',
        'light-on-surface': '#141414',
        'light-surface-variant': '#FFFFFF',
        'light-on-surface-variant': '#141414',
        'light-outline': '#8E8E93',
      },
      borderRadius: {
        'none': '0px',
        'xs': '2px',
        'sm': '4px',
        'DEFAULT': '6px',
        'md': '8px',
        'lg': '12px',
        'full': '9999px',
      },
      fontFamily: {
        'display': ['"Syne"', 'sans-serif'],
        'headline': ['"Syne"', 'sans-serif'],
        'body': ['"Sora"', 'sans-serif'],
        'label': ['"Sora"', 'sans-serif'],
        'mono': ['"Space Mono"', 'monospace'],
      },
      fontSize: {
        'display-lg': ['48px', { lineHeight: '52px', letterSpacing: '-0.5px', fontWeight: '800' }],
        'display-md': ['36px', { lineHeight: '42px', letterSpacing: '-0.25px', fontWeight: '700' }],
        'headline-lg': ['28px', { lineHeight: '34px', letterSpacing: '0.5px', fontWeight: '700' }],
        'headline-md': ['22px', { lineHeight: '28px', letterSpacing: '0.5px', fontWeight: '600' }],
        'headline-sm': ['18px', { lineHeight: '24px', letterSpacing: '0.25px', fontWeight: '600' }],
        'body-lg': ['16px', { lineHeight: '24px', letterSpacing: '0px', fontWeight: '400' }],
        'body-md': ['14px', { lineHeight: '20px', letterSpacing: '0px', fontWeight: '400' }],
        'body-sm': ['12px', { lineHeight: '16px', letterSpacing: '0px', fontWeight: '400' }],
        'label-lg': ['14px', { lineHeight: '18px', letterSpacing: '0.5px', fontWeight: '600' }],
        'label-md': ['12px', { lineHeight: '16px', letterSpacing: '0.5px', fontWeight: '600' }],
        'label-sm': ['10px', { lineHeight: '14px', letterSpacing: '1px', fontWeight: '600' }],
        'mono-md': ['14px', { lineHeight: '20px', letterSpacing: '-0.25px', fontWeight: '400' }],
        'mono-sm': ['11px', { lineHeight: '14px', letterSpacing: '0px', fontWeight: '400' }],
      },
    },
  },
};
if (typeof module !== 'undefined') module.exports = globalThis.tailwind.config;
</script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&amp;family=Sora:wght@400;500;600;700&amp;family=Space+Mono:ital,wght@0,400;0,700;1,400&amp;display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
  <style>
    .material-symbols-outlined, .material-symbols-rounded, .material-symbols-sharp, .material-icons {
      display: inline-block; width: 1em; height: 1em; line-height: 1 !important;
      box-sizing: content-box; overflow: hidden; white-space: nowrap; direction: ltr; vertical-align: middle;
    }
  </style>
</head>
<body class="bg-light-surface text-charcoal font-body min-h-screen flex flex-col md:flex-row antialiased selection:bg-accent selection:text-charcoal">

  <!-- LEFT SIDEBAR NAVIGATION -->
  <aside class="w-full md:w-64 bg-charcoal text-pure-white flex flex-col flex-shrink-0 border-b md:border-b-0 md:border-r border-charcoal md:min-h-screen">

    <!-- ADMIN LOGO HEADER -->
    <div class="h-20 px-6 flex flex-col justify-center border-b border-pure-white/10">
      <a href="<?= site_url('admin') ?>" class="flex items-center">
        <span class="font-headline font-extrabold text-headline-sm tracking-tighter text-pure-white uppercase">
          POCKET
        </span>
        <span class="font-headline font-extrabold text-headline-sm tracking-tighter bg-accent text-charcoal px-1.5 py-0.5 ml-1 uppercase">
          VAULT
        </span>
      </a>
      <div class="flex items-center justify-between mt-0.5">
        <span class="font-mono text-mono-sm uppercase tracking-widest text-pure-white/70">
          Admin Console
        </span>
        <span class="w-2 h-2 rounded-full bg-accent animate-ping"></span>
      </div>
    </div>

    <!-- NAVIGATION LINKS -->
    <nav class="flex-1 px-4 py-6 space-y-1.5 font-headline" aria-label="Admin navigation">

      <a href="<?= site_url('admin') ?>"
         class="admin-nav-item w-full flex items-center justify-between px-3.5 py-2.5 text-label-md uppercase font-bold border transition-colors <?= $activeAdminNav === 'overview' ? 'bg-pure-white/10 text-accent border-pure-white/20' : 'text-pure-white/80 hover:bg-pure-white/10 hover:text-pure-white border-transparent' ?>">
        <div class="flex items-center gap-3">
          <span class="material-symbols-outlined text-body-lg">dashboard</span>
          <span>Overview</span>
        </div>
        <span class="font-mono text-mono-sm bg-accent text-charcoal px-1.5 py-0.2 font-bold">LIVE</span>
      </a>

      <a href="<?= site_url('admin/products') ?>"
         class="admin-nav-item w-full flex items-center justify-between px-3.5 py-2.5 text-label-md uppercase font-bold border transition-colors <?= $activeAdminNav === 'products' ? 'bg-pure-white/10 text-accent border-pure-white/20' : 'text-pure-white/80 hover:bg-pure-white/10 hover:text-pure-white border-transparent' ?>">
        <div class="flex items-center gap-3">
          <span class="material-symbols-outlined text-body-lg">app_registration</span>
          <span>Products (1-of-1)</span>
        </div>
        <span class="font-mono text-mono-sm text-pure-white/75"><?= esc((string) ($stats['totalProducts'] ?? 0)) ?> pcs</span>
      </a>

      <a href="<?= site_url('admin/orders') ?>"
         class="admin-nav-item w-full flex items-center justify-between px-3.5 py-2.5 text-label-md uppercase font-bold border transition-colors <?= $activeAdminNav === 'orders' ? 'bg-pure-white/10 text-accent border-pure-white/20' : 'text-pure-white/80 hover:bg-pure-white/10 hover:text-pure-white border-transparent' ?>">
        <div class="flex items-center gap-3">
          <span class="material-symbols-outlined text-body-lg">local_shipping</span>
          <span>Orders</span>
        </div>
        <span class="font-mono text-mono-sm bg-pure-white text-charcoal px-1.5 py-0.2 font-bold"><?= esc((string) ($stats['actionOrdersTotal'] ?? 0)) ?> Act</span>
      </a>

      <a href="<?= site_url('admin/categories') ?>"
         class="admin-nav-item w-full flex items-center justify-between px-3.5 py-2.5 text-label-md uppercase font-bold border transition-colors <?= $activeAdminNav === 'categories' ? 'bg-pure-white/10 text-accent border-pure-white/20' : 'text-pure-white/80 hover:bg-pure-white/10 hover:text-pure-white border-transparent' ?>">
        <div class="flex items-center gap-3">
          <span class="material-symbols-outlined text-body-lg">category</span>
          <span>Categories</span>
        </div>
        <span class="font-mono text-mono-sm text-pure-white/75"><?= esc((string) ($stats['totalCategories'] ?? 0)) ?></span>
      </a>

      <div class="pt-6 pb-2">
        <div class="h-0 border-t border-pure-white/10 mx-2"></div>
      </div>

      <div class="px-3 py-2 font-mono text-mono-sm uppercase text-pure-white/60 tracking-wider">
        Storefront Shortcuts
      </div>

      <a href="<?= site_url('catalog') ?>" target="_blank" rel="noopener noreferrer" class="flex items-center gap-3 px-3.5 py-2 text-label-sm uppercase font-semibold text-pure-white/70 hover:text-accent transition-colors">
        <span class="material-symbols-outlined text-body-lg">open_in_new</span>
        <span>View Live Catalog</span>
      </a>

      <a href="<?= site_url('/') ?>" target="_blank" rel="noopener noreferrer" class="flex items-center gap-3 px-3.5 py-2 text-label-sm uppercase font-semibold text-pure-white/70 hover:text-accent transition-colors">
        <span class="material-symbols-outlined text-body-lg">storefront</span>
        <span>View Live Home</span>
      </a>
    </nav>

    <!-- ADMIN FOOTER ACCOUNT -->
    <div class="p-4 border-t border-pure-white/10 bg-pure-white/5 flex items-center justify-between gap-2">
      <div class="flex items-center gap-2.5 min-w-0">
        <div class="w-8 h-8 rounded-full bg-accent text-charcoal font-headline font-bold flex items-center justify-center text-label-sm flex-shrink-0">
          HQ
        </div>
        <div class="min-w-0">
          <div class="font-headline font-bold text-label-sm text-pure-white uppercase truncate">
            <?= esc($authUser['name'] ?? 'Vault Master') ?>
          </div>
          <div class="font-mono text-mono-sm text-pure-white/60 truncate">
            <?= esc($authUser['email'] ?? 'admin@pocketthrift.id') ?>
          </div>
        </div>
      </div>
      <form action="<?= site_url('logout') ?>" method="POST">
        <?= csrf_field() ?>
        <button type="submit" class="text-pure-white/70 hover:text-accent font-mono text-label-sm uppercase px-2 py-1 border border-pure-white/20" title="Sign out">
          Exit
        </button>
      </form>
    </div>
  </aside>

  <!-- MAIN ADMIN WORKSPACE AREA -->
  <div class="flex-1 flex flex-col min-w-0 overflow-y-auto">

    <!-- TOP ADMIN TOOLBAR -->
    <header class="sticky top-0 z-40 bg-pure-white border-b border-charcoal/20 h-20 px-6 lg:px-8 flex items-center justify-between gap-4">
      <div class="flex items-center gap-4">
        <div class="font-mono text-mono-sm uppercase text-charcoal/80">
          Terminal: <strong class="text-charcoal font-bold">Jakarta Fulfillment Center</strong>
        </div>
        <span class="text-charcoal font-bold hidden sm:inline">/</span>
        <div class="hidden sm:flex items-center gap-1.5 font-mono text-mono-sm text-charcoal/80">
          <span class="w-2 h-2 bg-charcoal rounded-full"></span>
          <span>1-of-1 Lock Synchronization: Active</span>
        </div>
      </div>

      <div class="flex items-center gap-3">
        <a href="<?= site_url('admin/products?open=create') ?>" class="bg-charcoal text-pure-white hover:bg-accent hover:text-charcoal font-headline font-bold text-label-sm uppercase px-4 py-2.5 border border-charcoal transition-all flex items-center gap-2">
          <span class="material-symbols-outlined text-body-lg">add</span>
          <span>Add 1-of-1 Piece</span>
        </a>

        <div class="hidden sm:block bg-light-surface border border-charcoal/30 px-3 py-2 font-mono text-mono-sm text-charcoal">
          <?= esc(date('H:i')) ?> WIB
        </div>
      </div>
    </header>

    <?= $this->include('partials/flash') ?>

    <main class="p-6 lg:p-8 space-y-8 flex-1">
      <?= $this->renderSection('content') ?>
    </main>
  </div>

  <!-- ADMIN TOAST -->
  <div id="admin-toast" class="fixed bottom-6 right-6 bg-charcoal text-accent border-2 border-accent px-4 py-2 font-mono text-mono-sm uppercase font-bold shadow-lg transform translate-y-20 opacity-0 transition-all duration-300 pointer-events-none z-50">
  </div>

  <script>
    (function () {
      let timer = null;
      window.showAdminToast = function (msg) {
        const el = document.getElementById('admin-toast');
        if (!el) return;
        el.textContent = msg;
        el.classList.remove('opacity-0', 'translate-y-20');
        if (timer) clearTimeout(timer);
        timer = setTimeout(function () {
          el.classList.add('opacity-0', 'translate-y-20');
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
