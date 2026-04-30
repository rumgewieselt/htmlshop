<?php declare(strict_types=1);
// $suggested = ['country' => string, 'language' => string, 'label' => string]
$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$t = static fn(string $k, array $a = []): string => I18n::t($k, $a);
?>
<shop-alert type="info" class="locale-banner" role="region" aria-label="Region suggestion">
  <div class="container locale-banner__inner">
    <p class="locale-banner__message">
      <?= $e($t('We noticed you might prefer')) ?>
      <a href="<?= $e($router->url('', $suggested['country'], $suggested['language'])) ?>"
         class="locale-banner__switch-link">
        <?= $e($suggested['label']) ?>
      </a>
    </p>
    <form method="POST" action="/locale/dismiss" class="locale-banner__dismiss">
      <?= Csrf::field() ?>
      <button type="submit" class="locale-banner__dismiss-btn"><?= $e($t('Stay here')) ?></button>
    </form>
  </div>
</shop-alert>
