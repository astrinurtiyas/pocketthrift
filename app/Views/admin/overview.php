<?php
use App\Models\OrderModel;

$needsRefundList  = $needsRefundOrders ?? [];
$needsRefundCount = (int) ($stats['needsRefundOrders'] ?? count($needsRefundList));
?>
<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<!-- STAT CARDS: ITEMS & ORDERS -->
<section aria-label="Metric summary cards" class="row row-cols-2 row-cols-lg-3 row-cols-xl-6 g-3">

  <div class="col">
    <div class="pt-card border border-2 border-charcoal p-3 h-100 d-flex flex-column justify-content-between">
      <div class="d-flex align-items-center justify-content-between text-gray-pt">
        <span class="text-mono-sm text-uppercase fw-bold text-charcoal">Available Items</span>
        <span class="material-symbols-outlined text-headline-sm text-charcoal">check_box</span>
      </div>
      <div class="mt-3 d-flex align-items-baseline justify-content-between">
        <span class="font-mono-pt fw-bold text-headline-lg text-charcoal"><?= esc((string) ($stats['availableItems'] ?? 0)) ?></span>
        <span class="badge rounded-0 bg-surface text-charcoal font-mono-pt text-mono-sm border border-charcoal-soft">1-of-1</span>
      </div>
    </div>
  </div>

  <div class="col">
    <div class="pt-card border border-2 border-charcoal p-3 h-100 d-flex flex-column justify-content-between">
      <div class="d-flex align-items-center justify-content-between text-gray-pt">
        <span class="text-mono-sm text-uppercase fw-bold text-charcoal">Booked (Locked)</span>
        <span class="material-symbols-outlined text-headline-sm text-charcoal">lock_clock</span>
      </div>
      <div class="mt-3 d-flex align-items-baseline justify-content-between">
        <span class="font-mono-pt fw-bold text-headline-lg text-charcoal"><?= esc((string) ($stats['bookedItems'] ?? 0)) ?></span>
        <span class="pt-badge pt-badge-booked rounded-0">15m Lock</span>
      </div>
    </div>
  </div>

  <div class="col">
    <div class="pt-card border border-2 border-charcoal p-3 h-100 d-flex flex-column justify-content-between">
      <div class="d-flex align-items-center justify-content-between text-gray-pt">
        <span class="text-mono-sm text-uppercase fw-bold text-charcoal">Sold Items</span>
        <span class="material-symbols-outlined text-headline-sm text-charcoal">verified</span>
      </div>
      <div class="mt-3 d-flex align-items-baseline justify-content-between">
        <span class="font-mono-pt fw-bold text-headline-lg text-charcoal"><?= esc((string) ($stats['soldItems'] ?? 0)) ?></span>
        <span class="badge rounded-0 bg-charcoal text-white font-mono-pt text-mono-sm">Adopted</span>
      </div>
    </div>
  </div>

  <div class="col">
    <div class="pt-card border border-2 border-charcoal p-3 h-100 d-flex flex-column justify-content-between">
      <div class="d-flex align-items-center justify-content-between text-gray-pt">
        <span class="text-mono-sm text-uppercase fw-bold text-charcoal">Awaiting Payment</span>
        <span class="material-symbols-outlined text-headline-sm text-charcoal">payments</span>
      </div>
      <div class="mt-3 d-flex align-items-baseline justify-content-between">
        <span class="font-mono-pt fw-bold text-headline-lg text-charcoal"><?= esc((string) ($stats['awaitingPaymentOrders'] ?? 0)) ?></span>
        <span class="badge rounded-0 bg-accent text-charcoal font-mono-pt text-mono-sm fw-bold border border-charcoal">Active Lock</span>
      </div>
    </div>
  </div>

  <div class="col">
    <div class="bg-charcoal text-white border border-2 border-charcoal p-3 h-100 d-flex flex-column justify-content-between">
      <div class="d-flex align-items-center justify-content-between">
        <span class="text-mono-sm text-uppercase fw-bold text-accent">Need Shipping</span>
        <span class="material-symbols-outlined text-headline-sm text-accent">local_shipping</span>
      </div>
      <div class="mt-3 d-flex align-items-baseline justify-content-between">
        <span class="font-mono-pt fw-bold text-headline-lg text-accent"><?= esc((string) ($stats['needShippingOrders'] ?? 0)) ?></span>
        <span class="badge rounded-0 bg-white text-charcoal font-mono-pt text-mono-sm fw-bold">Action Req.</span>
      </div>
    </div>
  </div>

  <div class="col">
    <div class="pt-card border border-2 border-charcoal p-3 h-100 d-flex flex-column justify-content-between">
      <div class="d-flex align-items-center justify-content-between text-gray-pt">
        <span class="text-mono-sm text-uppercase fw-bold text-charcoal">Completed</span>
        <span class="material-symbols-outlined text-headline-sm text-charcoal">inventory_2</span>
      </div>
      <div class="mt-3 d-flex align-items-baseline justify-content-between">
        <span class="font-mono-pt fw-bold text-headline-lg text-charcoal"><?= esc((string) ($stats['completedOrders'] ?? 0)) ?></span>
        <span class="badge rounded-0 bg-surface text-charcoal font-mono-pt text-mono-sm border border-charcoal-soft">Selesai</span>
      </div>
    </div>
  </div>

