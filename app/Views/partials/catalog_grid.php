<?php foreach ($items as $item): ?>
  <div class="col">
    <?= view('partials/product_card', ['item' => $item]) ?>
  </div>
<?php endforeach; ?>
