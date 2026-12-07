<?php
use App\Models\OrderModel;
?>
<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<!-- STAT CARDS: ITEMS & ORDERS -->
<section aria-label="Metric summary cards" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">

  <div class="bg-pure-white border-2 border-charcoal p-5">
    <div class="flex items-center justify-between text-charcoal/80">
      <span class="font-mono text-mono-sm uppercase font-bold">Available Items</span>
      <span class="material-symbols-outlined text-headline-sm text-charcoal">check_box</span>
    </div>
    <div class="mt-3 flex items-baseline justify-between">
      <span class="font-mono font-extrabold text-headline-lg text-charcoal"><?= esc((string) ($stats['availableItems'] ?? 0)) ?></span>
      <span class="bg-light-surface text-charcoal font-mono text-mono-sm px-2 py-0.5 border border-charcoal/20">1-of-1</span>
    </div>
  </div>

  <div class="bg-pure-white border-2 border-charcoal p-5">
    <div class="flex items-center justify-between text-charcoal/80">
      <span class="font-mono text-mono-sm uppercase font-bold">Booked (Locked)</span>
      <span class="material-symbols-outlined text-headline-sm text-charcoal">lock_clock</span>
    </div>
    <div class="mt-3 flex items-baseline justify-between">
      <span class="font-mono font-extrabold text-headline-lg text-charcoal"><?= esc((string) ($stats['bookedItems'] ?? 0)) ?></span>
      <span class="bg-medium-gray text-pure-white font-mono text-mono-sm px-2 py-0.5">15m Lock</span>
    </div>
  </div>

  <div class="bg-pure-white border-2 border-charcoal p-5">
    <div class="flex items-center justify-between text-charcoal/80">
      <span class="font-mono text-mono-sm uppercase font-bold">Sold Items</span>
      <span class="material-symbols-outlined text-headline-sm text-charcoal">verified</span>
    </div>
    <div class="mt-3 flex items-baseline justify-between">
      <span class="font-mono font-extrabold text-headline-lg text-charcoal"><?= esc((string) ($stats['soldItems'] ?? 0)) ?></span>
      <span class="bg-charcoal text-pure-white font-mono text-mono-sm px-2 py-0.5">Adopted</span>
    </div>
  </div>

  <div class="bg-pure-white border-2 border-charcoal p-5">
    <div class="flex items-center justify-between text-charcoal/80">
      <span class="font-mono text-mono-sm uppercase font-bold">Awaiting Verify</span>
      <span class="material-symbols-outlined text-headline-sm text-charcoal">receipt_long</span>
    </div>
    <div class="mt-3 flex items-baseline justify-between">
      <span class="font-mono font-extrabold text-headline-lg text-charcoal"><?= esc((string) ($stats['awaitingVerifyOrders'] ?? 0)) ?></span>
      <span class="bg-accent text-charcoal font-mono text-mono-sm px-2 py-0.5 font-bold border border-charcoal">Proof Sent</span>
    </div>
  </div>

  <div class="bg-charcoal text-pure-white border-2 border-charcoal p-5">
    <div class="flex items-center justify-between text-pure-white/80">
      <span class="font-mono text-mono-sm uppercase font-bold text-accent">Need Shipping</span>
      <span class="material-symbols-outlined text-headline-sm text-accent">local_shipping</span>
    </div>
    <div class="mt-3 flex items-baseline justify-between">
      <span class="font-mono font-extrabold text-headline-lg text-accent"><?= esc((string) ($stats['needShippingOrders'] ?? 0)) ?></span>
      <span class="bg-pure-white text-charcoal font-mono text-mono-sm px-2 py-0.5 font-bold">Action Req.</span>
    </div>
  </div>

  <div class="bg-pure-white border-2 border-charcoal p-5">
    <div class="flex items-center justify-between text-charcoal/80">
      <span class="font-mono text-mono-sm uppercase font-bold">Completed</span>
      <span class="material-symbols-outlined text-headline-sm text-charcoal">inventory_2</span>
    </div>
    <div class="mt-3 flex items-baseline justify-between">
      <span class="font-mono font-extrabold text-headline-lg text-charcoal"><?= esc((string) ($stats['completedOrders'] ?? 0)) ?></span>
      <span class="bg-light-surface text-charcoal font-mono text-mono-sm px-2 py-0.5 border border-charcoal/20">Selesai</span>
    </div>
  </div>

