<?php
$authUser   = session()->get('user');
$cartItems  = session()->get('cart') ?? [];
$cartCount  = is_array($cartItems) ? count($cartItems) : 0;
$activeNav  = $activeNav ?? '';
$searchTerm = $searchTerm ?? '';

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
<div class="bg-charcoal text-pure-white text-mono-sm font-mono py-2 px-4 border-b border-charcoal flex justify-between items-center tracking-wider uppercase">
  <div class="flex items-center gap-3">
    <span class="inline-block w-2 h-2 bg-accent rounded-full animate-ping"></span>
    <span data-design-text-token="label-sm" class="text-label-sm">Drop Kurasi 04: &quot;Neo-Subculture&quot; Sudah Rilis</span>
    <span class="text-pure-white/50 hidden md:inline">|</span>
    <span class="text-accent hidden md:inline font-bold">1 Item = 1 Stok · Siapa Cepat Dia Dapat</span>
  </div>
  <div class="flex items-center gap-4 text-pure-white/70">
    <span class="hover:text-pure-white transition-colors">Dikirim dari Jakarta &amp; Bandung</span>
    <span class="text-pure-white font-bold">IDR (Rp)</span>
  </div>
</div>

<!-- MAIN APP HEADER (DEPOP STRUCTURE + ACUBI STYLING) -->
<header class="sticky top-0 z-50 bg-pure-white border-b border-charcoal/20 transition-all">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between h-20 gap-4">

      <!-- BRAND LOGO -->
      <a href="<?= site_url('/') ?>" class="flex flex-col flex-shrink-0 group">
        <span class="font-display font-normal text-2xl sm:text-3xl tracking-wider text-charcoal uppercase leading-none group-hover:text-accent transition-colors">
          POCKET<span class="text-accent group-hover:text-charcoal transition-colors">THRIFT</span>
        </span>
        <span class="font-mono text-mono-sm uppercase tracking-widest text-charcoal/70 mt-0.5">
          Arsip Preloved Terkurasi
        </span>
      </a>

      <!-- DEPOP-STYLE SEARCHBAR -->
      <div class="flex-1 max-w-xl mx-4">
        <form data-component-id="searchbar-standard" data-component-type="searchbar" data-component-variant="standard" role="search" action="<?= site_url('catalog') ?>" method="GET" class="relative flex items-center w-full">
          <span class="material-symbols-outlined absolute left-3.5 text-charcoal/70 text-body-lg pointer-events-none">search</span>
          <input id="global-search-input" type="search" name="q" value="<?= esc($searchTerm) ?>" aria-label="Cari koleksi preloved terkurasi" placeholder="Cari gaya, item, atau SKU (mis. 'bolero y2k', 'kaos oversize')..." class="w-full bg-light-surface text-charcoal placeholder-charcoal/60 text-body-sm pl-10 pr-20 py-2.5 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white focus:ring-1 focus:ring-charcoal outline-none focus-visible:ring-2 focus-visible:ring-charcoal rounded-none transition-all">
          <div class="absolute right-2 flex items-center gap-1">
            <span class="hidden lg:inline-block font-mono text-mono-sm text-charcoal/70 bg-pure-white px-1.5 py-0.5 border border-charcoal/20">⌘K</span>
            <button type="submit" aria-label="Kirim pencarian" class="bg-charcoal text-pure-white hover:bg-accent hover:text-charcoal px-2.5 py-1 font-headline text-label-sm uppercase tracking-wider transition-colors">
              Cari
            </button>
          </div>
        </form>
      </div>

      <!-- RIGHT GLOBAL ACTIONS -->
      <div class="flex items-center gap-4 sm:gap-6">
        <nav class="hidden md:flex items-center gap-6">
          <a href="<?= site_url('/') ?>" class="font-headline font-bold text-label-md uppercase tracking-wider py-1 <?= $activeNav === 'home' ? 'text-charcoal border-b-2 border-charcoal' : 'text-charcoal/80 hover:text-charcoal transition-colors' ?>">
            Beranda
          </a>
          <a href="<?= site_url('catalog') ?>" class="font-headline font-bold text-label-md uppercase tracking-wider py-1 <?= $activeNav === 'catalog' ? 'text-charcoal border-b-2 border-charcoal' : 'text-charcoal/80 hover:text-charcoal transition-colors' ?>">
            Semua Katalog
          </a>
          <?php if ($authUser): ?>
            <a href="<?= site_url('orders') ?>" class="font-headline font-bold text-label-md uppercase tracking-wider py-1 <?= $activeNav === 'orders' ? 'text-charcoal border-b-2 border-charcoal' : 'text-charcoal/80 hover:text-charcoal transition-colors' ?>">
              Pesanan Saya
            </a>
          <?php endif; ?>
        </nav>

        <div class="h-5 w-0 border-l border-charcoal/30 hidden md:block"></div>

        <?php if ($authUser): ?>
          <!-- LOGGED-IN USER CHIP + LOGOUT -->
          <div class="flex items-center gap-2">
            <div class="flex items-center gap-2 bg-light-surface border border-charcoal/30 px-2.5 py-1">
              <?php if (! empty($authUser['avatar_url'])): ?>
                <img src="<?= esc($authUser['avatar_url']) ?>" alt="<?= esc($authUser['name'] ?? 'Pengguna') ?>" class="w-5 h-5 rounded-full object-cover border border-charcoal/30">
              <?php else: ?>
                <span class="w-2 h-2 rounded-full bg-accent"></span>
              <?php endif; ?>
              <span class="font-mono text-mono-sm text-charcoal font-semibold hidden sm:inline max-w-[140px] truncate">
                <?= esc($authUser['name'] ?? $authUser['email'] ?? 'Member') ?>
              </span>
            </div>
            <form action="<?= site_url('logout') ?>" method="POST" class="inline">
              <?= csrf_field() ?>
              <button type="submit" class="font-mono text-label-sm uppercase tracking-wider text-charcoal/70 hover:text-charcoal border border-charcoal/30 hover:border-charcoal px-2.5 py-1.5 transition-colors">
                Keluar
              </button>
            </form>
          </div>
        <?php else: ?>
          <!-- LOGIN WITH GOOGLE -->
          <a href="<?= site_url('auth/google') ?>" class="flex items-center gap-2 bg-pure-white hover:bg-light-surface text-charcoal border border-charcoal/40 px-3 py-1.5 text-label-sm font-semibold tracking-wide transition-colors">
            <svg class="w-4 h-4" viewBox="0 0 24 24" aria-hidden="true">
              <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"></path>
              <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"></path>
              <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"></path>
              <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"></path>
            </svg>
            <span class="hidden sm:inline">Masuk dengan Google</span>
          </a>
        <?php endif; ?>

        <!-- CART ICON WITH NUMERIC BADGE -->
        <a href="<?= site_url('cart') ?>" aria-label="Tas Belanja (<?= $cartCount ?> item)" class="relative p-2 text-charcoal hover:bg-light-surface border border-transparent hover:border-charcoal/30 transition-colors flex items-center justify-center">
          <span class="material-symbols-outlined text-headline-md">shopping_bag</span>
          <span id="header-cart-badge" data-component-id="badge-numeric" data-component-type="badge" data-component-variant="numeric" role="status" class="absolute -top-1 -right-1 bg-accent text-charcoal font-mono text-label-sm font-bold w-4 h-4 rounded-full border border-charcoal flex items-center justify-center">
            <span data-design-text-token="label-sm" class="text-label-sm"><?= $cartCount ?></span>
          </span>
        </a>
      </div>
    </div>

    <!-- DEPOP-STYLE SUB-NAVIGATION: CATEGORY SHORTCUTS -->
    <nav id="header-subnav" aria-label="Catalog category shortcuts" class="flex items-center gap-6 overflow-x-auto custom-scrollbar py-2.5 border-t border-charcoal/15 text-body-sm font-headline uppercase tracking-wider">
      <?php foreach ($subNavItems as $navItem): ?>
        <?php $isSubActive = ($activeSubNav === $navItem['key']); ?>
        <a href="<?= esc($navItem['url']) ?>"
           data-subnav="<?= esc($navItem['key']) ?>"
           <?= $isSubActive ? 'aria-current="page"' : '' ?>
           class="<?= $isSubActive ? 'font-bold text-[#141414] hover:text-accent' : 'font-semibold text-[#141414]/75 hover:text-[#141414]' ?> whitespace-nowrap transition-colors flex items-center gap-1.5">
          <?php if ($isSubActive): ?>
            <span data-subnav-dot class="w-1.5 h-1.5 bg-[#89CFF0] rounded-full flex-shrink-0"></span>
          <?php endif; ?>
          <?php if (! empty($navItem['icon'])): ?>
            <span class="material-symbols-outlined text-body-sm"><?= esc($navItem['icon']) ?></span>
          <?php endif; ?>
          <span><?= esc($navItem['label']) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>
  </div>
</header>
<script>
  (function () {
    const subNav = document.getElementById('header-subnav');
    if (!subNav) return;

    function createBlueDot() {
      const dot = document.createElement('span');
      dot.setAttribute('data-subnav-dot', '');
      dot.className = 'w-1.5 h-1.5 bg-[#89CFF0] rounded-full flex-shrink-0';
      return dot;
    }

    window.setPocketSubNav = function (activeKey) {
      subNav.querySelectorAll('a[data-subnav]').forEach(function (link) {
        const key = link.getAttribute('data-subnav') || '';
        const isActive = activeKey !== '' && key === activeKey;
        const existingDot = link.querySelector('[data-subnav-dot]');

        if (isActive) {
          link.classList.add('font-bold', 'text-[#141414]', 'hover:text-accent');
          link.classList.remove('font-semibold', 'text-[#141414]/75', 'hover:text-[#141414]');
          link.setAttribute('aria-current', 'page');
          if (!existingDot) {
            link.insertBefore(createBlueDot(), link.firstChild);
          }
        } else {
          link.classList.remove('font-bold', 'text-[#141414]', 'hover:text-accent');
          link.classList.add('font-semibold', 'text-[#141414]/75', 'hover:text-[#141414]');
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
