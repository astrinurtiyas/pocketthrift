<?php
use App\Models\OrderModel;

$status        = (string) ($order['status'] ?? OrderModel::STATUS_AWAITING_PAYMENT);
$statusText    = OrderModel::statusLabel($status);
$orderItems    = $order['items'] ?? [];
$proofUrl      = ! empty($order['payment_proof_path']) ? site_url('orders/' . urlencode($order['order_number']) . '/proof') : null;
$isPdfProof    = $proofUrl !== null && str_ends_with(strtolower((string) $order['payment_proof_path']), '.pdf');
$paymentLabel  = OrderModel::paymentLabel($order['payment_type'] ?? null, $order['payment_method'] ?? null);
$txStatusRaw   = strtolower(trim((string) ($order['transaction_status'] ?? '')));
$txStatusLabel = OrderModel::transactionStatusLabel($txStatusRaw !== '' ? $txStatusRaw : null);
$hasMethodMeta = ! empty($order['payment_type']) || ! empty($order['payment_method']);

$nowMs         = isset($serverNowMs) ? (int) $serverNowMs : (int) round(microtime(true) * 1000);
$expiresAtMs   = ! empty($order['expires_at']) ? strtotime((string) $order['expires_at']) * 1000 : 0;
$remainingSec  = max(0, (int) floor(($expiresAtMs - $nowMs) / 1000));
$hasActiveLock = $status === OrderModel::STATUS_AWAITING_PAYMENT
    && empty($order['paid_at'])
    && $remainingSec > 0;
$initMins      = str_pad((string) floor($remainingSec / 60), 2, '0', STR_PAD_LEFT);
$initSecs      = str_pad((string) ($remainingSec % 60), 2, '0', STR_PAD_LEFT);
$snapToken     = trim((string) ($order['snap_token'] ?? ''));
$statusUrl     = site_url('checkout/' . urlencode($order['order_number']) . '/status');
$ordersUrl     = site_url('orders?order=' . urlencode($order['order_number']));

$stepIndex = match ($status) {
    OrderModel::STATUS_AWAITING_PAYMENT => 1,
    OrderModel::STATUS_ORDER_CREATED    => 2,
    OrderModel::STATUS_SHIPPED          => 3,
    OrderModel::STATUS_COMPLETED        => 4,
    default                             => 0,
};

$progressPct = match ($stepIndex) {
    1       => '12%',
    2       => '42%',
    3       => '72%',
    4       => '100%',
    default => '0%',
};

