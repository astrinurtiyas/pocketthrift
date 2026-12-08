<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-24">
  <div class="bg-pure-white border-2 border-charcoal p-8 sm:p-14 text-center max-w-2xl mx-auto">
    <div class="inline-flex items-center gap-2 bg-charcoal text-accent font-mono text-label-sm font-bold uppercase tracking-widest px-3 py-1 mb-4">
      <span class="w-1.5 h-1.5 bg-accent rounded-full"></span>
      <span>Error 403 · Akses Ditolak</span>
    </div>

    <h1 class="font-headline font-extrabold text-display-md-mobile sm:text-display-md uppercase text-charcoal tracking-tight">
      Akses Khusus Admin
    </h1>

    <p class="font-body text-body-md text-charcoal/80 mt-3 max-w-md mx-auto">
      Akun yang kamu gunakan saat ini tidak memiliki izin untuk membuka halaman ini.
    </p>

    <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-3">
      <a href="<?= site_url('/') ?>" class="w-full sm:w-auto bg-charcoal text-pure-white hover:bg-accent hover:text-charcoal font-headline font-bold text-label-md uppercase tracking-wider px-8 py-3.5 border-2 border-charcoal transition-colors">
        Kembali ke Beranda
      </a>
      <a href="<?= site_url('catalog') ?>" class="w-full sm:w-auto bg-pure-white text-charcoal hover:bg-light-surface font-headline font-bold text-label-md uppercase tracking-wider px-6 py-3.5 border border-charcoal transition-colors">
        Lihat Katalog
      </a>
    </div>
  </div>
</section>
<?= $this->endSection() ?>
