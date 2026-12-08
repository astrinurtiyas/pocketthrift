<?php
use App\Models\ItemModel;

$categoryOptions = [
    'all'              => 'Semua Kategori',
    'outerwear'        => 'Jaket & Shacket',
    'pants'            => 'Celana & Kargo',
    'tops'             => 'Atasan & Bolero',
    'skirts'           => 'Rok Parasut',
    'boots'            => 'Sepatu & Boots',
    'bags'             => 'Tas & Aksesori',
    'women'            => 'Koleksi: Wanita',
    'men'              => 'Koleksi: Pria',
    'kids'             => 'Koleksi: Anak',
    'accessories-bags' => 'Koleksi: Tas & Aksesori',
    'adopted'          => 'Arsip Terjual',
];

$styleOptions = [
    'all'                          => 'Semua Gaya',
    ItemModel::STYLE_GIRLY         => 'Girly Coquette',
    ItemModel::STYLE_Y2K           => 'Y2K Cyber',
    ItemModel::STYLE_OVERSIZE      => 'Oversize',
    ItemModel::STYLE_SPORTY_CASUAL => 'Sporty Casual',
];

$priceOptions = [
    'all'      => 'Semua Harga',
    'under100' => 'Di Bawah Rp100rb (Hemat)',
    '100-200'  => 'Rp100rb - Rp200rb',
    '200-350'  => 'Rp200rb - Rp350rb',
    'over350'  => 'Di Atas Rp350rb (Langka)',
];

$sizeOptions = [
    'all'      => 'Semua Ukuran',
    'XS'       => 'XS',
    'S'        => 'S',
    'M'        => 'M',
    'L'        => 'L',
    'XL'       => 'XL',
    'One Size' => 'Satu Ukuran',
];

$conditionOptions = [
    'all'                         => 'Semua Kondisi',
    ItemModel::CONDITION_PRISTINE => 'Mulus 9.5 / 10',
    ItemModel::CONDITION_GREAT    => 'Sangat Baik 9 / 10',
    ItemModel::CONDITION_RAW      => 'Distressed / Raw',
];

$activeCatLabel   = $categoryOptions[$filters['category']] ?? 'Semua Kategori';
$activeStyleLabel = $styleOptions[$filters['style']] ?? 'Semua Gaya';
$activePriceLabel = $priceOptions[$filters['price']] ?? 'Semua Harga';
$activeSizeLabel  = $sizeOptions[$filters['size']] ?? 'Semua Ukuran';
$activeCondLabel  = $conditionOptions[$filters['condition']] ?? 'Semua Kondisi';
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<!-- 1. TITLE BANNER -->
<section class="bg-pure-white border-b border-charcoal/20 py-8 px-4 sm:px-6 lg:px-8">
  <div class="max-w-7xl mx-auto flex flex-col md:flex-row md:items-end justify-between gap-4">
    <div>
      <div class="flex items-center gap-2 mb-2 font-mono text-mono-sm text-charcoal/70 uppercase">
        <a href="<?= site_url('/') ?>" class="hover:text-charcoal transition-colors">Beranda</a>
        <span>/</span>
        <span class="text-charcoal font-bold">Katalog</span>
        <span>/</span>
        <span class="text-accent bg-charcoal px-2 py-0.5 text-label-sm font-bold">Drop 04 Subculture</span>
      </div>
      <h1 class="font-headline font-extrabold text-display-md-mobile sm:text-display-md text-charcoal uppercase tracking-tight">
        Katalog Koleksi Preloved
      </h1>
      <p class="font-body text-body-md text-charcoal/80 mt-1 max-w-2xl">
        Temukan seluruh koleksi preloved 1-of-1 pilihan mulai dari gaya Korean Acubi, Y2K cyber, celana kargo taktikal, hingga streetwear vintage. Hanya 1 stok per item — siapa cepat dia dapat.
      </p>
    </div>

    <!-- Live Item Count & Stock Rule -->
    <div class="flex flex-col sm:items-end gap-1 font-mono text-mono-sm">
      <div class="bg-charcoal text-pure-white px-3 py-1.5 flex items-center gap-2 border border-charcoal">
        <span class="w-2 h-2 bg-accent rounded-full animate-ping"></span>
        <span class="font-bold text-accent" id="visible-item-count"><?= esc((string) $totalCount) ?></span>
        <span class="uppercase tracking-wider">Item Ditemukan</span>
      </div>
      <span class="text-charcoal/70 text-mono-sm uppercase">100% Lolos Kurasi · 1 Item = 1 Stok</span>
    </div>
  </div>
</section>

