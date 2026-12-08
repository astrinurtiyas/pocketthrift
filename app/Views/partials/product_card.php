<?php
/**
 * Shared 1-of-1 Product Card partial.
 * Expects $item (array from ItemModel).
 * Width is controlled by parent (grid col or carousel wrapper).
 */

use App\Models\ItemModel;

$itemId     = (int) ($item['id'] ?? 0);
$status     = $item['status'] ?? ItemModel::STATUS_AVAILABLE;
$isSold     = $status === ItemModel::STATUS_SOLD;
$isBooked   = $status === ItemModel::STATUS_BOOKED;
$frontImage = item_image_url($item['image_front'] ?? null);
$hoverImage = item_image_url(! empty($item['image_hover']) ? $item['image_hover'] : ($item['image_front'] ?? null));
$itemUrl    = site_url('item/' . ($item['slug'] ?? ''));
$styleLabel = ItemModel::styleLabel((string) ($item['style'] ?? ''));
$condLabel  = ItemModel::conditionLabel((string) ($item['condition_grade'] ?? ''));
$priceInt   = (int) ($item['price'] ?? 0);

$bookedMinutesLeft = null;
if ($isBooked && ! empty($item['booked_until'])) {
    $diff = strtotime((string) $item['booked_until']) - time();
    if ($diff > 0) {
        $bookedMinutesLeft = (int) ceil($diff / 60);
    }
}
?>
<?php if ($isSold): ?>
  <article class="product-card pt-card pt-card-sold w-100 h-100 d-flex flex-column position-relative" data-item-id="<?= $itemId ?>" data-status="sold">
    <a href="<?= esc($itemUrl) ?>" class="pt-photo d-block w-100 border-bottom border-charcoal-soft text-decoration-none">
      <img src="<?= esc($frontImage) ?>" alt="<?= esc($item['name']) ?> — Koleksi 1-of-1 terjual" width="600" height="800" loading="lazy">

      <!-- POCKETTHRIFT "TERJUAL" STAMP OVERLAY -->
      <div class="position-absolute top-0 start-0 end-0 bottom-0 d-flex align-items-center justify-content-center p-3" style="background-color: rgba(20, 20, 20, 0.35);">
        <div class="pt-stamp text-center">
          TERJUAL
        </div>
      </div>
    </a>

    <div class="p-3 d-flex flex-column flex-grow-1 justify-content-between bg-white">
      <div>
        <div class="d-flex align-items-center justify-content-between text-gray-pt text-mono-sm mb-1 text-uppercase">
          <span class="fw-bold text-charcoal">Ukuran <?= esc($item['size']) ?> · <?= esc($item['sku'] ?? '') ?></span>
          <span class="text-decoration-line-through">1/1</span>
        </div>
        <h3 class="text-headline-sm text-uppercase text-charcoal mb-1 text-truncate">
          <a href="<?= esc($itemUrl) ?>" class="text-decoration-none text-charcoal"><?= esc($item['name']) ?></a>
        </h3>
        <p class="text-body-sm text-gray-pt text-truncate mb-0"><?= esc($item['description'] ?? 'Sudah diambil pembeli pertama') ?></p>
      </div>

      <div class="mt-3 pt-2 border-top border-charcoal-soft d-flex align-items-center justify-content-between gap-2">
        <div>
          <span class="font-mono-pt text-body-lg text-gray-pt text-decoration-line-through d-block"><?= esc(rupiah($priceInt)) ?></span>
          <span class="text-mono-sm text-gray-pt text-uppercase">Diambil Pembeli Pertama</span>
        </div>
        <span class="pt-badge pt-badge-sold">
          Habis
        </span>
      </div>
    </div>
  </article>

<?php elseif ($isBooked): ?>
  <article class="product-card pt-card pt-group w-100 h-100 d-flex flex-column position-relative" data-item-id="<?= $itemId ?>" data-status="booked">
    <div class="pt-photo w-100 border-bottom border-charcoal-soft">
      <a href="<?= esc($itemUrl) ?>" class="d-block w-100 h-100">
        <img src="<?= esc($frontImage) ?>" alt="<?= esc($item['name']) ?> tampak depan" width="600" height="800" loading="lazy">
        <img src="<?= esc($hoverImage) ?>" alt="<?= esc($item['name']) ?> tampak alternatif" width="600" height="800" loading="lazy" class="pt-photo-hover">
      </a>

      <!-- GRAY BOOKED BADGE -->
      <div class="position-absolute top-0 start-0 p-2 z-1 pe-none">
        <span class="pt-badge pt-badge-booked">
          <span class="material-symbols-outlined text-body-sm">schedule</span>
          <span>Dibooking<?= $bookedMinutesLeft !== null ? ' (' . $bookedMinutesLeft . 'm Lagi)' : '' ?></span>
        </span>
      </div>

      <button type="button"
              data-wishlist-btn
              data-item-id="<?= $itemId ?>"
              aria-pressed="false"
              aria-label="Simpan <?= esc($item['name']) ?> ke wishlist"
              class="btn btn-pt btn-pt-icon bg-white position-absolute top-0 end-0 m-2 z-1">
        <span class="material-symbols-outlined text-body-sm">favorite</span>
      </button>

      <div class="position-absolute top-0 start-0 end-0 bottom-0 pe-none" style="background-color: rgba(20, 20, 20, 0.08);"></div>
    </div>

    <div class="p-3 d-flex flex-column flex-grow-1 justify-content-between bg-white">
      <div>
        <div class="d-flex align-items-center justify-content-between text-gray-pt text-mono-sm mb-1 text-uppercase">
          <span class="fw-bold text-charcoal">Ukuran <?= esc($item['size']) ?> · <?= esc($item['sku'] ?? '') ?></span>
          <span><?= esc($styleLabel) ?></span>
        </div>
        <h3 class="text-label-lg text-uppercase text-charcoal mb-1 text-truncate">
          <a href="<?= esc($itemUrl) ?>" class="text-decoration-none text-charcoal"><?= esc($item['name']) ?></a>
        </h3>
        <p class="text-body-sm text-gray-pt text-truncate mb-0"><?= esc($item['description'] ?? '') ?></p>
      </div>

      <div class="mt-3 pt-2 border-top border-charcoal-soft d-flex align-items-center justify-content-between gap-2">
        <div>
          <span class="font-mono-pt text-body-lg fw-bold text-gray-pt d-block"><?= esc(rupiah($priceInt)) ?></span>
          <span class="text-mono-sm text-gray-pt text-uppercase">Sedang Dicheckout</span>
        </div>
        <span class="pt-badge pt-badge-booked">
          Dibooking
        </span>
      </div>
    </div>
  </article>

