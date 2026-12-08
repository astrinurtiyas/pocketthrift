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
<section class="bg-white border-bottom border-charcoal-soft py-4">
  <div class="container-xl px-3 px-sm-4">
    <div class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3">
      <div>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2 text-mono-sm text-gray-pt text-uppercase">
          <a href="<?= site_url('/') ?>" class="text-decoration-none text-gray-pt pt-underline">Beranda</a>
          <span>/</span>
          <span class="text-charcoal fw-bold">Katalog</span>
          <span>/</span>
          <span class="bg-charcoal text-accent px-2 py-1 text-label-sm fw-bold">Drop 04 Subculture</span>
        </div>
        <h1 class="text-display-md text-charcoal text-uppercase mb-1">
          Katalog Koleksi Preloved
        </h1>
        <p class="text-body-md text-gray-pt mb-0" style="max-width: 640px;">
          Temukan seluruh koleksi preloved 1-of-1 pilihan mulai dari gaya Korean Acubi, Y2K cyber, celana kargo taktikal, hingga streetwear vintage. Hanya 1 stok per item — siapa cepat dia dapat.
        </p>
      </div>

      <!-- Live Item Count & Stock Rule -->
      <div class="d-flex flex-column align-items-sm-end gap-1 text-mono-sm flex-shrink-0">
        <div class="bg-charcoal text-white px-3 py-2 d-inline-flex align-items-center gap-2 border border-charcoal">
          <span class="pt-ping-dot"></span>
          <span class="fw-bold text-accent" id="visible-item-count"><?= esc((string) $totalCount) ?></span>
          <span class="text-uppercase">Item Ditemukan</span>
        </div>
        <span class="text-gray-pt text-mono-sm text-uppercase">100% Lolos Kurasi · 1 Item = 1 Stok</span>
      </div>
    </div>
  </div>
</section>

<!-- 2. QUICK STYLE CHIPS -->
<section class="bg-surface border-bottom border-charcoal-soft py-2">
  <div class="container-xl px-3 px-sm-4">
    <div class="d-flex align-items-center gap-2 overflow-x-auto custom-scrollbar py-1">
      <span class="text-mono-sm fw-bold text-charcoal text-uppercase flex-shrink-0 me-1">
        Gaya Cepat:
      </span>
      <?php foreach ($styleOptions as $styleKey => $styleName): ?>
        <?php $isActiveStyle = ($filters['style'] === $styleKey); ?>
        <button type="button"
                data-quick-style="<?= esc($styleKey) ?>"
                class="quick-style-btn pt-chip text-nowrap <?= $isActiveStyle ? 'is-active' : '' ?>">
          <?= esc($styleName) ?>
        </button>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 3. STICKY FILTER BAR -->
