<?php
$flashModal   = session()->getFlashdata('open_login_modal');
$shouldOpen   = is_array($flashModal) || (bool) $flashModal;
$redirectPath = is_array($flashModal) && ! empty($flashModal['redirect']) ? (string) $flashModal['redirect'] : '/cart';
$previewItem  = $loginPreviewItem ?? null;
?>
<div id="google-login-modal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="login-modal-headline"
     class="fixed inset-0 z-50 bg-charcoal/80 backdrop-blur-sm <?= $shouldOpen ? '' : 'hidden' ?> flex items-center justify-center p-4 sm:p-6">

  <div class="relative w-full max-w-md bg-pure-white border-2 border-charcoal shadow-2xl overflow-hidden">
    <!-- Top Accent Bar -->
    <div class="h-1.5 w-full bg-accent"></div>

    <!-- Close Button -->
    <button type="button" id="btn-close-login-modal" aria-label="Tutup dialog login" class="absolute top-4 right-4 w-9 h-9 bg-light-surface hover:bg-light-gray border border-charcoal/30 flex items-center justify-center text-charcoal transition-colors focus-visible:ring-2 focus-visible:ring-charcoal">
      <span class="material-symbols-outlined text-body-lg">close</span>
    </button>

    <!-- Modal Body -->
    <div class="p-6 sm:p-7">

      <div class="mb-5">
        <div class="inline-flex items-center gap-1.5 bg-charcoal text-accent px-2.5 py-0.5 font-mono text-label-sm font-bold uppercase tracking-wider mb-2.5">
          <span class="w-1.5 h-1.5 bg-accent rounded-full animate-ping"></span>
          <span>Verifikasi Checkout</span>
        </div>

        <h2 id="login-modal-headline" class="font-headline font-extrabold text-headline-sm uppercase text-charcoal tracking-tight leading-tight">
          Masuk dengan Google untuk Lanjut Checkout
        </h2>

        <div class="mt-2.5 p-3 bg-light-surface border-l-2 border-charcoal">
          <p class="font-body text-body-sm text-charcoal/90 leading-relaxed">
            <strong>Bebas lihat katalog tanpa akun.</strong> Login hanya diperlukan saat checkout untuk menyimpan alamat pengiriman dan mengunci stok 1-of-1 selama 15 menit.
          </p>
        </div>
      </div>

      <!-- ITEM PREVIEW -->
      <div id="login-modal-item-preview" class="mb-6 bg-light-surface border border-charcoal/20 p-3.5 flex items-center gap-4 <?= empty($previewItem) ? 'hidden' : '' ?>">
        <div class="relative w-20 h-24 flex-shrink-0 bg-pure-white border border-charcoal/15 overflow-hidden">
          <img id="login-preview-img"
               src="<?= esc(! empty($previewItem) ? item_image_url($previewItem['image_front'] ?? null) : base_url('assets/images/placeholder-item.svg')) ?>"
               alt="<?= esc($previewItem['name'] ?? 'Koleksi 1-of-1 pilihan') ?>"
               class="w-full h-full object-cover">
          <span class="absolute top-1 left-1 bg-charcoal text-pure-white font-mono text-[8px] px-1 uppercase font-bold">
            1-of-1
          </span>
        </div>

        <div class="flex-1 min-w-0">
          <div class="flex items-center justify-between text-mono-sm font-mono text-charcoal/70 uppercase mb-0.5">
            <span id="login-preview-meta">
              <?= ! empty($previewItem) ? esc('Ukuran ' . ($previewItem['size'] ?? '') . ' · ' . ($previewItem['garment_type'] ?? '')) : '' ?>
            </span>
            <span class="text-charcoal font-bold">Drop 04</span>
          </div>
          <h3 id="login-preview-title" class="font-headline font-bold text-label-md uppercase text-charcoal tracking-wide truncate">
            <?= esc($previewItem['name'] ?? '') ?>
          </h3>
          <p id="login-preview-desc" class="font-body text-body-sm text-charcoal/70 truncate">
            <?= esc($previewItem['description'] ?? '') ?>
          </p>

          <div class="mt-1.5 flex items-baseline justify-between border-t border-charcoal/10 pt-1">
            <span id="login-preview-price" class="font-mono text-body-lg font-bold text-charcoal">
              <?= ! empty($previewItem) ? esc(rupiah((int) $previewItem['price'])) : '' ?>
            </span>
            <span class="font-mono text-label-sm text-charcoal/80 uppercase font-semibold">1 unit di tas</span>
          </div>
        </div>
      </div>

      <!-- PRIMARY GOOGLE LOGIN CTA -->
      <div class="space-y-3">
        <a id="login-modal-google-cta"
           href="<?= site_url('auth/google?redirect=' . urlencode($redirectPath)) ?>"
           class="w-full bg-pure-white hover:bg-light-surface text-charcoal border-2 border-charcoal py-3.5 px-6 font-headline font-extrabold uppercase text-label-md tracking-wider transition-all inline-flex items-center justify-center gap-3 shadow-sm hover:shadow group focus-visible:ring-2 focus-visible:ring-charcoal">
          <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24" aria-hidden="true">
            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"></path>
            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"></path>
            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"></path>
            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"></path>
          </svg>
          <span class="group-hover:text-accent transition-colors">Lanjutkan dengan Google</span>
          <span class="material-symbols-outlined text-body-md group-hover:translate-x-1 transition-transform">arrow_forward</span>
        </a>

        <div class="text-center pt-1">
          <button type="button" id="btn-cancel-login-modal" class="font-mono text-label-sm uppercase tracking-wider text-charcoal/70 hover:text-charcoal underline">
            Batal &amp; Kembali ke Katalog
          </button>
        </div>
      </div>

      <!-- Scarcity / Security Badges Footer -->
      <div class="mt-6 pt-4 border-t border-charcoal/15 grid grid-cols-2 gap-2 text-center font-mono text-mono-sm text-charcoal/70">
        <div class="flex items-center justify-center gap-1.5 bg-light-surface py-1.5 px-2 border border-charcoal/10">
          <span class="material-symbols-outlined text-body-sm text-charcoal">timer</span>
          <span>Kunci Booking 15 Menit</span>
        </div>
        <div class="flex items-center justify-center gap-1.5 bg-light-surface py-1.5 px-2 border border-charcoal/10">
          <span class="material-symbols-outlined text-body-sm text-charcoal">verified_user</span>
          <span>Login Resmi &amp; Aman</span>
        </div>
      </div>

    </div>
  </div>
</div>
