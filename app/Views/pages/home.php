<?php
use App\Models\ItemModel;

$womenCount     = (int) ($categoryMap['women']['available_count'] ?? 0);
$menCount       = (int) ($categoryMap['men']['available_count'] ?? 0);
$kidsCount      = (int) ($categoryMap['kids']['available_count'] ?? 0);
$totalVault     = (int) ($statusCounts['total'] ?? count($freshDrops));
$placeholderImg = base_url('assets/images/placeholder-item.svg');
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<!-- 1. HERO SECTION: INTRODUCING POCKETTHRIFT AS CURATED THRIFT STORE WITH EXCLUSIVE 1-OF-1 STOCK -->
<section class="position-relative bg-charcoal text-white border-bottom border-charcoal overflow-hidden">
  <div class="container-xl px-0">
    <div class="row g-0" style="min-height: 520px;">

      <!-- Left Editorial Copy -->
      <div class="col-12 col-lg-6 p-4 p-sm-5 d-flex flex-column justify-content-between z-1">
        <div>
          <div class="d-inline-flex align-items-center gap-2 bg-white bg-opacity-10 border border-white border-opacity-25 px-3 py-1 text-mono-sm text-accent text-uppercase mb-4">
            <span>Toko Preloved Terkurasi · 100% Terverifikasi</span>
          </div>
          <h1 class="font-display text-display-lg text-white text-uppercase lh-1 mb-4">
            Curated Thrift.<br>
            Exclusive<br>
            <span class="text-accent border-bottom border-4 border-accent pb-1 d-inline-block">One-of-One.</span>
          </h1>
          <p class="text-body-md text-white text-opacity-75 mb-4" style="max-width: 460px;">
            PocketThrift menghadirkan koleksi fesyen preloved pilihan di mana setiap pakaian hanya punya <strong class="text-white">1 stok saja</strong>. Tanpa kembaran, tanpa restock. Jangan Sampai Keduluan! — begitu pembayaran berhasil, item resmi jadi milikmu.
          </p>
        </div>

        <!-- Micro Features & CTAs -->
        <div class="d-flex flex-column gap-4">
          <div class="d-flex flex-wrap align-items-center gap-3">
            <a href="<?= site_url('catalog') ?>" class="btn btn-pt btn-pt-accent px-4 py-3 text-label-lg fw-bold d-inline-flex align-items-center gap-2 text-decoration-none">
              <span>Belanja Sekarang</span>
              <span class="material-symbols-outlined text-body-sm">arrow_forward</span>
            </a>
            <a href="#policy-info" class="btn btn-pt px-4 py-3 text-label-md fw-bold text-white border border-white border-opacity-50 text-decoration-none">
              Aturan 1-of-1
            </a>
          </div>

          <div class="row g-3 pt-4 border-top border-white border-opacity-10 font-mono-pt">
            <div class="col-4">
              <div class="text-white fw-bold text-headline-sm">1:1</div>
              <div class="text-white text-opacity-75 text-mono-sm text-uppercase">Stok Tunggal</div>
            </div>
            <div class="col-4">
              <div class="text-accent fw-bold text-headline-sm">15 Mnt</div>
              <div class="text-white text-opacity-75 text-mono-sm text-uppercase">Waktu Booking</div>
            </div>
            <div class="col-4">
              <div class="text-white fw-bold text-headline-sm">100%</div>
              <div class="text-white text-opacity-75 text-mono-sm text-uppercase">Lolos Kurasi</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Right Lookbook Photo Showcase -->
      <div class="col-12 col-lg-6 position-relative bg-charcoal border-top border-lg-top-0 border-start-lg border-white border-opacity-10" style="min-height: 360px;">
        <img src="<?= esc(item_image_url('uploads/items/deconstructed-plaid-shacket.jpg')) ?>" alt="Lookbook Streetwear Acubi PocketThrift" loading="lazy" class="w-100 h-100 object-fit-contain bg-white">
        <div class="position-absolute bottom-0 end-0 m-3 bg-charcoal border border-white border-opacity-25 px-3 py-2 text-mono-sm text-white d-inline-flex align-items-center gap-2">
          <span class="d-inline-block rounded-circle bg-accent" style="width: 8px; height: 8px;"></span>
          <span>DROP 04 · KOLEKSI EKSKLUSIF</span>
        </div>
      </div>

    </div>
  </div>
