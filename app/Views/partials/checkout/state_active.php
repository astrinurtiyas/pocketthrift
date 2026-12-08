<?php
$user         = session()->get('user') ?? [];
$itemCount    = count($orderItems);
$remainingSec = max(0, (int) floor(($expiresAtMs - $serverNowMs) / 1000));
$totalSec     = max(1, (int) $lockMinutes * 60);
$pct          = min(100, max(0, (int) round(($remainingSec / $totalSec) * 100)));
$initMins     = str_pad((string) floor($remainingSec / 60), 2, '0', STR_PAD_LEFT);
$initSecs     = str_pad((string) ($remainingSec % 60), 2, '0', STR_PAD_LEFT);
$provinces    = ['DKI Jakarta', 'Jawa Barat', 'Banten', 'Jawa Tengah', 'DI Yogyakarta', 'Jawa Timur', 'Bali', 'Sumatera Utara', 'Sulawesi Selatan'];
$selectedProv = old('province', $order['province'] ?: 'DKI Jakarta');
$payUrl       = site_url('checkout/' . urlencode($order['order_number']) . '/pay');
$statusUrl    = site_url('checkout/' . urlencode($order['order_number']) . '/status');
$ordersUrl    = site_url('orders?order=' . urlencode($order['order_number']));
?>
<div class="d-flex flex-column gap-4">

  <!-- ITEM LOCK NOTICE BANNER -->
  <div class="bg-charcoal text-white border border-2 border-charcoal p-3 p-md-4 position-relative overflow-hidden">
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
      <div class="d-flex align-items-start align-items-md-center gap-3">
        <div class="bg-accent text-charcoal d-flex align-items-center justify-content-center flex-shrink-0 border border-charcoal" style="width: 48px; height: 48px;">
          <span class="material-symbols-outlined text-headline-md fw-bold">lock_clock</span>
        </div>
        <div>
          <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge rounded-0 bg-accent text-charcoal text-label-sm fw-bold text-uppercase px-2 py-1">
              Kunci Stok 1-of-1
            </span>
            <span class="text-mono-sm text-white text-opacity-75">Pesanan: #<?= esc($order['order_number']) ?></span>
          </div>
          <h1 class="text-headline-sm text-uppercase text-white mt-1 mb-1">
            Item kamu sedang dikunci sementara untuk checkout
          </h1>
          <p class="text-body-sm text-white text-opacity-75 mb-0" style="max-width: 640px;">
            Karena tiap item preloved hanya punya <strong class="text-accent">1 stok saja</strong>, pembeli lain tidak bisa mengambil item ini selama sesi kamu aktif. Selesaikan pembayaran lewat Midtrans sebelum timer habis.
          </p>
        </div>
      </div>

      <div class="bg-white bg-opacity-10 border border-white border-opacity-25 p-3 d-flex flex-column align-items-center justify-content-center text-center flex-shrink-0" style="min-width: 180px;">
        <span class="text-mono-sm text-uppercase text-white text-opacity-75">Sisa Waktu Bayar</span>
        <div id="lock-countdown"
             data-expires-ms="<?= esc((string) $expiresAtMs) ?>"
             data-server-now-ms="<?= esc((string) $serverNowMs) ?>"
             data-total-sec="<?= esc((string) $totalSec) ?>"
             data-status-url="<?= esc($statusUrl) ?>"
             data-orders-url="<?= esc($ordersUrl) ?>"
             class="font-mono-pt fw-bold text-headline-lg text-accent mt-1">
          <?= esc($initMins . ':' . $initSecs) ?>
        </div>
        <span class="text-mono-sm text-white text-opacity-50">Menit : Detik</span>
      </div>
    </div>

    <div class="progress rounded-0 bg-white bg-opacity-25 mt-3" style="height: 6px;">
      <div id="lock-progress-bar"
           class="progress-bar bg-accent"
           role="progressbar"
           aria-label="Sisa waktu kunci stok"
           aria-valuenow="<?= esc((string) $pct) ?>"
           aria-valuemin="0"
           aria-valuemax="100"
           style="width: <?= esc((string) $pct) ?>%; transition: width 1s linear;"></div>
    </div>
  </div>

  <!-- INLINE CHECKOUT ERROR ALERT -->
  <div id="checkout-error-alert" role="alert" class="d-none alert rounded-0 bg-white border border-2 border-charcoal p-3 d-flex align-items-start gap-3 mb-0">
    <span class="material-symbols-outlined text-charcoal text-headline-sm flex-shrink-0">error</span>
    <div class="text-body-sm text-charcoal">
      <div class="fw-bold text-uppercase text-label-md">Info Pembayaran</div>
      <p id="checkout-error-text" class="mt-1 mb-0"></p>
    </div>
  </div>

  <!-- CHECKOUT FORM (SHIPPING + MIDTRANS SNAP PAYMENT) -->
  <form id="checkout-pay-form"
        data-pay-url="<?= esc($payUrl) ?>"
        data-status-url="<?= esc($statusUrl) ?>"
        data-orders-url="<?= esc($ordersUrl) ?>"
        data-order-number="<?= esc($order['order_number']) ?>"
        novalidate>
    <?= csrf_field() ?>

    <div class="row g-4 align-items-start">

      <!-- LEFT COLUMN (8 COLS) -->
      <div class="col-12 col-lg-8 d-flex flex-column gap-4">

        <!-- SECTION 1: LOCKED ITEMS -->
        <section class="bg-white border border-charcoal-soft p-4">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 border-bottom border-charcoal-soft">
            <div class="d-flex align-items-center gap-2">
              <span class="bg-charcoal text-white font-mono-pt text-label-sm d-inline-flex align-items-center justify-content-center fw-bold" style="width: 28px; height: 28px;">1</span>
              <h2 class="text-headline-sm text-uppercase text-charcoal mb-0">
                Item Dikunci di Checkout (<?= esc((string) $itemCount) ?>)
              </h2>
            </div>
            <span class="text-mono-sm text-gray-pt text-uppercase">Semua Koleksi 1-of-1 Preloved</span>
          </div>

          <div class="list-group list-group-flush">
            <?php foreach ($orderItems as $oItem): ?>
              <div class="list-group-item px-0 py-3 d-flex flex-column flex-sm-row gap-3 align-items-start align-items-sm-center justify-content-between">
                <div class="d-flex align-items-start gap-3">
                  <div class="bg-surface border border-charcoal-soft flex-shrink-0 overflow-hidden position-relative" style="width: 80px; height: 96px;">
                    <img src="<?= esc(item_image_url($oItem['image_front'] ?? null)) ?>" alt="<?= esc($oItem['item_name']) ?>" class="w-100 h-100 object-fit-cover">
                    <span class="position-absolute bottom-0 start-0 m-1 bg-charcoal text-accent font-mono-pt px-1 lh-1" style="font-size: 10px;">
                      1/1
                    </span>
                  </div>
                  <div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                      <span class="badge rounded-0 bg-charcoal text-white font-mono-pt text-mono-sm px-2 py-1 text-uppercase">
                        Dikunci Untukmu
                      </span>
                      <?php if (! empty($oItem['sku'])): ?>
                        <span class="text-gray-pt text-mono-sm">SKU: <?= esc($oItem['sku']) ?></span>
                      <?php endif; ?>
                    </div>
                    <h3 class="text-body-lg fw-bold text-charcoal text-uppercase mt-1 mb-1">
                      <?= esc($oItem['item_name']) ?>
                    </h3>
                    <div class="text-body-sm text-gray-pt">
                      Ukuran: <strong class="text-charcoal"><?= esc($oItem['size'] ?? '-') ?></strong>
                    </div>
                  </div>
                </div>

                <div class="d-flex flex-sm-column align-items-center align-items-sm-end justify-content-between w-100 w-sm-auto gap-2 pt-2 pt-sm-0 border-top border-sm-0 border-charcoal-soft">
                  <span class="font-mono-pt fw-bold text-headline-sm text-charcoal">
                    <?= esc(rupiah((int) $oItem['price'])) ?>
                  </span>
                  <span class="text-mono-sm text-gray-pt bg-surface px-2 py-1 border border-charcoal-soft">Jml: 1 (Maks)</span>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </section>

        <!-- SECTION 2: SHIPPING ADDRESS FORM -->
        <section class="bg-white border border-charcoal-soft p-4">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 border-bottom border-charcoal-soft">
            <div class="d-flex align-items-center gap-2">
              <span class="bg-charcoal text-white font-mono-pt text-label-sm d-inline-flex align-items-center justify-content-center fw-bold" style="width: 28px; height: 28px;">2</span>
              <h2 class="text-headline-sm text-uppercase text-charcoal mb-0">
                Alamat Pengiriman
              </h2>
            </div>
            <span class="text-mono-sm text-gray-pt text-uppercase">Pengiriman Seluruh Indonesia</span>
          </div>

          <div class="mt-4 d-flex flex-column gap-3">
            <div class="row g-3">
              <div class="col-12 col-sm-6">
                <label for="recipient-name" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                  Nama Lengkap Penerima <span class="text-charcoal">*</span>
                </label>
                <input type="text"
                       id="recipient-name"
                       name="recipient_name"
                       value="<?= esc(old('recipient_name', $order['recipient_name'] ?: ($user['name'] ?? ''))) ?>"
                       class="form-control bg-surface text-body-sm"
                       placeholder="cth. Reza Pratama"
                       minlength="2"
                       maxlength="120"
                       required>
                <div class="invalid-feedback text-mono-sm">Nama lengkap penerima wajib diisi (min. 2 karakter).</div>
              </div>
              <div class="col-12 col-sm-6">
                <label for="recipient-phone" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                  Nomor WhatsApp / HP (08.. / +62..) <span class="text-charcoal">*</span>
                </label>
                <input type="tel"
                       id="recipient-phone"
                       name="recipient_phone"
                       value="<?= esc(old('recipient_phone', $order['recipient_phone'] ?? '')) ?>"
                       class="form-control bg-surface text-body-sm"
                       placeholder="0812xxxxxxxx atau +62812xxxxxxxx"
                       required>
                <div class="invalid-feedback text-mono-sm">Nomor WhatsApp / HP wajib diisi.</div>
              </div>
            </div>

            <div>
              <label for="recipient-address" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                Alamat Lengkap &amp; Nomor Rumah/Unit <span class="text-charcoal">*</span>
              </label>
              <textarea id="recipient-address"
                        name="address"
                        rows="2"
                        class="form-control bg-surface text-body-sm"
                        placeholder="Jl. Senopati No. 42B, RT 03 / RW 02, Kebayoran Baru"
                        minlength="5"
                        maxlength="1000"
                        required><?= esc(old('address', $order['address'] ?? '')) ?></textarea>
              <div class="invalid-feedback text-mono-sm">Alamat lengkap wajib diisi (min. 5 karakter).</div>
            </div>

            <div class="row g-3">
              <div class="col-12 col-sm-4">
                <label for="city" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                  Kota / Kabupaten <span class="text-charcoal">*</span>
                </label>
                <input type="text"
                       id="city"
                       name="city"
                       value="<?= esc(old('city', $order['city'] ?? '')) ?>"
                       class="form-control bg-surface text-body-sm"
                       placeholder="Jakarta Selatan"
                       maxlength="80"
                       required>
                <div class="invalid-feedback text-mono-sm">Kota / Kabupaten wajib diisi.</div>
              </div>
              <div class="col-12 col-sm-4">
                <label for="province" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                  Provinsi <span class="text-charcoal">*</span>
                </label>
                <select id="province" name="province" class="form-select bg-surface text-body-sm" required>
                  <?php foreach ($provinces as $prov): ?>
                    <option value="<?= esc($prov) ?>" <?= $selectedProv === $prov ? 'selected' : '' ?>><?= esc($prov) ?></option>
                  <?php endforeach; ?>
                </select>
                <div class="invalid-feedback text-mono-sm">Provinsi wajib dipilih.</div>
              </div>
              <div class="col-12 col-sm-4">
                <label for="postal-code" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                  Kode Pos (5 digit) <span class="text-charcoal">*</span>
                </label>
                <input type="text"
                       id="postal-code"
                       name="postal_code"
                       value="<?= esc(old('postal_code', $order['postal_code'] ?? '')) ?>"
                       pattern="\d{5}"
                       maxlength="5"
                       class="form-control bg-surface text-body-sm font-mono-pt"
                       placeholder="12190"
                       required>
                <div class="invalid-feedback text-mono-sm">Kode pos harus 5 digit angka.</div>
              </div>
            </div>
          </div>
        </section>

        <!-- SECTION 3: INSTANT PAYMENT VIA MIDTRANS SNAP -->
        <section class="bg-white border border-charcoal-soft p-4">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 border-bottom border-charcoal-soft">
            <div class="d-flex align-items-center gap-2">
              <span class="bg-charcoal text-white font-mono-pt text-label-sm d-inline-flex align-items-center justify-content-center fw-bold" style="width: 28px; height: 28px;">3</span>
              <h2 class="text-headline-sm text-uppercase text-charcoal mb-0">
                Pembayaran Instan (Midtrans)
              </h2>
            </div>
            <span class="text-mono-sm text-gray-pt text-uppercase">Konfirmasi Otomatis</span>
          </div>

          <div class="row g-3 align-items-center mt-2">
            <div class="col-12 col-md-7">
              <p class="text-body-sm text-charcoal mb-2">
                Klik <strong>Bayar Sekarang</strong> untuk memilih metode pembayaran favoritmu lewat popup resmi Midtrans Snap. Pesanan 1-of-1 langsung terkonfirmasi otomatis begitu pembayaran selesai — tanpa perlu upload bukti transfer.
              </p>
              <div class="d-flex flex-wrap gap-2">
                <span class="bg-surface border border-charcoal-soft px-2 py-1 text-mono-sm text-charcoal">QRIS</span>
                <span class="bg-surface border border-charcoal-soft px-2 py-1 text-mono-sm text-charcoal">GoPay / ShopeePay</span>
                <span class="bg-surface border border-charcoal-soft px-2 py-1 text-mono-sm text-charcoal">Virtual Account (BCA / BNI / BRI / Mandiri)</span>
                <span class="bg-surface border border-charcoal-soft px-2 py-1 text-mono-sm text-charcoal">Kartu Kredit / Debit</span>
              </div>
            </div>

            <div class="col-12 col-md-5">
              <div class="bg-surface border border-charcoal-soft p-3">
                <div class="d-flex align-items-center gap-2 text-label-md fw-bold text-uppercase text-charcoal mb-1">
                  <span class="material-symbols-outlined text-body-lg">verified_user</span>
                  <span>Kunci Otomatis 1-of-1</span>
                </div>
                <p class="text-mono-sm text-charcoal mb-0">
                  Begitu pembayaran terverifikasi Midtrans, status pesanan langsung berubah menjadi <strong>Pesanan Dibuat</strong> dan item ditandai <strong>TERJUAL</strong>.
                </p>
              </div>
            </div>
          </div>

          <?php if (empty($midtransConfigured)): ?>
            <div class="alert rounded-0 bg-surface border border-2 border-charcoal text-mono-sm text-charcoal mt-3 mb-0" role="alert">
              <strong>Konfigurasi pembayaran belum aktif:</strong> Lengkapi kredensial Midtrans di <code>.env</code> untuk membuka popup Midtrans Snap.
            </div>
          <?php endif; ?>
        </section>

      </div>

      <!-- RIGHT COLUMN: ORDER SUMMARY (4 COLS STICKY) -->
      <div class="col-12 col-lg-4">
        <div class="position-sticky d-flex flex-column gap-4" style="top: 120px;">
          <div class="bg-white border border-2 border-charcoal p-4">
            <h2 class="text-headline-sm text-uppercase text-charcoal pb-3 border-bottom border-charcoal-soft mb-0">
              Ringkasan Pesanan
            </h2>

            <div class="py-3 d-flex flex-column gap-2 text-body-sm">
              <div class="d-flex justify-content-between align-items-center">
                <span class="text-gray-pt">Subtotal Item (<?= esc((string) $itemCount) ?> pcs)</span>
                <span class="font-mono-pt fw-semibold text-charcoal"><?= esc(rupiah((int) $order['subtotal'])) ?></span>
              </div>
              <div class="d-flex justify-content-between align-items-center">
                <span class="text-gray-pt">Ongkir Flat</span>
                <span class="font-mono-pt fw-semibold text-charcoal"><?= esc(rupiah((int) $order['shipping_fee'])) ?></span>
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
                <?= esc(rupiah((int) $order['total'])) ?>
              </span>
            </div>

            <div class="mt-4 d-flex flex-column gap-2">
              <button type="submit"
                      id="btn-pay-now"
                      class="btn btn-pt btn-pt-primary w-100 py-3 text-label-md fw-bold d-inline-flex align-items-center justify-content-center gap-2">
                <span id="btn-pay-now-spinner" class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                <span class="material-symbols-outlined text-body-lg" id="btn-pay-now-icon">lock</span>
                <span id="btn-pay-now-label" class="text-truncate">Bayar Sekarang · <?= esc(rupiah((int) $order['total'])) ?></span>
              </button>

              <p class="text-mono-sm text-center text-gray-pt mb-0">
                Diproses aman lewat Midtrans Snap. Pesanan 1-of-1 otomatis terkonfirmasi setelah dibayar.
              </p>
            </div>
          </div>

          <div class="bg-surface border border-charcoal-soft p-4">
            <div class="d-flex align-items-center gap-2 text-charcoal mb-2">
              <span class="material-symbols-outlined text-headline-sm text-charcoal">shield</span>
              <span class="text-label-md fw-bold text-uppercase">Jaminan PocketThrift</span>
            </div>
            <ul class="text-body-sm text-charcoal ps-3 mb-0 d-flex flex-column gap-2">
              <li><strong>Kurasi Asli:</strong> Ukuran detail &amp; kondisi kain dicek langsung oleh kurator.</li>
              <li><strong>Bersih &amp; Siap Pakai:</strong> Sudah disterilisasi sebelum dikemas.</li>
              <li><strong>Anti Kembaran:</strong> Hanya 1 potong untuk setiap item.</li>
            </ul>
          </div>
        </div>
      </div>

    </div>
  </form>

