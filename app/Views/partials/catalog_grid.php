<?php foreach ($items as $item): ?>
  <?= view('partials/product_card', ['item' => $item]) ?>
<?php endforeach; ?>