<!-- 2. QUICK STYLE CHIPS -->
<section class="bg-light-surface border-b border-charcoal/20 py-3 px-4 sm:px-6 lg:px-8">
  <div class="max-w-7xl mx-auto flex items-center gap-2 overflow-x-auto custom-scrollbar">
    <span class="font-mono text-label-sm font-bold text-charcoal uppercase tracking-wider flex-shrink-0 mr-1">
      Gaya Cepat:
    </span>
    <?php foreach ($styleOptions as $styleKey => $styleName): ?>
      <?php $isActiveStyle = ($filters['style'] === $styleKey); ?>
      <button type="button"
              data-quick-style="<?= esc($styleKey) ?>"
              class="quick-style-btn font-headline font-bold text-label-sm uppercase tracking-wider px-3.5 py-1.5 border rounded-full whitespace-nowrap transition-all <?= $isActiveStyle ? 'active bg-accent text-charcoal border-charcoal' : 'bg-pure-white hover:bg-light-gray text-charcoal border-charcoal/30' ?>">
        <?= esc($styleName) ?>
      </button>
    <?php endforeach; ?>
  </div>
</section>

<!-- 3. STICKY FILTER BAR -->
<section class="bg-pure-white border-b border-charcoal/20 py-3.5 px-4 sm:px-6 lg:px-8 sticky top-20 z-30 shadow-sm">
  <div class="max-w-7xl mx-auto space-y-3 text-body-sm">

    <!-- ROW 1: SEARCH & PRIMARY FILTERS (12-COL SYMMETRIC GRID ON DESKTOP) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">

      <!-- Catalog Search Input (debounced 300ms) -->
      <div class="relative sm:col-span-2 lg:col-span-4 w-full min-w-0">
        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-charcoal/60 text-body-lg pointer-events-none">search</span>
        <input type="search"
               id="catalog-search-input"
               value="<?= esc($filters['q']) ?>"
               aria-label="Filter katalog berdasarkan kata kunci atau SKU"
               placeholder="Cari nama item, SKU..."
               class="h-10 w-full bg-light-surface text-charcoal text-body-sm pl-9 pr-3 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white focus-visible:ring-2 focus-visible:ring-charcoal outline-none rounded-none transition-colors">
      </div>

      <!-- Category (Garment Type / Department) Filter -->
      <div class="filter-dropdown w-full min-w-0 lg:col-span-2">
        <button type="button"
                aria-expanded="false"
                aria-controls="category-menu"
                data-dropdown-toggle="category-menu"
                class="h-10 w-full bg-light-surface hover:bg-light-gray text-charcoal border border-charcoal/30 px-3 font-headline font-bold text-label-sm uppercase tracking-wider flex items-center justify-between gap-1.5 transition-colors focus-visible:ring-2 focus-visible:ring-charcoal min-w-0">
          <span class="truncate min-w-0 text-left">Kategori: <strong id="selected-category-label" class="text-charcoal"><?= esc($activeCatLabel) ?></strong></span>
          <span class="material-symbols-outlined text-body-sm flex-shrink-0">expand_more</span>
        </button>
        <div id="category-menu" role="region" aria-label="Category filter options" class="filter-menu bg-pure-white border border-charcoal p-3 w-full sm:w-64 max-w-[calc(100vw-2rem)] shadow-lg space-y-1 max-h-72 overflow-y-auto custom-scrollbar">
          <?php foreach ($categoryOptions as $key => $label): ?>
            <label class="flex items-center gap-2 p-1.5 hover:bg-light-surface cursor-pointer text-body-sm">
              <input type="radio" name="filter-category" value="<?= esc($key) ?>" data-label="<?= esc($label) ?>" <?= $filters['category'] === $key ? 'checked' : '' ?> class="border-charcoal text-charcoal focus:ring-accent w-4 h-4 flex-shrink-0">
              <span class="truncate"><?= esc($label) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Style Filter -->
      <div class="filter-dropdown w-full min-w-0 lg:col-span-2">
        <button type="button"
                aria-expanded="false"
                aria-controls="style-menu"
                data-dropdown-toggle="style-menu"
                class="h-10 w-full bg-light-surface hover:bg-light-gray text-charcoal border border-charcoal/30 px-3 font-headline font-bold text-label-sm uppercase tracking-wider flex items-center justify-between gap-1.5 transition-colors focus-visible:ring-2 focus-visible:ring-charcoal min-w-0">
          <span class="truncate min-w-0 text-left">Gaya: <strong id="selected-style-label" class="text-charcoal"><?= esc($activeStyleLabel) ?></strong></span>
          <span class="material-symbols-outlined text-body-sm flex-shrink-0">expand_more</span>
        </button>
        <div id="style-menu" role="region" aria-label="Style filter options" class="filter-menu bg-pure-white border border-charcoal p-3 w-full sm:w-52 max-w-[calc(100vw-2rem)] shadow-lg space-y-1">
          <?php foreach ($styleOptions as $key => $label): ?>
            <label class="flex items-center gap-2 p-1.5 hover:bg-light-surface cursor-pointer text-body-sm">
              <input type="radio" name="filter-style" value="<?= esc($key) ?>" data-label="<?= esc($label) ?>" <?= $filters['style'] === $key ? 'checked' : '' ?> class="border-charcoal text-charcoal focus:ring-accent w-4 h-4 flex-shrink-0">
              <span class="truncate"><?= esc($label) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Price Range Filter -->
      <div class="filter-dropdown w-full min-w-0 lg:col-span-2">
        <button type="button"
                aria-expanded="false"
                aria-controls="price-menu"
                data-dropdown-toggle="price-menu"
                class="h-10 w-full bg-light-surface hover:bg-light-gray text-charcoal border border-charcoal/30 px-3 font-headline font-bold text-label-sm uppercase tracking-wider flex items-center justify-between gap-1.5 transition-colors focus-visible:ring-2 focus-visible:ring-charcoal min-w-0">
          <span class="truncate min-w-0 text-left">Harga: <strong id="selected-price-label" class="text-charcoal"><?= esc($activePriceLabel) ?></strong></span>
          <span class="material-symbols-outlined text-body-sm flex-shrink-0">expand_more</span>
        </button>
        <div id="price-menu" role="region" aria-label="Price range filter options" class="filter-menu bg-pure-white border border-charcoal p-3 w-full sm:w-60 max-w-[calc(100vw-2rem)] shadow-lg space-y-1">
          <?php foreach ($priceOptions as $key => $label): ?>
            <label class="flex items-center gap-2 p-1.5 hover:bg-light-surface cursor-pointer text-body-sm">
              <input type="radio" name="filter-price" value="<?= esc($key) ?>" data-label="<?= esc($label) ?>" <?= $filters['price'] === $key ? 'checked' : '' ?> class="border-charcoal text-charcoal focus:ring-accent w-4 h-4 flex-shrink-0">
              <span class="truncate <?= $key === 'under100' ? 'font-bold text-charcoal' : '' ?>"><?= esc($label) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Size Filter -->
      <div class="filter-dropdown w-full min-w-0 lg:col-span-2">
        <button type="button"
                aria-expanded="false"
                aria-controls="size-menu"
                data-dropdown-toggle="size-menu"
                class="h-10 w-full bg-light-surface hover:bg-light-gray text-charcoal border border-charcoal/30 px-3 font-headline font-bold text-label-sm uppercase tracking-wider flex items-center justify-between gap-1.5 transition-colors focus-visible:ring-2 focus-visible:ring-charcoal min-w-0">
          <span class="truncate min-w-0 text-left">Ukuran: <strong id="selected-size-label" class="text-charcoal"><?= esc($activeSizeLabel) ?></strong></span>
          <span class="material-symbols-outlined text-body-sm flex-shrink-0">expand_more</span>
        </button>
        <div id="size-menu" role="region" aria-label="Size filter options" class="filter-menu lg:!left-auto lg:!right-0 bg-pure-white border border-charcoal p-3 w-full sm:w-48 max-w-[calc(100vw-2rem)] shadow-lg space-y-1 font-mono text-body-sm">
          <?php foreach ($sizeOptions as $key => $label): ?>
            <label class="flex items-center gap-2 p-1.5 hover:bg-light-surface cursor-pointer">
              <input type="radio" name="filter-size" value="<?= esc($key) ?>" data-label="<?= esc($label) ?>" <?= $filters['size'] === $key ? 'checked' : '' ?> class="border-charcoal text-charcoal focus:ring-accent w-4 h-4 flex-shrink-0">
              <span class="truncate"><?= esc($label) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

    </div>

    <!-- ROW 2: SECONDARY FILTERS, ACTIONS & SORT -->
    <div class="flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center justify-between gap-3 pt-3 border-t border-neutral-200/70">

      <!-- Left Group: Condition, Available Only, Reset Filters -->
      <div class="flex flex-wrap items-center gap-2.5 sm:gap-3 min-w-0">

        <!-- Condition Filter -->
        <div class="filter-dropdown w-full sm:w-auto min-w-0">
          <button type="button"
                  aria-expanded="false"
                  aria-controls="condition-menu"
                  data-dropdown-toggle="condition-menu"
                  class="h-10 w-full sm:w-56 bg-light-surface hover:bg-light-gray text-charcoal border border-charcoal/30 px-3 font-headline font-bold text-label-sm uppercase tracking-wider flex items-center justify-between gap-1.5 transition-colors focus-visible:ring-2 focus-visible:ring-charcoal min-w-0">
            <span class="truncate min-w-0 text-left">Kondisi: <strong id="selected-cond-label" class="text-charcoal"><?= esc($activeCondLabel) ?></strong></span>
            <span class="material-symbols-outlined text-body-sm flex-shrink-0">expand_more</span>
          </button>
          <div id="condition-menu" role="region" aria-label="Condition filter options" class="filter-menu bg-pure-white border border-charcoal p-3 w-full sm:w-60 max-w-[calc(100vw-2rem)] shadow-lg space-y-1">
            <?php foreach ($conditionOptions as $key => $label): ?>
              <label class="flex items-center gap-2 p-1.5 hover:bg-light-surface cursor-pointer text-body-sm">
                <input type="radio" name="filter-condition" value="<?= esc($key) ?>" data-label="<?= esc($label) ?>" <?= $filters['condition'] === $key ? 'checked' : '' ?> class="border-charcoal text-charcoal focus:ring-accent w-4 h-4 flex-shrink-0">
                <span class="truncate"><?= esc($label) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Available Only Instant Toggle -->
        <label class="h-10 w-full sm:w-auto inline-flex items-center gap-2.5 bg-light-surface border border-charcoal/30 px-3.5 cursor-pointer hover:border-charcoal transition-colors">
          <input id="toggle-available-only" type="checkbox" <?= $filters['available'] === '1' ? 'checked' : '' ?> class="rounded-none border-charcoal text-charcoal focus:ring-accent focus:ring-offset-0 w-4 h-4 flex-shrink-0">
          <span class="font-headline font-bold text-label-sm uppercase tracking-wider text-charcoal select-none whitespace-nowrap">
            Tersedia Saja
          </span>
        </label>

        <!-- Reset Button -->
        <button type="button" id="btn-reset-filters" class="h-10 inline-flex items-center px-2 font-mono text-label-sm uppercase tracking-wider text-charcoal/70 hover:text-charcoal underline whitespace-nowrap transition-colors">
          Reset Filter
        </button>

      </div>

      <!-- Right Group: Sort Selection -->
      <div class="flex items-center justify-between sm:justify-end gap-2.5 font-mono text-mono-sm w-full sm:w-auto sm:ml-auto min-w-0">
        <label for="catalog-sort" class="text-charcoal/70 uppercase text-label-sm font-semibold whitespace-nowrap flex-shrink-0">Urutkan:</label>
        <select id="catalog-sort" class="h-10 w-full sm:w-56 bg-light-surface text-charcoal text-body-sm border border-charcoal/40 pl-3 pr-8 font-mono focus:border-charcoal outline-none rounded-none cursor-pointer truncate">
          <option value="featured" <?= $filters['sort'] === 'featured' ? 'selected' : '' ?>>Terbaru (Koleksi Baru)</option>
          <option value="price-asc" <?= $filters['sort'] === 'price-asc' ? 'selected' : '' ?>>Harga: Terendah ke Tertinggi</option>
          <option value="price-desc" <?= $filters['sort'] === 'price-desc' ? 'selected' : '' ?>>Harga: Tertinggi ke Terendah</option>
          <option value="status-available" <?= $filters['sort'] === 'status-available' ? 'selected' : '' ?>>Tersedia Lebih Dulu</option>
        </select>
      </div>

    </div>

  </div>
