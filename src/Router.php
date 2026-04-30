<?php
declare(strict_types=1);

/**
 * Router — URL dispatcher for HTMLSHOP.
 *
 * Parses /{country}/{language}/{path}, validates locale segments, and routes
 * GET/POST requests to the appropriate page handler. All POST handlers follow
 * the Post/Redirect/Get pattern — they mutate state, set a flash message, and
 * redirect. Flash messages survive a single redirect via the PHP session.
 *
 * Admin routes (/admin/*) are handled separately with their own auth check.
 */
class Router {

    public string $country;
    public string $language;
    public string $currency;
    private string $path;   // everything after /{country}/{language}/
    private string $method; // GET | POST

    public function __construct() {
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri          = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
        $this->parseUri($uri);
    } // end of __construct

    // ── Dispatch ──────────────────────────────────────────────────────────────

    public function dispatch(): void {
        I18n::init($this->language, $this->country);
        DB::init();

        if ($this->method === 'GET') {
            $this->dispatchGet();
        } elseif ($this->method === 'POST') {
            $this->dispatchPost();
        } else {
            $this->http(405, 'Method Not Allowed');
        }; // end of method switch
    } // end of dispatch

    // ── GET routing ───────────────────────────────────────────────────────────

    private function dispatchGet(): void {
        $path = $this->path;

        // Home / catalog listing
        if ($path === '' || $path === '/') {
            $this->pageCatalogListing();
            return;
        }; // end of home

        // Product detail: products/{slug}
        if (preg_match('#^products/([a-z0-9\-]+)$#', $path, $m)) {
            $this->pageCatalogDetail($m[1]);
            return;
        }; // end of product detail

        // Cart
        if ($path === 'cart') {
            $this->pageCart();
            return;
        }; // end of cart

        // Checkout steps
        if ($path === 'checkout') {
            $this->pageCheckoutReview();
            return;
        }; // end of checkout review
        if ($path === 'checkout/details') {
            $this->pageCheckoutDetails();
            return;
        }; // end of checkout details
        if ($path === 'checkout/shipping') {
            $this->pageCheckoutShipping();
            return;
        }; // end of checkout shipping
        if ($path === 'checkout/summary') {
            $this->pageCheckoutSummary();
            return;
        }; // end of checkout summary

        // Order confirmation
        if (preg_match('#^order/([A-Z0-9\-]+)$#', $path, $m)) {
            $this->pageOrderConfirmation($m[1]);
            return;
        }; // end of order confirmation

        // Order lookup
        if ($path === 'order-lookup') {
            $this->pageOrderLookup();
            return;
        }; // end of order lookup

        $this->http(404, 'Page Not Found');
    } // end of dispatchGet

    // ── POST routing ──────────────────────────────────────────────────────────

    private function dispatchPost(): void {
        $path = $this->path;

        // CSRF check for all POST requests
        try {
            Csrf::verify($_POST['csrf_token'] ?? '');
        } catch (RuntimeException $e) {
            $this->http(403, $e->getMessage());
        }; // end of csrf check

        if ($path === 'cart/add') {
            $this->actionCartAdd();
            return;
        }; // end of cart add
        if ($path === 'cart/update') {
            $this->actionCartUpdate();
            return;
        }; // end of cart update
        if ($path === 'cart/remove') {
            $this->actionCartRemove();
            return;
        }; // end of cart remove
        if ($path === 'checkout/details') {
            $this->actionCheckoutDetails();
            return;
        }; // end of checkout details post
        if ($path === 'checkout/shipping') {
            $this->actionCheckoutShipping();
            return;
        }; // end of checkout shipping post
        if ($path === 'checkout/confirm') {
            $this->actionCheckoutConfirm();
            return;
        }; // end of checkout confirm
        if ($path === 'order-lookup') {
            $this->actionOrderLookup();
            return;
        }; // end of order lookup post

        // Order confirmation — verify email before showing details
        if (preg_match('#^order/([A-Z0-9\-]+)$#', $path, $m)) {
            $this->actionOrderConfirm($m[1]);
            return;
        }; // end of order confirm post

        $this->http(404, 'Endpoint Not Found');
    } // end of dispatchPost

