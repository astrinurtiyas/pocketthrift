<div class="bg-white border border-2 border-charcoal p-4 p-md-5 text-center mx-auto" style="max-width: 720px;">
  <div class="bg-charcoal text-accent mx-auto d-flex align-items-center justify-content-center border border-2 border-charcoal mb-3" style="width: 64px; height: 64px;">
    <span class="material-symbols-outlined text-headline-lg">timer_off</span>
  </div>

  <div class="d-inline-block bg-charcoal text-white text-mono-sm px-2 py-1 text-uppercase mb-2">
    Waktu Kunci Habis (00:00)
  </div>

  <h1 class="text-headline-lg text-uppercase text-charcoal mb-2">
    Waktu Kunci 15 Menit Sudah Habis
  </h1>

  <p class="text-body-md text-gray-pt mx-auto mb-4" style="max-width: 540px;">
    Karena setiap koleksi PocketThrift <strong class="text-charcoal">hanya memiliki 1 stok</strong> (aturan Find It. Love It. Own It.), kunci pada item pilihanmu telah dilepas kembali ke katalog agar bisa dibeli pembeli lain.
  </p>

  <?php if (! empty($orderItems)): ?>
    <div class="mt-4 border border-charcoal-soft text-start bg-surface list-group list-group-flush">
      <?php foreach ($orderItems as $oItem): ?>
        <div class="list-group-item bg-surface p-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
          <div class="d-flex align-items-center gap-3">
            <img src="<?= esc(item_image_url($oItem['image_front'] ?? null)) ?>" alt="<?= esc($oItem['item_name']) ?>" class="object-fit-cover border border-charcoal-soft opacity-75" style="width: 56px; height: 64px;">
            <div>
              <div class="text-body-md fw-bold text-uppercase text-charcoal"><?= esc($oItem['item_name']) ?></div>
              <div class="text-mono-sm text-gray-pt">Ukuran <?= esc($oItem['size'] ?? '-') ?> · <?= esc(rupiah((int) $oItem['price'])) ?></div>
            </div>
          </div>
          <span class="text-mono-sm text-charcoal fw-bold bg-white px-2 py-1 border border-charcoal">
            Kembali ke Katalog
          </span>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="mt-4">
    <a href="<?= site_url('catalog?available=1') ?>" class="btn btn-pt btn-pt-primary px-4 py-3 text-label-md text-decoration-none">
      Kembali ke Katalog
    </a>
  </div>
</div>