</section>

<!-- LATEST ORDERS NEEDING ACTION -->
<section class="bg-pure-white border-2 border-charcoal">
  <div class="p-6 border-b border-charcoal/20 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
      <div class="flex items-center gap-3">
        <span class="w-3 h-3 bg-accent border border-charcoal"></span>
        <h1 class="font-headline font-bold text-headline-sm uppercase text-charcoal">
          Latest Orders Needing Action
        </h1>
      </div>
      <p class="font-body text-body-sm text-charcoal/70 mt-1">
        Orders with uploaded payment proofs awaiting confirmation, plus verified orders ready to ship.
      </p>
    </div>

    <a href="<?= site_url('admin/orders') ?>" class="bg-charcoal text-pure-white hover:bg-accent hover:text-charcoal font-headline font-bold text-label-sm uppercase px-4 py-2.5 border border-charcoal transition-colors inline-flex items-center gap-1.5">
      <span>Open Orders Fulfillment</span>
      <span class="material-symbols-outlined text-body-sm">arrow_forward</span>
    </a>
  </div>

  <?php if (empty($ordersNeedingAction)): ?>
    <div class="p-10 text-center font-mono text-mono-sm text-charcoal/70">
      No orders currently waiting for verification or shipping.
    </div>
  <?php else: ?>
    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse">
        <thead>
          <tr class="bg-light-surface border-b border-charcoal/20 font-mono text-mono-sm uppercase text-charcoal/80">
            <th class="py-3 px-4">Order</th>
            <th class="py-3 px-4">Customer</th>
            <th class="py-3 px-4">Items</th>
            <th class="py-3 px-4">Total</th>
            <th class="py-3 px-4">Status</th>
            <th class="py-3 px-4 text-right">Action</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-charcoal/10 font-body text-body-sm">
          <?php foreach ($ordersNeedingAction as $ord): ?>
            <?php
            $items    = $ord['items'] ?? [];
            $isVerify = $ord['status'] === OrderModel::STATUS_AWAITING_PAYMENT;
            ?>
            <tr class="hover:bg-light-surface/60 transition-colors">
              <td class="py-3 px-4">
                <div class="font-mono font-bold text-mono-sm text-charcoal">#<?= esc($ord['order_number']) ?></div>
                <div class="font-mono text-mono-sm text-charcoal/70"><?= esc(date('d M, H:i', strtotime((string) $ord['created_at']))) ?> WIB</div>
              </td>
              <td class="py-3 px-4">
                <div class="font-headline font-bold text-label-md text-charcoal"><?= esc($ord['recipient_name'] ?: ($ord['user_name'] ?? 'Buyer')) ?></div>
                <div class="font-mono text-mono-sm text-charcoal/70"><?= esc($ord['city'] ?: '-') ?></div>
              </td>
              <td class="py-3 px-4">
                <div class="font-headline font-bold text-label-md text-charcoal uppercase">
                  <?= esc($items[0]['item_name'] ?? 'Order Item') ?>
                </div>
                <?php if (count($items) > 1): ?>
                  <div class="font-mono text-mono-sm text-charcoal/70">+<?= esc((string) (count($items) - 1)) ?> more</div>
                <?php endif; ?>
              </td>
              <td class="py-3 px-4 font-mono font-bold text-charcoal"><?= esc(rupiah((int) $ord['total'])) ?></td>
              <td class="py-3 px-4">
                <?php if ($isVerify): ?>
                  <span class="bg-accent text-charcoal font-mono text-mono-sm font-bold px-2 py-0.5 border border-charcoal uppercase">
                    Verify Proof
                  </span>
                <?php else: ?>
                  <span class="bg-charcoal text-pure-white font-mono text-mono-sm px-2 py-0.5 uppercase">
                    Need Shipping
                  </span>
                <?php endif; ?>
              </td>
              <td class="py-3 px-4 text-right">
                <a href="<?= site_url('admin/orders?status=' . urlencode($ord['status'])) ?>" class="inline-block bg-pure-white hover:bg-charcoal text-charcoal hover:text-pure-white border border-charcoal px-3 py-1 font-headline font-bold text-label-sm uppercase transition-colors">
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
