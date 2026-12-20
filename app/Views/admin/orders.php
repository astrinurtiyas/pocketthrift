<?php
use App\Models\OrderModel;

$needsRefundCount = (int) ($stats['needsRefundOrders'] ?? 0);
?>
<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<?php if ($needsRefundCount > 0): ?>
  <div class="bg-charcoal text-white border border-2 border-charcoal p-3 p-sm-4 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
    <div class="d-flex align-items-start align-items-sm-center gap-3">
      <span class="badge rounded-0 bg-accent text-charcoal font-mono-pt text-mono-sm fw-bold px-2 py-1 text-uppercase flex-shrink-0">
        Needs Refund: <?= esc((string) $needsRefundCount) ?>
      </span>
      <p class="text-body-sm text-white mb-0">
        Refund flagged transactions manually inside the <strong>Midtrans Dashboard (Transactions → Refund)</strong> using the Transaction ID in Payment Details.
      </p>
    </div>
    <?php if ($statusFilter !== 'needs_refund'): ?>
      <a href="<?= site_url('admin/orders?status=needs_refund') ?>" class="btn btn-pt btn-pt-accent btn-sm px-3 py-2 text-label-sm text-nowrap text-decoration-none">
        View Refund Queue
      </a>
    <?php endif; ?>
  </div>
<?php endif; ?>

