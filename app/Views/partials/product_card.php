<?php
/**
 * Shared 1-of-1 Product Card partial.
 * Expects $item (array from ItemModel).
 */

use App\Models\ItemModel;

$itemId      = (int) ($item['id'] ?? 0);
$status      = $item['status'] ?? ItemModel::STATUS_AVAILABLE;
$isSold      = $status === ItemModel::STATUS_SOLD;
$isBooked    = $status === ItemModel::STATUS_BOOKED;
$frontImage  = item_image_url($item['image_front'] ?? null);
$hoverImage  = item_image_url(! empty($item['image_hover']) ? $item['image_hover'] : ($item['image_front'] ?? null));
$itemUrl     = site_url('item/' . ($item['slug'] ?? ''));
$styleLabel  = ItemModel::styleLabel((string) ($item['style'] ?? ''));
$condLabel   = ItemModel::conditionLabel((string) ($item['condition_grade'] ?? ''));
$priceInt    = (int) ($item['price'] ?? 0);

$bookedMinutesLeft = null;
if ($isBooked && ! empty($item['booked_until'])) {
    $diff = strtotime((string) $item['booked_until']) - time();
    if ($diff > 0) {
        $bookedMinutesLeft = (int) ceil($diff / 60);
    }
}
?>
<?php if ($isSold): ?>
  <article class="product-card relative bg-pure-white border border-charcoal/30 flex flex-col opacity-70 grayscale-[35%]" data-item-id="<?= $itemId ?>" data-status="sold">
    <a href="<?= esc($itemUrl) ?>" class="relative w-full aspect-[3/4] bg-charcoal/10 overflow-hidden border-b border-charcoal/20 block">
      <img src="<?= esc($frontImage) ?>" alt="<?= esc($item['name']) ?> — Sold 1-of-1 piece" width="600" height="800" loading="lazy" class="w-full h-full object-cover">

      <!-- POCKETTHRIFT "ADOPTED / SOLD" STAMP OVERLAY -->
      <div class="absolute inset-0 bg-charcoal/40 flex items-center justify-center p-4">
        <div class="border-2 border-pure-white text-pure-white font-headline text-headline-md font-extrabold uppercase tracking-widest px-4 py-2 rotate-[-10deg] shadow-md text-center bg-charcoal/60">
          ADOPTED / SOLD
        </div>
      </div>
    </a>

    <div class="p-4 flex flex-col flex-1 justify-between bg-pure-white/70">
      <div>
        <div class="flex items-center justify-between text-charcoal/70 font-mono text-mono-sm mb-1 uppercase">
          <span class="font-bold text-charcoal">Size <?= esc($item['size']) ?> · <?= esc($item['sku'] ?? '') ?></span>
          <span class="line-through text-charcoal/60">1 of 1</span>
        </div>
        <h3 class="font-headline font-bold text-headline-sm uppercase text-charcoal/80 tracking-wide mb-1 line-clamp-1">
          <a href="<?= esc($itemUrl) ?>"><?= esc($item['name']) ?></a>
        </h3>
        <p class="text-body-sm text-charcoal/70 line-clamp-1"><?= esc($item['description'] ?? 'Adopted by First Payer') ?></p>
      </div>

      <div class="mt-4 pt-3 border-t border-charcoal/15 flex items-center justify-between">
        <div>
          <span class="font-mono text-body-lg text-charcoal/60 line-through block"><?= esc(rupiah($priceInt)) ?></span>
          <span class="font-mono text-label-sm text-charcoal/70 uppercase">Adopted by First Payer</span>
        </div>
        <span class="font-mono text-mono-sm text-charcoal/70 uppercase font-semibold border border-charcoal/30 px-2 py-0.5 bg-light-surface">
          Sold Out
        </span>
      </div>
    </div>
  </article>

<?php elseif ($isBooked): ?>
  <article class="product-card photo-swap-card group relative bg-pure-white border border-charcoal/30 flex flex-col" data-item-id="<?= $itemId ?>" data-status="booked">
    <div class="relative w-full aspect-[3/4] bg-light-surface overflow-hidden border-b border-charcoal/15">
      <a href="<?= esc($itemUrl) ?>" class="block w-full h-full">
        <img src="<?= esc($frontImage) ?>" alt="<?= esc($item['name']) ?> front view" width="600" height="800" loading="lazy" class="photo-front absolute inset-0 w-full h-full object-cover transition-opacity duration-200">
        <img src="<?= esc($hoverImage) ?>" alt="<?= esc($item['name']) ?> alternate fit view" width="600" height="800" loading="lazy" class="photo-back absolute inset-0 w-full h-full object-cover opacity-0 transition-opacity duration-200">
      </a>

      <!-- GRAY BOOKED BADGE -->
      <div class="absolute top-2.5 left-2.5 z-10 pointer-events-none">
        <span class="bg-medium-gray text-pure-white font-mono text-label-sm font-bold px-2.5 py-1 tracking-wider uppercase flex items-center gap-1 border border-charcoal/30">
          <span class="material-symbols-outlined text-body-sm">schedule</span>
          Booked<?= $bookedMinutesLeft !== null ? ' (' . $bookedMinutesLeft . 'm Left)' : '' ?>
        </span>
      </div>

      <button type="button" data-wishlist-btn data-item-id="<?= $itemId ?>" aria-pressed="false" aria-label="Save <?= esc($item['name']) ?> to wishlist" class="absolute top-2.5 right-2.5 w-8 h-8 bg-pure-white/90 hover:bg-accent border border-charcoal/20 flex items-center justify-center text-charcoal transition-colors z-10">
        <span class="material-symbols-outlined text-body-sm">favorite</span>
      </button>

      <div class="absolute inset-0 bg-charcoal/10 pointer-events-none"></div>
    </div>

    <div class="p-4 flex flex-col flex-1 justify-between bg-pure-white">
      <div>
        <div class="flex items-center justify-between text-charcoal/70 font-mono text-mono-sm mb-1 uppercase">
          <span class="font-bold text-charcoal">Size <?= esc($item['size']) ?> · <?= esc($item['sku'] ?? '') ?></span>
          <span><?= esc($styleLabel) ?></span>
        </div>
        <h3 class="font-headline font-bold text-label-lg uppercase text-charcoal tracking-wide mb-1 truncate">
          <a href="<?= esc($itemUrl) ?>"><?= esc($item['name']) ?></a>
        </h3>
        <p class="text-body-sm text-charcoal/70 line-clamp-1"><?= esc($item['description'] ?? '') ?></p>
      </div>

      <div class="mt-4 pt-3 border-t border-charcoal/15 flex items-center justify-between">
        <div>
          <span class="font-mono text-body-lg font-bold text-charcoal/70 block"><?= esc(rupiah($priceInt)) ?></span>
          <span class="font-mono text-label-sm text-charcoal/70 uppercase">In Checkout Process</span>
        </div>
        <span class="font-mono text-label-sm text-charcoal font-semibold uppercase border border-charcoal/40 px-2.5 py-1 bg-light-surface">
          Booked
        </span>
      </div>
    </div>
  </article>

