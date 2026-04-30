<p align="center">
  <strong>HTMLSHOP</strong><br>
  HTML-first · Zero JavaScript · PHP 8.5+ · SQLite
</p>

<p align="center">
  A working proof-of-concept that modern HTML + CSS + PHP, used with discipline,<br>
  can power a complete e-commerce store — without JavaScript, without a framework,<br>
  and without a SaaS platform.
</p>

---

## The Idea

The web overcomplicated itself. HTMLSHOP is the counterargument: a real, production-grade store that ships **zero client-side JavaScript**, achieves excellent Lighthouse scores, is fully accessible, and can be maintained by a single developer who understands every line of code.

- **HTML is the application.** PHP renders it server-side. The browser just displays it.
- **Forms are the interaction model.** Every cart action, every filter, every state change is a form POST. The page reloads. This is intentional.
- **CSS custom properties drive theming.** One file to reskin the entire store.
- **SQLite for transactional data.** TOML + Markdown for content. No build step, no npm, no Composer.
- **PHP array files for i18n.** Adding a language = adding one file, zero code changes.

## Features

- **Product catalog** — simple products, variants, digital downloads
- **Session-based cart** — zero JS, all form POST
- **Multi-step checkout** — review → details → shipping → summary → confirm
- **Invoice / bank transfer payment** — 100% server-side, no external JS dependency
- **Multi-country + multi-language routing** — `/{country}/{language}/{path}`
- **VAT-inclusive pricing per country** — calculated server-side
- **Admin panel** — dashboard, order management, product overview
- **Transactional emails** — order confirmation, shipping notification
- **Apple-style locale banner** — Accept-Language detection, cookie dismiss
- **Accessible & semantic** — W3C valid HTML5, keyboard-navigable, ARIA where needed

## Requirements

| Requirement | Version |
|---|---|
| PHP | 8.5+ |
| SQLite | 3.x (bundled with PHP) |
| Web server | Apache (with `mod_rewrite`) or Nginx |
| Extensions | `pdo_sqlite`, `session` (typically bundled) |

**No Composer. No npm. No build tools.**

## Local Setup

### 1. Clone and configure

```bash
git clone https://github.com/rumgewieselt/htmlshop.git
cd htmlshop
cp .env.example .env
```

Edit `.env` — at minimum set a secure `SHOP_SECRET`:

```env
SHOP_SECRET=your-random-32-char-string-here
SHOP_EMAIL=shop@example.com
```

### 2. Set permissions

```bash
chmod 755 storage/
chmod 755 storage/sessions/
```

### 3. Serve with PHP's built-in server

For local development, the quickest way:

```bash
php -S localhost:8000 -t public
```

> **Note:** The built-in server does not support `.htaccess` URL rewriting.
> You'll need to access URLs like `http://localhost:8000/index.php/de/deu/`.
> For clean URLs, use Apache or Nginx (see below).

### 4. Serve with Apache

Ensure `mod_rewrite` is enabled, then point your `DocumentRoot` to `public/`:

```apache
<VirtualHost *:80>
    ServerName htmlshop.local
    DocumentRoot /path/to/htmlshop/public

    <Directory /path/to/htmlshop/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Add to `/etc/hosts`:

```
127.0.0.1 htmlshop.local
```

### 5. Serve with Nginx

```nginx
server {
    listen 80;
    server_name htmlshop.local;
    root /path/to/htmlshop/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    # Deny access to hidden files
    location ~ /\. {
        deny all;
    }
}
```

### 6. Add your first product

Create a directory under `products/` with a TOML file and Markdown description:

```bash
mkdir -p products/my-product
```

`products/my-product/product.toml`:

```toml
[product]
slug       = "my-product"
sku        = "PRD-001"
type       = "physical"
status     = "active"
categories = ["apparel"]

[pricing]
base_currency = "EUR"

  [pricing.EUR]
  net = 19.90

[i18n]
  [i18n.eng]
  name = "My Product"

  [i18n.deu]
  name = "Mein Produkt"
```

`products/my-product/description.eng.md`:

```markdown
## Description

A great product. Made with care.
```

Reload the page — your product appears in the catalog.

### 7. Access the admin panel

Navigate to `/admin/` and log in with the credentials from `.env` (default: `admin` / `changeme`).

## Project Structure

```
├── public/           # Web root (only this is publicly accessible)
│   ├── index.php     # Front controller
│   └── assets/css/   # All stylesheets
├── src/              # PHP classes (Router, DB, Cart, Order, Product, …)
├── templates/        # PHP include templates
│   ├── components/   # Reusable partials (header, nav, footer, …)
│   └── pages/        # Page templates (catalog, cart, checkout, …)
├── products/         # Flat-file product catalog (TOML + Markdown)
├── locales/          # Translation files (eng.php, deu.php, fra.php)
├── config/           # VAT rates, shipping options
├── admin/            # Password-protected admin panel
├── storage/          # Runtime data (SQLite DB, sessions) — gitignored
├── config.php        # Application constants
├── .env              # Environment secrets (gitignored)
└── VERSION           # Current version
```

## Philosophy

HTMLSHOP is designed to be dogfooded, then open-sourced as a boilerplate — with annotated code as the primary documentation and a philosophy website explaining the "why".

The constraints are non-negotiable:

| Constraint | Rule |
|---|---|
| JavaScript | Zero client-side JS. Hard limit. No exceptions. |
| Framework | No PHP framework. Pure includes only. |
| CSS | Vanilla CSS with custom properties. No utility frameworks. |
| Dependencies | Minimize. Every dependency must justify its existence. |

## License

See [LICENSE](LICENSE) for details.
