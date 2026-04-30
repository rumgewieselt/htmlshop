<?php declare(strict_types=1);
// $step = int (1-4)
$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$t = static fn(string $k, array $a = []): string => I18n::t($k, $a);

$steps = [
    1 => $t('Review'),
    2 => $t('Details'),
    3 => $t('Shipping'),
    4 => $t('Summary'),
];
$currentStep = $step ?? 1;
?>
<nav class="checkout-steps" aria-label="Checkout progress">
  <ol class="checkout-steps__list" role="list">
    <?php foreach ($steps as $num => $label): ?>
      <li
        class="checkout-steps__step <?= $num === $currentStep ? 'checkout-steps__step--current' : '' ?> <?= $num < $currentStep ? 'checkout-steps__step--done' : '' ?>"
        <?= $num === $currentStep ? 'aria-current="step"' : '' ?>
      >
        <span class="checkout-steps__num" aria-hidden="true"><?= $num ?></span>
        <span class="checkout-steps__label"><?= $e($label) ?></span>
      </li>
    <?php endforeach; ?>
  </ol>
</nav>
