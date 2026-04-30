<?php declare(strict_types=1);
// $step, $methods, $freeOver, $totals, $selected, $errors
$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$t = static fn(string $k, array $a = []): string => I18n::t($k, $a);

$subtotalGross = (float) ($totals['subtotal_gross'] ?? 0);
$vatConfig     = require CONFIG_DIR . '/vat.php';
$vatRate       = (float) ($vatConfig[$country] ?? 0.0);
?>
<section class="checkout checkout--shipping">
  <div class="container">

    <?php include TEMPLATES_DIR . '/components/component.checkout-steps.php'; ?>

    <h1 class="checkout__title"><?= $e($t('Choose a shipping method')) ?></h1>

    <div class="checkout__layout">
      <div class="checkout__main">
        <form
          method="POST"
          action="<?= $e($router->url('checkout/shipping')) ?>"
          class="checkout-form"
        >
          <?= Csrf::field() ?>

          <?php if (!empty($errors['shipping_method'])): ?>
            <p class="field-error" role="alert"><?= $e($errors['shipping_method']) ?></p>
          <?php endif; ?>

          <fieldset class="form-group">
            <legend class="form-group__legend sr-only"><?= $e($t('Choose a shipping method')) ?></legend>

            <div class="shipping-methods">
              <?php foreach ($methods as $method): ?>
                <?php
                $net      = (float) $method['net'];
                $gross    = round($net * (1 + $vatRate), 2);
                $isFree   = $subtotalGross >= $freeOver;
                $displayGross = $isFree ? 0.00 : $gross;
                $priceLabel   = $displayGross === 0.0
                    ? $t('Free')
                    : Product::formatPrice($displayGross, $currency);
                ?>
                <label class="shipping-method <?= ($selected === $method['id']) ? 'shipping-method--selected' : '' ?>">
                  <input
                    type="radio"
                    name="shipping_method"
                    value="<?= $e($method['id']) ?>"
                    class="shipping-method__input"
                    <?= ($selected === $method['id'] || (empty($selected) && $method === reset($methods))) ? 'checked' : '' ?>
                    required
                  >
                  <span class="shipping-method__details">
                    <span class="shipping-method__label"><?= $e($t($method['label'])) ?></span>
                    <span class="shipping-method__days"><?= $e($t('Estimated delivery: %s days', [$method['days']])) ?></span>
                  </span>
                  <span class="shipping-method__price"><?= $e($priceLabel) ?></span>
                </label>
              <?php endforeach; ?>
            </div>

            <?php if ($subtotalGross < $freeOver): ?>
              <p class="shipping-free-threshold">
                <?= $e(sprintf(
                    'Add %s more for free shipping',
                    Product::formatPrice(round($freeOver - $subtotalGross, 2), $currency)
                )) ?>
              </p>
            <?php endif; ?>
          </fieldset>

          <div class="checkout-form__actions">
            <button type="submit" class="btn btn--primary">
              <?= $e($t('Continue')) ?> &rarr;
            </button>
            <a href="<?= $e($router->url('checkout/details')) ?>" class="btn btn--ghost">
              &larr; <?= $e($t('Back')) ?>
            </a>
          </div>
        </form>
      </div>

      <aside class="checkout__sidebar">
        <?php
        $sidebarLines  = Cart::lines($country, $currency, $language);
        $sidebarTotals = Cart::totals($country, $currency, $language);
        ?>
        <div class="cart-summary-box">
          <h2 class="cart-summary-box__title"><?= $e($t('Order Summary')) ?></h2>
          <?php foreach ($sidebarLines as $line): ?>
            <div class="cart-summary-box__item">
              <span><?= $e($line['name']) ?><?= $line['variant_key'] ? ' / ' . $e($line['variant_key']) : '' ?> &times;<?= (int) $line['quantity'] ?></span>
              <span><?= $e(Product::formatPrice($line['line_gross'], $currency)) ?></span>
            </div>
          <?php endforeach; ?>
          <div class="cart-summary-box__total">
            <span><?= $e($t('Subtotal')) ?></span>
            <span><?= $e(Product::formatPrice($sidebarTotals['subtotal_gross'], $currency)) ?></span>
          </div>
        </div>
      </aside>
    </div>

  </div>
</section>