</section>

<!-- 4. MAIN PRODUCT GRID -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full">

  <!-- Active Filter Tags Strip -->
  <div id="active-tag-strip" class="mb-6 flex flex-wrap items-center gap-2 font-mono text-mono-sm">
    <span class="text-charcoal/70 uppercase text-label-sm">Filter Aktif:</span>
    <span id="active-summary-badge" class="bg-charcoal text-pure-white px-2.5 py-0.5 font-headline font-bold text-label-sm uppercase">
      Semua Koleksi
    </span>
    <div id="active-filter-pills" class="flex flex-wrap items-center gap-1.5"></div>
    <span id="instant-feedback-note" class="text-charcoal/70 text-label-sm">
      · Filter instan tanpa muat ulang halaman
    </span>
  </div>

  <!-- Skeleton Loader (Hidden unless fetching) -->
  <div id="catalog-skeleton" class="hidden grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 mb-6" aria-hidden="true">
    <?php for ($s = 0; $s < 4; $s++): ?>
      <div class="bg-pure-white border border-charcoal/15 flex flex-col animate-pulse">
        <div class="w-full aspect-[3/4] bg-light-surface border-b border-charcoal/10"></div>
        <div class="p-4 space-y-3">
          <div class="h-3 bg-light-surface w-2/3"></div>
          <div class="h-4 bg-light-surface w-5/6"></div>
          <div class="h-4 bg-light-surface w-1/2"></div>
        </div>
      </div>
    <?php endfor; ?>
  </div>

  <!-- Product Grid Container -->
  <div id="product-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 <?= empty($items) ? 'hidden' : '' ?>">
    <?= view('partials/catalog_grid', ['items' => $items]) ?>
  </div>

  <!-- AJAX Error Retry State -->
  <div id="catalog-error-state" role="alert" class="hidden py-10 text-center bg-pure-white border-2 border-charcoal p-6 my-6">
    <span class="material-symbols-outlined text-3xl text-charcoal mb-2">wifi_off</span>
    <h3 class="font-headline font-extrabold text-headline-sm uppercase text-charcoal tracking-wide mb-1">
      Gagal Memuat Katalog
    </h3>
    <p class="font-body text-body-sm text-charcoal/75 max-w-md mx-auto mb-4">
      Koneksi terputus saat memperbarui katalog. Silakan coba muat ulang di bawah ini.
    </p>
    <button type="button" id="btn-retry-catalog" class="bg-charcoal text-pure-white hover:bg-accent hover:text-charcoal px-6 py-2.5 font-headline font-bold text-label-sm uppercase tracking-wider transition-colors">
      Coba Muat Ulang
    </button>
  </div>

  <!-- Empty State for Filters -->
  <div id="no-results-state" class="<?= empty($items) ? '' : 'hidden' ?> py-16 text-center bg-pure-white border border-charcoal/20 p-8 my-6">
    <span class="material-symbols-outlined text-4xl text-charcoal/40 mb-2">filter_alt_off</span>
    <h3 class="font-headline font-extrabold text-headline-sm uppercase text-charcoal tracking-wide mb-1">
      Belum Ada Koleksi yang Cocok
    </h3>
    <p class="font-body text-body-sm text-charcoal/70 max-w-md mx-auto mb-4">
      Coba sesuaikan pilihan filter, ubah rentang harga, atau matikan opsi &#34;Tersedia Saja&#34; untuk melihat arsip item yang sudah terjual.
    </p>
    <button type="button" id="btn-empty-reset" class="bg-charcoal text-pure-white hover:bg-accent hover:text-charcoal px-6 py-2.5 font-headline font-bold text-label-sm uppercase tracking-wider transition-colors">
      Reset Semua Filter
    </button>
  </div>

  <!-- Load More Pagination -->
  <div id="load-more-wrap" class="mt-10 text-center <?= $hasMore ? '' : 'hidden' ?>">
    <button type="button" id="btn-load-more" class="inline-flex items-center gap-2 bg-pure-white hover:bg-charcoal text-charcoal hover:text-pure-white border-2 border-charcoal px-8 py-3 font-headline font-extrabold uppercase text-label-md tracking-wider transition-colors">
      <span>Muat koleksi lainnya</span>
      <span class="material-symbols-outlined text-body-sm">expand_more</span>
    </button>
  </div>

  <!-- REAL-TIME STOCK PROTOCOL NOTICE -->
  <div class="mt-12 bg-light-surface border border-charcoal/20 p-6 flex flex-col md:flex-row md:items-center justify-between gap-4 font-mono text-mono-sm">
    <div class="flex items-center gap-3">
      <span class="w-2.5 h-2.5 bg-accent rounded-full animate-ping"></span>
      <span class="text-charcoal font-bold uppercase">Status Stok Katalog:</span>
      <span class="text-charcoal/70">1 Item = 1 Stok · Sinkronisasi real-time · Siapa Cepat Dia Dapat</span>
    </div>
    <div class="flex items-center gap-4 text-label-sm text-charcoal/80">
      <span>Tersedia: <strong class="text-charcoal font-bold"><?= esc((string) ($statusCounts['available'] ?? 0)) ?></strong></span>
      <span>·</span>
      <span>Dibooking: <strong class="text-charcoal font-bold"><?= esc((string) ($statusCounts['booked'] ?? 0)) ?></strong></span>
      <span>·</span>
      <span>Terjual: <strong class="text-charcoal font-bold"><?= esc((string) ($statusCounts['sold'] ?? 0)) ?></strong></span>
    </div>
  </div>

