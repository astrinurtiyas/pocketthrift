<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="<?= esc($metaDescription ?? 'PocketThrift — Koleksi preloved 1-of-1 terkurasi bergaya Korean Acubi, Y2K, dan streetwear pilihan.') ?>">
  <meta name="csrf-token" content="<?= csrf_hash() ?>">
  <meta name="csrf-header" content="<?= csrf_header() ?>">
  <title><?= esc($title ?? 'PocketThrift — Koleksi Preloved 1-of-1 Terkurasi') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Anton&amp;family=Sora:wght@400;500;600;700&amp;family=Space+Mono:ital,wght@0,400;0,700;1,400&amp;display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <link href="<?= base_url('assets/css/pocketthrift.css') ?>" rel="stylesheet">
  <?= $this->renderSection('head') ?>
</head>
<body class="bg-surface text-charcoal min-vh-100 d-flex flex-column overflow-x-hidden">

  <?= $this->include('partials/header') ?>

  <?= $this->include('partials/flash') ?>

  <main class="flex-grow-1">
    <?= $this->renderSection('content') ?>
  </main>

  <?= $this->include('partials/footer') ?>

  <?= $this->include('partials/login_modal') ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
  <script>
    (function () {
      const WISHLIST_KEY = 'pocketthrift_wishlist';
      let toastTimer = null;

      window.getCsrfToken = function () {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') || '' : '';
      };

      window.getCsrfHeaderName = function () {
        const meta = document.querySelector('meta[name="csrf-header"]');
        return meta ? meta.getAttribute('content') || 'X-CSRF-TOKEN' : 'X-CSRF-TOKEN';
      };

      window.syncCsrfToken = function (nextToken) {
        if (!nextToken) return;
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) meta.setAttribute('content', nextToken);
        const tokenInputName = <?= json_encode(csrf_token()) ?>;
        document.querySelectorAll('input[name="' + tokenInputName + '"]').forEach(function (input) {
          input.value = nextToken;
        });
      };

      window.updateHeaderCartBadge = function (count) {
        const badge = document.getElementById('header-cart-badge');
        if (!badge) return;
        const span = badge.querySelector('span');
        if (span) {
          span.textContent = String(count);
        } else {
          badge.textContent = String(count);
        }
        const link = badge.closest('a');
        if (link) {
          link.setAttribute('aria-label', 'Tas Belanja (' + count + ' item)');
        }
      };

      window.pocketCartAdd = async function (itemId) {
        const headers = {
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        };
        headers[window.getCsrfHeaderName()] = window.getCsrfToken();

        const res = await fetch(<?= json_encode(site_url('cart/add')) ?>, {
          method: 'POST',
          headers: headers,
          body: JSON.stringify({ item_id: itemId })
        });
        const data = await res.json();
        if (data.csrf) window.syncCsrfToken(data.csrf);
        if (typeof data.count === 'number') window.updateHeaderCartBadge(data.count);
        return data;
      };

      window.pocketCartRemove = async function (itemId) {
        const headers = {
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        };
        headers[window.getCsrfHeaderName()] = window.getCsrfToken();

        const res = await fetch(<?= json_encode(site_url('cart/remove')) ?>, {
          method: 'POST',
          headers: headers,
          body: JSON.stringify({ item_id: itemId })
        });
        const data = await res.json();
        if (data.csrf) window.syncCsrfToken(data.csrf);
        if (typeof data.count === 'number') window.updateHeaderCartBadge(data.count);
        return data;
      };

      function setAuthModalTab(tabKey) {
        const targetId = tabKey === 'register' ? 'tab-btn-register' : 'tab-btn-login';
        const loginTabBtn = document.getElementById('tab-btn-login');
        const regTabBtn = document.getElementById('tab-btn-register');
        const targetBtn = document.getElementById(targetId);

        if (targetBtn && window.bootstrap && window.bootstrap.Tab) {
          window.bootstrap.Tab.getOrCreateInstance(targetBtn).show();
        }
        [loginTabBtn, regTabBtn].forEach(function (btn) {
          if (!btn) return;
          const isActive = btn.id === targetId;
          btn.classList.toggle('bg-charcoal', isActive);
          btn.classList.toggle('text-white', isActive);
          btn.classList.toggle('border-charcoal', isActive);
          btn.classList.toggle('bg-surface', !isActive);
          btn.classList.toggle('text-charcoal', !isActive);
          btn.classList.toggle('border-charcoal-soft', !isActive);
        });
      }

      window.openLoginModal = function (redirectPath, previewItem, activeTab) {
        const modal = document.getElementById('google-login-modal');
        if (!modal) return;
        const safeRedirect = redirectPath || (window.location.pathname + window.location.search) || '/cart';
        const cta = document.getElementById('login-modal-google-cta');
        if (cta) {
          cta.href = <?= json_encode(site_url('auth/google')) ?> + '?redirect=' + encodeURIComponent(safeRedirect);
        }
        modal.querySelectorAll('input[data-auth-redirect]').forEach(function (inp) {
          inp.value = safeRedirect;
        });

        const previewWrap = document.getElementById('login-modal-item-preview');
        if (previewWrap) {
          if (previewItem) {
            const imgEl = document.getElementById('login-preview-img');
            const metaEl = document.getElementById('login-preview-meta');
            const titleEl = document.getElementById('login-preview-title');
            const descEl = document.getElementById('login-preview-desc');
            const priceEl = document.getElementById('login-preview-price');
            if (imgEl && previewItem.image_url) imgEl.src = previewItem.image_url;
            if (metaEl) metaEl.textContent = 'Ukuran ' + (previewItem.size || '') + ' · ' + (previewItem.garment_type || '');
            if (titleEl) titleEl.textContent = previewItem.name || '';
            if (descEl) descEl.textContent = previewItem.description || '';
            if (priceEl) priceEl.textContent = previewItem.price_formatted || ('Rp ' + Number(previewItem.price || 0).toLocaleString('id-ID'));
            previewWrap.classList.remove('d-none');
          } else {
            previewWrap.classList.add('d-none');
          }
        }
        if (activeTab === 'register' || activeTab === 'login') {
          setAuthModalTab(activeTab);
        }
        if (window.bootstrap && window.bootstrap.Modal) {
          window.bootstrap.Modal.getOrCreateInstance(modal).show();
        }
      };

      window.closeLoginModal = function () {
        const modal = document.getElementById('google-login-modal');
        if (modal && window.bootstrap && window.bootstrap.Modal) {
          window.bootstrap.Modal.getOrCreateInstance(modal).hide();
        }
      };

      window.showPocketToast = function (message) {
        const toast = document.getElementById('global-toast');
        if (!toast) return;
        const body = document.getElementById('global-toast-body') || toast;
        body.textContent = message;
        if (window.bootstrap && window.bootstrap.Toast) {
          window.bootstrap.Toast.getOrCreateInstance(toast, { delay: 2400 }).show();
        }
      };

      function getWishlist() {
        try {
          const parsed = JSON.parse(localStorage.getItem(WISHLIST_KEY) || '[]');
          return Array.isArray(parsed) ? parsed.map(String) : [];
        } catch (e) {
          return [];
        }
      }

      function saveWishlist(list) {
        try {
          localStorage.setItem(WISHLIST_KEY, JSON.stringify(list));
        } catch (e) {
          // Ignore storage quota errors
        }
      }

      window.syncWishlistButtons = function (root) {
        const saved = new Set(getWishlist());
        (root || document).querySelectorAll('[data-wishlist-btn]').forEach(function (btn) {
          const id = String(btn.getAttribute('data-item-id') || '');
          const isSaved = saved.has(id);
          btn.setAttribute('aria-pressed', isSaved ? 'true' : 'false');
          const icon = btn.querySelector('.material-symbols-outlined');
          if (isSaved) {
            btn.classList.add('bg-accent', 'border-charcoal');
            btn.classList.remove('bg-white');
            if (icon) icon.style.fontVariationSettings = "'FILL' 1";
          } else {
            btn.classList.remove('bg-accent', 'border-charcoal');
            btn.classList.add('bg-white');
            if (icon) icon.style.fontVariationSettings = "'FILL' 0";
          }
        });
      };

      document.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-wishlist-btn]');
        if (!btn) return;
        e.preventDefault();
        e.stopPropagation();

        const id = String(btn.getAttribute('data-item-id') || '');
        if (!id) return;

        const list = getWishlist();
        const idx = list.indexOf(id);
        if (idx === -1) {
          list.push(id);
          window.showPocketToast('Disimpan ke wishlist');
        } else {
          list.splice(idx, 1);
          window.showPocketToast('Dihapus dari wishlist');
        }
        saveWishlist(list);
        window.syncWishlistButtons();
      });

      document.addEventListener('keydown', function (e) {
        if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
          const searchEl = document.getElementById('global-search-input');
          if (searchEl) {
            e.preventDefault();
            searchEl.focus();
          }
        }
      });

      document.addEventListener('click', function (e) {
        const toggleBtn = e.target.closest('[data-toggle-password]');
        if (toggleBtn) {
          const targetId = toggleBtn.getAttribute('data-toggle-password');
          const inp = targetId ? document.getElementById(targetId) : null;
          if (inp) {
            const isPwd = inp.type === 'password';
            inp.type = isPwd ? 'text' : 'password';
            const icon = toggleBtn.querySelector('.material-symbols-outlined');
            if (icon) icon.textContent = isPwd ? 'visibility_off' : 'visibility';
          }
          return;
        }
      });

      document.addEventListener('shown.bs.tab', function (e) {
        if (e.target && (e.target.id === 'tab-btn-login' || e.target.id === 'tab-btn-register')) {
          setAuthModalTab(e.target.id === 'tab-btn-register' ? 'register' : 'login');
        }
      });

      document.addEventListener('DOMContentLoaded', function () {
        window.syncWishlistButtons();
        const autoModal = document.getElementById('google-login-modal');
        if (autoModal && autoModal.getAttribute('data-auto-open') === '1' && window.bootstrap && window.bootstrap.Modal) {
          setAuthModalTab(autoModal.getAttribute('data-auth-tab') || 'login');
          window.bootstrap.Modal.getOrCreateInstance(autoModal).show();
        }
      });
    })();
  </script>
  <?= $this->renderSection('scripts') ?>
</body>
</html>
