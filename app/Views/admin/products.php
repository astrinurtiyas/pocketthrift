<?php
use App\Models\ItemModel;

$activeCategory   = $activeCategory ?? null;
$activeSlug       = (string) ($filters['category'] ?? 'all');
$isSingleCategory = $activeCategory !== null;
$allCounts        = $allCounts ?? ['total' => 0, 'available' => 0, 'booked' => 0, 'sold' => 0];
$categoryRulesMap = $categoryRulesMap ?? ItemModel::buildCategoryRulesMap($categories ?? []);
$orderedItemIds   = $orderedItemIds ?? [];
$currentSort      = (string) ($filters['sort'] ?? 'newest');

$buildTabUrl = static function (string $catSlug) use ($filters): string {
    $params = [];
    if ($catSlug !== 'all') {
        $params['category'] = $catSlug;
    }
    if (($filters['q'] ?? '') !== '') {
        $params['q'] = $filters['q'];
    }
    if (($filters['status'] ?? 'all') !== 'all') {
        $params['status'] = $filters['status'];
    }
    if (($filters['sort'] ?? 'newest') !== 'newest') {
        $params['sort'] = $filters['sort'];
    }
    $qs = http_build_query($params);

    return site_url('admin/products') . ($qs !== '' ? '?' . $qs : '');
};

$currentQueryStr = http_build_query(array_filter([
    'category' => $activeSlug !== 'all' ? $activeSlug : null,
    'q'        => ($filters['q'] ?? '') !== '' ? $filters['q'] : null,
    'status'   => ($filters['status'] ?? 'all') !== 'all' ? $filters['status'] : null,
    'sort'     => $currentSort !== 'newest' ? $currentSort : null,
    'page'     => ($filters['page'] ?? 1) > 1 ? $filters['page'] : null,
]));
$currentReturnTo = '/admin/products' . ($currentQueryStr !== '' ? '?' . $currentQueryStr : '');
$colCount        = $isSingleCategory ? 6 : 7;
?>
<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>

<!-- CATEGORY TABS (NAV-PILLS) -->
<section aria-label="Tab kategori produk" class="bg-white border border-2 border-charcoal p-3">
  <ul class="nav nav-pills flex-nowrap overflow-x-auto gap-2 pb-1 custom-scrollbar" role="tablist">
    <li class="nav-item flex-shrink-0" role="presentation">
      <a href="<?= esc($buildTabUrl('all')) ?>"
         class="nav-link rounded-0 border d-flex flex-column align-items-start px-3 py-2 text-decoration-none <?= ! $isSingleCategory ? 'bg-charcoal text-white border-charcoal' : 'bg-surface text-charcoal border-charcoal-soft' ?>">
        <div class="d-flex align-items-center gap-2 text-label-sm text-uppercase fw-bold">
          <span>Semua</span>
          <span class="badge rounded-0 <?= ! $isSingleCategory ? 'bg-accent text-charcoal' : 'bg-charcoal text-white' ?> font-mono-pt">
            <?= esc((string) $allCounts['total']) ?>
          </span>
        </div>
        <div class="text-mono-sm <?= ! $isSingleCategory ? 'text-white text-opacity-75' : 'text-gray-pt' ?> mt-1 text-nowrap">
          <?= esc((string) $allCounts['available']) ?> avail · <?= esc((string) $allCounts['booked']) ?> book · <?= esc((string) $allCounts['sold']) ?> sold
        </div>
      </a>
    </li>

    <?php foreach ($categories as $cat): ?>
      <?php
      $catSlug  = (string) ($cat['slug'] ?? '');
      $isActive = $isSingleCategory && (int) $activeCategory['id'] === (int) $cat['id'];
      $tot      = (int) ($cat['total_items'] ?? 0);
      $avail    = (int) ($cat['available_count'] ?? 0);
      $booked   = (int) ($cat['booked_count'] ?? 0);
      $sold     = (int) ($cat['sold_count'] ?? 0);
      ?>
      <li class="nav-item flex-shrink-0" role="presentation">
        <a href="<?= esc($buildTabUrl($catSlug)) ?>"
           data-category-tab="<?= esc($catSlug) ?>"
           class="nav-link rounded-0 border d-flex flex-column align-items-start px-3 py-2 text-decoration-none <?= $isActive ? 'bg-charcoal text-white border-charcoal' : 'bg-surface text-charcoal border-charcoal-soft' ?>">
          <div class="d-flex align-items-center gap-2 text-label-sm text-uppercase fw-bold text-nowrap">
            <span><?= esc($cat['name']) ?></span>
            <span class="badge rounded-0 <?= $isActive ? 'bg-accent text-charcoal' : 'bg-charcoal text-white' ?> font-mono-pt">
              <?= esc((string) $tot) ?>
            </span>
          </div>
          <div class="text-mono-sm <?= $isActive ? 'text-white text-opacity-75' : 'text-gray-pt' ?> mt-1 text-nowrap">
            <?= esc((string) $avail) ?> avail · <?= esc((string) $booked) ?> book · <?= esc((string) $sold) ?> sold
          </div>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
</section>