</section>

<!-- 2. BELANJA PER KATEGORI: WANITA, PRIA, ANAK -->
<section id="cat-women" class="pt-section">
  <div class="container-xl px-3 px-sm-4">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 border-bottom border-charcoal-soft pb-3 mb-4">
      <div>
        <span class="d-inline-block bg-charcoal text-accent px-2 py-1 font-mono-pt text-label-sm text-uppercase fw-bold">
          Kategori Utama
        </span>
        <h2 class="text-headline-lg text-uppercase text-charcoal mt-2 mb-0">
          Belanja per Kategori
        </h2>
      </div>
      <a href="<?= site_url('catalog') ?>" class="text-label-md text-uppercase text-charcoal fw-bold text-decoration-none pt-underline d-inline-flex align-items-center gap-1">
        <span>Lihat Semua Kategori</span>
        <span class="material-symbols-outlined text-body-sm">north_east</span>
      </a>
    </div>

    <!-- 3-Column Layout: Women, Men, Kids -->
    <div class="row row-cols-1 row-cols-md-3 g-4">

      <!-- Category 1: Women -->
      <div class="col">
        <a href="<?= site_url('catalog?category=women') ?>" class="pt-card pt-category-card pt-group d-flex flex-column h-100 p-3 text-decoration-none">
          <div class="ratio ratio-4x3 bg-white overflow-hidden mb-3 border border-charcoal-soft position-relative">
            <img src="<?= esc(item_image_url('uploads/items/bungee-parachute-midi-skirt.jpg')) ?>" alt="Koleksi Preloved Wanita" loading="lazy" class="w-100 h-100 object-fit-contain pt-zoom-img">
            <div class="pt-category-badge position-absolute top-0 start-0 m-2 font-mono-pt text-label-sm fw-bold px-2 py-1 text-uppercase w-auto h-auto">
              <?= esc((string) $womenCount) ?> Unit Tersedia
            </div>
          </div>
          <div class="d-flex align-items-center justify-content-between">
            <h3 class="text-headline-md text-uppercase text-charcoal mb-0">Wanita</h3>
            <span class="material-symbols-outlined pt-category-arrow text-charcoal">arrow_forward</span>
          </div>
          <p class="text-body-sm text-gray-pt mt-1 mb-0">
            Baby tee Acubi, rajut bolero, rok parasut, mini dress kasual &amp; tas bahu metalik.
          </p>
        </a>
      </div>

      <!-- Category 2: Men -->
      <div class="col">
        <a href="<?= site_url('catalog?category=men') ?>" class="pt-card pt-category-card pt-group d-flex flex-column h-100 p-3 text-decoration-none">
          <div class="ratio ratio-4x3 bg-white overflow-hidden mb-3 border border-charcoal-soft position-relative">
            <img src="<?= esc(item_image_url('uploads/items/deconstructed-plaid-shacket.jpg')) ?>" alt="Koleksi Preloved Pria" loading="lazy" class="w-100 h-100 object-fit-contain pt-zoom-img">
            <div class="pt-category-badge position-absolute top-0 start-0 m-2 font-mono-pt text-label-sm fw-bold px-2 py-1 text-uppercase w-auto h-auto">
              <?= esc((string) $menCount) ?> Unit Tersedia
            </div>
          </div>
          <div class="d-flex align-items-center justify-content-between">
            <h3 class="text-headline-md text-uppercase text-charcoal mb-0">Pria</h3>
            <span class="material-symbols-outlined pt-category-arrow text-charcoal">arrow_forward</span>
          </div>
          <p class="text-body-sm text-gray-pt mt-1 mb-0">
            Celana kargo taktikal, shacket vintage, kaos boxy washed &amp; rompi streetwear.
          </p>
        </a>
      </div>

      <!-- Category 3: Kids -->
      <div class="col">
        <a href="<?= site_url('catalog?category=kids') ?>" class="pt-card pt-category-card pt-group d-flex flex-column h-100 p-3 text-decoration-none">
          <div class="ratio ratio-4x3 bg-white overflow-hidden mb-3 border border-charcoal-soft position-relative">
            <img src="<?= esc(item_image_url('uploads/items/kids-mini-streetwear-hoodie.jpg')) ?>" alt="Koleksi Preloved Anak" loading="lazy" class="w-100 h-100 object-fit-contain pt-zoom-img">
            <div class="pt-category-badge position-absolute top-0 start-0 m-2 font-mono-pt text-label-sm fw-bold px-2 py-1 text-uppercase w-auto h-auto">
              <?= esc((string) $kidsCount) ?> Unit Tersedia
            </div>
          </div>
          <div class="d-flex align-items-center justify-content-between">
            <h3 class="text-headline-md text-uppercase text-charcoal mb-0">Anak</h3>
            <span class="material-symbols-outlined pt-category-arrow text-charcoal">arrow_forward</span>
          </div>
          <p class="text-body-sm text-gray-pt mt-1 mb-0">
            Hoodie streetwear mini, sweater rajut hangat, celana jogger kargo &amp; kaos grafis unik.
          </p>
        </a>
      </div>

    </div>
  </div>
