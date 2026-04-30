<?php
declare(strict_types=1);

/**
 * Admin panel — password-protected at /admin/.
 *
 * Called from Router::handleAdmin(). Config, DB, and session are already
 * initialised by the time this file is included.
 *
 * Routes handled here:
 *   GET  /admin/             → dashboard (or login if not authenticated)
 *   GET  /admin/login        → login form
 *   POST /admin/login        → authenticate (CSRF + rate-limited)
 *   GET  /admin/logout       → destroy session, redirect to login
 *   GET  /admin/orders       → order list
 *   GET  /admin/orders/{id}  → order detail
 *   POST /admin/orders/{id}  → update status / add note (CSRF-protected)
 *   GET  /admin/products     → product list
 */

$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

// ─── Parse admin sub-path ─────────────────────────────────────────────────────
$uri      = parse_url($_SERVER['REQUEST_URI'] ?? '/admin/', PHP_URL_PATH) ?? '/admin/';
$uri      = trim($uri, '/');
$parts    = array_values(array_filter(explode('/', $uri)));
// $parts[0] = 'admin', $parts[1] = sub-page, $parts[2] = id (optional)
$sub      = $parts[1] ?? '';
$id       = isset($parts[2]) ? (int) $parts[2] : null;
$method   = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

// ─── Rate-limiting constants ──────────────────────────────────────────────────
const ADMIN_MAX_ATTEMPTS = 5;
const ADMIN_LOCKOUT_SECS = 900; // 15 minutes

// ─── Authentication ───────────────────────────────────────────────────────────

$isLoggedIn = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;

// Login form
if ($sub === 'login' && $method === 'GET') {
    adminRenderLogin([]);
    exit;
}

// Login submit — CSRF-protected and rate-limited
if ($sub === 'login' && $method === 'POST') {
    // CSRF check
    try {
        Csrf::verify($_POST['csrf_token'] ?? '');
    } catch (RuntimeException $csrfErr) {
        adminRenderLogin(['error' => 'Invalid request — please try again.']);
        exit;
    }; // end of csrf check

    // Rate-limiting check
    $lockoutKey    = 'admin_login_attempts';
    $lockoutUntil = $_SESSION[$lockoutKey . '_until'] ?? 0;
    if (time() < (int) $lockoutUntil) {
        $remaining = (int) $lockoutUntil - time();
        adminRenderLogin(['error' => "Too many failed attempts. Try again in {$remaining} seconds."]);
        exit;
    }; // end of lockout check

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $user = DB::one('SELECT * FROM admin_users WHERE username = ?', [$username]);
    if ($user !== null && password_verify($password, $user['password_hash'])) {
        // Success — reset counter
        unset($_SESSION[$lockoutKey], $_SESSION[$lockoutKey . '_until']);
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user']      = $username;
        header('Location: /admin/');
        exit;
    }; // end of auth check

    // Failed attempt — increment counter
    $attempts = ((int) ($_SESSION[$lockoutKey] ?? 0)) + 1;
    $_SESSION[$lockoutKey] = $attempts;
    if ($attempts >= ADMIN_MAX_ATTEMPTS) {
        $_SESSION[$lockoutKey . '_until'] = time() + ADMIN_LOCKOUT_SECS;
    }; // end of lockout set

    adminRenderLogin(['error' => 'Invalid username or password']);
    exit;
}

// Logout
if ($sub === 'logout') {
    unset($_SESSION['admin_logged_in'], $_SESSION['admin_user']);
    header('Location: /admin/login');
    exit;
}

// Guard: all other routes require auth
if (!$isLoggedIn) {
    header('Location: /admin/login');
    exit;
}

// ─── Admin routing ────────────────────────────────────────────────────────────

if ($sub === '' || $sub === 'dashboard') {
    adminDashboard();
} elseif ($sub === 'orders' && $id !== null && $method === 'POST') {
    adminOrderUpdate($id);
} elseif ($sub === 'orders' && $id !== null) {
    adminOrderDetail($id);
} elseif ($sub === 'orders') {
    adminOrderList();
} elseif ($sub === 'products') {
    adminProductList();
} else {
    http_response_code(404);
    adminLayout('Not Found', '<p>Page not found.</p>');
}

// ─── Page functions ───────────────────────────────────────────────────────────

function adminDashboard(): void {
    $recentOrders  = DB::all('SELECT * FROM orders ORDER BY created_at DESC LIMIT 10');
    $totalRevenue  = (float) (DB::scalar("SELECT SUM(total_gross) FROM orders WHERE status != 'cancelled'") ?? 0);
    $pendingCount  = (int)   (DB::scalar("SELECT COUNT(*) FROM orders WHERE status = 'pending_payment'") ?? 0);
    $totalOrders   = (int)   (DB::scalar('SELECT COUNT(*) FROM orders') ?? 0);

    ob_start();
    include __DIR__ . '/templates/dashboard.php';
    adminLayout('Dashboard', ob_get_clean());
} // end of adminDashboard

function adminOrderList(): void {
    $status = trim($_GET['status'] ?? '');
    $orders = Order::getAll($status, 100, 0);

    ob_start();
    include __DIR__ . '/templates/orders.php';
    adminLayout('Orders', ob_get_clean());
} // end of adminOrderList

