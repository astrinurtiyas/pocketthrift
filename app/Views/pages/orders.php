<?php
use App\Models\OrderModel;

$selectedNumber = $selectedOrder['order_number'] ?? '';
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<!-- BREADCRUMB -->
<div class="border-b border-charcoal/20 bg-pure-white">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 flex flex-wrap items-center justify-between gap-4">
    <nav class="flex items-center gap-2 text-label-sm font-mono uppercase text-charcoal/80" aria-label="Breadcrumb">
      <a href="<?= site_url('/') ?>" class="hover:text-charcoal transition-colors">Home</a>
      <span class="text-charcoal font-bold">/</span>
      <span class="text-charcoal font-bold">Order History &amp; Tracking</span>
    </nav>
    <span class="font-mono text-mono-sm text-charcoal/70 uppercase">1-of-1 Buyer Ledger</span>
  </div>
</div>

<div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-8 lg:py-12">

  <?php if ($counts['all'] === 0): ?>
    <!-- EMPTY STATE -->
    <div class="bg-pure-white border-2 border-charcoal p-12 md:p-16 text-center max-w-2xl mx-auto">
      <div class="w-16 h-16 bg-light-surface text-charcoal mx-auto flex items-center justify-center border-2 border-charcoal mb-4">
        <span class="material-symbols-outlined text-headline-lg">receipt_long</span>
      </div>

      <div class="inline-block bg-charcoal text-pure-white font-mono text-mono-sm px-2.5 py-0.5 uppercase tracking-wider mb-2">
        No Orders Yet
      </div>

      <h1 class="font-headline font-extrabold text-headline-md uppercase text-charcoal">
        Belum Ada Pesanan Dibuat
      </h1>

      <p class="font-body text-body-md text-charcoal/80 mt-2 max-w-md mx-auto">
        Kamu belum memiliki riwayat pesanan aktif maupun selesai di PocketThrift. Koleksi 1-of-1 preloved drop harian kami selalu diperbarui—temukan piece unikmu sekarang!
      </p>

      <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-3">
        <a href="<?= site_url('catalog') ?>" class="w-full sm:w-auto bg-charcoal text-pure-white hover:bg-accent hover:text-charcoal font-headline font-bold text-label-md uppercase px-8 py-3.5 border-2 border-charcoal transition-all text-center">
          Explore Catalog Drops
        </a>
        <a href="<?= site_url('/') ?>" class="w-full sm:w-auto bg-pure-white text-charcoal hover:bg-light-surface font-headline font-bold text-label-md uppercase px-6 py-3.5 border border-charcoal transition-all text-center">
          Back to Home
        </a>
      </div>
    </div>

  <?php else: ?>
    <!-- POPULATED ORDERS VIEW -->
    <div class="space-y-8">

      <div class="border-b-2 border-charcoal pb-4 flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
          <div class="inline-block bg-charcoal text-accent font-mono text-mono-sm px-2 py-0.5 uppercase tracking-wider mb-2">
            Archival Buyer Dashboard
          </div>
          <h1 class="font-headline font-extrabold text-headline-md md:text-headline-lg uppercase text-charcoal">
            My Orders (Pesanan Saya)
          </h1>
          <p class="font-body text-body-sm text-charcoal/80 mt-1">
            Track verification, shipping, and delivery for your 1-of-1 adopted thrift pieces.
          </p>
        </div>

        <!-- STATUS FILTER TABS -->
        <div class="flex flex-wrap gap-1 bg-light-surface p-1 border border-charcoal/30">
          <?php
          $tabs = [
              'all'                             => 'All (' . $counts['all'] . ')',
              OrderModel::STATUS_AWAITING_PAYMENT => 'Menunggu (' . $counts['awaiting_payment'] . ')',
              OrderModel::STATUS_ORDER_CREATED    => 'Dibuat (' . $counts['order_created'] . ')',
              OrderModel::STATUS_SHIPPED          => 'Dikirim (' . $counts['shipped'] . ')',
              OrderModel::STATUS_COMPLETED        => 'Selesai (' . $counts['completed'] . ')',
          ];
          foreach ($tabs as $tabKey => $tabLabel):
              $isTabActive = ($statusFilter === $tabKey);
          ?>
            <a href="<?= site_url('orders' . ($tabKey === 'all' ? '' : '?status=' . urlencode($tabKey))) ?>"
               class="font-mono text-mono-sm px-3 py-1.5 uppercase font-bold border transition-colors <?= $isTabActive ? 'bg-charcoal text-pure-white border-charcoal' : 'bg-pure-white text-charcoal border-transparent hover:border-charcoal' ?>">
              <?= esc($tabLabel) ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

        <!-- LEFT: ORDER CARDS LIST -->
        <div class="lg:col-span-5 space-y-4">
          <div class="flex items-center justify-between pb-2 border-b border-charcoal/20">
            <span class="font-headline font-bold text-label-md uppercase text-charcoal">Select Order to Inspect</span>
            <span class="font-mono text-mono-sm text-charcoal/70"><?= esc((string) count($orders)) ?> Orders Shown</span>
          </div>

          <?php if (empty($orders)): ?>
            <div class="bg-pure-white border border-charcoal/20 p-6 font-mono text-mono-sm text-charcoal/70">
              No orders in this status filter.
            </div>
          <?php endif; ?>

          <?php foreach ($orders as $ord): ?>
            <?php
            $isSelected  = ($ord['order_number'] === $selectedNumber);
            $ordItems    = $ord['items'] ?? [];
            $firstTitle  = $ordItems[0]['item_name'] ?? 'Order Items';
            $extraCount  = max(0, count($ordItems) - 1);
            $badgeStyle  = match ($ord['status']) {
                OrderModel::STATUS_SHIPPED       => 'bg-charcoal text-accent border-charcoal',
                OrderModel::STATUS_COMPLETED     => 'bg-charcoal text-pure-white border-charcoal',
                OrderModel::STATUS_ORDER_CREATED => 'bg-accent text-charcoal border-charcoal',
                default                          => 'bg-light-surface text-charcoal border-charcoal/40',
            };
            ?>
            <a href="<?= site_url('orders?order=' . urlencode($ord['order_number']) . ($statusFilter !== 'all' ? '&status=' . urlencode($statusFilter) : '')) ?>"
               data-order-select="<?= esc($ord['order_number']) ?>"
               class="order-list-card block bg-pure-white p-5 transition-all <?= $isSelected ? 'border-2 border-charcoal shadow-sm' : 'border border-charcoal/30 hover:border-charcoal' ?>">
              <div class="flex items-start justify-between gap-2">
                <div>
                  <span class="font-mono font-bold text-mono-sm text-charcoal">#<?= esc($ord['order_number']) ?></span>
                  <div class="font-mono text-mono-sm text-charcoal/70"><?= esc(date('d M Y · H:i', strtotime((string) $ord['created_at']))) ?> WIB</div>
                </div>
                <span class="<?= $badgeStyle ?> font-headline text-label-sm font-extrabold uppercase px-2.5 py-0.5 tracking-wider border">
                  <?= esc(OrderModel::statusLabel($ord['status'])) ?>
                </span>
              </div>

              <div class="mt-4 flex items-center gap-3">
                <?php foreach (array_slice($ordItems, 0, 2) as $thumbItem): ?>
                  <div class="w-12 h-14 bg-light-surface border border-charcoal/20 flex-shrink-0 overflow-hidden">
                    <img src="<?= esc(item_image_url($thumbItem['image_front'] ?? null)) ?>" alt="<?= esc($thumbItem['item_name']) ?>" class="w-full h-full object-cover">
                  </div>
                <?php endforeach; ?>
                <div class="text-body-sm text-charcoal/80 min-w-0">
                  <div class="font-headline font-bold text-label-md uppercase text-charcoal truncate">
                    <?= esc($firstTitle) ?><?= $extraCount > 0 ? ' +' . $extraCount : '' ?>
                  </div>
                  <div class="font-mono text-mono-sm text-charcoal/70"><?= esc((string) count($ordItems)) ?> Item(s) · 1-of-1</div>
                </div>
              </div>

              <div class="mt-4 pt-3 border-t border-charcoal/10 flex items-center justify-between">
                <div>
                  <span class="font-mono text-mono-sm text-charcoal/70 uppercase">Total Amount</span>
                  <div class="font-mono font-bold text-body-lg text-charcoal"><?= esc(rupiah((int) $ord['total'])) ?></div>
                </div>
                <div class="flex items-center gap-1 font-headline text-label-sm uppercase font-bold text-charcoal">
                  <span>View Details</span>
                  <span class="material-symbols-outlined text-body-lg">arrow_forward</span>
                </div>
              </div>
            </a>
          <?php endforeach; ?>
        </div>

        <!-- RIGHT: SELECTED ORDER DETAIL PANEL -->
        <div id="order-detail-panel" class="lg:col-span-7 sticky top-28 space-y-6">
          <?php if (! empty($selectedOrder)): ?>
            <?= view('partials/order_detail', [
                'order'       => $selectedOrder,
                'serverNowMs' => $serverNowMs ?? (int) round(microtime(true) * 1000),
            ]) ?>
          <?php endif; ?>
        </div>

      </div>

    </div>
  <?php endif; ?>

