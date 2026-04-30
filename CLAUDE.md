# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## The manifesto comes first

Read `AGENTS.md` before writing code. It is the project's PRD and binds the architecture. The hard constraints below are non-negotiable — if a task seems to need any of them, the task itself is wrong, not the constraints.

- **Zero client-side JavaScript.** Every cart/checkout interaction is a form POST → server processes → 302 redirect → re-render. Never reach for JS, even "just a tiny bit". `<script>` should not appear in the source of any rendered page.
- **No PHP framework, no Composer.** `public/index.php` autoloads everything in `src/` via `glob(SRC_DIR . '/*.php')` sorted alphabetically — there is no PSR-4, no `vendor/`, no DI container. Top-level code in src files must be load-order-safe.
- **PHP 8.5 + SQLite only.** `declare(strict_types=1)` in every PHP file. Use typed properties, return types, and `readonly` where applicable.
- **Vanilla CSS.** No utility framework, no build step, no preprocessor.

## Running the app

```bash
# Local dev: PHP built-in server with public/ as docroot
php -S localhost:8000 -t public
```

The built-in server serves existing static files (CSS, images) directly and falls through to `public/index.php` for everything else. The production setup is Apache with `public/.htaccess` (which also denies all PHP files except `index.php`).

There is no test runner, no linter, no CI configured — this is intentional per the manifesto. Verification is by hand: load the page, view source, search for `<script` (must return nothing), tab-through with the keyboard.

Before touching anything: copy `.env.example` → `.env` and set `SHOP_SECRET` to a random 32-char string. The DB at `storage/shop.sqlite` is auto-created and migrated on first request (`DB::migrate()` runs idempotent `CREATE TABLE IF NOT EXISTS` on every cold boot).

## Architecture

### Request lifecycle

1. `public/index.php` loads `config.php` (which reads `.env` and defines all constants), then `glob`-autoloads every file in `src/`, then starts a filesystem session in `storage/sessions/`.
2. `Router` parses `/{country}/{language}/{path}` and dispatches. Bare `/` performs server-side `Accept-Language` detection and 302s to a localised URL — it does not redirect-loop or set cookies.
3. Every POST goes through `Csrf::verify($_POST['csrf_token'])` before any handler runs. Every form template must include `<input type="hidden" name="csrf_token" value="<?= Csrf::token() ?>">`.
4. POST handlers follow strict Post/Redirect/Get: mutate state, set a flash via `$_SESSION['_flash']`, redirect. Flash is consumed once on the next render.

### Locale-prefixed URLs are the routing primitive

URLs are always `/{country:ISO-3166-1-alpha-2}/{language:ISO-639-2}/{path}`. The country segment drives currency, VAT rate, shipping zone (`config/vat.php`, `config/shipping.php`, `CURRENCY_MAP` in `config.php`). The language segment drives UI strings (`locales/{lang}.php`) and product field selection. Adding a new country or language means editing `SUPPORTED_COUNTRIES`/`SUPPORTED_LANGUAGES` in `config.php` and the related maps — no code changes needed in handlers.

`Router::url($path)` always emits locale-prefixed URLs. Use it; do not hand-build URLs.

### Two storage substrates

- **SQLite (`storage/shop.sqlite`)** holds transactional data only: `orders`, `order_items`, `addresses`, `admin_users`. Schema is defined in `DB::migrate()` and runs idempotently on every cold boot. Always go through `DB::run/all/one/scalar` (prepared statements only — there is no raw query method by design).
- **Flat files (`products/{slug}/`)** hold product catalog: `product.toml` (metadata, pricing per currency, variants, stock map, i18n names) + `description.{lang}.md` (Markdown body, falls back to `description.eng.md`). Loaded via `Product::load($slug, $language)` / `Product::loadAll()`.

`src/Toml.php` and `src/Markdown.php` are hand-rolled minimal parsers covering only the subset used in product files. Do not extend them speculatively — extend only when an existing product file needs a new feature. See their docblocks for what is in/out of scope.

### Cart never stores prices

`$_SESSION['cart']['items'][$id]` only stores `slug`, `variant_key`, `quantity`. Prices are re-derived from `Product` on every render via `Cart::lines()` / `Cart::totals()`. This is the zero-trust rule: never trust a submitted price, always recompute server-side using the live product file + the country's VAT rate.

### Order placement is one transaction

`Order::create()` runs `INSERT orders → INSERT order_items[] → INSERT addresses[]` inside `DB::beginTransaction()`. On any throw, the transaction is rolled back and `Cart::clear()` is not called — the cart is preserved so the user can retry.

### Admin panel is mounted inside the Router

`/admin/*` is routed by `Router::handleAdmin()`, which `require`s `admin/index.php`. The admin file does its own sub-routing and auth via `$_SESSION['admin_logged_in']`. The first admin user is seeded from `ADMIN_USER`/`ADMIN_PASS` in `.env` on cold boot when the `admin_users` table is empty.

### CSS is loaded per page, not bundled

`templates/layout.main.php` builds an `$allCss` array from a base set + a `match($pageTemplate)` mapping. **Adding a new page requires adding its CSS files to that match.** CSS filenames mirror template filenames (double-extension): `catalog.listing.php` ↔ `catalog.listing.css`, `component.header.php` ↔ `component.header.css`.

### Custom HTML elements as CSS hooks (not Web Components)

Tags like `<shop-card>`, `<shop-price>`, `<shop-badge>`, `<shop-alert>` are W3C-valid unknown elements styled by `display: block` in CSS. They are never registered as Web Components, never get JS behaviour. Reach for a semantic HTML5 element (`<nav>`, `<main>`, `<article>`) before introducing a `<shop-*>`.

## Code conventions (project-specific)

These two are mechanical and easy to forget:

1. **End-of-block comment.** Every function, method, closure, and significant control block closes with `}; // end of <name>` (note the semicolon before the comment on closing braces of blocks-as-statements). Used for grep-jump navigation. Existing files are consistent — match the pattern.
2. **Prefer one larger file over many small ones.** All cart logic lives in `Cart.php`, all order logic in `Order.php`. Do not split into `CartAdd.php`/`CartUpdate.php`/etc.

Other conventions:

- File naming: PHP classes `PascalCase.php`; templates and CSS use double extensions (`component.header.php`, `catalog.listing.css`); product files `product.toml` + `description.{lang}.md`.
- POST endpoints are `/{country}/{language}/{noun}/{verb}` (e.g. `/de/deu/cart/add`).
- All user output through `htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`. Templates declare `$e` and `$t` shortcut closures at the top.
- Fail fast: throw `RuntimeException`/`InvalidArgumentException` on bad state; do not return `null` to signal an error. Production swallows display but lets exceptions bubble through Apache.