</section>

<!-- 3. PILIH SESUAI GAYA: GIRLY, Y2K, OVERSIZE, SPORTY CASUAL -->
<section id="shop-by-style" class="pt-section bg-white border-top border-bottom border-charcoal-soft">
  <div class="container-xl px-3 px-sm-4">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 border-bottom border-charcoal-soft pb-3 mb-4">
      <div>
        <span class="d-inline-block bg-charcoal text-accent px-2 py-1 font-mono-pt text-label-sm text-uppercase fw-bold">
          Karakter Outfit
        </span>
        <h2 class="text-headline-lg text-uppercase text-charcoal mt-2 mb-0">
          Pilih Sesuai Gaya
        </h2>
      </div>
      <span class="text-mono-sm text-gray-pt">Kurasi Gaya Pilihan</span>
    </div>

    <div class="row row-cols-2 row-cols-md-4 g-3 g-sm-4">

      <!-- Style 1: Girly -->
      <div class="col">
        <a href="<?= site_url('catalog?style=' . ItemModel::STYLE_GIRLY) ?>" class="pt-card pt-style-card pt-group bg-surface d-flex flex-column h-100 p-2 p-sm-3 text-decoration-none">
          <div class="pt-photo mb-3 border border-charcoal-soft bg-white">
            <img src="<?= esc(item_image_url('uploads/items/coquette-lace-trim-cami.jpg')) ?>" alt="Preloved Gaya Girly" loading="lazy" class="pt-zoom-img">
            <span class="position-absolute top-0 start-0 m-2 font-mono-pt text-label-sm fw-bold px-2 py-1 text-uppercase pt-style-badge">Girly Coquette</span>
          </div>
          <h3 class="text-headline-sm text-uppercase text-charcoal mb-1">Girly</h3>
          <p class="text-body-sm text-gray-pt mb-0">Aksen renda, baby tee crop &amp; rok mini manis</p>
        </a>
      </div>

      <!-- Style 2: Y2K -->
      <div class="col">
        <a href="<?= site_url('catalog?style=' . ItemModel::STYLE_Y2K) ?>" class="pt-card pt-style-card pt-group bg-surface d-flex flex-column h-100 p-2 p-sm-3 text-decoration-none">
          <div class="pt-photo mb-3 border border-charcoal-soft bg-white">
            <img src="<?= esc(item_image_url('uploads/items/distressed-cyber-bolero-top.jpg')) ?>" alt="Preloved Gaya Y2K" loading="lazy" class="pt-zoom-img">
            <span class="position-absolute top-0 start-0 m-2 font-mono-pt text-label-sm fw-bold px-2 py-1 text-uppercase pt-style-badge">Y2K Cyber</span>
          </div>
          <h3 class="text-headline-sm text-uppercase text-charcoal mb-1">Y2K</h3>
          <p class="text-body-sm text-gray-pt mb-0">Detail metalik, bolero rajut &amp; kargo low-rise</p>
        </a>
      </div>

      <!-- Style 3: Oversize -->
      <div class="col">
        <a href="<?= site_url('catalog?style=' . ItemModel::STYLE_OVERSIZE) ?>" class="pt-card pt-style-card pt-group bg-surface d-flex flex-column h-100 p-2 p-sm-3 text-decoration-none">
          <div class="pt-photo mb-3 border border-charcoal-soft bg-white">
            <img src="<?= esc(item_image_url('uploads/items/washed-boxy-heavyweight-tee.jpg')) ?>" alt="Preloved Gaya Oversize" loading="lazy" class="pt-zoom-img">
            <span class="position-absolute top-0 start-0 m-2 font-mono-pt text-label-sm fw-bold px-2 py-1 text-uppercase pt-style-badge">Potongan Oversize</span>
          </div>
          <h3 class="text-headline-sm text-uppercase text-charcoal mb-1">Oversize</h3>
          <p class="text-body-sm text-gray-pt mb-0">Siluet boxy longgar, wide denim &amp; outer santai</p>
        </a>
      </div>

      <!-- Style 4: Sporty Casual -->
      <div class="col">
        <a href="<?= site_url('catalog?style=' . ItemModel::STYLE_SPORTY_CASUAL) ?>" class="pt-card pt-style-card pt-group bg-surface d-flex flex-column h-100 p-2 p-sm-3 text-decoration-none">
          <div class="pt-photo mb-3 border border-charcoal-soft bg-white">
            <img src="<?= esc(item_image_url('uploads/items/washed-tactical-parachute-pants.jpg')) ?>" alt="Preloved Gaya Sporty Casual" loading="lazy" class="pt-zoom-img">
            <span class="position-absolute top-0 start-0 m-2 font-mono-pt text-label-sm fw-bold px-2 py-1 text-uppercase pt-style-badge">Sporty Casual</span>
          </div>
          <h3 class="text-headline-sm text-uppercase text-charcoal mb-1">Sporty Casual</h3>
          <p class="text-body-sm text-gray-pt mb-0">Jaket windbreaker nilon, track pants &amp; topi sporty</p>
        </a>
      </div>

    </div>
  </div>