</div>

<!-- RECEIPT FULLSCREEN MODAL -->
<div id="receipt-modal" role="dialog" aria-modal="true" aria-label="Payment receipt preview" class="fixed inset-0 z-50 bg-charcoal/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
  <div class="bg-pure-white border-2 border-charcoal max-w-lg w-full p-6 text-center shadow-2xl relative">
    <button type="button" id="btn-close-receipt" class="absolute top-4 right-4 text-charcoal hover:text-accent font-mono text-mono-sm p-1" aria-label="Close receipt modal">
      <span class="material-symbols-outlined text-headline-sm">close</span>
    </button>

    <div class="font-mono text-mono-sm text-charcoal/70 uppercase">Digital Payment Proof</div>
    <h3 id="receipt-modal-title" class="font-headline font-extrabold text-headline-sm uppercase text-charcoal mt-1">
      Transfer Receipt
    </h3>

    <div id="receipt-preview-box" class="mt-4 bg-light-surface border border-charcoal/20 p-3 flex items-center justify-center min-h-[240px]">
    </div>

    <div class="mt-5">
      <button type="button" id="btn-close-receipt-footer" class="w-full bg-charcoal text-pure-white hover:bg-accent hover:text-charcoal font-headline font-bold text-label-md uppercase py-3 border-2 border-charcoal transition-colors">
        Close Inspection
      </button>
    </div>
  </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php if (! empty($midtransSnapJsUrl)): ?>
