<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex">
  <title>404 Tidak Ditemukan — PocketThrift</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { background: #F4F4F6; color: #141414; font-family: 'Sora', system-ui, -apple-system, sans-serif; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; }
    .card { background: #FFFFFF; border: 2px solid #141414; max-width: 560px; width: 100%; padding: 48px 36px; text-align: center; }
    .badge { display: inline-block; background: #141414; color: #89CFF0; font-family: 'Space Mono', monospace; font-size: 11px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; padding: 4px 10px; margin-bottom: 16px; }
    h1 { font-family: 'Space Grotesk', sans-serif; font-size: 32px; font-weight: 800; text-transform: uppercase; letter-spacing: -0.5px; margin-bottom: 12px; }
    p { font-size: 14px; line-height: 1.6; color: #282828; margin-bottom: 28px; }
    .actions { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; }
    a { display: inline-block; padding: 12px 24px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; text-decoration: none; border: 2px solid #141414; }
    .primary { background: #141414; color: #FFFFFF; }
    .primary:hover { background: #89CFF0; color: #141414; }
    .secondary { background: #FFFFFF; color: #141414; }
    .secondary:hover { background: #F4F4F6; }
  </style>
</head>
<body>
  <div class="card">
    <div class="badge">Error 404 · Halaman Tidak Ditemukan</div>
    <h1>Halaman Tidak Ditemukan</h1>
    <p>
      <?php if (ENVIRONMENT !== 'production' && ! empty($message)): ?>
        <?= nl2br(esc($message)) ?>
      <?php else: ?>
        Koleksi 1-of-1 atau halaman yang kamu cari tidak ditemukan. Yuk lihat koleksi terbaru di katalog kami.
      <?php endif; ?>
    </p>
    <div class="actions">
      <a href="/catalog" class="primary">Jelajahi Semua Katalog</a>
      <a href="/" class="secondary">Kembali ke Beranda</a>
    </div>
  </div>
</body>
</html>
