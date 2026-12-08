<?php
use App\Models\ItemModel;

$itemId      = (int) $item['id'];
$status      = $item['status'] ?? ItemModel::STATUS_AVAILABLE;
$isAvailable = $status === ItemModel::STATUS_AVAILABLE;
$isBooked    = $status === ItemModel::STATUS_BOOKED;
$isSold      = $status === ItemModel::STATUS_SOLD;

$styleLabel = ItemModel::styleLabel((string) ($item['style'] ?? ''));
$condLabel  = ItemModel::conditionLabel((string) ($item['condition_grade'] ?? ''));
$mainPhoto  = $gallery[0]['url'] ?? item_image_url($item['image_front'] ?? null);

$chestCm    = ! empty($item['measure_chest_cm']) ? (int) $item['measure_chest_cm'] : null;
$lengthCm   = ! empty($item['measure_length_cm']) ? (int) $item['measure_length_cm'] : null;
$shoulderCm = ! empty($item['measure_shoulder_cm']) ? (int) $item['measure_shoulder_cm'] : null;

$bookedMinutesLeft = null;
if ($isBooked && ! empty($item['booked_until'])) {
    $diff = strtotime((string) $item['booked_until']) - time();
    if ($diff > 0) {
        $bookedMinutesLeft = (int) ceil($diff / 60);
    }
}
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<!-- BREADCRUMBS & LIVE ITEM CONTEXT -->
<div class="bg-pure-white border-b border-charcoal/15 py-3 px-4 sm:px-6 lg:px-8">
  <div class="max-w-7xl mx-auto flex flex-col sm:flex-row sm:items-center justify-between gap-2">
    <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 font-mono text-mono-sm text-charcoal/70 uppercase">
      <a href="<?= site_url('/') ?>" class="hover:text-charcoal transition-colors">Beranda</a>
      <span>/</span>
      <a href="<?= site_url('catalog') ?>" class="hover:text-charcoal transition-colors">Semua Katalog</a>
      <?php if (! empty($item['category_slug']) && ! empty($item['category_name'])): ?>
        <span>/</span>
        <a href="<?= site_url('catalog?category=' . urlencode((string) $item['category_slug'])) ?>" class="hover:text-charcoal transition-colors">
          <?= esc($item['category_name']) ?>
        </a>
      <?php endif; ?>
      <span>/</span>
      <span class="text-charcoal font-bold">Item #<?= esc($item['sku']) ?></span>
    </nav>

    <div class="flex items-center gap-3 font-mono text-mono-sm">
      <?php if ($isAvailable): ?>
        <span class="inline-flex items-center gap-1.5 text-charcoal font-semibold uppercase">
          <span class="w-2 h-2 bg-accent rounded-full animate-ping"></span>
          <span>Tersedia 1 Unit · Siapa Cepat Dia Dapat</span>
        </span>
      <?php elseif ($isBooked): ?>
        <span class="inline-flex items-center gap-1.5 text-charcoal/80 font-semibold uppercase">
          <span class="w-2 h-2 bg-medium-gray rounded-full"></span>
          <span>Dibooking<?= $bookedMinutesLeft !== null ? ' (' . $bookedMinutesLeft . 'm Lagi)' : '' ?></span>
        </span>
      <?php else: ?>
        <span class="inline-flex items-center gap-1.5 text-charcoal/70 font-semibold uppercase">
          <span>Arsip Terjual</span>
        </span>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- MAIN PRODUCT DETAIL VIEW -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full">

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">

    <!-- LEFT COLUMN: LARGE PHOTO GALLERY WITH THUMBNAILS -->
    <div class="lg:col-span-7 flex flex-col gap-4">

      <div class="relative w-full aspect-[3/4] bg-pure-white border border-charcoal/20 overflow-hidden shadow-sm <?= $isSold ? 'opacity-80 grayscale-[30%]' : '' ?>">
        <img id="main-gallery-image"
             src="<?= esc($mainPhoto) ?>"
             alt="<?= esc($item['name']) ?>"
             class="w-full h-full object-cover object-center transition-opacity duration-200">

        <?php if ($isSold): ?>
          <div class="absolute inset-0 bg-charcoal/40 flex items-center justify-center p-4 pointer-events-none">
            <div class="border-2 border-pure-white text-pure-white font-headline text-display-md-mobile sm:text-display-md font-extrabold uppercase tracking-widest px-6 py-3 rotate-[-10deg] shadow-md text-center bg-charcoal/60">
              TERJUAL
            </div>
          </div>
        <?php endif; ?>

        <!-- 1-of-1 Scarcity Badge Overlay -->
        <div class="absolute top-4 left-4 z-10 flex flex-col gap-1.5">
          <span class="bg-charcoal text-pure-white font-mono text-label-sm font-bold px-3 py-1 uppercase tracking-widest border border-charcoal shadow-sm">
            Stok Tunggal 1-of-1
          </span>
          <?php if ($isBooked): ?>
            <span class="bg-medium-gray text-pure-white font-mono text-label-sm font-bold px-3 py-1 uppercase tracking-widest border border-charcoal/40">
              Dibooking<?= $bookedMinutesLeft !== null ? ' (' . $bookedMinutesLeft . 'm Lagi)' : '' ?>
            </span>
          <?php elseif ($isAvailable): ?>
            <span class="bg-accent text-charcoal font-headline text-label-sm font-extrabold px-3 py-1 uppercase tracking-widest border border-charcoal shadow-sm">
              Pilihan Drop 04
            </span>
          <?php endif; ?>
        </div>

        <!-- Quick Action Buttons on Photo -->
        <div class="absolute top-4 right-4 z-10 flex flex-col gap-2">
          <button type="button"
                  data-wishlist-btn
                  data-item-id="<?= $itemId ?>"
                  aria-pressed="false"
                  aria-label="Simpan <?= esc($item['name']) ?> ke wishlist"
                  class="w-10 h-10 bg-pure-white hover:bg-accent border border-charcoal/30 flex items-center justify-center text-charcoal transition-colors shadow-sm">
            <span class="material-symbols-outlined text-body-lg">favorite</span>
          </button>
          <button type="button"
                  id="btn-open-zoom"
                  aria-label="Perbesar Foto"
                  class="w-10 h-10 bg-pure-white hover:bg-light-gray border border-charcoal/30 flex items-center justify-center text-charcoal transition-colors shadow-sm">
            <span class="material-symbols-outlined text-body-lg">zoom_in</span>
          </button>
        </div>

        <?php if (! empty($item['garment_type'])): ?>
          <div class="absolute bottom-4 left-4 z-10 bg-pure-white/95 border border-charcoal/20 px-3 py-1 font-mono text-label-sm text-charcoal uppercase">
            <?= esc($item['garment_type']) ?> · Ukuran <?= esc($item['size']) ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- Thumbnail Strip -->
      <?php if (count($gallery) > 1): ?>
        <div class="grid grid-cols-4 gap-3 sm:gap-4">
          <?php foreach ($gallery as $idx => $photo): ?>
            <button type="button"
                    data-gallery-thumb
                    data-src="<?= esc($photo['url']) ?>"
                    class="thumb-btn relative aspect-[3/4] bg-pure-white overflow-hidden p-0.5 focus:outline-none focus-visible:ring-2 focus-visible:ring-charcoal transition-all <?= $idx === 0 ? 'active border-2 border-charcoal' : 'border border-charcoal/30 hover:border-charcoal' ?>">
              <img src="<?= esc($photo['url']) ?>" alt="<?= esc($item['name'] . ' — ' . $photo['label']) ?>" loading="lazy" class="w-full h-full object-cover">
              <span class="absolute bottom-1 right-1 bg-charcoal text-pure-white font-mono text-[9px] px-1 uppercase"><?= esc($photo['label']) ?></span>
            </button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    </div>

    <!-- RIGHT COLUMN: PRODUCT INFO PANEL -->
    <div class="lg:col-span-5 bg-pure-white border border-charcoal/20 p-6 sm:p-8 flex flex-col justify-between space-y-6">

      <div>
        <!-- Top Badges & SKU -->
        <div class="flex flex-wrap items-center justify-between gap-2 font-mono text-mono-sm mb-3">
          <div class="flex items-center gap-1.5">
            <?php if (! empty($item['category_name'])): ?>
              <a href="<?= site_url('catalog?category=' . urlencode((string) $item['category_slug'])) ?>" class="bg-charcoal text-accent px-2 py-0.5 font-bold uppercase tracking-wider text-label-sm hover:bg-accent hover:text-charcoal transition-colors">
                <?= esc($item['category_name']) ?>
              </a>
            <?php endif; ?>
            <a href="<?= site_url('catalog?style=' . urlencode((string) $item['style'])) ?>" class="bg-light-surface text-charcoal border border-charcoal/30 px-2 py-0.5 font-bold uppercase tracking-wider text-label-sm hover:border-charcoal transition-colors">
              <?= esc($styleLabel) ?>
            </a>
          </div>
          <span class="text-charcoal/70 uppercase">SKU: <?= esc($item['sku']) ?></span>
        </div>

        <!-- Product Name -->
        <h1 class="font-headline font-extrabold text-display-md-mobile sm:text-display-md text-charcoal uppercase tracking-tight leading-tight">
          <?= esc($item['name']) ?>
        </h1>

        <?php if (! empty($item['description'])): ?>
          <p class="font-body text-body-md text-charcoal/80 mt-2">
            <?= esc($item['description']) ?>
          </p>
        <?php endif; ?>

        <!-- Price in Rupiah -->
        <div class="mt-4 flex items-center gap-3">
          <span class="font-mono text-display-md-mobile sm:text-display-md font-bold tracking-tight <?= $isSold ? 'text-charcoal/50 line-through' : 'text-charcoal' ?>">
            <?= esc(rupiah((int) $item['price'])) ?>
          </span>
          <span class="bg-accent text-charcoal font-headline text-label-sm font-extrabold px-2 py-0.5 uppercase tracking-wider">
            Koleksi 1-of-1
          </span>
        </div>

        <!-- Availability Status Panel -->
        <div class="mt-5 p-4 bg-light-surface border border-charcoal/20 space-y-2">
          <div class="flex items-center justify-between">
            <span class="font-mono text-label-sm uppercase font-bold text-charcoal">Status:</span>
            <div>
              <?php if ($isAvailable): ?>
                <span class="bg-charcoal text-pure-white font-mono text-label-sm px-2.5 py-1 uppercase tracking-wider font-bold inline-flex items-center gap-1.5 border border-charcoal">
                  <span class="w-1.5 h-1.5 bg-accent rounded-full animate-ping"></span>
                  <span>Tersedia (Siap Dikirim)</span>
                </span>
              <?php elseif ($isBooked): ?>
                <span class="bg-medium-gray text-pure-white font-mono text-label-sm px-2.5 py-1 uppercase tracking-wider font-bold inline-flex items-center gap-1.5 border border-charcoal/40">
                  <span class="material-symbols-outlined text-body-sm">schedule</span>
                  <span>Dibooking<?= $bookedMinutesLeft !== null ? ' (' . $bookedMinutesLeft . 'm Lagi)' : '' ?></span>
                </span>
              <?php else: ?>
                <span class="bg-charcoal text-pure-white font-headline text-label-sm font-extrabold px-3 py-1 uppercase tracking-widest border border-charcoal">
                  Terjual
                </span>
              <?php endif; ?>
            </div>
          </div>
          <p class="font-body text-body-sm text-charcoal/80">
            <?php if ($isAvailable): ?>
              Hanya ada <strong>1 unit</strong>. Memasukkan ke tas belum mengunci stok — siapa cepat bayar, dia yang dapat.
            <?php elseif ($isBooked): ?>
              Pembeli lain sedang mengunci item ini dalam sesi checkout 15 menit. Jika tidak diselesaikan, item otomatis kembali tersedia.
            <?php else: ?>
              Item 1-of-1 ini sudah terjual dan tersimpan permanen di arsip koleksi PocketThrift.
            <?php endif; ?>
          </p>
        </div>

        <!-- Garment Measurements -->
        <div class="mt-6 border-t border-charcoal/15 pt-5">
          <div class="flex items-center justify-between mb-3">
            <h2 class="font-headline font-extrabold text-label-lg uppercase tracking-wider text-charcoal">
              Detail Ukuran Pakaian
            </h2>
            <span class="font-mono text-mono-sm text-charcoal/70 uppercase">Diukur Mendatar (cm)</span>
          </div>

          <div class="grid grid-cols-2 gap-3 font-mono text-body-sm mb-3">
            <div class="p-3 bg-light-surface border border-charcoal/20 flex flex-col justify-between">
              <span class="text-charcoal/70 text-label-sm uppercase">Lebar Dada:</span>
              <div class="mt-1 flex items-baseline gap-1">
                <?php if ($chestCm !== null): ?>
                  <span class="font-bold text-headline-sm text-charcoal"><?= esc((string) $chestCm) ?></span>
                  <span class="text-label-sm text-charcoal/80">cm (LD <?= esc((string) ($chestCm * 2)) ?>)</span>
                <?php else: ?>
                  <span class="font-bold text-body-md text-charcoal/70">—</span>
                <?php endif; ?>
              </div>
            </div>

            <div class="p-3 bg-light-surface border border-charcoal/20 flex flex-col justify-between">
              <span class="text-charcoal/70 text-label-sm uppercase">Panjang Baju:</span>
              <div class="mt-1 flex items-baseline gap-1">
                <?php if ($lengthCm !== null): ?>
                  <span class="font-bold text-headline-sm text-charcoal"><?= esc((string) $lengthCm) ?></span>
                  <span class="text-label-sm text-charcoal/80">cm</span>
                <?php else: ?>
                  <span class="font-bold text-body-md text-charcoal/70">—</span>
                <?php endif; ?>
              </div>
            </div>

            <div class="p-3 bg-light-surface border border-charcoal/20 flex flex-col justify-between">
              <span class="text-charcoal/70 text-label-sm uppercase">Lebar Bahu:</span>
              <div class="mt-1 flex items-baseline gap-1">
                <?php if ($shoulderCm !== null): ?>
                  <span class="font-bold text-body-lg text-charcoal"><?= esc((string) $shoulderCm) ?></span>
                  <span class="text-label-sm text-charcoal/80">cm</span>
                <?php else: ?>
                  <span class="font-bold text-body-md text-charcoal/70">—</span>
                <?php endif; ?>
              </div>
            </div>

            <div class="p-3 bg-light-surface border border-charcoal/20 flex flex-col justify-between">
              <span class="text-charcoal/70 text-label-sm uppercase">Ukuran Tag:</span>
              <div class="mt-1 flex items-baseline gap-1">
                <span class="font-bold text-body-lg text-charcoal"><?= esc($item['size']) ?></span>
              </div>
            </div>
          </div>
        </div>

        <!-- Curator Condition Note -->
        <div class="mt-6 border-t border-charcoal/15 pt-5">
          <h2 class="font-headline font-extrabold text-label-lg uppercase tracking-wider text-charcoal mb-2">
            Catatan Kurator &amp; Kondisi
          </h2>
          <div class="p-3.5 bg-light-surface border border-charcoal/20 space-y-1.5 font-body text-body-sm text-charcoal/85">
            <div class="flex items-center gap-2 font-mono text-label-sm font-bold uppercase text-charcoal">
              <span class="text-accent bg-charcoal px-2 py-0.5"><?= esc($condLabel) ?></span>
              <span>Sudah Dicek &amp; Disterilkan</span>
            </div>
            <p><?= esc($item['condition_note']) ?></p>
          </div>
        </div>

      </div>

      <!-- ACTION AREA BY STATUS -->
      <div class="border-t border-charcoal/20 pt-6 space-y-3">
        <?php if ($isAvailable): ?>
          <div class="grid grid-cols-2 gap-3">
            <button type="button"
                    id="btn-add-to-bag"
                    data-item-id="<?= $itemId ?>"
                    class="w-full bg-pure-white hover:bg-light-gray text-charcoal border-2 border-charcoal py-3 px-3 font-headline font-extrabold uppercase text-label-sm tracking-wider transition-colors inline-flex items-center justify-center gap-1.5 focus-visible:ring-2 focus-visible:ring-charcoal">
              <span class="material-symbols-outlined text-body-md">shopping_bag</span>
              <span class="whitespace-nowrap">Tambah ke Tas</span>
            </button>

            <button type="button"
                    id="btn-checkout-now"
                    data-item-id="<?= $itemId ?>"
                    class="w-full bg-accent text-charcoal hover:bg-charcoal hover:text-pure-white border-2 border-charcoal py-3 px-3 font-headline font-extrabold uppercase text-label-sm tracking-wider transition-colors inline-flex items-center justify-center gap-1.5 shadow-sm focus-visible:ring-2 focus-visible:ring-charcoal">
              <span class="whitespace-nowrap">Checkout Sekarang</span>
              <span class="material-symbols-outlined text-body-md">arrow_forward</span>
            </button>
          </div>
        <?php elseif ($isBooked): ?>
          <button type="button"
                  disabled
                  data-item-id="<?= $itemId ?>"
                  class="w-full bg-medium-gray/30 text-charcoal/70 border-2 border-medium-gray py-4 px-6 font-headline font-extrabold uppercase text-label-md tracking-wider cursor-not-allowed inline-flex items-center justify-center gap-2">
            <span class="material-symbols-outlined text-body-md">schedule</span>
            <span>Dibooking — sedang dicheckout pembeli lain</span>
          </button>
        <?php else: ?>
          <div class="space-y-3">
            <button type="button"
                    disabled
                    data-item-id="<?= $itemId ?>"
                    class="w-full bg-light-surface text-charcoal/50 border-2 border-charcoal/30 py-4 px-6 font-headline font-extrabold uppercase text-label-lg tracking-widest cursor-not-allowed inline-flex items-center justify-center gap-2">
              <span class="material-symbols-outlined text-body-md">lock</span>
              <span>Terjual Habis</span>
            </button>
            <a href="<?= site_url('catalog?style=' . urlencode((string) $item['style']) . '&available=1') ?>" class="w-full bg-charcoal text-pure-white hover:bg-accent hover:text-charcoal border-2 border-charcoal py-3 px-4 font-headline font-bold uppercase text-label-md tracking-wider transition-colors inline-flex items-center justify-center gap-2">
              <span>Lihat koleksi serupa di <?= esc($styleLabel) ?></span>
              <span class="material-symbols-outlined text-body-sm">arrow_forward</span>
            </a>
          </div>
        <?php endif; ?>
      </div>

    </div>

  </div>

  <!-- TIPS STYLING & IDE OUTFIT (HIDDEN WHEN EMPTY) -->
  <?php if (! empty($stylingCards)): ?>
    <section class="mt-16 bg-pure-white border border-charcoal/20 p-8 sm:p-12">
      <div class="border-b border-charcoal/20 pb-4 mb-8 flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
          <span class="inline-block bg-charcoal text-accent px-2 py-0.5 font-mono text-label-sm uppercase tracking-widest font-bold mb-1">
            Inspirasi Padu Padan
          </span>
          <h2 class="font-headline font-extrabold text-headline-lg uppercase text-charcoal tracking-wide">
            Tips Styling &amp; Ide Outfit
          </h2>
        </div>
        <span class="font-mono text-mono-sm text-charcoal/70">Rekomendasi Gaya Korean Acubi Streetech</span>
      </div>

      <div class="grid grid-cols-1 <?= count($stylingCards) === 3 ? 'md:grid-cols-3' : (count($stylingCards) === 2 ? 'md:grid-cols-2' : 'md:grid-cols-1') ?> gap-6 items-stretch">
        <?php foreach ($stylingCards as $idx => $card): ?>
          <div class="bg-light-surface border border-charcoal/20 p-6 flex flex-col justify-between">
            <div>
              <span class="inline-block bg-charcoal text-pure-white font-mono text-label-sm px-2 py-0.5 uppercase tracking-wider mb-3">
                Gaya <?= sprintf('%02d', $idx + 1) ?>
              </span>
              <h3 class="font-headline font-extrabold text-headline-sm uppercase text-charcoal mb-2">
                <?= esc($card['title']) ?>
              </h3>
              <p class="font-body text-body-sm text-charcoal/80 leading-relaxed mb-4">
                <?= esc($card['tip']) ?>
              </p>
            </div>
            <div class="pt-4 border-t border-charcoal/15 flex items-center justify-between font-mono text-mono-sm">
              <span class="text-charcoal/70 uppercase">Gaya: <?= esc($styleLabel) ?></span>
              <span class="text-charcoal font-bold">Kurasi 1-of-1</span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <!-- MUNGKIN KAMU JUGA SUKA -->
  <?php if (! empty($relatedItems)): ?>
    <section class="mt-16 bg-pure-white border border-charcoal/20 p-8 sm:p-12">
      <div class="border-b border-charcoal/20 pb-4 mb-8 flex items-center justify-between">
        <div>
          <span class="inline-block bg-charcoal text-accent px-2 py-0.5 font-mono text-label-sm uppercase tracking-widest font-bold mb-1">
            Pilihan Senada
          </span>
          <h2 class="font-headline font-extrabold text-headline-lg uppercase text-charcoal tracking-wide">
            Mungkin Kamu Juga Suka
          </h2>
        </div>
        <a href="<?= site_url('catalog') ?>" class="font-headline text-label-md uppercase tracking-wider text-charcoal hover:text-accent font-bold flex items-center gap-1 transition-colors">
          Lihat Semua Katalog <span class="material-symbols-outlined text-body-sm">north_east</span>
        </a>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <?php foreach ($relatedItems as $relItem): ?>
          <?= view('partials/product_card', ['item' => $relItem]) ?>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

