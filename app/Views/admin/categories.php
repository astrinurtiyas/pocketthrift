<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<section class="bg-white border border-2 border-charcoal p-4">
  <div class="border-bottom border-charcoal-soft pb-3 mb-4">
    <div class="d-flex align-items-center gap-2">
      <span class="d-inline-block bg-charcoal" style="width: 12px; height: 12px;"></span>
      <h1 class="text-headline-sm text-uppercase text-charcoal mb-0">
        Categories Management
      </h1>
    </div>
    <p class="text-body-sm text-gray-pt mt-1 mb-0">
      Add, rename, or remove categories. Slugs are auto-generated and kept unique. Categories with assigned items cannot be deleted.
    </p>
  </div>

  <!-- ADD CATEGORY FORM -->
  <form action="<?= site_url('admin/categories') ?>" method="POST" class="mb-4 row g-3 align-items-end bg-surface border border-charcoal-soft p-3 mx-0">
    <?= csrf_field() ?>
    <div class="col-12 col-sm">
      <label for="new-category-name" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
        New Category Name <span class="text-charcoal">*</span>
      </label>
      <input type="text" id="new-category-name" name="name" maxlength="80" placeholder="e.g. Footwear & Archive" required class="form-control bg-white text-body-sm">
    </div>
    <div class="col-12 col-sm-auto">
      <button type="submit" class="btn btn-pt btn-pt-primary w-100 px-4 py-2 text-label-sm">
        Add Category
      </button>
    </div>
  </form>

  <!-- CATEGORIES TABLE -->
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 text-body-sm">
      <thead class="bg-surface text-mono-sm text-uppercase text-charcoal">
        <tr>
          <th class="py-3 px-3">ID</th>
          <th class="py-3 px-3">Category Name (Rename)</th>
          <th class="py-3 px-3">Slug</th>
          <th class="py-3 px-3">Items Used</th>
          <th class="py-3 px-3 text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($categories as $cat): ?>
          <?php
          $totItems   = (int) ($cat['total_items'] ?? 0);
          $availItems = (int) ($cat['available_count'] ?? 0);
          $bookItems  = (int) ($cat['booked_count'] ?? 0);
          $soldItems  = (int) ($cat['sold_count'] ?? 0);
          ?>
          <tr>
            <td class="py-3 px-3 font-mono-pt text-mono-sm fw-bold text-charcoal">#<?= esc((string) $cat['id']) ?></td>
            <td class="py-3 px-3">
              <form action="<?= site_url('admin/categories/' . (int) $cat['id'] . '/update') ?>" method="POST" class="d-flex align-items-center gap-2">
                <?= csrf_field() ?>
                <input type="text" name="name" value="<?= esc($cat['name']) ?>" maxlength="80" required class="form-control form-control-sm bg-surface text-body-sm" style="max-width: 240px;">
                <button type="submit" class="btn btn-pt btn-pt-outline btn-sm py-1 px-3 text-label-sm text-nowrap">
                  Rename
                </button>
              </form>
            </td>
            <td class="py-3 px-3 text-mono-sm text-gray-pt"><?= esc($cat['slug']) ?></td>
            <td class="py-3 px-3">
              <a href="<?= site_url('admin/products?category=' . urlencode((string) $cat['slug'])) ?>" class="text-mono-sm fw-bold text-charcoal text-decoration-underline">
                <?= esc((string) $totItems) ?> item(s)
              </a>
              <?php if ($totItems > 0): ?>
                <div class="text-mono-sm text-gray-pt"><?= esc((string) $availItems) ?> avail · <?= esc((string) $bookItems) ?> book · <?= esc((string) $soldItems) ?> sold</div>
              <?php endif; ?>
            </td>
            <td class="py-3 px-3 text-end">
              <form action="<?= site_url('admin/categories/' . (int) $cat['id'] . '/delete') ?>" method="POST" class="d-inline" data-category-name="<?= esc($cat['name']) ?>" onsubmit="return confirm('Delete category ' + this.getAttribute('data-category-name') + '?');">
                <?= csrf_field() ?>
                <button type="submit"
                        class="btn btn-pt btn-pt-outline btn-sm py-1 px-3 font-mono-pt text-label-sm <?= $totItems > 0 ? 'opacity-50' : '' ?>"
                        <?= $totItems > 0 ? 'disabled title="Tidak dapat dihapus selama masih ada barang"' : '' ?>>
                  Delete
                </button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?= $this->endSection() ?>