<?php else: ?>
  <article class="product-card photo-swap-card group relative bg-light-surface border border-charcoal/20 hover:border-charcoal flex flex-col transition-all" data-item-id="<?= $itemId ?>" data-status="available">
    <div class="relative w-full aspect-[3/4] bg-pure-white overflow-hidden border-b border-charcoal/15">
      <a href="<?= esc($itemUrl) ?>" class="block w-full h-full">
        <img src="<?= esc($frontImage) ?>" alt="<?= esc($item['name']) ?> front view" width="600" height="800" loading="lazy" class="photo-front absolute inset-0 w-full h-full object-cover transition-opacity duration-200">
        <img src="<?= esc($hoverImage) ?>" alt="<?= esc($item['name']) ?> alternate fit view" width="600" height="800" loading="lazy" class="photo-back absolute inset-0 w-full h-full object-cover opacity-0 transition-opacity duration-200">
      </a>

      <!-- Scarcity Badge with Sky Blue dot -->
      <div class="absolute top-2.5 left-2.5 z-10 flex flex-col gap-1 pointer-events-none">
        <span class="bg-charcoal text-pure-white font-mono text-label-sm px-2 py-0.5 tracking-wider uppercase inline-flex items-center gap-1.5">
          <span class="w-1.5 h-1.5 bg-accent rounded-full"></span>
          <span>1 Unit Stock</span>
        </span>
        <?php if ($priceInt < 100000): ?>
          <span class="bg-accent text-charcoal font-headline text-label-sm font-bold px-2 py-0.5 tracking-wider uppercase">
            Under 100k Deal
          </span>
        <?php else: ?>
          <span class="bg-accent text-charcoal font-headline text-label-sm font-bold px-2 py-0.5 tracking-wider uppercase">
            Drop 04 Fresh
          </span>
        <?php endif; ?>
      </div>

      <button type="button" data-wishlist-btn data-item-id="<?= $itemId ?>" aria-pressed="false" aria-label="Save <?= esc($item['name']) ?> to wishlist" class="absolute top-2.5 right-2.5 w-8 h-8 bg-pure-white/90 hover:bg-accent border border-charcoal/20 flex items-center justify-center text-charcoal transition-colors z-10">
        <span class="material-symbols-outlined text-body-sm">favorite</span>
      </button>

      <?php if (! empty($item['measure_chest_cm']) && ! empty($item['measure_length_cm'])): ?>
        <div class="absolute bottom-2 left-2 z-10 opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none">
          <span class="bg-pure-white/95 text-charcoal font-mono text-label-sm px-2 py-0.5 border border-charcoal/20">
            LD <?= esc((string) ((int) $item['measure_chest_cm'] * 2)) ?> · Len <?= esc((string) $item['measure_length_cm']) ?>cm
          </span>
        </div>
      <?php endif; ?>
    </div>

    <div class="p-4 flex flex-col flex-1 justify-between bg-pure-white">
      <div>
        <div class="flex items-center justify-between text-charcoal/70 font-mono text-mono-sm mb-1 uppercase">
          <span>Size <?= esc($item['size']) ?> · <?= esc($item['sku'] ?? '') ?></span>
          <span class="text-charcoal font-semibold"><?= esc($styleLabel) ?></span>
        </div>
        <h3 class="font-headline font-bold text-headline-sm uppercase text-charcoal tracking-wide mb-1 group-hover:text-accent transition-colors line-clamp-1">
          <a href="<?= esc($itemUrl) ?>"><?= esc($item['name']) ?></a>
        </h3>
        <p class="text-body-sm text-charcoal/70 line-clamp-1"><?= esc($item['description'] ?? '') ?></p>
      </div>

      <div class="mt-4 pt-3 border-t border-charcoal/15 flex items-center justify-between">
        <div>
          <span class="font-mono text-body-lg font-bold text-charcoal block"><?= esc(rupiah($priceInt)) ?></span>
          <span class="font-mono text-label-sm text-accent font-semibold uppercase">First Pay First Get</span>
        </div>
        <a href="<?= esc($itemUrl) ?>" class="bg-charcoal text-pure-white group-hover:bg-accent group-hover:text-charcoal px-3 py-1 font-headline font-bold text-label-sm uppercase tracking-wider transition-colors">
          Adopt
        </a>
      </div>
    </div>
  </article>
<?php endif; ?>
