<?php declare(strict_types=1);
// $lines = array, $totals = array
$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$t = static fn(string $k, array $a = []): string => I18n::t($k, $a);

$breadcrumbs = [
    ['label' => $t('Shop'), 'url' => $router->url()],
    ['label' => $t('Cart'), 'url' => null],
];
?>
<section class="cart-view">
  <div class="container">

    <?php include TEMPLATES_DIR . '/components/component.breadcrumb.php'; ?>

    <h1 class="cart-view__title"><?= $e($t('Cart')) ?></h1>

    <?php if (empty($lines)): ?>
      <div class="cart-view__empty">
        <p><?= $e($t('Your cart is empty')) ?></p>
        <a href="<?= $e($router->url()) ?>" class="btn btn--primary"><?= $e($t('Continue shopping')) ?></a>
      </div>
    <?php else: ?>

      <div class="cart-view__layout">

        <!-- ── Line items ──────────────────────────────────────────────────── -->
        <div class="cart-view__items">
          <?php foreach ($lines as $line): ?>
            <article class="cart-item">
              <div class="cart-item__image-wrap">
                <?php $imgPath = PUBLIC_DIR . '/assets/images/products/' . $line['slug'] . '/thumb.jpg'; ?>
                <?php if (file_exists($imgPath)): ?>
                  <img
                    src="/assets/images/products/<?= $e($line['slug']) ?>/thumb.jpg"
                    alt="<?= $e($line['name']) ?>"
                    class="cart-item__image"
                    loading="lazy"
                    width="80" height="80"
                  >
                <?php else: ?>
                  <div class="cart-item__image-placeholder" aria-hidden="true"></div>
                <?php endif; ?>
              </div>

              <div class="cart-item__details">
                <h2 class="cart-item__name">
                  <a href="<?= $e($router->url('products/' . $line['slug'])) ?>">
                    <?= $e($line['name']) ?>
                  </a>
                </h2>
                <?php if ($line['variant_key'] !== null): ?>
                  <p class="cart-item__variant"><?= $e($line['variant_key']) ?></p>
                <?php endif; ?>
                <p class="cart-item__unit-price">
                  <?= $e(Product::formatPrice($line['unit_gross'], $currency)) ?>
                  <small><?= $e($t('incl. VAT')) ?></small>
                </p>
              </div>

              <!-- Update quantity form -->
              <form method="POST" action="<?= $e($router->url('cart/update')) ?>" class="cart-item__qty-form">
                <?= Csrf::field() ?>
                <input type="hidden" name="item_id" value="<?= $e($line['id']) ?>">
                <label for="qty-<?= $e($line['id']) ?>" class="sr-only">
                  <?= $e($t('Quantity')) ?> <?= $e($line['name']) ?>
                </label>
                <input
                  type="number"
                  id="qty-<?= $e($line['id']) ?>"
                  name="quantity"
                  value="<?= (int) $line['quantity'] ?>"
                  min="0"
                  max="99"
                  class="input cart-item__qty-input"
                >
                <button type="submit" class="btn btn--secondary btn--sm"><?= $e($t('Update')) ?></button>
              </form>

              <div class="cart-item__line-total">
                <?= $e(Product::formatPrice($line['line_gross'], $currency)) ?>
              </div>

              <!-- Remove form -->
              <form method="POST" action="<?= $e($router->url('cart/remove')) ?>" class="cart-item__remove-form">
                <?= Csrf::field() ?>
                <input type="hidden" name="item_id" value="<?= $e($line['id']) ?>">
                <button
                  type="submit"
                  class="btn btn--ghost btn--sm cart-item__remove-btn"
                  aria-label="<?= $e($t('Remove')) ?> <?= $e($line['name']) ?>"
                >
                  <?= $e($t('Remove')) ?>
                </button>
              </form>
            </article>
          <?php endforeach; ?>
        </div>

        <!-- ── Order summary ───────────────────────────────────────────────── -->
        <aside class="cart-view__summary" aria-label="Order summary">
          <div class="cart-summary-box">
            <h2 class="cart-summary-box__title"><?= $e($t('Subtotal')) ?></h2>

            <dl class="cart-summary-box__lines">
              <div class="cart-summary-box__line">
                <dt><?= $e($t('Subtotal')) ?></dt>
                <dd><?= $e(Product::formatPrice($totals['subtotal_gross'], $currency)) ?></dd>
              </div>
              <div class="cart-summary-box__line cart-summary-box__line--muted">
                <dt><?= $e($t('VAT included')) ?></dt>
                <dd><?= $e(Product::formatPrice($totals['vat_amount'], $currency)) ?></dd>
              </div>
              <div class="cart-summary-box__line">
                <dt><?= $e($t('Shipping')) ?></dt>
                <dd><?= $e($t('Calculated at checkout')) ?></dd>
              </div>
            </dl>

            <div class="cart-summary-box__total">
              <span><?= $e($t('Total')) ?></span>
              <span><?= $e(Product::formatPrice($totals['subtotal_gross'], $currency)) ?>+</span>
            </div>

            <a href="<?= $e($router->url('checkout')) ?>" class="btn btn--primary btn--full">
              <?= $e($t('Proceed to checkout')) ?>
            </a>
            <a href="<?= $e($router->url()) ?>" class="btn btn--ghost btn--full">
              <?= $e($t('Continue shopping')) ?>
            </a>
          </div>
        </aside>

      </div><!-- /.cart-view__layout -->
    <?php endif; ?>

  </div>
</section>
