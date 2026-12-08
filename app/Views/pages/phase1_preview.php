<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="pt-section">
  <div class="container-xl px-3 px-sm-4">
    <div class="border-bottom border-charcoal-soft pb-3 mb-4 d-flex align-items-center justify-content-between">
      <div>
        <span class="d-inline-block bg-charcoal text-accent px-2 py-1 font-mono-pt text-label-sm text-uppercase fw-bold">
          Phase 1 Verification
        </span>
        <h1 class="text-headline-lg text-uppercase text-charcoal mt-2 mb-0">
          Shared Layout &amp; Product Card Preview
        </h1>
      </div>
      <span class="text-mono-sm text-gray-pt text-uppercase">1 Item = 1 Stock</span>
    </div>

    <?php if (! empty($item)): ?>
      <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-4">
        <div class="col">
          <?= view('partials/product_card', ['item' => $item]) ?>
        </div>
      </div>
    <?php else: ?>
      <div class="bg-white border border-charcoal-soft p-4 text-mono-sm text-charcoal">
        No items found in database. Run <code class="bg-surface px-2 py-1">php spark migrate:refresh --seed</code>.
      </div>
    <?php endif; ?>
  </div>
</section>
<?= $this->endSection() ?>