<section class="pt-filter-bar bg-white border-bottom border-charcoal-soft py-3">
  <div class="container-xl px-3 px-sm-4">

    <!-- ROW 1: SEARCH & PRIMARY FILTERS -->
    <div class="row g-2 align-items-center">

      <!-- Catalog Search Input (debounced 300ms) -->
      <div class="col-12 col-lg-4">
        <div class="input-group input-group-sm">
          <span class="input-group-text bg-surface border border-end-0 border-charcoal-soft rounded-0 text-gray-pt">
            <span class="material-symbols-outlined text-body-lg">search</span>
          </span>
          <input type="search"
                 id="catalog-search-input"
                 value="<?= esc($filters['q']) ?>"
                 aria-label="Filter katalog berdasarkan kata kunci atau SKU"
                 placeholder="Cari nama item, SKU..."
                 class="form-control bg-surface border-start-0 border-charcoal-soft rounded-0 text-body-sm py-2">
        </div>
      </div>

      <!-- Category Filter Dropdown -->
      <div class="col-6 col-sm-3 col-lg-2">
        <div class="dropdown w-100">
          <button type="button"
                  id="btn-filter-category"
                  data-dropdown-toggle="category-menu"
                  data-bs-toggle="dropdown"
                  data-bs-auto-close="outside"
                  aria-expanded="false"
                  aria-controls="category-menu"
                  class="btn btn-sm bg-surface border border-charcoal-soft rounded-0 w-100 py-2 px-2 text-charcoal text-label-sm text-uppercase fw-bold d-flex align-items-center justify-content-between gap-1">
            <span class="text-truncate text-start">Kategori: <strong id="selected-category-label" class="text-charcoal"><?= esc($activeCatLabel) ?></strong></span>
            <span class="material-symbols-outlined text-body-sm flex-shrink-0">expand_more</span>
          </button>
          <div id="category-menu" role="region" aria-label="Category filter options" class="dropdown-menu rounded-0 border border-charcoal bg-white p-3 w-100 custom-scrollbar" style="min-width: 240px; max-height: 280px; overflow-y: auto;">
            <?php foreach ($categoryOptions as $key => $label): ?>
              <label class="d-flex align-items-center gap-2 py-1 px-1 text-body-sm cursor-pointer">
                <input type="radio" name="filter-category" value="<?= esc($key) ?>" data-label="<?= esc($label) ?>" <?= $filters['category'] === $key ? 'checked' : '' ?> class="form-check-input mt-0 flex-shrink-0">
                <span class="text-truncate"><?= esc($label) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- Style Filter Dropdown -->
      <div class="col-6 col-sm-3 col-lg-2">
        <div class="dropdown w-100">
          <button type="button"
                  id="btn-filter-style"
                  data-dropdown-toggle="style-menu"
                  data-bs-toggle="dropdown"
                  data-bs-auto-close="outside"
                  aria-expanded="false"
                  aria-controls="style-menu"
                  class="btn btn-sm bg-surface border border-charcoal-soft rounded-0 w-100 py-2 px-2 text-charcoal text-label-sm text-uppercase fw-bold d-flex align-items-center justify-content-between gap-1">
            <span class="text-truncate text-start">Gaya: <strong id="selected-style-label" class="text-charcoal"><?= esc($activeStyleLabel) ?></strong></span>
            <span class="material-symbols-outlined text-body-sm flex-shrink-0">expand_more</span>
          </button>
          <div id="style-menu" role="region" aria-label="Style filter options" class="dropdown-menu rounded-0 border border-charcoal bg-white p-3" style="min-width: 210px;">
            <?php foreach ($styleOptions as $key => $label): ?>
              <label class="d-flex align-items-center gap-2 py-1 px-1 text-body-sm cursor-pointer">
                <input type="radio" name="filter-style" value="<?= esc($key) ?>" data-label="<?= esc($label) ?>" <?= $filters['style'] === $key ? 'checked' : '' ?> class="form-check-input mt-0 flex-shrink-0">
                <span class="text-truncate"><?= esc($label) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- Price Filter Dropdown -->
      <div class="col-6 col-sm-3 col-lg-2">
        <div class="dropdown w-100">
          <button type="button"
                  id="btn-filter-price"
                  data-dropdown-toggle="price-menu"
                  data-bs-toggle="dropdown"
                  data-bs-auto-close="outside"
                  aria-expanded="false"
                  aria-controls="price-menu"
                  class="btn btn-sm bg-surface border border-charcoal-soft rounded-0 w-100 py-2 px-2 text-charcoal text-label-sm text-uppercase fw-bold d-flex align-items-center justify-content-between gap-1">
            <span class="text-truncate text-start">Harga: <strong id="selected-price-label" class="text-charcoal"><?= esc($activePriceLabel) ?></strong></span>
            <span class="material-symbols-outlined text-body-sm flex-shrink-0">expand_more</span>
          </button>
          <div id="price-menu" role="region" aria-label="Price range filter options" class="dropdown-menu rounded-0 border border-charcoal bg-white p-3" style="min-width: 230px;">
            <?php foreach ($priceOptions as $key => $label): ?>
              <label class="d-flex align-items-center gap-2 py-1 px-1 text-body-sm cursor-pointer">
                <input type="radio" name="filter-price" value="<?= esc($key) ?>" data-label="<?= esc($label) ?>" <?= $filters['price'] === $key ? 'checked' : '' ?> class="form-check-input mt-0 flex-shrink-0">
                <span class="text-truncate <?= $key === 'under100' ? 'fw-bold text-charcoal' : '' ?>"><?= esc($label) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- Size Filter Dropdown -->
      <div class="col-6 col-sm-3 col-lg-2">
        <div class="dropdown w-100">
          <button type="button"
                  id="btn-filter-size"
                  data-dropdown-toggle="size-menu"
                  data-bs-toggle="dropdown"
                  data-bs-auto-close="outside"
                  aria-expanded="false"
                  aria-controls="size-menu"
                  class="btn btn-sm bg-surface border border-charcoal-soft rounded-0 w-100 py-2 px-2 text-charcoal text-label-sm text-uppercase fw-bold d-flex align-items-center justify-content-between gap-1">
            <span class="text-truncate text-start">Ukuran: <strong id="selected-size-label" class="text-charcoal"><?= esc($activeSizeLabel) ?></strong></span>
            <span class="material-symbols-outlined text-body-sm flex-shrink-0">expand_more</span>
          </button>
          <div id="size-menu" role="region" aria-label="Size filter options" class="dropdown-menu dropdown-menu-lg-end rounded-0 border border-charcoal bg-white p-3 font-mono-pt text-body-sm" style="min-width: 190px;">
            <?php foreach ($sizeOptions as $key => $label): ?>
              <label class="d-flex align-items-center gap-2 py-1 px-1 cursor-pointer">
                <input type="radio" name="filter-size" value="<?= esc($key) ?>" data-label="<?= esc($label) ?>" <?= $filters['size'] === $key ? 'checked' : '' ?> class="form-check-input mt-0 flex-shrink-0">
                <span class="text-truncate"><?= esc($label) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

    </div>

    <!-- ROW 2: SECONDARY FILTERS, AVAILABLE TOGGLE, RESET & SORT -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 mt-2 border-top border-charcoal-soft">

      <!-- Left Group: Condition, Available Only Switch, Reset -->
      <div class="d-flex flex-wrap align-items-center gap-2">

        <!-- Condition Filter Dropdown -->
        <div class="dropdown">
          <button type="button"
                  id="btn-filter-condition"
                  data-dropdown-toggle="condition-menu"
                  data-bs-toggle="dropdown"
                  data-bs-auto-close="outside"
                  aria-expanded="false"
                  aria-controls="condition-menu"
                  class="btn btn-sm bg-surface border border-charcoal-soft rounded-0 py-2 px-3 text-charcoal text-label-sm text-uppercase fw-bold d-inline-flex align-items-center justify-content-between gap-2"
                  style="min-width: 200px;">
            <span class="text-truncate text-start">Kondisi: <strong id="selected-cond-label" class="text-charcoal"><?= esc($activeCondLabel) ?></strong></span>
            <span class="material-symbols-outlined text-body-sm flex-shrink-0">expand_more</span>
          </button>
          <div id="condition-menu" role="region" aria-label="Condition filter options" class="dropdown-menu rounded-0 border border-charcoal bg-white p-3" style="min-width: 220px;">
            <?php foreach ($conditionOptions as $key => $label): ?>
              <label class="d-flex align-items-center gap-2 py-1 px-1 text-body-sm cursor-pointer">
                <input type="radio" name="filter-condition" value="<?= esc($key) ?>" data-label="<?= esc($label) ?>" <?= $filters['condition'] === $key ? 'checked' : '' ?> class="form-check-input mt-0 flex-shrink-0">
                <span class="text-truncate"><?= esc($label) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Available Only Instant Switch -->
        <div class="form-check form-switch bg-surface border border-charcoal-soft px-3 py-2 m-0 d-inline-flex align-items-center gap-2">
          <input id="toggle-available-only" class="form-check-input m-0" type="checkbox" role="switch" <?= $filters['available'] === '1' ? 'checked' : '' ?>>
          <label class="form-check-label text-label-sm text-uppercase fw-bold text-charcoal user-select-none text-nowrap" for="toggle-available-only">
            Tersedia Saja
          </label>
        </div>

        <!-- Reset Button -->
        <button type="button" id="btn-reset-filters" class="btn btn-link font-mono-pt text-label-sm text-uppercase text-gray-pt text-decoration-underline px-2 py-1">
          Reset Filter
        </button>

      </div>

      <!-- Right Group: Sort Selection -->
      <div class="d-flex align-items-center gap-2 text-mono-sm ms-auto">
        <label for="catalog-sort" class="text-gray-pt text-uppercase text-label-sm fw-semibold text-nowrap">Urutkan:</label>
        <select id="catalog-sort" class="form-select form-select-sm bg-surface text-charcoal border border-charcoal-soft rounded-0 font-mono-pt" style="min-width: 210px;">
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
<div class="container-xl px-3 px-sm-4 py-4">

  <!-- Active Filter Tags Strip -->
  <div id="active-tag-strip" class="mb-4 d-flex flex-wrap align-items-center gap-2 text-mono-sm">
    <span class="text-gray-pt text-uppercase text-label-sm">Filter Aktif:</span>
    <span id="active-summary-badge" class="badge rounded-0 bg-charcoal text-white px-2 py-1 text-label-sm text-uppercase fw-bold">
      Semua Koleksi
    </span>
    <div id="active-filter-pills" class="d-flex flex-wrap align-items-center gap-2"></div>
    <span id="instant-feedback-note" class="text-gray-pt text-label-sm">
      · Filter instan tanpa muat ulang halaman
    </span>
  </div>

  <!-- Skeleton Loader (Hidden unless fetching) -->
  <div id="catalog-skeleton" class="d-none row row-cols-2 row-cols-md-3 row-cols-xl-4 g-3 mb-4 placeholder-glow" aria-hidden="true">
    <?php for ($s = 0; $s < 4; $s++): ?>
      <div class="col">
        <div class="pt-card d-flex flex-column h-100">
          <div class="pt-photo pt-skeleton border-bottom border-charcoal-soft"></div>
          <div class="p-3 d-flex flex-column gap-2">
            <span class="placeholder col-8 bg-secondary opacity-25"></span>
            <span class="placeholder col-10 bg-secondary opacity-25"></span>
            <span class="placeholder col-6 bg-secondary opacity-25"></span>
          </div>
        </div>
      </div>
    <?php endfor; ?>
  </div>

  <!-- Product Grid Container -->
  <div id="product-grid" class="row row-cols-2 row-cols-md-3 row-cols-xl-4 g-3 <?= empty($items) ? 'd-none' : '' ?>">
    <?= view('partials/catalog_grid', ['items' => $items]) ?>
  </div>

  <!-- AJAX Error Retry State -->
  <div id="catalog-error-state" role="alert" class="d-none py-5 text-center bg-white border border-2 border-charcoal p-4 my-4">
    <span class="material-symbols-outlined fs-1 text-charcoal mb-2">wifi_off</span>
    <h3 class="text-headline-sm text-uppercase text-charcoal mb-1">
      Gagal Memuat Katalog
    </h3>
    <p class="text-body-sm text-gray-pt mx-auto mb-3" style="max-width: 440px;">
      Koneksi terputus saat memperbarui katalog. Silakan coba muat ulang di bawah ini.
    </p>
    <button type="button" id="btn-retry-catalog" class="btn btn-pt btn-pt-primary px-4 py-2 text-label-sm">
      Coba Muat Ulang
    </button>
  </div>

  <!-- Empty State for Filters -->
  <div id="no-results-state" class="<?= empty($items) ? '' : 'd-none' ?> py-5 text-center bg-white border border-charcoal-soft p-4 my-4">
    <span class="material-symbols-outlined fs-1 text-gray-pt mb-2">filter_alt_off</span>
    <h3 class="text-headline-sm text-uppercase text-charcoal mb-1">
      Belum Ada Koleksi yang Cocok
    </h3>
    <p class="text-body-sm text-gray-pt mx-auto mb-3" style="max-width: 460px;">
      Coba sesuaikan pilihan filter, ubah rentang harga, atau matikan opsi &#34;Tersedia Saja&#34; untuk melihat arsip item yang sudah terjual.
    </p>
    <button type="button" id="btn-empty-reset" class="btn btn-pt btn-pt-primary px-4 py-2 text-label-sm">
      Reset Semua Filter
    </button>
  </div>

  <!-- Load More Pagination -->
  <div id="load-more-wrap" class="mt-5 text-center <?= $hasMore ? '' : 'd-none' ?>">
    <button type="button" id="btn-load-more" class="btn btn-pt btn-pt-outline px-4 py-3 text-label-md fw-bold d-inline-flex align-items-center gap-2">
      <span>Muat koleksi lainnya</span>
      <span class="material-symbols-outlined text-body-sm">expand_more</span>
    </button>
  </div>

  <!-- REAL-TIME STOCK PROTOCOL NOTICE -->
  <div class="mt-5 bg-surface border border-charcoal-soft p-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 text-mono-sm">
    <div class="d-flex align-items-center gap-2 flex-wrap">
      <span class="pt-ping-dot"></span>
      <span class="text-charcoal fw-bold text-uppercase">Status Stok Katalog:</span>
      <span class="text-gray-pt">1 Item = 1 Stok · Sinkronisasi real-time · Siapa Cepat Dia Dapat</span>
    </div>
    <div class="d-flex align-items-center gap-3 text-label-sm text-gray-pt">
      <span>Tersedia: <strong class="text-charcoal fw-bold"><?= esc((string) ($statusCounts['available'] ?? 0)) ?></strong></span>
      <span>·</span>
      <span>Dibooking: <strong class="text-charcoal fw-bold"><?= esc((string) ($statusCounts['booked'] ?? 0)) ?></strong></span>
      <span>·</span>
      <span>Terjual: <strong class="text-charcoal fw-bold"><?= esc((string) ($statusCounts['sold'] ?? 0)) ?></strong></span>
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
      if (!window.bootstrap || !window.bootstrap.Dropdown) return;
      document.querySelectorAll('[data-dropdown-toggle]').forEach(function (btn) {
        const inst = window.bootstrap.Dropdown.getInstance(btn);
        if (inst) inst.hide();
      });
    }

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

    function clearSingleFilter(filterKey) {
      explicitFreshMode = false;
      state.page = 1;
      if (filterKey === 'available') {
        state.available = '0';
        if (availableToggle) availableToggle.checked = false;
      } else if (filterKey === 'q') {
        state.q = '';
        if (searchInput) searchInput.value = '';
        if (globalSearchInput) globalSearchInput.value = '';
      } else {
        state[filterKey] = 'all';
        const radioNameMap = {
          category: ['filter-category', 'selected-category-label', 'Semua Kategori'],
          style: ['filter-style', 'selected-style-label', 'Semua Gaya'],
          price: ['filter-price', 'selected-price-label', 'Semua Harga'],
          size: ['filter-size', 'selected-size-label', 'Semua Ukuran'],
          condition: ['filter-condition', 'selected-cond-label', 'Semua Kondisi']
        };
        const cfg = radioNameMap[filterKey];
        if (cfg) {
          const def = document.querySelector('input[name="' + cfg[0] + '"][value="all"]');
          if (def) def.checked = true;
          const lbl = document.getElementById(cfg[1]);
          if (lbl) lbl.textContent = cfg[2];
        }
        if (filterKey === 'style') syncQuickStyleButtons();
      }
      fetchCatalog(false);
    }

    function syncSummaryAndTags() {
      const parts = ['Semua Koleksi'];
      const pills = [];

      if (state.available === '1') {
        parts.push('Tersedia Saja');
        pills.push({ key: 'available', text: 'Tersedia Saja' });
      }
      if (state.category !== 'all') {
        const label = document.getElementById('selected-category-label').textContent;
        parts.push(label);
        pills.push({ key: 'category', text: 'Kategori: ' + label });
      }
      if (state.style !== 'all') {
        const label = document.getElementById('selected-style-label').textContent;
        parts.push(label);
        pills.push({ key: 'style', text: 'Gaya: ' + label });
      }
      if (state.price !== 'all') {
        const label = document.getElementById('selected-price-label').textContent;
        parts.push(label);
        pills.push({ key: 'price', text: 'Harga: ' + label });
      }
      if (state.size !== 'all') {
        parts.push('Ukuran ' + state.size);
        pills.push({ key: 'size', text: 'Ukuran: ' + state.size });
      }
      if (state.condition !== 'all') {
        const label = document.getElementById('selected-cond-label').textContent;
        parts.push(label);
        pills.push({ key: 'condition', text: 'Kondisi: ' + label });
      }
      if (state.q.trim() !== '') {
        pills.push({ key: 'q', text: 'Cari: "' + state.q.trim() + '"' });
      }

      summaryEl.textContent = parts.join(' · ');
      pillsEl.innerHTML = '';
      pills.forEach(function (pill) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'pt-chip is-active py-1 px-2 text-label-sm';
        btn.setAttribute('aria-label', 'Hapus filter ' + pill.text);
        btn.innerHTML = '<span></span><span class="material-symbols-outlined" style="font-size: 13px;">close</span>';
        btn.firstChild.textContent = pill.text;
        btn.addEventListener('click', function () {
          clearSingleFilter(pill.key);
        });
        pillsEl.appendChild(btn);
      });
    }

    function syncQuickStyleButtons() {
      document.querySelectorAll('.quick-style-btn').forEach(function (btn) {
        const isCurrent = btn.getAttribute('data-quick-style') === state.style;
        btn.classList.toggle('is-active', isCurrent);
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
      if (errorEl) errorEl.classList.add('d-none');

      if (!append) {
        skeletonEl.classList.remove('d-none');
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
          gridEl.classList.add('d-none');
          emptyEl.classList.remove('d-none');
        } else {
          gridEl.classList.remove('d-none');
          emptyEl.classList.add('d-none');
        }

        if (data.hasMore) {
          loadMoreWrap.classList.remove('d-none');
        } else {
          loadMoreWrap.classList.add('d-none');
        }

        if (window.syncWishlistButtons) {
          window.syncWishlistButtons(gridEl);
        }
      } catch (err) {
        if (err.name !== 'AbortError') {
          if (errorEl) errorEl.classList.remove('d-none');
          window.showPocketToast && window.showPocketToast('Gagal memperbarui katalog. Coba lagi.');
        }
      } finally {
        skeletonEl.classList.add('d-none');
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
        if (toggleBtn && window.bootstrap && window.bootstrap.Dropdown) {
          closeAllDropdowns();
          window.bootstrap.Dropdown.getOrCreateInstance(toggleBtn).show();
          toggleBtn.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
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
