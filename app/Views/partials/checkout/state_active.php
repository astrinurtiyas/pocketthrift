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
<div class="space-y-8">

  <!-- ITEM LOCK NOTICE BANNER -->
  <div class="bg-charcoal text-pure-white border-2 border-charcoal p-4 md:p-6 relative overflow-hidden">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div class="flex items-start md:items-center gap-4">
        <div class="w-12 h-12 bg-accent text-charcoal flex items-center justify-center flex-shrink-0 border border-charcoal">
          <span class="material-symbols-outlined text-headline-md font-bold">lock_clock</span>
        </div>
        <div>
          <div class="flex items-center gap-2">
            <span class="bg-accent text-charcoal font-headline text-label-sm font-extrabold uppercase px-2 py-0.5 tracking-wider">
              1-of-1 Vault Reserve
            </span>
            <span class="font-mono text-mono-sm text-pure-white/70">Order: #<?= esc($order['order_number']) ?></span>
          </div>
          <h1 class="font-headline font-bold text-headline-sm md:text-headline-md uppercase text-pure-white mt-1">
            Your items are temporarily locked for checkout
          </h1>
          <p class="font-body text-body-sm text-pure-white/80 max-w-2xl mt-1">
            Because each curated thrift piece has only <strong class="text-accent font-semibold">1 unit in stock</strong>, other shoppers are currently blocked from purchasing these pieces while your session is active. Complete payment via Midtrans before the timer reaches zero.
          </p>
        </div>
      </div>

      <div class="bg-pure-white/10 border border-pure-white/20 p-4 flex flex-col items-center justify-center min-w-[180px] text-center">
        <span class="font-mono text-mono-sm uppercase tracking-wider text-pure-white/70">Payment Window</span>
        <div id="lock-countdown"
             data-expires-ms="<?= esc((string) $expiresAtMs) ?>"
             data-server-now-ms="<?= esc((string) $serverNowMs) ?>"
             data-total-sec="<?= esc((string) $totalSec) ?>"
             data-status-url="<?= esc($statusUrl) ?>"
             data-orders-url="<?= esc($ordersUrl) ?>"
             class="font-mono font-bold text-headline-md md:text-headline-lg text-accent tracking-widest tabular-nums mt-0.5">
          <?= esc($initMins . ':' . $initSecs) ?>
        </div>
        <span class="font-mono text-mono-sm text-pure-white/60">Minutes : Seconds</span>
      </div>
    </div>

    <div class="w-full bg-pure-white/20 h-1 mt-4">
      <div id="lock-progress-bar" class="bg-accent h-1 transition-all duration-1000" style="width: <?= esc((string) $pct) ?>%;"></div>
    </div>
  </div>

  <!-- INLINE CHECKOUT ERROR ALERT -->
  <div id="checkout-error-alert" role="alert" class="hidden bg-pure-white border-2 border-charcoal p-4 flex items-start gap-3">
    <span class="material-symbols-outlined text-charcoal text-headline-sm flex-shrink-0">error</span>
    <div class="text-body-sm text-charcoal">
      <div class="font-headline font-bold uppercase text-label-md">Payment Notice</div>
      <p id="checkout-error-text" class="mt-0.5 font-body"></p>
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

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

      <!-- LEFT COLUMN (8 COLS) -->
      <div class="lg:col-span-8 space-y-8">

        <!-- SECTION 1: LOCKED ITEMS -->
        <section class="bg-pure-white border border-charcoal/20 p-6">
          <div class="flex items-center justify-between pb-4 border-b border-charcoal/20">
            <div class="flex items-center gap-3">
              <span class="w-7 h-7 bg-charcoal text-pure-white font-mono text-label-sm flex items-center justify-center font-bold">1</span>
              <h2 class="font-headline font-bold text-headline-sm uppercase text-charcoal">
                Locked Items in Checkout (<?= esc((string) $itemCount) ?>)
              </h2>
            </div>
            <span class="font-mono text-mono-sm text-charcoal/70 uppercase">All items are 1-of-1 Preloved</span>
          </div>

          <div class="divide-y divide-charcoal/10">
            <?php foreach ($orderItems as $oItem): ?>
              <div class="py-5 flex flex-col sm:flex-row gap-5 items-start sm:items-center justify-between">
                <div class="flex items-start gap-4">
                  <div class="w-20 h-24 bg-light-gray border border-charcoal/20 flex-shrink-0 overflow-hidden relative">
                    <img src="<?= esc(item_image_url($oItem['image_front'] ?? null)) ?>" alt="<?= esc($oItem['item_name']) ?>" class="w-full h-full object-cover">
                    <span class="absolute bottom-1 left-1 bg-charcoal text-accent font-mono text-mono-sm px-1 py-0.2 leading-none">
                      1/1
                    </span>
                  </div>
                  <div>
                    <div class="flex items-center gap-2">
                      <span class="bg-charcoal text-pure-white font-mono text-mono-sm px-1.5 py-0.5 uppercase tracking-wider">
                        Locked For You
                      </span>
                      <?php if (! empty($oItem['sku'])): ?>
                        <span class="text-charcoal/80 text-body-sm font-mono font-medium">SKU: <?= esc($oItem['sku']) ?></span>
                      <?php endif; ?>
                    </div>
                    <h3 class="font-headline font-bold text-body-lg text-charcoal uppercase mt-1">
                      <?= esc($oItem['item_name']) ?>
                    </h3>
                    <div class="flex items-center gap-3 text-body-sm text-charcoal/80 mt-1">
                      <span>Size: <strong class="text-charcoal font-semibold"><?= esc($oItem['size'] ?? '-') ?></strong></span>
                    </div>
                  </div>
                </div>

                <div class="flex sm:flex-col items-center sm:items-end justify-between w-full sm:w-auto gap-2 border-t sm:border-t-0 pt-3 sm:pt-0 border-charcoal/10">
                  <span class="font-mono font-bold text-headline-sm text-charcoal">
                    <?= esc(rupiah((int) $oItem['price'])) ?>
                  </span>
                  <span class="font-mono text-mono-sm text-charcoal/70 bg-light-surface px-2 py-0.5 border border-charcoal/20">Qty: 1 (Max)</span>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </section>

        <!-- SECTION 2: SHIPPING ADDRESS FORM -->
        <section class="bg-pure-white border border-charcoal/20 p-6">
          <div class="flex items-center justify-between pb-4 border-b border-charcoal/20">
            <div class="flex items-center gap-3">
              <span class="w-7 h-7 bg-charcoal text-pure-white font-mono text-label-sm flex items-center justify-center font-bold">2</span>
              <h2 class="font-headline font-bold text-headline-sm uppercase text-charcoal">
                Shipping Destination (Alamat Pengiriman)
              </h2>
            </div>
            <span class="font-mono text-mono-sm text-charcoal/70 uppercase">Domestic Courier Coverage</span>
          </div>

          <div class="mt-6 space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label for="recipient-name" class="block font-mono text-mono-sm uppercase text-charcoal/80 mb-1">
                  Recipient Full Name <span class="text-charcoal">*</span>
                </label>
                <input type="text" id="recipient-name" name="recipient_name" value="<?= esc(old('recipient_name', $order['recipient_name'] ?: ($user['name'] ?? ''))) ?>" class="w-full bg-light-surface text-charcoal text-body-sm px-3.5 py-2.5 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white focus:ring-1 focus:ring-charcoal outline-none focus-visible:ring-2 focus-visible:ring-charcoal rounded-none" placeholder="e.g. Reza Pratama" minlength="2" maxlength="120" required>
              </div>
              <div>
                <label for="recipient-phone" class="block font-mono text-mono-sm uppercase text-charcoal/80 mb-1">
                  WhatsApp / Phone Number (08.. / +62..) <span class="text-charcoal">*</span>
                </label>
                <input type="tel" id="recipient-phone" name="recipient_phone" value="<?= esc(old('recipient_phone', $order['recipient_phone'] ?? '')) ?>" class="w-full bg-light-surface text-charcoal text-body-sm px-3.5 py-2.5 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white focus:ring-1 focus:ring-charcoal outline-none focus-visible:ring-2 focus-visible:ring-charcoal rounded-none" placeholder="0812xxxxxxxx or +62812xxxxxxxx" required>
              </div>
            </div>

            <div>
              <label for="recipient-address" class="block font-mono text-mono-sm uppercase text-charcoal/80 mb-1">
                Street Address &amp; House/Unit Details <span class="text-charcoal">*</span>
              </label>
              <textarea id="recipient-address" name="address" rows="2" class="w-full bg-light-surface text-charcoal text-body-sm px-3.5 py-2.5 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white focus:ring-1 focus:ring-charcoal outline-none focus-visible:ring-2 focus-visible:ring-charcoal rounded-none" placeholder="Jl. Senopati No. 42B, RT 03 / RW 02, Kebayoran Baru" minlength="5" maxlength="1000" required><?= esc(old('address', $order['address'] ?? '')) ?></textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
              <div>
                <label for="city" class="block font-mono text-mono-sm uppercase text-charcoal/80 mb-1">
                  City / Regency <span class="text-charcoal">*</span>
                </label>
                <input type="text" id="city" name="city" value="<?= esc(old('city', $order['city'] ?? '')) ?>" class="w-full bg-light-surface text-charcoal text-body-sm px-3.5 py-2.5 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white focus:ring-1 focus:ring-charcoal outline-none focus-visible:ring-2 focus-visible:ring-charcoal rounded-none" placeholder="Jakarta Selatan" maxlength="80" required>
              </div>
              <div>
                <label for="province" class="block font-mono text-mono-sm uppercase text-charcoal/80 mb-1">
                  Province <span class="text-charcoal">*</span>
                </label>
                <select id="province" name="province" class="w-full bg-light-surface text-charcoal text-body-sm px-3.5 py-2.5 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white focus:ring-1 focus:ring-charcoal outline-none focus-visible:ring-2 focus-visible:ring-charcoal rounded-none" required>
                  <?php foreach ($provinces as $prov): ?>
                    <option value="<?= esc($prov) ?>" <?= $selectedProv === $prov ? 'selected' : '' ?>><?= esc($prov) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div>
                <label for="postal-code" class="block font-mono text-mono-sm uppercase text-charcoal/80 mb-1">
                  Postal Code (5 digits) <span class="text-charcoal">*</span>
                </label>
                <input type="text" id="postal-code" name="postal_code" value="<?= esc(old('postal_code', $order['postal_code'] ?? '')) ?>" pattern="\d{5}" maxlength="5" class="w-full bg-light-surface text-charcoal text-body-sm px-3.5 py-2.5 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white focus:ring-1 focus:ring-charcoal outline-none focus-visible:ring-2 focus-visible:ring-charcoal rounded-none" placeholder="12190" required>
              </div>
            </div>
          </div>
        </section>

        <!-- SECTION 3: INSTANT PAYMENT VIA MIDTRANS SNAP -->
        <section class="bg-pure-white border border-charcoal/20 p-6">
          <div class="flex items-center justify-between pb-4 border-b border-charcoal/20">
            <div class="flex items-center gap-3">
              <span class="w-7 h-7 bg-charcoal text-pure-white font-mono text-label-sm flex items-center justify-center font-bold">3</span>
              <h2 class="font-headline font-bold text-headline-sm uppercase text-charcoal">
                Instant Payment Gateway (Midtrans)
              </h2>
            </div>
            <span class="font-mono text-mono-sm text-charcoal/70 uppercase">Auto-Verified</span>
          </div>

          <div class="mt-5 grid grid-cols-1 md:grid-cols-12 gap-5 items-center">
            <div class="md:col-span-7 space-y-2.5">
              <p class="font-body text-body-sm text-charcoal/80 leading-relaxed">
                Click <strong class="text-charcoal">Bayar Sekarang</strong> to choose your preferred payment method inside the secure Midtrans Snap popup. Your 1-of-1 piece is confirmed automatically as soon as payment settles — no manual proof upload required.
              </p>
              <div class="flex flex-wrap gap-2 pt-1">
                <span class="bg-light-surface border border-charcoal/30 px-2.5 py-1 font-mono text-mono-sm text-charcoal">QRIS</span>
                <span class="bg-light-surface border border-charcoal/30 px-2.5 py-1 font-mono text-mono-sm text-charcoal">GoPay / ShopeePay</span>
                <span class="bg-light-surface border border-charcoal/30 px-2.5 py-1 font-mono text-mono-sm text-charcoal">Virtual Account (BCA / BNI / BRI / Mandiri)</span>
                <span class="bg-light-surface border border-charcoal/30 px-2.5 py-1 font-mono text-mono-sm text-charcoal">Credit / Debit Card</span>
              </div>
            </div>

            <div class="md:col-span-5 bg-light-surface border border-charcoal/30 p-4 space-y-2">
              <div class="flex items-center gap-2 font-headline font-bold text-label-md uppercase text-charcoal">
                <span class="material-symbols-outlined text-body-lg">verified_user</span>
                <span>Automatic 1-of-1 Lock</span>
              </div>
              <p class="font-mono text-mono-sm text-charcoal/80 leading-relaxed">
                Once payment settles via Midtrans, your order moves directly to <strong>Pesanan Dibuat</strong> and items are permanently marked <strong>ADOPTED / SOLD</strong>.
              </p>
            </div>
          </div>

          <?php if (empty($midtransConfigured)): ?>
            <div class="mt-4 bg-light-surface border-2 border-charcoal p-3 font-mono text-mono-sm text-charcoal">
              <strong>Gateway setup required:</strong> Configure <code>MIDTRANS_SERVER_KEY</code> and <code>MIDTRANS_CLIENT_KEY</code> in <code>.env</code> to launch the Midtrans Snap popup.
            </div>
          <?php endif; ?>
        </section>

      </div>

      <!-- RIGHT COLUMN: ORDER SUMMARY (4 COLS STICKY) -->
      <div class="lg:col-span-4 sticky top-28 space-y-6">
        <div class="bg-pure-white border-2 border-charcoal p-6 shadow-sm">
          <h2 class="font-headline font-bold text-headline-sm uppercase text-charcoal pb-4 border-b border-charcoal/20">
            Order Summary
          </h2>

          <div class="py-4 space-y-3 font-body text-body-sm">
            <div class="flex justify-between items-center">
              <span class="text-charcoal/80">Total Item Price (<?= esc((string) $itemCount) ?> pcs)</span>
              <span class="font-mono font-semibold text-charcoal"><?= esc(rupiah((int) $order['subtotal'])) ?></span>
            </div>
            <div class="flex justify-between items-center">
              <span class="text-charcoal/80">Shipping Fee (Flat Rate)</span>
              <span class="font-mono font-semibold text-charcoal"><?= esc(rupiah((int) $order['shipping_fee'])) ?></span>
            </div>
            <div class="flex justify-between items-center">
              <span class="text-charcoal/80">1-of-1 Vault Handling</span>
              <span class="font-mono font-semibold text-accent bg-charcoal px-1.5 py-0.5">FREE</span>
            </div>
            <div class="flex justify-between items-center">
              <span class="text-charcoal/80">Curated Eco-Packaging</span>
              <span class="font-mono font-semibold text-charcoal">Included</span>
            </div>
          </div>

          <div class="pt-4 border-t-2 border-charcoal flex items-center justify-between">
            <div>
              <span class="font-headline font-bold text-label-md uppercase text-charcoal">Grand Total</span>
              <span class="block font-mono text-mono-sm text-charcoal/70">Incl. Courier</span>
            </div>
            <span class="font-mono font-extrabold text-headline-md text-charcoal tabular-nums">
              <?= esc(rupiah((int) $order['total'])) ?>
            </span>
          </div>

          <div class="mt-6 space-y-3">
            <button type="submit"
                    id="btn-pay-now"
                    class="w-full bg-charcoal text-pure-white hover:bg-accent hover:text-charcoal disabled:opacity-50 disabled:cursor-not-allowed font-headline font-bold text-label-md uppercase tracking-wider py-4 px-4 border-2 border-charcoal transition-all flex items-center justify-center gap-2 cursor-pointer focus-visible:ring-2 focus-visible:ring-charcoal">
              <span class="material-symbols-outlined text-body-lg" id="btn-pay-now-icon">lock</span>
              <span id="btn-pay-now-label" class="truncate">Bayar Sekarang · <?= esc(rupiah((int) $order['total'])) ?></span>
            </button>

            <p class="font-mono text-mono-sm text-center text-charcoal/80 leading-relaxed">
              Protected by Midtrans Snap. Completing payment automatically confirms your 1-of-1 order.
            </p>
          </div>
        </div>

        <div class="bg-light-surface border border-charcoal/20 p-5 space-y-3">
          <div class="flex items-center gap-2 text-charcoal">
            <span class="material-symbols-outlined text-headline-sm text-charcoal">shield</span>
            <span class="font-headline font-bold text-label-md uppercase">PocketThrift Guarantee</span>
          </div>
          <ul class="font-body text-body-sm text-charcoal/80 space-y-2 list-disc list-inside">
            <li><strong>Authentic Curation:</strong> Hand-inspected measurements &amp; fabric grading.</li>
            <li><strong>Sanitized &amp; Ready-to-Wear:</strong> Ozone sterilized before dispatch.</li>
            <li><strong>Zero Duplicate Risk:</strong> 1 piece per thrifter.</li>
          </ul>
        </div>
      </div>

    </div>
  </form>