$badgeClass = match ($status) {
    OrderModel::STATUS_SHIPPED       => 'bg-charcoal text-accent border-charcoal',
    OrderModel::STATUS_COMPLETED     => 'bg-charcoal text-pure-white border-charcoal',
    OrderModel::STATUS_ORDER_CREATED => 'bg-accent text-charcoal border-charcoal',
    default                          => 'bg-light-surface text-charcoal border-charcoal/40',
};
?>
<div class="bg-pure-white border-2 border-charcoal p-6 md:p-8 shadow-sm">

  <!-- HEADER BAR -->
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-charcoal/20">
    <div>
      <div class="flex items-center gap-2">
        <span class="font-mono font-bold text-headline-sm text-charcoal">
          #<?= esc($order['order_number']) ?>
        </span>
        <button type="button"
                data-copy-text="<?= esc($order['order_number']) ?>"
                data-copy-msg="Nomor pesanan disalin!"
                class="text-charcoal/60 hover:text-charcoal transition-colors p-1"
                title="Salin Nomor Pesanan">
          <span class="material-symbols-outlined text-body-lg">content_copy</span>
        </button>
      </div>
      <div class="font-mono text-mono-sm text-charcoal/70 mt-0.5">
        Dipesan <?= esc(date('d M Y, H:i', strtotime((string) $order['created_at']))) ?> WIB
        <?php if ($hasMethodMeta): ?>
          · Via <?= esc($paymentLabel) ?>
        <?php endif; ?>
      </div>
    </div>

    <div>
      <span class="<?= $badgeClass ?> font-headline text-label-sm font-extrabold uppercase px-3 py-1 tracking-wider border inline-block">
        <?= esc($statusText) ?>
      </span>
    </div>
  </div>

  <!-- 4-STEP STATUS STEPPER -->
  <section class="py-8 border-b border-charcoal/20" aria-label="Progres pesanan">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-6">
      <span class="font-mono text-mono-sm uppercase text-charcoal/80 font-semibold">
        Tahap Pesanan (Status Progres)
      </span>
      <?php if ($status === OrderModel::STATUS_AWAITING_PAYMENT && $txStatusRaw === 'pending'): ?>
        <span class="bg-accent/30 border border-charcoal px-2.5 py-0.5 font-mono text-label-sm font-bold text-charcoal">
          Pembayaran sedang diproses
        </span>
      <?php elseif ($status === OrderModel::STATUS_AWAITING_PAYMENT && ! empty($order['paid_at']) && $proofUrl !== null): ?>
        <span class="bg-light-surface border border-charcoal px-2.5 py-0.5 font-mono text-label-sm font-bold text-charcoal">
          Bukti Pembayaran Lama Tersimpan
        </span>
      <?php elseif ($status === OrderModel::STATUS_EXPIRED): ?>
        <span class="bg-light-surface border border-charcoal/40 px-2.5 py-0.5 font-mono text-label-sm font-bold text-charcoal">
          Waktu Kunci Habis (Item Dilepas)
        </span>
      <?php elseif ($status === OrderModel::STATUS_CANCELLED && ! empty($order['cancel_reason'])): ?>
        <span class="bg-light-surface border border-charcoal px-2.5 py-0.5 font-mono text-label-sm font-bold text-charcoal">
          Dibatalkan: <?= esc($order['cancel_reason']) ?>
        </span>
      <?php endif; ?>
    </div>

    <div class="relative">
      <div class="absolute top-4 left-6 right-6 h-0.5 bg-charcoal/20 z-0"></div>
      <div class="absolute top-4 left-6 h-0.5 bg-charcoal z-0 transition-all duration-500" style="width: <?= esc($progressPct) ?>;"></div>

      <div class="grid grid-cols-4 gap-2 relative z-10 text-center">
        <?php
        $steps = [
            1 => ['top' => 'Menunggu', 'sub' => 'Pembayaran', 'ts' => $order['created_at'] ?? null, 'icon' => 'payments'],
            2 => ['top' => 'Pesanan', 'sub' => 'Dibuat', 'ts' => $order['confirmed_at'] ?? null, 'icon' => 'inventory'],
            3 => ['top' => 'Dikirim', 'sub' => 'Dalam Perjalanan', 'ts' => $order['shipped_at'] ?? null, 'icon' => 'local_shipping'],
            4 => ['top' => 'Selesai', 'sub' => 'Diterima', 'ts' => $order['completed_at'] ?? null, 'icon' => 'verified'],
        ];
        foreach ($steps as $idx => $s):
            $isDone    = $stepIndex > $idx || ($stepIndex === 4 && $idx === 4);
            $isCurrent = $stepIndex === $idx && $stepIndex < 4;
        ?>
          <div class="flex flex-col items-center">
            <?php if ($isDone): ?>
              <div class="w-8 h-8 rounded-full bg-charcoal text-pure-white flex items-center justify-center font-mono text-mono-sm font-bold border-2 border-charcoal">
                <span class="material-symbols-outlined text-body-md font-bold">check</span>
              </div>
            <?php elseif ($isCurrent): ?>
              <div class="w-8 h-8 rounded-full bg-accent text-charcoal flex items-center justify-center font-mono text-mono-sm font-bold border-2 border-charcoal animate-pulse">
                <span class="material-symbols-outlined text-body-md font-bold"><?= esc($s['icon']) ?></span>
              </div>
            <?php else: ?>
              <div class="w-8 h-8 rounded-full bg-pure-white text-charcoal flex items-center justify-center font-mono text-mono-sm font-bold border-2 border-charcoal">
                <?= esc((string) $idx) ?>
              </div>
            <?php endif; ?>

            <div class="mt-2 font-headline font-bold text-label-sm uppercase text-charcoal">
              <?= esc($s['top']) ?>
            </div>
            <span class="font-mono text-mono-sm text-charcoal/80 hidden sm:block"><?= esc($s['sub']) ?></span>
            <span class="font-mono text-mono-sm text-charcoal/70 mt-0.5">
              <?= ! empty($s['ts']) ? esc(date('d M, H:i', strtotime((string) $s['ts']))) : '—' ?>
            </span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <?php if (in_array($status, [OrderModel::STATUS_SHIPPED, OrderModel::STATUS_COMPLETED], true) && ! empty($order['tracking_number'])): ?>
      <div class="mt-8 bg-light-surface border-2 border-charcoal p-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div>
            <div class="font-mono text-mono-sm uppercase text-charcoal/70">Nomor Resi Pengiriman</div>
            <div class="flex items-center gap-2 mt-1">
              <span class="material-symbols-outlined text-headline-sm text-charcoal">inventory_2</span>
              <span class="font-mono font-bold text-headline-sm text-charcoal tracking-wider">
                <?= esc($order['tracking_number']) ?>
              </span>
              <button type="button"
                      data-copy-text="<?= esc($order['tracking_number']) ?>"
                      data-copy-msg="Nomor resi disalin!"
                      class="bg-pure-white border border-charcoal/40 px-2 py-0.5 font-mono text-mono-sm hover:bg-accent transition-colors">
                Salin
              </button>
            </div>
          </div>

          <div class="text-left sm:text-right">
            <span class="font-mono text-mono-sm uppercase text-charcoal/70">Jasa Kurir</span>
            <div class="font-headline font-bold text-label-md text-charcoal"><?= esc($order['courier'] ?: 'Kurir Reguler') ?></div>
          </div>
        </div>
      </div>
    <?php elseif ($hasActiveLock): ?>
      <div class="mt-6 bg-light-surface border-2 border-charcoal p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <div class="font-mono text-mono-sm uppercase text-charcoal/70">Kunci Stok 1-of-1 Aktif</div>
          <div class="font-body text-body-sm text-charcoal mt-0.5">
            Sisa waktu pembayaran:
            <strong data-order-countdown
                    data-expires-ms="<?= esc((string) $expiresAtMs) ?>"
                    data-server-now-ms="<?= esc((string) $nowMs) ?>"
                    class="font-mono font-extrabold text-charcoal tabular-nums">
              <?= esc($initMins . ':' . $initSecs) ?>
            </strong>
            <span class="font-mono text-mono-sm text-charcoal/70">(hingga <?= esc(date('H:i', strtotime((string) $order['expires_at']))) ?> WIB)</span>
          </div>
        </div>

        <?php if ($snapToken !== ''): ?>
          <button type="button"
                  data-resume-snap="<?= esc($snapToken) ?>"
                  data-status-url="<?= esc($statusUrl) ?>"
                  data-orders-url="<?= esc($ordersUrl) ?>"
                  class="bg-charcoal text-pure-white hover:bg-accent hover:text-charcoal font-headline font-bold text-label-sm uppercase px-4 py-2.5 border-2 border-charcoal transition-colors text-center cursor-pointer whitespace-nowrap">
            Lanjutkan Pembayaran
          </button>
        <?php else: ?>
          <a href="<?= site_url('checkout/' . urlencode($order['order_number'])) ?>"
             class="bg-charcoal text-pure-white hover:bg-accent hover:text-charcoal font-headline font-bold text-label-sm uppercase px-4 py-2.5 border-2 border-charcoal transition-colors text-center whitespace-nowrap">
            Lanjutkan Pembayaran
          </a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- ORDERED ITEMS -->
  <section class="py-6 border-b border-charcoal/20">
    <div class="flex items-center justify-between mb-4">
      <h2 class="font-headline font-bold text-headline-sm uppercase text-charcoal">
        Item Pesanan (<?= esc((string) count($orderItems)) ?>)
      </h2>
      <span class="font-mono text-mono-sm text-charcoal/70 uppercase">Koleksi 1-of-1 Terkurasi</span>
    </div>

    <div class="space-y-4">
      <?php foreach ($orderItems as $oItem): ?>
        <div class="flex items-start justify-between gap-4 p-3 bg-light-surface border border-charcoal/20">
          <div class="flex items-start gap-3">
            <img src="<?= esc(item_image_url($oItem['image_front'] ?? null)) ?>" alt="<?= esc($oItem['item_name']) ?>" class="w-16 h-20 object-cover border border-charcoal/20">
            <div>
              <div class="inline-block bg-charcoal text-accent font-mono text-mono-sm px-1.5 py-0.2 leading-none uppercase">
                <?= $stepIndex >= 2 ? 'MILIKMU' : 'DIKUNCI' ?>
              </div>
              <h3 class="font-headline font-bold text-label-md uppercase text-charcoal mt-1">
                <?= esc($oItem['item_name']) ?>
              </h3>
              <div class="font-mono text-mono-sm text-charcoal/70 mt-0.5">
                SKU: <?= esc($oItem['sku'] ?? '-') ?> · Ukuran: <?= esc($oItem['size'] ?? '-') ?>
              </div>
            </div>
          </div>
          <span class="font-mono font-bold text-body-lg text-charcoal"><?= esc(rupiah((int) $oItem['price'])) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- PAYMENT DETAILS & DESTINATION -->
  <section class="py-6 border-b border-charcoal/20">
    <div class="flex items-center justify-between mb-4">
      <h2 class="font-headline font-bold text-headline-sm uppercase text-charcoal">
        Detail Pembayaran &amp; Pengiriman
      </h2>
      <?php if (! empty($order['confirmed_at'])): ?>
        <span class="bg-charcoal text-pure-white font-mono text-mono-sm px-2 py-0.5 uppercase">Pembayaran Lunas</span>
      <?php elseif ($txStatusRaw === 'pending'): ?>
        <span class="bg-accent text-charcoal font-mono text-mono-sm px-2 py-0.5 uppercase font-bold">Pembayaran Sedang Diproses</span>
      <?php endif; ?>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <?php if ($proofUrl !== null): ?>
        <!-- LEGACY ORDER WITH PROOF THUMBNAIL (READ-ONLY) -->
        <div class="bg-light-surface border border-charcoal/30 p-3 flex items-center gap-3">
          <div class="w-14 h-16 bg-pure-white border border-charcoal/30 flex items-center justify-center flex-shrink-0 overflow-hidden">
            <?php if (! $isPdfProof): ?>
              <img src="<?= esc($proofUrl) ?>" alt="Thumbnail bukti pembayaran" class="w-full h-full object-cover">
            <?php else: ?>
              <span class="material-symbols-outlined text-headline-md text-charcoal">receipt_long</span>
            <?php endif; ?>
          </div>
          <div>
            <div class="font-mono text-mono-sm font-bold text-charcoal">
              <?= esc($paymentLabel) ?>
            </div>
            <?php if (! empty($order['paid_at'])): ?>
              <div class="font-mono text-mono-sm text-charcoal/70">
                Dibayar: <?= esc(date('d M, H:i', strtotime((string) $order['paid_at']))) ?> WIB
              </div>
            <?php endif; ?>
            <button type="button"
                    data-open-receipt="<?= esc($proofUrl) ?>"
                    data-receipt-pdf="<?= $isPdfProof ? '1' : '0' ?>"
                    data-receipt-order="<?= esc($order['order_number']) ?>"
                    data-receipt-total="<?= esc(rupiah((int) $order['total'])) ?>"
                    class="font-mono text-mono-sm text-charcoal underline hover:text-accent transition-colors mt-1 block">
              Lihat Bukti Penuh
            </button>
          </div>
        </div>
      <?php else: ?>
        <!-- GATEWAY ORDER: NO PROOF THUMBNAIL -->
        <div class="bg-light-surface border border-charcoal/30 p-3 space-y-1">
          <div class="font-mono text-mono-sm uppercase text-charcoal/70">Metode Pembayaran</div>
          <div class="font-headline font-bold text-label-md text-charcoal">
            <?= esc($paymentLabel) ?>
          </div>
          <?php if ($txStatusRaw !== ''): ?>
            <div class="font-mono text-mono-sm text-charcoal/80">
              Status: <strong><?= esc($txStatusLabel) ?></strong>
            </div>
          <?php endif; ?>
          <?php if (! empty($order['transaction_id'])): ?>
            <div class="font-mono text-mono-sm text-charcoal/70 truncate">
              Ref: <?= esc($order['transaction_id']) ?>
            </div>
          <?php endif; ?>
          <?php if (! empty($order['paid_at'])): ?>
            <div class="font-mono text-mono-sm text-charcoal/70">
              Dibayar: <?= esc(date('d M Y, H:i', strtotime((string) $order['paid_at']))) ?> WIB
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <div class="bg-light-surface border border-charcoal/30 p-3">
        <div class="font-mono text-mono-sm uppercase text-charcoal/70">Dikirim Ke</div>
        <?php if (! empty($order['recipient_name'])): ?>
          <div class="font-headline font-bold text-label-md text-charcoal mt-1">
            <?= esc($order['recipient_name']) ?> (<?= esc($order['recipient_phone']) ?>)
          </div>
          <p class="font-body text-body-sm text-charcoal/80 mt-0.5">
            <?= esc($order['address']) ?>, <?= esc($order['city']) ?>, <?= esc($order['province']) ?> <?= esc($order['postal_code']) ?>
          </p>
        <?php else: ?>
          <p class="font-mono text-mono-sm text-charcoal/70 mt-1">Alamat pengiriman belum dilengkapi.</p>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <!-- PRICE BREAKDOWN -->
  <div class="pt-6 space-y-2 font-body text-body-sm">
    <div class="flex justify-between items-center text-charcoal/80">
      <span>Subtotal Item (<?= esc((string) count($orderItems)) ?> pcs)</span>
      <span class="font-mono font-semibold text-charcoal"><?= esc(rupiah((int) $order['subtotal'])) ?></span>
    </div>
    <div class="flex justify-between items-center text-charcoal/80">
      <span>Ongkos Kirim (<?= esc($order['courier'] ?: 'Ongkir Flat') ?>)</span>
      <span class="font-mono font-semibold text-charcoal"><?= esc(rupiah((int) $order['shipping_fee'])) ?></span>
    </div>
    <div class="pt-4 border-t-2 border-charcoal flex justify-between items-center">
      <div>
        <span class="font-headline font-extrabold text-label-md uppercase text-charcoal">Total Pembayaran</span>
      </div>
      <span class="font-mono font-extrabold text-headline-md text-charcoal tabular-nums">
        <?= esc(rupiah((int) $order['total'])) ?>
      </span>
    </div>
  </div>

  <!-- BUYER ACTION FOOTER -->
  <?php if ($status === OrderModel::STATUS_SHIPPED): ?>
    <div class="mt-8 pt-6 border-t border-charcoal/20 flex flex-col sm:flex-row gap-3">
      <form action="<?= site_url('orders/' . urlencode($order['order_number']) . '/complete') ?>" method="POST" class="flex-1">
        <?= csrf_field() ?>
        <button type="submit" class="w-full bg-charcoal text-pure-white hover:bg-accent hover:text-charcoal font-headline font-bold text-label-md uppercase py-3.5 px-4 border-2 border-charcoal transition-all text-center focus-visible:ring-2 focus-visible:ring-charcoal">
          Pesanan Diterima (Selesai)
        </button>
      </form>
    </div>
  <?php endif; ?>

</div>
