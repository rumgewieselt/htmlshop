<?php declare(strict_types=1);
// $order = fully hydrated order array
$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$t = static fn(string $k, array $a = []): string => I18n::t($k, $a);
$cur = $order['currency'];
$bank = require CONFIG_DIR . '/bank.php';
?>
<section class="checkout checkout--confirmation">
  <div class="container">

    <div class="confirmation">
      <div class="confirmation__icon" aria-hidden="true">✓</div>
      <h1 class="confirmation__title"><?= $e($t('Thank you for your order!')) ?></h1>
      <p class="confirmation__subtitle">
        <?= $e($t('Order confirmation sent to')) ?>
        <strong><?= $e($order['email']) ?></strong>
      </p>

      <div class="confirmation__order-number">
        <span class="confirmation__order-label"><?= $e($t('Your order number')) ?></span>
        <strong class="confirmation__order-value"><?= $e($order['order_number']) ?></strong>
      </div>

      <!-- Order items -->
      <table class="order-table">
        <thead>
          <tr>
            <th scope="col"><?= $e($t('Products')) ?></th>
            <th scope="col" class="text-right"><?= $e($t('Quantity')) ?></th>
            <th scope="col" class="text-right"><?= $e($t('Total')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($order['items'] as $item): ?>
            <tr>
              <td>
                <?= $e($item['product_name'] ?? $item['product_slug']) ?>
                <?php if ($item['variant_key']): ?>
                  <br><small class="text-muted"><?= $e($item['variant_key']) ?></small>
                <?php endif; ?>
              </td>
              <td class="text-right"><?= (int) $item['quantity'] ?></td>
              <td class="text-right"><?= $e(Product::formatPrice((float) $item['unit_gross'] * (int) $item['quantity'], $cur)) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <td colspan="2"><?= $e($t('Shipping')) ?></td>
            <td class="text-right"><?= $e(Product::formatPrice((float) $order['shipping_amount'], $cur)) ?></td>
          </tr>
          <tr class="order-table__total">
            <td colspan="2"><strong><?= $e($t('Total')) ?></strong></td>
            <td class="text-right"><strong><?= $e(Product::formatPrice((float) $order['total_gross'], $cur)) ?></strong></td>
          </tr>
        </tfoot>
      </table>

      <!-- Payment instructions -->
      <div class="confirmation__payment">
        <h2 class="confirmation__section-title"><?= $e($t('Payment instructions')) ?></h2>
        <p>
          Please transfer
          <strong><?= $e(Product::formatPrice((float) $order['total_gross'], $cur)) ?></strong>
          to the following account, quoting your order number
          <strong><?= $e($order['order_number']) ?></strong> as the payment reference:
        </p>
        <dl class="bank-details">
          <div class="bank-details__row">
            <dt>Bank</dt><dd><?= $e($bank['name']) ?></dd>
          </div>
          <div class="bank-details__row">
            <dt>IBAN</dt><dd><?= $e($bank['iban']) ?></dd>
          </div>
          <div class="bank-details__row">
            <dt>BIC</dt><dd><?= $e($bank['bic']) ?></dd>
          </div>
          <div class="bank-details__row">
            <dt><?= $e($t('Your order number')) ?></dt>
            <dd><strong><?= $e($order['order_number']) ?></strong></dd>
          </div>
        </dl>
      </div>

      <div class="confirmation__actions">
        <a href="<?= $e($router->url()) ?>" class="btn btn--primary">
          <?= $e($t('Continue shopping')) ?>
        </a>
        <a href="<?= $e($router->url('order-lookup')) ?>" class="btn btn--ghost">
          <?= $e($t('Order Lookup')) ?>
        </a>
      </div>
    </div>

  </div>
</section>
