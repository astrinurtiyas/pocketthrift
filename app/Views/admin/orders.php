<?php
use App\Models\OrderModel;

$needsRefundCount = (int) ($stats['needsRefundOrders'] ?? 0);
?>
<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<?php if ($needsRefundCount > 0): ?>
  <div class="bg-charcoal text-pure-white border-2 border-charcoal p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div class="flex items-start sm:items-center gap-3">
      <span class="bg-accent text-charcoal font-mono text-mono-sm font-bold px-2.5 py-0.5 uppercase flex-shrink-0">
        Needs Refund: <?= esc((string) $needsRefundCount) ?>
      </span>
      <p class="font-body text-body-sm text-pure-white/90">
        Refund flagged transactions manually inside the <strong>Midtrans Dashboard (Transactions → Refund)</strong> using the Transaction ID in Payment Details.
      </p>
    </div>
    <?php if ($statusFilter !== 'needs_refund'): ?>
      <a href="<?= site_url('admin/orders?status=needs_refund') ?>" class="bg-accent text-charcoal hover:bg-pure-white font-headline font-bold text-label-sm uppercase px-3 py-1.5 border border-accent transition-colors whitespace-nowrap text-center">
        View Refund Queue
      </a>
    <?php endif; ?>
  </div>
<?php endif; ?>