function adminOrderDetail(int $id): void {
    $order = DB::one('SELECT * FROM orders WHERE id = ?', [$id]);
    if ($order === null) {
        http_response_code(404);
        adminLayout('Not Found', '<p>Order not found.</p>');
        return;
    }; // end of null check
    $order['items']            = DB::all('SELECT * FROM order_items WHERE order_id = ?', [$id]);
    $order['billing_address']  = DB::one("SELECT * FROM addresses WHERE order_id = ? AND type = 'billing'", [$id]);
    $order['shipping_address'] = DB::one("SELECT * FROM addresses WHERE order_id = ? AND type = 'shipping'", [$id]);

    $flash = $_SESSION['admin_flash'] ?? [];
    unset($_SESSION['admin_flash']);

    ob_start();
    include __DIR__ . '/templates/order-detail.php';
    adminLayout('Order ' . $order['order_number'], ob_get_clean());
} // end of adminOrderDetail

function adminOrderUpdate(int $id): void {
    // CSRF check for all admin POST actions
    try {
        Csrf::verify($_POST['csrf_token'] ?? '');
    } catch (RuntimeException $csrfErr) {
        $_SESSION['admin_flash']['error'] = 'Invalid request — possible CSRF attack.';
        header("Location: /admin/orders/{$id}");
        exit;
    }; // end of csrf check

    $action = trim($_POST['action'] ?? '');

    if ($action === 'update_status') {
        $status = trim($_POST['status'] ?? '');
        try {
            Order::updateStatus($id, $status);
            $_SESSION['admin_flash']['success'] = 'Status updated';
        } catch (InvalidArgumentException $e) {
            $_SESSION['admin_flash']['error'] = $e->getMessage();
        }; // end of try
    } elseif ($action === 'add_note') {
        $note = trim($_POST['note'] ?? '');
        Order::addNote($id, $note);
        $_SESSION['admin_flash']['success'] = 'Note saved';
    } elseif ($action === 'send_shipping_email') {
        $order = Order::getByNumber(
            (string) DB::scalar('SELECT order_number FROM orders WHERE id = ?', [$id])
        );
        if ($order !== null) {
            try {
                Mail::sendShippingNotification($order, trim($_POST['tracking'] ?? ''));
                Order::updateStatus($id, 'shipped');
                $_SESSION['admin_flash']['success'] = 'Shipping email sent';
            } catch (\Throwable $ex) {
                $_SESSION['admin_flash']['error'] = 'Email failed: ' . $ex->getMessage();
            }; // end of try
        }; // end of null check
    }; // end of action switch

    header("Location: /admin/orders/{$id}");
    exit;
} // end of adminOrderUpdate

function adminProductList(): void {
    $products = Product::loadAll(DEFAULT_LANGUAGE);
    ob_start();
    include __DIR__ . '/templates/products.php';
    adminLayout('Products', ob_get_clean());
} // end of adminProductList

// ─── Layout helpers ───────────────────────────────────────────────────────────

function adminLayout(string $title, string $content): void {
    $e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $adminUser = $_SESSION['admin_user'] ?? 'Admin';
    echo <<<HTML
    <!DOCTYPE html>
    <html lang="en">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <title>{$e($title)} — {$e(SHOP_NAME)} Admin</title>
      <link rel="stylesheet" href="/assets/css/layout.main.css">
      <link rel="stylesheet" href="/assets/css/admin.css">
    </head>
    <body class="admin-body">
      <nav class="admin-nav">
        <div class="admin-nav__brand">
          <a href="/admin/">{$e(SHOP_NAME)} Admin</a>
        </div>
        <ul class="admin-nav__links" role="list">
          <li><a href="/admin/">Dashboard</a></li>
          <li><a href="/admin/orders">Orders</a></li>
          <li><a href="/admin/products">Products</a></li>
          <li><a href="/admin/logout">Logout ({$e($adminUser)})</a></li>
        </ul>
      </nav>
      <main class="admin-main">
        <div class="admin-container">
          {$content}
        </div>
      </main>
    </body>
    </html>
    HTML;
} // end of adminLayout

function adminRenderLogin(array $errors): void {
    $e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $csrfField = Csrf::field();
    $err = isset($errors['error']) ? '<p class="field-error" role="alert">' . $e($errors['error']) . '</p>' : '';
    echo <<<HTML
    <!DOCTYPE html>
    <html lang="en">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <title>Login — {$e(SHOP_NAME)} Admin</title>
      <link rel="stylesheet" href="/assets/css/layout.main.css">
      <link rel="stylesheet" href="/assets/css/admin.css">
    </head>
    <body class="admin-body admin-body--login">
      <div class="admin-login">
        <h1 class="admin-login__title">{$e(SHOP_NAME)} Admin</h1>
        <form method="POST" action="/admin/login" class="admin-login__form">
          {$csrfField}
          {$err}
          <div class="field">
            <label class="field__label" for="admin-username">Username</label>
            <input type="text" id="admin-username" name="username" class="input" required autocomplete="username">
          </div>
          <div class="field">
            <label class="field__label" for="admin-password">Password</label>
            <input type="password" id="admin-password" name="password" class="input" required autocomplete="current-password">
          </div>
          <button type="submit" class="btn btn--primary btn--full">Login</button>
        </form>
      </div>
    </body>
    </html>
    HTML;
} // end of adminRenderLogin