    // ── Page handlers ─────────────────────────────────────────────────────────

    private function pageCatalogListing(): void {
        $search     = trim($_GET['q'] ?? '');
        $category   = trim($_GET['category'] ?? '');
        $products   = Product::loadAll($this->language);

        // Filter by search query
        if ($search !== '') {
            $products = array_filter($products, static function (Product $p) use ($search): bool {
                return stripos($p->name, $search) !== false
                    || stripos($p->slug, $search) !== false;
            });
        }; // end of search filter

        // Filter by category
        if ($category !== '') {
            $products = array_filter($products, static function (Product $p) use ($category): bool {
                return in_array($category, $p->categories, true);
            });
        }; // end of category filter

        $this->render('catalog.listing', [
            'pageTitle'  => SHOP_NAME,
            'products'   => array_values($products),
            'search'     => $search,
            'category'   => $category,
        ]);
    } // end of pageCatalogListing

    private function pageCatalogDetail(string $slug): void {
        try {
            $product = Product::load($slug, $this->language);
        } catch (RuntimeException) {
            $this->http(404, 'Product not found');
        }; // end of try

        if ($product->status !== 'active') {
            $this->http(404, 'Product not found');
        }; // end of status check

        $this->render('catalog.detail', [
            'pageTitle' => $product->name . ' — ' . SHOP_NAME,
            'product'   => $product,
        ]);
    } // end of pageCatalogDetail

    private function pageCart(): void {
        $lines  = Cart::lines($this->country, $this->currency, $this->language);
        $totals = Cart::totals($this->country, $this->currency, $this->language);

        $this->render('cart.view', [
            'pageTitle' => I18n::t('Cart') . ' — ' . SHOP_NAME,
            'lines'     => $lines,
            'totals'    => $totals,
        ]);
    } // end of pageCart

    private function pageCheckoutReview(): void {
        if (Cart::isEmpty()) {
            $this->redirect($this->url('cart'));
        }; // end of empty check
        $lines  = Cart::lines($this->country, $this->currency, $this->language);
        $totals = Cart::totals($this->country, $this->currency, $this->language);
        $this->render('checkout.review', [
            'pageTitle' => I18n::t('Checkout') . ' — ' . SHOP_NAME,
            'lines'     => $lines,
            'totals'    => $totals,
            'step'      => 1,
        ]);
    } // end of pageCheckoutReview

    private function pageCheckoutDetails(): void {
        if (Cart::isEmpty()) {
            $this->redirect($this->url('cart'));
        }; // end of empty check
        $this->render('checkout.details', [
            'pageTitle' => I18n::t('Your Details') . ' — ' . SHOP_NAME,
            'step'      => 2,
            'values'    => $_SESSION['checkout']['details'] ?? [],
            'errors'    => $this->consumeFlash('errors') ?? [],
        ]);
    } // end of pageCheckoutDetails

    private function pageCheckoutShipping(): void {
        if (Cart::isEmpty()) {
            $this->redirect($this->url('cart'));
        }; // end of empty check
        if (empty($_SESSION['checkout']['details'])) {
            $this->redirect($this->url('checkout/details'));
        }; // end of details check

        $shippingConfig = require CONFIG_DIR . '/shipping.php';
        $methods        = $shippingConfig[$this->country]['methods'] ?? [];
        $freeOver       = (float) ($shippingConfig[$this->country]['free_over'] ?? PHP_INT_MAX);
        $totals         = Cart::totals($this->country, $this->currency, $this->language);

        $this->render('checkout.shipping', [
            'pageTitle'    => I18n::t('Shipping') . ' — ' . SHOP_NAME,
            'step'         => 3,
            'methods'      => $methods,
            'freeOver'     => $freeOver,
            'totals'       => $totals,
            'selected'     => $_SESSION['checkout']['shipping']['id'] ?? '',
            'errors'       => $this->consumeFlash('errors') ?? [],
        ]);
    } // end of pageCheckoutShipping

