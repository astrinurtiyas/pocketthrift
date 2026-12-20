<!-- STATEMENT FOOTER (CHARCOAL #141414 WITH GIANT SKY BLUE #89CFF0 WORDMARK) -->
<footer class="bg-charcoal text-white border-top border-charcoal mt-5 pt-5 pb-4">
  <div class="container-xl px-3 px-sm-4">

    <!-- GIANT STREETECH-STYLE WORDMARK IN SKY BLUE (#89CFF0) -->
    <div class="border-bottom border-white border-opacity-10 pb-4 mb-5 overflow-hidden">
      <div class="font-display text-display-lg text-uppercase text-accent user-select-none">
        POCKETTHRIFT®
      </div>
      <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between text-white text-opacity-75 text-mono-sm mt-3 text-uppercase gap-2">
        <span>Fesyen Preloved Terkurasi · Sistem Stok 1-of-1</span>
        <span>Gaya Monokrom · Acubi Streetech</span>
      </div>
    </div>

    <!-- FOOTER LINKS & STORE INFO GRID -->
    <div class="row g-4 mb-5">

      <!-- Column 1: Store Information -->
      <div class="col-12 col-sm-6 col-lg-3">
        <h4 class="text-headline-sm text-uppercase text-white mb-3">
          Info Toko
        </h4>
        <p class="text-body-sm text-white text-opacity-75 mb-3">
          PocketThrift adalah toko preloved online terkurasi berbasis di Jakarta &amp; Bandung, fokus pada koleksi Acubi, Streetech, Y2K, dan streetwear pilihan.
        </p>
        <ul class="list-unstyled d-flex flex-column gap-2 text-mono-sm text-white text-opacity-75 mb-0">
          <li><span class="text-white fw-semibold">Jam Operasional:</span> Online 24/7</li>
          <li><span class="text-white fw-semibold">Jadwal Drop:</span> Jumat 19:00 WIB</li>
          <li><span class="text-white fw-semibold">Keaslian:</span> 100% Dicek Kurator</li>
        </ul>
      </div>

      <!-- Column 2: Curated Rules / First Pay First Get Policy -->
      <div class="col-12 col-sm-6 col-lg-3">
        <h4 class="text-headline-sm text-uppercase text-white mb-3">
          Aturan Belanja
        </h4>
        <ul class="list-unstyled d-flex flex-column gap-2 text-body-sm text-white text-opacity-75 mb-0">
          <li><strong class="text-white">Khusus 1-of-1:</strong> Hanya 1 stok untuk tiap item.</li>
          <li><strong class="text-white">Find It. Love It. Own It.:</strong> Masuk tas belum mengunci stok sampai lanjut checkout.</li>
          <li><strong class="text-white">Kunci 15 Menit:</strong> Otomatis lepas kembali ke katalog jika belum dibayar.</li>
          <li><strong class="text-white">Arsip Terjual:</strong> Tetap tampil transparan sebagai referensi koleksi.</li>
          <li><strong class="text-white">Pengiriman:</strong> J&amp;T, JNE, SiCepat, AnterAja lengkap dengan resi.</li>
        </ul>
      </div>

      <!-- Column 3: Navigation -->
      <div class="col-6 col-lg-3">
        <h4 class="text-headline-sm text-uppercase text-white mb-3">
          Navigasi
        </h4>
        <ul class="list-unstyled d-flex flex-column gap-2 text-body-sm mb-0">
          <li><a href="<?= site_url('/') ?>" class="pt-footer-link">Beranda</a></li>
          <li><a href="<?= site_url('catalog') ?>" class="pt-footer-link">Semua Katalog</a></li>
          <li><a href="<?= site_url('catalog?cat=women') ?>" class="pt-footer-link">Koleksi Wanita</a></li>
          <li><a href="<?= site_url('catalog?cat=men') ?>" class="pt-footer-link">Koleksi Pria</a></li>
          <li><a href="<?= site_url('catalog?cat=kids') ?>" class="pt-footer-link">Koleksi Anak</a></li>
          <li><a href="<?= site_url('catalog?cat=adopted') ?>" class="pt-footer-link">Arsip Terjual</a></li>
        </ul>
      </div>

      <!-- Column 4: Social Links & Drop Alerts -->
      <div class="col-12 col-sm-6 col-lg-3">
        <h4 class="text-headline-sm text-uppercase text-white mb-3">
          Sosial &amp; Info Drop
        </h4>
        <p class="text-body-sm text-white text-opacity-75 mb-3">
          Ikuti jadwal rilis &amp; inspirasi outfit terbaru kami:
        </p>
        <div class="d-flex flex-column gap-2 mb-4 text-mono-sm">
          <a href="https://instagram.com" target="_blank" rel="noreferrer" class="pt-footer-link d-inline-flex align-items-center gap-2">
            <span class="d-inline-block rounded-circle bg-accent flex-shrink-0" style="width: 6px; height: 6px;"></span>
            <span>Instagram: @pocketthrift</span>
          </a>
          <a href="https://tiktok.com" target="_blank" rel="noreferrer" class="pt-footer-link d-inline-flex align-items-center gap-2">
            <span class="d-inline-block rounded-circle bg-accent flex-shrink-0" style="width: 6px; height: 6px;"></span>
            <span>TikTok: @pocketthrift.id</span>
          </a>
          <a href="https://twitter.com" target="_blank" rel="noreferrer" class="pt-footer-link d-inline-flex align-items-center gap-2">
            <span class="d-inline-block rounded-circle bg-accent flex-shrink-0" style="width: 6px; height: 6px;"></span>
            <span>Twitter / X: @pocketthrift</span>
          </a>
        </div>

        <form class="d-flex flex-column gap-2">
          <div class="input-group input-group-sm">
            <input type="email"
                   aria-label="Email untuk info drop baru"
                   placeholder="Email untuk info drop baru..."
                   class="form-control bg-white bg-opacity-10 text-white border border-white border-opacity-25 rounded-0 text-body-sm">
            <button type="submit" class="btn btn-pt btn-pt-accent text-label-sm">
              Langganan
            </button>
          </div>
        </form>
      </div>

    </div>

    <!-- BOTTOM LEGAL BAR -->
    <div class="border-top border-white border-opacity-10 pt-4 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between text-white text-opacity-75 text-mono-sm gap-3">
      <div>
        © <?= date('Y') ?> PocketThrift Indonesia. Hak Cipta Dilindungi. Koleksi Preloved 1-of-1 Terkurasi.
      </div>
      <div class="d-flex flex-wrap align-items-center gap-3 gap-md-4">
        <a href="<?= site_url('/#policy-info') ?>" class="pt-footer-link">Syarat &amp; Ketentuan</a>
        <a href="<?= site_url('/#policy-info') ?>" class="pt-footer-link">Kebijakan Privasi</a>
        <a href="<?= site_url('/#policy-info') ?>" class="pt-footer-link">Kebijakan Pengiriman</a>
      </div>
    </div>

  </div>
</footer>
