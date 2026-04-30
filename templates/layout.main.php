<?php
declare(strict_types=1);
// Variables available from Router::render():
// $country, $language, $currency, $router, $cartCount, $flash, $pageTemplate,
// $mismatch, $suggested, $pageTitle, and any page-specific vars via extract()

$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$t = static fn(string $k, array $a = []): string => I18n::t($k, $a);

$htmlLang = I18n::htmlLang();

// CSS files loaded per template — base set + page-specific
$cssBase = [
    'layout.main',
    'component.header',
    'component.footer',
    'component.nav',
    'component.cart-summary',
    'component.breadcrumb',
    'component.badge',
    'component.price',
    'component.product-card',
];
$cssPage = match($pageTemplate) {
    'catalog.listing'       => ['catalog.listing'],
    'catalog.detail'        => ['catalog.detail'],
    'cart.view'             => ['cart.view'],
    'checkout.review'       => ['component.checkout-steps', 'checkout.review'],
    'checkout.details'      => ['component.checkout-steps', 'checkout.details'],
    'checkout.shipping'     => ['component.checkout-steps', 'checkout.shipping'],
    'checkout.summary'      => ['component.checkout-steps', 'checkout.summary'],
    'checkout.confirmation' => ['checkout.confirmation'],
    'order.lookup'          => ['order.lookup'],
    default                 => [],
};
$allCss = array_merge($cssBase, $cssPage);
?>
<!DOCTYPE html>
<html lang="<?= $e($htmlLang) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $e($pageTitle ?? SHOP_NAME) ?></title>
  <meta name="description" content="<?= $e(SHOP_NAME . ' — HTML-first e-commerce') ?>">
  <link rel="icon" href="/favicon.ico" sizes="any">
  <?php foreach ($allCss as $css): ?>
  <link rel="stylesheet" href="/assets/css/<?= $e($css) ?>.css">
  <?php endforeach; ?>
</head>
<body class="page-<?= $e(str_replace('.', '-', $pageTemplate ?? 'default')) ?>">

<?php if ($mismatch && $suggested !== null): ?>
  <?php include TEMPLATES_DIR . '/components/component.locale-banner.php'; ?>
<?php endif; ?>

<?php include TEMPLATES_DIR . '/components/component.header.php'; ?>

<main id="main-content">
  <?php if (!empty($flash['error'])): ?>
    <div class="container">
      <shop-alert type="error" role="alert">
        <?= $e($flash['error']) ?>
      </shop-alert>
    </div>
  <?php endif; ?>
  <?php if (!empty($flash['success'])): ?>
    <div class="container">
      <shop-alert type="success" role="alert">
        <?= $e($flash['success']) ?>
      </shop-alert>
    </div>
  <?php endif; ?>

  <?php include TEMPLATES_DIR . '/pages/' . $pageTemplate . '.php'; ?>
</main>

<?php include TEMPLATES_DIR . '/components/component.footer.php'; ?>

</body>
</html>
