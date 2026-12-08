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
<div class="bg-white border-bottom border-charcoal-soft py-2">
  <div class="container-xl px-3 px-sm-4 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
    <nav aria-label="Breadcrumb" class="d-flex flex-wrap align-items-center gap-2 text-mono-sm text-gray-pt text-uppercase">
      <a href="<?= site_url('/') ?>" class="text-decoration-none text-gray-pt pt-underline">Beranda</a>
      <span>/</span>
      <a href="<?= site_url('catalog') ?>" class="text-decoration-none text-gray-pt pt-underline">Semua Katalog</a>
      <?php if (! empty($item['category_slug']) && ! empty($item['category_name'])): ?>
        <span>/</span>
        <a href="<?= site_url('catalog?category=' . urlencode((string) $item['category_slug'])) ?>" class="text-decoration-none text-gray-pt pt-underline">
          <?= esc($item['category_name']) ?>
        </a>
      <?php endif; ?>
      <span>/</span>
      <span class="text-charcoal fw-bold">Item #<?= esc($item['sku']) ?></span>
    </nav>

    <div class="d-flex align-items-center gap-2 text-mono-sm">
      <?php if ($isAvailable): ?>
        <span class="d-inline-flex align-items-center gap-2 text-charcoal fw-semibold text-uppercase">
          <span class="pt-ping-dot"></span>
          <span>Tersedia 1 Unit · Siapa Cepat Dia Dapat</span>
        </span>
      <?php elseif ($isBooked): ?>
        <span class="d-inline-flex align-items-center gap-2 text-gray-pt fw-semibold text-uppercase">
          <span class="d-inline-block rounded-circle" style="width: 8px; height: 8px; background-color: var(--pt-gray);"></span>
          <span>Dibooking<?= $bookedMinutesLeft !== null ? ' (' . $bookedMinutesLeft . 'm Lagi)' : '' ?></span>
        </span>
      <?php else: ?>
        <span class="text-gray-pt fw-semibold text-uppercase">Arsip Terjual</span>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- MAIN PRODUCT DETAIL VIEW -->
