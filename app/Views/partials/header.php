<?php
$authUser   = session()->get('user');
$cartItems  = session()->get('cart') ?? [];
$cartCount  = is_array($cartItems) ? count($cartItems) : 0;
$activeNav  = $activeNav ?? '';
$searchTerm = $searchTerm ?? '';
$isAdmin    = is_array($authUser) && (($authUser['role'] ?? '') === 'admin');

// Determine dynamic active sub-navigation item from current route & query parameters
$req        = service('request');
$rawUriPath = trim($req->getUri()->getPath(), '/');
$cleanPath  = trim((string) preg_replace('#^index\.php/?#i', '', $rawUriPath), '/');
$rawGet     = $req->getGet() ?? [];

$isItemPage    = str_starts_with($cleanPath, 'item/');
$isCatalogPage = ! $isItemPage && (
    $cleanPath === 'catalog'
    || str_starts_with($cleanPath, 'catalog/')
    || ($activeNav === 'catalog' && $cleanPath === '')
);

$catParam   = strtolower(trim((string) ($rawGet['category'] ?? $rawGet['cat'] ?? ($filters['category'] ?? ''))));
$styleParam = strtolower(trim((string) ($rawGet['style'] ?? ($filters['style'] ?? ''))));
$priceParam = strtolower(trim((string) ($rawGet['price'] ?? ($filters['price'] ?? ''))));
$sortQuery  = strtolower(trim((string) ($rawGet['sort'] ?? '')));
$dropQuery  = strtolower(trim((string) ($rawGet['drop'] ?? $rawGet['filter'] ?? '')));
$sizeParam  = strtolower(trim((string) ($rawGet['size'] ?? ($filters['size'] ?? ''))));
$condParam  = strtolower(trim((string) ($rawGet['condition'] ?? $rawGet['cond'] ?? ($filters['condition'] ?? ''))));
$qParam     = trim((string) ($rawGet['q'] ?? $rawGet['search'] ?? ($filters['q'] ?? '')));

$activeSubNav = $activeSubNav ?? '';
if ($activeSubNav === '' && $isCatalogPage) {
    if ($catParam === 'women') {
        $activeSubNav = 'women';
    } elseif ($catParam === 'men') {
        $activeSubNav = 'men';
    } elseif ($catParam === 'kids') {
        $activeSubNav = 'kids';
    } elseif ($catParam === 'adopted') {
        $activeSubNav = 'adopted';
    } elseif ($styleParam !== '' && $styleParam !== 'all') {
        $activeSubNav = 'style';
    } elseif ($priceParam !== '' && $priceParam !== 'all') {
        $activeSubNav = 'price';
    } elseif (
        $dropQuery === 'fresh'
        || in_array($sortQuery, ['newest', 'latest', 'fresh', 'featured'], true)
    ) {
        $activeSubNav = 'fresh';
    } elseif (
        ($catParam === '' || $catParam === 'all')
        && ($styleParam === '' || $styleParam === 'all')
        && ($priceParam === '' || $priceParam === 'all')
        && ($sizeParam === '' || $sizeParam === 'all')
        && ($condParam === '' || $condParam === 'all')
        && $qParam === ''
        && $sortQuery === ''
    ) {
        $activeSubNav = 'all-vault';
    }
}

$subNavItems = [
    ['key' => 'all-vault', 'label' => 'Semua Koleksi', 'url' => site_url('catalog')],
    ['key' => 'women', 'label' => 'Wanita', 'url' => site_url('catalog?category=women')],
    ['key' => 'men', 'label' => 'Pria', 'url' => site_url('catalog?category=men')],
    ['key' => 'kids', 'label' => 'Anak', 'url' => site_url('catalog?category=kids')],
    ['key' => 'style', 'label' => 'Pilih Gaya', 'url' => site_url('/#shop-by-style')],
    ['key' => 'price', 'label' => 'Pilih Harga', 'url' => site_url('/#shop-by-price')],
    ['key' => 'fresh', 'label' => 'Koleksi Terbaru', 'url' => site_url('catalog?sort=newest')],
    ['key' => 'adopted', 'label' => 'Arsip Terjual', 'url' => site_url('catalog?category=adopted'), 'icon' => 'archive'],
];
?>
<!-- TOP TICKER BAR: 1 OF 1 URGENCY & RULES -->
<div class="bg-charcoal text-white text-mono-sm py-2 px-3 px-md-4 border-bottom border-charcoal d-flex justify-content-between align-items-center text-uppercase">
  <div class="d-flex align-items-center gap-2 gap-md-3 min-w-0">
    <span class="pt-ping-dot flex-shrink-0"></span>
    <span data-design-text-token="label-sm" class="text-label-sm text-truncate">Drop Kurasi 04: &quot;Neo-Subculture&quot; Sudah Rilis</span>
    <span class="text-white text-opacity-50 d-none d-md-inline">|</span>
    <span class="text-accent d-none d-md-inline fw-bold">1 Item = 1 Stok · Siapa Cepat Dia Dapat</span>
  </div>
  <div class="d-flex align-items-center gap-3 text-white text-opacity-75 flex-shrink-0">
    <span class="d-none d-sm-inline">Dikirim dari Jakarta &amp; Bandung</span>
    <span class="text-white fw-bold">IDR (Rp)</span>
  </div>
