<?php
$flashModal   = session()->getFlashdata('open_login_modal');
$shouldOpen   = is_array($flashModal) || (bool) $flashModal;
$redirectPath = is_array($flashModal) && ! empty($flashModal['redirect']) ? (string) $flashModal['redirect'] : '/cart';
$previewItem  = $loginPreviewItem ?? null;
?>
<div class="modal fade"
     id="google-login-modal"
     tabindex="-1"
     aria-labelledby="login-modal-headline"
     aria-hidden="true"
     <?= $shouldOpen ? 'data-auto-open="1"' : '' ?>>
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content rounded-0 border border-2 border-charcoal bg-white overflow-hidden">

      <!-- Top Accent Bar -->
      <div class="bg-accent w-100" style="height: 6px;"></div>

      <!-- Modal Body -->
      <div class="modal-body p-4 p-sm-5 position-relative">

        <!-- Close Button -->
        <button type="button"
                id="btn-close-login-modal"
                data-bs-dismiss="modal"
                aria-label="Tutup dialog login"
                class="btn btn-pt btn-pt-icon bg-surface position-absolute top-0 end-0 m-3">
          <span class="material-symbols-outlined text-body-lg">close</span>
        </button>

        <div class="mb-4 pe-4">
          <div class="d-inline-flex align-items-center gap-2 bg-charcoal text-accent px-2 py-1 text-mono-sm fw-bold text-uppercase mb-2">
            <span class="pt-ping-dot"></span>
            <span>Verifikasi Checkout</span>
          </div>

          <h2 id="login-modal-headline" class="text-headline-sm text-uppercase text-charcoal fw-bold mb-0">
            Masuk dengan Google untuk Lanjut Checkout
          </h2>

          <div class="mt-3 p-3 bg-surface border-start border-2 border-charcoal">
            <p class="text-body-sm text-charcoal mb-0">
              <strong>Bebas lihat katalog tanpa akun.</strong> Login hanya diperlukan saat checkout untuk menyimpan alamat pengiriman dan mengunci stok 1-of-1 selama 15 menit.
            </p>
          </div>
        </div>

        <!-- ITEM PREVIEW -->
        <div id="login-modal-item-preview" class="mb-4 bg-surface border border-charcoal-soft p-3 d-flex align-items-center gap-3 <?= empty($previewItem) ? 'd-none' : '' ?>">
          <div class="position-relative flex-shrink-0 bg-white border border-charcoal-soft overflow-hidden" style="width: 80px; height: 96px;">
            <img id="login-preview-img"
                 src="<?= esc(! empty($previewItem) ? item_image_url($previewItem['image_front'] ?? null) : base_url('assets/images/placeholder-item.svg')) ?>"
                 alt="<?= esc($previewItem['name'] ?? 'Koleksi 1-of-1 pilihan') ?>"
                 class="w-100 h-100 object-fit-cover">
            <span class="position-absolute top-0 start-0 m-1 bg-charcoal text-white font-mono-pt px-1 text-uppercase fw-bold" style="font-size: 9px;">
              1-of-1
            </span>
          </div>

          <div class="flex-grow-1 overflow-hidden">
            <div class="d-flex align-items-center justify-content-between text-mono-sm text-gray-pt text-uppercase mb-1">
              <span id="login-preview-meta" class="text-truncate">
                <?= ! empty($previewItem) ? esc('Ukuran ' . ($previewItem['size'] ?? '') . ' · ' . ($previewItem['garment_type'] ?? '')) : '' ?>
              </span>
              <span class="text-charcoal fw-bold flex-shrink-0 ms-2">Drop 04</span>
            </div>
            <h3 id="login-preview-title" class="text-label-md text-uppercase text-charcoal fw-bold text-truncate mb-1">
              <?= esc($previewItem['name'] ?? '') ?>
            </h3>
            <p id="login-preview-desc" class="text-body-sm text-gray-pt text-truncate mb-0">
              <?= esc($previewItem['description'] ?? '') ?>
            </p>

            <div class="mt-2 pt-1 border-top border-charcoal-soft d-flex align-items-baseline justify-content-between">
              <span id="login-preview-price" class="font-mono-pt text-body-lg fw-bold text-charcoal">
                <?= ! empty($previewItem) ? esc(rupiah((int) $previewItem['price'])) : '' ?>
              </span>
              <span class="text-mono-sm text-charcoal text-uppercase fw-semibold">1 unit di tas</span>
            </div>
          </div>
        </div>

        <!-- PRIMARY GOOGLE LOGIN CTA -->
        <div class="d-flex flex-column gap-2">
          <a id="login-modal-google-cta"
             href="<?= site_url('auth/google?redirect=' . urlencode($redirectPath)) ?>"
             class="btn btn-pt btn-pt-outline w-100 py-3 px-4 d-inline-flex align-items-center justify-content-center gap-3 text-label-md fw-bold text-decoration-none">
            <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" class="flex-shrink-0">
              <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"></path>
              <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"></path>
              <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"></path>
              <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"></path>
            </svg>
            <span>Lanjutkan dengan Google</span>
            <span class="material-symbols-outlined text-body-md">arrow_forward</span>
          </a>

          <div class="text-center pt-1">
            <button type="button" id="btn-cancel-login-modal" data-bs-dismiss="modal" class="btn btn-link font-mono-pt text-label-sm text-uppercase text-gray-pt text-decoration-underline p-1">
              Batal &amp; Kembali ke Katalog
            </button>
          </div>
        </div>

        <!-- Scarcity / Security Badges Footer -->
        <div class="mt-4 pt-3 border-top border-charcoal-soft row g-2 text-center text-mono-sm text-gray-pt">
          <div class="col-6">
            <div class="d-flex align-items-center justify-content-center gap-1 bg-surface py-2 px-2 border border-charcoal-soft">
              <span class="material-symbols-outlined text-body-sm text-charcoal">timer</span>
              <span>Kunci Booking 15 Menit</span>
            </div>
          </div>
          <div class="col-6">
            <div class="d-flex align-items-center justify-content-center gap-1 bg-surface py-2 px-2 border border-charcoal-soft">
              <span class="material-symbols-outlined text-body-sm text-charcoal">verified_user</span>
              <span>Login Resmi &amp; Aman</span>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>
</div>
