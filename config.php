<?php
declare(strict_types=1);

// ─── Load .env ────────────────────────────────────────────────────────────────
// Reads key=value pairs from .env. Never commits secrets. Never overrides
// actual environment variables already set (e.g. by the server / CI).
$envFile = __DIR__ . '/.env';
if (file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }; // end of comment skip
        if (!str_contains($line, '=')) {
            continue;
        }; // end of invalid line skip
        [$key, $value] = explode('=', $line, 2);
        $key   = trim($key);
        $value = trim($value);
        if (!isset($_ENV[$key]) && !getenv($key)) {
            $_ENV[$key] = $value;
            putenv("{$key}={$value}");
        }; // end of env set
    } // end of foreach
}; // end of .env load

// ─── Directory constants ───────────────────────────────────────────────────────
define('ROOT_DIR',      __DIR__);
define('SHOP_VERSION',  trim(file_get_contents(__DIR__ . '/VERSION')) ?: '0.0.0');
define('PUBLIC_DIR',    ROOT_DIR . '/public');
define('SRC_DIR',       ROOT_DIR . '/src');
define('TEMPLATES_DIR', ROOT_DIR . '/templates');
define('PRODUCTS_DIR',  ROOT_DIR . '/products');
define('LOCALES_DIR',   ROOT_DIR . '/locales');
define('STORAGE_DIR',   ROOT_DIR . '/storage');
define('CONFIG_DIR',    ROOT_DIR . '/config');
define('ADMIN_DIR',     ROOT_DIR . '/admin');

// ─── Shop identity ─────────────────────────────────────────────────────────────
define('SHOP_NAME',  'HTMLSHOP');
define('SHOP_EMAIL', $_ENV['SHOP_EMAIL'] ?? 'shop@example.com');

// ─── Environment ──────────────────────────────────────────────────────────────
$appEnv = $_ENV['APP_ENV'] ?? 'production';
define('DEBUG', $appEnv !== 'production');

// ─── Secrets (validated) ─────────────────────────────────────────────────────────
$dbPath = (($_ENV['DB_PATH'] ?? '') !== '') ? $_ENV['DB_PATH'] : STORAGE_DIR . '/shop.sqlite';
if (!str_starts_with($dbPath, '/') || (!str_ends_with($dbPath, '.sqlite') && !str_ends_with($dbPath, '.db'))) {
    throw new RuntimeException('DB_PATH must be an absolute path ending in .sqlite or .db');
}; // end of db path validation
define('DB_PATH', $dbPath);

$shopSecret = $_ENV['SHOP_SECRET'] ?? '';
if (strlen($shopSecret) < 16) {
    if (!DEBUG) {
        throw new RuntimeException('SHOP_SECRET must be at least 16 characters in production');
    }; // end of prod check
    $shopSecret = 'dev-secret-change-in-production';
}; // end of secret validation
define('SHOP_SECRET', $shopSecret);

$smtpPort = (int) ($_ENV['SMTP_PORT'] ?? 587);
if ($smtpPort < 1 || $smtpPort > 65535) {
    throw new RuntimeException('SMTP_PORT must be between 1 and 65535');
}; // end of port validation
define('SMTP_PORT', $smtpPort);

define('ADMIN_USER',  $_ENV['ADMIN_USER']  ?? 'admin');
define('ADMIN_PASS',  $_ENV['ADMIN_PASS']  ?? 'changeme');

// ─── Locale defaults ──────────────────────────────────────────────────────────
define('DEFAULT_COUNTRY',  'de');
define('DEFAULT_LANGUAGE', 'eng');
define('DEFAULT_CURRENCY', 'EUR');

// ─── Supported locales ────────────────────────────────────────────────────────
define('SUPPORTED_COUNTRIES', ['de', 'at', 'fr', 'ch', 'gb', 'us']);
define('SUPPORTED_LANGUAGES', ['deu', 'eng', 'fra']);

// ─── Country → currency mapping ───────────────────────────────────────────────
define('CURRENCY_MAP', [
    'de' => 'EUR',
    'at' => 'EUR',
    'fr' => 'EUR',
    'ch' => 'CHF',
    'gb' => 'GBP',
    'us' => 'USD',
]);

// ─── Country display names (English) ──────────────────────────────────────────
define('COUNTRY_NAMES', [
    'de' => 'Germany',
    'at' => 'Austria',
    'fr' => 'France',
    'ch' => 'Switzerland',
    'gb' => 'United Kingdom',
    'us' => 'United States',
]);

// ─── Language display names (native) ──────────────────────────────────────────
define('LANGUAGE_NAMES', [
    'deu' => 'Deutsch',
    'eng' => 'English',
    'fra' => 'Français',
]);

// ─── Language → ISO 639-1 (for HTML lang attribute) ──────────────────────────
define('LANGUAGE_HTML', [
    'deu' => 'de',
    'eng' => 'en',
    'fra' => 'fr',
]);
