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
    OrderModel::STATUS_COMPLETED     => 'bg-charcoal text-white border-charcoal',
    OrderModel::STATUS_ORDER_CREATED => 'bg-accent text-charcoal border-charcoal',
    OrderModel::STATUS_CANCELLED,
    OrderModel::STATUS_EXPIRED       => 'bg-surface text-gray-pt border-charcoal-soft',
    default                          => 'bg-surface text-charcoal border-charcoal-soft',
};
?>
<div class="bg-white border border-2 border-charcoal p-4 p-md-5">

  <!-- HEADER BAR -->
  <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 pb-4 border-bottom border-charcoal-soft">
    <div>
      <div class="d-flex align-items-center gap-2">
        <span class="font-mono-pt fw-bold text-headline-sm text-charcoal">
          #<?= esc($order['order_number']) ?>
        </span>
        <button type="button"
                data-copy-text="<?= esc($order['order_number']) ?>"
                data-copy-msg="Nomor pesanan disalin!"
                class="btn btn-sm btn-link text-gray-pt p-1 text-decoration-none"
                title="Salin Nomor Pesanan">
          <span class="material-symbols-outlined text-body-lg">content_copy</span>
        </button>
      </div>
      <div class="text-mono-sm text-gray-pt mt-1">
        Dipesan <?= esc(date('d M Y, H:i', strtotime((string) $order['created_at']))) ?> WIB
        <?php if ($hasMethodMeta): ?>
          · Via <?= esc($paymentLabel) ?>
        <?php endif; ?>
      </div>
    </div>

    <div>
      <span class="badge rounded-0 border px-3 py-2 text-label-sm fw-bold text-uppercase <?= $badgeClass ?>">
        <?= esc($statusText) ?>
      </span>
    </div>
  </div>

  <!-- 4-STEP STATUS STEPPER -->
  <section class="py-4 border-bottom border-charcoal-soft" aria-label="Progres pesanan">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
      <span class="text-mono-sm text-uppercase text-charcoal fw-semibold">
        Tahap Pesanan (Status Progres)
      </span>
      <?php if ($status === OrderModel::STATUS_AWAITING_PAYMENT && $txStatusRaw === 'pending'): ?>
        <span class="badge rounded-0 bg-accent text-charcoal border border-charcoal font-mono-pt text-label-sm fw-bold px-2 py-1">
          Pembayaran sedang diproses
        </span>
      <?php elseif ($status === OrderModel::STATUS_AWAITING_PAYMENT && ! empty($order['paid_at']) && $proofUrl !== null): ?>
        <span class="badge rounded-0 bg-surface text-charcoal border border-charcoal font-mono-pt text-label-sm fw-bold px-2 py-1">
          Bukti Pembayaran Lama Tersimpan
        </span>
      <?php elseif ($status === OrderModel::STATUS_EXPIRED): ?>
        <span class="badge rounded-0 bg-surface text-gray-pt border border-charcoal-soft font-mono-pt text-label-sm fw-bold px-2 py-1">
          Waktu Kunci Habis (Item Dilepas)
        </span>
      <?php elseif ($status === OrderModel::STATUS_CANCELLED && ! empty($order['cancel_reason'])): ?>
        <span class="badge rounded-0 bg-surface text-charcoal border border-charcoal font-mono-pt text-label-sm fw-bold px-2 py-1">
          Dibatalkan: <?= esc($order['cancel_reason']) ?>
        </span>
      <?php endif; ?>
    </div>

    <div class="pt-stepper">
      <div class="pt-stepper-track">
        <div id="stepper-progress-fill" class="pt-stepper-fill" style="width: <?= esc($progressPct) ?>;"></div>
      </div>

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
          $stepClass = $isDone ? 'is-done' : ($isCurrent ? 'is-active' : '');
      ?>
        <div id="step-node-<?= esc((string) $idx) ?>" class="pt-step <?= $stepClass ?>">
          <div class="pt-step-circle">
            <?php if ($isDone): ?>
              <span class="material-symbols-outlined text-body-sm fw-bold">check</span>
            <?php elseif ($isCurrent): ?>
              <span class="material-symbols-outlined text-body-sm fw-bold"><?= esc($s['icon']) ?></span>
            <?php else: ?>
              <?= esc((string) $idx) ?>
            <?php endif; ?>
          </div>
          <div class="text-label-sm text-uppercase fw-bold text-charcoal">
            <?= esc($s['top']) ?>
          </div>
          <span class="text-mono-sm text-gray-pt d-none d-sm-block"><?= esc($s['sub']) ?></span>
          <span class="text-mono-sm text-gray-pt">
            <?= ! empty($s['ts']) ? esc(date('d M, H:i', strtotime((string) $s['ts']))) : '—' ?>
          </span>
        </div>
      <?php endforeach; ?>
    </div>

    <?php if (in_array($status, [OrderModel::STATUS_SHIPPED, OrderModel::STATUS_COMPLETED], true) && ! empty($order['tracking_number'])): ?>
      <div class="mt-4 bg-surface border border-2 border-charcoal p-3">
        <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
          <div>
            <div class="text-mono-sm text-uppercase text-gray-pt">Nomor Resi Pengiriman</div>
            <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
              <span class="material-symbols-outlined text-headline-sm text-charcoal">inventory_2</span>
              <span class="font-mono-pt fw-bold text-headline-sm text-charcoal">
                <?= esc($order['tracking_number']) ?>
              </span>
              <button type="button"
                      data-copy-text="<?= esc($order['tracking_number']) ?>"
                      data-copy-msg="Nomor resi disalin!"
                      class="btn btn-pt btn-pt-outline btn-sm py-1 px-2 text-mono-sm">
                Salin
              </button>
            </div>
          </div>

          <div class="text-start text-sm-end">
            <span class="text-mono-sm text-uppercase text-gray-pt d-block">Jasa Kurir</span>
            <div class="text-label-md fw-bold text-charcoal"><?= esc($order['courier'] ?: 'Kurir Reguler') ?></div>
          </div>
        </div>
      </div>
    <?php elseif ($hasActiveLock): ?>
      <div class="mt-4 bg-surface border border-2 border-charcoal p-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
        <div>
          <div class="text-mono-sm text-uppercase text-gray-pt">Kunci Stok 1-of-1 Aktif</div>
          <div class="text-body-sm text-charcoal mt-1">
            Sisa waktu pembayaran:
            <strong data-order-countdown
                    data-expires-ms="<?= esc((string) $expiresAtMs) ?>"
                    data-server-now-ms="<?= esc((string) $nowMs) ?>"
                    class="font-mono-pt fw-bold text-charcoal">
              <?= esc($initMins . ':' . $initSecs) ?>
            </strong>
            <span class="text-mono-sm text-gray-pt">(hingga <?= esc(date('H:i', strtotime((string) $order['expires_at']))) ?> WIB)</span>
          </div>
        </div>

        <?php if ($snapToken !== ''): ?>
          <button type="button"
                  data-resume-snap="<?= esc($snapToken) ?>"
                  data-status-url="<?= esc($statusUrl) ?>"
                  data-orders-url="<?= esc($ordersUrl) ?>"
                  class="btn btn-pt btn-pt-primary px-3 py-2 text-label-sm text-nowrap">
            Lanjutkan Pembayaran
          </button>
        <?php else: ?>
          <a href="<?= site_url('checkout/' . urlencode($order['order_number'])) ?>"
             class="btn btn-pt btn-pt-primary px-3 py-2 text-label-sm text-nowrap text-decoration-none">
            Lanjutkan Pembayaran
          </a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- ORDERED ITEMS -->
  <section class="py-4 border-bottom border-charcoal-soft">
    <div class="d-flex align-items-center justify-content-between mb-3">
      <h2 class="text-headline-sm text-uppercase text-charcoal mb-0">
        Item Pesanan (<?= esc((string) count($orderItems)) ?>)
      </h2>
      <span class="text-mono-sm text-gray-pt text-uppercase">Koleksi 1-of-1 Terkurasi</span>
    </div>

    <div class="d-flex flex-column gap-3">
      <?php foreach ($orderItems as $oItem): ?>
        <div class="d-flex align-items-start justify-content-between gap-3 p-3 bg-surface border border-charcoal-soft">
          <div class="d-flex align-items-start gap-3">
            <img src="<?= esc(item_image_url($oItem['image_front'] ?? null)) ?>" alt="<?= esc($oItem['item_name']) ?>" class="object-fit-cover border border-charcoal-soft flex-shrink-0" style="width: 64px; height: 80px;">
            <div>
              <span class="badge rounded-0 bg-charcoal text-accent font-mono-pt text-mono-sm px-1 py-0 text-uppercase">
                <?= $stepIndex >= 2 ? 'MILIKMU' : 'DIKUNCI' ?>
              </span>
              <h3 class="text-label-md fw-bold text-uppercase text-charcoal mt-1 mb-1">
                <?= esc($oItem['item_name']) ?>
              </h3>
              <div class="text-mono-sm text-gray-pt">
                SKU: <?= esc($oItem['sku'] ?? '-') ?> · Ukuran: <?= esc($oItem['size'] ?? '-') ?>
              </div>
            </div>
          </div>
          <span class="font-mono-pt fw-bold text-body-lg text-charcoal text-nowrap"><?= esc(rupiah((int) $oItem['price'])) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- PAYMENT DETAILS & DESTINATION -->
  <section class="py-4 border-bottom border-charcoal-soft">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
      <h2 class="text-headline-sm text-uppercase text-charcoal mb-0">
        Detail Pembayaran &amp; Pengiriman
      </h2>
      <?php if (! empty($order['confirmed_at'])): ?>
        <span class="badge rounded-0 bg-charcoal text-white font-mono-pt text-mono-sm px-2 py-1 text-uppercase">Pembayaran Lunas</span>
      <?php elseif ($txStatusRaw === 'pending'): ?>
        <span class="badge rounded-0 bg-accent text-charcoal font-mono-pt text-mono-sm px-2 py-1 text-uppercase fw-bold">Pembayaran Sedang Diproses</span>
      <?php endif; ?>
    </div>

    <div class="row g-3">
      <div class="col-12 col-sm-6">
        <?php if ($proofUrl !== null): ?>
          <!-- LEGACY ORDER WITH PROOF THUMBNAIL (READ-ONLY) -->
          <div class="bg-surface border border-charcoal-soft p-3 h-100 d-flex align-items-center gap-3">
            <div class="bg-white border border-charcoal-soft d-flex align-items-center justify-content-center flex-shrink-0 overflow-hidden" style="width: 56px; height: 64px;">
              <?php if (! $isPdfProof): ?>
                <img src="<?= esc($proofUrl) ?>" alt="Thumbnail bukti pembayaran" class="w-100 h-100 object-fit-cover">
              <?php else: ?>
                <span class="material-symbols-outlined text-headline-md text-charcoal">receipt_long</span>
              <?php endif; ?>
            </div>
            <div>
              <div class="text-mono-sm fw-bold text-charcoal">
                <?= esc($paymentLabel) ?>
              </div>
              <?php if (! empty($order['paid_at'])): ?>
                <div class="text-mono-sm text-gray-pt">
                  Dibayar: <?= esc(date('d M, H:i', strtotime((string) $order['paid_at']))) ?> WIB
                </div>
              <?php endif; ?>
              <button type="button"
                      data-open-receipt="<?= esc($proofUrl) ?>"
                      data-receipt-pdf="<?= $isPdfProof ? '1' : '0' ?>"
                      data-receipt-order="<?= esc($order['order_number']) ?>"
                      data-receipt-total="<?= esc(rupiah((int) $order['total'])) ?>"
                      class="btn btn-link font-mono-pt text-mono-sm text-charcoal text-decoration-underline p-0 mt-1">
                Lihat Bukti Penuh
              </button>
            </div>
          </div>
        <?php else: ?>
          <!-- GATEWAY ORDER: NO PROOF THUMBNAIL -->
          <div class="bg-surface border border-charcoal-soft p-3 h-100 d-flex flex-column gap-1">
            <div class="text-mono-sm text-uppercase text-gray-pt">Metode Pembayaran</div>
            <div class="text-label-md fw-bold text-charcoal">
              <?= esc($paymentLabel) ?>
            </div>
            <?php if ($txStatusRaw !== ''): ?>
              <div class="text-mono-sm text-charcoal">
                Status: <strong><?= esc($txStatusLabel) ?></strong>
              </div>
            <?php endif; ?>
            <?php if (! empty($order['transaction_id'])): ?>
              <div class="text-mono-sm text-gray-pt text-truncate">
                Ref: <?= esc($order['transaction_id']) ?>
              </div>
            <?php endif; ?>
            <?php if (! empty($order['paid_at'])): ?>
              <div class="text-mono-sm text-gray-pt">
                Dibayar: <?= esc(date('d M Y, H:i', strtotime((string) $order['paid_at']))) ?> WIB
              </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="col-12 col-sm-6">
        <div class="bg-surface border border-charcoal-soft p-3 h-100">
          <div class="text-mono-sm text-uppercase text-gray-pt">Dikirim Ke</div>
          <?php if (! empty($order['recipient_name'])): ?>
            <div class="text-label-md fw-bold text-charcoal mt-1">
              <?= esc($order['recipient_name']) ?> (<?= esc($order['recipient_phone']) ?>)
            </div>
            <p class="text-body-sm text-charcoal mt-1 mb-0">
              <?= esc($order['address']) ?>, <?= esc($order['city']) ?>, <?= esc($order['province']) ?> <?= esc($order['postal_code']) ?>
            </p>
          <?php else: ?>
            <p class="text-mono-sm text-gray-pt mt-1 mb-0">Alamat pengiriman belum dilengkapi.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>

  <!-- PRICE BREAKDOWN -->
  <div class="pt-4 d-flex flex-column gap-2 text-body-sm">
    <div class="d-flex justify-content-between align-items-center text-gray-pt">
      <span>Subtotal Item (<?= esc((string) count($orderItems)) ?> pcs)</span>
      <span class="font-mono-pt fw-semibold text-charcoal"><?= esc(rupiah((int) $order['subtotal'])) ?></span>
    </div>
    <div class="d-flex justify-content-between align-items-center text-gray-pt">
      <span>Ongkos Kirim (<?= esc($order['courier'] ?: 'Ongkir Flat') ?>)</span>
      <span class="font-mono-pt fw-semibold text-charcoal"><?= esc(rupiah((int) $order['shipping_fee'])) ?></span>
    </div>
    <div class="pt-3 border-top border-2 border-charcoal d-flex justify-content-between align-items-center">
      <span class="text-label-md fw-bold text-uppercase text-charcoal">Total Pembayaran</span>
      <span class="font-mono-pt fw-bold text-headline-md text-charcoal">
        <?= esc(rupiah((int) $order['total'])) ?>
      </span>
    </div>
  </div>

  <!-- BUYER ACTION FOOTER -->
  <?php if ($status === OrderModel::STATUS_SHIPPED): ?>
    <div class="mt-4 pt-4 border-top border-charcoal-soft">
      <form action="<?= site_url('orders/' . urlencode($order['order_number']) . '/complete') ?>" method="POST">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-pt btn-pt-primary w-100 py-3 text-label-md fw-bold">
          Pesanan Diterima (Selesai)
        </button>
      </form>
    </div>
  <?php endif; ?>

</div>
