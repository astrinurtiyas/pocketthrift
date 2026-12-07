<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<!-- BREADCRUMB -->
<div class="border-b border-charcoal/20 bg-pure-white">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 flex flex-wrap items-center justify-between gap-4">
    <nav class="flex items-center gap-2 text-label-sm font-mono uppercase text-charcoal/80" aria-label="Breadcrumb">
      <a href="<?= site_url('/') ?>" class="hover:text-charcoal transition-colors">Home</a>
      <span class="text-charcoal font-bold">/</span>
      <a href="<?= site_url('catalog') ?>" class="hover:text-charcoal transition-colors">Catalog</a>
      <span class="text-charcoal font-bold">/</span>
      <span class="text-charcoal font-bold">Secure Bag &amp; Checkout</span>
    </nav>
    <span class="font-mono text-mono-sm text-charcoal/70 uppercase">1 Item = 1 Stock · First Pay First Get</span>
  </div>
</div>

<div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-8 lg:py-12">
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
<script>
  (function () {
    // 1. Server-synchronized 15-minute countdown (reload into expired state at zero)
    const countdownEl = document.getElementById('lock-countdown');
    const progressEl = document.getElementById('lock-progress-bar');
    if (countdownEl) {
      const expiresMs = Number(countdownEl.getAttribute('data-expires-ms'));
      const serverNowMs = Number(countdownEl.getAttribute('data-server-now-ms'));
      const totalSec = Number(countdownEl.getAttribute('data-total-sec')) || 900;
      const clockOffsetMs = serverNowMs - Date.now();

      function tickCountdown() {
        const currentServerMs = Date.now() + clockOffsetMs;
        const remainingSec = Math.max(0, Math.floor((expiresMs - currentServerMs) / 1000));
        const mins = Math.floor(remainingSec / 60);
        const secs = remainingSec % 60;
        countdownEl.textContent = String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');

        if (progressEl) {
          const pct = Math.min(100, Math.max(0, (remainingSec / totalSec) * 100));
          progressEl.style.width = pct + '%';
        }

        if (remainingSec <= 0) {
          clearInterval(timer);
          window.location.reload();
        }
      }

      const timer = setInterval(tickCountdown, 1000);
      tickCountdown();
    }

    // 2. Payment Method Tabs (QRIS vs BCA)
    const payMethodInput = document.getElementById('payment-method-input');
    document.querySelectorAll('[data-pay-tab]').forEach(function (tabBtn) {
      tabBtn.addEventListener('click', function () {
        const method = tabBtn.getAttribute('data-pay-tab');
        if (payMethodInput) payMethodInput.value = method;

        const tabQris = document.getElementById('tab-qris');
        const tabBca = document.getElementById('tab-bca');
        const panelQris = document.getElementById('panel-qris');
        const panelBca = document.getElementById('panel-bca');

        if (method === 'qris') {
          tabQris.classList.add('border-charcoal', 'text-charcoal');
          tabQris.classList.remove('border-transparent', 'text-charcoal/60');
          tabBca.classList.remove('border-charcoal', 'text-charcoal');
          tabBca.classList.add('border-transparent', 'text-charcoal/60');
          panelQris.classList.remove('hidden');
          panelBca.classList.add('hidden');
        } else {
          tabBca.classList.add('border-charcoal', 'text-charcoal');
          tabBca.classList.remove('border-transparent', 'text-charcoal/60');
          tabQris.classList.remove('border-charcoal', 'text-charcoal');
          tabQris.classList.add('border-transparent', 'text-charcoal/60');
          panelBca.classList.remove('hidden');
          panelQris.classList.add('hidden');
        }
      });
    });

    // 3. Proof Dropzone (click, drag-drop, idle <-> success)
    const dropzone = document.getElementById('proof-dropzone');
    const proofInput = document.getElementById('payment-proof-input');
    const idleState = document.getElementById('upload-idle-state');
    const successState = document.getElementById('upload-success-state');
    const filenameEl = document.getElementById('uploaded-filename');
    const resetProofBtn = document.getElementById('btn-reset-proof');

    function showSelectedFile(file) {
      if (!file) return;
      if (idleState) idleState.classList.add('hidden');
      if (successState) successState.classList.remove('hidden');
      if (filenameEl) filenameEl.textContent = file.name;
    }

    if (dropzone && proofInput) {
      dropzone.addEventListener('click', function () {
        proofInput.click();
      });
      proofInput.addEventListener('change', function () {
        if (proofInput.files && proofInput.files[0]) {
          showSelectedFile(proofInput.files[0]);
        }
      });
      dropzone.addEventListener('dragover', function (e) {
        e.preventDefault();
        dropzone.classList.add('border-charcoal', 'bg-pure-white');
      });
      dropzone.addEventListener('dragleave', function () {
        dropzone.classList.remove('border-charcoal', 'bg-pure-white');
      });
      dropzone.addEventListener('drop', function (e) {
        e.preventDefault();
        dropzone.classList.remove('border-charcoal', 'bg-pure-white');
        if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
          proofInput.files = e.dataTransfer.files;
          showSelectedFile(e.dataTransfer.files[0]);
        }
      });
    }

    if (resetProofBtn && proofInput) {
      resetProofBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        proofInput.value = '';
        if (idleState) idleState.classList.remove('hidden');
        if (successState) successState.classList.add('hidden');
      });
    }

    // 4. Copy buttons
    document.querySelectorAll('[data-copy-text]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const text = btn.getAttribute('data-copy-text') || '';
        const msg = btn.getAttribute('data-copy-msg') || 'Copied!';
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(text).catch(function () {});
        }
        window.showPocketToast && window.showPocketToast(msg);
      });
    });

    // 5. Guest Bag Checkout -> Open Google Login Modal with first bag item preview
    const guestCheckoutBtn = document.getElementById('btn-guest-bag-checkout');
    if (guestCheckoutBtn && window.openLoginModal) {
      guestCheckoutBtn.addEventListener('click', function () {
        const firstAvailable = <?= json_encode(! empty($availableItems) ? $availableItems[0] : null) ?>;
        window.openLoginModal('/cart', firstAvailable);
      });
    }

    // 6. Remove item from bag via Fetch POST /cart/remove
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
