<?php
$user            = session()->get('user') ?? [];
$itemCount       = count($orderItems);
$remainingSec    = max(0, (int) floor(($expiresAtMs - $serverNowMs) / 1000));
$totalSec        = max(1, (int) $lockMinutes * 60);
$pct             = min(100, max(0, (int) round(($remainingSec / $totalSec) * 100)));
$initMins        = str_pad((string) floor($remainingSec / 60), 2, '0', STR_PAD_LEFT);
$initSecs        = str_pad((string) ($remainingSec % 60), 2, '0', STR_PAD_LEFT);
$selectedMethod  = old('payment_method', 'qris');
$provinces       = ['DKI Jakarta', 'Jawa Barat', 'Banten', 'Jawa Tengah', 'DI Yogyakarta', 'Jawa Timur', 'Bali', 'Sumatera Utara', 'Sulawesi Selatan'];
$selectedProv    = old('province', 'DKI Jakarta');
$qrisUrl         = str_starts_with($qrisImagePath, 'http') ? $qrisImagePath : base_url(ltrim($qrisImagePath, '/'));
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
            <?= $paymentSubmitted ? 'Payment proof received — awaiting admin verification' : 'Your items are temporarily locked for checkout' ?>
          </h1>
          <p class="font-body text-body-sm text-pure-white/80 max-w-2xl mt-1">
            <?php if ($paymentSubmitted): ?>
              Your proof has been uploaded. Your 1-of-1 items remain reserved while our team verifies the transfer.
            <?php else: ?>
              Because each curated thrift piece has only <strong class="text-accent font-semibold">1 unit in stock</strong>, other shoppers are currently blocked from purchasing these pieces while your session is active. Complete payment before the timer reaches zero.
            <?php endif; ?>
          </p>
        </div>
      </div>

      <?php if (! $paymentSubmitted): ?>
        <div class="bg-pure-white/10 border border-pure-white/20 p-4 flex flex-col items-center justify-center min-w-[180px] text-center">
          <span class="font-mono text-mono-sm uppercase tracking-wider text-pure-white/70">Payment Window</span>
          <div id="lock-countdown"
               data-expires-ms="<?= esc((string) $expiresAtMs) ?>"
               data-server-now-ms="<?= esc((string) $serverNowMs) ?>"
               data-total-sec="<?= esc((string) $totalSec) ?>"
               class="font-mono font-bold text-headline-md md:text-headline-lg text-accent tracking-widest tabular-nums mt-0.5">
            <?= esc($initMins . ':' . $initSecs) ?>
          </div>
          <span class="font-mono text-mono-sm text-pure-white/60">Minutes : Seconds</span>
        </div>
      <?php endif; ?>
    </div>

    <?php if (! $paymentSubmitted): ?>
      <div class="w-full bg-pure-white/20 h-1 mt-4">
        <div id="lock-progress-bar" class="bg-accent h-1 transition-all duration-1000" style="width: <?= esc((string) $pct) ?>%;"></div>
      </div>
    <?php endif; ?>
  </div>

  <!-- CHECKOUT FORM (SHIPPING + PAYMENT + PROOF) -->
  <form id="checkout-submit-form"
        action="<?= site_url('checkout/' . urlencode($order['order_number']) . '/submit') ?>"
        method="POST"
        enctype="multipart/form-data">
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
                <input type="text" id="recipient-name" name="recipient_name" value="<?= esc(old('recipient_name', $order['recipient_name'] ?: ($user['name'] ?? ''))) ?>" class="w-full bg-light-surface text-charcoal text-body-sm px-3.5 py-2.5 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white focus:ring-1 focus:ring-charcoal outline-none focus-visible:ring-2 focus-visible:ring-charcoal rounded-none" placeholder="e.g. Reza Pratama" required>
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
              <textarea id="recipient-address" name="address" rows="2" class="w-full bg-light-surface text-charcoal text-body-sm px-3.5 py-2.5 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white focus:ring-1 focus:ring-charcoal outline-none focus-visible:ring-2 focus-visible:ring-charcoal rounded-none" placeholder="Jl. Senopati No. 42B, RT 03 / RW 02, Kebayoran Baru" required><?= esc(old('address', $order['address'] ?? '')) ?></textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
              <div>
                <label for="city" class="block font-mono text-mono-sm uppercase text-charcoal/80 mb-1">
                  City / Regency <span class="text-charcoal">*</span>
                </label>
                <input type="text" id="city" name="city" value="<?= esc(old('city', $order['city'] ?? '')) ?>" class="w-full bg-light-surface text-charcoal text-body-sm px-3.5 py-2.5 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white focus:ring-1 focus:ring-charcoal outline-none focus-visible:ring-2 focus-visible:ring-charcoal rounded-none" placeholder="Jakarta Selatan" required>
              </div>
              <div>
                <label for="province" class="block font-mono text-mono-sm uppercase text-charcoal/80 mb-1">
                  Province <span class="text-charcoal">*</span>
                </label>
                <select id="province" name="province" class="w-full bg-light-surface text-charcoal text-body-sm px-3.5 py-2.5 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white focus:ring-1 focus:ring-charcoal outline-none focus-visible:ring-2 focus-visible:ring-charcoal rounded-none">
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

        <!-- SECTION 3: PAYMENT METHOD & PROOF UPLOAD -->
        <section class="bg-pure-white border border-charcoal/20 p-6">
          <div class="flex items-center justify-between pb-4 border-b border-charcoal/20">
            <div class="flex items-center gap-3">
              <span class="w-7 h-7 bg-charcoal text-pure-white font-mono text-label-sm flex items-center justify-center font-bold">3</span>
              <h2 class="font-headline font-bold text-headline-sm uppercase text-charcoal">
                Payment Method &amp; Instructions
              </h2>
            </div>
            <span class="font-mono text-mono-sm text-charcoal/70 uppercase">Manual Verification</span>
          </div>

          <input type="hidden" id="payment-method-input" name="payment_method" value="<?= esc($selectedMethod) ?>">

          <div class="mt-6">
            <div class="flex border-b border-charcoal/20 gap-2">
              <button type="button" id="tab-qris" data-pay-tab="qris" class="font-headline font-bold text-label-md uppercase px-4 py-2.5 border-b-2 transition-colors flex items-center gap-2 <?= $selectedMethod === 'qris' ? 'border-charcoal text-charcoal' : 'border-transparent text-charcoal/60 hover:text-charcoal' ?>">
                <span class="material-symbols-outlined text-body-lg">qr_code_scanner</span>
                QRIS Instant
              </button>
              <button type="button" id="tab-bca" data-pay-tab="bca" class="font-headline font-bold text-label-md uppercase px-4 py-2.5 border-b-2 transition-colors flex items-center gap-2 <?= $selectedMethod === 'bca' ? 'border-charcoal text-charcoal' : 'border-transparent text-charcoal/60 hover:text-charcoal' ?>">
                <span class="material-symbols-outlined text-body-lg">account_balance</span>
                Bank Transfer (BCA)
              </button>
            </div>

            <!-- PANEL A: QRIS -->
            <div id="panel-qris" class="pt-6 <?= $selectedMethod === 'qris' ? '' : 'hidden' ?>">
              <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-center">
                <div class="md:col-span-5 flex flex-col items-center bg-light-surface p-4 border border-charcoal/30">
                  <div class="bg-pure-white p-3 border-2 border-charcoal shadow-sm">
                    <img src="<?= esc($qrisUrl) ?>" alt="PocketThrift QRIS Payment Code" class="w-44 h-44 object-contain">
                  </div>
                  <div class="mt-3 text-center">
                    <span class="font-mono text-mono-sm text-charcoal font-bold tracking-wider">POCKETTHRIFT INDONESIA</span>
                    <p class="font-body text-body-sm text-charcoal/80 mt-0.5 text-balance">Scan via GoPay, OVO, Dana, BCA Mobile, Livin</p>
                  </div>
                </div>

                <div class="md:col-span-7 space-y-3">
                  <div class="bg-light-surface p-3.5 border border-charcoal/20">
                    <div class="font-mono text-mono-sm uppercase text-charcoal/70">Exact Amount to Transfer</div>
                    <div class="flex items-baseline justify-between mt-1">
                      <span class="font-mono font-bold text-headline-md text-charcoal tabular-nums">
                        <?= esc(rupiah((int) $order['total'])) ?>
                      </span>
                      <button type="button" data-copy-text="<?= esc((string) $order['total']) ?>" data-copy-msg="Exact amount copied!" class="font-mono text-mono-sm text-charcoal underline hover:text-accent transition-colors">
                        Copy Amount
                      </button>
                    </div>
                    <p class="font-mono text-mono-sm text-charcoal/70 mt-1">
                      *Exact amount including <?= esc(rupiah((int) $order['shipping_fee'])) ?> flat courier shipping.
                    </p>
                  </div>

                  <ol class="space-y-2 text-body-sm text-charcoal/80 list-decimal list-inside">
                    <li>Buka aplikasi m-Banking atau E-Wallet pilihanmu.</li>
                    <li>Pilih menu <strong>Scan QRIS</strong> dan arahkan kamera ke QR di samping.</li>
                    <li>Transfer nominal pas: <strong><?= esc(rupiah((int) $order['total'])) ?></strong>.</li>
                    <li>Unggah screenshot bukti bayar pada kolom di bawah sebelum timer habis.</li>
                  </ol>
                </div>
              </div>
            </div>

            <!-- PANEL B: BANK BCA -->
            <div id="panel-bca" class="pt-6 <?= $selectedMethod === 'bca' ? '' : 'hidden' ?>">
              <div class="bg-light-surface border-2 border-charcoal p-5">
                <div class="flex items-center justify-between">
                  <span class="font-headline font-bold text-headline-sm text-charcoal">BANK BCA</span>
                  <span class="bg-charcoal text-pure-white font-mono text-mono-sm px-2 py-0.5">Primary</span>
                </div>
                <div class="mt-3">
                  <div class="font-mono text-mono-sm text-charcoal/70 uppercase">Nomor Rekening</div>
                  <div class="flex items-center justify-between mt-1">
                    <span class="font-mono font-bold text-headline-sm text-charcoal tracking-wider"><?= esc($bankBcaNumber) ?></span>
                    <button type="button" data-copy-text="<?= esc(preg_replace('/\s+/', '', $bankBcaNumber)) ?>" data-copy-msg="BCA account copied!" class="bg-pure-white border border-charcoal px-3 py-1 font-mono text-mono-sm hover:bg-accent transition-colors">
                      Copy
                    </button>
                  </div>
                  <div class="font-body text-body-sm text-charcoal/80 mt-1">
                    Atas Nama: <strong><?= esc($bankBcaName) ?></strong>
                  </div>
                  <div class="mt-3 pt-3 border-t border-charcoal/15 flex items-center justify-between">
                    <span class="font-mono text-mono-sm text-charcoal/70">Exact Transfer: <strong><?= esc(rupiah((int) $order['total'])) ?></strong></span>
                    <button type="button" data-copy-text="<?= esc((string) $order['total']) ?>" data-copy-msg="Exact amount copied!" class="font-mono text-mono-sm underline text-charcoal hover:text-accent">
                      Copy Amount
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <!-- PROOF OF PAYMENT DROPZONE -->
            <div class="mt-8 pt-6 border-t border-charcoal/20">
              <div class="flex items-center justify-between mb-2">
                <label for="payment-proof-input" class="block font-headline font-bold text-label-md uppercase text-charcoal">
                  Upload Bukti Pembayaran (Proof of Payment) <span class="text-charcoal">*</span>
                </label>
                <span class="font-mono text-mono-sm text-charcoal/70">JPG, PNG, WEBP, PDF up to 3MB</span>
              </div>

              <div id="proof-dropzone" class="border-2 border-dashed border-charcoal/40 bg-light-surface hover:border-charcoal hover:bg-pure-white p-6 transition-all text-center cursor-pointer group">
                <input type="file" id="payment-proof-input" name="payment_proof" class="hidden" accept="image/png, image/jpeg, image/webp, application/pdf" <?= $paymentSubmitted ? '' : 'required' ?>>
                <div id="upload-idle-state" class="flex flex-col items-center">
                  <div class="w-12 h-12 bg-pure-white border border-charcoal/30 flex items-center justify-center text-charcoal group-hover:scale-105 transition-transform">
                    <span class="material-symbols-outlined text-headline-md">cloud_upload</span>
                  </div>
                  <div class="font-headline font-bold text-body-md uppercase text-charcoal mt-3">
                    Drop transaction receipt or <span class="underline text-charcoal">browse file</span>
                  </div>
                  <p class="font-body text-body-sm text-charcoal/70 max-w-sm mt-1">
                    Screenshot bukti m-banking atau e-wallet (pastikan nominal <?= esc(rupiah((int) $order['total'])) ?> terlihat jelas).
                  </p>
                </div>

                <div id="upload-success-state" class="hidden flex items-center justify-between bg-pure-white p-3 border border-charcoal">
                  <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-accent text-charcoal flex items-center justify-center border border-charcoal">
                      <span class="material-symbols-outlined text-headline-sm">check_circle</span>
                    </div>
                    <div class="text-left">
                      <span id="uploaded-filename" class="font-mono text-mono-sm font-bold text-charcoal"></span>
                      <div class="font-body text-body-sm text-charcoal/70">
                        Ready for admin verification
                      </div>
                    </div>
                  </div>
                  <button type="button" id="btn-reset-proof" class="text-charcoal hover:text-accent font-mono text-mono-sm underline p-1">
                    Change
                  </button>
                </div>
              </div>

              <div class="flex items-center gap-2 mt-2 text-mono-sm text-charcoal/80">
                <span class="material-symbols-outlined text-body-md">verified_user</span>
                <span>Once verified by admin, stock units are permanently marked <strong>ADOPTED / SOLD</strong> in catalog.</span>
              </div>
            </div>
          </div>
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
                    <?= $paymentSubmitted ? 'disabled' : '' ?>
                    class="w-full bg-charcoal text-pure-white hover:bg-accent hover:text-charcoal disabled:opacity-50 font-headline font-bold text-label-md uppercase tracking-wider py-4 px-4 border-2 border-charcoal transition-all flex items-center justify-center gap-2 cursor-pointer focus-visible:ring-2 focus-visible:ring-charcoal">
              <span class="material-symbols-outlined text-body-lg">check_circle</span>
              <span class="truncate">Confirm Payment · <?= esc(rupiah((int) $order['total'])) ?></span>
            </button>

            <p class="font-mono text-mono-sm text-center text-charcoal/80 leading-relaxed">
              Your payment receipt is forwarded to admin verification while your 1-of-1 lock remains protected.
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