</section>

<!-- 4. PILIH SESUAI HARGA -->
<section id="shop-by-price" class="pt-section">
  <div class="container-xl px-3 px-sm-4">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 border-bottom border-charcoal-soft pb-3 mb-4">
      <div>
        <span class="d-inline-block bg-charcoal text-accent px-2 py-1 font-mono-pt text-label-sm text-uppercase fw-bold">
          Sesuai Budget
        </span>
        <h2 class="text-headline-lg text-uppercase text-charcoal mt-2 mb-0">
          Pilih Sesuai Harga
        </h2>
      </div>
      <span class="text-mono-sm text-gray-pt">Mata Uang Rupiah (IDR)</span>
    </div>

    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-4">

      <!-- CARD 1: UNDER RP 100K -->
      <div class="col">
        <a href="<?= site_url('catalog?price=under100') ?>" class="pt-card pt-price-card d-flex flex-column justify-content-between h-100 p-4 text-decoration-none">
          <div>
            <div class="d-flex align-items-center justify-content-between mb-3">
              <span class="pt-price-badge font-mono-pt text-label-sm fw-bold px-2 py-1 text-uppercase">
                Hemat
              </span>
              <span class="pt-price-count text-mono-sm text-gray-pt"><?= esc((string) ($priceCounts['under100'] ?? 0)) ?> item</span>
            </div>
            <h3 class="text-headline-sm text-charcoal text-uppercase mb-2">
              Di Bawah Rp100rb
            </h3>
            <p class="text-body-sm text-gray-pt mb-4">
              Temuan thrift ramah kantong: baby tee terkurasi, aksesori unik, kalung choker &amp; atasan ringan.
            </p>
          </div>
          <div class="pt-price-footer pt-3 border-top border-charcoal-soft d-flex align-items-center justify-content-between">
            <span class="pt-price-cta text-mono-sm text-charcoal text-uppercase fw-semibold">Serbu Sekarang</span>
            <span class="material-symbols-outlined pt-price-arrow text-gray-pt">arrow_forward</span>
          </div>
        </a>
      </div>

      <!-- CARD 2: RP 100K - RP 200K -->
      <div class="col">
        <a href="<?= site_url('catalog?price=100-200') ?>" class="pt-card pt-price-card d-flex flex-column justify-content-between h-100 p-4 text-decoration-none">
          <div>
            <div class="d-flex align-items-center justify-content-between mb-3">
              <span class="pt-price-badge font-mono-pt text-label-sm fw-bold px-2 py-1 text-uppercase">Rentang 02</span>
              <span class="pt-price-count text-mono-sm text-gray-pt"><?= esc((string) ($priceCounts['100-200'] ?? 0)) ?> item</span>
            </div>
            <h3 class="text-headline-sm text-charcoal text-uppercase mb-2">Rp100rb - 200rb</h3>
            <p class="text-body-sm text-gray-pt mb-4">
              Andalan harian: bolero distressed, atasan rajut, rok mini &amp; tas bahu nilon.
            </p>
          </div>
          <div class="pt-price-footer pt-3 border-top border-charcoal-soft d-flex align-items-center justify-content-between">
            <span class="pt-price-cta text-mono-sm text-charcoal text-uppercase fw-semibold">Lihat Pilihan</span>
            <span class="material-symbols-outlined pt-price-arrow text-gray-pt">arrow_forward</span>
          </div>
        </a>
      </div>

      <!-- CARD 3: RP 200K - RP 350K -->
      <div class="col">
        <a href="<?= site_url('catalog?price=200-350') ?>" class="pt-card pt-price-card d-flex flex-column justify-content-between h-100 p-4 text-decoration-none">
          <div>
            <div class="d-flex align-items-center justify-content-between mb-3">
              <span class="pt-price-badge font-mono-pt text-label-sm fw-bold px-2 py-1 text-uppercase">Rentang 03</span>
              <span class="pt-price-count text-mono-sm text-gray-pt"><?= esc((string) ($priceCounts['200-350'] ?? 0)) ?> item</span>
            </div>
            <h3 class="text-headline-sm text-charcoal text-uppercase mb-2">Rp200rb - 350rb</h3>
            <p class="text-body-sm text-gray-pt mb-4">
              Siluet statement: celana kargo parasut, rajut layer, baggy denim &amp; rok moto.
            </p>
          </div>
          <div class="pt-price-footer pt-3 border-top border-charcoal-soft d-flex align-items-center justify-content-between">
            <span class="pt-price-cta text-mono-sm text-charcoal text-uppercase fw-semibold">Lihat Pilihan</span>
            <span class="material-symbols-outlined pt-price-arrow text-gray-pt">arrow_forward</span>
          </div>
        </a>
      </div>

      <!-- CARD 4: OVER RP 350K -->
      <div class="col">
        <a href="<?= site_url('catalog?price=over350') ?>" class="pt-card pt-price-card d-flex flex-column justify-content-between h-100 p-4 text-decoration-none">
          <div>
            <div class="d-flex align-items-center justify-content-between mb-3">
              <span class="pt-price-badge font-mono-pt text-label-sm fw-bold px-2 py-1 text-uppercase">Koleksi Langka</span>
              <span class="pt-price-count text-mono-sm text-gray-pt"><?= esc((string) ($priceCounts['over350'] ?? 0)) ?> item</span>
            </div>
            <h3 class="text-headline-sm text-charcoal text-uppercase mb-2">Di Atas Rp350rb</h3>
            <p class="text-body-sm text-gray-pt mb-4">
              Incaran kolektor: heavy shacket dekonstruksi, boots platform moto &amp; jaket kulit vintage.
            </p>
          </div>
          <div class="pt-price-footer pt-3 border-top border-charcoal-soft d-flex align-items-center justify-content-between">
            <span class="pt-price-cta text-mono-sm text-charcoal text-uppercase fw-semibold">Lihat Pilihan</span>
            <span class="material-symbols-outlined pt-price-arrow text-gray-pt">arrow_forward</span>
          </div>
        </a>
      </div>

    </div>
  </div>
