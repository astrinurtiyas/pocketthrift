<?php
$success = session()->getFlashdata('success');
$error   = session()->getFlashdata('error');
$info    = session()->getFlashdata('info');
?>
<?php if ($success || $error || $info): ?>
  <div class="container-xl px-3 px-sm-4 pt-3">
    <?php if ($success): ?>
      <div class="alert alert-dismissible fade show rounded-0 bg-charcoal text-white border border-2 border-charcoal px-3 py-2 d-flex align-items-center justify-content-between gap-3 text-mono-sm mb-2" role="status">
        <div class="d-flex align-items-center gap-2">
          <span class="d-inline-block rounded-circle bg-accent flex-shrink-0" style="width: 8px; height: 8px;"></span>
          <span><?= esc($success) ?></span>
        </div>
        <button type="button" class="btn-close btn-close-white position-static p-1" data-bs-dismiss="alert" aria-label="Tutup"></button>
      </div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert alert-dismissible fade show rounded-0 bg-white text-charcoal border border-2 border-charcoal px-3 py-2 d-flex align-items-center justify-content-between gap-3 text-mono-sm mb-2" role="alert">
        <div class="d-flex align-items-center gap-2">
          <span class="badge rounded-0 bg-charcoal text-white text-label-sm text-uppercase fw-bold px-2 py-1">Info</span>
          <span><?= esc($error) ?></span>
        </div>
        <button type="button" class="btn-close position-static p-1" data-bs-dismiss="alert" aria-label="Tutup"></button>
      </div>
    <?php endif; ?>
    <?php if ($info): ?>
      <div class="alert alert-dismissible fade show rounded-0 bg-surface text-charcoal border border-charcoal-soft px-3 py-2 d-flex align-items-center justify-content-between gap-3 text-mono-sm mb-2" role="status">
        <div class="d-flex align-items-center gap-2">
          <span class="d-inline-block rounded-circle bg-accent flex-shrink-0" style="width: 8px; height: 8px;"></span>
          <span><?= esc($info) ?></span>
        </div>
        <button type="button" class="btn-close position-static p-1" data-bs-dismiss="alert" aria-label="Tutup"></button>
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<!-- GLOBAL FLOATING BOOTSTRAP TOAST (MONOCHROME + SKY BLUE ACCENT) -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1080;">
  <div id="global-toast"
       class="toast rounded-0 bg-charcoal text-accent border border-2 border-accent"
       role="status"
       aria-live="polite"
       aria-atomic="true"
       data-bs-delay="2400">
    <div id="global-toast-body" class="toast-body font-mono-pt text-mono-sm text-uppercase fw-bold py-2 px-3"></div>
  </div>
</div>
