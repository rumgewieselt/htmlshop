# Changelog

All notable changes to HTMLSHOP will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.1.0] - 2026-04-30

### Added
- Initial release — complete HTML-first, zero-JS e-commerce store
- PHP 8.5+ with SQLite, no framework, no Composer
- Locale-prefixed routing (`/{country}/{language}/{path}`)
- Multi-language support (English, German, French) with PHP array translation files
- Multi-country support (DE, AT, FR, CH, GB, US) with per-country VAT and currency
- Session-based shopping cart (add, update, remove — all via form POST)
- Multi-step checkout (review → details → shipping → summary → confirm)
- Order placement with atomic SQLite transactions
- Transactional email via PHP mail() or built-in SMTP client
- Admin panel with dashboard, order management, and product overview
- TOML + Markdown product files (no database for content)
- Vanilla CSS with custom properties and custom HTML elements
- Apple-style locale suggestion banner (Accept-Language detection)
- CSRF protection on all public POST endpoints
- Three sample products (Merino T-Shirt, HTML Manifesto Poster, Manifesto PDF)

[0.1.0]: https://github.com/rumgewieselt/htmlshop/releases/tag/v0.1.0
