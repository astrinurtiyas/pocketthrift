<?php
use App\Models\ItemModel;

$womenCount = (int) ($categoryMap['women']['available_count'] ?? 0);
$menCount   = (int) ($categoryMap['men']['available_count'] ?? 0);
$kidsCount  = (int) ($categoryMap['kids']['available_count'] ?? 0);
$totalVault = (int) ($statusCounts['total'] ?? count($freshDrops));
$placeholderImg = base_url('assets/images/placeholder-item.svg');
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<!-- 1. HERO SECTION: INTRODUCING POCKETTHRIFT AS CURATED THRIFT STORE WITH EXCLUSIVE 1-OF-1 STOCK -->
<section class="relative bg-charcoal text-pure-white border-b border-charcoal overflow-hidden">
  <div class="max-w-7xl mx-auto grid grid-cols-1 lg:grid-cols-12 min-h-[520px]">

    <!-- Left Editorial Copy -->
    <div class="lg:col-span-6 p-8 sm:p-12 lg:p-16 flex flex-col justify-between z-10">
      <div>
        <div class="inline-flex items-center gap-2 bg-pure-white/10 border border-pure-white/20 px-3 py-1 font-mono text-mono-sm text-accent tracking-widest uppercase mb-6">
          <span>Curated Preloved Store · 100% Verified</span>
        </div>
        <h1 class="font-headline font-extrabold text-display-lg-mobile sm:text-display-lg text-pure-white uppercase tracking-tighter leading-none mb-4">
          Curated Thrift.<br>
          Exclusive<br>
          <span class="text-accent underline decoration-2 underline-offset-8">One-of-One</span> Stock.
        </h1>
        <p class="text-body-md text-pure-white/80 max-w-md font-body leading-relaxed mb-6">
          PocketThrift is a curated preloved archive where every single garment has exactly <strong>1 unit in stock</strong>. No duplicates, no restocks. First pay first get — once payment is verified, the piece is locked forever.
        </p>
      </div>

      <!-- Micro Features & CTAs -->
      <div class="space-y-6">
        <div class="flex flex-wrap items-center gap-4">
          <a href="<?= site_url('catalog') ?>" class="bg-accent text-charcoal hover:bg-pure-white px-8 py-4 font-headline font-extrabold uppercase text-label-lg tracking-wider transition-colors border border-accent inline-flex items-center gap-2">
            <span>Shop now</span>
            <span class="material-symbols-outlined text-body-sm">arrow_forward</span>
          </a>
          <a href="#policy-info" class="bg-transparent hover:bg-pure-white/10 text-pure-white px-6 py-4 font-headline font-bold uppercase text-label-md tracking-wider transition-colors border border-pure-white/40">
            Aturan 1-of-1
          </a>
        </div>

        <div class="grid grid-cols-3 gap-4 pt-6 border-t border-pure-white/10 font-mono">
          <div>
            <div class="text-pure-white font-bold text-headline-sm">1:1</div>
            <div class="text-pure-white/70 text-mono-sm uppercase">Single Piece Stock</div>
          </div>
          <div>
            <div class="text-accent font-bold text-headline-sm">15 Min</div>
            <div class="text-pure-white/70 text-mono-sm uppercase">Booking Window</div>
          </div>
          <div>
            <div class="text-pure-white font-bold text-headline-sm">100%</div>
            <div class="text-pure-white/70 text-mono-sm uppercase">Curated Quality</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Right Lookbook Photo Showcase -->
    <div class="lg:col-span-6 relative bg-charcoal min-h-[360px] lg:min-h-full border-t lg:border-t-0 lg:border-l border-pure-white/10">
      <img src="<?= esc($placeholderImg) ?>" alt="PocketThrift Acubi Streetwear Lookbook" loading="lazy" class="w-full h-full object-cover object-center filter grayscale-[15%] contrast-110">
      <div class="absolute bottom-4 right-4 bg-charcoal/90 border border-pure-white/20 px-3 py-1.5 font-mono text-mono-sm text-pure-white flex items-center gap-2">
        <span class="w-2 h-2 bg-accent rounded-full"></span>
        <span>DROP 04 · EXCLUSIVE ARCHIVE LOOK</span>
      </div>
    </div>
  </div>