<div class="container-xl px-3 px-sm-4 py-4">

  <div class="row g-4 g-lg-5 align-items-start">

    <!-- LEFT COLUMN: LARGE PHOTO GALLERY WITH THUMBNAILS -->
    <div class="col-12 col-lg-7 d-flex flex-column gap-3">

      <div class="pt-photo w-100 bg-white border border-charcoal-soft <?= $isSold ? 'pt-card-sold' : '' ?>">
        <img id="main-gallery-image"
             src="<?= esc($mainPhoto) ?>"
             alt="<?= esc($item['name']) ?>"
             class="w-100 h-100 object-fit-cover">

        <?php if ($isSold): ?>
          <div class="position-absolute top-0 start-0 end-0 bottom-0 d-flex align-items-center justify-content-center p-4 pe-none" style="background-color: rgba(20, 20, 20, 0.35);">
            <div class="pt-stamp fs-4 px-4 py-2 text-center">
              TERJUAL
            </div>
          </div>
        <?php endif; ?>

        <!-- 1-of-1 Scarcity Badge Overlay -->
        <div class="position-absolute top-0 start-0 m-3 z-1 d-flex flex-column align-items-start gap-1 pe-none">
          <span class="badge rounded-0 bg-charcoal text-white font-mono-pt text-label-sm fw-bold px-2 py-1 text-uppercase border border-charcoal">
            Stok Tunggal 1-of-1
          </span>
          <?php if ($isBooked): ?>
            <span class="pt-badge pt-badge-booked">
              Dibooking<?= $bookedMinutesLeft !== null ? ' (' . $bookedMinutesLeft . 'm Lagi)' : '' ?>
            </span>
          <?php elseif ($isAvailable): ?>
            <span class="badge rounded-0 bg-accent text-charcoal text-label-sm fw-bold px-2 py-1 text-uppercase border border-charcoal">
              Pilihan Drop 04
            </span>
          <?php endif; ?>
        </div>

        <!-- Quick Action Buttons on Photo -->
        <div class="position-absolute top-0 end-0 m-3 z-1 d-flex flex-column gap-2">
          <button type="button"
                  data-wishlist-btn
                  data-item-id="<?= $itemId ?>"
                  aria-pressed="false"
                  aria-label="Simpan <?= esc($item['name']) ?> ke wishlist"
                  class="btn btn-pt btn-pt-icon bg-white">
            <span class="material-symbols-outlined text-body-lg">favorite</span>
          </button>
          <button type="button"
                  id="btn-open-zoom"
                  aria-label="Perbesar Foto"
                  class="btn btn-pt btn-pt-icon bg-white">
            <span class="material-symbols-outlined text-body-lg">zoom_in</span>
          </button>
        </div>

        <?php if (! empty($item['garment_type'])): ?>
          <div class="position-absolute bottom-0 start-0 m-3 z-1 bg-white border border-charcoal-soft px-2 py-1 text-mono-sm text-charcoal text-uppercase">
            <?= esc($item['garment_type']) ?> · Ukuran <?= esc($item['size']) ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- Thumbnail Strip -->
      <?php if (count($gallery) > 1): ?>
        <div class="row row-cols-4 g-2 g-sm-3">
          <?php foreach ($gallery as $idx => $photo): ?>
            <div class="col">
              <button type="button"
                      data-gallery-thumb
                      data-src="<?= esc($photo['url']) ?>"
                      class="thumb-btn pt-photo w-100 p-0 bg-white position-relative <?= $idx === 0 ? 'active border border-2 border-charcoal' : 'border border-charcoal-soft' ?>">
                <img src="<?= esc($photo['url']) ?>" alt="<?= esc($item['name'] . ' — ' . $photo['label']) ?>" loading="lazy" class="w-100 h-100 object-fit-cover">
                <span class="position-absolute bottom-0 end-0 m-1 bg-charcoal text-white font-mono-pt px-1 text-uppercase" style="font-size: 9px;"><?= esc($photo['label']) ?></span>
              </button>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    </div>

    <!-- RIGHT COLUMN: PRODUCT INFO PANEL -->
    <div class="col-12 col-lg-5">
      <div class="bg-white border border-charcoal-soft p-4 p-sm-5 d-flex flex-column gap-4">

        <div>
          <!-- Top Badges & SKU -->
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 text-mono-sm mb-3">
            <div class="d-flex align-items-center gap-2">
              <?php if (! empty($item['category_name'])): ?>
                <a href="<?= site_url('catalog?category=' . urlencode((string) $item['category_slug'])) ?>" class="badge rounded-0 bg-charcoal text-accent px-2 py-1 fw-bold text-uppercase text-label-sm text-decoration-none">
                  <?= esc($item['category_name']) ?>
                </a>
              <?php endif; ?>
              <a href="<?= site_url('catalog?style=' . urlencode((string) $item['style'])) ?>" class="badge rounded-0 bg-surface text-charcoal border border-charcoal-soft px-2 py-1 fw-bold text-uppercase text-label-sm text-decoration-none">
                <?= esc($styleLabel) ?>
              </a>
            </div>
            <span class="text-gray-pt text-uppercase">SKU: <?= esc($item['sku']) ?></span>
          </div>

          <!-- Product Name -->
          <h1 class="text-display-md text-charcoal text-uppercase mb-2">
            <?= esc($item['name']) ?>
          </h1>

          <?php if (! empty($item['description'])): ?>
            <p class="text-body-md text-gray-pt mb-0">
              <?= esc($item['description']) ?>
            </p>
          <?php endif; ?>

          <!-- Price in Rupiah -->
          <div class="mt-3 d-flex flex-wrap align-items-center gap-2">
            <span class="font-mono-pt text-display-md fw-bold <?= $isSold ? 'text-gray-pt text-decoration-line-through' : 'text-charcoal' ?>">
              <?= esc(rupiah((int) $item['price'])) ?>
            </span>
            <span class="badge rounded-0 bg-accent text-charcoal text-label-sm fw-bold px-2 py-1 text-uppercase border border-charcoal">
              Koleksi 1-of-1
            </span>
          </div>

          <!-- Availability Status Panel -->
          <div class="mt-4 p-3 bg-surface border border-charcoal-soft">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
              <span class="text-mono-sm text-uppercase fw-bold text-charcoal">Status:</span>
              <div>
                <?php if ($isAvailable): ?>
                  <span class="pt-badge pt-badge-available">
                    <span>Tersedia (Siap Dikirim)</span>
                  </span>
                <?php elseif ($isBooked): ?>
                  <span class="pt-badge pt-badge-booked">
                    <span class="material-symbols-outlined text-body-sm">schedule</span>
                    <span>Dibooking<?= $bookedMinutesLeft !== null ? ' (' . $bookedMinutesLeft . 'm Lagi)' : '' ?></span>
                  </span>
                <?php else: ?>
                  <span class="pt-badge pt-badge-sold">Terjual</span>
                <?php endif; ?>
              </div>
            </div>
            <p class="text-body-sm text-charcoal mb-0">
              <?php if ($isAvailable): ?>
                Hanya ada <strong>1 unit</strong>. Memasukkan ke tas belum mengunci stok — siapa cepat bayar, dia yang dapat.
              <?php elseif ($isBooked): ?>
                Pembeli lain sedang mengunci item ini dalam sesi checkout 15 menit. Jika tidak diselesaikan, item otomatis kembali tersedia.
              <?php else: ?>
                Item 1-of-1 ini sudah terjual dan tersimpan permanen di arsip koleksi PocketThrift.
              <?php endif; ?>
            </p>
          </div>

          <!-- Garment Measurements (Bootstrap Table) -->
          <div class="mt-4 pt-4 border-top border-charcoal-soft">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <h2 class="text-label-lg text-uppercase text-charcoal fw-bold mb-0">
                Detail Ukuran Pakaian
              </h2>
              <span class="text-mono-sm text-gray-pt text-uppercase">Diukur Mendatar (cm)</span>
            </div>

            <div class="table-responsive">
              <table class="table table-sm table-bordered border-charcoal-soft font-mono-pt text-body-sm mb-0 align-middle">
                <tbody>
                  <tr>
                    <th scope="row" class="bg-surface text-gray-pt text-label-sm text-uppercase fw-semibold w-50 px-3 py-2">Lebar Dada</th>
                    <td class="px-3 py-2 fw-bold text-charcoal">
                      <?php if ($chestCm !== null): ?>
                        <?= esc((string) $chestCm) ?> cm <span class="text-gray-pt fw-normal">(LD <?= esc((string) ($chestCm * 2)) ?>)</span>
                      <?php else: ?>
                        —
                      <?php endif; ?>
                    </td>
                  </tr>
                  <tr>
                    <th scope="row" class="bg-surface text-gray-pt text-label-sm text-uppercase fw-semibold px-3 py-2">Panjang Baju</th>
                    <td class="px-3 py-2 fw-bold text-charcoal">
                      <?= $lengthCm !== null ? esc((string) $lengthCm) . ' cm' : '—' ?>
                    </td>
                  </tr>
                  <tr>
                    <th scope="row" class="bg-surface text-gray-pt text-label-sm text-uppercase fw-semibold px-3 py-2">Lebar Bahu</th>
                    <td class="px-3 py-2 fw-bold text-charcoal">
                      <?= $shoulderCm !== null ? esc((string) $shoulderCm) . ' cm' : '—' ?>
                    </td>
                  </tr>
                  <tr>
                    <th scope="row" class="bg-surface text-gray-pt text-label-sm text-uppercase fw-semibold px-3 py-2">Ukuran Tag</th>
                    <td class="px-3 py-2 fw-bold text-charcoal"><?= esc($item['size']) ?></td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Curator Condition Note -->
          <div class="mt-4 pt-4 border-top border-charcoal-soft">
            <h2 class="text-label-lg text-uppercase text-charcoal fw-bold mb-2">
              Catatan Kurator &amp; Kondisi
            </h2>
            <div class="p-3 bg-surface border border-charcoal-soft text-body-sm text-charcoal">
              <div class="d-flex flex-wrap align-items-center gap-2 text-mono-sm fw-bold text-uppercase mb-2">
                <span class="bg-charcoal text-accent px-2 py-1"><?= esc($condLabel) ?></span>
                <span>Sudah Dicek &amp; Disterilkan</span>
              </div>
              <p class="mb-0"><?= esc($item['condition_note']) ?></p>
            </div>
          </div>
        </div>

        <!-- ACTION AREA BY STATUS -->
        <div class="pt-3 border-top border-charcoal-soft">
          <?php if ($isAvailable): ?>
            <div class="row g-2">
              <div class="col-6">
                <button type="button"
                        id="btn-add-to-bag"
                        data-item-id="<?= $itemId ?>"
                        class="btn btn-pt btn-pt-outline w-100 py-3 px-2 d-inline-flex align-items-center justify-content-center gap-1 text-label-sm">
                  <span class="material-symbols-outlined text-body-md">shopping_bag</span>
                  <span class="text-nowrap">Tambah ke Tas</span>
                </button>
              </div>
              <div class="col-6">
                <button type="button"
                        id="btn-checkout-now"
                        data-item-id="<?= $itemId ?>"
                        class="btn btn-pt btn-pt-accent w-100 py-3 px-2 d-inline-flex align-items-center justify-content-center gap-1 text-label-sm">
                  <span class="text-nowrap">Checkout Sekarang</span>
                  <span class="material-symbols-outlined text-body-md">arrow_forward</span>
                </button>
              </div>
            </div>
          <?php elseif ($isBooked): ?>
            <button type="button"
                    disabled
                    data-item-id="<?= $itemId ?>"
                    class="btn btn-pt btn-pt-outline w-100 py-3 d-inline-flex align-items-center justify-content-center gap-2">
              <span class="material-symbols-outlined text-body-md">schedule</span>
              <span>Dibooking — sedang dicheckout pembeli lain</span>
            </button>
          <?php else: ?>
            <div class="d-flex flex-column gap-2">
              <button type="button"
                      disabled
                      data-item-id="<?= $itemId ?>"
                      class="btn btn-pt btn-pt-outline w-100 py-3 d-inline-flex align-items-center justify-content-center gap-2">
                <span class="material-symbols-outlined text-body-md">lock</span>
                <span>Terjual Habis</span>
              </button>
              <a href="<?= site_url('catalog?style=' . urlencode((string) $item['style']) . '&available=1') ?>" class="btn btn-pt btn-pt-primary w-100 py-3 d-inline-flex align-items-center justify-content-center gap-2 text-decoration-none">
                <span>Lihat koleksi serupa di <?= esc($styleLabel) ?></span>
                <span class="material-symbols-outlined text-body-sm">arrow_forward</span>
              </a>
            </div>
          <?php endif; ?>
        </div>

      </div>
    </div>

  </div>

  <!-- TIPS STYLING & IDE OUTFIT (HIDDEN WHEN EMPTY) -->
  <?php if (! empty($stylingCards)): ?>
    <section class="mt-5 bg-white border border-charcoal-soft p-4 p-sm-5">
      <div class="border-bottom border-charcoal-soft pb-3 mb-4 d-flex flex-column flex-sm-row align-items-sm-end justify-content-between gap-2">
        <div>
          <span class="d-inline-block bg-charcoal text-accent px-2 py-1 font-mono-pt text-label-sm text-uppercase fw-bold mb-1">
            Inspirasi Padu Padan
          </span>
          <h2 class="text-headline-lg text-uppercase text-charcoal mb-0">
            Tips Styling &amp; Ide Outfit
          </h2>
        </div>
        <span class="text-mono-sm text-gray-pt">Rekomendasi Gaya Korean Acubi Streetech</span>
      </div>

      <div class="row row-cols-1 <?= count($stylingCards) === 3 ? 'row-cols-md-3' : (count($stylingCards) === 2 ? 'row-cols-md-2' : 'row-cols-md-1') ?> g-3">
        <?php foreach ($stylingCards as $idx => $card): ?>
          <div class="col">
            <div class="bg-surface border border-charcoal-soft p-4 h-100 d-flex flex-column justify-content-between">
              <div>
                <span class="d-inline-block bg-charcoal text-white font-mono-pt text-label-sm px-2 py-1 text-uppercase mb-2">
                  Gaya <?= sprintf('%02d', $idx + 1) ?>
                </span>
                <h3 class="text-headline-sm text-uppercase text-charcoal mb-2">
                  <?= esc($card['title']) ?>
                </h3>
                <p class="text-body-sm text-charcoal mb-3">
                  <?= esc($card['tip']) ?>
                </p>
              </div>
              <div class="pt-3 border-top border-charcoal-soft d-flex align-items-center justify-content-between text-mono-sm">
                <span class="text-gray-pt text-uppercase">Gaya: <?= esc($styleLabel) ?></span>
                <span class="text-charcoal fw-bold">Kurasi 1-of-1</span>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <!-- MUNGKIN KAMU JUGA SUKA -->
  <?php if (! empty($relatedItems)): ?>
    <section class="mt-5 bg-white border border-charcoal-soft p-4 p-sm-5">
      <div class="border-bottom border-charcoal-soft pb-3 mb-4 d-flex flex-wrap align-items-end justify-content-between gap-2">
        <div>
          <span class="d-inline-block bg-charcoal text-accent px-2 py-1 font-mono-pt text-label-sm text-uppercase fw-bold mb-1">
            Pilihan Senada
          </span>
          <h2 class="text-headline-lg text-uppercase text-charcoal mb-0">
            Mungkin Kamu Juga Suka
          </h2>
        </div>
        <a href="<?= site_url('catalog') ?>" class="text-label-md text-uppercase text-charcoal fw-bold text-decoration-none pt-underline d-inline-flex align-items-center gap-1">
          <span>Lihat Semua Katalog</span>
          <span class="material-symbols-outlined text-body-sm">north_east</span>
        </a>
      </div>

      <div class="row row-cols-2 row-cols-lg-4 g-3">
        <?php foreach ($relatedItems as $relItem): ?>
          <div class="col">
            <?= view('partials/product_card', ['item' => $relItem]) ?>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

