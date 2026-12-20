<?php
$error   = $errorMessage ?? session()->getFlashdata('admin_login_error');
$info    = session()->getFlashdata('admin_login_info');
$oldUser = $oldUsername ?? (string) session()->getFlashdata('admin_login_username');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex,nofollow">
  <meta name="csrf-token" content="<?= csrf_hash() ?>">
  <meta name="csrf-header" content="<?= csrf_header() ?>">
  <title><?= esc($title ?? 'Admin Login — PocketThrift') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Anton&amp;family=Sora:wght@400;500;600;700&amp;family=Space+Mono:ital,wght@0,400;0,700;1,400&amp;display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <link href="<?= base_url('assets/css/pocketthrift.css') ?>" rel="stylesheet">
</head>
<body class="bg-surface text-charcoal min-vh-100 d-flex align-items-center justify-content-center p-3">

  <main class="w-100" style="max-width: 420px;">
    <div class="bg-white border border-2 border-charcoal overflow-hidden">
      <div class="bg-accent w-100" style="height: 6px;"></div>

      <div class="p-4 p-sm-5">
        <div class="text-center mb-4">
          <div class="d-inline-flex align-items-center justify-content-center mb-2">
            <span class="font-display fw-bold fs-2 lh-1 text-charcoal text-uppercase">POCKET</span>
            <span class="font-display fw-bold fs-2 lh-1 bg-accent text-charcoal px-1 ms-1 text-uppercase">THRIFT</span>
          </div>
          <div class="text-mono-sm text-uppercase text-gray-pt fw-bold">
            Admin Dashboard
          </div>
        </div>

        <?php if (! empty($error)): ?>
          <div class="alert rounded-0 bg-surface border border-2 border-charcoal text-mono-sm text-charcoal py-2 px-3 mb-3 d-flex align-items-start gap-2" role="alert">
            <span class="material-symbols-outlined text-body-md flex-shrink-0" aria-hidden="true">error</span>
            <span><?= esc($error) ?></span>
          </div>
        <?php endif; ?>

        <?php if (! empty($info)): ?>
          <div class="alert rounded-0 bg-surface border border-charcoal-soft text-mono-sm text-charcoal py-2 px-3 mb-3 d-flex align-items-start gap-2" role="status">
            <span class="material-symbols-outlined text-body-md flex-shrink-0" aria-hidden="true">info</span>
            <span><?= esc($info) ?></span>
          </div>
        <?php endif; ?>

        <form action="<?= site_url('admin/login') ?>" method="POST" class="d-flex flex-column gap-3" novalidate>
          <?= csrf_field() ?>

          <div>
            <label for="admin-username" class="form-label text-mono-sm text-uppercase text-charcoal fw-bold mb-1">
              Username
            </label>
            <input type="text"
                   id="admin-username"
                   name="username"
                   value="<?= esc($oldUser) ?>"
                   class="form-control bg-surface text-body-sm font-mono-pt"
                   placeholder="username"
                   autocomplete="username"
                   autocapitalize="none"
                   spellcheck="false"
                   required
                   autofocus>
          </div>

          <div>
            <label for="admin-password" class="form-label text-mono-sm text-uppercase text-charcoal fw-bold mb-1">
              Password
            </label>
            <div class="input-group">
              <input type="password"
                     id="admin-password"
                     name="password"
                     class="form-control bg-surface text-body-sm"
                     placeholder="Masukkan password"
                     autocomplete="current-password"
                     maxlength="72"
                     required>
              <button type="button"
                      id="toggle-admin-password"
                      class="btn btn-pt btn-pt-outline border-charcoal-soft px-2"
                      aria-label="Tampilkan atau sembunyikan password"
                      aria-pressed="false">
                <span class="material-symbols-outlined text-body-md" aria-hidden="true">visibility</span>
              </button>
            </div>
          </div>

          <button type="submit" class="btn btn-pt btn-pt-primary w-100 py-2 text-label-md fw-bold mt-2">
            Masuk ke Dashboard
          </button>
        </form>
      </div>
    </div>
  </main>

  <script>
    (function () {
      const toggleBtn = document.getElementById('toggle-admin-password');
      const pwdInput = document.getElementById('admin-password');
      if (!toggleBtn || !pwdInput) return;

      toggleBtn.addEventListener('click', function () {
        const isPwd = pwdInput.type === 'password';
        pwdInput.type = isPwd ? 'text' : 'password';
        toggleBtn.setAttribute('aria-pressed', isPwd ? 'true' : 'false');
        const icon = toggleBtn.querySelector('.material-symbols-outlined');
        if (icon) icon.textContent = isPwd ? 'visibility_off' : 'visibility';
      });
    })();
  </script>
</body>
</html>
