<?php declare(strict_types=1);
$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<div class="admin-page">
  <h1 class="admin-page__title">Products</h1>
  <p class="text-muted">Products are managed as TOML files in <code>/products/</code>. Edit them directly to update.</p>

  <table class="admin-table">
    <thead>
      <tr>
        <th>Name</th>
        <th>Slug</th>
        <th>SKU</th>
        <th>Type</th>
        <th>Status</th>
        <th>Variants</th>
        <th>Base price (EUR)</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($products as $p): ?>
        <tr>
          <td><?= $e($p->name) ?></td>
          <td><code><?= $e($p->slug) ?></code></td>
          <td><?= $e($p->sku) ?></td>
          <td><?= $e($p->type) ?></td>
          <td><span class="admin-status admin-status--<?= $e($p->status) ?>"><?= $e($p->status) ?></span></td>
          <td>
            <?php if ($p->hasVariants()): ?>
              <?php foreach ($p->variants as $v): ?>
                <span class="admin-badge"><?= $e($v['label']) ?>: <?= $e(implode(', ', $v['options'])) ?></span>
              <?php endforeach; ?>
            <?php else: ?>
              —
            <?php endif; ?>
          </td>
          <td><?= $e(Product::formatPrice($p->netPrice('EUR'), 'EUR')) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
