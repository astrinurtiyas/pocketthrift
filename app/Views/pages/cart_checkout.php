<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<!-- BREADCRUMB -->
<div class="border-bottom border-charcoal-soft bg-white">
  <div class="container-xl px-3 px-sm-4 py-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
    <nav class="d-flex align-items-center gap-2 text-mono-sm text-uppercase text-gray-pt" aria-label="Breadcrumb">
      <a href="<?= site_url('/') ?>" class="text-decoration-none text-gray-pt pt-underline">Beranda</a>
      <span class="text-charcoal fw-bold">/</span>
      <a href="<?= site_url('catalog') ?>" class="text-decoration-none text-gray-pt pt-underline">Katalog</a>
      <span class="text-charcoal fw-bold">/</span>
      <span class="text-charcoal fw-bold">Tas &amp; Checkout</span>
    </nav>
    <span class="text-mono-sm text-gray-pt text-uppercase">1 Item = 1 Stok · Find It. Love It. Own It.</span>
  </div>
</div>

<div class="container-xl px-3 px-sm-4 py-4 py-lg-5">
  <?php if ($viewState === 'empty'): ?>
    <?= $this->include('partials/checkout/state_empty') ?>
  <?php elseif ($viewState === 'bag'): ?>
    <?= $this->include('partials/checkout/state_bag') ?>
  <?php elseif ($viewState === 'active'): ?>
    <?= $this->include('partials/checkout/state_active') ?>
  <?php elseif ($viewState === 'expired'): ?>
    <?= $this->include('partials/checkout/state_expired') ?>
  <?php endif; ?>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php if ($viewState === 'active' && ! empty($midtransSnapJsUrl)): ?>