</section>

<!-- 2. SHOP BY CATEGORY: WOMEN, MEN, KIDS -->
<section id="cat-women" class="py-14 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto">
  <div class="flex items-center justify-between border-b border-medium-gray/30 pb-4 mb-8">
    <div>
      <span class="inline-block bg-charcoal text-accent px-2 py-0.5 font-mono text-label-sm uppercase tracking-widest font-bold">
        Departments
      </span>
      <h2 class="font-headline font-extrabold text-headline-lg uppercase text-charcoal tracking-wide mt-1">
        Shop by Category
      </h2>
    </div>
    <a href="<?= site_url('catalog') ?>" class="font-headline text-label-md uppercase tracking-wider text-charcoal hover:text-accent font-bold flex items-center gap-1 transition-colors">
      View All Departments <span class="material-symbols-outlined text-body-sm">north_east</span>
    </a>
  </div>

  <!-- 3-Column Layout: Women, Men, Kids -->
  <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

    <!-- Category 1: Women -->
    <a href="<?= site_url('catalog?category=women') ?>" class="group relative bg-pure-white border border-charcoal/20 hover:border-charcoal transition-all p-4 flex flex-col">
      <div class="relative aspect-[4/3] bg-light-surface overflow-hidden mb-4 border border-charcoal/10">
        <img src="<?= esc($placeholderImg) ?>" alt="Women Curated Preloved Collection" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
        <div class="absolute top-3 left-3 bg-charcoal text-pure-white font-mono text-label-sm px-2 py-0.5 uppercase tracking-wider">
          <?= esc((string) $womenCount) ?> Available Units
        </div>
      </div>
      <div class="flex items-center justify-between">
        <h3 class="font-headline font-extrabold text-headline-md uppercase text-charcoal group-hover:text-accent transition-colors">
          Women
        </h3>
        <span class="material-symbols-outlined text-charcoal group-hover:text-accent transition-colors">arrow_forward</span>
      </div>
      <p class="font-body text-body-sm text-charcoal/70 mt-1">
        Acubi baby tees, bolero knits, parachute skirts, mini slip dresses &amp; silver shoulder bags.
      </p>
    </a>

    <!-- Category 2: Men -->
    <a href="<?= site_url('catalog?category=men') ?>" class="group relative bg-pure-white border border-charcoal/20 hover:border-charcoal transition-all p-4 flex flex-col">
      <div class="relative aspect-[4/3] bg-light-surface overflow-hidden mb-4 border border-charcoal/10">
        <img src="<?= esc($placeholderImg) ?>" alt="Men Curated Preloved Collection" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
        <div class="absolute top-3 left-3 bg-charcoal text-pure-white font-mono text-label-sm px-2 py-0.5 uppercase tracking-wider">
          <?= esc((string) $menCount) ?> Available Units
        </div>
      </div>
      <div class="flex items-center justify-between">
        <h3 class="font-headline font-extrabold text-headline-md uppercase text-charcoal group-hover:text-accent transition-colors">
          Men
        </h3>
        <span class="material-symbols-outlined text-charcoal group-hover:text-accent transition-colors">arrow_forward</span>
      </div>
      <p class="font-body text-body-sm text-charcoal/70 mt-1">
        Tactical parachute cargos, deconstructed shackets, washed boxy tees &amp; utilitarian vests.
      </p>
    </a>

    <!-- Category 3: Kids -->
    <a href="<?= site_url('catalog?category=kids') ?>" class="group relative bg-pure-white border border-charcoal/20 hover:border-charcoal transition-all p-4 flex flex-col">
      <div class="relative aspect-[4/3] bg-light-surface overflow-hidden mb-4 border border-charcoal/10">
        <img src="<?= esc($placeholderImg) ?>" alt="Kids Curated Preloved Collection" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
        <div class="absolute top-3 left-3 bg-charcoal text-pure-white font-mono text-label-sm px-2 py-0.5 uppercase tracking-wider">
          <?= esc((string) $kidsCount) ?> Available Units
        </div>
      </div>
      <div class="flex items-center justify-between">
        <h3 class="font-headline font-extrabold text-headline-md uppercase text-charcoal group-hover:text-accent transition-colors">
          Kids
        </h3>
        <span class="material-symbols-outlined text-charcoal group-hover:text-accent transition-colors">arrow_forward</span>
      </div>
      <p class="font-body text-body-sm text-charcoal/70 mt-1">
        Mini streetwear hoodies, cozy vintage knit pullovers, cargo joggers &amp; rare graphic pieces.
      </p>
    </a>

  </div>
