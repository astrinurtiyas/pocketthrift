<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<section class="bg-pure-white border-2 border-charcoal p-6">
  <div class="border-b border-charcoal/20 pb-4 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
      <div class="flex items-center gap-3">
        <span class="w-3 h-3 bg-charcoal"></span>
        <h1 class="font-headline font-bold text-headline-sm uppercase text-charcoal">
          Categories Management
        </h1>
      </div>
      <p class="font-body text-body-sm text-charcoal/70 mt-1">
        Add, rename, or remove categories. Slugs are auto-generated and kept unique. Categories with assigned items cannot be deleted.
      </p>
    </div>
  </div>

  <!-- ADD CATEGORY FORM -->
  <form action="<?= site_url('admin/categories') ?>" method="POST" class="mb-8 flex flex-col sm:flex-row gap-3 items-stretch sm:items-end bg-light-surface border border-charcoal/20 p-4">
    <?= csrf_field() ?>
    <div class="flex-1">
      <label for="new-category-name" class="block font-mono text-mono-sm uppercase text-charcoal/80 mb-1">
        New Category Name <span class="text-charcoal">*</span>
      </label>
      <input type="text" id="new-category-name" name="name" maxlength="80" placeholder="e.g. Footwear & Archive" required class="w-full bg-pure-white text-charcoal text-body-sm px-3.5 py-2.5 border border-charcoal/30 focus:border-charcoal outline-none rounded-none">
    </div>
    <button type="submit" class="bg-charcoal text-pure-white hover:bg-accent hover:text-charcoal font-headline font-bold text-label-sm uppercase px-6 py-2.5 border-2 border-charcoal transition-colors">
      Add Category
    </button>
  </form>

  <!-- CATEGORIES TABLE -->
  <div class="overflow-x-auto">
    <table class="w-full text-left border-collapse">
      <thead>
        <tr class="bg-light-surface border-b border-charcoal/20 font-mono text-mono-sm uppercase text-charcoal/80">
          <th class="py-3 px-4">ID</th>
          <th class="py-3 px-4">Category Name (Rename)</th>
          <th class="py-3 px-4">Slug</th>
          <th class="py-3 px-4">Items Used</th>
          <th class="py-3 px-4 text-right">Actions</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-charcoal/10 font-body text-body-sm">
        <?php foreach ($categories as $cat): ?>
          <tr class="hover:bg-light-surface/60 transition-colors">
            <td class="py-3 px-4 font-mono text-mono-sm font-bold text-charcoal">#<?= esc((string) $cat['id']) ?></td>
            <td class="py-3 px-4">
              <form action="<?= site_url('admin/categories/' . (int) $cat['id'] . '/update') ?>" method="POST" class="flex items-center gap-2">
                <?= csrf_field() ?>
                <input type="text" name="name" value="<?= esc($cat['name']) ?>" maxlength="80" required class="bg-light-surface text-charcoal text-body-sm px-3 py-1.5 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white outline-none rounded-none w-56">
                <button type="submit" class="bg-pure-white hover:bg-accent text-charcoal border border-charcoal px-3 py-1.5 font-headline font-bold text-label-sm uppercase transition-colors">
                  Rename
                </button>
              </form>
            </td>
            <td class="py-3 px-4 font-mono text-mono-sm text-charcoal/70"><?= esc($cat['slug']) ?></td>
            <td class="py-3 px-4 font-mono text-mono-sm font-bold text-charcoal"><?= esc((string) $cat['total_items']) ?> item(s)</td>
            <td class="py-3 px-4 text-right">
              <form action="<?= site_url('admin/categories/' . (int) $cat['id'] . '/delete') ?>" method="POST" class="inline" onsubmit="return confirm('Delete category <?= esc($cat['name']) ?>?');">
                <?= csrf_field() ?>
                <button type="submit" class="px-3 py-1.5 border border-charcoal/30 bg-pure-white text-charcoal hover:bg-charcoal hover:text-pure-white font-mono text-label-sm uppercase transition-colors">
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