<script src="<?= esc($midtransSnapJsUrl) ?>" data-client-key="<?= esc($midtransClientKey ?? '') ?>"></script>
<?php endif; ?>
<script>
  (function () {
    const payForm = document.getElementById('checkout-pay-form');
    const payBtn = document.getElementById('btn-pay-now');
    const payBtnIcon = document.getElementById('btn-pay-now-icon');
    const payBtnSpinner = document.getElementById('btn-pay-now-spinner');
    const payBtnLabel = document.getElementById('btn-pay-now-label');
    const errorAlert = document.getElementById('checkout-error-alert');
    const errorText = document.getElementById('checkout-error-text');
    const pollingModal = document.getElementById('payment-polling-modal');
    const pollingTitle = document.getElementById('polling-modal-title');
    const pollingDesc = document.getElementById('polling-modal-desc');
    const defaultBtnLabel = payBtnLabel ? payBtnLabel.textContent : 'Bayar Sekarang';

    function showCheckoutError(msg) {
      if (errorText) errorText.textContent = msg;
      if (errorAlert) errorAlert.classList.remove('d-none');
      if (window.showPocketToast) window.showPocketToast(msg);
    }

    function clearCheckoutError() {
      if (errorAlert) errorAlert.classList.add('d-none');
    }

    function setPayButtonBusy(busy, label) {
      if (!payBtn) return;
      payBtn.disabled = busy;
      if (payBtnSpinner) payBtnSpinner.classList.toggle('d-none', !busy);
      if (payBtnIcon) payBtnIcon.classList.toggle('d-none', busy);
      if (payBtnLabel) {
        payBtnLabel.textContent = label || defaultBtnLabel;
      }
    }

    // Poll GET /checkout/{no}/status every 2s up to ~30s, then redirect to /orders?order=<no>
    async function pollPaymentStatus(statusUrl, ordersUrl, mode) {
      if (pollingModal && window.bootstrap && window.bootstrap.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(pollingModal, { backdrop: 'static', keyboard: false }).show();
      }
      if (pollingTitle) {
        pollingTitle.textContent = mode === 'pending'
          ? 'Menunggu Konfirmasi Pembayaran...'
          : 'Memverifikasi Pembayaran...';
      }
      if (pollingDesc) {
        pollingDesc.textContent = mode === 'pending'
          ? 'Instruksi pembayaran telah dibuat. Kami mengecek status transaksi secara berkala sebelum mengarahkan ke Pesanan Saya.'
          : 'Kami sedang memeriksa status pembayaran ke server Midtrans. Mohon tunggu sebentar.';
      }

      const maxAttempts = 15; // 15 * 2s = 30s
      for (let attempt = 0; attempt < maxAttempts; attempt++) {
        try {
          const res = await fetch(statusUrl, {
            method: 'GET',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
          });
          if (res.ok) {
            const data = await res.json();
            if (data && data.paid) {
              window.location.href = data.redirect_url || ordersUrl;
              return;
            }
            if (data && (data.expired || data.cancelled)) {
              window.location.reload();
              return;
            }
          }
        } catch (e) {
          // Ignore transient network errors and continue polling
        }

        if (attempt < maxAttempts - 1) {
          await new Promise(function (resolve) { setTimeout(resolve, 2000); });
        }
      }

      window.location.href = ordersUrl;
    }

    // 1. Server-synchronized 15-minute countdown: at zero, disable pay button,
    //    check status once, then reload into expired state (or redirect if paid).
    const countdownEl = document.getElementById('lock-countdown');
    const progressEl = document.getElementById('lock-progress-bar');
    if (countdownEl) {
      const expiresMs = Number(countdownEl.getAttribute('data-expires-ms'));
      const serverNowMs = Number(countdownEl.getAttribute('data-server-now-ms'));
      const totalSec = Number(countdownEl.getAttribute('data-total-sec')) || 900;
      const statusUrl = countdownEl.getAttribute('data-status-url') || '';
      const ordersUrl = countdownEl.getAttribute('data-orders-url') || '';
      const clockOffsetMs = serverNowMs - Date.now();
      let expiryHandled = false;

      async function handleCountdownZero() {
        if (expiryHandled) return;
        expiryHandled = true;
        setPayButtonBusy(true, 'Waktu Habis — Mengecek Status...');

        if (statusUrl) {
          try {
            const res = await fetch(statusUrl, {
              method: 'GET',
              headers: { 'X-Requested-With': 'XMLHttpRequest' },
              credentials: 'same-origin'
            });
            if (res.ok) {
              const data = await res.json();
              if (data && data.paid) {
                window.location.href = data.redirect_url || ordersUrl;
                return;
              }
            }
          } catch (e) {
            // Fall through to reload into expired state
          }
        }

        window.location.reload();
      }

      function tickCountdown() {
        const currentServerMs = Date.now() + clockOffsetMs;
        const remainingSec = Math.max(0, Math.floor((expiresMs - currentServerMs) / 1000));
        const mins = Math.floor(remainingSec / 60);
        const secs = remainingSec % 60;
        countdownEl.textContent = String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');

        if (progressEl) {
          const pct = Math.min(100, Math.max(0, (remainingSec / totalSec) * 100));
          progressEl.style.width = pct + '%';
          progressEl.setAttribute('aria-valuenow', String(Math.round(pct)));
        }

        if (remainingSec <= 0) {
          clearInterval(timer);
          handleCountdownZero();
        }
      }

      const timer = setInterval(tickCountdown, 1000);
      tickCountdown();
    }

    // 2. Midtrans Snap checkout flow: validate form -> POST /pay -> snap.pay(token)
    if (payForm && payBtn) {
      payForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        clearCheckoutError();

        payForm.classList.add('was-validated');
        if (!payForm.reportValidity()) {
          return;
        }

        const payUrl = payForm.getAttribute('data-pay-url') || '';
        const statusUrl = payForm.getAttribute('data-status-url') || '';
        const ordersUrl = payForm.getAttribute('data-orders-url') || '';

        const payload = {
          recipient_name: (document.getElementById('recipient-name')?.value || '').trim(),
          recipient_phone: (document.getElementById('recipient-phone')?.value || '').trim(),
          address: (document.getElementById('recipient-address')?.value || '').trim(),
          province: (document.getElementById('province')?.value || '').trim(),
          city: (document.getElementById('city')?.value || '').trim(),
          postal_code: (document.getElementById('postal-code')?.value || '').trim()
        };

        setPayButtonBusy(true, 'Menyiapkan Midtrans Snap...');

        try {
          const headers = {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          };
          headers[window.getCsrfHeaderName()] = window.getCsrfToken();

          const res = await fetch(payUrl, {
            method: 'POST',
            headers: headers,
            credentials: 'same-origin',
            body: JSON.stringify(payload)
          });

          const data = await res.json().catch(function () { return null; });
          if (data && data.csrf && window.syncCsrfToken) {
            window.syncCsrfToken(data.csrf);
          }

          if (!res.ok || !data || !data.ok || !data.snap_token) {
            if (data && data.paid && data.redirect_url) {
              window.location.href = data.redirect_url;
              return;
            }
            if (data && data.expired) {
              window.location.reload();
              return;
            }
            showCheckoutError((data && data.message) ? data.message : 'Gagal memulai sesi pembayaran. Silakan coba lagi.');
            setPayButtonBusy(false);
            return;
          }

          if (typeof window.snap === 'undefined' || typeof window.snap.pay !== 'function') {
            showCheckoutError('Midtrans Snap script gagal dimuat. Periksa koneksi internet atau konfigurasi MIDTRANS_CLIENT_KEY.');
            setPayButtonBusy(false);
            return;
          }

          window.snap.pay(data.snap_token, {
            onSuccess: function () {
              pollPaymentStatus(statusUrl, ordersUrl, 'success');
            },
            onPending: function () {
              pollPaymentStatus(statusUrl, ordersUrl, 'pending');
            },
            onError: function (result) {
              const errMsg = (result && result.status_message)
                ? result.status_message
                : 'Pembayaran gagal diproses oleh Midtrans. Silakan coba lagi.';
              showCheckoutError(errMsg);
              setPayButtonBusy(false);
            },
            onClose: function () {
              if (window.showPocketToast) {
                window.showPocketToast('Pembayaran belum selesai, selesaikan sebelum timer habis');
              }
              setPayButtonBusy(false);
            }
          });
        } catch (err) {
          showCheckoutError('Terjadi gangguan jaringan saat menghubungi server pembayaran. Silakan coba lagi.');
          setPayButtonBusy(false);
        }
      });
    }

    // 3. Guest Bag Checkout -> Open Google Login Modal with first bag item preview
    const guestCheckoutBtn = document.getElementById('btn-guest-bag-checkout');
    if (guestCheckoutBtn && window.openLoginModal) {
      guestCheckoutBtn.addEventListener('click', function () {
        const firstAvailable = <?= json_encode(! empty($availableItems) ? $availableItems[0] : null) ?>;
        window.openLoginModal('/cart', firstAvailable);
      });
    }

    // 4. Remove item from bag via Fetch POST /cart/remove
    document.querySelectorAll('[data-remove-cart-item]').forEach(function (btn) {
      btn.addEventListener('click', async function () {
        const itemId = Number(btn.getAttribute('data-remove-cart-item'));
        if (!itemId || !window.pocketCartRemove) return;
        const res = await window.pocketCartRemove(itemId);
        if (res && res.ok) {
          window.location.reload();
        }
      });
    });
  })();
</script>
<?= $this->endSection() ?>
