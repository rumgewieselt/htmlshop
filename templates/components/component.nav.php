<?php declare(strict_types=1);
$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$t = static fn(string $k, array $a = []): string => I18n::t($k, $a);
?>
<nav class="site-nav" aria-label="Main navigation">
  <ul class="site-nav__list" role="list">
    <li><a href="<?= $e($router->url()) ?>" class="site-nav__link"><?= $e($t('Shop')) ?></a></li>
    <li><a href="<?= $e($router->url('order-lookup')) ?>" class="site-nav__link"><?= $e($t('Order Lookup')) ?></a></li>
  </ul>
</nav>