<section class="bg-pure-white border-2 border-charcoal">

  <!-- TABLE HEADER CONTROLS -->
  <div class="p-6 border-b border-charcoal/20 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
      <div class="flex items-center gap-3">
        <span class="w-3 h-3 bg-accent border border-charcoal"></span>
        <h1 class="font-headline font-bold text-headline-sm uppercase text-charcoal">
          Orders Fulfillment &amp; Shipped Dispatch
        </h1>
      </div>
      <p class="font-body text-body-sm text-charcoal/70 mt-1">
        Payments settle automatically via Midtrans. Inspect payment details, assign courier tracking numbers, and mark delivered orders completed.
      </p>
    </div>

    <form action="<?= site_url('admin/orders') ?>" method="GET" class="flex items-center gap-2">
      <label for="admin-order-status-filter" class="font-mono text-mono-sm text-charcoal/70 uppercase">Filter Status:</label>
      <select id="admin-order-status-filter" name="status" onchange="this.form.submit()" class="bg-light-surface text-charcoal text-body-sm px-3 py-1.5 border border-charcoal/30 focus:border-charcoal outline-none rounded-none font-mono">
        <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All Orders</option>
        <option value="<?= esc(OrderModel::STATUS_ORDER_CREATED) ?>" <?= $statusFilter === OrderModel::STATUS_ORDER_CREATED ? 'selected' : '' ?>>Need Shipping (Pesanan Dibuat)</option>
        <option value="<?= esc(OrderModel::STATUS_AWAITING_PAYMENT) ?>" <?= $statusFilter === OrderModel::STATUS_AWAITING_PAYMENT ? 'selected' : '' ?>>Awaiting Payment (Active Lock)</option>
        <option value="needs_refund" <?= $statusFilter === 'needs_refund' ? 'selected' : '' ?>>Needs Refund<?= $needsRefundCount > 0 ? ' (' . $needsRefundCount . ')' : '' ?></option>
        <option value="<?= esc(OrderModel::STATUS_SHIPPED) ?>" <?= $statusFilter === OrderModel::STATUS_SHIPPED ? 'selected' : '' ?>>Shipped (Dikirim)</option>
        <option value="<?= esc(OrderModel::STATUS_COMPLETED) ?>" <?= $statusFilter === OrderModel::STATUS_COMPLETED ? 'selected' : '' ?>>Delivered (Selesai)</option>
        <option value="<?= esc(OrderModel::STATUS_CANCELLED) ?>" <?= $statusFilter === OrderModel::STATUS_CANCELLED ? 'selected' : '' ?>>Cancelled</option>
        <option value="<?= esc(OrderModel::STATUS_EXPIRED) ?>" <?= $statusFilter === OrderModel::STATUS_EXPIRED ? 'selected' : '' ?>>Expired</option>
      </select>
    </form>
  </div>

  <!-- ORDERS TABLE -->
  <div class="overflow-x-auto">
    <table class="w-full text-left border-collapse">
      <thead>
        <tr class="bg-light-surface border-b border-charcoal/20 font-mono text-mono-sm uppercase text-charcoal/80">
          <th class="py-3 px-4">Order ID &amp; Timestamp</th>
          <th class="py-3 px-4">Customer &amp; Address</th>
          <th class="py-3 px-4">1-of-1 Items Adopted</th>
          <th class="py-3 px-4">Payment Details</th>
          <th class="py-3 px-4">Courier &amp; Tracking Action</th>
          <th class="py-3 px-4">Status</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-charcoal/10 font-body text-body-sm">
        <?php if (empty($orders)): ?>
          <tr>
            <td colspan="6" class="py-10 px-4 text-center font-mono text-mono-sm text-charcoal/70">
              No orders found for this filter.
            </td>
          </tr>
        <?php endif; ?>

        <?php foreach ($orders as $order): ?>
          <?php
          $ordId       = (int) $order['id'];
          $ordItems    = $order['items'] ?? [];
          $status      = (string) $order['status'];
          $hasProof    = ! empty($order['payment_proof_path']);
          $proofUrl    = $hasProof ? site_url('orders/' . urlencode($order['order_number']) . '/proof') : '';
          $proofName   = $hasProof ? basename((string) $order['payment_proof_path']) : '';
          $isPdfProof  = $hasProof && str_ends_with(strtolower($proofName), '.pdf');
          $buyerName   = $order['recipient_name'] ?: ($order['user_name'] ?? 'Buyer');
          $methodLabel = OrderModel::paymentLabel($order['payment_type'] ?? null, $order['payment_method'] ?? null);
          $txId        = trim((string) ($order['transaction_id'] ?? ''));
          $txStatusRaw = trim((string) ($order['transaction_status'] ?? ''));
          $txStatusLbl = $txStatusRaw !== ''
              ? OrderModel::transactionStatusLabel($txStatusRaw) . ' (' . $txStatusRaw . ')'
              : '—';
          $paidAtLabel = ! empty($order['paid_at'])
              ? date('d M Y, H:i', strtotime((string) $order['paid_at'])) . ' WIB'
              : '—';
          $needsRefund = (int) ($order['needs_refund'] ?? 0) === 1;
          $hasPaymentMeta = $hasProof || $txId !== '' || $txStatusRaw !== '' || ! empty($order['paid_at']) || ! empty($order['midtrans_order_id']);
          ?>
          <tr class="hover:bg-light-surface/60 transition-colors">
            <td class="py-3 px-4">
              <div class="font-mono font-bold text-mono-sm text-charcoal">#<?= esc($order['order_number']) ?></div>
              <div class="font-mono text-mono-sm text-charcoal/70"><?= esc(date('d M, H:i', strtotime((string) $order['created_at']))) ?> WIB</div>
              <span class="inline-block mt-1 bg-charcoal text-accent font-mono text-mono-sm px-1.5 py-0.2 font-bold uppercase">
                <?= esc(rupiah((int) $order['total'])) ?>
              </span>
            </td>

            <td class="py-3 px-4">
              <div class="font-headline font-bold text-label-md text-charcoal"><?= esc($buyerName) ?></div>
              <div class="font-mono text-mono-sm text-charcoal/70"><?= esc($order['recipient_phone'] ?: ($order['user_email'] ?? '-')) ?></div>
              <?php if (! empty($order['address'])): ?>
                <p class="text-charcoal/80 text-body-sm truncate max-w-xs mt-0.5">
                  <?= esc($order['address']) ?>, <?= esc($order['city']) ?>
                </p>
              <?php endif; ?>
            </td>

            <td class="py-3 px-4">
              <?php if (! empty($ordItems)): ?>
                <div class="font-headline font-bold text-label-md text-charcoal uppercase truncate max-w-[200px]">
                  <?= esc($ordItems[0]['item_name']) ?>
                </div>
                <?php if (count($ordItems) > 1): ?>
                  <div class="text-charcoal/70 font-mono text-mono-sm">+<?= esc((string) (count($ordItems) - 1)) ?> more item(s)</div>
                <?php endif; ?>
              <?php endif; ?>
            </td>

            <td class="py-3 px-4">
              <?php if ($hasPaymentMeta): ?>
                <button type="button"
                        data-view-payment
                        data-order-number="<?= esc($order['order_number']) ?>"
                        data-buyer="<?= esc($buyerName) ?>"
                        data-amount="<?= esc(rupiah((int) $order['total'])) ?>"
                        data-method="<?= esc($methodLabel) ?>"
                        data-transaction-id="<?= esc($txId !== '' ? $txId : '—') ?>"
                        data-transaction-status="<?= esc($txStatusLbl) ?>"
                        data-paid-at="<?= esc($paidAtLabel) ?>"
                        data-needs-refund="<?= $needsRefund ? '1' : '0' ?>"
                        data-has-proof="<?= $hasProof ? '1' : '0' ?>"
                        data-proof-url="<?= esc($proofUrl) ?>"
                        data-proof-filename="<?= esc($proofName) ?>"
                        data-proof-pdf="<?= $isPdfProof ? '1' : '0' ?>"
                        class="flex items-center gap-1.5 bg-light-surface hover:bg-pure-white border border-charcoal/30 px-2.5 py-1 text-label-sm font-mono transition-colors">
                  <span class="material-symbols-outlined text-body-md text-charcoal"><?= $hasProof ? 'receipt_long' : 'payments' ?></span>
                  <span class="underline"><?= $hasProof ? 'Legacy Receipt' : 'Payment Details' ?></span>
                </button>
                <div class="font-mono text-mono-sm text-charcoal/70 mt-1">
                  <?= esc($methodLabel) ?>
                </div>
              <?php else: ?>
                <span class="font-mono text-mono-sm text-charcoal/60">Unpaid (Awaiting Snap)</span>
              <?php endif; ?>
            </td>

            <td class="py-3 px-4">
              <?php if ($status === OrderModel::STATUS_ORDER_CREATED): ?>
                <form action="<?= site_url('admin/orders/' . $ordId . '/ship') ?>" method="POST" class="flex flex-wrap items-center gap-2">
                  <?= csrf_field() ?>
                  <select name="courier" required class="bg-light-surface text-charcoal font-mono text-mono-sm px-2 py-1 border border-charcoal/30 focus:border-charcoal outline-none rounded-none">
                    <?php foreach ($couriers as $c): ?>
                      <option value="<?= esc($c) ?>" <?= ($order['courier'] ?? '') === $c ? 'selected' : '' ?>><?= esc($c) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <input type="text" name="tracking_number" value="<?= esc($order['tracking_number'] ?? '') ?>" placeholder="Input Resi..." required class="bg-light-surface text-charcoal font-mono text-mono-sm px-2.5 py-1 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white outline-none rounded-none w-32 uppercase">
                  <button type="submit" class="bg-charcoal text-pure-white hover:bg-accent hover:text-charcoal font-headline text-label-sm uppercase font-bold px-3 py-1 border border-charcoal transition-colors whitespace-nowrap">
                    Mark as Shipped
                  </button>
                </form>
              <?php elseif ($status === OrderModel::STATUS_SHIPPED): ?>
                <div class="font-mono text-mono-sm text-charcoal space-y-1">
                  <div><strong><?= esc($order['courier']) ?></strong> · <?= esc($order['tracking_number']) ?></div>
                  <form action="<?= site_url('admin/orders/' . $ordId . '/complete') ?>" method="POST" class="inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="bg-pure-white hover:bg-accent text-charcoal border border-charcoal px-2.5 py-0.5 font-headline font-bold text-label-sm uppercase transition-colors">
                      Mark Completed
                    </button>
                  </form>
                </div>
              <?php elseif (! empty($order['tracking_number'])): ?>
                <div class="font-mono text-mono-sm text-charcoal">
                  <strong><?= esc($order['courier']) ?></strong> · <?= esc($order['tracking_number']) ?>
                </div>
              <?php else: ?>
                <span class="font-mono text-mono-sm text-charcoal/60">—</span>
              <?php endif; ?>
            </td>

            <td class="py-3 px-4">
              <div class="flex flex-col items-start gap-1">
                <span class="inline-block font-mono text-mono-sm px-2 py-0.5 border uppercase <?= $status === OrderModel::STATUS_SHIPPED ? 'bg-charcoal text-accent border-charcoal font-bold' : ($status === OrderModel::STATUS_COMPLETED ? 'bg-charcoal text-pure-white border-charcoal' : ($status === OrderModel::STATUS_ORDER_CREATED ? 'bg-accent text-charcoal border-charcoal font-bold' : 'bg-light-surface text-charcoal border-charcoal/30')) ?>">
                  <?= esc(OrderModel::statusLabel($status)) ?>
                </span>
                <?php if ($needsRefund): ?>
                  <span class="inline-block font-mono text-mono-sm px-2 py-0.5 border-2 border-charcoal bg-accent text-charcoal font-extrabold uppercase">
                    Needs Refund
                  </span>
                <?php endif; ?>
                <?php if (! empty($order['cancel_reason'])): ?>
                  <div class="font-mono text-mono-sm text-charcoal/70 mt-0.5">Reason: <?= esc($order['cancel_reason']) ?></div>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

