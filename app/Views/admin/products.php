<?php
use App\Models\ItemModel;
?>
<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<section class="bg-pure-white border-2 border-charcoal">

  <!-- TABLE HEADER CONTROLS -->
  <div class="p-6 border-b border-charcoal/20 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
    <div>
      <div class="flex items-center gap-3">
        <span class="w-3 h-3 bg-charcoal"></span>
        <h1 class="font-headline font-bold text-headline-sm uppercase text-charcoal">
          1-of-1 Vault Inventory Management
        </h1>
      </div>
      <p class="font-body text-body-sm text-charcoal/70 mt-1">
        Every row is strictly 1 unit in stock. Booked &amp; Adopted statuses are managed automatically by checkout and order verification.
      </p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
      <form action="<?= site_url('admin/products') ?>" method="GET" class="flex flex-wrap items-center gap-2">
        <div class="relative">
          <span class="material-symbols-outlined absolute left-2.5 top-2 text-charcoal/60 text-body-md pointer-events-none">search</span>
          <input type="search" name="q" value="<?= esc($filters['q']) ?>" placeholder="Search SKU or name..." class="bg-light-surface text-charcoal text-body-sm pl-8 pr-3 py-1.5 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white outline-none rounded-none w-48">
        </div>

        <select name="status" class="bg-light-surface text-charcoal text-body-sm px-3 py-1.5 border border-charcoal/30 focus:border-charcoal outline-none rounded-none font-mono">
          <option value="all" <?= $filters['status'] === 'all' ? 'selected' : '' ?>>All Status</option>
          <option value="available" <?= $filters['status'] === 'available' ? 'selected' : '' ?>>Available</option>
          <option value="booked" <?= $filters['status'] === 'booked' ? 'selected' : '' ?>>Booked</option>
          <option value="sold" <?= $filters['status'] === 'sold' ? 'selected' : '' ?>>Adopted / Sold</option>
        </select>

        <select name="category" class="bg-light-surface text-charcoal text-body-sm px-3 py-1.5 border border-charcoal/30 focus:border-charcoal outline-none rounded-none font-mono">
          <option value="all">All Categories</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= esc((string) $cat['id']) ?>" <?= (string) $filters['category'] === (string) $cat['id'] ? 'selected' : '' ?>>
              <?= esc($cat['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>

        <button type="submit" class="bg-light-surface hover:bg-charcoal text-charcoal hover:text-pure-white border border-charcoal/40 px-3 py-1.5 font-mono text-label-sm uppercase transition-colors">
          Filter
        </button>
      </form>

      <button type="button" id="btn-open-create-product" class="bg-charcoal text-pure-white hover:bg-accent hover:text-charcoal font-headline font-bold text-label-sm uppercase px-4 py-2 border border-charcoal transition-colors flex items-center gap-1.5 whitespace-nowrap">
        <span class="material-symbols-outlined text-body-md">add</span>
        <span>New Piece</span>
      </button>
    </div>
  </div>

  <!-- PRODUCTS TABLE -->
  <div class="overflow-x-auto">
    <table class="w-full text-left border-collapse">
      <thead>
        <tr class="bg-light-surface border-b border-charcoal/20 font-mono text-mono-sm uppercase text-charcoal/80">
          <th class="py-3 px-4">Item &amp; Photos (Front/Hover)</th>
          <th class="py-3 px-4">SKU / Code</th>
          <th class="py-3 px-4">Category &amp; Style</th>
          <th class="py-3 px-4">Measurements &amp; Condition</th>
          <th class="py-3 px-4">Price (IDR)</th>
          <th class="py-3 px-4">Stock Status</th>
          <th class="py-3 px-4 text-right">Actions</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-charcoal/10 font-body text-body-sm">
        <?php if (empty($items)): ?>
          <tr>
            <td colspan="7" class="py-10 px-4 text-center font-mono text-mono-sm text-charcoal/70">
              No 1-of-1 products matched your filters.
            </td>
          </tr>
        <?php endif; ?>

        <?php foreach ($items as $item): ?>
          <?php
          $frontUrl = item_image_url($item['image_front'] ?? null);
          $hoverUrl = item_image_url(! empty($item['image_hover']) ? $item['image_hover'] : ($item['image_front'] ?? null));
          $status   = $item['status'];
          ?>
          <tr class="hover:bg-light-surface/60 transition-colors">
            <td class="py-3 px-4">
              <div class="flex items-center gap-3">
                <div class="flex -space-x-4 flex-shrink-0">
                  <img src="<?= esc($frontUrl) ?>" alt="Front" class="w-12 h-14 object-cover border border-charcoal bg-pure-white shadow-sm">
                  <img src="<?= esc($hoverUrl) ?>" alt="Hover" class="w-12 h-14 object-cover border border-charcoal bg-pure-white shadow-sm">
                </div>
                <div>
                  <div class="font-headline font-bold text-label-md uppercase text-charcoal">
                    <a href="<?= site_url('item/' . $item['slug']) ?>" target="_blank" rel="noopener noreferrer" class="hover:text-accent">
                      <?= esc($item['name']) ?>
                    </a>
                  </div>
                  <div class="font-mono text-mono-sm text-charcoal/70">
                    Size <?= esc($item['size']) ?> · <?= esc($item['garment_type']) ?>
                  </div>
                </div>
              </div>
            </td>
            <td class="py-3 px-4 font-mono text-mono-sm font-bold text-charcoal"><?= esc($item['sku']) ?></td>
            <td class="py-3 px-4">
              <span class="bg-charcoal text-pure-white font-mono text-mono-sm px-1.5 py-0.5 uppercase"><?= esc($item['category_name'] ?? '-') ?></span>
              <span class="text-charcoal/70 ml-1"><?= esc(ItemModel::styleLabel($item['style'])) ?></span>
            </td>
            <td class="py-3 px-4">
              <div class="font-mono text-mono-sm text-charcoal">
                Chest: <?= ! empty($item['measure_chest_cm']) ? esc((string) $item['measure_chest_cm']) . 'cm' : '-' ?>
                · Len: <?= ! empty($item['measure_length_cm']) ? esc((string) $item['measure_length_cm']) . 'cm' : '-' ?>
              </div>
              <div class="text-charcoal/70"><?= esc(ItemModel::conditionLabel($item['condition_grade'])) ?></div>
            </td>
            <td class="py-3 px-4 font-mono font-bold text-charcoal"><?= esc(rupiah((int) $item['price'])) ?></td>
            <td class="py-3 px-4">
              <?php if ($status === ItemModel::STATUS_SOLD): ?>
                <span class="bg-charcoal text-pure-white font-mono text-mono-sm px-2 py-0.5 uppercase tracking-wider">
                  Adopted / Sold
                </span>
              <?php elseif ($status === ItemModel::STATUS_BOOKED): ?>
                <span class="bg-medium-gray text-pure-white font-mono text-mono-sm px-2 py-0.5 uppercase font-bold border border-charcoal/40">
                  Booked (Lock)
                </span>
              <?php else: ?>
                <span class="bg-pure-white text-charcoal font-mono text-mono-sm px-2 py-0.5 uppercase font-bold border-2 border-charcoal inline-flex items-center gap-1">
                  <span class="w-1.5 h-1.5 bg-accent rounded-full"></span>
                  Available
                </span>
              <?php endif; ?>
            </td>
            <td class="py-3 px-4 text-right">
              <div class="flex items-center justify-end gap-2">
                <button type="button" data-edit-product="<?= (int) $item['id'] ?>" class="p-1 text-charcoal hover:text-accent border border-charcoal/30 bg-pure-white focus-visible:ring-2 focus-visible:ring-charcoal" title="Edit Piece">
                  <span class="material-symbols-outlined text-body-md">edit</span>
                </button>
                <form action="<?= site_url('admin/products/' . (int) $item['id'] . '/delete') ?>" method="POST" class="inline" onsubmit="return confirm('Delete <?= esc($item['name']) ?> permanently?');">
                  <?= csrf_field() ?>
                  <button type="submit" class="p-1 text-charcoal hover:bg-charcoal hover:text-pure-white border border-charcoal/30 bg-pure-white focus-visible:ring-2 focus-visible:ring-charcoal" title="Delete Piece">
                    <span class="material-symbols-outlined text-body-md">delete</span>
                  </button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- PAGINATION -->
  <?php if ($pager->getPageCount() > 1): ?>
    <div class="p-4 border-t border-charcoal/20 flex items-center justify-between font-mono text-mono-sm">
      <span>Page <?= esc((string) $pager->getCurrentPage()) ?> of <?= esc((string) $pager->getPageCount()) ?></span>
      <div class="flex items-center gap-1">
        <?= $pager->links() ?>
      </div>
    </div>
  <?php endif; ?>

</section>

<!-- SHARED MODAL: ADD / EDIT 1-OF-1 PRODUCT -->
<div id="product-form-modal" role="dialog" aria-modal="true" aria-labelledby="product-modal-title" class="fixed inset-0 z-50 bg-charcoal/80 backdrop-blur-sm hidden flex items-start justify-center p-4 overflow-y-auto">
  <div class="bg-pure-white border-2 border-charcoal max-w-3xl w-full p-6 md:p-8 shadow-2xl relative my-8">

    <button type="button" id="btn-close-product-modal" class="absolute top-5 right-5 text-charcoal hover:text-accent font-mono text-mono-sm p-1" aria-label="Close modal">
      <span class="material-symbols-outlined text-headline-sm">close</span>
    </button>

    <div class="border-b border-charcoal/20 pb-4">
      <div class="inline-block bg-charcoal text-accent font-mono text-mono-sm px-2 py-0.5 uppercase tracking-wider mb-1">
        Catalog Vault Curation
      </div>
      <h2 id="product-modal-title" class="font-headline font-extrabold text-headline-sm md:text-headline-md uppercase text-charcoal">
        Add 1-of-1 Preloved Product
      </h2>
    </div>

    <div id="product-form-banner-error" class="hidden mt-4 p-3 bg-light-surface border-2 border-charcoal font-mono text-mono-sm text-charcoal"></div>

    <form id="admin-product-form" method="POST" enctype="multipart/form-data" class="mt-6 space-y-5">

      <!-- PHOTO UPLOADS -->
      <div>
        <label class="block font-headline font-bold text-label-md uppercase text-charcoal mb-2">
          Garment Photos (JPG, PNG, WEBP max 2 MB each)
        </label>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
          <div class="border border-charcoal/30 p-3 bg-light-surface">
            <label for="form-image-front" class="block font-mono text-mono-sm uppercase text-charcoal font-bold mb-1">
              1. Front Photo <span id="front-required-star">*</span>
            </label>
            <input type="file" id="form-image-front" name="image_front" accept="image/jpeg,image/png,image/webp" class="w-full text-body-sm">
            <p class="text-red-700 font-mono text-label-sm mt-1 hidden" data-field-error="image_front"></p>
          </div>
          <div class="border border-charcoal/30 p-3 bg-light-surface">
            <label for="form-image-hover" class="block font-mono text-mono-sm uppercase text-charcoal font-bold mb-1">
              2. Hover Fit Photo
            </label>
            <input type="file" id="form-image-hover" name="image_hover" accept="image/jpeg,image/png,image/webp" class="w-full text-body-sm">
            <p class="text-red-700 font-mono text-label-sm mt-1 hidden" data-field-error="image_hover"></p>
          </div>
          <div class="border border-charcoal/30 p-3 bg-light-surface">
            <label for="form-extra-images" class="block font-mono text-mono-sm uppercase text-charcoal font-bold mb-1">
              3. Extra Photos (Opt.)
            </label>
            <input type="file" id="form-extra-images" name="extra_images[]" multiple accept="image/jpeg,image/png,image/webp" class="w-full text-body-sm">
            <p class="text-red-700 font-mono text-label-sm mt-1 hidden" data-field-error="extra_images"></p>
          </div>
        </div>
      </div>

      <!-- NAME & SKU -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="sm:col-span-2">
          <label for="form-item-name" class="block font-mono text-mono-sm uppercase text-charcoal/80 mb-1">
            Garment Title *
          </label>
          <input type="text" id="form-item-name" name="name" placeholder="e.g. Deconstructed Plaid Shacket" class="w-full bg-light-surface text-charcoal text-body-sm px-3.5 py-2.5 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white outline-none rounded-none" required>
          <p class="text-red-700 font-mono text-label-sm mt-1 hidden" data-field-error="name"></p>
        </div>
        <div>
          <label for="form-item-sku" class="block font-mono text-mono-sm uppercase text-charcoal/80 mb-1">
            SKU (Auto if blank)
          </label>
          <input type="text" id="form-item-sku" name="sku" placeholder="<?= esc($suggestedSku) ?>" class="w-full bg-light-surface text-charcoal font-mono text-body-sm px-3.5 py-2.5 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white outline-none rounded-none uppercase">
          <p class="text-red-700 font-mono text-label-sm mt-1 hidden" data-field-error="sku"></p>
        </div>
      </div>

      <!-- CATEGORY, STYLE, GARMENT TYPE -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
          <label for="form-category" class="block font-mono text-mono-sm uppercase text-charcoal/80 mb-1">
            Category *
          </label>
          <select id="form-category" name="category_id" class="w-full bg-light-surface text-charcoal text-body-sm px-3.5 py-2.5 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white outline-none rounded-none">
            <?php foreach ($categories as $cat): ?>
              <option value="<?= esc((string) $cat['id']) ?>"><?= esc($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <p class="text-red-700 font-mono text-label-sm mt-1 hidden" data-field-error="category_id"></p>
        </div>
        <div>
          <label for="form-style" class="block font-mono text-mono-sm uppercase text-charcoal/80 mb-1">
            Style Aesthetic *
          </label>
          <select id="form-style" name="style" class="w-full bg-light-surface text-charcoal text-body-sm px-3.5 py-2.5 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white outline-none rounded-none">
            <?php foreach (ItemModel::STYLES as $sKey => $sLabel): ?>
              <option value="<?= esc($sKey) ?>"><?= esc($sLabel) ?></option>
            <?php endforeach; ?>
          </select>
          <p class="text-red-700 font-mono text-label-sm mt-1 hidden" data-field-error="style"></p>
        </div>
        <div>
          <label for="form-garment-type" class="block font-mono text-mono-sm uppercase text-charcoal/80 mb-1">
            Garment Type *
          </label>
          <select id="form-garment-type" name="garment_type" class="w-full bg-light-surface text-charcoal text-body-sm px-3.5 py-2.5 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white outline-none rounded-none">
            <?php foreach (ItemModel::GARMENT_TYPES as $gLabel): ?>
              <option value="<?= esc($gLabel) ?>"><?= esc($gLabel) ?></option>
            <?php endforeach; ?>
          </select>
          <p class="text-red-700 font-mono text-label-sm mt-1 hidden" data-field-error="garment_type"></p>
        </div>
      </div>

      <!-- SIZE, PRICE, CONDITION GRADE -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
          <label for="form-size" class="block font-mono text-mono-sm uppercase text-charcoal/80 mb-1">
            Size *
          </label>
          <select id="form-size" name="size" class="w-full bg-light-surface text-charcoal text-body-sm px-3.5 py-2.5 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white outline-none rounded-none">
            <?php foreach (ItemModel::SIZES as $sz): ?>
              <option value="<?= esc($sz) ?>"><?= esc($sz) ?></option>
            <?php endforeach; ?>
          </select>
          <p class="text-red-700 font-mono text-label-sm mt-1 hidden" data-field-error="size"></p>
        </div>
        <div>
          <label for="form-price" class="block font-mono text-mono-sm uppercase text-charcoal/80 mb-1">
            Price (IDR Integer) *
          </label>
          <input type="number" id="form-price" name="price" min="1000" step="1000" placeholder="e.g. 320000" class="w-full bg-light-surface text-charcoal font-mono text-body-sm px-3.5 py-2.5 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white outline-none rounded-none" required>
          <p class="text-red-700 font-mono text-label-sm mt-1 hidden" data-field-error="price"></p>
        </div>
        <div>
          <label for="form-condition-grade" class="block font-mono text-mono-sm uppercase text-charcoal/80 mb-1">
            Condition Grade *
          </label>
          <select id="form-condition-grade" name="condition_grade" class="w-full bg-light-surface text-charcoal text-body-sm px-3.5 py-2.5 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white outline-none rounded-none">
            <?php foreach (ItemModel::CONDITION_LABELS as $cKey => $cLabel): ?>
              <option value="<?= esc($cKey) ?>"><?= esc($cLabel) ?></option>
            <?php endforeach; ?>
          </select>
          <p class="text-red-700 font-mono text-label-sm mt-1 hidden" data-field-error="condition_grade"></p>
        </div>
      </div>

      <!-- MEASUREMENTS -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
          <label for="form-measure-chest" class="block font-mono text-mono-sm uppercase text-charcoal/80 mb-1">
            Chest Width (cm)
          </label>
          <input type="number" id="form-measure-chest" name="measure_chest_cm" min="1" max="299" placeholder="e.g. 62" class="w-full bg-light-surface text-charcoal text-body-sm px-3.5 py-2.5 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white outline-none rounded-none">
          <p class="text-red-700 font-mono text-label-sm mt-1 hidden" data-field-error="measure_chest_cm"></p>
        </div>
        <div>
          <label for="form-measure-length" class="block font-mono text-mono-sm uppercase text-charcoal/80 mb-1">
            Body Length (cm)
          </label>
          <input type="number" id="form-measure-length" name="measure_length_cm" min="1" max="299" placeholder="e.g. 74" class="w-full bg-light-surface text-charcoal text-body-sm px-3.5 py-2.5 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white outline-none rounded-none">
          <p class="text-red-700 font-mono text-label-sm mt-1 hidden" data-field-error="measure_length_cm"></p>
        </div>
        <div>
          <label for="form-measure-shoulder" class="block font-mono text-mono-sm uppercase text-charcoal/80 mb-1">
            Shoulder (cm)
          </label>
          <input type="number" id="form-measure-shoulder" name="measure_shoulder_cm" min="1" max="299" placeholder="e.g. 54" class="w-full bg-light-surface text-charcoal text-body-sm px-3.5 py-2.5 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white outline-none rounded-none">
          <p class="text-red-700 font-mono text-label-sm mt-1 hidden" data-field-error="measure_shoulder_cm"></p>
        </div>
      </div>

      <!-- DESCRIPTION & CONDITION NOTE -->
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label for="form-description" class="block font-mono text-mono-sm uppercase text-charcoal/80 mb-1">
            Short Editorial Description
          </label>
          <textarea id="form-description" name="description" rows="2" placeholder="Raw distressed hem, Japanese tartan cut" class="w-full bg-light-surface text-charcoal text-body-sm px-3.5 py-2.5 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white outline-none rounded-none"></textarea>
        </div>
        <div>
          <label for="form-condition-note" class="block font-mono text-mono-sm uppercase text-charcoal/80 mb-1">
            Curator Condition Note *
          </label>
          <textarea id="form-condition-note" name="condition_note" rows="2" placeholder="No stains, clean stitching, ozone sanitized." class="w-full bg-light-surface text-charcoal text-body-sm px-3.5 py-2.5 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white outline-none rounded-none" required></textarea>
          <p class="text-red-700 font-mono text-label-sm mt-1 hidden" data-field-error="condition_note"></p>
        </div>
      </div>

      <!-- STYLING TIPS -->
      <div>
        <label for="form-styling-tips" class="block font-mono text-mono-sm uppercase text-charcoal/80 mb-1">
          Styling Tips &amp; Outfit Ideas
        </label>
        <textarea id="form-styling-tips" name="styling_tips" rows="3" placeholder="Tactical Look :: Pair with parachute cargos and chunky boots." class="w-full bg-light-surface text-charcoal text-body-sm px-3.5 py-2.5 border border-charcoal/30 focus:border-charcoal focus:bg-pure-white outline-none rounded-none"></textarea>
        <p class="font-mono text-mono-sm text-charcoal/60 mt-1">
          One idea per line as <code class="bg-light-surface px-1">Title :: tip text</code> (up to 3 cards rendered).
        </p>
      </div>

      <div class="pt-4 border-t border-charcoal/20 flex flex-col sm:flex-row justify-end gap-3">
        <button type="button" id="btn-cancel-product-modal" class="bg-pure-white text-charcoal hover:bg-light-surface font-headline font-bold text-label-sm uppercase px-5 py-3 border border-charcoal/40 transition-colors">
          Cancel
        </button>
        <button type="submit" id="btn-submit-product" class="bg-charcoal text-pure-white hover:bg-accent hover:text-charcoal font-headline font-bold text-label-sm uppercase px-6 py-3 border-2 border-charcoal transition-all flex items-center justify-center gap-2">
          <span class="material-symbols-outlined text-body-md">save</span>
          <span id="btn-submit-product-label">Publish to Live Vault (1 Stock)</span>
        </button>
      </div>

    </form>
  </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
  (function () {
    const modal = document.getElementById('product-form-modal');
    const form = document.getElementById('admin-product-form');
    const titleEl = document.getElementById('product-modal-title');
    const submitLabelEl = document.getElementById('btn-submit-product-label');
    const submitBtn = document.getElementById('btn-submit-product');
    const bannerErr = document.getElementById('product-form-banner-error');
    const frontRequiredStar = document.getElementById('front-required-star');
    const frontInput = document.getElementById('form-image-front');
    const suggestedSku = <?= json_encode($suggestedSku) ?>;

    let currentActionUrl = <?= json_encode(site_url('admin/products')) ?>;

    function clearErrors() {
      if (bannerErr) {
        bannerErr.textContent = '';
        bannerErr.classList.add('hidden');
      }
      document.querySelectorAll('[data-field-error]').forEach(function (p) {
        p.textContent = '';
        p.classList.add('hidden');
      });
    }

    function showFieldErrors(errors, message) {
      if (bannerErr && message) {
        bannerErr.textContent = message;
        bannerErr.classList.remove('hidden');
      }
      if (!errors) return;
      Object.keys(errors).forEach(function (field) {
        const errEl = document.querySelector('[data-field-error="' + field + '"]');
        if (errEl) {
          errEl.textContent = errors[field];
          errEl.classList.remove('hidden');
        }
      });
    }

    function openCreateModal() {
      clearErrors();
      form.reset();
      currentActionUrl = <?= json_encode(site_url('admin/products')) ?>;
      titleEl.textContent = 'Add 1-of-1 Preloved Product';
      submitLabelEl.textContent = 'Publish to Live Vault (1 Stock)';
      document.getElementById('form-item-sku').value = suggestedSku;
      if (frontRequiredStar) frontRequiredStar.classList.remove('hidden');
      if (frontInput) frontInput.required = true;
      modal.classList.remove('hidden');
    }

    async function openEditModal(id) {
      clearErrors();
      form.reset();
      try {
        const res = await fetch(<?= json_encode(site_url('admin/products')) ?> + '/' + id + '/json', {
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        if (data.csrf) window.syncAdminCsrf(data.csrf);
        if (!data.ok || !data.item) {
          window.showAdminToast(data.message || 'Could not load product');
          return;
        }
        const item = data.item;
        currentActionUrl = <?= json_encode(site_url('admin/products')) ?> + '/' + id + '/update';
        titleEl.textContent = 'Edit 1-of-1 Piece (' + item.sku + ')';
        submitLabelEl.textContent = 'Save Changes';

        document.getElementById('form-item-name').value = item.name || '';
        document.getElementById('form-item-sku').value = item.sku || '';
        document.getElementById('form-category').value = String(item.category_id || '');
        document.getElementById('form-style').value = item.style || 'oversize';
        document.getElementById('form-garment-type').value = item.garment_type || '';
        document.getElementById('form-size').value = item.size || 'M';
        document.getElementById('form-price').value = item.price || '';
        document.getElementById('form-condition-grade').value = item.condition_grade || 'great';
        document.getElementById('form-measure-chest').value = item.measure_chest_cm || '';
        document.getElementById('form-measure-length').value = item.measure_length_cm || '';
        document.getElementById('form-measure-shoulder').value = item.measure_shoulder_cm || '';
        document.getElementById('form-description').value = item.description || '';
        document.getElementById('form-condition-note').value = item.condition_note || '';
        document.getElementById('form-styling-tips').value = item.styling_tips || '';

        if (frontRequiredStar) frontRequiredStar.classList.add('hidden');
        if (frontInput) frontInput.required = false;
        modal.classList.remove('hidden');
      } catch (err) {
        window.showAdminToast('Error loading product details');
      }
    }

    function closeModal() {
      modal.classList.add('hidden');
    }

    const createBtn = document.getElementById('btn-open-create-product');
    if (createBtn) createBtn.addEventListener('click', openCreateModal);

    ['btn-close-product-modal', 'btn-cancel-product-modal'].forEach(function (id) {
      const btn = document.getElementById(id);
      if (btn) btn.addEventListener('click', closeModal);
    });

    document.querySelectorAll('[data-edit-product]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        openEditModal(Number(btn.getAttribute('data-edit-product')));
      });
    });

    if (form) {
      form.addEventListener('submit', async function (e) {
        e.preventDefault();
        clearErrors();
        submitBtn.disabled = true;

        try {
          const fd = new FormData(form);
          const headers = { 'X-Requested-With': 'XMLHttpRequest' };
          headers[window.getAdminCsrfHeader()] = window.getAdminCsrfToken();

          const res = await fetch(currentActionUrl, {
            method: 'POST',
            headers: headers,
            body: fd
          });
          const data = await res.json();
          if (data.csrf) window.syncAdminCsrf(data.csrf);

          if (!res.ok || !data.ok) {
            showFieldErrors(data.errors || {}, data.message || 'Validation failed.');
            submitBtn.disabled = false;
            return;
          }

          window.showAdminToast(data.message || 'Saved!');
          closeModal();
          setTimeout(function () {
            window.location.href = <?= json_encode(site_url('admin/products')) ?>;
          }, 500);
        } catch (err) {
          showFieldErrors({}, 'Unable to save product. Please check your input.');
          submitBtn.disabled = false;
        }
      });
    }

    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('open') === 'create') {
      openCreateModal();
    }
  })();
</script>
<?= $this->endSection() ?>