</section>

<!-- 3. SHOP BY STYLE: GIRLY, Y2K, OVERSIZE, SPORTY CASUAL -->
<section id="shop-by-style" class="py-14 bg-pure-white border-y border-charcoal/20">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between border-b border-charcoal/20 pb-4 mb-8">
      <div>
        <span class="inline-block bg-charcoal text-accent px-2 py-0.5 font-mono text-label-sm uppercase tracking-widest font-bold">
          Aesthetic Moods
        </span>
        <h2 class="font-headline font-extrabold text-headline-lg uppercase text-charcoal tracking-wide mt-1">
          Shop by Style
        </h2>
      </div>
      <span class="font-mono text-mono-sm text-charcoal/70">Curated Taxonomy</span>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 sm:gap-6">

      <!-- Style 1: Girly -->
      <a href="<?= site_url('catalog?style=' . ItemModel::STYLE_GIRLY) ?>" class="group bg-light-surface border border-charcoal/20 hover:border-charcoal p-3 flex flex-col transition-all">
        <div class="relative aspect-[3/4] bg-pure-white overflow-hidden mb-3 border border-charcoal/10">
          <img src="<?= esc($placeholderImg) ?>" alt="Girly Style Preloved" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
          <span class="absolute top-2 left-2 bg-charcoal text-pure-white font-mono text-label-sm px-1.5 py-0.5 uppercase">Girly Coquette</span>
        </div>
        <h3 class="font-headline font-bold text-headline-sm uppercase text-charcoal group-hover:text-accent transition-colors">
          Girly
        </h3>
        <p class="font-body text-body-sm text-charcoal/70 mt-0.5 text-pretty">Lace trims, cropped baby tees &amp; mini skirts</p>
      </a>

      <!-- Style 2: Y2K -->
      <a href="<?= site_url('catalog?style=' . ItemModel::STYLE_Y2K) ?>" class="group bg-light-surface border border-charcoal/20 hover:border-charcoal p-3 flex flex-col transition-all">
        <div class="relative aspect-[3/4] bg-pure-white overflow-hidden mb-3 border border-charcoal/10">
          <img src="<?= esc($placeholderImg) ?>" alt="Y2K Style Preloved" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
          <span class="absolute top-2 left-2 bg-accent text-charcoal font-headline text-label-sm font-bold px-1.5 py-0.5 uppercase">Y2K Cyber</span>
        </div>
        <h3 class="font-headline font-bold text-headline-sm uppercase text-charcoal group-hover:text-accent transition-colors">
          Y2K
        </h3>
        <p class="font-body text-body-sm text-charcoal/70 mt-0.5 text-pretty">Metallic details, boleros &amp; low-rise cargo</p>
      </a>

      <!-- Style 3: Oversize -->
      <a href="<?= site_url('catalog?style=' . ItemModel::STYLE_OVERSIZE) ?>" class="group bg-light-surface border border-charcoal/20 hover:border-charcoal p-3 flex flex-col transition-all">
        <div class="relative aspect-[3/4] bg-pure-white overflow-hidden mb-3 border border-charcoal/10">
          <img src="<?= esc($placeholderImg) ?>" alt="Oversize Style Preloved" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
          <span class="absolute top-2 left-2 bg-charcoal text-pure-white font-mono text-label-sm px-1.5 py-0.5 uppercase">Oversize Cut</span>
        </div>
        <h3 class="font-headline font-bold text-headline-sm uppercase text-charcoal group-hover:text-accent transition-colors">
          Oversize
        </h3>
        <p class="font-body text-body-sm text-charcoal/70 mt-0.5 text-pretty">Boxy vintage silhouettes, wide denim &amp; slouchy knitwear</p>
      </a>

      <!-- Style 4: Sporty Casual -->
      <a href="<?= site_url('catalog?style=' . ItemModel::STYLE_SPORTY_CASUAL) ?>" class="group bg-light-surface border border-charcoal/20 hover:border-charcoal p-3 flex flex-col transition-all">
        <div class="relative aspect-[3/4] bg-pure-white overflow-hidden mb-3 border border-charcoal/10">
          <img src="<?= esc($placeholderImg) ?>" alt="Sporty Casual Style Preloved" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
          <span class="absolute top-2 left-2 bg-charcoal text-pure-white font-mono text-label-sm px-1.5 py-0.5 uppercase">Sporty Casual</span>
        </div>
        <h3 class="font-headline font-bold text-headline-sm uppercase text-charcoal group-hover:text-accent transition-colors">
          Sporty Casual
        </h3>
        <p class="font-body text-body-sm text-charcoal/70 mt-0.5 text-pretty">Nylon windbreakers, track pants &amp; sporty technical caps</p>
      </a>

    </div>
  </div>
