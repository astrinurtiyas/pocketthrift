<!-- STATEMENT FOOTER (CHARCOAL #141414 WITH GIANT SKY BLUE #89CFF0 WORDMARK IN STREETECH STYLE) -->
<footer class="bg-charcoal text-pure-white border-t border-charcoal mt-16 pt-12 pb-8">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

    <!-- GIANT STREETECH-STYLE WORDMARK IN SKY BLUE (#89CFF0) -->
    <div class="border-b border-pure-white/10 pb-8 mb-10 overflow-hidden">
      <div class="font-headline font-extrabold text-display-lg sm:text-display-lg uppercase tracking-tighter text-accent select-none transition-all">
        POCKETTHRIFT®
      </div>
      <div class="flex flex-col sm:flex-row sm:items-center justify-between text-pure-white/70 font-mono text-mono-sm mt-3 uppercase tracking-wider gap-2">
        <span>Fesyen Preloved Terkurasi · Sistem Stok 1-of-1</span>
        <span>Gaya Monokrom · Acubi Streetech</span>
      </div>
    </div>

    <!-- FOOTER LINKS & STORE INFO GRID -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-8 mb-12">

      <!-- Column 1: Store Information -->
      <div>
        <h4 class="font-headline font-bold text-headline-sm uppercase tracking-wider text-pure-white mb-4">
          Info Toko
        </h4>
        <p class="text-body-sm text-pure-white/80 mb-3 font-body">
          PocketThrift adalah toko preloved online terkurasi berbasis di Jakarta &amp; Bandung, fokus pada koleksi Acubi, Streetech, Y2K, dan streetwear pilihan.
        </p>
        <ul class="space-y-1.5 text-mono-sm font-mono text-pure-white/80">
          <li><span class="text-pure-white font-semibold">Jam Operasional:</span> Online 24/7</li>
          <li><span class="text-pure-white font-semibold">Jadwal Drop:</span> Jumat 19:00 WIB</li>
          <li><span class="text-pure-white font-semibold">Keaslian:</span> 100% Dicek Kurator</li>
        </ul>
      </div>

      <!-- Column 2: First Pay First Get Policy -->
      <div>
        <h4 class="font-headline font-bold text-headline-sm uppercase tracking-wider text-pure-white mb-4">
          Aturan Belanja
        </h4>
        <ul class="space-y-2 text-body-sm text-pure-white/80 font-body">
          <li><strong class="text-pure-white">Khusus 1-of-1:</strong> Hanya 1 stok untuk tiap item.</li>
          <li><strong class="text-pure-white">Siapa Cepat Dia Dapat:</strong> Masuk tas belum mengunci stok sampai lanjut checkout.</li>
          <li><strong class="text-pure-white">Kunci 15 Menit:</strong> Otomatis lepas kembali ke katalog jika belum dibayar.</li>
          <li><strong class="text-pure-white">Arsip Terjual:</strong> Tetap tampil transparan sebagai referensi koleksi.</li>
          <li><strong class="text-pure-white">Pengiriman:</strong> J&amp;T, JNE, SiCepat, AnterAja lengkap dengan resi.</li>
        </ul>
      </div>

      <!-- Column 3: Navigation -->
      <div>
        <h4 class="font-headline font-bold text-headline-sm uppercase tracking-wider text-pure-white mb-4">
          Navigasi
        </h4>
        <ul class="space-y-2 text-body-sm text-pure-white/80 font-body">
          <li><a href="<?= site_url('/') ?>" class="hover:text-accent transition-colors">Beranda</a></li>
          <li><a href="<?= site_url('catalog') ?>" class="hover:text-accent transition-colors">Semua Katalog</a></li>
          <li><a href="<?= site_url('catalog?cat=women') ?>" class="hover:text-accent transition-colors">Koleksi Wanita</a></li>
          <li><a href="<?= site_url('catalog?cat=men') ?>" class="hover:text-accent transition-colors">Koleksi Pria</a></li>
          <li><a href="<?= site_url('catalog?cat=kids') ?>" class="hover:text-accent transition-colors">Koleksi Anak</a></li>
          <li><a href="<?= site_url('catalog?cat=adopted') ?>" class="hover:text-accent transition-colors">Arsip Terjual</a></li>
        </ul>
      </div>

      <!-- Column 4: Social Links & Drop Alerts -->
      <div>
        <h4 class="font-headline font-bold text-headline-sm uppercase tracking-wider text-pure-white mb-4">
          Sosial &amp; Info Drop
        </h4>
        <p class="text-body-sm text-pure-white/80 mb-3 font-body">
          Ikuti jadwal rilis &amp; inspirasi outfit terbaru kami:
        </p>
        <div class="flex flex-col gap-2 mb-4 font-mono text-mono-sm">
          <a href="https://instagram.com" target="_blank" rel="noreferrer" class="text-pure-white/80 hover:text-accent transition-colors flex items-center gap-2">
            <span class="w-1.5 h-1.5 bg-accent rounded-full"></span>
            <span>Instagram: @pocketthrift</span>
          </a>
          <a href="https://tiktok.com" target="_blank" rel="noreferrer" class="text-pure-white/80 hover:text-accent transition-colors flex items-center gap-2">
            <span class="w-1.5 h-1.5 bg-accent rounded-full"></span>
            <span>TikTok: @pocketthrift.id</span>
          </a>
          <a href="https://twitter.com" target="_blank" rel="noreferrer" class="text-pure-white/80 hover:text-accent transition-colors flex items-center gap-2">
            <span class="w-1.5 h-1.5 bg-accent rounded-full"></span>
            <span>Twitter / X: @pocketthrift</span>
          </a>
        </div>

        <form class="flex flex-col gap-2">
          <input type="email" placeholder="Email untuk info drop baru..." class="bg-pure-white/10 text-pure-white placeholder-pure-white/60 border border-pure-white/20 px-3 py-2 text-body-sm outline-none focus:border-accent focus-visible:ring-2 focus-visible:ring-accent">
          <button type="submit" class="bg-accent text-charcoal font-headline font-bold uppercase text-label-sm py-2 px-4 hover:bg-pure-white transition-colors">
            Langganan Info
          </button>
        </form>
      </div>

    </div>

    <!-- BOTTOM ROW -->
    <div class="border-t border-pure-white/10 pt-6 flex flex-col sm:flex-row sm:items-center justify-between text-pure-white/70 font-mono text-mono-sm gap-4">
      <div>
        © <?= date('Y') ?> PocketThrift Indonesia. Hak Cipta Dilindungi. Koleksi Preloved 1-of-1 Terkurasi.
      </div>
      <div class="flex items-center gap-6">
        <a href="<?= site_url('/#policy-info') ?>" class="hover:text-pure-white transition-colors">Syarat &amp; Ketentuan</a>
        <a href="<?= site_url('/#policy-info') ?>" class="hover:text-pure-white transition-colors">Kebijakan Privasi</a>
        <a href="<?= site_url('/#policy-info') ?>" class="hover:text-pure-white transition-colors">Kebijakan Pengiriman</a>
      </div>
    </div>

  </div>
</footer>
