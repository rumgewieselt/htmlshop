<?php declare(strict_types=1);
// $step, $values = [], $errors = []
$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$t = static fn(string $k, array $a = []): string => I18n::t($k, $a);

// Pre-fill from previous attempt or saved session
$draft = $_SESSION['checkout']['details_draft'] ?? [];
unset($_SESSION['checkout']['details_draft']);
$v = !empty($values) ? $values : $draft;

$val = static fn(string $k): string => $e($v[$k] ?? '');
$err = static fn(string $k): string
    => isset($errors[$k]) ? '<p class="field-error" role="alert">' . $e($errors[$k]) . '</p>' : '';
?>
<section class="checkout checkout--details">
  <div class="container">

    <?php include TEMPLATES_DIR . '/components/component.checkout-steps.php'; ?>

    <h1 class="checkout__title"><?= $e($t('Your Details')) ?></h1>

    <div class="checkout__layout">
      <div class="checkout__main">
        <form
          method="POST"
          action="<?= $e($router->url('checkout/details')) ?>"
          class="checkout-form"
          novalidate
        >
          <?= Csrf::field() ?>

          <fieldset class="form-group">
            <legend class="form-group__legend"><?= $e($t('Contact')) ?></legend>

            <div class="field <?= isset($errors['name']) ? 'field--error' : '' ?>">
              <label class="field__label" for="checkout-name"><?= $e($t('Name')) ?> <abbr title="required">*</abbr></label>
              <input
                type="text"
                id="checkout-name"
                name="name"
                value="<?= $val('name') ?>"
                class="input"
                autocomplete="name"
                required
              >
              <?= $err('name') ?>
            </div>

            <div class="field <?= isset($errors['email']) ? 'field--error' : '' ?>">
              <label class="field__label" for="checkout-email"><?= $e($t('Email address')) ?> <abbr title="required">*</abbr></label>
              <input
                type="email"
                id="checkout-email"
                name="email"
                value="<?= $val('email') ?>"
                class="input"
                autocomplete="email"
                required
              >
              <?= $err('email') ?>
            </div>
          </fieldset>

          <fieldset class="form-group">
            <legend class="form-group__legend"><?= $e($t('Billing Address')) ?></legend>

            <div class="field <?= isset($errors['line1']) ? 'field--error' : '' ?>">
              <label class="field__label" for="checkout-line1"><?= $e($t('Address')) ?> <abbr title="required">*</abbr></label>
              <input
                type="text"
                id="checkout-line1"
                name="line1"
                value="<?= $val('line1') ?>"
                class="input"
                autocomplete="address-line1"
                required
              >
              <?= $err('line1') ?>
            </div>

            <div class="field">
              <label class="field__label" for="checkout-line2"><?= $e($t('Address line 2')) ?></label>
              <input
                type="text"
                id="checkout-line2"
                name="line2"
                value="<?= $val('line2') ?>"
                class="input"
                autocomplete="address-line2"
              >
            </div>

            <div class="field-row">
              <div class="field <?= isset($errors['city']) ? 'field--error' : '' ?>">
                <label class="field__label" for="checkout-city"><?= $e($t('City')) ?> <abbr title="required">*</abbr></label>
                <input
                  type="text"
                  id="checkout-city"
                  name="city"
                  value="<?= $val('city') ?>"
                  class="input"
                  autocomplete="address-level2"
                  required
                >
                <?= $err('city') ?>
              </div>

              <div class="field <?= isset($errors['postcode']) ? 'field--error' : '' ?>">
                <label class="field__label" for="checkout-postcode"><?= $e($t('Postcode / ZIP')) ?> <abbr title="required">*</abbr></label>
                <input
                  type="text"
                  id="checkout-postcode"
                  name="postcode"
                  value="<?= $val('postcode') ?>"
                  class="input"
                  autocomplete="postal-code"
                  required
                >
                <?= $err('postcode') ?>
              </div>
            </div>

            <div class="field">
              <label class="field__label" for="checkout-country"><?= $e($t('Country')) ?></label>
              <input
                type="text"
                id="checkout-country"
                value="<?= $e(COUNTRY_NAMES[$country] ?? $country) ?>"
                class="input"
                readonly
                aria-readonly="true"
              >
              <p class="field__hint">
                <?= $e('Shipping to ' . (COUNTRY_NAMES[$country] ?? $country) . '.') ?>
                <a href="<?= $e($router->url()) ?>">Change country</a>
              </p>
            </div>
          </fieldset>

          <div class="checkout-form__actions">
            <button type="submit" class="btn btn--primary">
              <?= $e($t('Continue to shipping')) ?> &rarr;
            </button>
            <a href="<?= $e($router->url('checkout')) ?>" class="btn btn--ghost">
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