</section>

<!-- 4. SHOP BY PRICE: UNDER RP100K HIGHLIGHTED FIRST CARD -->
<section id="shop-by-price" class="py-14 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto">
  <div class="border-b border-charcoal/20 pb-4 mb-8 flex items-center justify-between">
    <div>
      <span class="inline-block bg-charcoal text-accent px-2 py-0.5 font-mono text-label-sm uppercase tracking-widest font-bold">
        Budget Tiers
      </span>
      <h2 class="font-headline font-extrabold text-headline-lg uppercase text-charcoal tracking-wide mt-1">
        Shop by Price
      </h2>
    </div>
    <span class="font-mono text-mono-sm text-charcoal/70">Rupiah Currency (IDR)</span>
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">

    <!-- CARD 1: UNDER RP 100K (HIGHLIGHTED STEAL) -->
    <a href="<?= site_url('catalog?price=under100') ?>" class="relative bg-accent/20 border-2 border-accent p-6 flex flex-col justify-between hover:bg-accent/30 hover:border-charcoal transition-all group shadow-sm">
      <div>
        <div class="flex items-center justify-between mb-3">
          <span class="bg-accent text-charcoal font-headline font-extrabold text-label-sm px-2.5 py-1 uppercase tracking-widest border border-charcoal">
            Steal
          </span>
          <span class="font-mono text-mono-sm text-charcoal font-bold"><?= esc((string) ($priceCounts['under100'] ?? 0)) ?> items</span>
        </div>
        <h3 class="font-headline font-extrabold text-headline-sm text-charcoal uppercase tracking-tight mb-2">
          Under Rp100k
        </h3>
        <p class="font-body text-body-sm text-charcoal/90 mb-4">
          Best value thrift steals: curated baby tees, accessories, choker chains &amp; lightweight tops.
        </p>
      </div>
      <div class="pt-4 border-t border-accent/40 flex items-center justify-between">
        <span class="font-mono text-mono-sm font-bold text-charcoal uppercase">Shop Steals</span>
        <span class="material-symbols-outlined text-charcoal group-hover:translate-x-1 transition-transform">arrow_forward</span>
      </div>
    </a>

    <!-- CARD 2: RP 100K - RP 200K -->
    <a href="<?= site_url('catalog?price=100-200') ?>" class="bg-pure-white border border-charcoal/20 p-6 flex flex-col justify-between hover:border-charcoal hover:bg-light-gray transition-all group">
      <div>
        <div class="flex items-center justify-between mb-3">
          <span class="bg-light-gray text-charcoal font-mono text-label-sm px-2 py-0.5 uppercase tracking-wider">
            Tier 02
          </span>
          <span class="font-mono text-mono-sm text-charcoal/70"><?= esc((string) ($priceCounts['100-200'] ?? 0)) ?> items</span>
        </div>
        <h3 class="font-headline font-bold text-headline-sm text-charcoal uppercase tracking-tight mb-2">
          Rp100k - 200k
        </h3>
        <p class="font-body text-body-sm text-charcoal/70 mb-4">
          Essential streetwear: distressed boleros, knit tops, mini skirts &amp; nylon shoulder pouches.
        </p>
      </div>
      <div class="pt-4 border-t border-charcoal/15 flex items-center justify-between">
        <span class="font-mono text-mono-sm text-charcoal uppercase">Explore Tier</span>
        <span class="material-symbols-outlined text-charcoal/70 group-hover:text-charcoal group-hover:translate-x-1 transition-all">arrow_forward</span>
      </div>
    </a>

    <!-- CARD 3: RP 200K - RP 350K -->
    <a href="<?= site_url('catalog?price=200-350') ?>" class="bg-pure-white border border-charcoal/20 p-6 flex flex-col justify-between hover:border-charcoal hover:bg-light-gray transition-all group">
      <div>
        <div class="flex items-center justify-between mb-3">
          <span class="bg-light-gray text-charcoal font-mono text-label-sm px-2 py-0.5 uppercase tracking-wider">
            Tier 03
          </span>
          <span class="font-mono text-mono-sm text-charcoal/70"><?= esc((string) ($priceCounts['200-350'] ?? 0)) ?> items</span>
        </div>
        <h3 class="font-headline font-bold text-headline-sm text-charcoal uppercase tracking-tight mb-2">
          Rp200k - 350k
        </h3>
        <p class="font-body text-body-sm text-charcoal/70 mb-4">
          Statement silhouettes: tactical parachute cargo, layered knits, baggy denim &amp; moto skirts.
        </p>
      </div>
      <div class="pt-4 border-t border-charcoal/15 flex items-center justify-between">
        <span class="font-mono text-mono-sm text-charcoal uppercase">Explore Tier</span>
        <span class="material-symbols-outlined text-charcoal/70 group-hover:text-charcoal group-hover:translate-x-1 transition-all">arrow_forward</span>
      </div>
    </a>

    <!-- CARD 4: OVER RP 350K -->
    <a href="<?= site_url('catalog?price=over350') ?>" class="bg-pure-white border border-charcoal/20 p-6 flex flex-col justify-between hover:border-charcoal hover:bg-light-gray transition-all group">
      <div>
        <div class="flex items-center justify-between mb-3">
          <span class="bg-charcoal text-pure-white font-mono text-label-sm px-2 py-0.5 uppercase tracking-wider">
            Vault Archive
          </span>
          <span class="font-mono text-mono-sm text-charcoal/70"><?= esc((string) ($priceCounts['over350'] ?? 0)) ?> items</span>
        </div>
        <h3 class="font-headline font-bold text-headline-sm text-charcoal uppercase tracking-tight mb-2">
          Over Rp350k
        </h3>
        <p class="font-body text-body-sm text-charcoal/70 mb-4">
          Collector &amp; rare items: deconstructed heavy shackets, platform moto boots &amp; vintage leather.
        </p>
      </div>
      <div class="pt-4 border-t border-charcoal/15 flex items-center justify-between">
        <span class="font-mono text-mono-sm text-charcoal uppercase">Explore Tier</span>
        <span class="material-symbols-outlined text-charcoal/70 group-hover:text-charcoal group-hover:translate-x-1 transition-all">arrow_forward</span>
      </div>
    </a>

  </div>