</div>

<!-- PAYMENT VERIFICATION POLLING MODAL (BOOTSTRAP MODAL) -->
<div class="modal fade" id="payment-polling-modal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-labelledby="polling-modal-title" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content rounded-0 border border-2 border-charcoal bg-white p-4 text-center">
      <div class="bg-accent text-charcoal d-flex align-items-center justify-content-center mx-auto border border-2 border-charcoal mb-3" style="width: 64px; height: 64px;">
        <div class="spinner-border text-dark" role="status">
          <span class="visually-hidden">Memuat...</span>
        </div>
      </div>

      <div class="text-mono-sm text-gray-pt text-uppercase">No. Pesanan: #<?= esc($order['order_number']) ?></div>
      <h2 id="polling-modal-title" class="text-headline-md text-uppercase text-charcoal mt-1">
        Memverifikasi Pembayaran...
      </h2>

      <p id="polling-modal-desc" class="text-body-sm text-gray-pt mt-2 mb-4">
        Kami sedang memeriksa status pembayaran ke server Midtrans. Mohon tunggu sebentar.
      </p>

      <a href="<?= esc($ordersUrl) ?>" class="btn btn-pt btn-pt-outline w-100 py-2 text-mono-sm text-decoration-none">
        Lihat Status di Pesanan Saya
      </a>
    </div>
  </div>
</div>
