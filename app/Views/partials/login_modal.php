<?php
$flashModal   = session()->getFlashdata('open_login_modal');
$authError    = session()->getFlashdata('auth_error');
$authErrors   = session()->getFlashdata('auth_errors');
$authOld      = session()->getFlashdata('auth_old');
$authTabFlash = session()->getFlashdata('auth_tab');

$authErrors   = is_array($authErrors) ? $authErrors : [];
$authOld      = is_array($authOld) ? $authOld : [];
$shouldOpen   = is_array($flashModal) || (bool) $flashModal || ! empty($authError) || $authErrors !== [];
$redirectPath = is_array($flashModal) && ! empty($flashModal['redirect']) ? (string) $flashModal['redirect'] : '/cart';
$activeTab    = is_string($authTabFlash) && in_array($authTabFlash, ['login', 'register'], true)
    ? $authTabFlash
    : (is_array($flashModal) && ($flashModal['tab'] ?? '') === 'register' ? 'register' : 'login');
$previewItem  = $loginPreviewItem ?? null;

$isLoginTab    = $activeTab === 'login';
$isRegisterTab = $activeTab === 'register';
?>
<div class="modal fade"
     id="google-login-modal"
     tabindex="-1"
     aria-labelledby="login-modal-headline"
     aria-hidden="true"
     data-auth-tab="<?= esc($activeTab) ?>"
     <?= $shouldOpen ? 'data-auto-open="1"' : '' ?>>
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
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

        <div class="mb-3 pe-4">
          <div class="d-inline-flex align-items-center gap-2 bg-charcoal text-accent px-2 py-1 text-mono-sm fw-bold text-uppercase mb-2">
            <span class="pt-ping-dot"></span>
            <span>Akun PocketThrift</span>
          </div>

          <h2 id="login-modal-headline" class="text-headline-sm text-uppercase text-charcoal fw-bold mb-0">
            Masuk atau Daftar untuk Lanjut
          </h2>

          <p class="text-body-sm text-gray-pt mt-2 mb-0">
            Bebas jelajah katalog tanpa akun. Masuk diperlukan saat checkout untuk menyimpan alamat pengiriman dan mengunci stok 1-of-1 selama 15 menit.
          </p>
        </div>

        <!-- ITEM PREVIEW (WHEN TRIGGERED FROM ITEM / CHECKOUT) -->
        <div id="login-modal-item-preview" class="mb-3 bg-surface border border-charcoal-soft p-3 d-flex align-items-center gap-3 <?= empty($previewItem) ? 'd-none' : '' ?>">
          <div class="position-relative flex-shrink-0 bg-white border border-charcoal-soft overflow-hidden" style="width: 72px; height: 88px;">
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

        <!-- AUTH TABS (MASUK / DAFTAR) -->
        <ul class="nav nav-tabs nav-fill border-bottom border-charcoal mb-3" id="auth-modal-tabs" role="tablist">
          <li class="nav-item" role="presentation">
            <button class="nav-link rounded-0 text-label-md text-uppercase fw-bold <?= $isLoginTab ? 'active bg-charcoal text-white border-charcoal' : 'bg-surface text-charcoal border-charcoal-soft' ?>"
                    id="tab-btn-login"
                    data-bs-toggle="tab"
                    data-bs-target="#auth-pane-login"
                    type="button"
                    role="tab"
                    aria-controls="auth-pane-login"
                    aria-selected="<?= $isLoginTab ? 'true' : 'false' ?>">
              Masuk
            </button>
          </li>
          <li class="nav-item" role="presentation">
            <button class="nav-link rounded-0 text-label-md text-uppercase fw-bold <?= $isRegisterTab ? 'active bg-charcoal text-white border-charcoal' : 'bg-surface text-charcoal border-charcoal-soft' ?>"
                    id="tab-btn-register"
                    data-bs-toggle="tab"
                    data-bs-target="#auth-pane-register"
                    type="button"
                    role="tab"
                    aria-controls="auth-pane-register"
                    aria-selected="<?= $isRegisterTab ? 'true' : 'false' ?>">
              Daftar
            </button>
          </li>
        </ul>

        <!-- TAB CONTENT -->
        <div class="tab-content" id="auth-modal-tab-content">

          <!-- TAB 1: MASUK (EMAIL + PASSWORD) -->
          <div class="tab-pane fade <?= $isLoginTab ? 'show active' : '' ?>" id="auth-pane-login" role="tabpanel" aria-labelledby="tab-btn-login">
            <?php if ($isLoginTab && ! empty($authError)): ?>
              <div class="alert rounded-0 bg-surface border border-2 border-charcoal text-mono-sm text-charcoal py-2 px-3 mb-3" role="alert">
                <?= esc($authError) ?>
              </div>
            <?php endif; ?>

            <form action="<?= site_url('auth/login') ?>" method="POST" id="auth-login-form" class="d-flex flex-column gap-3" novalidate>
              <?= csrf_field() ?>
              <input type="hidden" name="redirect" value="<?= esc($redirectPath) ?>" data-auth-redirect>

              <div>
                <label for="auth-login-email" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">Email</label>
                <input type="email"
                       id="auth-login-email"
                       name="email"
                       value="<?= esc($isLoginTab ? ($authOld['email'] ?? '') : '') ?>"
                       class="form-control bg-surface text-body-sm <?= $isLoginTab && isset($authErrors['email']) ? 'is-invalid' : '' ?>"
                       placeholder="nama@email.com"
                       autocomplete="email"
                       required>
                <?php if ($isLoginTab && isset($authErrors['email'])): ?>
                  <div class="invalid-feedback text-mono-sm d-block"><?= esc($authErrors['email']) ?></div>
                <?php endif; ?>
              </div>

              <div>
                <label for="auth-login-password" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">Kata Sandi</label>
                <div class="input-group">
                  <input type="password"
                         id="auth-login-password"
                         name="password"
                         class="form-control bg-surface text-body-sm <?= $isLoginTab && isset($authErrors['password']) ? 'is-invalid' : '' ?>"
                         placeholder="Masukkan kata sandi"
                         autocomplete="current-password"
                         maxlength="72"
                         required>
                  <button type="button"
                          class="btn btn-pt btn-pt-outline border-charcoal-soft px-2"
                          data-toggle-password="auth-login-password"
                          aria-label="Tampilkan atau sembunyikan kata sandi">
                    <span class="material-symbols-outlined text-body-md" aria-hidden="true">visibility</span>
                  </button>
                </div>
                <?php if ($isLoginTab && isset($authErrors['password'])): ?>
                  <div class="invalid-feedback text-mono-sm d-block"><?= esc($authErrors['password']) ?></div>
                <?php endif; ?>
              </div>

              <button type="submit" class="btn btn-pt btn-pt-primary w-100 py-2 text-label-md fw-bold">
                Masuk
              </button>
            </form>
          </div>

          <!-- TAB 2: DAFTAR (NAMA + EMAIL + PASSWORD + KONFIRMASI) -->
          <div class="tab-pane fade <?= $isRegisterTab ? 'show active' : '' ?>" id="auth-pane-register" role="tabpanel" aria-labelledby="tab-btn-register">
            <?php if ($isRegisterTab && ! empty($authError)): ?>
              <div class="alert rounded-0 bg-surface border border-2 border-charcoal text-mono-sm text-charcoal py-2 px-3 mb-3" role="alert">
                <?= esc($authError) ?>
              </div>
            <?php endif; ?>

            <form action="<?= site_url('auth/register') ?>" method="POST" id="auth-register-form" class="d-flex flex-column gap-3" novalidate>
              <?= csrf_field() ?>
              <input type="hidden" name="redirect" value="<?= esc($redirectPath) ?>" data-auth-redirect>

              <div>
                <label for="auth-register-name" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">Nama Lengkap</label>
                <input type="text"
                       id="auth-register-name"
                       name="name"
                       value="<?= esc($isRegisterTab ? ($authOld['name'] ?? '') : '') ?>"
                       class="form-control bg-surface text-body-sm <?= $isRegisterTab && isset($authErrors['name']) ? 'is-invalid' : '' ?>"
                       placeholder="cth. Reza Pratama"
                       minlength="2"
                       maxlength="120"
                       autocomplete="name"
                       required>
                <?php if ($isRegisterTab && isset($authErrors['name'])): ?>
                  <div class="invalid-feedback text-mono-sm d-block"><?= esc($authErrors['name']) ?></div>
                <?php endif; ?>
              </div>

              <div>
                <label for="auth-register-email" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">Email</label>
                <input type="email"
                       id="auth-register-email"
                       name="email"
                       value="<?= esc($isRegisterTab ? ($authOld['email'] ?? '') : '') ?>"
                       class="form-control bg-surface text-body-sm <?= $isRegisterTab && isset($authErrors['email']) ? 'is-invalid' : '' ?>"
                       placeholder="nama@email.com"
                       autocomplete="email"
                       required>
                <?php if ($isRegisterTab && isset($authErrors['email'])): ?>
                  <div class="invalid-feedback text-mono-sm d-block"><?= esc($authErrors['email']) ?></div>
                <?php endif; ?>
              </div>

              <div>
                <label for="auth-register-password" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">Kata Sandi (Min. 8 Karakter)</label>
                <div class="input-group">
                  <input type="password"
                         id="auth-register-password"
                         name="password"
                         class="form-control bg-surface text-body-sm <?= $isRegisterTab && isset($authErrors['password']) ? 'is-invalid' : '' ?>"
                         placeholder="Minimal 8 karakter"
                         minlength="8"
                         maxlength="72"
                         autocomplete="new-password"
                         required>
                  <button type="button"
                          class="btn btn-pt btn-pt-outline border-charcoal-soft px-2"
                          data-toggle-password="auth-register-password"
                          aria-label="Tampilkan atau sembunyikan kata sandi">
                    <span class="material-symbols-outlined text-body-md" aria-hidden="true">visibility</span>
                  </button>
                </div>
                <?php if ($isRegisterTab && isset($authErrors['password'])): ?>
                  <div class="invalid-feedback text-mono-sm d-block"><?= esc($authErrors['password']) ?></div>
                <?php endif; ?>
              </div>

              <div>
                <label for="auth-register-password-confirm" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">Konfirmasi Kata Sandi</label>
                <div class="input-group">
                  <input type="password"
                         id="auth-register-password-confirm"
                         name="password_confirm"
                         class="form-control bg-surface text-body-sm <?= $isRegisterTab && isset($authErrors['password_confirm']) ? 'is-invalid' : '' ?>"
                         placeholder="Ulangi kata sandi"
                         minlength="8"
                         maxlength="72"
                         autocomplete="new-password"
                         required>
                  <button type="button"
                          class="btn btn-pt btn-pt-outline border-charcoal-soft px-2"
                          data-toggle-password="auth-register-password-confirm"
                          aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi">
                    <span class="material-symbols-outlined text-body-md" aria-hidden="true">visibility</span>
                  </button>
                </div>
                <?php if ($isRegisterTab && isset($authErrors['password_confirm'])): ?>
                  <div class="invalid-feedback text-mono-sm d-block"><?= esc($authErrors['password_confirm']) ?></div>
                <?php endif; ?>
              </div>

              <button type="submit" class="btn btn-pt btn-pt-primary w-100 py-2 text-label-md fw-bold">
                Buat Akun
              </button>
            </form>
          </div>

        </div>

        <!-- DIVIDER: ATAU -->
        <div class="d-flex align-items-center gap-3 my-3">
          <hr class="flex-grow-1 border-charcoal-soft m-0">
          <span class="font-mono-pt text-label-sm text-gray-pt text-uppercase">Atau</span>
          <hr class="flex-grow-1 border-charcoal-soft m-0">
        </div>

        <!-- GOOGLE OAUTH ALTERNATIVE CTA -->
        <div class="d-flex flex-column gap-2">
          <a id="login-modal-google-cta"
             href="<?= site_url('auth/google?redirect=' . urlencode($redirectPath)) ?>"
             class="btn btn-pt btn-pt-outline w-100 py-2 px-4 d-inline-flex align-items-center justify-content-center gap-3 text-label-md fw-bold text-decoration-none">
            <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" class="flex-shrink-0">
              <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"></path>
              <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"></path>
              <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"></path>
              <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"></path>
            </svg>
            <span>Lanjutkan dengan Google</span>
          </a>

          <div class="text-center pt-1">
            <button type="button" id="btn-cancel-login-modal" data-bs-dismiss="modal" class="btn btn-link font-mono-pt text-label-sm text-uppercase text-gray-pt text-decoration-underline p-1">
              Batal &amp; Kembali ke Katalog
            </button>
          </div>
        </div>

        <!-- Scarcity / Security Badges Footer -->
        <div class="mt-3 pt-3 border-top border-charcoal-soft row g-2 text-center text-mono-sm text-gray-pt">
          <div class="col-6">
            <div class="d-flex align-items-center justify-content-center gap-1 bg-surface py-2 px-2 border border-charcoal-soft">
              <span class="material-symbols-outlined text-body-sm text-charcoal" aria-hidden="true">timer</span>
              <span>Kunci Booking 15 Menit</span>
            </div>
          </div>
          <div class="col-6">
            <div class="d-flex align-items-center justify-content-center gap-1 bg-surface py-2 px-2 border border-charcoal-soft">
              <span class="material-symbols-outlined text-body-sm text-charcoal" aria-hidden="true">verified_user</span>
              <span>Akun Resmi &amp; Aman</span>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>
</div>
