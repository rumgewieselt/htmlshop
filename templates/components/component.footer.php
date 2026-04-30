<?php declare(strict_types=1);
$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$t = static fn(string $k, array $a = []): string => I18n::t($k, $a);
?>
<footer class="site-footer">
  <div class="site-footer__inner container">

    <div class="site-footer__brand">
      <a href="<?= $e($router->url()) ?>" class="site-footer__logo"><?= $e(SHOP_NAME) ?></a>
      <p class="site-footer__tagline">HTML-first. Zero JavaScript. PHP + SQLite.</p>
    </div>

    <nav class="site-footer__nav" aria-label="Footer navigation">
      <ul class="site-footer__list" role="list">
        <li><a href="<?= $e($router->url()) ?>"><?= $e($t('Shop')) ?></a></li>
        <li><a href="<?= $e($router->url('order-lookup')) ?>"><?= $e($t('Order Lookup')) ?></a></li>
        <li><a href="/admin/"><?= $e('Admin') ?></a></li>
      </ul>
    </nav>

    <div class="site-footer__meta">
      <p><?= $e($t('All prices include VAT')) ?></p>
      <p><?= $e($t('Payment: bank transfer')) ?></p>
    </div>

    <p class="site-footer__copy">
      &copy; <?= date('Y') ?> <?= $e(SHOP_NAME) ?>.
      <a href="https://github.com/htmlshop/htmlshop" rel="noopener">Open source on GitHub</a>.
    </p>

  </div>
</footer>
