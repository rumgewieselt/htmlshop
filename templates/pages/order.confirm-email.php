<?php declare(strict_types=1);
// $orderNumber = string, $errors = []
$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$t = static fn(string $k, array $a = []): string => I18n::t($k, $a);

$err = static fn(string $k): string
    => isset($errors[$k]) ? '<p class="field-error" role="alert">' . $e($errors[$k]) . '</p>' : '';
?>
<section class="order-lookup">
  <div class="container">
    <h1 class="order-lookup__title"><?= $e($t('Order Confirmed')) ?></h1>
    <p class="text-muted" style="margin-bottom: var(--space-xl);">
      <?= $e($t('Enter the email address used for this order to view details')) ?>.
    </p>

    <div class="order-lookup__layout">
      <div class="order-lookup__form-wrap">
        <form
          method="POST"
          action="<?= $e($router->url('order/' . $orderNumber)) ?>"
          class="order-lookup__form"
        >
          <?= Csrf::field() ?>

          <div class="field <?= isset($errors['email']) ? 'field--error' : '' ?>">
            <label class="field__label" for="confirm-email"><?= $e($t('Email address')) ?></label>
            <input
              type="email"
              id="confirm-email"
              name="email"
              class="input"
              autocomplete="email"
              required
            >
            <?= $err('email') ?>
          </div>

          <button type="submit" class="btn btn--primary"><?= $e($t('View order')) ?></button>
        </form>
      </div>
    </div>
  </div>
</section>