<script src="<?= esc($midtransSnapJsUrl) ?>" data-client-key="<?= esc($midtransClientKey ?? '') ?>"></script>
<?php endif; ?>
<script>
  (function () {
    const detailPanel = document.getElementById('order-detail-panel');
    const receiptModal = document.getElementById('receipt-modal');
    const receiptBox = document.getElementById('receipt-preview-box');
    const receiptTitle = document.getElementById('receipt-modal-title');
    let countdownTimers = [];

    function clearCountdowns() {
      countdownTimers.forEach(function (t) { clearInterval(t); });
      countdownTimers = [];
    }

    async function pollResumedStatus(statusUrl, ordersUrl) {
      const maxAttempts = 15;
      for (let attempt = 0; attempt < maxAttempts; attempt++) {
        try {
          const res = await fetch(statusUrl, {
            method: 'GET',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
          });
          if (res.ok) {
            const data = await res.json();
            if (data && (data.paid || data.expired || data.cancelled)) {
              window.location.href = data.redirect_url || ordersUrl;
              return;
            }
          }
        } catch (e) {
          // Ignore transient error and keep polling
        }
        if (attempt < maxAttempts - 1) {
          await new Promise(function (resolve) { setTimeout(resolve, 2000); });
        }
      }
      window.location.href = ordersUrl;
    }

    function bindDetailHandlers(root) {
      clearCountdowns();

      (root || document).querySelectorAll('[data-order-countdown]').forEach(function (el) {
        const expiresMs = Number(el.getAttribute('data-expires-ms'));
        const serverNowMs = Number(el.getAttribute('data-server-now-ms'));
        const offsetMs = serverNowMs - Date.now();
        function tick() {
          const rem = Math.max(0, Math.floor((expiresMs - (Date.now() + offsetMs)) / 1000));
          const m = Math.floor(rem / 60);
          const s = rem % 60;
          el.textContent = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
          if (rem <= 0) {
            clearCountdowns();
            window.location.reload();
          }
        }
        tick();
        countdownTimers.push(setInterval(tick, 1000));
      });

      (root || document).querySelectorAll('[data-resume-snap]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          const snapToken = btn.getAttribute('data-resume-snap') || '';
          const statusUrl = btn.getAttribute('data-status-url') || '';
          const ordersUrl = btn.getAttribute('data-orders-url') || window.location.href;
          if (!snapToken) return;

          if (typeof window.snap === 'undefined' || typeof window.snap.pay !== 'function') {
            window.showPocketToast && window.showPocketToast('Midtrans Snap gagal dimuat. Coba refresh halaman.');
            return;
          }

          window.snap.pay(snapToken, {
            onSuccess: function () {
              window.showPocketToast && window.showPocketToast('Memverifikasi pembayaran...');
              pollResumedStatus(statusUrl, ordersUrl);
            },
            onPending: function () {
              window.showPocketToast && window.showPocketToast('Pembayaran sedang diproses...');
              pollResumedStatus(statusUrl, ordersUrl);
            },
            onError: function (result) {
              const msg = (result && result.status_message) ? result.status_message : 'Pembayaran gagal diproses.';
              window.showPocketToast && window.showPocketToast(msg);
            },
            onClose: function () {
              window.showPocketToast && window.showPocketToast('Pembayaran belum selesai, selesaikan sebelum timer habis');
            }
          });
        });
      });

      (root || document).querySelectorAll('[data-copy-text]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          const text = btn.getAttribute('data-copy-text') || '';
          const msg = btn.getAttribute('data-copy-msg') || 'Copied!';
          if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).catch(function () {});
          }
          window.showPocketToast && window.showPocketToast(msg);
        });
      });

      (root || document).querySelectorAll('[data-open-receipt]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          const url = btn.getAttribute('data-open-receipt');
          const isPdf = btn.getAttribute('data-receipt-pdf') === '1';
          const ord = btn.getAttribute('data-receipt-order') || '';
          const total = btn.getAttribute('data-receipt-total') || '';
          if (!receiptModal || !receiptBox) return;

          if (receiptTitle) {
            receiptTitle.textContent = 'Receipt #' + ord + ' · ' + total;
          }
          receiptBox.innerHTML = '';
          if (isPdf) {
            const link = document.createElement('a');
            link.href = url;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.className = 'bg-charcoal text-pure-white px-5 py-3 font-mono text-mono-sm uppercase underline';
            link.textContent = 'Open PDF Receipt in New Tab';
            receiptBox.appendChild(link);
          } else {
            const img = document.createElement('img');
            img.src = url;
            img.alt = 'Payment receipt for ' + ord;
            img.className = 'max-h-[60vh] w-auto object-contain mx-auto';
            receiptBox.appendChild(img);
          }
          receiptModal.classList.remove('hidden');
        });
      });
    }

    document.querySelectorAll('[data-order-select]').forEach(function (card) {
      card.addEventListener('click', async function (e) {
        if (!detailPanel) return;
        e.preventDefault();
        const orderNumber = card.getAttribute('data-order-select');
        document.querySelectorAll('[data-order-select]').forEach(function (c) {
          c.classList.remove('border-2', 'border-charcoal', 'shadow-sm');
          c.classList.add('border', 'border-charcoal/30');
        });
        card.classList.remove('border', 'border-charcoal/30');
        card.classList.add('border-2', 'border-charcoal', 'shadow-sm');

        try {
          const res = await fetch(<?= json_encode(site_url('orders')) ?> + '/' + encodeURIComponent(orderNumber), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
          });
          if (!res.ok) throw new Error('Failed to load order');
          detailPanel.innerHTML = await res.text();
          bindDetailHandlers(detailPanel);
          history.replaceState(null, '', card.getAttribute('href'));
        } catch (err) {
          window.location.href = card.getAttribute('href');
        }
      });
    });

    ['btn-close-receipt', 'btn-close-receipt-footer'].forEach(function (id) {
      const btn = document.getElementById(id);
      if (btn && receiptModal) {
        btn.addEventListener('click', function () {
          receiptModal.classList.add('hidden');
        });
      }
    });

    bindDetailHandlers(document);
  })();
</script>
<?= $this->endSection() ?>
