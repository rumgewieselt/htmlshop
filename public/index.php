<?php
declare(strict_types=1);

// ─── Bootstrap ────────────────────────────────────────────────────────────────

// Config defines all constants and loads .env
require_once dirname(__DIR__) . '/config.php';

// Error handling — loud in development, silent in production
if (DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(0);
}; // end of error handling

// Autoload all src/ classes (alphabetical order ensures no dependency issues
// because all classes are loaded before any of them run)
$srcFiles = glob(SRC_DIR . '/*.php') ?: [];
sort($srcFiles);
foreach ($srcFiles as $file) {
    require_once $file;
}; // end of autoload

// ─── Session ──────────────────────────────────────────────────────────────────

// Use filesystem sessions in our own storage directory
if (!is_dir(STORAGE_DIR . '/sessions')) {
    mkdir(STORAGE_DIR . '/sessions', 0755, true);
}; // end of sessions dir

session_save_path(STORAGE_DIR . '/sessions');
session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure'   => isset($_SERVER['HTTPS']),
    'cookie_lifetime' => 604800, // 7 days — cart persists across browser sessions
    'use_strict_mode' => true,
    'gc_maxlifetime'  => 86400, // 24 hours
]);

// ─── Dispatch ─────────────────────────────────────────────────────────────────

$router = new Router();
$router->dispatch();
