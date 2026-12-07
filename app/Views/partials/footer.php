<!-- STATEMENT FOOTER (CHARCOAL #141414 WITH GIANT SKY BLUE #89CFF0 WORDMARK IN STREETECH STYLE) -->
<footer class="bg-charcoal text-pure-white border-t border-charcoal mt-16 pt-12 pb-8">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

    <!-- GIANT STREETECH-STYLE WORDMARK IN SKY BLUE (#89CFF0) -->
    <div class="border-b border-pure-white/10 pb-8 mb-10 overflow-hidden">
      <div class="font-headline font-extrabold text-display-lg sm:text-display-lg uppercase tracking-tighter text-accent select-none transition-all">
        POCKETTHRIFT®
      </div>
      <div class="flex flex-col sm:flex-row sm:items-center justify-between text-pure-white/70 font-mono text-mono-sm mt-3 uppercase tracking-wider gap-2">
        <span>Curated Archival Fashion · 1-of-1 Vault Mechanics</span>
        <span>Depop Structure · Acubi Streetech Form</span>
      </div>
    </div>

    <!-- FOOTER LINKS & STORE INFO GRID -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-8 mb-12">

      <!-- Column 1: Store Information -->
      <div>
        <h4 class="font-headline font-bold text-headline-sm uppercase tracking-wider text-pure-white mb-4">
          Store Info
        </h4>
        <p class="text-body-sm text-pure-white/80 mb-3 font-body">
          PocketThrift is a curated online preloved vault based in Jakarta &amp; Bandung, specializing in Acubi, Streetech, Y2K, and rare archival streetwear.
        </p>
        <ul class="space-y-1.5 text-mono-sm font-mono text-pure-white/80">
          <li><span class="text-pure-white font-semibold">Vault Hours:</span> 24/7 Online</li>
          <li><span class="text-pure-white font-semibold">Drop Schedule:</span> Every Friday 19:00 WIB</li>
          <li><span class="text-pure-white font-semibold">Authenticity:</span> 100% Inspected</li>
        </ul>
      </div>

      <!-- Column 2: First Pay First Get Policy -->
      <div>
        <h4 class="font-headline font-bold text-headline-sm uppercase tracking-wider text-pure-white mb-4">
          Policy &amp; Rules
        </h4>
        <ul class="space-y-2 text-body-sm text-pure-white/80 font-body">
          <li><strong class="text-pure-white">1-of-1 Only:</strong> Exactly 1 item per stock.</li>
          <li><strong class="text-pure-white">First Pay First Get:</strong> Cart checkout does not lock item until payment starts.</li>
          <li><strong class="text-pure-white">15 Min Booking:</strong> Auto-release timer on unpaid checkout.</li>
          <li><strong class="text-pure-white">Adopted Items:</strong> Remain in catalog dimmed for archive transparency.</li>
          <li><strong class="text-pure-white">Delivery:</strong> JNE, SiCepat, Paxel with tracking.</li>
        </ul>
      </div>

      <!-- Column 3: Navigation -->
      <div>
        <h4 class="font-headline font-bold text-headline-sm uppercase tracking-wider text-pure-white mb-4">
          Navigation
        </h4>
        <ul class="space-y-2 text-body-sm text-pure-white/80 font-body">
          <li><a href="<?= site_url('/') ?>" class="hover:text-accent transition-colors">Home Page</a></li>
          <li><a href="<?= site_url('catalog') ?>" class="hover:text-accent transition-colors">All Catalog (Vault)</a></li>
          <li><a href="<?= site_url('catalog?cat=women') ?>" class="hover:text-accent transition-colors">Women&#39;s Collection</a></li>
          <li><a href="<?= site_url('catalog?cat=men') ?>" class="hover:text-accent transition-colors">Men&#39;s Collection</a></li>
          <li><a href="<?= site_url('catalog?cat=kids') ?>" class="hover:text-accent transition-colors">Kids&#39; Collection</a></li>
          <li><a href="<?= site_url('catalog?cat=adopted') ?>" class="hover:text-accent transition-colors">Adopted Archive</a></li>
        </ul>
      </div>

      <!-- Column 4: Social Links & Drop Alerts -->
      <div>
        <h4 class="font-headline font-bold text-headline-sm uppercase tracking-wider text-pure-white mb-4">
          Social &amp; Alerts
        </h4>
        <p class="text-body-sm text-pure-white/80 mb-3 font-body">
          Follow our drops &amp; lookbooks on social media:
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
          <input type="email" placeholder="Drop alerts via email..." class="bg-pure-white/10 text-pure-white placeholder-pure-white/60 border border-pure-white/20 px-3 py-2 text-body-sm outline-none focus:border-accent focus-visible:ring-2 focus-visible:ring-accent">
          <button type="submit" class="bg-accent text-charcoal font-headline font-bold uppercase text-label-sm py-2 px-4 hover:bg-pure-white transition-colors">
            Get Notified
          </button>
        </form>
      </div>

    </div>

    <!-- BOTTOM ROW -->
    <div class="border-t border-pure-white/10 pt-6 flex flex-col sm:flex-row sm:items-center justify-between text-pure-white/70 font-mono text-mono-sm gap-4">
      <div>
        © <?= date('Y') ?> PocketThrift Indonesia. All Rights Reserved. Curated 1-of-1 Preloved Vault.
      </div>
      <div class="flex items-center gap-6">
        <a href="<?= site_url('/#policy-info') ?>" class="hover:text-pure-white transition-colors">Syarat &amp; Ketentuan</a>
        <a href="<?= site_url('/#policy-info') ?>" class="hover:text-pure-white transition-colors">Kebijakan Privasi</a>
        <a href="<?= site_url('/#policy-info') ?>" class="hover:text-pure-white transition-colors">Kebijakan Pengiriman</a>
      </div>
    </div>

  </div>
</footer>