</section>

<!-- COMPACT MONTH-TO-DATE REPORT CARD -->
<?php $mtd = $monthToDate ?? ['revenue' => 0, 'paid_orders' => 0]; ?>
<section aria-label="Ringkasan laporan bulan ini" class="bg-white border border-2 border-charcoal p-3 p-md-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
  <div class="d-flex align-items-center gap-3">
    <div class="bg-accent text-charcoal border border-charcoal d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px;">
      <span class="material-symbols-outlined text-headline-md" aria-hidden="true">bar_chart</span>
    </div>
    <div>
      <span class="text-mono-sm text-uppercase text-gray-pt fw-bold">Bulan Ini</span>
      <div class="d-flex flex-wrap align-items-baseline gap-3">
        <span class="font-mono-pt fw-bold text-headline-lg text-charcoal"><?= esc(rupiah((int) ($mtd['revenue'] ?? 0))) ?></span>
        <span class="text-mono-sm text-charcoal">
          <strong><?= esc((string) ($mtd['paid_orders'] ?? 0)) ?></strong> pesanan dibayar
        </span>
      </div>
    </div>
  </div>
  <a href="<?= site_url('admin/reports?preset=this_month') ?>" class="btn btn-pt btn-pt-primary d-inline-flex align-items-center gap-2 text-label-sm text-decoration-none text-nowrap">
    <span>Lihat Laporan Lengkap</span>
    <span class="material-symbols-outlined text-body-sm" aria-hidden="true">arrow_forward</span>
  </a>
</section>

<!-- NEEDS REFUND ALERT SECTION -->
<?php if ($needsRefundCount > 0): ?>
<section aria-label="Orders needing refund" class="bg-white border border-2 border-charcoal">
  <div class="bg-charcoal text-white px-4 py-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
    <div class="d-flex flex-wrap align-items-center gap-2">
      <span class="badge rounded-0 bg-accent text-charcoal font-mono-pt text-mono-sm fw-bold px-2 py-1 text-uppercase">Needs Refund (<?= esc((string) $needsRefundCount) ?>)</span>
      <h2 class="text-headline-sm text-uppercase text-white mb-0">
        Manual Refund Required in Midtrans Dashboard
      </h2>
    </div>
    <a href="<?= site_url('admin/orders?status=needs_refund') ?>" class="btn btn-pt btn-pt-accent btn-sm d-inline-flex align-items-center gap-1 text-label-sm text-decoration-none">
      <span>Filter Needs Refund</span>
      <span class="material-symbols-outlined text-body-sm">arrow_forward</span>
    </a>
  </div>
  <div class="px-4 py-3 bg-surface border-bottom border-charcoal-soft text-body-sm text-charcoal">
    These orders received a late settlement conflict or gross-amount mismatch. Open your <strong>Midtrans Dashboard → Transactions</strong>, locate the Transaction ID below, and process the refund manually.
  </div>
  <?php if (! empty($needsRefundList)): ?>
    <div class="list-group list-group-flush">
      <?php foreach ($needsRefundList as $refOrd): ?>
        <div class="list-group-item px-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-3 text-body-sm">
          <div>
            <span class="font-mono-pt fw-bold text-charcoal">#<?= esc($refOrd['order_number']) ?></span>
            <span class="text-mono-sm text-gray-pt ms-2">TX: <?= esc($refOrd['transaction_id'] ?: '—') ?></span>
          </div>
          <div class="d-flex align-items-center gap-3">
            <span class="font-mono-pt fw-bold text-charcoal"><?= esc(rupiah((int) $refOrd['total'])) ?></span>
            <span class="badge rounded-0 bg-charcoal text-accent font-mono-pt text-mono-sm text-uppercase fw-bold">Needs Refund</span>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php endif; ?>