    private function pageCheckoutSummary(): void {
        if (Cart::isEmpty()) {
            $this->redirect($this->url('cart'));
        }; // end of empty check
        if (empty($_SESSION['checkout']['details'])) {
            $this->redirect($this->url('checkout/details'));
        }; // end of details check
        if (empty($_SESSION['checkout']['shipping'])) {
            $this->redirect($this->url('checkout/shipping'));
        }; // end of shipping check

        $lines    = Cart::lines($this->country, $this->currency, $this->language);
        $totals   = Cart::totals($this->country, $this->currency, $this->language);
        $shipping = $_SESSION['checkout']['shipping'];
        $details  = $_SESSION['checkout']['details'];

        $vatConfig  = require CONFIG_DIR . '/vat.php';
        $vatRate    = (float) ($vatConfig[$this->country] ?? 0.0);
        $shipNet    = (float) $shipping['net'];
        $shipGross  = round($shipNet * (1 + $vatRate), 2);

        $this->render('checkout.summary', [
            'pageTitle'    => I18n::t('Order Summary') . ' — ' . SHOP_NAME,
            'step'         => 4,
            'lines'        => $lines,
            'totals'       => $totals,
            'shipping'     => $shipping,
            'shipGross'    => $shipGross,
            'details'      => $details,
            'totalGross'   => round($totals['subtotal_gross'] + $shipGross, 2),
        ]);
    } // end of pageCheckoutSummary

    private function pageOrderConfirmation(string $orderNumber): void {
        // GET access to order confirmation requires email verification.
        // Redirect to an email-entry form (reuse order-lookup template).
        $_SESSION['confirm_order_number'] = $orderNumber;
        $this->render('order.confirm-email', [
            'pageTitle'     => I18n::t('Order Confirmed') . ' — ' . SHOP_NAME,
            'orderNumber'   => $orderNumber,
            'errors'        => $this->consumeFlash('errors') ?? [],
        ]);
    } // end of pageOrderConfirmation

    private function pageOrderLookup(): void {
        $this->render('order.lookup', [
            'pageTitle' => I18n::t('Order Lookup') . ' — ' . SHOP_NAME,
            'result'    => null,
            'errors'    => $this->consumeFlash('errors') ?? [],
            'values'    => [],
        ]);
    } // end of pageOrderLookup

    // ── Action handlers (POST → redirect) ────────────────────────────────────

    private function actionCartAdd(): void {
        $slug       = trim($_POST['slug'] ?? '');
        $quantity   = max(1, (int) ($_POST['quantity'] ?? 1));
        $variantKey = null;

        // Collect variant selections — each variant dimension is a POST field
        // named "variant[{id}]" e.g. variant[size]=M, variant[color]=Natural
        $variantSelections = $_POST['variant'] ?? [];
        if (is_array($variantSelections) && !empty($variantSelections)) {
            $variantKey = Product::buildVariantKey($variantSelections);
        }; // end of variant collection

        try {
            Cart::add($slug, $variantKey, $quantity, $this->language);
            $this->setFlash('success', I18n::t('Item added to cart'));
        } catch (InvalidArgumentException | RuntimeException $e) {
            $this->setFlash('error', $e->getMessage());
        }; // end of try

        $this->redirect($this->url('cart'));
    } // end of actionCartAdd

    private function actionCartUpdate(): void {
        $itemId   = trim($_POST['item_id'] ?? '');
        $quantity = (int) ($_POST['quantity'] ?? 0);

        try {
            Cart::update($itemId, $quantity);
        } catch (InvalidArgumentException $e) {
            $this->setFlash('error', $e->getMessage());
        }; // end of try

        $this->redirect($this->url('cart'));
    } // end of actionCartUpdate

