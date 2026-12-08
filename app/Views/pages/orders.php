<?php
use App\Models\OrderModel;

$selectedNumber = $selectedOrder['order_number'] ?? '';
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<!-- BREADCRUMB -->
<div class="border-bottom border-charcoal-soft bg-white">
  <div class="container-xl px-3 px-sm-4 py-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
    <nav class="d-flex align-items-center gap-2 text-mono-sm text-uppercase text-gray-pt" aria-label="Breadcrumb">
      <a href="<?= site_url('/') ?>" class="text-decoration-none text-gray-pt pt-underline">Beranda</a>
      <span class="text-charcoal fw-bold">/</span>
      <span class="text-charcoal fw-bold">Riwayat &amp; Lacak Pesanan</span>
    </nav>
    <span class="text-mono-sm text-gray-pt text-uppercase">Riwayat Pembeli 1-of-1</span>
  </div>
</div>

<div class="container-xl px-3 px-sm-4 py-4 py-lg-5">

  <?php if ($counts['all'] === 0): ?>
    <!-- EMPTY STATE -->
    <div class="bg-white border border-2 border-charcoal p-4 p-md-5 text-center mx-auto" style="max-width: 640px;">
      <div class="bg-surface text-charcoal mx-auto d-flex align-items-center justify-content-center border border-2 border-charcoal mb-3" style="width: 64px; height: 64px;">
        <span class="material-symbols-outlined text-headline-lg">receipt_long</span>
      </div>

      <div class="d-inline-block bg-charcoal text-white text-mono-sm px-2 py-1 text-uppercase mb-2">
        Belum Ada Pesanan
      </div>

      <h1 class="text-headline-md text-uppercase text-charcoal mb-2">
        Belum Ada Pesanan Dibuat
      </h1>

      <p class="text-body-md text-gray-pt mx-auto mb-4" style="max-width: 440px;">
        Kamu belum memiliki riwayat pesanan aktif maupun selesai di PocketThrift. Koleksi preloved 1-of-1 terbaru kami selalu diperbarui — yuk temukan outfit unikmu sekarang!
      </p>

      <div class="d-flex flex-column flex-sm-row align-items-center justify-content-center gap-3">
        <a href="<?= site_url('catalog') ?>" class="btn btn-pt btn-pt-primary px-4 py-3 text-label-md text-decoration-none">
          Jelajahi Koleksi Katalog
        </a>
        <a href="<?= site_url('/') ?>" class="btn btn-pt btn-pt-outline px-4 py-3 text-label-md text-decoration-none">
          Kembali ke Beranda
        </a>
      </div>
    </div>

  <?php else: ?>
    <!-- POPULATED ORDERS VIEW -->
    <div class="d-flex flex-column gap-4">

      <div class="border-bottom border-2 border-charcoal pb-3 d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3">
        <div>
          <div class="d-inline-block bg-charcoal text-accent text-mono-sm px-2 py-1 text-uppercase mb-2">
            Dasbor Pembeli
          </div>
          <h1 class="text-headline-lg text-uppercase text-charcoal mb-1">
            Pesanan Saya
          </h1>
          <p class="text-body-sm text-gray-pt mb-0">
            Pantau status pembayaran, nomor resi pengiriman, dan riwayat koleksi 1-of-1 milikmu.
          </p>
        </div>

        <!-- STATUS FILTER TABS (Bootstrap nav-pills) -->
        <ul class="nav nav-pills gap-1 bg-surface p-1 border border-charcoal-soft">
          <?php
          $tabs = [
              'all'                               => 'Semua (' . $counts['all'] . ')',
              OrderModel::STATUS_AWAITING_PAYMENT => 'Menunggu (' . $counts['awaiting_payment'] . ')',
              OrderModel::STATUS_ORDER_CREATED    => 'Dibuat (' . $counts['order_created'] . ')',
              OrderModel::STATUS_SHIPPED          => 'Dikirim (' . $counts['shipped'] . ')',
              OrderModel::STATUS_COMPLETED        => 'Selesai (' . $counts['completed'] . ')',
          ];
          foreach ($tabs as $tabKey => $tabLabel):
              $isTabActive = ($statusFilter === $tabKey);
          ?>
            <li class="nav-item">
              <a href="<?= site_url('orders' . ($tabKey === 'all' ? '' : '?status=' . urlencode($tabKey))) ?>"
                 class="nav-link rounded-0 font-mono-pt text-mono-sm px-3 py-1 text-uppercase fw-bold border <?= $isTabActive ? 'bg-charcoal text-white border-charcoal' : 'bg-white text-charcoal border-transparent' ?>">
                <?= esc($tabLabel) ?>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="row g-4 align-items-start">

        <!-- LEFT: ORDER CARDS LIST -->
        <div class="col-12 col-lg-5 d-flex flex-column gap-3">
          <div class="d-flex align-items-center justify-content-between pb-2 border-bottom border-charcoal-soft">
            <span class="text-label-md fw-bold text-uppercase text-charcoal">Pilih Pesanan</span>
            <span class="text-mono-sm text-gray-pt"><?= esc((string) count($orders)) ?> Pesanan</span>
          </div>

          <?php if (empty($orders)): ?>
            <div class="bg-white border border-charcoal-soft p-4 text-mono-sm text-gray-pt">
              Belum ada pesanan pada status ini.
            </div>
          <?php endif; ?>

          <?php foreach ($orders as $ord): ?>
            <?php
            $isSelected = ($ord['order_number'] === $selectedNumber);
            $ordItems   = $ord['items'] ?? [];
            $firstTitle = $ordItems[0]['item_name'] ?? 'Item Pesanan';
            $extraCount = max(0, count($ordItems) - 1);
            $badgeStyle = match ($ord['status']) {
                OrderModel::STATUS_SHIPPED       => 'bg-charcoal text-accent border-charcoal',
                OrderModel::STATUS_COMPLETED     => 'bg-charcoal text-white border-charcoal',
                OrderModel::STATUS_ORDER_CREATED => 'bg-accent text-charcoal border-charcoal',
                OrderModel::STATUS_CANCELLED,
                OrderModel::STATUS_EXPIRED       => 'bg-surface text-gray-pt border-charcoal-soft',
                default                          => 'bg-surface text-charcoal border-charcoal-soft',
            };
            ?>
            <a id="order-card-<?= esc($ord['order_number']) ?>"
               href="<?= site_url('orders?order=' . urlencode($ord['order_number']) . ($statusFilter !== 'all' ? '&status=' . urlencode($statusFilter) : '')) ?>"
               data-order-select="<?= esc($ord['order_number']) ?>"
               class="order-list-card pt-card d-block p-3 text-decoration-none <?= $isSelected ? 'border border-2 border-charcoal' : 'border border-charcoal-soft' ?>">
              <div class="d-flex align-items-start justify-content-between gap-2">
                <div>
                  <span class="font-mono-pt fw-bold text-mono-sm text-charcoal">#<?= esc($ord['order_number']) ?></span>
                  <div class="text-mono-sm text-gray-pt"><?= esc(date('d M Y · H:i', strtotime((string) $ord['created_at']))) ?> WIB</div>
                </div>
                <span class="badge rounded-0 border px-2 py-1 text-label-sm fw-bold text-uppercase <?= $badgeStyle ?>">
                  <?= esc(OrderModel::statusLabel($ord['status'])) ?>
                </span>
              </div>

              <div class="mt-3 d-flex align-items-center gap-2">
                <?php foreach (array_slice($ordItems, 0, 2) as $thumbItem): ?>
                  <div class="bg-surface border border-charcoal-soft flex-shrink-0 overflow-hidden" style="width: 48px; height: 56px;">
                    <img src="<?= esc(item_image_url($thumbItem['image_front'] ?? null)) ?>" alt="<?= esc($thumbItem['item_name']) ?>" class="w-100 h-100 object-fit-cover">
                  </div>
                <?php endforeach; ?>
                <div class="overflow-hidden">
                  <div class="text-label-md fw-bold text-uppercase text-charcoal text-truncate">
                    <?= esc($firstTitle) ?><?= $extraCount > 0 ? ' +' . $extraCount : '' ?>
                  </div>
                  <div class="text-mono-sm text-gray-pt"><?= esc((string) count($ordItems)) ?> Item · 1-of-1</div>
                </div>
              </div>

              <div class="mt-3 pt-2 border-top border-charcoal-soft d-flex align-items-center justify-content-between">
                <div>
                  <span class="text-mono-sm text-gray-pt text-uppercase d-block">Total Pembayaran</span>
                  <span class="font-mono-pt fw-bold text-body-lg text-charcoal"><?= esc(rupiah((int) $ord['total'])) ?></span>
                </div>
                <div class="d-inline-flex align-items-center gap-1 text-label-sm text-uppercase fw-bold text-charcoal">
                  <span>Lihat Detail</span>
                  <span class="material-symbols-outlined text-body-md">arrow_forward</span>
                </div>
              </div>
            </a>
          <?php endforeach; ?>
        </div>

        <!-- RIGHT: SELECTED ORDER DETAIL PANEL -->
        <div class="col-12 col-lg-7">
          <div id="order-detail-panel" class="position-sticky" style="top: 120px;">
            <?php if (! empty($selectedOrder)): ?>
              <?= view('partials/order_detail', [
                  'order'       => $selectedOrder,
                  'serverNowMs' => $serverNowMs ?? (int) round(microtime(true) * 1000),
              ]) ?>
            <?php endif; ?>
          </div>
        </div>

      </div>

    </div>
  <?php endif; ?>