<section class="bg-white border border-2 border-charcoal">

  <!-- TABLE HEADER CONTROLS -->
  <div class="p-4 border-bottom border-charcoal-soft d-flex flex-column flex-xl-row align-items-xl-center justify-content-between gap-3">
    <div>
      <div class="d-flex align-items-center gap-2">
        <span class="d-inline-block bg-charcoal" style="width: 12px; height: 12px;"></span>
        <h1 class="text-headline-sm text-uppercase text-charcoal mb-0">
          <?= $isSingleCategory ? 'Produk Kategori: ' . esc($activeCategory['name']) : '1-of-1 Vault Inventory Management' ?>
        </h1>
      </div>
      <p class="text-body-sm text-gray-pt mt-1 mb-0">
        Setiap baris adalah 1 unit stok unik. Status booked &amp; sold dikelola otomatis oleh checkout dan Midtrans.
      </p>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
      <form action="<?= site_url('admin/products') ?>" method="GET" class="d-flex flex-wrap align-items-center gap-2">
        <?php if ($isSingleCategory): ?>
          <input type="hidden" name="category" value="<?= esc($activeSlug) ?>">
        <?php endif; ?>

        <div class="input-group input-group-sm" style="width: 200px;">
          <span class="input-group-text bg-surface border border-end-0 border-charcoal-soft rounded-0 text-gray-pt">
            <span class="material-symbols-outlined text-body-md">search</span>
          </span>
          <input id="product-search-input" type="search" name="q" value="<?= esc($filters['q']) ?>" placeholder="Cari nama atau SKU..." class="form-control bg-surface border-start-0 border-charcoal-soft rounded-0 text-body-sm">
        </div>

        <select name="status" class="form-select form-select-sm bg-surface text-charcoal border-charcoal-soft rounded-0 font-mono-pt w-auto" aria-label="Filter status">
          <option value="all" <?= $filters['status'] === 'all' ? 'selected' : '' ?>>Semua Status</option>
          <option value="available" <?= $filters['status'] === 'available' ? 'selected' : '' ?>>Tersedia</option>
          <option value="booked" <?= $filters['status'] === 'booked' ? 'selected' : '' ?>>Booked</option>
          <option value="sold" <?= $filters['status'] === 'sold' ? 'selected' : '' ?>>Terjual</option>
        </select>

        <select name="sort" class="form-select form-select-sm bg-surface text-charcoal border-charcoal-soft rounded-0 font-mono-pt w-auto" aria-label="Urutkan">
          <option value="newest" <?= $currentSort === 'newest' ? 'selected' : '' ?>>Terbaru</option>
          <option value="price_asc" <?= $currentSort === 'price_asc' ? 'selected' : '' ?>>Harga Terendah</option>
          <option value="price_desc" <?= $currentSort === 'price_desc' ? 'selected' : '' ?>>Harga Tertinggi</option>
          <option value="name_asc" <?= $currentSort === 'name_asc' ? 'selected' : '' ?>>Nama A–Z</option>
        </select>

        <button type="submit" class="btn btn-pt btn-pt-outline btn-sm py-1 px-3 font-mono-pt text-label-sm">
          Filter
        </button>
      </form>

      <button type="button"
              id="btn-open-create-product"
              data-preselect-category="<?= $isSingleCategory ? esc((string) $activeCategory['id']) : '' ?>"
              class="btn btn-pt btn-pt-primary btn-sm px-3 py-2 d-inline-flex align-items-center gap-1 text-label-sm text-nowrap">
        <span class="material-symbols-outlined text-body-md">add</span>
        <span>Tambah Barang</span>
      </button>
    </div>
  </div>

  <!-- PRODUCTS TABLE -->
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 text-body-sm">
      <thead class="bg-surface text-mono-sm text-uppercase text-charcoal">
        <tr>
          <th class="py-3 px-3">Barang &amp; Foto (Depan/Hover)</th>
          <th class="py-3 px-3">SKU</th>
          <?php if (! $isSingleCategory): ?>
            <th class="py-3 px-3">Kategori &amp; Gaya</th>
          <?php else: ?>
            <th class="py-3 px-3 d-none">Kategori</th>
          <?php endif; ?>
          <th class="py-3 px-3">Gaya / Ukuran &amp; Kondisi</th>
          <th class="py-3 px-3">Harga (IDR)</th>
          <th class="py-3 px-3">Status</th>
          <th class="py-3 px-3 text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($items)): ?>
          <tr>
            <td colspan="<?= esc((string) $colCount) ?>" class="py-5 px-3 text-center">
              <?php if ($isSingleCategory && ($filters['q'] ?? '') === '' && ($filters['status'] ?? 'all') === 'all'): ?>
                <div class="text-mono-sm text-gray-pt mb-3">
                  Belum ada barang di kategori <strong><?= esc($activeCategory['name']) ?></strong>.
                </div>
                <button type="button"
                        class="btn btn-pt btn-pt-primary btn-sm px-4 py-2 text-label-sm"
                        onclick="document.getElementById('btn-open-create-product').click();">
                  Tambah barang di <?= esc($activeCategory['name']) ?>
                </button>
              <?php else: ?>
                <div class="text-mono-sm text-gray-pt">
                  Tidak ada barang yang cocok dengan filter saat ini.
                </div>
              <?php endif; ?>
            </td>
          </tr>
        <?php endif; ?>

        <?php foreach ($items as $item): ?>
          <?php
          $itemId    = (int) $item['id'];
          $frontUrl  = item_image_url($item['image_front'] ?? null);
          $hoverUrl  = item_image_url(! empty($item['image_hover']) ? $item['image_hover'] : ($item['image_front'] ?? null));
          $status    = (string) $item['status'];
          $inOrder   = isset($orderedItemIds[$itemId]);
          $canDelete = ! $inOrder && $status !== ItemModel::STATUS_BOOKED;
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
                    Ukuran <?= esc($item['size']) ?> · <?= esc($item['garment_type']) ?>
                  </div>
                </div>
              </div>
            </td>
            <td class="py-3 px-3 font-mono-pt text-mono-sm fw-bold text-charcoal text-nowrap"><?= esc($item['sku']) ?></td>
            <?php if (! $isSingleCategory): ?>
              <td class="py-3 px-3">
                <span class="badge rounded-0 bg-charcoal text-white font-mono-pt text-mono-sm text-uppercase"><?= esc($item['category_name'] ?? '-') ?></span>
                <div class="text-gray-pt text-mono-sm mt-1"><?= esc(ItemModel::styleLabel($item['style'])) ?></div>
              </td>
            <?php endif; ?>
            <td class="py-3 px-3">
              <?php if ($isSingleCategory): ?>
                <div class="text-mono-sm fw-semibold text-charcoal"><?= esc(ItemModel::styleLabel($item['style'])) ?></div>
              <?php endif; ?>
              <div class="text-mono-sm text-charcoal">
                L/Dada: <?= ! empty($item['measure_chest_cm']) ? esc((string) $item['measure_chest_cm']) . 'cm' : '-' ?>
                · Pjg: <?= ! empty($item['measure_length_cm']) ? esc((string) $item['measure_length_cm']) . 'cm' : '-' ?>
                <?php if (! empty($item['measure_shoulder_cm'])): ?>
                  · Bahu: <?= esc((string) $item['measure_shoulder_cm']) ?>cm
                <?php endif; ?>
              </div>
              <div class="text-gray-pt text-body-sm"><?= esc(ItemModel::conditionLabel($item['condition_grade'])) ?></div>
            </td>
            <td class="py-3 px-3 font-mono-pt fw-bold text-charcoal text-nowrap"><?= esc(rupiah((int) $item['price'])) ?></td>
            <td class="py-3 px-3 text-nowrap">
              <?php if ($status === ItemModel::STATUS_SOLD): ?>
                <span class="pt-badge pt-badge-sold">Terjual</span>
              <?php elseif ($status === ItemModel::STATUS_BOOKED): ?>
                <span class="pt-badge pt-badge-booked">Booked</span>
              <?php else: ?>
                <span class="pt-badge pt-badge-available">Tersedia</span>
              <?php endif; ?>
            </td>
            <td class="py-3 px-3 text-end text-nowrap">
              <div class="d-inline-flex align-items-center gap-2">
                <button type="button" data-edit-product="<?= $itemId ?>" class="btn btn-pt btn-pt-icon bg-white" title="Edit barang" aria-label="Edit <?= esc($item['name']) ?>">
                  <span class="material-symbols-outlined text-body-md">edit</span>
                </button>
                <button type="button"
                        data-delete-product="<?= $itemId ?>"
                        data-delete-name="<?= esc($item['name']) ?>"
                        data-delete-blocked="<?= $canDelete ? '0' : '1' ?>"
                        data-delete-reason="<?= $status === ItemModel::STATUS_BOOKED ? 'Barang sedang dikunci (booked) dalam sesi checkout.' : ($inOrder ? 'Barang tercatat di riwayat pesanan. Simpan sebagai arsip barang terjual.' : '') ?>"
                        class="btn btn-pt btn-pt-icon <?= $canDelete ? 'bg-white' : 'bg-surface opacity-50' ?>"
                        title="<?= $canDelete ? 'Hapus barang' : 'Tidak dapat dihapus' ?>"
                        aria-label="Hapus <?= esc($item['name']) ?>">
                  <span class="material-symbols-outlined text-body-md">delete</span>
                </button>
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
      <span>Halaman <?= esc((string) $pager->getCurrentPage()) ?> dari <?= esc((string) $pager->getPageCount()) ?></span>
      <nav aria-label="Paginasi produk" class="pagination pagination-sm mb-0">
        <?= $pager->links() ?>
      </nav>
    </div>
  <?php endif; ?>