</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
  (function () {
    const gridEndpoint = <?= json_encode(site_url('catalog/grid')) ?>;
    const catalogBaseUrl = <?= json_encode(site_url('catalog')) ?>;

    const state = {
      category: <?= json_encode($filters['category']) ?>,
      style: <?= json_encode($filters['style']) ?>,
      price: <?= json_encode($filters['price']) ?>,
      size: <?= json_encode($filters['size']) ?>,
      condition: <?= json_encode($filters['condition']) ?>,
      available: <?= json_encode($filters['available']) ?>,
      sort: <?= json_encode($filters['sort']) ?>,
      q: <?= json_encode($filters['q']) ?>,
      page: <?= (int) $filters['page'] ?>
    };

    const gridEl = document.getElementById('product-grid');
    const skeletonEl = document.getElementById('catalog-skeleton');
    const errorEl = document.getElementById('catalog-error-state');
    const retryBtn = document.getElementById('btn-retry-catalog');
    const emptyEl = document.getElementById('no-results-state');
    const countEl = document.getElementById('visible-item-count');
    const summaryEl = document.getElementById('active-summary-badge');
    const pillsEl = document.getElementById('active-filter-pills');
    const loadMoreWrap = document.getElementById('load-more-wrap');
    const loadMoreBtn = document.getElementById('btn-load-more');
    const searchInput = document.getElementById('catalog-search-input');
    const globalSearchInput = document.getElementById('global-search-input');
    const availableToggle = document.getElementById('toggle-available-only');
    const sortSelect = document.getElementById('catalog-sort');

    let abortController = null;
    let searchTimer = null;
    let lastAppendMode = false;
    let explicitFreshMode = (function () {
      const sp = new URLSearchParams(window.location.search);
      const s = (sp.get('sort') || '').toLowerCase();
      const d = (sp.get('drop') || sp.get('filter') || '').toLowerCase();
      return d === 'fresh' || s === 'newest' || s === 'latest' || s === 'fresh' || s === 'featured';
    })();

    function closeAllDropdowns() {
      document.querySelectorAll('.filter-dropdown').forEach(function (dd) {
        dd.classList.remove('active');
        const btn = dd.querySelector('[data-dropdown-toggle]');
        if (btn) btn.setAttribute('aria-expanded', 'false');
      });
    }

    document.querySelectorAll('[data-dropdown-toggle]').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.stopPropagation();
        const dd = btn.closest('.filter-dropdown');
        const isOpen = dd.classList.contains('active');
        closeAllDropdowns();
        if (!isOpen) {
          dd.classList.add('active');
          btn.setAttribute('aria-expanded', 'true');
        }
      });
    });

    document.addEventListener('click', function (e) {
      if (!e.target.closest('.filter-dropdown')) {
        closeAllDropdowns();
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        closeAllDropdowns();
      }
    });

    function buildQueryString(includePage) {
      const params = new URLSearchParams();
      if (state.category && state.category !== 'all') params.set('category', state.category);
      if (state.style && state.style !== 'all') params.set('style', state.style);
      if (state.price && state.price !== 'all') params.set('price', state.price);
      if (state.size && state.size !== 'all') params.set('size', state.size);
      if (state.condition && state.condition !== 'all') params.set('condition', state.condition);
      if (state.available === '1') params.set('available', '1');
      if (state.sort && state.sort !== 'featured') {
        params.set('sort', state.sort);
      } else if (!includePage && explicitFreshMode) {
        params.set('sort', 'newest');
      }
      if (state.q && state.q.trim() !== '') params.set('q', state.q.trim());
      if (includePage && state.page > 1) params.set('page', String(state.page));
      return params.toString();
    }

    function syncSummaryAndTags() {
      const parts = ['Semua Koleksi'];
      const pills = [];

      if (state.available === '1') {
        parts.push('Tersedia Saja');
        pills.push('Tersedia Saja');
      }
      if (state.category !== 'all') {
        const label = document.getElementById('selected-category-label').textContent;
        parts.push(label);
        pills.push('Kategori: ' + label);
      }
      if (state.style !== 'all') {
        const label = document.getElementById('selected-style-label').textContent;
        parts.push(label);
        pills.push('Gaya: ' + label);
      }
      if (state.price !== 'all') {
        const label = document.getElementById('selected-price-label').textContent;
        parts.push(label);
        pills.push('Harga: ' + label);
      }
      if (state.size !== 'all') {
        parts.push('Ukuran ' + state.size);
        pills.push('Ukuran: ' + state.size);
      }
      if (state.condition !== 'all') {
        const label = document.getElementById('selected-cond-label').textContent;
        parts.push(label);
        pills.push('Kondisi: ' + label);
      }
      if (state.q.trim() !== '') {
        pills.push('Cari: "' + state.q.trim() + '"');
      }

      summaryEl.textContent = parts.join(' · ');
      pillsEl.innerHTML = '';
      pills.forEach(function (text) {
        const span = document.createElement('span');
        span.className = 'bg-accent/30 text-charcoal border border-charcoal/40 px-2 py-0.5 text-label-sm font-bold uppercase';
        span.textContent = text;
        pillsEl.appendChild(span);
      });
    }

    function syncQuickStyleButtons() {
      document.querySelectorAll('.quick-style-btn').forEach(function (btn) {
        const isCurrent = btn.getAttribute('data-quick-style') === state.style;
        btn.classList.toggle('active', isCurrent);
        btn.classList.toggle('bg-accent', isCurrent);
        btn.classList.toggle('border-charcoal', isCurrent);
        btn.classList.toggle('bg-pure-white', !isCurrent);
        btn.classList.toggle('border-charcoal/30', !isCurrent);
      });
    }

    async function fetchCatalog(append) {
      if (abortController) {
        abortController.abort();
      }
      abortController = new AbortController();

      const qs = buildQueryString(true);
      const url = gridEndpoint + (qs ? '?' + qs : '');
      const browserQs = buildQueryString(false);
      history.replaceState(null, '', catalogBaseUrl + (browserQs ? '?' + browserQs : ''));

      syncSummaryAndTags();
      if (window.syncPocketSubNavFromCatalog) {
        window.syncPocketSubNavFromCatalog(state, explicitFreshMode);
      }

      lastAppendMode = Boolean(append);
      if (errorEl) errorEl.classList.add('hidden');

      if (!append) {
        skeletonEl.classList.remove('hidden');
        gridEl.classList.add('opacity-50');
      } else if (loadMoreBtn) {
        loadMoreBtn.disabled = true;
      }

      try {
        const res = await fetch(url, {
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
          signal: abortController.signal
        });
        if (!res.ok) throw new Error('Failed to load catalog');
        const data = await res.json();

        if (append) {
          gridEl.insertAdjacentHTML('beforeend', data.html || '');
        } else {
          gridEl.innerHTML = data.html || '';
        }

        countEl.textContent = String(data.count ?? 0);

        if ((data.count ?? 0) === 0) {
          gridEl.classList.add('hidden');
          emptyEl.classList.remove('hidden');
        } else {
          gridEl.classList.remove('hidden');
          emptyEl.classList.add('hidden');
        }

        if (data.hasMore) {
          loadMoreWrap.classList.remove('hidden');
        } else {
          loadMoreWrap.classList.add('hidden');
        }

        if (window.syncWishlistButtons) {
          window.syncWishlistButtons(gridEl);
        }
      } catch (err) {
        if (err.name !== 'AbortError') {
          if (errorEl) errorEl.classList.remove('hidden');
          window.showPocketToast && window.showPocketToast('Gagal memperbarui katalog. Coba lagi.');
        }
      } finally {
        skeletonEl.classList.add('hidden');
        gridEl.classList.remove('opacity-50');
        if (loadMoreBtn) loadMoreBtn.disabled = false;
      }
    }

    function bindRadioGroup(radioName, stateKey, labelElId, onAfter) {
      document.querySelectorAll('input[name="' + radioName + '"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
          explicitFreshMode = false;
          state[stateKey] = radio.value;
          state.page = 1;
          const labelEl = document.getElementById(labelElId);
          if (labelEl) labelEl.textContent = radio.getAttribute('data-label') || radio.value;
          closeAllDropdowns();
          if (onAfter) onAfter();
          fetchCatalog(false);
        });
      });
    }

    bindRadioGroup('filter-category', 'category', 'selected-category-label');
    bindRadioGroup('filter-style', 'style', 'selected-style-label', syncQuickStyleButtons);
    bindRadioGroup('filter-price', 'price', 'selected-price-label');
    bindRadioGroup('filter-size', 'size', 'selected-size-label');
    bindRadioGroup('filter-condition', 'condition', 'selected-cond-label');

    document.querySelectorAll('.quick-style-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        explicitFreshMode = false;
        const styleVal = btn.getAttribute('data-quick-style') || 'all';
        state.style = styleVal;
        state.page = 1;
        syncQuickStyleButtons();
        const radio = document.querySelector('input[name="filter-style"][value="' + styleVal + '"]');
        if (radio) {
          radio.checked = true;
          document.getElementById('selected-style-label').textContent = radio.getAttribute('data-label') || styleVal;
        }
        fetchCatalog(false);
      });
    });

    if (availableToggle) {
      availableToggle.addEventListener('change', function () {
        state.available = availableToggle.checked ? '1' : '0';
        state.page = 1;
        fetchCatalog(false);
      });
    }

    if (sortSelect) {
      sortSelect.addEventListener('change', function () {
        state.sort = sortSelect.value;
        explicitFreshMode = (sortSelect.value === 'featured');
        state.page = 1;
        fetchCatalog(false);
      });
    }

    function onSearchChange(val) {
      if (searchTimer) clearTimeout(searchTimer);
      searchTimer = setTimeout(function () {
        state.q = val;
        state.page = 1;
        if (searchInput && searchInput.value !== val) searchInput.value = val;
        if (globalSearchInput && globalSearchInput.value !== val) globalSearchInput.value = val;
        fetchCatalog(false);
      }, 300);
    }

    if (searchInput) {
      searchInput.addEventListener('input', function () {
        onSearchChange(searchInput.value);
      });
    }

    if (globalSearchInput) {
      const headerForm = globalSearchInput.closest('form');
      if (headerForm) {
        headerForm.addEventListener('submit', function (e) {
          e.preventDefault();
          onSearchChange(globalSearchInput.value);
        });
      }
      globalSearchInput.addEventListener('input', function () {
        onSearchChange(globalSearchInput.value);
      });
    }

    function resetStateValuesOnly() {
      explicitFreshMode = false;
      state.category = 'all';
      state.style = 'all';
      state.price = 'all';
      state.size = 'all';
      state.condition = 'all';
      state.available = '0';
      state.sort = 'featured';
      state.q = '';
      state.page = 1;

      if (searchInput) searchInput.value = '';
      if (globalSearchInput) globalSearchInput.value = '';
      if (availableToggle) availableToggle.checked = false;
      if (sortSelect) sortSelect.value = 'featured';

      document.getElementById('selected-category-label').textContent = 'Semua Kategori';
      document.getElementById('selected-style-label').textContent = 'Semua Gaya';
      document.getElementById('selected-price-label').textContent = 'Semua Harga';
      document.getElementById('selected-size-label').textContent = 'Semua Ukuran';
      document.getElementById('selected-cond-label').textContent = 'Semua Kondisi';

      ['filter-category', 'filter-style', 'filter-price', 'filter-size', 'filter-condition'].forEach(function (name) {
        const def = document.querySelector('input[name="' + name + '"][value="all"]');
        if (def) def.checked = true;
      });

      syncQuickStyleButtons();
    }

    function resetAllFilters() {
      resetStateValuesOnly();
      fetchCatalog(false);
    }

    // Intercept header sub-navigation clicks for instant AJAX filtering / dropdown opening on /catalog
    document.addEventListener('pocket:subnav-click', function (e) {
      const key = (e.detail && e.detail.key) ? e.detail.key : '';
      if (!key) return;

      if (key === 'all-vault') {
        e.preventDefault();
        resetAllFilters();
      } else if (key === 'women' || key === 'men' || key === 'kids' || key === 'adopted') {
        e.preventDefault();
        resetStateValuesOnly();
        state.category = key;
        const radio = document.querySelector('input[name="filter-category"][value="' + key + '"]');
        if (radio) {
          radio.checked = true;
          document.getElementById('selected-category-label').textContent = radio.getAttribute('data-label') || key;
        }
        fetchCatalog(false);
      } else if (key === 'fresh') {
        e.preventDefault();
        resetStateValuesOnly();
        explicitFreshMode = true;
        state.sort = 'featured';
        fetchCatalog(false);
      } else if (key === 'style' || key === 'price') {
        e.preventDefault();
        const menuId = key === 'style' ? 'style-menu' : 'price-menu';
        const toggleBtn = document.querySelector('[data-dropdown-toggle="' + menuId + '"]');
        if (toggleBtn) {
          closeAllDropdowns();
          const dd = toggleBtn.closest('.filter-dropdown');
          if (dd) {
            dd.classList.add('active');
            toggleBtn.setAttribute('aria-expanded', 'true');
            dd.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
          }
        }
      }
    });

    const resetBtn = document.getElementById('btn-reset-filters');
    const emptyResetBtn = document.getElementById('btn-empty-reset');
    if (resetBtn) resetBtn.addEventListener('click', resetAllFilters);
    if (emptyResetBtn) emptyResetBtn.addEventListener('click', resetAllFilters);

    if (loadMoreBtn) {
      loadMoreBtn.addEventListener('click', function () {
        state.page += 1;
        fetchCatalog(true);
      });
    }

    if (retryBtn) {
      retryBtn.addEventListener('click', function () {
        fetchCatalog(lastAppendMode);
      });
    }

    syncSummaryAndTags();
  })();
</script>
<?= $this->endSection() ?>
