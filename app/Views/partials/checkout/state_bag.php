<?php
use App\Models\ItemModel;

$isLoggedIn = (bool) session()->get('user');
$availCount = count($availableItems);
?>
<div class="space-y-8">

  <?php if (! empty($activeOrder)): ?>
    <div class="bg-charcoal text-pure-white border-2 border-charcoal p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div class="flex items-center gap-3">
        <span class="material-symbols-outlined text-accent text-headline-md">lock_clock</span>
        <div>
          <div class="font-headline font-bold text-label-md uppercase text-pure-white">
            Kamu masih punya sesi checkout 15 menit yang aktif (<?= esc($activeOrder['order_number']) ?>)
          </div>
          <p class="font-mono text-mono-sm text-pure-white/75">
            Lanjutkan pembayaran pesananmu sebelum waktu habis.
          </p>
        </div>
      </div>
      <a href="<?= site_url('checkout/' . urlencode($activeOrder['order_number'])) ?>" class="bg-accent text-charcoal hover:bg-pure-white px-5 py-2.5 font-headline font-extrabold text-label-sm uppercase tracking-wider border border-accent transition-colors whitespace-nowrap text-center">
        Lanjutkan Checkout
      </a>
    </div>
  <?php endif; ?>

  <?php if (! empty($unavailableItems)): ?>
    <div class="bg-pure-white border-2 border-charcoal p-5 space-y-3" role="alert">
      <div class="flex items-center gap-2 font-headline font-bold text-label-md uppercase text-charcoal">
        <span class="bg-charcoal text-accent px-2 py-0.5 font-mono text-label-sm">Tidak Tersedia</span>
        <span>Beberapa item di tasmu sudah diambil pembeli lain (otomatis dikeluarkan dari total)</span>
      </div>
      <div class="divide-y divide-charcoal/10">
        <?php foreach ($unavailableItems as $uItem): ?>
          <div class="py-3 flex items-center justify-between gap-4 opacity-75">
            <div class="flex items-center gap-3">
              <img src="<?= esc(item_image_url($uItem['image_front'] ?? null)) ?>" alt="<?= esc($uItem['name']) ?>" class="w-12 h-14 object-cover border border-charcoal/20 grayscale">
              <div>
                <div class="font-headline font-bold text-label-md uppercase text-charcoal"><?= esc($uItem['name']) ?></div>
                <div class="font-mono text-mono-sm text-charcoal/70">
                  Status: <strong class="uppercase"><?= $uItem['status'] === ItemModel::STATUS_SOLD ? 'Terjual' : 'Dibooking' ?></strong> · <?= esc(rupiah((int) $uItem['price'])) ?>
                </div>
              </div>
            </div>
            <button type="button" data-remove-cart-item="<?= (int) $uItem['id'] ?>" class="font-mono text-mono-sm underline text-charcoal hover:text-accent">
              Hapus
            </button>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

    <!-- LEFT: ITEMS IN BAG -->
    <div class="lg:col-span-8">
      <section class="bg-pure-white border border-charcoal/20 p-6">
        <div class="flex items-center justify-between pb-4 border-b border-charcoal/20">
          <div class="flex items-center gap-3">
            <span class="w-7 h-7 bg-charcoal text-pure-white font-mono text-label-sm flex items-center justify-center font-bold">1</span>
            <h1 class="font-headline font-bold text-headline-sm uppercase text-charcoal">
              Isi Tas Belanja (<span id="bag-item-count"><?= esc((string) $availCount) ?></span>)
            </h1>
          </div>
          <span class="font-mono text-mono-sm text-charcoal/70 uppercase">Belum dikunci</span>
        </div>

        <?php if (empty($availableItems)): ?>
          <div class="py-10 text-center space-y-3">
            <p class="font-body text-body-md text-charcoal/80">
              Tidak ada lagi item tersedia di dalam tasmu.
            </p>
            <a href="<?= site_url('catalog?available=1') ?>" class="inline-block bg-charcoal text-pure-white hover:bg-accent hover:text-charcoal px-6 py-3 font-headline font-bold text-label-sm uppercase tracking-wider transition-colors">
              Cari Stok Tersedia
            </a>
          </div>
        <?php else: ?>
          <div class="divide-y divide-charcoal/10">
            <?php foreach ($availableItems as $item): ?>
              <div class="bag-item-row py-5 flex flex-col sm:flex-row gap-5 items-start sm:items-center justify-between" data-item-id="<?= (int) $item['id'] ?>">
                <div class="flex items-start gap-4">
                  <a href="<?= site_url('item/' . $item['slug']) ?>" class="w-20 h-24 bg-light-gray border border-charcoal/20 flex-shrink-0 overflow-hidden relative block">
                    <img src="<?= esc(item_image_url($item['image_front'] ?? null)) ?>" alt="<?= esc($item['name']) ?>" class="w-full h-full object-cover">
                    <span class="absolute bottom-1 left-1 bg-charcoal text-accent font-mono text-mono-sm px-1 py-0.2 leading-none">
                      1/1
                    </span>
                  </a>
                  <div>
                    <div class="flex items-center gap-2">
                      <span class="bg-accent text-charcoal font-mono text-mono-sm px-1.5 py-0.5 uppercase font-bold tracking-wider">
                        Stok Siap
                      </span>
                      <span class="text-charcoal/80 text-body-sm font-mono font-medium">SKU: <?= esc($item['sku']) ?></span>
                    </div>
                    <h2 class="font-headline font-bold text-body-lg text-charcoal uppercase mt-1">
                      <a href="<?= site_url('item/' . $item['slug']) ?>" class="hover:text-accent transition-colors"><?= esc($item['name']) ?></a>
                    </h2>
                    <div class="flex flex-wrap items-center gap-3 text-body-sm text-charcoal/80 mt-1">
                      <span>Ukuran: <strong class="text-charcoal font-semibold"><?= esc($item['size']) ?></strong></span>
                      <?php if (! empty($item['measure_chest_cm'])): ?>
                        <span>•</span>
                        <span>Lebar Dada: <strong class="text-charcoal font-semibold"><?= esc((string) $item['measure_chest_cm']) ?> cm</strong></span>
                      <?php endif; ?>
                      <span>•</span>
                      <span>Kondisi: <strong class="text-charcoal font-semibold"><?= esc(ItemModel::conditionLabel($item['condition_grade'])) ?></strong></span>
                    </div>
                  </div>
                </div>

                <div class="flex sm:flex-col items-center sm:items-end justify-between w-full sm:w-auto gap-2 border-t sm:border-t-0 pt-3 sm:pt-0 border-charcoal/10">
                  <span class="font-mono font-bold text-headline-sm text-charcoal">
                    <?= esc(rupiah((int) $item['price'])) ?>
                  </span>
                  <div class="flex items-center gap-3">
                    <span class="font-mono text-mono-sm text-charcoal/70 bg-light-surface px-2 py-0.5 border border-charcoal/20">Jml: 1 (Maks)</span>
                    <button type="button" data-remove-cart-item="<?= (int) $item['id'] ?>" class="text-charcoal/70 hover:text-charcoal font-mono text-mono-sm underline transition-colors">
                      Hapus
                    </button>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="mt-4 p-3 bg-light-surface border-l-4 border-charcoal flex items-center gap-2 text-body-sm">
            <span class="material-symbols-outlined text-charcoal text-body-lg">info</span>
            <span class="text-charcoal/90">
              <strong>Siapa Cepat Dia Dapat:</strong> Masuk tas <strong>belum</strong> mengunci stok 1-of-1 ini. Tekan tombol Checkout untuk mulai kunci stok 15 menit.
            </span>
          </div>
        <?php endif; ?>
      </section>
    </div>

    <!-- RIGHT: ORDER SUMMARY & CHECKOUT TRIGGER -->
    <div class="lg:col-span-4 sticky top-28 space-y-6">
      <div class="bg-pure-white border-2 border-charcoal p-6 shadow-sm">
        <h2 class="font-headline font-bold text-headline-sm uppercase text-charcoal pb-4 border-b border-charcoal/20">
          Ringkasan Pesanan
        </h2>

        <div class="py-4 space-y-3 font-body text-body-sm">
          <div class="flex justify-between items-center">
            <span class="text-charcoal/80">Subtotal Item (<?= esc((string) $availCount) ?> pcs)</span>
            <span class="font-mono font-semibold text-charcoal"><?= esc(rupiah((int) $subtotal)) ?></span>
          </div>
          <div class="flex justify-between items-center">
            <span class="text-charcoal/80">Ongkir Flat (Reguler)</span>
            <span class="font-mono font-semibold text-charcoal"><?= esc(rupiah((int) $shippingFee)) ?></span>
          </div>
          <div class="flex justify-between items-center">
            <span class="text-charcoal/80">Penanganan Koleksi 1-of-1</span>
            <span class="font-mono font-semibold text-accent bg-charcoal px-1.5 py-0.5">GRATIS</span>
          </div>
          <div class="flex justify-between items-center">
            <span class="text-charcoal/80">Kemasan Ramah Lingkungan</span>
            <span class="font-mono font-semibold text-charcoal">Termasuk</span>
          </div>
        </div>

        <div class="pt-4 border-t-2 border-charcoal flex items-center justify-between">
          <div>
            <span class="font-headline font-bold text-label-md uppercase text-charcoal">Total Pembayaran</span>
            <span class="block font-mono text-mono-sm text-charcoal/70">Termasuk Ongkir</span>
          </div>
          <span class="font-mono font-extrabold text-headline-md text-charcoal tabular-nums">
            <?= esc(rupiah((int) $total)) ?>
          </span>
        </div>

        <div class="mt-6 space-y-3">
          <?php if (! empty($availableItems)): ?>
            <?php if ($isLoggedIn): ?>
              <form action="<?= site_url('checkout/start') ?>" method="POST">
                <?= csrf_field() ?>
                <button type="submit" class="w-full bg-accent text-charcoal hover:bg-charcoal hover:text-pure-white font-headline font-extrabold text-label-md uppercase tracking-wider py-4 px-4 border-2 border-charcoal transition-all flex items-center justify-center gap-2 cursor-pointer focus-visible:ring-2 focus-visible:ring-charcoal">
                  <span>Checkout · Kunci 15 Menit</span>
                  <span class="material-symbols-outlined text-body-lg">arrow_forward</span>
                </button>
              </form>
            <?php else: ?>
              <button type="button" id="btn-guest-bag-checkout" class="w-full bg-accent text-charcoal hover:bg-charcoal hover:text-pure-white font-headline font-extrabold text-label-md uppercase tracking-wider py-4 px-4 border-2 border-charcoal transition-all flex items-center justify-center gap-2 cursor-pointer focus-visible:ring-2 focus-visible:ring-charcoal">
                <span>Lanjut Checkout</span>
                <span class="material-symbols-outlined text-body-lg">arrow_forward</span>
              </button>
            <?php endif; ?>
          <?php endif; ?>

          <p class="font-mono text-mono-sm text-center text-charcoal/80 leading-relaxed">
            Siapa cepat dia dapat. Waktu kunci 15 menit dimulai segera setelah kamu lanjut ke checkout.
          </p>
        </div>
      </div>
    </div>

  </div>

</div>
