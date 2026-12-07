<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="py-12 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto">
  <div class="border-b border-charcoal/20 pb-4 mb-8 flex items-center justify-between">
    <div>
      <span class="inline-block bg-charcoal text-accent px-2 py-0.5 font-mono text-label-sm uppercase tracking-widest font-bold">
        Phase 1 Verification
      </span>
      <h1 class="font-headline font-extrabold text-headline-lg uppercase text-charcoal tracking-wide mt-1">
        Shared Layout &amp; Product Card Preview
      </h1>
    </div>
    <span class="font-mono text-mono-sm text-charcoal/70 uppercase">1 Item = 1 Stock</span>
  </div>

  <?php if (! empty($item)): ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
      <?= view('partials/product_card', ['item' => $item]) ?>
    </div>
  <?php else: ?>
    <div class="bg-pure-white border border-charcoal/20 p-8 font-mono text-mono-sm text-charcoal">
      No items found in database. Run <code class="bg-light-surface px-1.5 py-0.5">php spark migrate:refresh --seed</code>.
    </div>
  <?php endif; ?>
</section>
<?= $this->endSection() ?>
