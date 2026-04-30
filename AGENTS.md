# HTMLSHOP — Product Requirements Document

> HTML-first · Zero JavaScript · PHP 8.5 · SQLite  
> A manifesto project disguised as a webshop.

**Version:** 1.0 · 2026

---

## Table of Contents

1. [Overview & Philosophy](#1-overview--philosophy)
2. [Technical Architecture](#2-technical-architecture)
3. [Feature Specifications](#3-feature-specifications)
4. [Internationalisation](#4-internationalisation)
5. [CSS Architecture](#5-css-architecture)
6. [Database Schema](#6-database-schema-sqlite)
7. [Open Source Deliverable](#7-open-source-deliverable)
8. [Scope: v1 vs Out of Scope](#8-scope-v1-vs-out-of-scope)
9. [Claude Code Instructions](#9-claude-code-instructions)

---

## 1. Overview & Philosophy

HTMLSHOP is a working proof-of-concept that modern HTML + CSS + PHP, used with discipline, can power a complete e-commerce store — without JavaScript, without a framework, and without a SaaS platform.

The web overcomplicated itself. HTMLSHOP is the counterargument: a real, production-grade store that ships zero client-side JavaScript, achieves excellent Lighthouse scores, is fully accessible, and can be maintained by a single developer who understands every line of code.

It is designed to be dogfooded, then open-sourced as a boilerplate — with annotated code as the primary documentation and a philosophy website explaining the "why".

### 1.1 Hard Constraints

These are non-negotiable. Any feature that cannot be implemented within these constraints is out of scope for v1.

| Constraint | Rule |
|---|---|
| JavaScript | Zero client-side JS. Hard limit. No exceptions. |
| Framework | No PHP framework. Pure includes only. |
| CSS | Vanilla CSS with custom properties. No utility frameworks. |
| Dependencies | Minimize. Every dependency must justify its existence. |
| Hosting | Single VPS. PHP 8.5 + SQLite. No managed services required. |
| Accessibility | Semantic HTML5 first. ARIA only when HTML alone is insufficient. |

### 1.2 Design Philosophy

- HTML is the application. PHP renders it server-side. The browser just displays it.
- Forms are the interaction model. Every cart action, every filter, every state change is a form POST.
- Custom element names are CSS hooks — `<shop-cards>`, `<shop-price>`, `<shop-badge>` — W3C valid, zero JS required.
- CSS custom properties drive theming. One file to reskin the entire store.
- SQLite for transactional data (orders, users, sessions). TOML + Markdown for content (products).
- PHP array translation files for all UI strings. Multi-language is not an afterthought.

---

## 2. Technical Architecture

### 2.1 Stack

| Layer | Technology | Rationale |
|---|---|---|
| Runtime | PHP 8.5 | Widely hosted, mature, fibers + readonly classes |
| Database | SQLite 3 | Zero config, file-based, sufficient for most stores |
| Templating | Pure PHP includes | No abstraction layer, no magic, readable |
| CSS | Vanilla CSS + custom properties | Own every line, no build step |
| JavaScript | None | Hard constraint |
| i18n | PHP array files | No build step, no extension, human-editable |
| Product files | TOML + Markdown | Human-editable, no GUI required |
| Email | PHP mail() / SMTP | Transactional order emails |

### 2.2 Directory Structure

```
/
├── public/                # Web root — only this is publicly accessible
│   ├── index.php          # Front controller
│   ├── assets/            # CSS, fonts, images (no JS)
│   │   └── css/
│   │       ├── layout.main.css
│   │       ├── component.header.css
│   │       ├── component.footer.css
│   │       ├── component.nav.css
│   │       ├── component.product-card.css
│   │       ├── component.price.css
│   │       ├── component.badge.css
│   │       ├── component.cart-summary.css
│   │       ├── component.breadcrumb.css
│   │       ├── catalog.listing.css
│   │       ├── catalog.detail.css
│   │       ├── cart.view.css
│   │       ├── checkout.review.css
│   │       ├── checkout.details.css
│   │       ├── checkout.shipping.css
│   │       ├── checkout.summary.css
│   │       ├── checkout.confirmation.css
│   │       └── order.lookup.css
│   └── .htaccess          # Rewrite rules
├── src/
│   ├── Router.php         # Lightweight URL dispatcher
│   ├── DB.php             # SQLite PDO wrapper
│   ├── Cart.php           # Session-based cart logic
│   ├── Order.php          # Order creation + management
│   ├── Product.php        # TOML/Markdown product loader
│   ├── I18n.php           # Translation loader
│   └── Mail.php           # Transactional email
├── templates/             # PHP include templates (double extensions)
│   ├── layout.main.php
│   ├── layout.email.php
│   ├── components/        # Reusable partials
│   │   ├── component.header.php
│   │   ├── component.footer.php
│   │   ├── component.nav.php
│   │   ├── component.locale-banner.php
│   │   ├── component.locale-switcher.php
│   │   ├── component.cart-summary.php
│   │   ├── component.product-card.php
│   │   ├── component.price.php
│   │   ├── component.badge.php
│   │   └── component.breadcrumb.php
│   └── pages/
│       ├── catalog.listing.php
│       ├── catalog.detail.php
│       ├── cart.view.php
│       ├── checkout.review.php
│       ├── checkout.details.php
│       ├── checkout.shipping.php
│       ├── checkout.summary.php
│       ├── checkout.confirmation.php
│       └── order.lookup.php
├── products/              # Flat-file product catalog
│   └── {slug}/
│       ├── product.toml   # Metadata, pricing, variants
│       └── description.{lang}.md
├── locales/               # PHP array translation files
│   ├── deu.php            # German
│   ├── eng.php            # English (default)
│   └── fra.php            # French
├── storage/               # Runtime data (gitignored)
│   ├── shop.sqlite
│   └── sessions/
├── .env                   # Environment secrets (gitignored, never committed)
├── admin/                 # Password-protected admin panel
└── config.php             # Environment config (loads .env, defines constants)
```

### 2.3 Configuration

`config.php` is loaded early by the front controller. It reads `.env` for secrets and defines all application constants. **Never commit `.env`.**

#### .env — Secrets (gitignored)

```env
DB_PATH=/absolute/path/to/storage/shop.sqlite
SMTP_HOST=smtp.example.com
SMTP_PORT=587
SMTP_USER=
SMTP_PASS=
ADMIN_USER=admin
ADMIN_PASS=
SHOP_EMAIL=shop@example.com
SHOP_SECRET=a-random-32-char-string
```

#### config.php — Application Constants

```php
declare(strict_types=1);

define('ROOT_DIR', dirname(__DIR__));
define('PUBLIC_DIR', ROOT_DIR . '/public');
define('SRC_DIR', ROOT_DIR . '/src');
define('TEMPLATES_DIR', ROOT_DIR . '/templates');
define('PRODUCTS_DIR', ROOT_DIR . '/products');
define('LOCALES_DIR', ROOT_DIR . '/locales');
define('STORAGE_DIR', ROOT_DIR . '/storage');

define('SHOP_NAME', 'HTMLSHOP');
define('SHOP_EMAIL', $_ENV['SHOP_EMAIL'] ?? 'shop@example.com');

$env = $_ENV['APP_ENV'] ?? 'production';
define('DEBUG', $env !== 'production');

define('DB_PATH', $_ENV['DB_PATH'] ?? STORAGE_DIR . '/shop.sqlite');
define('SHOP_SECRET', $_ENV['SHOP_SECRET'] ?? throw new RuntimeException('SHOP_SECRET must be set'));

define('DEFAULT_COUNTRY', 'de');
define('DEFAULT_LANGUAGE', 'eng');
define('DEFAULT_CURRENCY', 'EUR');

define('SUPPORTED_COUNTRIES', ['de', 'at', 'fr', 'ch', 'gb', 'us']);
define('SUPPORTED_LANGUAGES', ['deu', 'eng', 'fra']);
```; // end of config

### 2.4 Routing

All routes follow the pattern:

```
/{ISO 3166-1 alpha-2 country}/{ISO 639-2 language}/{...path}
```

Examples:

| URL | Country | Language | Currency | Tax |
|---|---|---|---|---|
| `/de/deu/` | Germany | German | EUR | 19% DE VAT |
| `/de/eng/` | Germany | English | EUR | 19% DE VAT |
| `/us/eng/` | United States | English | USD | US rules |
| `/fr/fra/` | France | French | EUR | 20% FR VAT |

**Country segment controls:** currency, VAT rate, shipping zone, tax display rules.  
**Language segment controls:** all UI strings via PHP array files, product descriptions.

#### Root URL Behaviour

The root URL `/` does NOT redirect. PHP reads the `Accept-Language` header and performs a lightweight IP-to-country lookup server-side. If the detected locale differs from the current URL, a dismissable information banner is rendered above the `<header>` element — styled like Apple's country switcher. Dismissal is a form POST that sets a cookie. No JavaScript involved.

### 2.5 Product File Format

Each product lives in its own directory under `/products/{slug}/`.

#### product.toml — Metadata

```toml
[product]
slug   = "merino-tshirt"
sku    = "MTS-001"
type   = "physical"   # physical | digital | service
status = "active"     # active | draft | archived

[pricing]
base_currency = "EUR"

  [pricing.EUR]
  net = 29.90
  vat = 0.19    # 19% DE rate — applied per country at checkout

  [pricing.USD]
  net = 34.00
  vat = 0.00    # US tax handled at checkout

[variants]
  [[variants.size]]
  label   = "Size"
  options = ["XS", "S", "M", "L", "XL", "XXL"]

  [[variants.color]]
  label   = "Color"
  options = ["Natural", "Slate", "Rust"]

[stock]
"S-Natural" = 12
"M-Natural" = 8
"L-Slate"   = 3

[i18n]
  [i18n.deu]
  name = "Merino T-Shirt"

  [i18n.eng]
  name = "Merino T-Shirt"

  [i18n.fra]
  name = "T-shirt en laine mérinos"
```

#### description.{lang}.md — Long-form Content

Standard Markdown. Rendered server-side to HTML. Language-specific files: `description.deu.md`, `description.eng.md`, `description.fra.md`. Falls back to default language if translation is missing.

---

## 3. Feature Specifications

### 3.1 Product Catalog

| Feature | Spec | Notes |
|---|---|---|
| Product types | Simple, variants, digital downloads | Handled via `type` field in product.toml |
| Listing page | Server-rendered grid, filterable by category/tag | Filter = form GET, full page reload |
| Detail page | Full product page with variant selector | Variant selection = radio inputs, CSS `:checked` |
| Pricing display | VAT-inclusive price per country | Calculated server-side from country segment |
| Stock display | In stock / low stock / out of stock | Driven by stock map in TOML |
| Image gallery | CSS scroll snap, no JS | Native `<img>` with srcset |
| Search | Server-side full-text search | SQLite FTS5 or PHP filter over TOML cache |

### 3.2 Cart

The cart is the most JS-tempting feature. HTMLSHOP solves it purely with PHP sessions and form submissions. **The page reloads after every cart action. This is intentional. It is honest. It is fast.**

| Action | Implementation |
|---|---|
| Add to cart | `POST /cart/add` — reads product slug, variant, qty from form |
| Update quantity | `POST /cart/update` — number input inside a form |
| Remove item | `POST /cart/remove` — button inside a form |
| View cart | `GET /cart` — server-renders current session cart |
| Cart count in nav | PHP session read on every page render — no polling |
| Price totals | Calculated server-side, rendered in cart template |
| Persistence | PHP session — survives page reloads, not browser close by default |

### 3.3 Checkout

| Step | Description |
|---|---|
| 1. Cart review | Summary of items, quantities, subtotal, VAT breakdown |
| 2. Customer details | Name, email, address — standard HTML form |
| 3. Shipping selection | Radio inputs — options driven by country segment |
| 4. Order summary | Server-rendered confirmation before submission |
| 5. Order placement | POST — writes to SQLite, triggers confirmation email |
| 6. Confirmation page | Order number, summary, payment instructions |

### 3.4 Payment

v1 uses invoice / bank transfer only. This keeps the checkout 100% server-side with no external JS dependency.

- Payment instructions (IBAN, reference number) shown on confirmation page
- Same instructions sent in confirmation email
- Order status: `pending_payment` → `paid` (admin manually marks as paid in v1)
- Stripe and other payment gateways are explicitly out of scope for v1

> **Note:** Stripe Checkout (redirect-based) can be added in v2 without breaking the zero-JS constraint, as the payment page is hosted by Stripe.

### 3.5 Order Management

| Feature | Spec |
|---|---|
| Order creation | Atomic SQLite transaction — cart → order + order_items |
| Confirmation email | Sent via PHP mail() / SMTP on order placement |
| Order status | `pending_payment` · `paid` · `processing` · `shipped` · `complete` · `cancelled` |
| Order lookup | Customer looks up order by email + order number (no login required in v1) |
| Admin order list | Sortable table, filterable by status |
| Admin order detail | Full order view, status update, notes |
| Shipping notification | Manual email trigger from admin panel |

### 3.6 Admin Panel

Password-protected at `/admin/`. No public registration. Credentials in `config.php` or environment variable.

1. **Dashboard** — recent orders, low stock alerts, revenue summary
2. **Orders** — full order list, status management, email triggers
3. **Products** — list of all products (reads TOML files)
4. **Customers** — order lookup by email
5. **Settings** — store name, contact email, SMTP config

---

## 4. Internationalisation

### 4.1 URL Structure

```
/{country:ISO3166-1-alpha2}/{language:ISO639-2}/{path}
```

| Segment | Standard | Example values |
|---|---|---|
| country | ISO 3166-1 alpha-2 | `de`, `us`, `fr`, `gb`, `at`, `ch` |
| language | ISO 639-2 | `deu`, `eng`, `fra`, `ita`, `spa` |

### 4.2 What Each Segment Controls

| Country segment controls | Language segment controls |
|---|---|
| Currency | All UI strings (via PHP array files) |
| VAT rate | Product names and descriptions |
| Shipping zone + options | Date and number formatting |
| Tax display rules | Email templates |
| Legal / compliance text | Error messages |

### 4.3 PHP Array Translation Files

All UI strings live in flat PHP array files under `/locales/`. One file per language. Key = English string, value = translation. No build step, no compilation, no PHP extension required.

```php
// locales/eng.php — default language (keys are English)
return [
    'Add to cart'       => 'Add to cart',
    'Remove'            => 'Remove',
    'Update'            => 'Update',
    'Cart'              => 'Cart',
    'Checkout'          => 'Checkout',
    '%d item'           => '%d item',
    '%d items'          => '%d items',
    'Out of stock'      => 'Out of stock',
    'Low stock'         => 'Low stock',
];
```

```php
// locales/deu.php — German
return [
    'Add to cart'       => 'In den Warenkorb',
    'Remove'            => 'Entfernen',
    'Update'            => 'Aktualisieren',
    'Cart'              => 'Warenkorb',
    'Checkout'          => 'Kasse',
    '%d item'           => '%d Artikel',
    '%d items'          => '%d Artikel',
    'Out of stock'      => 'Ausverkauft',
    'Low stock'         => 'Nur noch wenig verfügbar',
];
```

Usage via the `I18n` class:

```php
echo I18n::t('Add to cart');
echo I18n::t('%d item', [$count]);
```

Fallback chain: requested language → English (default) → key itself. Adding a language = adding one PHP file, zero code changes.

### 4.4 Country / Language Switcher

- Visible in every page header — form-based, no JS
- Switching country or language = GET request to new URL segment
- Cart survives language switch (same session)
- Cart currency conversion on country switch: warn user, require confirmation

---

## 5. CSS Architecture

### 5.1 Custom Element Naming Convention

Custom HTML element names (lowercase, hyphenated) serve as semantic CSS hooks. They are W3C-valid as unknown elements, display as `inline` by default (overridden in CSS), require no JS, and communicate meaning in the markup.

| Element | Usage | Attributes |
|---|---|---|
| `<shop-cards>` | Product grid container | `big`, `compact`, `list` |
| `<shop-card>` | Single product card | `featured`, `out-of-stock` |
| `<shop-price>` | Price display | `was` (strikethrough), `vat-included` |
| `<shop-badge>` | Labels (New, Sale, Low stock) | `type="sale\|new\|low-stock"` |
| `<shop-breadcrumb>` | Navigation breadcrumb | — |
| `<shop-rating>` | Star rating display | `value="4.5"` |
| `<shop-alert>` | Info / error / success messages | `type="info\|error\|success"` |
| `<shop-cart-summary>` | Mini cart in header | — |

> **Rule:** Semantic HTML5 element first. Custom element names are only used when no appropriate HTML5 element exists. Use `<nav>`, `<main>`, `<article>`, `<aside>` — not custom elements.

### 5.2 CSS Custom Properties (Theming)

```css
:root {
  /* Brand */
  --color-primary:      #1A1A2E;
  --color-accent:       #E94560;
  --color-surface:      #FFFFFF;
  --color-surface-alt:  #F8F8FB;
  --color-text:         #222222;
  --color-text-muted:   #888888;
  --color-border:       #DDDDDD;

  /* Typography */
  --font-body:   system-ui, sans-serif;
  --font-mono:   ui-monospace, monospace;
  --size-base:   1rem;
  --size-sm:     0.875rem;
  --size-lg:     1.25rem;

  /* Spacing */
  --space-xs:  0.25rem;
  --space-sm:  0.5rem;
  --space-md:  1rem;
  --space-lg:  2rem;
  --space-xl:  4rem;

  /* Layout */
  --max-width:     1200px;
  --card-radius:   0.5rem;
  --input-radius:  0.375rem;
}
```

---

## 6. Database Schema (SQLite)

Products live in flat files. SQLite holds transactional and user data only.

```sql
-- Orders
CREATE TABLE orders (
  id              INTEGER PRIMARY KEY,
  order_number    TEXT    UNIQUE NOT NULL,  -- e.g. ORD-2026-00042
  email           TEXT    NOT NULL,
  country         TEXT    NOT NULL,         -- ISO 3166-1 alpha-2
  language        TEXT    NOT NULL,         -- ISO 639-2
  currency        TEXT    NOT NULL,         -- ISO 4217
  status          TEXT    NOT NULL DEFAULT 'pending_payment',
  subtotal_net    REAL    NOT NULL,
  vat_amount      REAL    NOT NULL,
  shipping_amount REAL    NOT NULL,
  total_gross     REAL    NOT NULL,
  shipping_method TEXT,
  notes           TEXT,
  created_at      TEXT    NOT NULL,         -- ISO 8601
  updated_at      TEXT    NOT NULL
);

-- Order line items
CREATE TABLE order_items (
  id           INTEGER PRIMARY KEY,
  order_id     INTEGER NOT NULL REFERENCES orders(id),
  product_slug TEXT    NOT NULL,
  variant_key  TEXT,                        -- e.g. 'M-Natural'
  quantity     INTEGER NOT NULL,
  unit_net     REAL    NOT NULL,
  unit_vat     REAL    NOT NULL,
  unit_gross   REAL    NOT NULL
);

-- Shipping + billing addresses
CREATE TABLE addresses (
  id       INTEGER PRIMARY KEY,
  order_id INTEGER NOT NULL REFERENCES orders(id),
  type     TEXT    NOT NULL,                -- billing | shipping
  name     TEXT    NOT NULL,
  line1    TEXT    NOT NULL,
  line2    TEXT,
  city     TEXT    NOT NULL,
  postcode TEXT    NOT NULL,
  country  TEXT    NOT NULL
);

-- Session storage (cart persistence)
CREATE TABLE sessions (
  id         TEXT PRIMARY KEY,              -- session_id
  data       TEXT,                          -- JSON-serialised cart
  created_at TEXT,
  updated_at TEXT
);

-- Admin users
CREATE TABLE admin_users (
  id            INTEGER PRIMARY KEY,
  username      TEXT UNIQUE NOT NULL,
  password_hash TEXT NOT NULL,              -- password_hash() bcrypt
  created_at    TEXT
);
```

---

## 7. Open Source Deliverable

HTMLSHOP is designed from day one to be open-sourced as a reusable boilerplate. The repository itself is the documentation.

| Deliverable | Description |
|---|---|
| Demo store | A real, live store running HTMLSHOP — dogfooded by the author |
| Philosophy website | A standalone site explaining the "why" — the manifesto |
| Annotated codebase | Every non-obvious decision explained inline via comments |
| README.md | Quick start, requirements, install, first product |
| ARCHITECTURE.md | Routing, data flow, templating system, i18n, CSS conventions |
| CONTRIBUTING.md | How to add a language, add a payment adapter, extend CSS |
| PHILOSOPHY.md | The constraint rationale — why no JS, why no framework |

---

## 8. Scope: v1 vs Out of Scope

### 8.1 In Scope — v1

- Product catalog (simple products, variants, digital downloads)
- Session-based cart — zero JS
- Checkout + order placement
- Invoice / bank transfer payment
- Transactional emails (confirmation, shipping notification)
- Admin panel (orders, products view, settings)
- Multi-country + multi-language routing
- VAT-inclusive pricing per country
- PHP array i18n files
- Apple-style locale suggestion banner (server-side detection, cookie dismiss)
- TOML + Markdown product files
- Vanilla CSS with custom elements + custom properties
- SQLite database
- VPS deployment (Apache / Nginx + PHP-FPM)

### 8.2 Explicitly Out of Scope — v1

- JavaScript of any kind (client-side)
- Payment gateway integration (Stripe, PayPal, etc.)
- Customer accounts / login
- Wishlist, reviews, ratings
- Discount codes / promotions
- Inventory webhooks / ERP sync
- Multi-vendor / marketplace features
- Native mobile app
- CSS framework of any kind

---

## 9. Claude Code Instructions

> **Start here. Read this entire PRD before writing any code.**

### 9.1 Prime Directives

1. Enforce the zero-JS constraint at every decision point. If you think "this would be easier with JS" — that is the exact moment to find the HTML + CSS + PHP solution.
2. Semantic HTML5 first. Before reaching for a `<div>`, ask: is there a more meaningful element?
3. Custom element names (`<shop-cards>`, etc.) are CSS hooks only. Never attach JS behaviour to them.
4. All state lives server-side. Cart = PHP session. Order = SQLite. Never in the DOM.
5. **Zero Trust.** Never trust the client. Every input is hostile until proven otherwise. Prices, slugs, quantities — always re-derive server-side. Every form POST gets a CSRF token. All user output escaped with `htmlspecialchars()`. All SQL via prepared statements. All secrets in `.env`, never in code. Session cookies: httponly, secure, samesite=Lax.
6. **Design by contract — fail fast, fail loud.** Every function validates its inputs at the entry point. Precondition violated? Throw an exception immediately. Never silently return `null`, never swallow errors, never guess intent. Use `declare(strict_types=1)` in every PHP file. Use typed parameters, return types, and `readonly` where applicable. If something is wrong, the application must crash with a clear message — not limp on silently.

### 9.2 Recommended Build Order

1. **Router** — parse `/{country}/{language}/{path}`, validate segments against config
2. **I18n** — translation loader, locale loading, fallback chain
3. **DB** — SQLite PDO wrapper with migrations runner
4. **Product loader** — parse TOML + Markdown, return typed Product objects
5. **Templates** — `layout.main.php`, header, footer, nav with locale switcher
6. **Catalog** — listing page, detail page, variant selection via CSS `:checked`
7. **Cart** — session cart, add/update/remove via form POST
8. **Checkout** — multi-step form, server-side validation, order summary
9. **Orders** — SQLite write, confirmation email, confirmation page
10. **Admin** — password auth, order list, order detail, status update
11. **CSS** — custom properties, custom elements, responsive layout
12. **Locale banner** — Accept-Language detection, cookie dismiss

### 9.3 Key Implementation Patterns

#### Variant Selection Without JS

Use radio inputs + CSS `:checked` + sibling/subsequent selectors. Selected variant price and stock status are server-rendered. Unavailable combinations: radio `disabled`, styled accordingly.

```html
<!-- Radio inputs drive variant state via CSS only -->
<input type="radio" name="size" id="size-m" value="M" checked>
<label for="size-m">M</label>

<input type="radio" name="size" id="size-xl" value="XL">
<label for="size-xl">XL</label>
```

```css
/* Show price for checked combination */
#size-m:checked  ~ .price-m  { display: block; }
#size-xl:checked ~ .price-xl { display: block; }
```

#### Cart Actions

Every cart mutation is a separate HTML form. One form per action. No JavaScript.

```html
<form method="POST" action="/de/deu/cart/update">
  <input type="hidden" name="item_id" value="<?= $itemId ?>">
  <input type="number" name="qty" value="<?= $qty ?>" min="0" max="99">
  <button type="submit">Update</button>
</form>

<form method="POST" action="/de/deu/cart/remove">
  <input type="hidden" name="item_id" value="<?= $itemId ?>">
  <button type="submit">Remove</button>
</form>
```

#### Locale Suggestion Banner

Detect mismatch between URL country/language and `Accept-Language` header + IP lookup. Render a `<shop-alert>` above `<header>`. Dismiss = form POST → sets cookie. PHP reads cookie on subsequent requests to suppress banner.

```php
// src/I18n.php
declare(strict_types=1);

class I18n {
    public function detectMismatch(string $urlCountry, string $urlLang): bool {
        if (isset($_COOKIE['locale_dismissed'])) {
            return false;
        }; // end of early return

        $detected = $this->detectFromRequest();
        return $detected['country'] !== $urlCountry || $detected['lang'] !== $urlLang;
    }; // end of detectMismatch
}
```

```html
<!-- templates/components/component.locale-banner.php -->
<shop-alert type="info">
  Looks like you might prefer
  <a href="/<?= $suggestedCountry ?>/<?= $suggestedLang ?>/">
    <?= $suggestedLabel ?>
  </a>
  <form method="POST" action="/locale/dismiss">
    <button type="submit">Stay here</button>
  </form>
</shop-alert>
```

#### VAT Calculation

VAT rate from country config. Always server-side. Never trust submitted prices.

```php
// config/vat.php
return [
    'de' => 0.19,
    'at' => 0.20,
    'fr' => 0.20,
    'ch' => 0.081,
    'gb' => 0.20,
    'us' => 0.00,  // US: tax varies by state, handle at checkout
];
```

```php
// Price calculation
$vatRate  = $vatConfig[$country];
$netPrice = $product->getNetPrice($currency);
$vatAmt   = round($netPrice * $vatRate, 2);
$gross    = $netPrice + $vatAmt;
```

#### TOML Product Loading

```php
// src/Product.php
declare(strict_types=1);

class Product {
    public static function load(string $slug): self {
        $toml = Toml::parseFile(PRODUCTS_DIR . "/{$slug}/product.toml");
        $lang = I18n::current()->lang(); // e.g. 'deu'
        $descFile = PRODUCTS_DIR . "/{$slug}/description.{$lang}.md";
        if (!file_exists($descFile)) {
            $descFile = PRODUCTS_DIR . "/{$slug}/description.eng.md"; // fallback
        }; // end of fallback
        return new self($toml, Markdown::parse(file_get_contents($descFile)));
    }; // end of load
}
```

### 9.4 File Naming Conventions

| Type | Convention | Example |
|---|---|---|
| PHP classes | PascalCase | `ProductLoader.php` |
| PHP templates | double extension | `checkout.cart.php`, `catalog.listing.php`, `component.header.php`, `layout.main.php` |
| CSS files | double extension (mirrors templates) | `component.header.css`, `catalog.listing.css`, `layout.main.css` |
| TOML product files | `product.toml` | `products/merino-tshirt/product.toml` |
| Markdown descriptions | `description.{lang}.md` | `description.deu.md` |
| GET routes | `/{country}/{language}/{noun}` | `/de/deu/products` |
| POST endpoints | `/{country}/{language}/{noun}/{verb}` | `/de/deu/cart/add` |

### 9.5 Code Conventions

1. **End-of-function comments.** Every function, method, and closure must close with `}; // end of functionName` — so you can search the file and jump to any function instantly.
2. **One file is better than multiple files.** Prefer fewer, larger files over many small ones. Colocate related logic. A single `Cart.php` with all cart methods beats scattering them across `CartAdd.php`, `CartUpdate.php`, `CartRemove.php`. Less file hunting, less cognitive overhead.

### 9.6 Security Patterns

Implementation of the Zero Trust directive (#5):

```html
<!-- Every form includes a CSRF token -->
<form method="POST" action="/de/deu/cart/add">
  <input type="hidden" name="csrf_token" value="<?= Csrf::token() ?>">
  <input type="hidden" name="slug" value="<?= $product['slug'] ?>">
  <button type="submit">Add to cart</button>
</form>
```

```php
// src/Csrf.php
declare(strict_types=1);

class Csrf {
    public static function token(): string {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException('Session required for CSRF token');
        }; // end of session check
        return hash_hmac('sha256', session_id(), SHOP_SECRET);
    }; // end of token

    public static function verify(string $token): void {
        if (!hash_equals(self::token(), $token)) {
            throw new RuntimeException('Invalid CSRF token');
        }; // end of verification
    }; // end of verify
}; // end of Csrf
```

### 9.7 Quality Checklist

Before marking any feature complete:

- [ ] **Zero JS** — view page source, search for `<script`. Must return nothing.
- [ ] **Accessibility** — tab through entire flow keyboard-only. All interactive elements reachable and labelled.
- [ ] **Semantic HTML** — validate with W3C validator. Zero errors.
- [ ] **VAT** — verify gross price calculation matches country rate from config.
- [ ] **i18n** — switch language on every page. All strings translate. No hardcoded text.
- [ ] **Cart persistence** — add items, change language, verify cart survives.
- [ ] **Form validation** — submit every form empty. Server-side errors display correctly.
- [ ] **Mobile** — all pages usable at 375px width. No horizontal scroll.
- [ ] **No framework bleed** — grep for `require_once` patterns only. No Composer autoloader unless explicitly approved.
