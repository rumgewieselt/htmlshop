<?php declare(strict_types=1);
// $products = Product[], $search = string, $category = string
$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$t = static fn(string $k, array $a = []): string => I18n::t($k, $a);

// Gather all categories from all products
$allProducts     = Product::loadAll($language);
$allCategories   = [];
foreach ($allProducts as $p) {
    foreach ($p->categories as $cat) {
        if (!in_array($cat, ['new', 'sale'], true)) {
            $allCategories[] = $cat;
        }
    }
}
$allCategories = array_unique($allCategories);
sort($allCategories);
?>
<section class="catalog-listing">
  <div class="container">

    <header class="catalog-listing__header">
      <h1 class="catalog-listing__title"><?= $e($t('Shop')) ?></h1>
    </header>

    <!-- Filter bar — form GET, full page reload, zero JS -->
    <form class="catalog-listing__filters" method="GET" action="<?= $e($router->url()) ?>">
      <div class="catalog-listing__filter-row">
        <div class="catalog-listing__search">
          <label for="search-input" class="sr-only"><?= $e($t('Search products…')) ?></label>
          <input
            type="search"
            id="search-input"
            name="q"
            value="<?= $e($search) ?>"
            placeholder="<?= $e($t('Search products…')) ?>"
            class="input catalog-listing__search-input"
          >
        </div>
        <?php if (!empty($allCategories)): ?>
          <div class="catalog-listing__category">
            <label for="category-select" class="sr-only"><?= $e($t('Filter by category')) ?></label>
            <select id="category-select" name="category" class="input catalog-listing__category-select">
              <option value=""><?= $e($t('All categories')) ?></option>
              <?php foreach ($allCategories as $cat): ?>
                <option value="<?= $e($cat) ?>" <?= $cat === $category ? 'selected' : '' ?>>
                  <?= $e(ucfirst($cat)) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php endif; ?>
        <button type="submit" class="btn btn--secondary catalog-listing__filter-btn">
          <?= $e($t('Search')) ?>
        </button>
        <?php if ($search !== '' || $category !== ''): ?>
          <a href="<?= $e($router->url()) ?>" class="btn btn--ghost">✕ Clear</a>
        <?php endif; ?>
      </div>
    </form>

    <?php if (empty($products)): ?>
      <p class="catalog-listing__empty"><?= $e($t('No products found')) ?></p>
    <?php else: ?>
      <shop-cards class="catalog-listing__grid">
        <?php foreach ($products as $product): ?>
          <?php include TEMPLATES_DIR . '/components/component.product-card.php'; ?>
        <?php endforeach; ?>
      </shop-cards>
    <?php endif; ?>

  </div>
</section>
