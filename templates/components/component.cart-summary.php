<?php declare(strict_types=1);
$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$t = static fn(string $k, array $a = []): string => I18n::t($k, $a);
$count = $cartCount ?? 0;
?>
<shop-cart-summary>
  <a href="<?= $e($router->url('cart')) ?>" class="cart-link" aria-label="<?= $e($t('Cart')) ?><?= $count > 0 ? ': ' . $e($count === 1 ? $t('%d item', [$count]) : $t('%d items', [$count])) : '' ?>">
    <span class="cart-link__icon" aria-hidden="true">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
        <path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/>
        <line x1="3" y1="6" x2="21" y2="6"/>
        <path d="M16 10a4 4 0 01-8 0"/>
      </svg>
    </span>
    <span class="cart-link__label"><?= $e($t('Cart')) ?></span>
    <?php if ($count > 0): ?>
      <span class="cart-link__count" aria-hidden="true"><?= $count ?></span>
    <?php endif; ?>
  </a>
</shop-cart-summary>