</section>

<!-- 5. KOLEKSI TERBARU (SCROLL-SNAP CAROUSEL — LATEST 8 ITEMS) -->
<section id="fresh-drops" class="pt-section bg-white border-top border-bottom border-charcoal-soft">
  <div class="container-xl px-3 px-sm-4">

    <div class="d-flex flex-column flex-sm-row align-items-sm-end justify-content-between mb-4 gap-3">
      <div>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
          <span class="bg-accent text-charcoal text-mono-sm fw-bold px-2 py-1 text-uppercase">
            Stok Real-Time
          </span>
          <span class="text-gray-pt text-mono-sm">Arahkan kursor untuk lihat foto alternatif</span>
        </div>
        <h2 class="text-display-md text-uppercase text-charcoal mb-0">
          Koleksi Terbaru
        </h2>
      </div>

      <div class="d-flex align-items-center gap-3">
        <span class="text-mono-sm text-gray-pt d-none d-sm-inline">1 Item = 1 Stok</span>
        <div class="d-flex align-items-center gap-2">
          <button type="button" id="drops-prev-btn" aria-label="Koleksi sebelumnya" class="btn btn-pt btn-pt-icon border-charcoal-soft">
            <span class="material-symbols-outlined text-body-md">arrow_back</span>
          </button>
          <button type="button" id="drops-next-btn" aria-label="Koleksi berikutnya" class="btn btn-pt btn-pt-primary btn-pt-icon">
            <span class="material-symbols-outlined text-body-md">arrow_forward</span>
          </button>
        </div>
      </div>
    </div>

    <div id="fresh-drops-track" class="pt-drops-track custom-scrollbar">
      <?php foreach ($freshDrops as $dropItem): ?>
        <div class="pt-drops-slide">
          <?= view('partials/product_card', ['item' => $dropItem]) ?>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="mt-5 text-center">
      <a href="<?= site_url('catalog') ?>" class="btn btn-pt btn-pt-primary px-4 py-3 text-label-md fw-bold d-inline-flex align-items-center gap-2 text-decoration-none">
        <span>Jelajahi Semua <?= esc((string) $totalVault) ?> Koleksi Katalog</span>
        <span class="material-symbols-outlined text-body-sm">arrow_forward</span>
      </a>
    </div>

  </div>