<?php else: ?>
  <article class="product-card pt-card pt-group w-100 h-100 d-flex flex-column position-relative" data-item-id="<?= $itemId ?>" data-status="available">
    <div class="pt-photo w-100 border-bottom border-charcoal-soft bg-white">
      <a href="<?= esc($itemUrl) ?>" class="d-block w-100 h-100">
        <img src="<?= esc($frontImage) ?>" alt="<?= esc($item['name']) ?> tampak depan" width="600" height="800" loading="lazy">
        <img src="<?= esc($hoverImage) ?>" alt="<?= esc($item['name']) ?> tampak alternatif" width="600" height="800" loading="lazy" class="pt-photo-hover">
      </a>

      <!-- Scarcity Badge with Sky Blue dot -->
      <div class="position-absolute top-0 start-0 p-2 z-1 d-flex flex-column align-items-start gap-1 pe-none">
        <span class="pt-badge pt-badge-available">
          <span>Stok 1 Unit</span>
        </span>
        <?php if ($priceInt < 100000): ?>
          <span class="badge rounded-0 bg-accent text-charcoal text-label-sm text-uppercase fw-bold px-2 py-1 border border-charcoal">
            Hemat &lt; 100rb
          </span>
        <?php else: ?>
          <span class="badge rounded-0 bg-accent text-charcoal text-label-sm text-uppercase fw-bold px-2 py-1 border border-charcoal">
            Koleksi Drop 04
          </span>
        <?php endif; ?>
      </div>

      <button type="button"
              data-wishlist-btn
              data-item-id="<?= $itemId ?>"
              aria-pressed="false"
              aria-label="Simpan <?= esc($item['name']) ?> ke wishlist"
              class="btn btn-pt btn-pt-icon bg-white position-absolute top-0 end-0 m-2 z-1">
        <span class="material-symbols-outlined text-body-sm">favorite</span>
      </button>

      <?php if (! empty($item['measure_chest_cm']) && ! empty($item['measure_length_cm'])): ?>
        <div class="position-absolute bottom-0 start-0 p-2 z-1 pt-group-show pe-none">
          <span class="bg-white text-charcoal font-mono-pt text-label-sm px-2 py-1 border border-charcoal-soft">
            LD <?= esc((string) ((int) $item['measure_chest_cm'] * 2)) ?> · P <?= esc((string) $item['measure_length_cm']) ?>cm
          </span>
        </div>
      <?php endif; ?>
    </div>

    <div class="p-3 d-flex flex-column flex-grow-1 justify-content-between bg-white">
      <div>
        <div class="d-flex align-items-center justify-content-between text-gray-pt text-mono-sm mb-1 text-uppercase">
          <span>Ukuran <?= esc($item['size']) ?> · <?= esc($item['sku'] ?? '') ?></span>
          <span class="text-charcoal fw-semibold"><?= esc($styleLabel) ?></span>
        </div>
        <h3 class="text-headline-sm text-uppercase text-charcoal mb-1 text-truncate">
          <a href="<?= esc($itemUrl) ?>" class="text-decoration-none text-charcoal pt-underline"><?= esc($item['name']) ?></a>
        </h3>
        <p class="text-body-sm text-gray-pt text-truncate mb-0"><?= esc($item['description'] ?? '') ?></p>
      </div>

      <div class="mt-3 pt-2 border-top border-charcoal-soft d-flex align-items-center justify-content-between gap-2">
        <div>
          <span class="font-mono-pt text-body-lg fw-bold text-charcoal d-block"><?= esc(rupiah($priceInt)) ?></span>
          <span class="text-mono-sm text-accent fw-semibold text-uppercase">Siapa Cepat Dapat</span>
        </div>
        <a href="<?= esc($itemUrl) ?>" class="btn btn-pt btn-pt-primary btn-sm px-3 py-1 text-label-sm text-decoration-none">
          Ambil
        </a>
      </div>
    </div>
  </article>
<?php endif; ?>