<section class="bg-white border border-2 border-charcoal">

  <!-- TABLE HEADER CONTROLS -->
  <div class="p-4 border-bottom border-charcoal-soft d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
    <div>
      <div class="d-flex align-items-center gap-2">
        <span class="d-inline-block bg-accent border border-charcoal" style="width: 12px; height: 12px;"></span>
        <h1 class="text-headline-sm text-uppercase text-charcoal mb-0">
          Orders Fulfillment &amp; Shipped Dispatch
        </h1>
      </div>
      <p class="text-body-sm text-gray-pt mt-1 mb-0">
        Payments settle automatically via Midtrans. Inspect payment details, assign courier tracking numbers, and mark delivered orders completed.
      </p>
    </div>

    <form action="<?= site_url('admin/orders') ?>" method="GET" class="d-flex align-items-center gap-2 flex-shrink-0">
      <label for="admin-order-status-filter" class="text-mono-sm text-gray-pt text-uppercase text-nowrap">Filter Status:</label>
      <select id="admin-order-status-filter" name="status" onchange="this.form.submit()" class="form-select form-select-sm bg-surface text-charcoal border-charcoal-soft rounded-0 font-mono-pt w-auto">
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
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 text-body-sm">
      <thead class="bg-surface text-mono-sm text-uppercase text-charcoal">
        <tr>
          <th class="py-3 px-3">Order ID &amp; Timestamp</th>
          <th class="py-3 px-3">Customer &amp; Address</th>
          <th class="py-3 px-3">1-of-1 Items Adopted</th>
          <th class="py-3 px-3">Payment Details</th>
          <th class="py-3 px-3">Courier &amp; Tracking Action</th>
          <th class="py-3 px-3">Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($orders)): ?>
          <tr>
            <td colspan="6" class="py-5 px-3 text-center text-mono-sm text-gray-pt">
              No orders found for this filter.
            </td>
          </tr>
        <?php endif; ?>

        <?php foreach ($orders as $order): ?>
          <?php
          $ordId          = (int) $order['id'];
          $ordItems       = $order['items'] ?? [];
          $status         = (string) $order['status'];
          $hasProof       = ! empty($order['payment_proof_path']);
          $proofUrl       = $hasProof ? site_url('admin/orders/' . urlencode($order['order_number']) . '/proof') : '';
          $proofName      = $hasProof ? basename((string) $order['payment_proof_path']) : '';
          $isPdfProof     = $hasProof && str_ends_with(strtolower($proofName), '.pdf');
          $buyerName      = $order['recipient_name'] ?: ($order['user_name'] ?? 'Buyer');
          $methodLabel    = OrderModel::paymentLabel($order['payment_type'] ?? null, $order['payment_method'] ?? null);
          $txId           = trim((string) ($order['transaction_id'] ?? ''));
          $txStatusRaw    = trim((string) ($order['transaction_status'] ?? ''));
          $txStatusLbl    = $txStatusRaw !== ''
              ? OrderModel::transactionStatusLabel($txStatusRaw) . ' (' . $txStatusRaw . ')'
              : '—';
          $paidAtLabel    = ! empty($order['paid_at'])
              ? date('d M Y, H:i', strtotime((string) $order['paid_at'])) . ' WIB'
              : '—';
          $needsRefund    = (int) ($order['needs_refund'] ?? 0) === 1;
          $hasPaymentMeta = $hasProof || $txId !== '' || $txStatusRaw !== '' || ! empty($order['paid_at']) || ! empty($order['midtrans_order_id']);
          $statusBadgeCls = match ($status) {
              OrderModel::STATUS_SHIPPED       => 'bg-charcoal text-accent border-charcoal fw-bold',
              OrderModel::STATUS_COMPLETED     => 'bg-charcoal text-white border-charcoal',
              OrderModel::STATUS_ORDER_CREATED => 'bg-accent text-charcoal border-charcoal fw-bold',
              default                          => 'bg-surface text-charcoal border-charcoal-soft',
          };
          ?>
          <tr id="order-<?= esc($order['order_number']) ?>">
            <td class="py-3 px-3 text-nowrap">
              <div class="font-mono-pt fw-bold text-mono-sm text-charcoal">#<?= esc($order['order_number']) ?></div>
              <div class="text-mono-sm text-gray-pt"><?= esc(date('d M, H:i', strtotime((string) $order['created_at']))) ?> WIB</div>
              <span class="badge rounded-0 bg-charcoal text-accent font-mono-pt text-mono-sm fw-bold mt-1">
                <?= esc(rupiah((int) $order['total'])) ?>
              </span>
            </td>

            <td class="py-3 px-3">
              <div class="text-label-md fw-bold text-charcoal"><?= esc($buyerName) ?></div>
              <div class="text-mono-sm text-gray-pt"><?= esc($order['recipient_phone'] ?: ($order['user_email'] ?? '-')) ?></div>
              <?php if (! empty($order['address'])): ?>
                <p class="text-gray-pt text-body-sm text-truncate mb-0 mt-1" style="max-width: 240px;">
                  <?= esc($order['address']) ?>, <?= esc($order['city']) ?>
                </p>
              <?php endif; ?>
            </td>

            <td class="py-3 px-3">
              <?php if (! empty($ordItems)): ?>
                <div class="text-label-md fw-bold text-charcoal text-uppercase text-truncate" style="max-width: 200px;">
                  <?= esc($ordItems[0]['item_name']) ?>
                </div>
                <?php if (count($ordItems) > 1): ?>
                  <div class="text-mono-sm text-gray-pt">+<?= esc((string) (count($ordItems) - 1)) ?> more item(s)</div>
                <?php endif; ?>
              <?php endif; ?>
            </td>

            <td class="py-3 px-3 text-nowrap">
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
                        class="btn btn-sm bg-surface border border-charcoal-soft rounded-0 d-inline-flex align-items-center gap-1 font-mono-pt text-label-sm text-charcoal">
                  <span class="material-symbols-outlined text-body-md text-charcoal"><?= $hasProof ? 'receipt_long' : 'payments' ?></span>
                  <span class="text-decoration-underline"><?= $hasProof ? 'Legacy Receipt' : 'Payment Details' ?></span>
                </button>
                <div class="text-mono-sm text-gray-pt mt-1">
                  <?= esc($methodLabel) ?>
                </div>
              <?php else: ?>
                <span class="text-mono-sm text-gray-pt">Unpaid (Awaiting Snap)</span>
              <?php endif; ?>
            </td>

            <td class="py-3 px-3">
              <?php if ($status === OrderModel::STATUS_ORDER_CREATED): ?>
                <form action="<?= site_url('admin/orders/' . $ordId . '/ship') ?>" method="POST" class="d-flex flex-wrap align-items-center gap-2">
                  <?= csrf_field() ?>
                  <select name="courier" required class="form-select form-select-sm bg-surface text-charcoal font-mono-pt text-mono-sm border-charcoal-soft rounded-0 w-auto">
                    <?php foreach ($couriers as $c): ?>
                      <option value="<?= esc($c) ?>" <?= ($order['courier'] ?? '') === $c ? 'selected' : '' ?>><?= esc($c) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <input id="tracking-input-<?= $ordId ?>" type="text" name="tracking_number" value="<?= esc($order['tracking_number'] ?? '') ?>" placeholder="Input Resi..." required class="form-control form-control-sm bg-surface text-charcoal font-mono-pt text-mono-sm border-charcoal-soft rounded-0 text-uppercase" style="width: 135px;">
                  <button id="ship-btn-<?= $ordId ?>" type="submit" class="btn btn-pt btn-pt-primary btn-sm py-1 px-2 text-label-sm text-nowrap">
                    Mark as Shipped
                  </button>
                </form>
              <?php elseif ($status === OrderModel::STATUS_SHIPPED): ?>
                <div class="text-mono-sm text-charcoal d-flex flex-column gap-1">
                  <div><strong><?= esc($order['courier']) ?></strong> · <?= esc($order['tracking_number']) ?></div>
                  <form action="<?= site_url('admin/orders/' . $ordId . '/complete') ?>" method="POST" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-pt btn-pt-outline btn-sm py-1 px-2 text-label-sm">
                      Mark Completed
                    </button>
                  </form>
                </div>
              <?php elseif (! empty($order['tracking_number'])): ?>
                <div class="text-mono-sm text-charcoal text-nowrap">
                  <strong><?= esc($order['courier']) ?></strong> · <?= esc($order['tracking_number']) ?>
                </div>
              <?php else: ?>
                <span class="text-mono-sm text-gray-pt">—</span>
              <?php endif; ?>
            </td>

            <td class="py-3 px-3 text-nowrap">
              <div class="d-flex flex-column align-items-start gap-1">
                <span id="ship-badge-<?= $ordId ?>" class="badge rounded-0 font-mono-pt text-mono-sm px-2 py-1 border text-uppercase <?= $statusBadgeCls ?>">
                  <?= esc(OrderModel::statusLabel($status)) ?>
                </span>
                <?php if ($needsRefund): ?>
                  <span class="badge rounded-0 font-mono-pt text-mono-sm px-2 py-1 border border-2 border-charcoal bg-accent text-charcoal fw-bold text-uppercase">
                    Needs Refund
                  </span>
                <?php endif; ?>
                <?php if (! empty($order['cancel_reason'])): ?>
                  <div class="text-mono-sm text-gray-pt mt-1">Reason: <?= esc($order['cancel_reason']) ?></div>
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
<div class="modal fade" id="payment-details-modal" tabindex="-1" aria-labelledby="modal-payment-title" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content rounded-0 border border-2 border-charcoal bg-white p-4 text-center position-relative">

      <button type="button" id="btn-close-payment-modal" data-bs-dismiss="modal" class="btn btn-pt btn-pt-icon bg-surface position-absolute top-0 end-0 m-3" aria-label="Close payment details">
        <span class="material-symbols-outlined text-body-lg">close</span>
      </button>

      <div class="text-mono-sm text-gray-pt text-uppercase">Read-Only Gateway Ledger</div>
      <h2 id="modal-payment-title" class="text-headline-sm text-uppercase text-charcoal mt-1">
        Payment Details
      </h2>

      <div class="mt-3 p-3 bg-surface border border-charcoal-soft text-start font-mono-pt text-mono-sm d-flex flex-column gap-2">
        <div class="d-flex justify-content-between gap-2">
          <span class="text-gray-pt">Order:</span>
          <strong id="modal-pay-order" class="text-charcoal"></strong>
        </div>
        <div class="d-flex justify-content-between gap-2">
          <span class="text-gray-pt">Buyer:</span>
          <strong id="modal-pay-buyer" class="text-charcoal"></strong>
        </div>
        <div class="d-flex justify-content-between gap-2">
          <span class="text-gray-pt">Method:</span>
          <span id="modal-pay-method" class="badge rounded-0 bg-charcoal text-accent fw-bold"></span>
        </div>
        <div class="d-flex justify-content-between gap-2">
          <span class="text-gray-pt">Transaction ID:</span>
          <strong id="modal-pay-txid" class="text-charcoal text-truncate" style="max-width: 230px;"></strong>
        </div>
        <div class="d-flex justify-content-between gap-2">
          <span class="text-gray-pt">Transaction Status:</span>
          <strong id="modal-pay-txstatus" class="text-charcoal"></strong>
        </div>
        <div class="d-flex justify-content-between gap-2">
          <span class="text-gray-pt">Paid At:</span>
          <strong id="modal-pay-paidat" class="text-charcoal"></strong>
        </div>
        <div class="d-flex justify-content-between gap-2 pt-2 border-top border-charcoal-soft">
          <span class="text-gray-pt">Total:</span>
          <strong id="modal-pay-amount" class="text-charcoal"></strong>
        </div>
      </div>

      <!-- NEEDS REFUND INSTRUCTION (SHOWN ONLY WHEN NEEDS_REFUND=1) -->
      <div id="modal-refund-notice" class="d-none mt-3 p-3 bg-accent bg-opacity-25 border border-2 border-charcoal text-start text-body-sm text-charcoal">
        <div class="fw-bold text-uppercase text-label-sm">Needs Refund — Action in Midtrans Dashboard</div>
        <p class="mt-1 mb-0">
          This order is flagged for manual refund (late settlement conflict or amount mismatch). Open <strong>Midtrans Dashboard → Transactions</strong>, look up the Transaction ID above, and issue the refund there.
        </p>
      </div>

      <!-- LEGACY RECEIPT PREVIEW (SHOWN READ-ONLY ONLY FOR LEGACY ORDERS WITH PAYMENT_PROOF_PATH) -->
      <div id="modal-legacy-proof-wrap" class="d-none mt-3 text-start">
        <div class="d-flex align-items-center justify-content-between text-mono-sm text-gray-pt mb-1">
          <span class="text-uppercase">Legacy Payment Proof (Read-Only)</span>
          <span id="modal-proof-filename" class="text-truncate" style="max-width: 200px;"></span>
        </div>
        <div id="modal-proof-preview" class="p-2 bg-surface border border-charcoal-soft d-flex align-items-center justify-content-center" style="min-height: 160px;"></div>
      </div>

      <div class="mt-4">
        <button type="button" id="btn-close-payment-footer" data-bs-dismiss="modal" class="btn btn-pt btn-pt-primary w-100 py-2 text-label-md">
          Close
        </button>
      </div>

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
          refundNotice.classList.toggle('d-none', !needsRefund);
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
              link.className = 'btn btn-pt btn-pt-primary text-mono-sm text-decoration-none';
              link.textContent = 'Open Legacy PDF Proof in New Tab';
              previewBox.appendChild(link);
            } else {
              const img = document.createElement('img');
              img.src = proofUrl;
              img.alt = 'Legacy payment receipt for ' + orderNum;
              img.className = 'img-fluid mx-auto object-fit-contain';
              img.style.maxHeight = '45vh';
              previewBox.appendChild(img);
            }
            legacyWrap.classList.remove('d-none');
          } else {
            legacyWrap.classList.add('d-none');
          }
        }

        if (modal && window.bootstrap && window.bootstrap.Modal) {
          window.bootstrap.Modal.getOrCreateInstance(modal).show();
        }
      });
    });
  })();
</script>
<?= $this->endSection() ?>
