<?php
use App\Models\ItemModel;

$isLoggedIn = (bool) session()->get('user');
$availCount = count($availableItems);
?>
<div class="d-flex flex-column gap-4">

  <?php if (! empty($activeOrder)): ?>
    <div class="bg-charcoal text-white border border-2 border-charcoal p-3 p-sm-4 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
      <div class="d-flex align-items-center gap-3">
        <span class="material-symbols-outlined text-accent text-headline-md flex-shrink-0">lock_clock</span>
        <div>
          <div class="text-label-md fw-bold text-uppercase text-white">
            Kamu masih punya sesi checkout 15 menit yang aktif (<?= esc($activeOrder['order_number']) ?>)
          </div>
          <p class="text-mono-sm text-white text-opacity-75 mb-0">
            Lanjutkan pembayaran pesananmu sebelum waktu habis.
          </p>
        </div>
      </div>
      <a href="<?= site_url('checkout/' . urlencode($activeOrder['order_number'])) ?>" class="btn btn-pt btn-pt-accent px-4 py-2 text-label-sm text-nowrap text-decoration-none">
        Lanjutkan Checkout
      </a>
    </div>
  <?php endif; ?>

  <?php if (! empty($unavailableItems)): ?>
    <div class="alert rounded-0 bg-white border border-2 border-charcoal p-4 mb-0" role="alert">
      <div class="d-flex flex-wrap align-items-center gap-2 text-label-md fw-bold text-uppercase text-charcoal mb-3">
        <span class="badge rounded-0 bg-charcoal text-accent font-mono-pt text-label-sm px-2 py-1">Tidak Tersedia</span>
        <span>Beberapa item di tasmu sudah diambil pembeli lain (otomatis dikeluarkan dari total)</span>
      </div>
      <div class="list-group list-group-flush">
        <?php foreach ($unavailableItems as $uItem): ?>
          <div class="list-group-item px-0 py-2 d-flex align-items-center justify-content-between gap-3 opacity-75">
            <div class="d-flex align-items-center gap-3">
              <img src="<?= esc(item_image_url($uItem['image_front'] ?? null)) ?>" alt="<?= esc($uItem['name']) ?>" class="object-fit-cover border border-charcoal-soft" style="width: 48px; height: 56px; filter: grayscale(100%);">
              <div>
                <div class="text-label-md fw-bold text-uppercase text-charcoal"><?= esc($uItem['name']) ?></div>
                <div class="text-mono-sm text-gray-pt">
                  Status: <strong class="text-uppercase"><?= $uItem['status'] === ItemModel::STATUS_SOLD ? 'Terjual' : 'Dibooking' ?></strong> · <?= esc(rupiah((int) $uItem['price'])) ?>
                </div>
              </div>
            </div>
            <button type="button" data-remove-cart-item="<?= (int) $uItem['id'] ?>" class="btn btn-link font-mono-pt text-mono-sm text-charcoal text-decoration-underline p-0">
              Hapus
            </button>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <div class="row g-4 align-items-start">

    <!-- LEFT: ITEMS IN BAG -->
    <div class="col-12 col-lg-8">
      <section class="bg-white border border-charcoal-soft p-4">
        <div class="d-flex align-items-center justify-content-between pb-3 border-bottom border-charcoal-soft">
          <div class="d-flex align-items-center gap-2">
            <span class="bg-charcoal text-white font-mono-pt text-label-sm d-inline-flex align-items-center justify-content-center fw-bold" style="width: 28px; height: 28px;">1</span>
            <h1 class="text-headline-sm text-uppercase text-charcoal mb-0">
              Isi Tas Belanja (<span id="bag-item-count"><?= esc((string) $availCount) ?></span>)
            </h1>
          </div>
          <span class="text-mono-sm text-gray-pt text-uppercase">Belum dikunci</span>
        </div>

        <?php if (empty($availableItems)): ?>
          <div class="py-5 text-center">
            <p class="text-body-md text-gray-pt mb-3">
              Tidak ada lagi item tersedia di dalam tasmu.
            </p>
            <a href="<?= site_url('catalog?available=1') ?>" class="btn btn-pt btn-pt-primary px-4 py-2 text-label-sm text-decoration-none">
              Cari Stok Tersedia
            </a>
          </div>
        <?php else: ?>
          <div class="list-group list-group-flush">
            <?php foreach ($availableItems as $item): ?>
              <div class="bag-item-row list-group-item px-0 py-3 d-flex flex-column flex-sm-row gap-3 align-items-start align-items-sm-center justify-content-between" data-item-id="<?= (int) $item['id'] ?>">
                <div class="d-flex align-items-start gap-3">
                  <a href="<?= site_url('item/' . $item['slug']) ?>" class="bg-surface border border-charcoal-soft flex-shrink-0 overflow-hidden position-relative d-block" style="width: 80px; height: 96px;">
                    <img src="<?= esc(item_image_url($item['image_front'] ?? null)) ?>" alt="<?= esc($item['name']) ?>" class="w-100 h-100 object-fit-cover">
                    <span class="position-absolute bottom-0 start-0 m-1 bg-charcoal text-accent font-mono-pt px-1 lh-1" style="font-size: 10px;">
                      1/1
                    </span>
                  </a>
                  <div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                      <span class="badge rounded-0 bg-accent text-charcoal font-mono-pt text-mono-sm px-2 py-1 text-uppercase fw-bold">
                        Stok Siap
                      </span>
                      <span class="text-gray-pt text-mono-sm">SKU: <?= esc($item['sku']) ?></span>
                    </div>
                    <h2 class="text-body-lg fw-bold text-charcoal text-uppercase mt-1 mb-1">
                      <a href="<?= site_url('item/' . $item['slug']) ?>" class="text-decoration-none text-charcoal pt-underline"><?= esc($item['name']) ?></a>
                    </h2>
                    <div class="d-flex flex-wrap align-items-center gap-2 text-body-sm text-gray-pt">
                      <span>Ukuran: <strong class="text-charcoal"><?= esc($item['size']) ?></strong></span>
                      <?php if (! empty($item['measure_chest_cm'])): ?>
                        <span>•</span>
                        <span>Lebar Dada: <strong class="text-charcoal"><?= esc((string) $item['measure_chest_cm']) ?> cm</strong></span>
                      <?php endif; ?>
                      <span>•</span>
                      <span>Kondisi: <strong class="text-charcoal"><?= esc(ItemModel::conditionLabel($item['condition_grade'])) ?></strong></span>
                    </div>
                  </div>
                </div>

                <div class="d-flex flex-sm-column align-items-center align-items-sm-end justify-content-between w-100 w-sm-auto gap-2 pt-2 pt-sm-0 border-top border-sm-0 border-charcoal-soft">
                  <span class="font-mono-pt fw-bold text-headline-sm text-charcoal">
                    <?= esc(rupiah((int) $item['price'])) ?>
                  </span>
                  <div class="d-flex align-items-center gap-3">
                    <span class="text-mono-sm text-gray-pt bg-surface px-2 py-1 border border-charcoal-soft">Jml: 1 (Maks)</span>
                    <button type="button" data-remove-cart-item="<?= (int) $item['id'] ?>" class="btn btn-link font-mono-pt text-mono-sm text-gray-pt text-decoration-underline p-0">
                      Hapus
                    </button>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="mt-3 p-3 bg-surface border-start border-4 border-charcoal d-flex align-items-center gap-2 text-body-sm">
            <span class="material-symbols-outlined text-charcoal text-body-lg flex-shrink-0">info</span>
            <span class="text-charcoal">
              <strong>Find It. Love It. Own It.:</strong> Masuk tas <strong>belum</strong> mengunci stok 1-of-1 ini. Tekan tombol Checkout untuk mulai kunci stok 15 menit.
            </span>
          </div>
        <?php endif; ?>
      </section>
    </div>

    <!-- RIGHT: ORDER SUMMARY & CHECKOUT TRIGGER (STICKY) -->
    <div class="col-12 col-lg-4">
      <div class="position-sticky" style="top: 120px;">
        <div class="bg-white border border-2 border-charcoal p-4">
          <h2 class="text-headline-sm text-uppercase text-charcoal pb-3 border-bottom border-charcoal-soft mb-0">
            Ringkasan Pesanan
          </h2>

          <div class="py-3 d-flex flex-column gap-2 text-body-sm">
            <div class="d-flex justify-content-between align-items-center">
              <span class="text-gray-pt">Subtotal Item (<?= esc((string) $availCount) ?> pcs)</span>
              <span class="font-mono-pt fw-semibold text-charcoal"><?= esc(rupiah((int) $subtotal)) ?></span>
            </div>
            <div class="d-flex justify-content-between align-items-center">
              <span class="text-gray-pt">Ongkir Flat (Reguler)</span>
              <span class="font-mono-pt fw-semibold text-charcoal"><?= esc(rupiah((int) $shippingFee)) ?></span>
            </div>
            <div class="d-flex justify-content-between align-items-center">
              <span class="text-gray-pt">Penanganan Koleksi 1-of-1</span>
              <span class="badge rounded-0 bg-charcoal text-accent font-mono-pt text-mono-sm">GRATIS</span>
            </div>
            <div class="d-flex justify-content-between align-items-center">
              <span class="text-gray-pt">Kemasan Ramah Lingkungan</span>
              <span class="font-mono-pt fw-semibold text-charcoal">Termasuk</span>
            </div>
          </div>

          <div class="pt-3 border-top border-2 border-charcoal d-flex align-items-center justify-content-between">
            <div>
              <span class="text-label-md fw-bold text-uppercase text-charcoal d-block">Total Pembayaran</span>
              <span class="text-mono-sm text-gray-pt">Termasuk Ongkir</span>
            </div>
            <span class="font-mono-pt fw-bold text-headline-md text-charcoal">
              <?= esc(rupiah((int) $total)) ?>
            </span>
          </div>

          <div class="mt-4 d-flex flex-column gap-2">
            <?php if (! empty($availableItems)): ?>
              <?php if ($isLoggedIn): ?>
                <form action="<?= site_url('checkout/start') ?>" method="POST">
                  <?= csrf_field() ?>
                  <button type="submit" class="btn btn-pt btn-pt-accent w-100 py-3 text-label-md fw-bold d-inline-flex align-items-center justify-content-center gap-2">
                    <span>Checkout · Kunci 15 Menit</span>
                    <span class="material-symbols-outlined text-body-lg">arrow_forward</span>
                  </button>
                </form>
              <?php else: ?>
                <button type="button" id="btn-guest-bag-checkout" class="btn btn-pt btn-pt-accent w-100 py-3 text-label-md fw-bold d-inline-flex align-items-center justify-content-center gap-2">
                  <span>Lanjut Checkout</span>
                  <span class="material-symbols-outlined text-body-lg">arrow_forward</span>
                </button>
              <?php endif; ?>
            <?php endif; ?>

            <p class="text-mono-sm text-center text-gray-pt mb-0">
              Find It. Love It. Own It.. Waktu kunci 15 menit dimulai segera setelah kamu lanjut ke checkout.
            </p>
          </div>
        </div>
      </div>
    </div>

  </div>

</div>