    private function actionCartRemove(): void {
        $itemId = trim($_POST['item_id'] ?? '');
        Cart::remove($itemId);
        $this->redirect($this->url('cart'));
    } // end of actionCartRemove

    private function actionCheckoutDetails(): void {
        $errors = [];
        $v      = $_POST;

        // Validate required fields
        $name     = trim($v['name'] ?? '');
        $email    = strtolower(trim($v['email'] ?? ''));
        $line1    = trim($v['line1'] ?? '');
        $city     = trim($v['city'] ?? '');
        $postcode = trim($v['postcode'] ?? '');

        if ($name === '')     { $errors['name']     = I18n::t('Name is required'); }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = I18n::t('A valid email address is required');
        }; // end of email validation
        if ($line1 === '')    { $errors['line1']    = I18n::t('Address is required'); }
        if ($city === '')     { $errors['city']     = I18n::t('City is required'); }
        if ($postcode === '') { $errors['postcode'] = I18n::t('Postcode is required'); }

        if (!empty($errors)) {
            $this->setFlash('errors', $errors);
            // Preserve entered values so the form pre-fills
            $_SESSION['checkout']['details_draft'] = $v;
            $this->redirect($this->url('checkout/details'));
        }; // end of errors check

        $_SESSION['checkout']['details'] = [
            'name'  => $name,
            'email' => $email,
            'billing_address' => [
                'name'     => $name,
                'line1'    => $line1,
                'line2'    => trim($v['line2'] ?? ''),
                'city'     => $city,
                'postcode' => $postcode,
                'country'  => $this->country,
            ],
        ];

