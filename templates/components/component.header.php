<?php declare(strict_types=1);
$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$t = static fn(string $k, array $a = []): string => I18n::t($k, $a);
?>
<header class="site-header">
  <div class="site-header__inner container">

    <a href="<?= $e($router->url()) ?>" class="site-header__logo" aria-label="<?= $e(SHOP_NAME) ?> — <?= $e($t('Home')) ?>">
      <span class="site-header__logo-text"><?= $e(SHOP_NAME) ?></span>
    </a>

    <?php include TEMPLATES_DIR . '/components/component.nav.php'; ?>

    <div class="site-header__actions">
      <?php include TEMPLATES_DIR . '/components/component.cart-summary.php'; ?>
      <?php include TEMPLATES_DIR . '/components/component.locale-switcher.php'; ?>
    </div>

  </div>
</header>
