<?php declare(strict_types=1);
// $product = Product instance
$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$t = static fn(string $k, array $a = []): string => I18n::t($k, $a);

$gross   = $product->grossPrice($currency, $country);
$net     = $product->netPrice($currency);
$vat     = $product->vatAmount($currency, $country);
$priceStr= Product::formatPrice($gross, $currency);

// For variant selection, PHP pre-renders all combination states.
// CSS :checked toggles stock status display per combination.
// Disabled inputs mark out-of-stock variants.

$breadcrumbs = [
    ['label' => $t('Shop'),       'url'  => $router->url()],
    ['label' => $product->name,   'url'  => null],
];
?>

<div class="catalog-detail">
  <div class="container">

    <?php include TEMPLATES_DIR . '/components/component.breadcrumb.php'; ?>

    <article class="product-detail" itemscope itemtype="https://schema.org/Product">

      <!-- ── Image gallery ────────────────────────────────────────────────── -->
      <section class="product-detail__gallery" aria-label="Product images">
        <?php
        $images = [];
        $imgDir = PUBLIC_DIR . '/assets/images/products/' . $product->slug;
        if (is_dir($imgDir)) {
            $imgFiles = glob($imgDir . '/*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: [];
            foreach ($imgFiles as $img) {
                if (!str_ends_with($img, 'thumb.jpg')) {
                    $images[] = '/assets/images/products/' . $product->slug . '/' . basename($img);
                }
            }
        }
        ?>
        <div class="product-gallery">
          <?php if (!empty($images)): ?>
            <?php foreach ($images as $i => $img): ?>
              <figure class="product-gallery__slide">
                <img
                  src="<?= $e($img) ?>"
                  alt="<?= $e($product->name) ?> — image <?= $i + 1 ?>"
                  class="product-gallery__image"
                  loading="<?= $i === 0 ? 'eager' : 'lazy' ?>"
                  itemprop="image"
                >
              </figure>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="product-gallery__placeholder" aria-hidden="true">
              <span><?= $e($product->name) ?></span>
            </div>
          <?php endif; ?>
        </div>
      </section>

      <!-- ── Product info ─────────────────────────────────────────────────── -->
      <div class="product-detail__info">

        <header class="product-detail__header">
          <?php if (in_array('new', $product->categories, true)): ?>
            <shop-badge type="new"><?= $e($t('New')) ?></shop-badge>
          <?php endif; ?>
          <h1 class="product-detail__name" itemprop="name"><?= $e($product->name) ?></h1>
          <p class="product-detail__sku">
            <?= $e($t('SKU')) ?>: <span itemprop="sku"><?= $e($product->sku) ?></span>
          </p>
        </header>

        <!-- Price display -->
        <div class="product-detail__pricing" itemprop="offers" itemscope itemtype="https://schema.org/Offer">
          <meta itemprop="priceCurrency" content="<?= $e($currency) ?>">
          <meta itemprop="price" content="<?= $e((string) $gross) ?>">
          <shop-price class="product-detail__price" vat-included>
            <span class="product-detail__gross"><?= $e($priceStr) ?></span>
          </shop-price>
          <p class="product-detail__vat-info">
            <?= $e($t('incl. VAT')) ?>
            <?php if ($vat > 0): ?>
              &mdash; <?= $e(Product::formatPrice($net, $currency)) ?> <?= $e($t('excl. VAT')) ?>
            <?php endif; ?>
          </p>
        </div>

        <!-- ── Add to cart form ─────────────────────────────────────────── -->
        <form
          method="POST"
          action="<?= $e($router->url('cart/add')) ?>"
          class="product-detail__form"
        >
          <?= Csrf::field() ?>
          <input type="hidden" name="slug" value="<?= $e($product->slug) ?>">

          <!-- Variants — radio inputs + CSS :checked for stock states -->
          <?php foreach ($product->variants as $variant): ?>
            <fieldset class="product-variants" id="variant-<?= $e($variant['id']) ?>">
              <legend class="product-variants__legend">
                <?= $e($t('Select %s', [$variant['label']])) ?>
              </legend>
              <div class="product-variants__options">
                <?php foreach ($variant['options'] as $option): ?>
                  <?php
                  // Check stock for this option (for single-dimension variants only).
                  // Multi-dimension combinations are checked server-side on add-to-cart.
                  $stockKey   = null;
                  $stockCount = 999; // default: in stock
                  if (count($product->variants) === 1) {
                      $stockKey   = $option;
                      $stockCount = $product->stockFor($stockKey);
                  }
                  $outOfStock = $stockCount <= 0;
                  $lowStock   = !$outOfStock && $stockCount <= 3;
                  ?>
                  <label
                    class="variant-option <?= $outOfStock ? 'variant-option--unavailable' : '' ?> <?= $lowStock ? 'variant-option--low' : '' ?>"
                    title="<?= $outOfStock ? $e($t('Out of stock')) : ($lowStock ? $e($t('Low stock')) : '') ?>"
                  >
                    <input
                      type="radio"
                      name="variant[<?= $e($variant['id']) ?>]"
                      value="<?= $e($option) ?>"
                      class="variant-option__input"
                      <?= $outOfStock ? 'disabled' : '' ?>
                      required
                    >
                    <span class="variant-option__label"><?= $e($option) ?></span>
                    <?php if ($lowStock && !$outOfStock): ?>
                      <span class="variant-option__stock sr-only"><?= $e($t('Low stock')) ?></span>
                    <?php endif; ?>
                  </label>
                <?php endforeach; ?>
              </div>
            </fieldset>
          <?php endforeach; ?>

          <!-- Quantity -->
          <div class="product-detail__quantity">
            <label for="product-qty" class="product-detail__qty-label">
              <?= $e($t('Quantity')) ?>
            </label>
            <input
              type="number"
              id="product-qty"
              name="quantity"
              value="1"
              min="1"
              max="99"
              class="input product-detail__qty-input"
            >
          </div>

          <!-- Stock status (for non-variant products) -->
          <?php if (!$product->hasVariants()): ?>
            <?php $overallStock = $product->stockFor(null); ?>
            <?php if ($overallStock <= 0): ?>
              <shop-badge type="out-of-stock"><?= $e($t('Out of stock')) ?></shop-badge>
            <?php elseif ($overallStock <= 3): ?>
              <shop-badge type="low-stock"><?= $e($t('Only %d left', [$overallStock])) ?></shop-badge>
            <?php endif; ?>
          <?php endif; ?>

          <button
            type="submit"
            class="btn btn--primary product-detail__add-btn"
            <?= (!$product->hasVariants() && $product->stockFor(null) <= 0) ? 'disabled' : '' ?>
          >
            <?= $e($t('Add to cart')) ?>
          </button>
        </form>

        <!-- ── Product description ──────────────────────────────────────── -->
        <div class="product-detail__description" itemprop="description">
          <?= $product->descriptionHtml ?>
        </div>

      </div><!-- /.product-detail__info -->
    </article>

  </div>
</div>
