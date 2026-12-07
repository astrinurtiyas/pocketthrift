<div class="space-y-8">
  <div class="bg-pure-white border-2 border-charcoal p-8 md:p-12 text-center max-w-3xl mx-auto">
    <div class="w-16 h-16 bg-charcoal text-accent mx-auto flex items-center justify-center border-2 border-charcoal mb-4">
      <span class="material-symbols-outlined text-headline-lg">timer_off</span>
    </div>

    <div class="inline-block bg-charcoal text-pure-white font-mono text-mono-sm px-2.5 py-0.5 uppercase tracking-wider mb-2">
      Lock Window Expired (00:00)
    </div>

    <h1 class="font-headline font-extrabold text-headline-md md:text-headline-lg uppercase text-charcoal">
      Your 15-Minute Reserve Lock Has Expired
    </h1>

    <p class="font-body text-body-md text-charcoal/80 max-w-xl mx-auto mt-3">
      Because every PocketThrift item has <strong>only 1 unit in stock</strong> (First Pay First Get policy), the lock on your selected pieces was released back to the live catalog for other shoppers.
    </p>

    <?php if (! empty($orderItems)): ?>
      <div class="mt-8 border border-charcoal/20 text-left bg-light-surface divide-y divide-charcoal/10">
        <?php foreach ($orderItems as $oItem): ?>
          <div class="p-4 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
              <img src="<?= esc(item_image_url($oItem['image_front'] ?? null)) ?>" alt="<?= esc($oItem['item_name']) ?>" class="w-14 h-16 object-cover border border-charcoal/20 opacity-60">
              <div>
                <div class="font-headline font-bold text-body-md uppercase text-charcoal"><?= esc($oItem['item_name']) ?></div>
                <div class="font-mono text-mono-sm text-charcoal/70">Size <?= esc($oItem['size'] ?? '-') ?> · <?= esc(rupiah((int) $oItem['price'])) ?></div>
              </div>
            </div>
            <span class="font-mono text-mono-sm text-charcoal font-bold bg-pure-white px-2.5 py-1 border border-charcoal">
              Returned to Catalog
            </span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-4">
      <a href="<?= site_url('catalog?available=1') ?>" class="w-full sm:w-auto bg-charcoal text-pure-white hover:bg-accent hover:text-charcoal font-headline font-bold text-label-md uppercase px-8 py-3.5 border-2 border-charcoal transition-all text-center">
        Return to All Catalog
      </a>
    </div>
  </div>
</div>