</section>

<!-- READ-ONLY MODAL: PAYMENT DETAILS (+ LEGACY RECEIPT WHEN PRESENT) -->
<div id="payment-details-modal" role="dialog" aria-modal="true" aria-labelledby="modal-payment-title" class="fixed inset-0 z-50 bg-charcoal/80 backdrop-blur-sm hidden flex items-center justify-center p-4 overflow-y-auto">
  <div class="bg-pure-white border-2 border-charcoal max-w-lg w-full p-6 text-center shadow-2xl relative my-8">

    <button type="button" id="btn-close-payment-modal" class="absolute top-4 right-4 text-charcoal hover:text-accent font-mono text-mono-sm p-1" aria-label="Close payment details">
      <span class="material-symbols-outlined text-headline-sm">close</span>
    </button>

    <div class="font-mono text-mono-sm text-charcoal/70 uppercase">Read-Only Gateway Ledger</div>
    <h2 id="modal-payment-title" class="font-headline font-extrabold text-headline-sm uppercase text-charcoal mt-1">
      Payment Details
    </h2>

    <div class="mt-4 p-4 bg-light-surface border border-charcoal/20 text-left font-mono text-mono-sm space-y-2">
      <div class="flex justify-between gap-2">
        <span class="text-charcoal/70">Order:</span>
        <strong id="modal-pay-order" class="text-charcoal"></strong>
      </div>
      <div class="flex justify-between gap-2">
        <span class="text-charcoal/70">Buyer:</span>
        <strong id="modal-pay-buyer" class="text-charcoal"></strong>
      </div>
      <div class="flex justify-between gap-2">
        <span class="text-charcoal/70">Method:</span>
        <span id="modal-pay-method" class="bg-charcoal text-accent font-bold px-1.5 py-0.5"></span>
      </div>
      <div class="flex justify-between gap-2">
        <span class="text-charcoal/70">Transaction ID:</span>
        <strong id="modal-pay-txid" class="text-charcoal truncate max-w-[230px]"></strong>
      </div>
      <div class="flex justify-between gap-2">
        <span class="text-charcoal/70">Transaction Status:</span>
        <strong id="modal-pay-txstatus" class="text-charcoal"></strong>
      </div>
      <div class="flex justify-between gap-2">
        <span class="text-charcoal/70">Paid At:</span>
        <strong id="modal-pay-paidat" class="text-charcoal"></strong>
      </div>
      <div class="flex justify-between gap-2 pt-2 border-t border-charcoal/15">
        <span class="text-charcoal/70">Total:</span>
        <strong id="modal-pay-amount" class="text-charcoal"></strong>
      </div>
    </div>

    <!-- NEEDS REFUND INSTRUCTION (SHOWN ONLY WHEN NEEDS_REFUND=1) -->
    <div id="modal-refund-notice" class="hidden mt-4 p-3 bg-accent/30 border-2 border-charcoal text-left font-body text-body-sm text-charcoal">
      <div class="font-headline font-bold uppercase text-label-sm">Needs Refund — Action in Midtrans Dashboard</div>
      <p class="mt-1">
        This order is flagged for manual refund (late settlement conflict or amount mismatch). Open <strong>Midtrans Dashboard → Transactions</strong>, look up the Transaction ID above, and issue the refund there.
      </p>
    </div>

    <!-- LEGACY RECEIPT PREVIEW (SHOWN READ-ONLY ONLY FOR LEGACY ORDERS WITH PAYMENT_PROOF_PATH) -->
    <div id="modal-legacy-proof-wrap" class="hidden mt-4 text-left">
      <div class="flex items-center justify-between font-mono text-mono-sm text-charcoal/70 mb-1.5">
        <span class="uppercase">Legacy Payment Proof (Read-Only)</span>
        <span id="modal-proof-filename" class="truncate max-w-[200px]"></span>
      </div>
      <div id="modal-proof-preview" class="p-2 bg-light-surface border border-charcoal/20 flex items-center justify-center min-h-[160px]"></div>
    </div>

    <div class="mt-5">
      <button type="button" id="btn-close-payment-footer" class="w-full bg-charcoal text-pure-white hover:bg-accent hover:text-charcoal font-headline font-bold text-label-md uppercase py-2.5 border-2 border-charcoal transition-colors">
        Close
      </button>
    </div>

  </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
  (function () {
    const modal = document.getElementById('payment-details-modal');
    const refundNotice = document.getElementById('modal-refund-notice');
    const legacyWrap = document.getElementById('modal-legacy-proof-wrap');
    const previewBox = document.getElementById('modal-proof-preview');

    function closePaymentModal() {
      if (modal) modal.classList.add('hidden');
    }

    document.querySelectorAll('[data-view-payment]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const orderNum = btn.getAttribute('data-order-number') || '';
        const hasProof = btn.getAttribute('data-has-proof') === '1';
        const proofUrl = btn.getAttribute('data-proof-url') || '';
        const isPdf = btn.getAttribute('data-proof-pdf') === '1';
        const needsRefund = btn.getAttribute('data-needs-refund') === '1';

        document.getElementById('modal-pay-order').textContent = '#' + orderNum;
        document.getElementById('modal-pay-buyer').textContent = btn.getAttribute('data-buyer') || '';
        document.getElementById('modal-pay-method').textContent = btn.getAttribute('data-method') || '';
        document.getElementById('modal-pay-txid').textContent = btn.getAttribute('data-transaction-id') || '—';
        document.getElementById('modal-pay-txstatus').textContent = btn.getAttribute('data-transaction-status') || '—';
        document.getElementById('modal-pay-paidat').textContent = btn.getAttribute('data-paid-at') || '—';
        document.getElementById('modal-pay-amount').textContent = btn.getAttribute('data-amount') || '';

        if (refundNotice) {
          refundNotice.classList.toggle('hidden', !needsRefund);
        }

        if (legacyWrap && previewBox) {
          previewBox.innerHTML = '';
          if (hasProof && proofUrl) {
            document.getElementById('modal-proof-filename').textContent = btn.getAttribute('data-proof-filename') || '';
            if (isPdf) {
              const link = document.createElement('a');
              link.href = proofUrl;
              link.target = '_blank';
              link.rel = 'noopener noreferrer';
              link.className = 'bg-charcoal text-pure-white px-4 py-2 font-mono text-mono-sm uppercase underline';
              link.textContent = 'Open Legacy PDF Proof in New Tab';
              previewBox.appendChild(link);
            } else {
              const img = document.createElement('img');
              img.src = proofUrl;
              img.alt = 'Legacy payment receipt for ' + orderNum;
              img.className = 'max-h-[45vh] w-auto object-contain mx-auto';
              previewBox.appendChild(img);
            }
            legacyWrap.classList.remove('hidden');
          } else {
            legacyWrap.classList.add('hidden');
          }
        }

        if (modal) modal.classList.remove('hidden');
      });
    });

    ['btn-close-payment-modal', 'btn-close-payment-footer'].forEach(function (id) {
      const btn = document.getElementById(id);
      if (btn) btn.addEventListener('click', closePaymentModal);
    });
  })();
</script>
<?= $this->endSection() ?>