</section>

<!-- SHARED MODAL: ADD / EDIT 1-OF-1 PRODUCT -->
<div class="modal fade" id="product-form-modal" tabindex="-1" aria-labelledby="product-modal-title" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered">
    <div class="modal-content rounded-0 border border-2 border-charcoal bg-white">

      <div class="modal-header border-bottom border-charcoal-soft px-4 py-3">
        <div>
          <div class="d-inline-block bg-charcoal text-accent text-mono-sm px-2 py-1 text-uppercase mb-1">
            Kurasi Vault 1-of-1
          </div>
          <h2 id="product-modal-title" class="modal-title text-headline-sm text-uppercase text-charcoal mb-0">
            Tambah Barang 1-of-1
          </h2>
        </div>
        <button type="button" id="btn-close-product-modal" data-bs-dismiss="modal" class="btn btn-pt btn-pt-icon bg-surface" aria-label="Tutup modal">
          <span class="material-symbols-outlined text-body-lg">close</span>
        </button>
      </div>

      <div class="modal-body p-4">
        <div id="product-form-banner-error" role="alert" class="d-none alert rounded-0 bg-surface border border-2 border-charcoal text-mono-sm text-charcoal mb-3"></div>

        <div id="product-locked-warning" role="alert" class="d-none alert rounded-0 bg-accent bg-opacity-25 border border-2 border-charcoal text-mono-sm text-charcoal mb-3">
          <strong>Field Kritis Dikunci:</strong> Barang ini berstatus <em>booked</em> atau <em>sold</em>. Harga, ukuran, kategori, SKU, dan kondisi dikunci agar riwayat transaksi tetap konsisten. Kamu tetap dapat mengubah nama, deskripsi, dan foto.
        </div>

        <form id="admin-product-form" method="POST" enctype="multipart/form-data" class="d-flex flex-column gap-4">
          <?= csrf_field() ?>
          <input type="hidden" name="return_to" value="<?= esc($currentReturnTo) ?>">

          <!-- STEP 1: CATEGORY SELECTOR (ALWAYS FIRST) -->
          <div class="bg-surface border border-2 border-charcoal p-3">
            <label for="form-category" class="form-label text-mono-sm text-uppercase text-charcoal fw-bold mb-1">
              1. Pilih Kategori Terlebih Dahulu *
            </label>
            <select id="form-category" name="category_id" class="form-select bg-white text-body-sm rounded-0" required>
              <option value="">-- Pilih kategori produk --</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= esc((string) $cat['id']) ?>" data-cat-slug="<?= esc($cat['slug']) ?>">
                  <?= esc($cat['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <div id="form-category-hint" class="form-text text-mono-sm text-gray-pt mt-1">
              Pilihan jenis pakaian, ukuran, dan kolom pengukuran akan menyesuaikan kategori yang dipilih.
            </div>
            <div class="invalid-feedback text-mono-sm d-none" data-field-error="category_id"></div>
          </div>

          <!-- REST OF FORM (DISABLED UNTIL CATEGORY SELECTED ON CREATE) -->
          <fieldset id="product-form-fields" class="d-flex flex-column gap-4 border-0 p-0 m-0">

            <!-- PHOTO UPLOADS & PREVIEWS -->
            <div>
              <label class="form-label text-label-md fw-bold text-uppercase text-charcoal mb-2">
                Foto Produk (JPG, PNG, WEBP · maks. 2 MB per file · otomatis resize maks. 1200px)
              </label>
              <div class="row g-3">
                <div class="col-12 col-sm-4">
                  <div class="border border-charcoal-soft p-3 bg-surface h-100 d-flex flex-column gap-2">
                    <label for="form-image-front" class="form-label text-mono-sm text-uppercase text-charcoal fw-bold mb-0">
                      Foto Depan <span id="front-required-star">*</span>
                    </label>
                    <div class="bg-white border border-charcoal-soft d-flex align-items-center justify-content-center overflow-hidden" style="height: 120px;">
                      <img id="preview-image-front" src="" alt="Preview foto depan" class="w-100 h-100 object-fit-cover d-none">
                      <span id="placeholder-image-front" class="text-mono-sm text-gray-pt">Belum ada</span>
                    </div>
                    <input type="file" id="form-image-front" name="image_front" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm rounded-0">
                    <div class="invalid-feedback text-mono-sm d-none" data-field-error="image_front"></div>
                  </div>
                </div>

                <div class="col-12 col-sm-4">
                  <div class="border border-charcoal-soft p-3 bg-surface h-100 d-flex flex-column gap-2">
                    <label for="form-image-hover" class="form-label text-mono-sm text-uppercase text-charcoal fw-bold mb-0">
                      Foto Hover (Opsional)
                    </label>
                    <div class="bg-white border border-charcoal-soft d-flex align-items-center justify-content-center overflow-hidden" style="height: 120px;">
                      <img id="preview-image-hover" src="" alt="Preview foto hover" class="w-100 h-100 object-fit-cover d-none">
                      <span id="placeholder-image-hover" class="text-mono-sm text-gray-pt">Belum ada</span>
                    </div>
                    <input type="file" id="form-image-hover" name="image_hover" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm rounded-0">
                    <div class="invalid-feedback text-mono-sm d-none" data-field-error="image_hover"></div>
                  </div>
                </div>

                <div class="col-12 col-sm-4">
                  <div class="border border-charcoal-soft p-3 bg-surface h-100 d-flex flex-column gap-2">
                    <label for="form-extra-images" class="form-label text-mono-sm text-uppercase text-charcoal fw-bold mb-0">
                      Foto Ekstra (Maks. 4)
                    </label>
                    <div id="existing-extra-previews" class="d-flex flex-wrap gap-1"></div>
                    <div id="new-extra-previews" class="d-flex flex-wrap gap-1"></div>
                    <input type="file" id="form-extra-images" name="extra_images[]" multiple accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm rounded-0 mt-auto">
                    <div class="invalid-feedback text-mono-sm d-none" data-field-error="extra_images"></div>
                  </div>
                </div>
              </div>
            </div>

            <!-- NAME & SKU -->
            <div class="row g-3">
              <div class="col-12 col-sm-8">
                <label for="form-item-name" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                  Nama Produk *
                </label>
                <input type="text" id="form-item-name" name="name" placeholder="cth. Deconstructed Plaid Shacket" class="form-control bg-surface text-body-sm rounded-0" required>
                <div class="invalid-feedback text-mono-sm d-none" data-field-error="name"></div>
              </div>
              <div class="col-12 col-sm-4">
                <label for="form-item-sku" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                  SKU (Auto jika kosong)
                </label>
                <input type="text" id="form-item-sku" name="sku" placeholder="<?= esc($suggestedSku) ?>" class="form-control bg-surface font-mono-pt text-body-sm text-uppercase rounded-0" data-lockable>
                <div class="invalid-feedback text-mono-sm d-none" data-field-error="sku"></div>
              </div>
            </div>

            <!-- STYLE, GARMENT TYPE, SIZE -->
            <div class="row g-3">
              <div class="col-12 col-sm-4">
                <label for="form-style" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                  Gaya (Style) *
                </label>
                <select id="form-style" name="style" class="form-select bg-surface text-body-sm rounded-0" data-lockable>
                  <?php foreach (ItemModel::STYLES as $sKey => $sLabel): ?>
                    <option value="<?= esc($sKey) ?>"><?= esc($sLabel) ?></option>
                  <?php endforeach; ?>
                </select>
                <div class="invalid-feedback text-mono-sm d-none" data-field-error="style"></div>
              </div>

              <div class="col-12 col-sm-4">
                <label for="form-garment-type" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                  Jenis Pakaian *
                </label>
                <select id="form-garment-type" name="garment_type" class="form-select bg-surface text-body-sm rounded-0" data-lockable></select>
                <div class="invalid-feedback text-mono-sm d-none" data-field-error="garment_type"></div>
              </div>

              <div class="col-12 col-sm-4">
                <label for="form-size" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                  Ukuran *
                </label>
                <select id="form-size" name="size" class="form-select bg-surface text-body-sm rounded-0" data-lockable></select>
                <input type="text"
                       id="form-size-custom"
                       name="size_custom"
                       maxlength="30"
                       placeholder="cth. 38 / 25cm / M–L"
                       class="form-control form-control-sm bg-white text-body-sm rounded-0 mt-2 d-none"
                       data-lockable>
                <div class="invalid-feedback text-mono-sm d-none" data-field-error="size"></div>
              </div>
            </div>

            <!-- PRICE & CONDITION GRADE -->
            <div class="row g-3">
              <div class="col-12 col-sm-6">
                <label for="form-price-display" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                  Harga (Rupiah, min. Rp 1.000) *
                </label>
                <div class="input-group">
                  <span class="input-group-text bg-white border-charcoal-soft rounded-0 font-mono-pt text-body-sm">Rp</span>
                  <input type="text"
                         id="form-price-display"
                         inputmode="numeric"
                         placeholder="cth. 185.000"
                         class="form-control bg-surface font-mono-pt text-body-sm rounded-0"
                         data-lockable
                         required>
                  <input type="hidden" id="form-price" name="price" value="">
                </div>
                <div class="invalid-feedback text-mono-sm d-none" data-field-error="price"></div>
              </div>

              <div class="col-12 col-sm-6">
                <label for="form-condition-grade" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                  Kondisi *
                </label>
                <select id="form-condition-grade" name="condition_grade" class="form-select bg-surface text-body-sm rounded-0" data-lockable>
                  <?php foreach (ItemModel::CONDITION_LABELS as $cKey => $cLabel): ?>
                    <option value="<?= esc($cKey) ?>"><?= esc($cLabel) ?></option>
                  <?php endforeach; ?>
                </select>
                <div class="invalid-feedback text-mono-sm d-none" data-field-error="condition_grade"></div>
              </div>
            </div>

            <!-- DYNAMIC MEASUREMENTS (ADAPTS PER CATEGORY) -->
            <div id="measurements-row" class="row g-3">
              <div class="col-12 col-sm-4" data-measure-wrap="chest">
                <label for="form-measure-chest" id="label-measure-chest" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                  Lebar Dada (cm)
                </label>
                <input type="number" id="form-measure-chest" name="measure_chest_cm" min="1" max="299" placeholder="cth. 62" class="form-control bg-surface text-body-sm rounded-0" data-lockable>
                <div class="invalid-feedback text-mono-sm d-none" data-field-error="measure_chest_cm"></div>
              </div>

              <div class="col-12 col-sm-4" data-measure-wrap="length">
                <label for="form-measure-length" id="label-measure-length" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                  Panjang Badan (cm)
                </label>
                <input type="number" id="form-measure-length" name="measure_length_cm" min="1" max="299" placeholder="cth. 74" class="form-control bg-surface text-body-sm rounded-0" data-lockable>
                <div class="invalid-feedback text-mono-sm d-none" data-field-error="measure_length_cm"></div>
              </div>

              <div class="col-12 col-sm-4" data-measure-wrap="shoulder">
                <label for="form-measure-shoulder" id="label-measure-shoulder" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                  Lebar Bahu (cm)
                </label>
                <input type="number" id="form-measure-shoulder" name="measure_shoulder_cm" min="1" max="299" placeholder="cth. 54" class="form-control bg-surface text-body-sm rounded-0" data-lockable>
                <div class="invalid-feedback text-mono-sm d-none" data-field-error="measure_shoulder_cm"></div>
              </div>
            </div>

            <!-- DESCRIPTION & CONDITION NOTE -->
            <div class="row g-3">
              <div class="col-12 col-sm-6">
                <label for="form-description" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                  Deskripsi Singkat (Opsional)
                </label>
                <textarea id="form-description" name="description" rows="2" placeholder="Potongan oversized berbahan katun tebal." class="form-control bg-surface text-body-sm rounded-0"></textarea>
                <div class="invalid-feedback text-mono-sm d-none" data-field-error="description"></div>
              </div>
              <div class="col-12 col-sm-6">
                <label for="form-condition-note" class="form-label text-mono-sm text-uppercase text-charcoal mb-1">
                  Catatan Kondisi Kurator *
                </label>
                <textarea id="form-condition-note" name="condition_note" rows="2" placeholder="Tidak ada noda, jahitan rapi, sudah disteril." class="form-control bg-surface text-body-sm rounded-0" data-lockable required></textarea>
                <div class="invalid-feedback text-mono-sm d-none" data-field-error="condition_note"></div>
              </div>
            </div>

            <div class="pt-3 border-top border-charcoal-soft d-flex flex-column flex-sm-row justify-content-end gap-2">
              <button type="button" id="btn-cancel-product-modal" data-bs-dismiss="modal" class="btn btn-pt btn-pt-outline px-4 py-2 text-label-sm">
                Batal
              </button>
              <button type="submit" id="btn-submit-product" class="btn btn-pt btn-pt-primary px-4 py-2 text-label-sm d-inline-flex align-items-center justify-content-center gap-2">
                <span class="material-symbols-outlined text-body-md">save</span>
                <span id="btn-submit-product-label">Simpan Barang (1 Stok)</span>
              </button>
            </div>
          </fieldset>

        </form>
      </div>

    </div>
  </div>
</div>

<!-- DELETE CONFIRMATION MODAL -->
<div class="modal fade" id="delete-product-modal" tabindex="-1" aria-labelledby="delete-modal-title" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content rounded-0 border border-2 border-charcoal bg-white">
      <div class="modal-header border-bottom border-charcoal-soft px-4 py-3">
        <h2 id="delete-modal-title" class="modal-title text-headline-sm text-uppercase text-charcoal mb-0">
          Konfirmasi Hapus Barang
        </h2>
        <button type="button" class="btn-close rounded-0" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body p-4">
        <p id="delete-modal-message" class="text-body-sm text-charcoal mb-0"></p>
        <div id="delete-modal-blocked-note" class="d-none alert rounded-0 bg-surface border border-2 border-charcoal text-mono-sm text-charcoal mt-3 mb-0"></div>
      </div>
      <div class="modal-footer border-top border-charcoal-soft px-4 py-3 gap-2">
        <button type="button" class="btn btn-pt btn-pt-outline btn-sm px-3 py-2 text-label-sm" data-bs-dismiss="modal">Batal</button>
        <form id="delete-product-form" method="POST" class="d-inline m-0">
          <?= csrf_field() ?>
          <input type="hidden" name="return_to" value="<?= esc($currentReturnTo) ?>">
          <button type="submit" id="delete-modal-confirm-btn" class="btn btn-pt btn-pt-primary btn-sm px-4 py-2 text-label-sm">
            Ya, Hapus Permanen
          </button>
        </form>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
  (function () {
    const categoryRulesMap = <?= json_encode($categoryRulesMap, JSON_UNESCAPED_UNICODE) ?>;
    const suggestedSku = <?= json_encode($suggestedSku) ?>;
    const returnToUrl = <?= json_encode($currentReturnTo) ?>;
    const baseProductsUrl = <?= json_encode(site_url('admin/products')) ?>;

    const modalEl = document.getElementById('product-form-modal');
    const form = document.getElementById('admin-product-form');
    const fieldset = document.getElementById('product-form-fields');
    const titleEl = document.getElementById('product-modal-title');
    const submitLabelEl = document.getElementById('btn-submit-product-label');
    const submitBtn = document.getElementById('btn-submit-product');
    const bannerErr = document.getElementById('product-form-banner-error');
    const lockedWarning = document.getElementById('product-locked-warning');
    const frontRequiredStar = document.getElementById('front-required-star');

    const catSelect = document.getElementById('form-category');
    const garmentSelect = document.getElementById('form-garment-type');
    const sizeSelect = document.getElementById('form-size');
    const sizeCustomInput = document.getElementById('form-size-custom');
    const priceDisplayInput = document.getElementById('form-price-display');
    const priceHiddenInput = document.getElementById('form-price');

    const frontInput = document.getElementById('form-image-front');
    const hoverInput = document.getElementById('form-image-hover');
    const extraInput = document.getElementById('form-extra-images');
    const existingExtraWrap = document.getElementById('existing-extra-previews');
    const newExtraWrap = document.getElementById('new-extra-previews');

    const deleteModalEl = document.getElementById('delete-product-modal');
    const deleteForm = document.getElementById('delete-product-form');
    const deleteMsg = document.getElementById('delete-modal-message');
    const deleteBlockedNote = document.getElementById('delete-modal-blocked-note');
    const deleteConfirmBtn = document.getElementById('delete-modal-confirm-btn');

    let currentActionUrl = baseProductsUrl;
    let isLockedEdit = false;
    let removedExtraPaths = [];

    function formatThousands(digits) {
      const clean = String(digits || '').replace(/\D+/g, '');
      if (!clean) return '';
      return clean.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function syncPriceHidden() {
      if (!priceDisplayInput || !priceHiddenInput) return;
      const digits = priceDisplayInput.value.replace(/\D+/g, '');
      priceHiddenInput.value = digits;
      priceDisplayInput.value = formatThousands(digits);
    }

    if (priceDisplayInput) {
      priceDisplayInput.addEventListener('input', syncPriceHidden);
    }

    function setPreview(imgId, placeholderId, url) {
      const img = document.getElementById(imgId);
      const ph = document.getElementById(placeholderId);
      if (!img || !ph) return;
      if (url) {
        img.src = url;
        img.classList.remove('d-none');
        ph.classList.add('d-none');
      } else {
        img.src = '';
        img.classList.add('d-none');
        ph.classList.remove('d-none');
      }
    }

    if (frontInput) {
      frontInput.addEventListener('change', function () {
        const f = frontInput.files && frontInput.files[0];
        if (f) setPreview('preview-image-front', 'placeholder-image-front', URL.createObjectURL(f));
      });
    }
    if (hoverInput) {
      hoverInput.addEventListener('change', function () {
        const f = hoverInput.files && hoverInput.files[0];
        if (f) setPreview('preview-image-hover', 'placeholder-image-hover', URL.createObjectURL(f));
      });
    }
    if (extraInput && newExtraWrap) {
      extraInput.addEventListener('change', function () {
        newExtraWrap.innerHTML = '';
        Array.from(extraInput.files || []).slice(0, 4).forEach(function (file) {
          const img = document.createElement('img');
          img.src = URL.createObjectURL(file);
          img.alt = 'Preview ekstra';
          img.className = 'object-fit-cover border border-charcoal bg-white';
          img.style.width = '48px';
          img.style.height = '48px';
          newExtraWrap.appendChild(img);
        });
      });
    }

    function renderExistingExtras(extraList) {
      if (!existingExtraWrap) return;
      existingExtraWrap.innerHTML = '';
      removedExtraPaths = [];
      (extraList || []).forEach(function (ex) {
        const wrap = document.createElement('div');
        wrap.className = 'position-relative';
        const img = document.createElement('img');
        img.src = ex.url;
        img.alt = 'Foto ekstra';
        img.className = 'object-fit-cover border border-charcoal bg-white';
        img.style.width = '48px';
        img.style.height = '48px';

        const rmBtn = document.createElement('button');
        rmBtn.type = 'button';
        rmBtn.textContent = '×';
        rmBtn.title = 'Hapus foto ekstra';
        rmBtn.className = 'btn btn-sm p-0 bg-charcoal text-white rounded-0 position-absolute top-0 end-0 lh-1';
        rmBtn.style.width = '18px';
        rmBtn.style.height = '18px';
        rmBtn.addEventListener('click', function () {
          removedExtraPaths.push(ex.path);
          wrap.remove();
        });

        wrap.appendChild(img);
        wrap.appendChild(rmBtn);
        existingExtraWrap.appendChild(wrap);
      });
    }

    function toggleCustomSizeInput(rule) {
      if (!sizeSelect || !sizeCustomInput) return;
      const showCustom = rule && rule.allow_custom_size && sizeSelect.value === '__custom__';
      sizeCustomInput.classList.toggle('d-none', !showCustom);
      if (!showCustom) sizeCustomInput.value = '';
    }

    function applyCategoryRules(categoryId, presetItem) {
      const rule = categoryId ? categoryRulesMap[String(categoryId)] : null;
      const hasCat = Boolean(rule);

      if (fieldset) {
        fieldset.disabled = !hasCat;
      }

      if (!hasCat) {
        garmentSelect.innerHTML = '';
        sizeSelect.innerHTML = '';
        sizeCustomInput.classList.add('d-none');
        return;
      }

      // Garment types
      const prevGarment = presetItem ? (presetItem.garment_type || '') : garmentSelect.value;
      garmentSelect.innerHTML = '';
      rule.garment_types.forEach(function (gt) {
        const opt = document.createElement('option');
        opt.value = gt;
        opt.textContent = gt;
        garmentSelect.appendChild(opt);
      });
      if (prevGarment && rule.garment_types.includes(prevGarment)) {
        garmentSelect.value = prevGarment;
      } else {
        garmentSelect.selectedIndex = 0;
      }

      // Sizes
      const prevSize = presetItem ? (presetItem.size || '') : sizeSelect.value;
      sizeSelect.innerHTML = '';
      rule.sizes.forEach(function (sz) {
        const opt = document.createElement('option');
        opt.value = sz;
        opt.textContent = sz;
        sizeSelect.appendChild(opt);
      });
      if (rule.allow_custom_size) {
        const customOpt = document.createElement('option');
        customOpt.value = '__custom__';
        customOpt.textContent = 'Ukuran lainnya (tulis manual)...';
        sizeSelect.appendChild(customOpt);
      }

      if (prevSize && rule.sizes.includes(prevSize)) {
        sizeSelect.value = prevSize;
        sizeCustomInput.value = '';
      } else if (prevSize && rule.allow_custom_size) {
        sizeSelect.value = '__custom__';
        sizeCustomInput.value = prevSize;
      } else {
        sizeSelect.selectedIndex = 0;
        sizeCustomInput.value = '';
      }
      toggleCustomSizeInput(rule);

      // Measurements (show/hide, relabel, and reset hidden fields)
      const measureMap = {
        chest: { wrap: 'chest', label: 'label-measure-chest', input: 'form-measure-chest' },
        length: { wrap: 'length', label: 'label-measure-length', input: 'form-measure-length' },
        shoulder: { wrap: 'shoulder', label: 'label-measure-shoulder', input: 'form-measure-shoulder' }
      };
      Object.keys(measureMap).forEach(function (key) {
        const cfg = measureMap[key];
        const wrapEl = document.querySelector('[data-measure-wrap="' + cfg.wrap + '"]');
        const labelEl = document.getElementById(cfg.label);
        const inpEl = document.getElementById(cfg.input);
        const allowedLabel = rule.measurements ? rule.measurements[key] : null;
        if (allowedLabel) {
          if (wrapEl) wrapEl.classList.remove('d-none');
          if (labelEl) labelEl.textContent = allowedLabel;
        } else {
          if (wrapEl) wrapEl.classList.add('d-none');
          if (inpEl && !isLockedEdit) inpEl.value = '';
        }
      });
    }

    function applyLockState(locked) {
      isLockedEdit = locked;
      if (lockedWarning) lockedWarning.classList.toggle('d-none', !locked);
      if (catSelect) catSelect.disabled = locked;
      if (form) {
        form.querySelectorAll('[data-lockable]').forEach(function (el) {
          el.disabled = locked;
        });
      }
    }

    if (catSelect) {
      catSelect.addEventListener('change', function () {
        applyCategoryRules(catSelect.value, null);
      });
    }

    if (sizeSelect) {
      sizeSelect.addEventListener('change', function () {
        const rule = categoryRulesMap[String(catSelect.value)];
        toggleCustomSizeInput(rule);
      });
    }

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
          const inp = field === 'price'
            ? priceDisplayInput
            : form.querySelector('[name="' + field + '"], [name="' + field + '[]"]');
          if (inp) inp.classList.add('is-invalid');
        }
      });
    }

    function openCreateModal() {
      clearErrors();
      form.reset();
      applyLockState(false);
      renderExistingExtras([]);
      if (newExtraWrap) newExtraWrap.innerHTML = '';
      setPreview('preview-image-front', 'placeholder-image-front', '');
      setPreview('preview-image-hover', 'placeholder-image-hover', '');
      priceDisplayInput.value = '';
      priceHiddenInput.value = '';

      currentActionUrl = baseProductsUrl;
      titleEl.textContent = 'Tambah Barang 1-of-1';
      submitLabelEl.textContent = 'Simpan Barang (1 Stok)';
      document.getElementById('form-item-sku').value = suggestedSku;
      if (frontRequiredStar) frontRequiredStar.classList.remove('d-none');
      if (frontInput) frontInput.required = true;

      const createBtn = document.getElementById('btn-open-create-product');
      const preselectId = createBtn ? (createBtn.getAttribute('data-preselect-category') || '') : '';
      catSelect.value = preselectId;
      applyCategoryRules(preselectId, null);

      window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }

    async function openEditModal(id) {
      clearErrors();
      form.reset();
      if (newExtraWrap) newExtraWrap.innerHTML = '';
      try {
        const res = await fetch(baseProductsUrl + '/' + id + '/json', {
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        if (data.csrf) window.syncAdminCsrf(data.csrf);
        if (!data.ok || !data.item) {
          window.showAdminToast(data.message || 'Gagal memuat data barang.');
          return;
        }
        const item = data.item;
        currentActionUrl = baseProductsUrl + '/' + id + '/update';
        titleEl.textContent = 'Edit Barang (' + item.sku + ')';
        submitLabelEl.textContent = 'Simpan Perubahan';

        catSelect.value = String(item.category_id || '');
        applyLockState(false);
        applyCategoryRules(item.category_id, item);

        document.getElementById('form-item-name').value = item.name || '';
        document.getElementById('form-item-sku').value = item.sku || '';
        document.getElementById('form-style').value = item.style || 'oversize';
        priceDisplayInput.value = formatThousands(item.price || '');
        priceHiddenInput.value = String(item.price || '');
        document.getElementById('form-condition-grade').value = item.condition_grade || 'great';
        document.getElementById('form-measure-chest').value = item.measure_chest_cm || '';
        document.getElementById('form-measure-length').value = item.measure_length_cm || '';
        document.getElementById('form-measure-shoulder').value = item.measure_shoulder_cm || '';
        document.getElementById('form-description').value = item.description || '';
        document.getElementById('form-condition-note').value = item.condition_note || '';

        setPreview('preview-image-front', 'placeholder-image-front', item.front_url || '');
        setPreview('preview-image-hover', 'placeholder-image-hover', item.hover_url || '');
        renderExistingExtras(item.extra_list || []);

        if (frontRequiredStar) frontRequiredStar.classList.add('d-none');
        if (frontInput) frontInput.required = false;

        applyLockState(Boolean(item.is_locked));
        window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
      } catch (err) {
        window.showAdminToast('Terjadi kesalahan saat memuat detail barang.');
      }
    }

    const createBtn = document.getElementById('btn-open-create-product');
    if (createBtn) createBtn.addEventListener('click', openCreateModal);

    document.querySelectorAll('[data-edit-product]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        openEditModal(Number(btn.getAttribute('data-edit-product')));
      });
    });

    document.querySelectorAll('[data-delete-product]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const id = btn.getAttribute('data-delete-product');
        const name = btn.getAttribute('data-delete-name') || 'barang ini';
        const isBlocked = btn.getAttribute('data-delete-blocked') === '1';
        const reason = btn.getAttribute('data-delete-reason') || '';

        if (deleteMsg) {
          deleteMsg.textContent = 'Apakah kamu yakin ingin menghapus permanen "' + name + '" beserta file fotonya?';
        }
        if (deleteForm) {
          deleteForm.action = baseProductsUrl + '/' + id + '/delete';
        }
        if (deleteBlockedNote) {
          deleteBlockedNote.textContent = reason;
          deleteBlockedNote.classList.toggle('d-none', !isBlocked);
        }
        if (deleteConfirmBtn) {
          deleteConfirmBtn.disabled = isBlocked;
        }
        window.bootstrap.Modal.getOrCreateInstance(deleteModalEl).show();
      });
    });

    if (form) {
      form.addEventListener('submit', async function (e) {
        e.preventDefault();
        clearErrors();
        syncPriceHidden();
        submitBtn.disabled = true;

        try {
          const fd = new FormData(form);
          removedExtraPaths.forEach(function (p) {
            fd.append('remove_extra_images[]', p);
          });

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
            showFieldErrors(data.errors || {}, data.message || 'Validasi gagal.');
            submitBtn.disabled = false;
            return;
          }

          window.showAdminToast(data.message || 'Tersimpan!');
          window.bootstrap.Modal.getOrCreateInstance(modalEl).hide();
          setTimeout(function () {
            window.location.href = returnToUrl;
          }, 400);
        } catch (err) {
          showFieldErrors({}, 'Tidak dapat menyimpan barang. Periksa kembali isian kamu.');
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