<!-- LATEST ORDERS NEEDING ACTION -->
<section class="bg-white border border-2 border-charcoal">
  <div class="p-4 border-bottom border-charcoal-soft d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
    <div>
      <div class="d-flex align-items-center gap-2">
        <span class="d-inline-block bg-accent border border-charcoal" style="width: 12px; height: 12px;"></span>
        <h1 class="text-headline-sm text-uppercase text-charcoal mb-0">
          Latest Orders Needing Action
        </h1>
      </div>
      <p class="text-body-sm text-gray-pt mt-1 mb-0">
        Automatically paid Midtrans orders ready to ship, plus any orders flagged for manual refund in Midtrans.
      </p>
    </div>

    <a href="<?= site_url('admin/orders') ?>" class="btn btn-pt btn-pt-primary d-inline-flex align-items-center gap-1 text-label-sm text-decoration-none">
      <span>Open Orders Fulfillment</span>
      <span class="material-symbols-outlined text-body-sm">arrow_forward</span>
    </a>
  </div>

  <?php if (empty($ordersNeedingAction)): ?>
    <div class="p-5 text-center text-mono-sm text-gray-pt">
      No orders currently waiting for shipping or refund action.
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0 text-body-sm">
        <thead class="bg-surface text-mono-sm text-uppercase text-charcoal">
          <tr>
            <th class="py-3 px-3">Order</th>
            <th class="py-3 px-3">Customer</th>
            <th class="py-3 px-3">Items</th>
            <th class="py-3 px-3">Total</th>
            <th class="py-3 px-3">Status</th>
            <th class="py-3 px-3 text-end">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($ordersNeedingAction as $ord): ?>
            <?php
            $items       = $ord['items'] ?? [];
            $needsRefund = (int) ($ord['needs_refund'] ?? 0) === 1;
            $filterParam = $needsRefund ? 'needs_refund' : $ord['status'];
            ?>
            <tr>
              <td class="py-3 px-3">
                <div class="font-mono-pt fw-bold text-mono-sm text-charcoal">#<?= esc($ord['order_number']) ?></div>
                <div class="text-mono-sm text-gray-pt"><?= esc(date('d M, H:i', strtotime((string) $ord['created_at']))) ?> WIB</div>
              </td>
              <td class="py-3 px-3">
                <div class="text-label-md fw-bold text-charcoal"><?= esc($ord['recipient_name'] ?: ($ord['user_name'] ?? 'Buyer')) ?></div>
                <div class="text-mono-sm text-gray-pt"><?= esc($ord['city'] ?: '-') ?></div>
              </td>
              <td class="py-3 px-3">
                <div class="text-label-md fw-bold text-charcoal text-uppercase">
                  <?= esc($items[0]['item_name'] ?? 'Order Item') ?>
                </div>
                <?php if (count($items) > 1): ?>
                  <div class="text-mono-sm text-gray-pt">+<?= esc((string) (count($items) - 1)) ?> more</div>
                <?php endif; ?>
              </td>
              <td class="py-3 px-3 font-mono-pt fw-bold text-charcoal text-nowrap"><?= esc(rupiah((int) $ord['total'])) ?></td>
              <td class="py-3 px-3">
                <div class="d-flex flex-wrap gap-1">
                  <?php if ($needsRefund): ?>
                    <span class="badge rounded-0 bg-accent text-charcoal font-mono-pt text-mono-sm fw-bold border border-charcoal text-uppercase">
                      Needs Refund
                    </span>
                  <?php endif; ?>
                  <?php if ($ord['status'] === OrderModel::STATUS_ORDER_CREATED): ?>
                    <span class="badge rounded-0 bg-charcoal text-white font-mono-pt text-mono-sm text-uppercase">
                      Need Shipping
                    </span>
                  <?php elseif (! $needsRefund): ?>
                    <span class="badge rounded-0 bg-surface text-charcoal font-mono-pt text-mono-sm border border-charcoal-soft text-uppercase">
                      <?= esc(OrderModel::statusLabel((string) $ord['status'])) ?>
                    </span>
                  <?php endif; ?>
                </div>
              </td>
              <td class="py-3 px-3 text-end">
                <a href="<?= site_url('admin/orders?status=' . urlencode($filterParam)) ?>" class="btn btn-pt btn-pt-outline btn-sm py-1 px-3 text-label-sm text-decoration-none">
                  Process
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?= $this->endSection() ?>
