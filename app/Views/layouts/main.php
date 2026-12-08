<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="<?= esc($metaDescription ?? 'PocketThrift — Koleksi preloved 1-of-1 terkurasi bergaya Korean Acubi, Y2K, dan streetwear pilihan.') ?>">
  <meta name="csrf-token" content="<?= csrf_hash() ?>">
  <meta name="csrf-header" content="<?= csrf_header() ?>">
  <title><?= esc($title ?? 'PocketThrift — Koleksi Preloved 1-of-1 Terkurasi') ?></title>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <script id="tailwind-config">/** @type {import('tailwindcss').Config} */
globalThis.tailwind = globalThis.tailwind || {};
globalThis.tailwind.config = {
  darkMode: 'class',
  theme: {
    extend: {
      colors: {
        'accent': '#89CFF0',
        'on-accent': '#141414',
        'charcoal': '#141414',
        'light-gray': '#F4F4F6',
        'medium-gray': '#8E8E93',
        'pure-white': '#FFFFFF',
        'light-primary': '#141414',
        'light-on-primary': '#FFFFFF',
        'light-secondary': '#8E8E93',
        'light-on-secondary': '#282828',
        'light-surface': '#F4F4F6',
        'light-on-surface': '#141414',
        'light-surface-variant': '#FFFFFF',
        'light-on-surface-variant': '#141414',
        'light-outline': '#8E8E93',
      },
      borderRadius: {
        'none': '0px',
        'xs': '2px',
        'sm': '4px',
        'DEFAULT': '6px',
        'md': '8px',
        'lg': '12px',
        'full': '9999px',
      },
      spacing: {
        'gutter-xs': '4px',
        'gutter-sm': '8px',
        'gutter-md': '16px',
        'gutter-lg': '24px',
        'gutter-xl': '32px',
        'section-sm': '40px',
        'section-md': '64px',
        'section-lg': '96px',
        'page-margin': '24px',
      },
      fontFamily: {
        'display': ['"Anton"', 'sans-serif'],
        'headline': ['"Sora"', 'sans-serif'],
        'body': ['"Sora"', 'sans-serif'],
        'label': ['"Sora"', 'sans-serif'],
        'mono': ['"Space Mono"', 'monospace'],
      },
      fontSize: {
        'display-lg': ['48px', { lineHeight: '52px', letterSpacing: '-0.5px', fontWeight: '800' }],
        'display-lg-mobile': ['32px', { lineHeight: '38px', letterSpacing: '-0.25px', fontWeight: '800' }],
        'display-md': ['36px', { lineHeight: '42px', letterSpacing: '-0.25px', fontWeight: '700' }],
        'display-md-mobile': ['26px', { lineHeight: '32px', letterSpacing: '0px', fontWeight: '700' }],
        'headline-lg': ['28px', { lineHeight: '34px', letterSpacing: '0.5px', fontWeight: '700' }],
        'headline-md': ['22px', { lineHeight: '28px', letterSpacing: '0.5px', fontWeight: '600' }],
        'headline-sm': ['18px', { lineHeight: '24px', letterSpacing: '0.25px', fontWeight: '600' }],
        'body-lg': ['16px', { lineHeight: '24px', letterSpacing: '0px', fontWeight: '400' }],
        'body-md': ['14px', { lineHeight: '20px', letterSpacing: '0px', fontWeight: '400' }],
        'body-sm': ['12px', { lineHeight: '16px', letterSpacing: '0px', fontWeight: '400' }],
        'label-lg': ['14px', { lineHeight: '18px', letterSpacing: '0.5px', fontWeight: '600' }],
        'label-md': ['12px', { lineHeight: '16px', letterSpacing: '0.5px', fontWeight: '600' }],
        'label-sm': ['10px', { lineHeight: '14px', letterSpacing: '1px', fontWeight: '600' }],
        'mono-md': ['14px', { lineHeight: '20px', letterSpacing: '-0.25px', fontWeight: '400' }],
        'mono-sm': ['11px', { lineHeight: '14px', letterSpacing: '0px', fontWeight: '400' }],
      },
      transitionDuration: {
        'hover-fade': '200ms',
        'panel-slide': '250ms',
      },
      transitionDelay: {
        'hover-fade': '0ms',
        'panel-slide': '0ms',
      },
      transitionTimingFunction: {
        'hover-fade': 'cubic-bezier(0.16, 1, 0.3, 1)',
        'panel-slide': 'cubic-bezier(0.16, 1, 0.3, 1)',
      },
    },
  },
};
if (typeof module !== 'undefined') module.exports = globalThis.tailwind.config;
</script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Anton&amp;family=Sora:wght@400;500;600;700&amp;family=Space+Mono:ital,wght@0,400;0,700;1,400&amp;display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
  <style>
    .material-symbols-outlined, .material-symbols-rounded, .material-symbols-sharp, .material-icons {
      display: inline-block; width: 1em; height: 1em; line-height: 1 !important;
      box-sizing: content-box; overflow: hidden; white-space: nowrap; direction: ltr; vertical-align: middle;
    }
    .photo-swap-card:hover .photo-back {
      opacity: 1;
    }
    .photo-swap-card:hover .photo-front {
      opacity: 0;
    }
    .custom-scrollbar::-webkit-scrollbar {
      height: 4px;
      width: 4px;
    }
    .custom-scrollbar::-webkit-scrollbar-track {
      background: #F4F4F6;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb {
      background: #8E8E93;
    }
    .filter-dropdown {
      position: relative;
    }
    .filter-menu {
      display: none;
      position: absolute;
      top: 100%;
      left: 0;
      z-index: 40;
      margin-top: 4px;
    }
    .filter-dropdown.active .filter-menu {
      display: block;
    }
  </style>
  <?= $this->renderSection('head') ?>