</div>

<!-- MAIN APP HEADER -->
<header class="sticky-top bg-white border-bottom border-charcoal-soft">
  <nav class="navbar navbar-expand-lg py-0" aria-label="Navigasi utama">
    <div class="container-xl px-3 px-sm-4">
      <div class="d-flex flex-wrap flex-lg-nowrap align-items-center justify-content-between w-100 py-2 py-lg-3 gap-2 gap-lg-4">

        <!-- BRAND LOGO -->
        <a href="<?= site_url('/') ?>" class="navbar-brand d-flex flex-column m-0 p-0 text-decoration-none flex-shrink-0">
          <span class="font-display fw-extrabold fs-4 lh-1 text-charcoal text-uppercase">
            POCKET<span class="text-accent">THRIFT</span>
          </span>
          <span class="text-mono-sm text-uppercase text-gray-pt mt-1">
            Arsip Preloved Terkurasi
          </span>
        </a>

        <!-- RIGHT GLOBAL ACTIONS (Order 2 on mobile, Order 3 on lg+) -->
        <div class="d-flex align-items-center gap-2 gap-sm-3 order-2 order-lg-3 flex-shrink-0">
          <!-- Desktop Nav Links -->
          <div class="d-none d-lg-flex align-items-center gap-4 me-2">
            <a href="<?= site_url('/') ?>" class="text-label-md text-uppercase fw-bold text-decoration-none py-1 <?= $activeNav === 'home' ? 'text-charcoal border-bottom border-2 border-charcoal' : 'text-gray-pt pt-underline' ?>">
              Beranda
            </a>
            <a href="<?= site_url('catalog') ?>" class="text-label-md text-uppercase fw-bold text-decoration-none py-1 <?= $activeNav === 'catalog' ? 'text-charcoal border-bottom border-2 border-charcoal' : 'text-gray-pt pt-underline' ?>">
              Semua Katalog
            </a>
            <?php if ($authUser): ?>
              <a href="<?= site_url('orders') ?>" class="text-label-md text-uppercase fw-bold text-decoration-none py-1 <?= $activeNav === 'orders' ? 'text-charcoal border-bottom border-2 border-charcoal' : 'text-gray-pt pt-underline' ?>">
                Pesanan Saya
              </a>
            <?php endif; ?>
          </div>

          <div class="vr d-none d-lg-block text-charcoal opacity-25" style="height: 20px;"></div>

          <?php if ($authUser): ?>
            <!-- SIGNED-IN USER DROPDOWN -->
            <div class="dropdown">
              <button type="button"
                      id="header-user-menu-btn"
                      class="btn btn-sm bg-surface border border-charcoal-soft rounded-0 d-inline-flex align-items-center gap-2 px-2 py-1 dropdown-toggle text-charcoal"
                      data-bs-toggle="dropdown"
                      aria-expanded="false">
                <?php if (! empty($authUser['avatar_url'])): ?>
                  <img src="<?= esc($authUser['avatar_url']) ?>"
                       alt="<?= esc($authUser['name'] ?? 'Pengguna') ?>"
                       referrerpolicy="no-referrer"
                       onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-block';"
                       class="rounded-circle object-fit-cover border border-charcoal-soft"
                       style="width: 22px; height: 22px;">
                  <span class="rounded-circle bg-accent" style="width: 8px; height: 8px; display: none;"></span>
                <?php else: ?>
                  <span class="d-inline-block rounded-circle bg-accent" style="width: 8px; height: 8px;"></span>
                <?php endif; ?>
                <span class="font-mono-pt text-mono-sm fw-semibold d-none d-sm-inline text-truncate" style="max-width: 120px;">
                  <?= esc($authUser['name'] ?? $authUser['email'] ?? 'Member') ?>
                </span>
              </button>
              <ul class="dropdown-menu dropdown-menu-end rounded-0 border border-charcoal bg-white py-1" aria-labelledby="header-user-menu-btn">
                <li class="px-3 py-2 border-bottom border-charcoal-soft">
                  <div class="text-label-sm text-uppercase fw-bold text-charcoal text-truncate" style="max-width: 180px;">
                    <?= esc($authUser['name'] ?? 'Member') ?>
                  </div>
                  <div class="text-mono-sm text-gray-pt text-truncate" style="max-width: 180px;">
                    <?= esc($authUser['email'] ?? '') ?>
                  </div>
                </li>
                <li>
                  <a class="dropdown-item text-label-md py-2 d-flex align-items-center gap-2" href="<?= site_url('orders') ?>">
                    <span class="material-symbols-outlined text-body-md">receipt_long</span>
                    <span>Pesanan Saya</span>
                  </a>
                </li>
                <?php if ($isAdmin): ?>
                  <li>
                    <a class="dropdown-item text-label-md py-2 d-flex align-items-center gap-2" href="<?= site_url('admin') ?>">
                      <span class="material-symbols-outlined text-body-md">admin_panel_settings</span>
                      <span>Admin Console</span>
                    </a>
                  </li>
                <?php endif; ?>
                <li><hr class="dropdown-divider my-1"></li>
                <li class="px-2 py-1">
                  <form action="<?= site_url('logout') ?>" method="POST">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-pt btn-pt-outline btn-sm w-100 text-label-sm py-1">
                      Keluar
                    </button>
                  </form>
                </li>
              </ul>
            </div>
          <?php else: ?>
            <!-- LOGIN WITH GOOGLE -->
            <a href="<?= site_url('auth/google') ?>" class="btn btn-sm bg-white border border-charcoal-soft rounded-0 d-inline-flex align-items-center gap-2 px-2 px-sm-3 py-1 text-charcoal text-label-sm fw-semibold text-decoration-none">
              <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"></path>
                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"></path>
                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"></path>
                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"></path>
              </svg>
              <span class="d-none d-sm-inline">Masuk dengan Google</span>
            </a>
          <?php endif; ?>

          <!-- CART ICON WITH LIVE NUMERIC BADGE -->
          <a href="<?= site_url('cart') ?>" aria-label="Tas Belanja (<?= $cartCount ?> item)" class="position-relative btn btn-pt btn-pt-icon border-charcoal-soft text-decoration-none">
            <span class="material-symbols-outlined text-headline-sm">shopping_bag</span>
            <span id="header-cart-badge"
                  data-component-id="badge-numeric"
                  data-component-type="badge"
                  data-component-variant="numeric"
                  role="status"
                  class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-accent text-charcoal border border-charcoal font-mono-pt px-1">
              <span data-design-text-token="label-sm" class="text-label-sm"><?= $cartCount ?></span>
            </span>
          </a>

          <!-- MOBILE OFFCANVAS TOGGLER -->
          <button class="navbar-toggler d-lg-none border border-charcoal-soft rounded-0 p-1 text-charcoal"
                  type="button"
                  data-bs-toggle="offcanvas"
                  data-bs-target="#mobile-nav-offcanvas"
                  aria-controls="mobile-nav-offcanvas"
                  aria-label="Buka menu navigasi">
            <span class="material-symbols-outlined text-headline-sm">menu</span>
          </button>
        </div>

        <!-- CENTRED SEARCHBAR (Always visible on mobile & desktop) -->
        <div class="flex-grow-1 order-3 order-lg-2 w-100" style="max-width: 560px;">
          <form data-component-id="searchbar-standard"
                data-component-type="searchbar"
                data-component-variant="standard"
                role="search"
                action="<?= site_url('catalog') ?>"
                method="GET"
                class="input-group input-group-sm">
            <span class="input-group-text bg-surface border border-end-0 border-charcoal-soft rounded-0 text-gray-pt pe-2">
              <span class="material-symbols-outlined text-body-lg">search</span>
            </span>
            <input id="global-search-input"
                   type="search"
                   name="q"
                   value="<?= esc($searchTerm) ?>"
                   aria-label="Cari koleksi preloved terkurasi"
                   placeholder="Cari gaya, item, atau SKU (mis. 'bolero y2k')..."
                   class="form-control bg-surface border-start-0 border-end-0 border-charcoal-soft rounded-0 text-body-sm py-2">
            <span class="input-group-text bg-surface border-start-0 border-end-0 border-charcoal-soft rounded-0 d-none d-xl-inline-flex px-2">
              <span class="text-mono-sm text-gray-pt bg-white border border-charcoal-soft px-1">⌘K</span>
            </span>
            <button type="submit" aria-label="Kirim pencarian" class="btn btn-pt btn-pt-primary px-3 text-label-sm">
              Cari
            </button>
          </form>
        </div>

      </div>
    </div>
  </nav>

  <!-- ROW 2: SUB-NAVIGATION CATEGORY SHORTCUTS -->
  <div class="border-top border-charcoal-soft bg-white">
    <div class="container-xl px-3 px-sm-4">
      <nav id="header-subnav" aria-label="Catalog category shortcuts" class="d-flex align-items-center gap-4 overflow-x-auto custom-scrollbar py-2 text-body-sm text-uppercase">
        <?php foreach ($subNavItems as $navItem): ?>
          <?php $isSubActive = ($activeSubNav === $navItem['key']); ?>
          <a href="<?= esc($navItem['url']) ?>"
             data-subnav="<?= esc($navItem['key']) ?>"
             <?= $isSubActive ? 'aria-current="page"' : '' ?>
             class="pt-subnav-link text-nowrap d-inline-flex align-items-center gap-2 <?= $isSubActive ? 'fw-bold text-charcoal is-active' : 'fw-semibold text-gray-pt' ?>">
            <?php if ($isSubActive): ?>
              <span data-subnav-dot class="d-inline-block rounded-circle bg-accent flex-shrink-0" style="width: 6px; height: 6px;"></span>
            <?php endif; ?>
            <?php if (! empty($navItem['icon'])): ?>
              <span class="material-symbols-outlined text-body-sm"><?= esc($navItem['icon']) ?></span>
            <?php endif; ?>
            <span><?= esc($navItem['label']) ?></span>
          </a>
        <?php endforeach; ?>
      </nav>
    </div>
  </div>
