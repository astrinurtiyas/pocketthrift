<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
$pwErrors = session()->getFlashdata('password_errors');
$pwErrors = is_array($pwErrors) ? $pwErrors : [];
$admin    = $adminSession ?? session()->get('admin') ?? [];
?>

<div class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-2 pb-3 border-bottom border-charcoal-soft">
  <div>
    <span class="text-mono-sm text-uppercase text-gray-pt">Admin Settings</span>
    <h1 class="text-headline-lg text-uppercase text-charcoal mb-0">Akun &amp; Keamanan</h1>
  </div>
  <div class="text-mono-sm text-charcoal">
    Signed in as <strong><?= esc($admin['username'] ?? '-') ?></strong>
  </div>
</div>

<div class="row g-4">
  <div class="col-12 col-lg-5">
    <div class="pt-card bg-white p-4">
      <h2 class="text-headline-sm text-uppercase text-charcoal pb-3 border-bottom border-charcoal-soft mb-3">
        Profil Admin
      </h2>
      <dl class="row mb-0 text-body-sm g-2">
        <dt class="col-4 text-mono-sm text-uppercase text-gray-pt">Username</dt>
        <dd class="col-8 font-mono-pt fw-bold text-charcoal mb-0"><?= esc($admin['username'] ?? '-') ?></dd>

        <dt class="col-4 text-mono-sm text-uppercase text-gray-pt">Nama</dt>
        <dd class="col-8 text-charcoal fw-semibold mb-0"><?= esc($admin['name'] ?? '-') ?></dd>

        <dt class="col-4 text-mono-sm text-uppercase text-gray-pt">Sesi Masuk</dt>
        <dd class="col-8 font-mono-pt text-charcoal mb-0">
          <?= ! empty($admin['logged_in_at']) ? esc(date('d M Y, H:i', (int) $admin['logged_in_at']) . ' WIB') : '-' ?>
        </dd>
      </dl>
    </div>
  </div>

  <div class="col-12 col-lg-7">
    <div class="pt-card bg-white p-4">
      <h2 class="text-headline-sm text-uppercase text-charcoal pb-3 border-bottom border-charcoal-soft mb-3">
        Ganti Password
      </h2>

      <form action="<?= site_url('admin/account/password') ?>" method="POST" class="d-flex flex-column gap-3" novalidate>
        <?= csrf_field() ?>

        <div>
          <label for="current-password" class="form-label text-mono-sm text-uppercase text-charcoal fw-bold mb-1">
            Password Saat Ini
          </label>
          <input type="password"
                 id="current-password"
                 name="current_password"
                 class="form-control bg-surface text-body-sm <?= isset($pwErrors['current_password']) ? 'is-invalid' : '' ?>"
                 autocomplete="current-password"
                 maxlength="72"
                 required>
          <?php if (isset($pwErrors['current_password'])): ?>
            <div class="invalid-feedback text-mono-sm d-block"><?= esc($pwErrors['current_password']) ?></div>
          <?php endif; ?>
        </div>

        <div>
          <label for="new-password" class="form-label text-mono-sm text-uppercase text-charcoal fw-bold mb-1">
            Password Baru (12–72 karakter)
          </label>
          <input type="password"
                 id="new-password"
                 name="new_password"
                 class="form-control bg-surface text-body-sm <?= isset($pwErrors['new_password']) ? 'is-invalid' : '' ?>"
                 autocomplete="new-password"
                 minlength="12"
                 maxlength="72"
                 required>
          <?php if (isset($pwErrors['new_password'])): ?>
            <div class="invalid-feedback text-mono-sm d-block"><?= esc($pwErrors['new_password']) ?></div>
          <?php endif; ?>
        </div>

        <div>
          <label for="new-password-confirm" class="form-label text-mono-sm text-uppercase text-charcoal fw-bold mb-1">
            Konfirmasi Password Baru
          </label>
          <input type="password"
                 id="new-password-confirm"
                 name="new_password_confirm"
                 class="form-control bg-surface text-body-sm <?= isset($pwErrors['new_password_confirm']) ? 'is-invalid' : '' ?>"
                 autocomplete="new-password"
                 minlength="12"
                 maxlength="72"
                 required>
          <?php if (isset($pwErrors['new_password_confirm'])): ?>
            <div class="invalid-feedback text-mono-sm d-block"><?= esc($pwErrors['new_password_confirm']) ?></div>
          <?php endif; ?>
        </div>

        <div class="pt-1">
          <button type="submit" class="btn btn-pt btn-pt-primary px-4 py-2 text-label-md fw-bold">
            Simpan Password Baru
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