</div>

<!-- RECEIPT MODAL (BOOTSTRAP MODAL) -->
<div class="modal fade" id="receipt-modal" tabindex="-1" aria-labelledby="receipt-modal-title" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content rounded-0 border border-2 border-charcoal bg-white p-4 text-center position-relative">
      <button type="button" id="btn-close-receipt" data-bs-dismiss="modal" class="btn btn-pt btn-pt-icon bg-surface position-absolute top-0 end-0 m-3" aria-label="Tutup modal bukti">
        <span class="material-symbols-outlined text-body-lg">close</span>
      </button>

      <div class="text-mono-sm text-gray-pt text-uppercase">Arsip Bukti Pembayaran</div>
      <h3 id="receipt-modal-title" class="text-headline-sm text-uppercase text-charcoal mt-1">
        Bukti Transfer
      </h3>

      <div id="receipt-preview-box" class="mt-3 bg-surface border border-charcoal-soft p-3 d-flex align-items-center justify-content-center" style="min-height: 240px;">
      </div>

      <div class="mt-4">
        <button type="button" id="btn-close-receipt-footer" data-bs-dismiss="modal" class="btn btn-pt btn-pt-primary w-100 py-2 text-label-md">
          Tutup Pratinjau
        </button>
      </div>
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
            receiptTitle.textContent = 'Bukti #' + ord + ' · ' + total;
          }
          receiptBox.innerHTML = '';
          if (isPdf) {
            const link = document.createElement('a');
            link.href = url;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.className = 'btn btn-pt btn-pt-primary text-mono-sm text-decoration-none';
            link.textContent = 'Buka Bukti PDF di Tab Baru';
            receiptBox.appendChild(link);
          } else {
            const img = document.createElement('img');
            img.src = url;
            img.alt = 'Payment receipt for ' + ord;
            img.className = 'img-fluid mx-auto object-fit-contain';
            img.style.maxHeight = '60vh';
            receiptBox.appendChild(img);
          }
          if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(receiptModal).show();
          }
        });
      });
    }

    document.querySelectorAll('[data-order-select]').forEach(function (card) {
      card.addEventListener('click', async function (e) {
        if (!detailPanel) return;
        e.preventDefault();
        const orderNumber = card.getAttribute('data-order-select');
        document.querySelectorAll('[data-order-select]').forEach(function (c) {
          c.classList.remove('border-2', 'border-charcoal');
          c.classList.add('border', 'border-charcoal-soft');
        });
        card.classList.remove('border-charcoal-soft');
        card.classList.add('border-2', 'border-charcoal');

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

    bindDetailHandlers(document);
  })();
</script>
<?= $this->endSection() ?>
