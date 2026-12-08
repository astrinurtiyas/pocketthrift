<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="pt-section">
  <div class="container-xl px-3 px-sm-4">
    <div class="bg-white border border-2 border-charcoal p-4 p-sm-5 text-center mx-auto" style="max-width: 640px;">
      <div class="d-inline-flex align-items-center gap-2 bg-charcoal text-accent font-mono-pt text-label-sm fw-bold text-uppercase px-3 py-1 mb-3">
        <span class="d-inline-block rounded-circle bg-accent" style="width: 6px; height: 6px;"></span>
        <span>Error 403 · Akses Ditolak</span>
      </div>

      <h1 class="text-display-md text-uppercase text-charcoal mb-3">
        Akses Khusus Admin
      </h1>

      <p class="text-body-md text-gray-pt mx-auto mb-4" style="max-width: 440px;">
        Akun yang kamu gunakan saat ini tidak memiliki izin untuk membuka halaman ini.
      </p>

      <div class="d-flex flex-column flex-sm-row align-items-center justify-content-center gap-3">
        <a href="<?= site_url('/') ?>" class="btn btn-pt btn-pt-primary px-4 py-3 text-label-md text-decoration-none">
          Kembali ke Beranda
        </a>
        <a href="<?= site_url('catalog') ?>" class="btn btn-pt btn-pt-outline px-4 py-3 text-label-md text-decoration-none">
          Lihat Katalog
        </a>
      </div>
    </div>
  </div>
</section>
<?= $this->endSection() ?>
