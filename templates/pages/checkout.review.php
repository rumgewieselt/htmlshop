<?php declare(strict_types=1);
// $lines, $totals, $step
$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$t = static fn(string $k, array $a = []): string => I18n::t($k, $a);

$breadcrumbs = [
    ['label' => $t('Cart'),     'url' => $router->url('cart')],
    ['label' => $t('Checkout'), 'url' => null],
];
?>
<section class="checkout checkout--review">
  <div class="container">

    <?php include TEMPLATES_DIR . '/components/component.breadcrumb.php'; ?>
    <?php include TEMPLATES_DIR . '/components/component.checkout-steps.php'; ?>

    <h1 class="checkout__title"><?= $e($t('Review your order')) ?></h1>

    <div class="checkout__layout">
      <div class="checkout__main">
        <table class="order-table">
          <thead>
            <tr>
              <th scope="col"><?= $e($t('Products')) ?></th>
              <th scope="col" class="text-right"><?= $e($t('Quantity')) ?></th>
              <th scope="col" class="text-right"><?= $e($t('Total')) ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($lines as $line): ?>
              <tr>
                <td>
                  <a href="<?= $e($router->url('products/' . $line['slug'])) ?>">
                    <?= $e($line['name']) ?>
                  </a>
                  <?php if ($line['variant_key']): ?>
                    <br><small class="text-muted"><?= $e($line['variant_key']) ?></small>
                  <?php endif; ?>
                </td>
                <td class="text-right"><?= (int) $line['quantity'] ?></td>
                <td class="text-right"><?= $e(Product::formatPrice($line['line_gross'], $currency)) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr>
              <td colspan="2"><?= $e($t('Subtotal')) ?></td>
              <td class="text-right"><?= $e(Product::formatPrice($totals['subtotal_gross'], $currency)) ?></td>
            </tr>
            <tr class="text-muted">
              <td colspan="2"><small><?= $e($t('VAT included')) ?></small></td>
              <td class="text-right"><small><?= $e(Product::formatPrice($totals['vat_amount'], $currency)) ?></small></td>
            </tr>
          </tfoot>
        </table>
      </div>

      <aside class="checkout__sidebar">
        <a href="<?= $e($router->url('checkout/details')) ?>" class="btn btn--primary btn--full">
          <?= $e($t('Continue to shipping')) ?> &rarr;
        </a>
        <a href="<?= $e($router->url('cart')) ?>" class="btn btn--ghost btn--full">
          &larr; <?= $e($t('Back to cart')) ?>
        </a>
      </aside>
    </div>

  </div>
</section>