        $this->redirect($this->url('checkout/shipping'));
    } // end of actionCheckoutDetails

    private function actionCheckoutShipping(): void {
        $shippingConfig = require CONFIG_DIR . '/shipping.php';
        $methods        = $shippingConfig[$this->country]['methods'] ?? [];
        $selectedId     = trim($_POST['shipping_method'] ?? '');

        // Find selected method
        $method = null;
        foreach ($methods as $m) {
            if ($m['id'] === $selectedId) {
                $method = $m;
                break;
            }; // end of match
        }; // end of foreach

        if ($method === null) {
            $this->setFlash('errors', ['shipping_method' => I18n::t('Please select a shipping method')]);
            $this->redirect($this->url('checkout/shipping'));
        }; // end of method check

        $_SESSION['checkout']['shipping'] = $method;

        $this->redirect($this->url('checkout/summary'));
    } // end of actionCheckoutShipping

    private function actionCheckoutConfirm(): void {
        if (Cart::isEmpty()) {
            $this->redirect($this->url('cart'));
        }; // end of empty check

        $details  = $_SESSION['checkout']['details']  ?? null;
        $shipping = $_SESSION['checkout']['shipping'] ?? null;

        if ($details === null || $shipping === null) {
            $this->redirect($this->url('checkout'));
        }; // end of session check

        try {
            $order = Order::create(
                $details,
                $shipping,
                $this->country,
                $this->currency,
                $this->language,
            );
            // Clear checkout session data
            unset($_SESSION['checkout']);
            // Send confirmation email (non-fatal if it fails)
            try {
                Mail::sendOrderConfirmation($order);
            } catch (\Throwable) {
                // Log in debug mode, ignore in production
                if (DEBUG) { error_log('Failed to send confirmation email for ' . $order['order_number']); }
            }; // end of mail try
            $this->redirect($this->url('order/' . $order['order_number']));
        } catch (RuntimeException $e) {
            $this->setFlash('error', $e->getMessage());
            $this->redirect($this->url('checkout/summary'));
        }; // end of try
    } // end of actionCheckoutConfirm

    private function actionOrderLookup(): void {
        $email       = strtolower(trim($_POST['email'] ?? ''));
        $orderNumber = strtoupper(trim($_POST['order_number'] ?? ''));
        $errors      = [];

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = I18n::t('A valid email address is required');
        }; // end of email check
        if ($orderNumber === '') {
            $errors['order_number'] = I18n::t('Order number is required');
        }; // end of order number check

        if (!empty($errors)) {
            $this->setFlash('errors', $errors);
            $this->redirect($this->url('order-lookup'));
        }; // end of errors

        $order = Order::getByEmailAndNumber($email, $orderNumber);

        $this->render('order.lookup', [
            'pageTitle' => I18n::t('Order Lookup') . ' — ' . SHOP_NAME,
            'result'    => $order,
            'errors'    => [],
            'values'    => ['email' => $email, 'order_number' => $orderNumber],
        ]);
    } // end of actionOrderLookup

    // ── Rendering ─────────────────────────────────────────────────────────────

    /**
     * Render a page template within the main layout.
     * All template variables are available directly in the template scope.
     */
    private function render(string $template, array $data = []): never {
        // Core variables always available in templates
        $country      = $this->country;
        $language     = $this->language;
        $currency     = $this->currency;
        $router       = $this;
        $cartCount    = Cart::count();
        $flash        = $this->consumeAllFlash();
        $pageTemplate = $template;
        $mismatch     = I18n::detectMismatch($this->country, $this->language);
        $suggested    = $mismatch ? I18n::detectFromRequest() : null;

        extract($data);

        include TEMPLATES_DIR . '/layout.main.php';
        exit;
    } // end of render

    // ── URL generation ────────────────────────────────────────────────────────

    /** Generate a URL with the current country/language prefix. */
    public function url(string $path = '', ?string $country = null, ?string $lang = null): string {
        $c = $country ?? $this->country;
        $l = $lang    ?? $this->language;
        if ($path === '') {
            return "/{$c}/{$l}/";
        }; // end of home
        return "/{$c}/{$l}/" . ltrim($path, '/');
    } // end of url

    // ── Utilities ─────────────────────────────────────────────────────────────

    public function redirect(string $url, int $status = 302): never {
        http_response_code($status);
        header('Location: ' . $url);
        exit;
    } // end of redirect

    private function actionOrderConfirm(string $orderNumber): void {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $errors = [];

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = I18n::t('A valid email address is required');
        }; // end of email check

        if (!empty($errors)) {
            $_SESSION['confirm_order_number'] = $orderNumber;
            $this->setFlash('errors', $errors);
            $this->redirect($this->url('order/' . $orderNumber));
        }; // end of errors

        $order = Order::getByEmailAndNumber($email, $orderNumber);
        if ($order === null) {
            $this->setFlash('errors', ['email' => I18n::t('Order not found')]);
            $this->redirect($this->url('order/' . $orderNumber));
        }; // end of null check

        unset($_SESSION['confirm_order_number']);
        $this->render('checkout.confirmation', [
            'pageTitle' => I18n::t('Order Confirmed') . ' — ' . SHOP_NAME,
            'order'     => $order,
        ]);
    } // end of actionOrderConfirm

    private function http(int $code, string $message): never {
        http_response_code($code);
        $safe = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        // Render through the main layout for consistent navigation
        $country      = $this->country;
        $language     = $this->language;
        $currency     = $this->currency;
        $router       = $this;
        $cartCount    = Cart::count();
        $flash        = [];
        $pageTemplate = 'error';
        $pageTitle    = "{$code} — " . SHOP_NAME;
        $mismatch     = false;
        $suggested    = null;

        echo "<!DOCTYPE html><html lang=\"en\"><head><meta charset=\"UTF-8\"><meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\"><title>{$pageTitle}</title><link rel=\"stylesheet\" href=\"/assets/css/layout.main.css\"><link rel=\"stylesheet\" href=\"/assets/css/component.header.css\"><link rel=\"stylesheet\" href=\"/assets/css/component.footer.css\"><link rel=\"stylesheet\" href=\"/assets/css/component.nav.css\"><link rel=\"stylesheet\" href=\"/assets/css/component.breadcrumb.css\"></head><body class=\"page-error\"><!-- header/nav/footer omitted for error pages --><main style=\"display:flex;align-items:center;justify-content:center;min-height:60vh\"><div style=\"text-align:center;max-width:400px;padding:2rem\"><h1 style=\"font-size:4rem;margin-bottom:1rem\">{$code}</h1><p style=\"font-size:1.25rem;margin-bottom:2rem\">{$safe}</p><a href=\"/" class=\"btn btn--primary\">&larr; Home</a></div></main></body></html>";
        exit;
    } // end of http

    // ── Flash messages ────────────────────────────────────────────────────────

    private function setFlash(string $key, mixed $value): void {
        $_SESSION['_flash'][$key] = $value;
    } // end of setFlash

    private function consumeFlash(string $key): mixed {
        $value = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);
        return $value;
    } // end of consumeFlash

    private function consumeAllFlash(): array {
        $flash = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $flash;
    } // end of consumeAllFlash

    // ── URL parsing ───────────────────────────────────────────────────────────

    private function parseUri(string $uri): void {
        $uri   = '/' . trim($uri, '/');
        $parts = array_values(array_filter(explode('/', $uri)));

        // ── Special routes without locale prefix ──────────────────────────────

        // Locale banner dismiss (POST only)
        if (($parts[0] ?? '') === 'locale' && ($parts[1] ?? '') === 'dismiss') {
            $this->handleLocaleDismiss();
            // handleLocaleDismiss exits
        }; // end of locale dismiss

        // Admin panel
        if (($parts[0] ?? '') === 'admin') {
            $this->handleAdmin($parts);
            // handleAdmin exits
        }; // end of admin

        // ── Root URL: detect and redirect ─────────────────────────────────────
        if (empty($parts)) {
            // Detect best locale and redirect
            $detected = I18n::detectFromRequest();
            $c = in_array($detected['country'], SUPPORTED_COUNTRIES, true) ? $detected['country'] : DEFAULT_COUNTRY;
            $l = in_array($detected['language'], SUPPORTED_LANGUAGES, true) ? $detected['language'] : DEFAULT_LANGUAGE;
            http_response_code(302);
            header("Location: /{$c}/{$l}/");
            exit;
        }; // end of root

        // ── Standard locale-prefixed routes ───────────────────────────────────
        $country  = strtolower($parts[0] ?? DEFAULT_COUNTRY);
        $language = strtolower($parts[1] ?? DEFAULT_LANGUAGE);

        // Validate country
        if (!in_array($country, SUPPORTED_COUNTRIES, true)) {
            http_response_code(302);
            header('Location: /' . DEFAULT_COUNTRY . '/' . DEFAULT_LANGUAGE . '/');
            exit;
        }; // end of country check

        // Validate language
        if (!in_array($language, SUPPORTED_LANGUAGES, true)) {
            http_response_code(302);
            header('Location: /' . $country . '/' . DEFAULT_LANGUAGE . '/');
            exit;
        }; // end of language check

        $this->country  = $country;
        $this->language = $language;
        $this->currency = CURRENCY_MAP[$country];
        $this->path     = implode('/', array_slice($parts, 2));
    } // end of parseUri

    // ── Locale banner dismiss ─────────────────────────────────────────────────

    private function handleLocaleDismiss(): never {
        if ($this->method === 'POST') {
            setcookie('locale_dismissed', '1', [
                'expires'  => time() + 86400 * 30,
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                'secure'   => isset($_SERVER['HTTPS']),
            ]);
        }; // end of post check
        $referer = $_SERVER['HTTP_REFERER'] ?? ('/' . DEFAULT_COUNTRY . '/' . DEFAULT_LANGUAGE . '/');
        http_response_code(302);
        header('Location: ' . $referer);
        exit;
    } // end of handleLocaleDismiss

    // ── Admin panel ───────────────────────────────────────────────────────────

    private function handleAdmin(array $parts): never {
        // Always initialise DB for admin
        DB::init();
        require_once ADMIN_DIR . '/index.php';
        exit;
    } // end of handleAdmin

}; // end of Router