</section>

<!-- 5. FRESH DROPS PRODUCT CAROUSEL (LATEST 8 ITEMS BY CREATED_AT) -->
<section id="fresh-drops" class="py-14 bg-pure-white border-y border-charcoal/20">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

    <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-8 gap-4">
      <div>
        <div class="flex items-center gap-2 mb-1">
          <span class="bg-accent text-charcoal font-mono text-label-sm font-bold px-2 py-0.5 uppercase tracking-wider">
            Live Inventory
          </span>
          <span class="text-charcoal/70 font-mono text-mono-sm">Hover to swap fit photo</span>
        </div>
        <h2 class="font-headline font-extrabold text-display-md-mobile sm:text-display-md uppercase text-charcoal tracking-tight">
          Fresh Drops
        </h2>
      </div>

      <div class="flex items-center gap-3">
        <span class="font-mono text-mono-sm text-charcoal/70 hidden sm:inline">1 of 1 Unit Stock Rule</span>
        <div class="flex items-center gap-1.5">
          <button type="button" id="drops-prev-btn" aria-label="Previous drop items" class="w-10 h-10 border border-charcoal/30 hover:border-charcoal hover:bg-light-gray flex items-center justify-center transition-colors">
            <span class="material-symbols-outlined text-body-md">arrow_back</span>
          </button>
          <button type="button" id="drops-next-btn" aria-label="Next drop items" class="w-10 h-10 border border-charcoal bg-charcoal text-pure-white hover:bg-accent hover:text-charcoal hover:border-charcoal flex items-center justify-center transition-colors">
            <span class="material-symbols-outlined text-body-md">arrow_forward</span>
          </button>
        </div>
      </div>
    </div>

    <div id="fresh-drops-track" class="flex gap-6 overflow-x-auto custom-scrollbar scroll-smooth pb-2 snap-x snap-mandatory">
      <?php foreach ($freshDrops as $dropItem): ?>
        <div class="flex-shrink-0 w-[82%] sm:w-[calc(50%-12px)] lg:w-[calc(25%-18px)] snap-start">
          <?= view('partials/product_card', ['item' => $dropItem]) ?>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="mt-10 text-center">
      <a href="<?= site_url('catalog') ?>" class="inline-flex items-center gap-2 bg-charcoal hover:bg-accent text-pure-white hover:text-charcoal px-8 py-3.5 font-headline font-extrabold uppercase text-label-md tracking-wider border border-charcoal transition-colors">
        <span>Explore All <?= esc((string) $totalVault) ?> Fresh Vault Items</span>
        <span class="material-symbols-outlined text-body-sm">arrow_forward</span>
      </a>
    </div>

  </div>