</header>

<!-- MOBILE OFFCANVAS NAVIGATION -->
<div class="offcanvas offcanvas-end bg-white border-start border-charcoal" tabindex="-1" id="mobile-nav-offcanvas" aria-labelledby="mobile-nav-offcanvas-label">
  <div class="offcanvas-header border-bottom border-charcoal-soft px-4 py-3">
    <h5 class="offcanvas-title font-display fw-bold text-uppercase m-0" id="mobile-nav-offcanvas-label">
      POCKET<span class="text-accent">THRIFT</span>
    </h5>
    <button type="button" class="btn-close rounded-0" data-bs-dismiss="offcanvas" aria-label="Tutup menu"></button>
  </div>
  <div class="offcanvas-body d-flex flex-column justify-content-between p-4">
    <div class="d-flex flex-column gap-3">
      <div class="text-mono-sm text-uppercase text-gray-pt">Menu Utama</div>
      <nav class="d-flex flex-column gap-2">
        <a href="<?= site_url('/') ?>" class="text-label-lg text-uppercase fw-bold text-decoration-none py-2 border-bottom border-charcoal-soft <?= $activeNav === 'home' ? 'text-charcoal' : 'text-gray-pt' ?>">
          Beranda
        </a>
        <a href="<?= site_url('catalog') ?>" class="text-label-lg text-uppercase fw-bold text-decoration-none py-2 border-bottom border-charcoal-soft <?= $activeNav === 'catalog' ? 'text-charcoal' : 'text-gray-pt' ?>">
          Semua Katalog
        </a>
        <a href="<?= site_url('cart') ?>" class="text-label-lg text-uppercase fw-bold text-decoration-none py-2 border-bottom border-charcoal-soft text-charcoal">
          Tas Belanja (<?= $cartCount ?>)
        </a>
        <?php if ($authUser): ?>
          <a href="<?= site_url('orders') ?>" class="text-label-lg text-uppercase fw-bold text-decoration-none py-2 border-bottom border-charcoal-soft <?= $activeNav === 'orders' ? 'text-charcoal' : 'text-gray-pt' ?>">
            Pesanan Saya
          </a>
          <?php if ($isAdmin): ?>
            <a href="<?= site_url('admin') ?>" class="text-label-lg text-uppercase fw-bold text-decoration-none py-2 border-bottom border-charcoal-soft text-charcoal">
              Admin Console
            </a>
          <?php endif; ?>
        <?php endif; ?>
      </nav>
    </div>

    <div class="pt-4 border-top border-charcoal-soft">
      <?php if ($authUser): ?>
        <div class="mb-3">
          <div class="text-label-md fw-bold text-charcoal"><?= esc($authUser['name'] ?? 'Member') ?></div>
          <div class="text-mono-sm text-gray-pt"><?= esc($authUser['email'] ?? '') ?></div>
        </div>
        <form action="<?= site_url('logout') ?>" method="POST">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-pt btn-pt-outline w-100">Keluar</button>
        </form>
      <?php else: ?>
        <a href="<?= site_url('auth/google') ?>" class="btn btn-pt btn-pt-primary w-100">
          Masuk dengan Google
        </a>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
  (function () {
    const subNav = document.getElementById('header-subnav');
    if (!subNav) return;

    function createBlueDot() {
      const dot = document.createElement('span');
      dot.setAttribute('data-subnav-dot', '');
      dot.className = 'd-inline-block rounded-circle bg-accent flex-shrink-0';
      dot.style.width = '6px';
      dot.style.height = '6px';
      return dot;
    }

    window.setPocketSubNav = function (activeKey) {
      subNav.querySelectorAll('a[data-subnav]').forEach(function (link) {
        const key = link.getAttribute('data-subnav') || '';
        const isActive = activeKey !== '' && key === activeKey;
        const existingDot = link.querySelector('[data-subnav-dot]');

        if (isActive) {
          link.classList.add('fw-bold', 'text-charcoal', 'is-active');
          link.classList.remove('fw-semibold', 'text-gray-pt');
          link.setAttribute('aria-current', 'page');
          if (!existingDot) {
            link.insertBefore(createBlueDot(), link.firstChild);
          }
        } else {
          link.classList.remove('fw-bold', 'text-charcoal', 'is-active');
          link.classList.add('fw-semibold', 'text-gray-pt');
          link.removeAttribute('aria-current');
          if (existingDot) {
            existingDot.remove();
          }
        }
      });
    };

    window.syncPocketSubNavFromCatalog = function (state, explicitFreshSort) {
      if (!state) return;
      const cat = String(state.category || 'all').toLowerCase();
      const style = String(state.style || 'all').toLowerCase();
      const price = String(state.price || 'all').toLowerCase();
      const size = String(state.size || 'all').toLowerCase();
      const cond = String(state.condition || 'all').toLowerCase();
      const q = String(state.q || '').trim();
      const sort = String(state.sort || 'featured').toLowerCase();

      let nextKey = '';
      if (cat === 'women') {
        nextKey = 'women';
      } else if (cat === 'men') {
        nextKey = 'men';
      } else if (cat === 'kids') {
        nextKey = 'kids';
      } else if (cat === 'adopted') {
        nextKey = 'adopted';
      } else if (style !== '' && style !== 'all') {
        nextKey = 'style';
      } else if (price !== '' && price !== 'all') {
        nextKey = 'price';
      } else if (explicitFreshSort && (sort === 'featured' || sort === 'newest')) {
        nextKey = 'fresh';
      } else if (
        (cat === '' || cat === 'all') &&
        (style === '' || style === 'all') &&
        (price === '' || price === 'all') &&
        (size === '' || size === 'all') &&
        (cond === '' || cond === 'all') &&
        q === '' &&
        sort === 'featured'
      ) {
        nextKey = 'all-vault';
      }

      window.setPocketSubNav(nextKey);
    };

    function syncFromHash() {
      const hash = (window.location.hash || '').toLowerCase();
      if (hash === '#shop-by-style') {
        window.setPocketSubNav('style');
      } else if (hash === '#shop-by-price') {
        window.setPocketSubNav('price');
      } else if (hash === '#fresh-drops') {
        window.setPocketSubNav('fresh');
      }
    }

    subNav.querySelectorAll('a[data-subnav]').forEach(function (link) {
      link.addEventListener('click', function (e) {
        const key = link.getAttribute('data-subnav') || '';
        window.setPocketSubNav(key);

        const customEvt = new CustomEvent('pocket:subnav-click', {
          cancelable: true,
          detail: { key: key, link: link }
        });
        if (!document.dispatchEvent(customEvt)) {
          e.preventDefault();
        }
      });
    });

    window.addEventListener('hashchange', syncFromHash);
    syncFromHash();
  })();
</script>
