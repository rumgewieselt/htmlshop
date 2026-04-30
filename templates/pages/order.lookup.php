<?php declare(strict_types=1);
// $result = order|null, $errors = [], $values = []
$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$t = static fn(string $k, array $a = []): string => I18n::t($k, $a);

$val = static fn(string $k): string => $e($values[$k] ?? '');
$err = static fn(string $k): string
    => isset($errors[$k]) ? '<p class="field-error" role="alert">' . $e($errors[$k]) . '</p>' : '';
?>
<section class="order-lookup">
  <div class="container">
    <h1 class="order-lookup__title"><?= $e($t('Look up your order')) ?></h1>

    <div class="order-lookup__layout">
      <div class="order-lookup__form-wrap">
        <form
          method="POST"
          action="<?= $e($router->url('order-lookup')) ?>"
          class="order-lookup__form"
        >
          <?= Csrf::field() ?>

          <div class="field <?= isset($errors['email']) ? 'field--error' : '' ?>">
            <label class="field__label" for="lookup-email"><?= $e($t('Email address')) ?></label>
            <input
              type="email"
              id="lookup-email"
              name="email"
              value="<?= $val('email') ?>"
              class="input"
              autocomplete="email"
              required
            >
            <?= $err('email') ?>
          </div>

          <div class="field <?= isset($errors['order_number']) ? 'field--error' : '' ?>">
            <label class="field__label" for="lookup-order-number"><?= $e($t('Order number')) ?></label>
            <input
              type="text"
              id="lookup-order-number"
              name="order_number"
              value="<?= $val('order_number') ?>"
              placeholder="ORD-2026-00001"
              class="input"
              required
            >
            <?= $err('order_number') ?>
          </div>

          <button type="submit" class="btn btn--primary"><?= $e($t('Find order')) ?></button>
        </form>
      </div>

      <!-- Result -->
      <?php if (isset($result) && $result !== null): ?>
        <div class="order-lookup__result">
          <h2><?= $e($t('Order status')) ?></h2>
          <p>
            <?= $e($result['order_number']) ?> —
            <shop-badge type="status-<?= $e($result['status']) ?>">
              <?= $e($t($result['status'])) ?>
            </shop-badge>
          </p>
          <p class="text-muted">
            <?= $e('Placed: ' . date('d M Y', strtotime($result['created_at']))) ?>
          </p>

          <table class="order-table">
            <thead>
              <tr>
                <th scope="col"><?= $e($t('Products')) ?></th>
                <th scope="col" class="text-right"><?= $e($t('Quantity')) ?></th>
                <th scope="col" class="text-right"><?= $e($t('Total')) ?></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($result['items'] as $item): ?>
                <tr>
                  <td>
                    <?= $e($item['product_name'] ?? $item['product_slug']) ?>
                    <?php if ($item['variant_key']): ?>
                      <small> (<?= $e($item['variant_key']) ?>)</small>
                    <?php endif; ?>
                  </td>
                  <td class="text-right"><?= (int) $item['quantity'] ?></td>
                  <td class="text-right"><?= $e(Product::formatPrice((float) $item['unit_gross'] * (int) $item['quantity'], $result['currency'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr class="order-table__total">
                <td colspan="2"><strong><?= $e($t('Total')) ?></strong></td>
                <td class="text-right">
                  <strong><?= $e(Product::formatPrice((float) $result['total_gross'], $result['currency'])) ?></strong>
                </td>
              </tr>
            </tfoot>
          </table>
        </div>

      <?php elseif (!empty($values) && $result === null): ?>
        <div class="order-lookup__result">
          <shop-alert type="error"><?= $e($t('Order not found')) ?></shop-alert>
        </div>
      <?php endif; ?>

    </div>
  </div>
</section>
