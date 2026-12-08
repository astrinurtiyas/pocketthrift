<?php
use App\Models\ItemModel;
?>
<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<section class="bg-white border border-2 border-charcoal">

  <!-- TABLE HEADER CONTROLS -->
  <div class="p-4 border-bottom border-charcoal-soft d-flex flex-column flex-xl-row align-items-xl-center justify-content-between gap-3">
    <div>
      <div class="d-flex align-items-center gap-2">
        <span class="d-inline-block bg-charcoal" style="width: 12px; height: 12px;"></span>
        <h1 class="text-headline-sm text-uppercase text-charcoal mb-0">
          1-of-1 Vault Inventory Management
        </h1>
      </div>
      <p class="text-body-sm text-gray-pt mt-1 mb-0">
        Every row is strictly 1 unit in stock. Booked &amp; Adopted statuses are managed automatically by checkout and order verification.
      </p>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
      <form action="<?= site_url('admin/products') ?>" method="GET" class="d-flex flex-wrap align-items-center gap-2">
        <div class="input-group input-group-sm" style="width: 210px;">
          <span class="input-group-text bg-surface border border-end-0 border-charcoal-soft rounded-0 text-gray-pt">
            <span class="material-symbols-outlined text-body-md">search</span>
          </span>
          <input id="product-search-input" type="search" name="q" value="<?= esc($filters['q']) ?>" placeholder="Search SKU or name..." class="form-control bg-surface border-start-0 border-charcoal-soft rounded-0 text-body-sm">
        </div>

        <select name="status" class="form-select form-select-sm bg-surface text-charcoal border-charcoal-soft rounded-0 font-mono-pt w-auto">
          <option value="all" <?= $filters['status'] === 'all' ? 'selected' : '' ?>>All Status</option>
          <option value="available" <?= $filters['status'] === 'available' ? 'selected' : '' ?>>Available</option>
          <option value="booked" <?= $filters['status'] === 'booked' ? 'selected' : '' ?>>Booked</option>
          <option value="sold" <?= $filters['status'] === 'sold' ? 'selected' : '' ?>>Adopted / Sold</option>
        </select>

        <select name="category" class="form-select form-select-sm bg-surface text-charcoal border-charcoal-soft rounded-0 font-mono-pt w-auto">
          <option value="all">All Categories</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= esc((string) $cat['id']) ?>" <?= (string) $filters['category'] === (string) $cat['id'] ? 'selected' : '' ?>>
              <?= esc($cat['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>

        <button type="submit" class="btn btn-pt btn-pt-outline btn-sm py-1 px-3 font-mono-pt text-label-sm">
          Filter
        </button>
      </form>

      <button type="button" id="btn-open-create-product" class="btn btn-pt btn-pt-primary btn-sm px-3 py-2 d-inline-flex align-items-center gap-1 text-label-sm text-nowrap">
        <span class="material-symbols-outlined text-body-md">add</span>
        <span>New Piece</span>
      </button>
    </div>
  </div>

  <!-- PRODUCTS TABLE -->
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 text-body-sm">
      <thead class="bg-surface text-mono-sm text-uppercase text-charcoal">
        <tr>
          <th class="py-3 px-3">Item &amp; Photos (Front/Hover)</th>
          <th class="py-3 px-3">SKU / Code</th>
          <th class="py-3 px-3">Category &amp; Style</th>
          <th class="py-3 px-3">Measurements &amp; Condition</th>
          <th class="py-3 px-3">Price (IDR)</th>
          <th class="py-3 px-3">Stock Status</th>
          <th class="py-3 px-3 text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($items)): ?>
          <tr>
            <td colspan="7" class="py-5 px-3 text-center text-mono-sm text-gray-pt">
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
          <tr>
            <td class="py-3 px-3">
              <div class="d-flex align-items-center gap-3">
                <div class="d-flex flex-shrink-0">
                  <img src="<?= esc($frontUrl) ?>" alt="Front" class="object-fit-cover border border-charcoal bg-white" style="width: 48px; height: 56px;">
                  <img src="<?= esc($hoverUrl) ?>" alt="Hover" class="object-fit-cover border border-charcoal bg-white" style="width: 48px; height: 56px; margin-left: -14px;">
                </div>
                <div>
                  <div class="text-label-md fw-bold text-uppercase text-charcoal">
                    <a href="<?= site_url('item/' . $item['slug']) ?>" target="_blank" rel="noopener noreferrer" class="text-decoration-none text-charcoal pt-underline">
                      <?= esc($item['name']) ?>
                    </a>
                  </div>
                  <div class="text-mono-sm text-gray-pt">
                    Size <?= esc($item['size']) ?> · <?= esc($item['garment_type']) ?>
                  </div>
                </div>
              </div>
            </td>
            <td class="py-3 px-3 font-mono-pt text-mono-sm fw-bold text-charcoal text-nowrap"><?= esc($item['sku']) ?></td>
            <td class="py-3 px-3">
              <span class="badge rounded-0 bg-charcoal text-white font-mono-pt text-mono-sm text-uppercase"><?= esc($item['category_name'] ?? '-') ?></span>
              <span class="text-gray-pt ms-1"><?= esc(ItemModel::styleLabel($item['style'])) ?></span>
            </td>
            <td class="py-3 px-3">
              <div class="text-mono-sm text-charcoal">
                Chest: <?= ! empty($item['measure_chest_cm']) ? esc((string) $item['measure_chest_cm']) . 'cm' : '-' ?>
                · Len: <?= ! empty($item['measure_length_cm']) ? esc((string) $item['measure_length_cm']) . 'cm' : '-' ?>
              </div>
              <div class="text-gray-pt text-body-sm"><?= esc(ItemModel::conditionLabel($item['condition_grade'])) ?></div>
            </td>
            <td class="py-3 px-3 font-mono-pt fw-bold text-charcoal text-nowrap"><?= esc(rupiah((int) $item['price'])) ?></td>
            <td class="py-3 px-3 text-nowrap">
              <?php if ($status === ItemModel::STATUS_SOLD): ?>
                <span class="pt-badge pt-badge-sold">Adopted / Sold</span>
              <?php elseif ($status === ItemModel::STATUS_BOOKED): ?>
                <span class="pt-badge pt-badge-booked">Booked (Lock)</span>
              <?php else: ?>
                <span class="pt-badge pt-badge-available">Available</span>
              <?php endif; ?>
            </td>
            <td class="py-3 px-3 text-end text-nowrap">
              <div class="d-inline-flex align-items-center gap-2">
                <button type="button" data-edit-product="<?= (int) $item['id'] ?>" class="btn btn-pt btn-pt-icon bg-white" title="Edit Piece">
                  <span class="material-symbols-outlined text-body-md">edit</span>
                </button>
                <form action="<?= site_url('admin/products/' . (int) $item['id'] . '/delete') ?>" method="POST" class="d-inline" onsubmit="return confirm('Delete <?= esc($item['name']) ?> permanently?');">
                  <?= csrf_field() ?>
                  <button type="submit" class="btn btn-pt btn-pt-icon bg-white" title="Delete Piece">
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
    <div class="p-3 border-top border-charcoal-soft d-flex flex-wrap align-items-center justify-content-between gap-2 text-mono-sm">
      <span>Page <?= esc((string) $pager->getCurrentPage()) ?> of <?= esc((string) $pager->getPageCount()) ?></span>
      <nav aria-label="Products pagination" class="pagination pagination-sm mb-0">
        <?= $pager->links() ?>
      </nav>
    </div>
  <?php endif; ?>

</section>

<!-- SHARED MODAL: ADD / EDIT 1-OF-1 PRODUCT (BOOTSTRAP MODAL-LG SCROLLABLE) -->
<div class="modal fade" id="product-form-modal" tabindex="-1" aria-labelledby="product-modal-title" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered">
    <div class="modal-content rounded-0 border border-2 border-charcoal bg-white">

      <div class="modal-header border-bottom border-charcoal-soft px-4 py-3">
        <div>
          <div class="d-inline-block bg-charcoal text-accent text-mono-sm px-2 py-1 text-uppercase mb-1">
            Catalog Vault Curation
          </div>
          <h2 id="product-modal-title" class="modal-title text-headline-sm text-uppercase text-charcoal mb-0">
            Add 1-of-1 Preloved Product
          </h2>
        </div>
        <button type="button" id="btn-close-product-modal" data-bs-dismiss="modal" class="btn btn-pt btn-pt-icon bg-surface" aria-label="Close modal">
          <span class="material-symbols-outlined text-body-lg">close</span>
        </button>
      </div>

      <div class="modal-body p-4">
        <div id="product-form-banner-error" role="alert" class="d-none alert rounded-0 bg-surface border border-2 border-charcoal text-mono-sm text-charcoal mb-3"></div>

        <form id="admin-product-form" method="POST" enctype="multipart/form-data" class="d-flex flex-column gap-4">

          <!-- PHOTO UPLOADS -->
          <div>
            <label class="form-label text-label-md fw-bold text-uppercase text-charcoal mb-2">
              Garment Photos (JPG, PNG, WEBP max 2 MB each)
            </label>
            <div class="row g-3">
              <div class="col-12 col-sm-4">
                <div class="border border-charcoal-soft p-3 bg-surface h-100">
                  <label for="form-image-front" class="form-label text-mono-sm text-uppercase text-charcoal fw-bold mb-1">
                    1. Front Photo <span id="front-required-star">*</span>
                  </label>
                  <input type="file" id="form-image-front" name="image_front" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm">
                  <div class="invalid-feedback text-mono-sm d-none" data-field-error="image_front"></div>
                </div>
              </div>
              <div class="col-12 col-sm-4">
                <div class="border border-charcoal-soft p-3 bg-surface h-100">
                  <label for="form-image-hover" class="form-label text-mono-sm text-uppercase text-charcoal fw-bold mb-1">
                    2. Hover Fit Photo
                  </label>
                  <input type="file" id="form-image-hover" name="image_hover" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm">
                  <div class="invalid-feedback text-mono-sm d-none" data-field-error="image_hover"></div>
                </div>
              </div>
              <div class="col-12 col-sm-4">
                <div class="border border-charcoal-soft p-3 bg-surface h-100">
                  <label for="form-extra-images" class="form-label text-mono-sm text-uppercase text-charcoal fw-bold mb-1">
                    3. Extra Photos (Opt.)
                  </label>
                  <input type="file" id="form-extra-images" name="extra_images[]" multiple accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm">
                  <div class="invalid-feedback text-mono-sm d-none" data-field-error="extra_images"></div>
                </div>
              </div>
            </div>
          </div>

          <!-- NAME & SKU -->
          <div class="row g-3">
            <div class="col-12 col-sm-8">
              <label for="form-item-name" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                Garment Title *
              </label>
              <input type="text" id="form-item-name" name="name" placeholder="e.g. Deconstructed Plaid Shacket" class="form-control bg-surface text-body-sm" required>
              <div class="invalid-feedback text-mono-sm d-none" data-field-error="name"></div>
            </div>
            <div class="col-12 col-sm-4">
              <label for="form-item-sku" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                SKU (Auto if blank)
              </label>
              <input type="text" id="form-item-sku" name="sku" placeholder="<?= esc($suggestedSku) ?>" class="form-control bg-surface font-mono-pt text-body-sm text-uppercase">
              <div class="invalid-feedback text-mono-sm d-none" data-field-error="sku"></div>
            </div>
          </div>

          <!-- CATEGORY, STYLE, GARMENT TYPE -->
          <div class="row g-3">
            <div class="col-12 col-sm-4">
              <label for="form-category" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                Category *
              </label>
              <select id="form-category" name="category_id" class="form-select bg-surface text-body-sm">
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= esc((string) $cat['id']) ?>"><?= esc($cat['name']) ?></option>
                <?php endforeach; ?>
              </select>
              <div class="invalid-feedback text-mono-sm d-none" data-field-error="category_id"></div>
            </div>
            <div class="col-12 col-sm-4">
              <label for="form-style" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                Style Aesthetic *
              </label>
              <select id="form-style" name="style" class="form-select bg-surface text-body-sm">
                <?php foreach (ItemModel::STYLES as $sKey => $sLabel): ?>
                  <option value="<?= esc($sKey) ?>"><?= esc($sLabel) ?></option>
                <?php endforeach; ?>
              </select>
              <div class="invalid-feedback text-mono-sm d-none" data-field-error="style"></div>
            </div>
            <div class="col-12 col-sm-4">
              <label for="form-garment-type" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                Garment Type *
              </label>
              <select id="form-garment-type" name="garment_type" class="form-select bg-surface text-body-sm">
                <?php foreach (ItemModel::GARMENT_TYPES as $gLabel): ?>
                  <option value="<?= esc($gLabel) ?>"><?= esc($gLabel) ?></option>
                <?php endforeach; ?>
              </select>
              <div class="invalid-feedback text-mono-sm d-none" data-field-error="garment_type"></div>
            </div>
          </div>

          <!-- SIZE, PRICE, CONDITION GRADE -->
          <div class="row g-3">
            <div class="col-12 col-sm-4">
              <label for="form-size" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                Size *
              </label>
              <select id="form-size" name="size" class="form-select bg-surface text-body-sm">
                <?php foreach (ItemModel::SIZES as $sz): ?>
                  <option value="<?= esc($sz) ?>"><?= esc($sz) ?></option>
                <?php endforeach; ?>
              </select>
              <div class="invalid-feedback text-mono-sm d-none" data-field-error="size"></div>
            </div>
            <div class="col-12 col-sm-4">
              <label for="form-price" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                Price (IDR Integer) *
              </label>
              <input type="number" id="form-price" name="price" min="1000" step="1000" placeholder="e.g. 320000" class="form-control bg-surface font-mono-pt text-body-sm" required>
              <div class="invalid-feedback text-mono-sm d-none" data-field-error="price"></div>
            </div>
            <div class="col-12 col-sm-4">
              <label for="form-condition-grade" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                Condition Grade *
              </label>
              <select id="form-condition-grade" name="condition_grade" class="form-select bg-surface text-body-sm">
                <?php foreach (ItemModel::CONDITION_LABELS as $cKey => $cLabel): ?>
                  <option value="<?= esc($cKey) ?>"><?= esc($cLabel) ?></option>
                <?php endforeach; ?>
              </select>
              <div class="invalid-feedback text-mono-sm d-none" data-field-error="condition_grade"></div>
            </div>
          </div>

          <!-- MEASUREMENTS -->
          <div class="row g-3">
            <div class="col-12 col-sm-4">
              <label for="form-measure-chest" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                Chest Width (cm)
              </label>
              <input type="number" id="form-measure-chest" name="measure_chest_cm" min="1" max="299" placeholder="e.g. 62" class="form-control bg-surface text-body-sm">
              <div class="invalid-feedback text-mono-sm d-none" data-field-error="measure_chest_cm"></div>
            </div>
            <div class="col-12 col-sm-4">
              <label for="form-measure-length" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                Body Length (cm)
              </label>
              <input type="number" id="form-measure-length" name="measure_length_cm" min="1" max="299" placeholder="e.g. 74" class="form-control bg-surface text-body-sm">
              <div class="invalid-feedback text-mono-sm d-none" data-field-error="measure_length_cm"></div>
            </div>
            <div class="col-12 col-sm-4">
              <label for="form-measure-shoulder" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                Shoulder (cm)
              </label>
              <input type="number" id="form-measure-shoulder" name="measure_shoulder_cm" min="1" max="299" placeholder="e.g. 54" class="form-control bg-surface text-body-sm">
              <div class="invalid-feedback text-mono-sm d-none" data-field-error="measure_shoulder_cm"></div>
            </div>
          </div>

          <!-- DESCRIPTION & CONDITION NOTE -->
          <div class="row g-3">
            <div class="col-12 col-sm-6">
              <label for="form-description" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                Short Editorial Description
              </label>
              <textarea id="form-description" name="description" rows="2" placeholder="Raw distressed hem, Japanese tartan cut" class="form-control bg-surface text-body-sm"></textarea>
            </div>
            <div class="col-12 col-sm-6">
              <label for="form-condition-note" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                Curator Condition Note *
              </label>
              <textarea id="form-condition-note" name="condition_note" rows="2" placeholder="No stains, clean stitching, ozone sanitized." class="form-control bg-surface text-body-sm" required></textarea>
              <div class="invalid-feedback text-mono-sm d-none" data-field-error="condition_note"></div>
            </div>
          </div>

          <!-- STYLING TIPS -->
          <div>
            <label for="form-styling-tips" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
              Styling Tips &amp; Outfit Ideas
            </label>
            <textarea id="form-styling-tips" name="styling_tips" rows="3" placeholder="Tactical Look :: Pair with parachute cargos and chunky boots." class="form-control bg-surface text-body-sm"></textarea>
            <div class="form-text text-mono-sm text-gray-pt">
              One idea per line as <code class="bg-surface px-1">Title :: tip text</code> (up to 3 cards rendered).
            </div>
          </div>

          <div class="pt-3 border-top border-charcoal-soft d-flex flex-column flex-sm-row justify-content-end gap-2">
            <button type="button" id="btn-cancel-product-modal" data-bs-dismiss="modal" class="btn btn-pt btn-pt-outline px-4 py-2 text-label-sm">
              Cancel
            </button>
            <button type="submit" id="btn-submit-product" class="btn btn-pt btn-pt-primary px-4 py-2 text-label-sm d-inline-flex align-items-center justify-content-center gap-2">
              <span class="material-symbols-outlined text-body-md">save</span>
              <span id="btn-submit-product-label">Publish to Live Vault (1 Stock)</span>
            </button>
          </div>

        </form>
      </div>

    </div>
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
        bannerErr.classList.add('d-none');
      }
      document.querySelectorAll('[data-field-error]').forEach(function (el) {
        el.textContent = '';
        el.classList.add('d-none');
        el.classList.remove('d-block');
      });
      if (form) {
        form.querySelectorAll('.is-invalid').forEach(function (inp) {
          inp.classList.remove('is-invalid');
        });
      }
    }

    function showFieldErrors(errors, message) {
      if (bannerErr && message) {
        bannerErr.textContent = message;
        bannerErr.classList.remove('d-none');
      }
      if (!errors) return;
      Object.keys(errors).forEach(function (field) {
        const errEl = document.querySelector('[data-field-error="' + field + '"]');
        if (errEl) {
          errEl.textContent = errors[field];
          errEl.classList.remove('d-none');
          errEl.classList.add('d-block');
        }
        if (form) {
          const inp = form.querySelector('[name="' + field + '"], [name="' + field + '[]"]');
          if (inp) inp.classList.add('is-invalid');
        }
      });
    }

    function showModal() {
      if (modal && window.bootstrap && window.bootstrap.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(modal).show();
      }
    }

    function closeModal() {
      if (modal && window.bootstrap && window.bootstrap.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(modal).hide();
      }
    }

    function openCreateModal() {
      clearErrors();
      form.reset();
      currentActionUrl = <?= json_encode(site_url('admin/products')) ?>;
      titleEl.textContent = 'Add 1-of-1 Preloved Product';
      submitLabelEl.textContent = 'Publish to Live Vault (1 Stock)';
      document.getElementById('form-item-sku').value = suggestedSku;
      if (frontRequiredStar) frontRequiredStar.classList.remove('d-none');
      if (frontInput) frontInput.required = true;
      showModal();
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

        if (frontRequiredStar) frontRequiredStar.classList.add('d-none');
        if (frontInput) frontInput.required = false;
        showModal();
      } catch (err) {
        window.showAdminToast('Error loading product details');
      }
    }

    const createBtn = document.getElementById('btn-open-create-product');
    if (createBtn) createBtn.addEventListener('click', openCreateModal);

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