</head>
<body class="bg-light-surface text-charcoal font-body min-h-screen flex flex-col antialiased selection:bg-accent selection:text-charcoal overflow-x-hidden">

  <?= $this->include('partials/header') ?>

  <?= $this->include('partials/flash') ?>

  <main class="flex-1">
    <?= $this->renderSection('content') ?>
  </main>

  <?= $this->include('partials/footer') ?>

  <?= $this->include('partials/login_modal') ?>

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

      window.openLoginModal = function (redirectPath, previewItem) {
        const modal = document.getElementById('google-login-modal');
        if (!modal) return;
        const cta = document.getElementById('login-modal-google-cta');
        if (cta) {
          cta.href = <?= json_encode(site_url('auth/google')) ?> + '?redirect=' + encodeURIComponent(redirectPath || '/cart');
        }
        const previewWrap = document.getElementById('login-modal-item-preview');
        if (previewWrap && previewItem) {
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
          previewWrap.classList.remove('hidden');
        }
        modal.classList.remove('hidden');
      };

      window.closeLoginModal = function () {
        const modal = document.getElementById('google-login-modal');
        if (modal) modal.classList.add('hidden');
      };

      ['btn-close-login-modal', 'btn-cancel-login-modal'].forEach(function (id) {
        const btn = document.getElementById(id);
        if (btn) btn.addEventListener('click', window.closeLoginModal);
      });

      const loginModalEl = document.getElementById('google-login-modal');
      if (loginModalEl) {
        loginModalEl.addEventListener('click', function (e) {
          if (e.target === loginModalEl) window.closeLoginModal();
        });
      }

      window.showPocketToast = function (message) {
        const toast = document.getElementById('global-toast');
        if (!toast) return;
        toast.textContent = message;
        toast.classList.remove('opacity-0', 'translate-y-20');
        if (toastTimer) clearTimeout(toastTimer);
        toastTimer = setTimeout(function () {
          toast.classList.add('opacity-0', 'translate-y-20');
        }, 2400);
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
            btn.classList.remove('bg-pure-white/90', 'bg-pure-white');
            if (icon) icon.style.fontVariationSettings = "'FILL' 1";
          } else {
            btn.classList.remove('bg-accent', 'border-charcoal');
            btn.classList.add('bg-pure-white/90');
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

      document.addEventListener('DOMContentLoaded', function () {
        window.syncWishlistButtons();
      });
    })();
  </script>
  <?= $this->renderSection('scripts') ?>
</body>
</html>
