<?php declare(strict_types=1);
// $product = Product instance
// $country, $currency, $language available from layout scope
$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$t = static fn(string $k, array $a = []): string => I18n::t($k, $a);

$gross       = $product->grossPrice($currency, $country);
$priceStr    = Product::formatPrice($gross, $currency);
$stockStatus = $product->stockFor(null) <= 0 ? 'out-of-stock' : '';
$isNew       = in_array('new', $product->categories, true);
?>
<shop-card <?= $stockStatus === 'out-of-stock' ? 'out-of-stock' : '' ?>>
  <article class="product-card">
    <a href="<?= $e($router->url('products/' . $product->slug)) ?>" class="product-card__link" tabindex="-1" aria-hidden="true">
      <div class="product-card__image-wrap">
        <?php
        $imgPath = PUBLIC_DIR . '/assets/images/products/' . $product->slug . '/thumb.jpg';
        if (file_exists($imgPath)): ?>
          <img src="/assets/images/products/<?= $e($product->slug) ?>/thumb.jpg"
               alt="<?= $e($product->name) ?>"
               class="product-card__image"
               loading="lazy"
               width="400" height="400">
        <?php else: ?>
          <div class="product-card__image-placeholder" aria-hidden="true"></div>
        <?php endif; ?>

        <?php if ($isNew): ?>
          <shop-badge type="new" class="product-card__badge"><?= $e($t('New')) ?></shop-badge>
        <?php endif; ?>
        <?php if ($stockStatus === 'out-of-stock'): ?>
          <shop-badge type="out-of-stock" class="product-card__badge"><?= $e($t('Out of stock')) ?></shop-badge>
        <?php endif; ?>
      </div>
    </a>
    <div class="product-card__body">
      <h2 class="product-card__name">
        <a href="<?= $e($router->url('products/' . $product->slug)) ?>" class="product-card__name-link">
          <?= $e($product->name) ?>
        </a>
      </h2>
      <shop-price class="product-card__price" vat-included>
        <?= $e($priceStr) ?>
        <small class="product-card__vat-note"><?= $e($t('incl. VAT')) ?></small>
      </shop-price>
    </div>
  </article>
</shop-card>