</section>

<!-- 6. POLICY & STORE INFO HIGHLIGHT (Jangan Sampai Keduluan!) -->
<section id="policy-info" class="pt-section">
  <div class="container-xl px-3 px-sm-4">
    <div class="bg-charcoal text-white p-4 p-sm-5 border border-charcoal">
      <div class="row g-4 align-items-center">

        <div class="col-12 col-lg-8">
          <div class="d-inline-flex align-items-center gap-2 bg-accent bg-opacity-25 border border-accent px-2 py-1 text-accent text-mono-sm text-uppercase mb-3">
            <span class="pt-ping-dot"></span>
            <span>Aturan Belanja: Jangan Sampai Keduluan!</span>
          </div>
          <h3 class="text-headline-lg text-uppercase text-white mb-3">
            Cara Kerja Stok 1-of-1 di PocketThrift
          </h3>
          <p class="text-body-md text-white text-opacity-75 mb-0" style="max-width: 640px;">
            Memasukkan barang ke tas <strong class="text-white">belum</strong> mengunci stok. Karena setiap item preloved hanya tersedia 1 unit, produk tetap bisa diambil pembeli lain sampai kamu memulai checkout. Begitu checkout dimulai, item dikunci khusus untukmu selama 15 menit — jika belum dibayar, stok otomatis kembali tersedia di katalog.
          </p>
        </div>

        <div class="col-12 col-lg-4 d-flex flex-column flex-sm-row flex-lg-column gap-3">
          <a href="<?= site_url('catalog?available=1') ?>" class="btn btn-pt btn-pt-accent py-3 text-label-md fw-bold text-center text-decoration-none">
            Lihat Stok Tersedia
          </a>
          <a href="<?= site_url('catalog?category=adopted') ?>" class="btn btn-pt py-3 text-label-md fw-bold text-white border border-white border-opacity-25 text-center text-decoration-none">
            Lihat Arsip Terjual
          </a>
        </div>

      </div>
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
