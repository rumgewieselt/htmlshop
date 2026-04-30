<?php declare(strict_types=1);
// $step, $lines, $totals, $shipping, $shipGross, $details, $totalGross
$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$t = static fn(string $k, array $a = []): string => I18n::t($k, $a);
$addr = $details['billing_address'] ?? [];
?>
<section class="checkout checkout--summary">
  <div class="container">

    <?php include TEMPLATES_DIR . '/components/component.checkout-steps.php'; ?>

    <h1 class="checkout__title"><?= $e($t('Order Summary')) ?></h1>

    <div class="checkout__layout">
      <div class="checkout__main">

        <!-- Order lines -->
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
                  <?= $e($line['name']) ?>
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
            <tr>
              <td colspan="2"><?= $e($t('Shipping')) ?> (<?= $e($shipping['label']) ?>)</td>
              <td class="text-right"><?= $e(Product::formatPrice($shipGross, $currency)) ?></td>
            </tr>
            <tr class="order-table__total">
              <td colspan="2"><strong><?= $e($t('Total')) ?></strong></td>
              <td class="text-right"><strong><?= $e(Product::formatPrice($totalGross, $currency)) ?></strong></td>
            </tr>
          </tfoot>
        </table>

        <!-- Delivery address -->
        <div class="summary-section">
          <h2 class="summary-section__title"><?= $e($t('Delivery address')) ?></h2>
          <address class="summary-address">
            <?= $e($addr['name']     ?? '') ?><br>
            <?= $e($addr['line1']    ?? '') ?><br>
            <?php if (!empty($addr['line2'])): ?><?= $e($addr['line2']) ?><br><?php endif; ?>
            <?= $e($addr['postcode'] ?? '') ?> <?= $e($addr['city'] ?? '') ?><br>
            <?= $e(COUNTRY_NAMES[$country] ?? $country) ?>
          </address>
          <p><a href="<?= $e($router->url('checkout/details')) ?>" class="link"><?= $e($t('Edit')) ?></a></p>
        </div>

        <!-- Payment method -->
        <div class="summary-section">
          <h2 class="summary-section__title"><?= $e($t('Payment method')) ?></h2>
          <p><?= $e($t('Bank transfer')) ?></p>
          <p class="text-muted">
            <?= $e('Payment instructions will be shown after placing your order and emailed to') ?>
            <strong><?= $e($details['email'] ?? '') ?></strong>.
          </p>
        </div>

        <!-- Place order form -->
        <form
          method="POST"
          action="<?= $e($router->url('checkout/confirm')) ?>"
          class="checkout-form checkout-form--confirm"
        >
          <?= Csrf::field() ?>
          <div class="checkout-form__actions">
            <button type="submit" class="btn btn--primary btn--lg">
              <?= $e($t('Place order')) ?> — <?= $e(Product::formatPrice($totalGross, $currency)) ?>
            </button>
            <a href="<?= $e($router->url('checkout/shipping')) ?>" class="btn btn--ghost">
              &larr; <?= $e($t('Back')) ?>
            </a>
          </div>
          <p class="checkout-form__legal">
            By placing this order you agree to pay <?= $e(Product::formatPrice($totalGross, $currency)) ?>
            via bank transfer within 14 days of receiving your invoice.
          </p>
        </form>

      </div>

      <aside class="checkout__sidebar">
        <div class="cart-summary-box">
          <dl class="cart-summary-box__lines">
            <div class="cart-summary-box__line">
              <dt><?= $e($t('Subtotal')) ?></dt>
              <dd><?= $e(Product::formatPrice($totals['subtotal_gross'], $currency)) ?></dd>
            </div>
            <div class="cart-summary-box__line">
              <dt><?= $e($t('Shipping')) ?></dt>
              <dd><?= $e(Product::formatPrice($shipGross, $currency)) ?></dd>
            </div>
            <div class="cart-summary-box__line cart-summary-box__line--muted">
              <dt><small><?= $e($t('VAT included')) ?></small></dt>
              <dd><small><?= $e(Product::formatPrice($totals['vat_amount'], $currency)) ?></small></dd>
            </div>
          </dl>
          <div class="cart-summary-box__total">
            <span><?= $e($t('Total')) ?></span>
            <span><?= $e(Product::formatPrice($totalGross, $currency)) ?></span>
          </div>
        </div>
      </aside>
    </div>

  </div>
</section>