<!-- CONFIRMATION SUCCESS MODAL -->
<div id="success-modal" role="dialog" aria-modal="true" aria-labelledby="success-modal-title" class="fixed inset-0 z-50 bg-charcoal/80 backdrop-blur-sm <?= $paymentSubmitted ? '' : 'hidden' ?> flex items-center justify-center p-4">
  <div class="bg-pure-white border-2 border-charcoal max-w-md w-full p-6 text-center shadow-xl">
    <div class="w-16 h-16 bg-accent text-charcoal flex items-center justify-center mx-auto border-2 border-charcoal mb-4">
      <span class="material-symbols-outlined text-headline-lg font-bold">check</span>
    </div>

    <div class="font-mono text-mono-sm text-charcoal/70 uppercase">Order Ref: #<?= esc($order['order_number']) ?></div>
    <h2 id="success-modal-title" class="font-headline font-extrabold text-headline-md uppercase text-charcoal mt-1">
      Payment Submitted!
    </h2>

    <p class="font-body text-body-sm text-charcoal/80 mt-2">
      Bukti pembayaran diterima. Admin verification is underway — once confirmed, your 1-of-1 items will be marked <strong>ADOPTED / SOLD</strong>.
    </p>

    <div class="mt-4 p-3 bg-light-surface border border-charcoal/20 text-left font-mono text-mono-sm text-charcoal/80 space-y-1">
      <div>• Status: <strong>Menunggu Verifikasi Admin</strong></div>
      <div>• Track your progress anytime in My Orders</div>
    </div>

    <div class="mt-6 flex flex-col gap-2">
      <a href="<?= site_url('orders?order=' . urlencode($order['order_number'])) ?>" class="w-full bg-charcoal text-pure-white hover:bg-accent hover:text-charcoal font-headline font-bold text-label-md uppercase py-3 border-2 border-charcoal transition-colors text-center">
        View My Orders
      </a>
      <a href="<?= site_url('catalog') ?>" class="w-full bg-pure-white text-charcoal hover:bg-light-surface font-mono text-mono-sm py-2 border border-charcoal/30 transition-colors text-center">
        Back to Live Catalog
      </a>
    </div>
  </div>
</div>
