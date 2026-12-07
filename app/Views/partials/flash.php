<?php
$success = session()->getFlashdata('success');
$error   = session()->getFlashdata('error');
$info    = session()->getFlashdata('info');
?>
<?php if ($success || $error || $info): ?>
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 space-y-2">
    <?php if ($success): ?>
      <div role="status" class="bg-charcoal text-pure-white border-2 border-charcoal px-4 py-3 flex items-center justify-between gap-3 font-mono text-mono-sm">
        <div class="flex items-center gap-2">
          <span class="w-2 h-2 bg-accent rounded-full"></span>
          <span><?= esc($success) ?></span>
        </div>
      </div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div role="alert" class="bg-pure-white text-charcoal border-2 border-charcoal px-4 py-3 flex items-center justify-between gap-3 font-mono text-mono-sm">
        <div class="flex items-center gap-2">
          <span class="bg-charcoal text-pure-white px-1.5 py-0.5 text-label-sm uppercase font-bold">Alert</span>
          <span><?= esc($error) ?></span>
        </div>
      </div>
    <?php endif; ?>
    <?php if ($info): ?>
      <div role="status" class="bg-light-surface text-charcoal border border-charcoal/40 px-4 py-3 flex items-center justify-between gap-3 font-mono text-mono-sm">
        <div class="flex items-center gap-2">
          <span class="w-2 h-2 bg-accent rounded-full"></span>
          <span><?= esc($info) ?></span>
        </div>
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<!-- GLOBAL FLOATING TOAST (STRICT MONOCHROME + SKY BLUE ACCENT) -->
<div id="global-toast" class="fixed bottom-6 right-6 bg-charcoal text-accent border-2 border-accent px-4 py-2 font-mono text-mono-sm uppercase font-bold transform translate-y-20 opacity-0 transition-all duration-300 pointer-events-none z-50">
</div>