</div>

<!-- ZOOM LIGHTBOX MODAL (BOOTSTRAP MODAL) -->
<div class="modal fade" id="zoom-modal" tabindex="-1" aria-label="Foto produk diperbesar" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content rounded-0 border border-2 border-charcoal bg-white p-2 position-relative">
      <button type="button" id="btn-close-zoom" data-bs-dismiss="modal" aria-label="Tutup perbesaran foto" class="btn btn-pt btn-pt-primary btn-pt-icon position-absolute top-0 end-0 m-3 z-2">
        <span class="material-symbols-outlined text-body-lg">close</span>
      </button>
      <img id="zoom-modal-image" src="<?= esc($mainPhoto) ?>" alt="<?= esc($item['name']) ?> diperbesar" class="w-100 object-fit-contain bg-surface" style="max-height: 82vh;">
    </div>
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
          b.classList.add('border', 'border-charcoal-soft');
        });
        btn.classList.add('active', 'border-2', 'border-charcoal');
        btn.classList.remove('border-charcoal-soft');
      });
    });

    if (openZoomBtn && zoomModal) {
      openZoomBtn.addEventListener('click', function () {
        if (zoomImg && mainImg) zoomImg.src = mainImg.src;
        if (window.bootstrap && window.bootstrap.Modal) {
          window.bootstrap.Modal.getOrCreateInstance(zoomModal).show();
        }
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