</div>

<!-- ZOOM LIGHTBOX MODAL -->
<div id="zoom-modal" role="dialog" aria-modal="true" aria-label="Foto produk diperbesar" class="fixed inset-0 z-50 bg-charcoal/85 hidden flex items-center justify-center p-4">
  <div class="relative max-w-2xl w-full bg-pure-white border-2 border-charcoal p-2">
    <button type="button" id="btn-close-zoom" aria-label="Tutup perbesaran foto" class="absolute top-4 right-4 z-10 w-10 h-10 bg-charcoal text-pure-white hover:bg-accent hover:text-charcoal flex items-center justify-center transition-colors">
      <span class="material-symbols-outlined text-body-lg">close</span>
    </button>
    <img id="zoom-modal-image" src="<?= esc($mainPhoto) ?>" alt="<?= esc($item['name']) ?> diperbesar" class="w-full max-h-[82vh] object-contain bg-light-surface">
  </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
  (function () {
    const mainImg = document.getElementById('main-gallery-image');
    const zoomModal = document.getElementById('zoom-modal');
    const zoomImg = document.getElementById('zoom-modal-image');
    const openZoomBtn = document.getElementById('btn-open-zoom');
    const closeZoomBtn = document.getElementById('btn-close-zoom');

    document.querySelectorAll('[data-gallery-thumb]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const src = btn.getAttribute('data-src');
        if (!src || !mainImg) return;
        mainImg.style.opacity = '0.5';
        setTimeout(function () {
          mainImg.src = src;
          mainImg.style.opacity = '1';
          if (zoomImg) zoomImg.src = src;
        }, 120);

        document.querySelectorAll('[data-gallery-thumb]').forEach(function (b) {
          b.classList.remove('active', 'border-2', 'border-charcoal');
          b.classList.add('border', 'border-charcoal/30');
        });
        btn.classList.add('active', 'border-2', 'border-charcoal');
        btn.classList.remove('border', 'border-charcoal/30');
      });
    });

    if (openZoomBtn && zoomModal) {
      openZoomBtn.addEventListener('click', function () {
        if (zoomImg && mainImg) zoomImg.src = mainImg.src;
        zoomModal.classList.remove('hidden');
      });
    }

    if (closeZoomBtn && zoomModal) {
      closeZoomBtn.addEventListener('click', function () {
        zoomModal.classList.add('hidden');
      });
      zoomModal.addEventListener('click', function (e) {
        if (e.target === zoomModal) zoomModal.classList.add('hidden');
      });
    }

    const addBtn = document.getElementById('btn-add-to-bag');
    const checkoutBtn = document.getElementById('btn-checkout-now');
    const isLoggedIn = <?= json_encode((bool) session()->get('user')) ?>;
    const itemPreview = <?= json_encode([
        'id'              => $itemId,
        'name'            => $item['name'],
        'description'     => $item['description'] ?? '',
        'size'            => $item['size'],
        'garment_type'    => $item['garment_type'] ?? '',
        'price'           => (int) $item['price'],
        'price_formatted' => rupiah((int) $item['price']),
        'image_url'       => $mainPhoto,
    ]) ?>;

    if (addBtn) {
      addBtn.addEventListener('click', async function () {
        const itemId = Number(addBtn.getAttribute('data-item-id'));
        if (!itemId || !window.pocketCartAdd) return;
        addBtn.disabled = true;
        try {
          const data = await window.pocketCartAdd(itemId);
          window.showPocketToast && window.showPocketToast(data.message || 'Tas diperbarui');
        } catch (err) {
          window.showPocketToast && window.showPocketToast('Gagal menambahkan ke tas');
        } finally {
          addBtn.disabled = false;
        }
      });
    }

    if (checkoutBtn) {
      checkoutBtn.addEventListener('click', async function () {
        const itemId = Number(checkoutBtn.getAttribute('data-item-id'));
        if (!itemId) return;

        if (!isLoggedIn) {
          try {
            const data = await window.pocketCartAdd(itemId);
            if (!data.ok) {
              window.showPocketToast && window.showPocketToast(data.message || 'Item tidak tersedia');
              return;
            }
          } catch (err) {
            // Proceed to login modal even if bag call had transient issue
          }
          window.openLoginModal && window.openLoginModal('/cart', itemPreview);
          return;
        }

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = <?= json_encode(site_url('checkout/start')) ?>;

        const csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = <?= json_encode(csrf_token()) ?>;
        csrfInput.value = window.getCsrfToken ? window.getCsrfToken() : '';

        const itemInput = document.createElement('input');
        itemInput.type = 'hidden';
        itemInput.name = 'item_id';
        itemInput.value = String(itemId);

        form.appendChild(csrfInput);
        form.appendChild(itemInput);
        document.body.appendChild(form);
        form.submit();
      });
    }
  })();
</script>
<?= $this->endSection() ?>