</section>

<!-- 6. POLICY & STORE INFO HIGHLIGHT (FIRST PAY FIRST GET BANNER) -->
<section id="policy-info" class="py-12 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto">
  <div class="bg-charcoal text-pure-white p-8 border border-charcoal grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">

    <div class="lg:col-span-8 space-y-3">
      <div class="inline-flex items-center gap-2 bg-accent/20 border border-accent/40 px-2.5 py-1 text-accent font-mono text-mono-sm uppercase tracking-wider">
        <span class="w-1.5 h-1.5 bg-accent rounded-full animate-pulse"></span>
        <span>Policy: First Pay First Get (Siapa Cepat Dia Dapat)</span>
      </div>
      <h3 class="font-headline font-extrabold text-headline-lg uppercase text-pure-white tracking-wide">
        How One-of-One Stock Works at PocketThrift
      </h3>
      <p class="font-body text-body-md text-pure-white/80 max-w-2xl">
        Adding an item to your cart does <strong>not</strong> reserve it. Because every curated piece is strictly 1-of-1, the item remains available to all shoppers until payment is officially initiated. Once checkout starts, you receive a 15-minute booking hold. If uncompleted, it returns to the vault automatically.
      </p>
    </div>

    <div class="lg:col-span-4 flex flex-col sm:flex-row lg:flex-col gap-3 justify-center">
      <a href="<?= site_url('catalog?available=1') ?>" class="bg-accent text-charcoal hover:bg-pure-white px-6 py-3 font-headline font-bold uppercase text-label-md text-center tracking-wider border border-accent transition-colors">
        Browse Ready Stock
      </a>
      <a href="<?= site_url('catalog?category=adopted') ?>" class="bg-transparent hover:bg-pure-white/10 text-pure-white px-6 py-3 font-headline font-bold uppercase text-label-md text-center tracking-wider border border-pure-white/30 transition-colors">
        View Adopted Archive
      </a>
    </div>

  </div>
</section>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
  (function () {
    const track = document.getElementById('fresh-drops-track');
    const prevBtn = document.getElementById('drops-prev-btn');
    const nextBtn = document.getElementById('drops-next-btn');
    if (!track || !prevBtn || !nextBtn) return;

    function stepWidth() {
      return Math.max(280, track.clientWidth * 0.8);
    }

    prevBtn.addEventListener('click', function () {
      track.scrollBy({ left: -stepWidth(), behavior: 'smooth' });
    });

    nextBtn.addEventListener('click', function () {
      track.scrollBy({ left: stepWidth(), behavior: 'smooth' });
    });
  })();
</script>
<?= $this->endSection() ?>
