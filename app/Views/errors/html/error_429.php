<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex,nofollow">
  <title>429 Terlalu Banyak Percobaan — PocketThrift</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { background: #F4F4F6; color: #141414; font-family: 'Sora', system-ui, -apple-system, sans-serif; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; }
    .card { background: #FFFFFF; border: 2px solid #141414; max-width: 520px; width: 100%; padding: 48px 36px; text-align: center; }
    .badge { display: inline-block; background: #141414; color: #89CFF0; font-family: 'Space Mono', monospace; font-size: 11px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; padding: 4px 10px; margin-bottom: 16px; }
    h1 { font-size: 26px; font-weight: 800; text-transform: uppercase; letter-spacing: -0.5px; margin-bottom: 12px; }
    p { font-size: 14px; line-height: 1.6; color: #282828; margin-bottom: 28px; }
    a { display: inline-block; padding: 12px 24px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; text-decoration: none; border: 2px solid #141414; background: #141414; color: #FFFFFF; }
    a:hover { background: #89CFF0; color: #141414; }
  </style>
</head>
<body>
  <div class="card">
    <div class="badge">Error 429 · Terlalu Banyak Percobaan</div>
    <h1>Tunggu Sebentar</h1>
    <p><?= esc($message ?? 'Terlalu banyak percobaan. Silakan tunggu 1 menit sebelum mencoba lagi.') ?></p>
    <a href="/">Kembali ke Beranda</a>
  </div>
</body>
</html>