</div>

<!-- PAYMENT VERIFICATION POLLING OVERLAY -->
<div id="payment-polling-modal" role="dialog" aria-modal="true" aria-labelledby="polling-modal-title" class="fixed inset-0 z-50 bg-charcoal/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
  <div class="bg-pure-white border-2 border-charcoal max-w-md w-full p-6 text-center shadow-xl">
    <div class="w-16 h-16 bg-accent text-charcoal flex items-center justify-center mx-auto border-2 border-charcoal mb-4">
      <span class="material-symbols-outlined text-headline-lg font-bold animate-spin">progress_activity</span>
    </div>

    <div class="font-mono text-mono-sm text-charcoal/70 uppercase">Order Ref: #<?= esc($order['order_number']) ?></div>
    <h2 id="polling-modal-title" class="font-headline font-extrabold text-headline-md uppercase text-charcoal mt-1">
      Memverifikasi Pembayaran...
    </h2>

    <p id="polling-modal-desc" class="font-body text-body-sm text-charcoal/80 mt-2">
      Kami sedang memeriksa status pembayaran ke server Midtrans. Mohon tunggu sebentar.
    </p>

    <div class="mt-6">
      <a href="<?= esc($ordersUrl) ?>" class="inline-block w-full bg-pure-white text-charcoal hover:bg-light-surface font-mono text-mono-sm py-2.5 border border-charcoal transition-colors text-center">
        Lihat Status di Pesanan Saya
      </a>
    </div>
  </div>
</div>
