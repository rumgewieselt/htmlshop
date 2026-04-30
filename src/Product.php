<?php
declare(strict_types=1);

/**
 * Product — loads and represents a single product from its TOML + Markdown files.
 *
 * All price calculations are server-side. The Product object exposes pricing
 * methods that accept a country and currency, returning VAT-inclusive gross
 * prices derived from config/vat.php. Never trust submitted prices.
 */
class Product {

    public readonly string $slug;
    public readonly string $sku;
    public readonly string $type;    // physical | digital | service
    public readonly string $status;  // active | draft | archived
    public readonly string $name;
    public readonly string $descriptionHtml;
    public readonly bool $hasImage;

    /** @var array<array{id: string, label: string, options: string[]}> */
    public readonly array $variants;

    /** @var array<string, int> slug "Size-Color" => quantity */
    public readonly array $stock;

    /** @var array<string, array{net: float}> currency => pricing */
    public readonly array $pricing;

    /** Static cache for VAT config — loaded once per request lifecycle. */
    private static ?array $vatConfigCache = null;

    public readonly string $baseCurrency;

    /** @var string[] */
    public readonly array $categories;

    private function __construct(
        array $toml,
        string $descriptionHtml,
        string $language,
    ) {
        $p = $toml['product'] ?? throw new RuntimeException('Missing [product] section');

        $this->slug           = (string) ($p['slug']   ?? '');
        $this->sku            = (string) ($p['sku']    ?? '');
        $this->type           = (string) ($p['type']   ?? 'physical');
        $this->status         = (string) ($p['status'] ?? 'draft');
        $this->categories     = (array)  ($p['categories'] ?? []);
        $this->descriptionHtml = $descriptionHtml;
        $this->baseCurrency   = (string) ($toml['pricing']['base_currency'] ?? 'EUR');

        // Image check — done once at load time, not per-request in templates
        $thumbPath = PUBLIC_DIR . '/assets/images/products/' . $this->slug . '/thumb.jpg';
        $this->hasImage = file_exists($thumbPath);

        // Name from i18n section, falling back to English, then slug
        $i18n       = $toml['i18n'] ?? [];
        $this->name = (string) (
            $i18n[$language]['name']
            ?? $i18n['eng']['name']
            ?? $this->slug
        );

        // Pricing — normalise to ['EUR' => ['net' => 29.90], 'USD' => ['net' => 34.00]]
        $rawPricing  = $toml['pricing'] ?? [];
        $pricing     = [];
        foreach ($rawPricing as $currency => $data) {
            if ($currency === 'base_currency') { continue; }
            if (!is_array($data)) { continue; }
            $pricing[strtoupper((string) $currency)] = [
                'net' => (float) ($data['net'] ?? 0.0),
            ];
        }; // end of pricing loop
        $this->pricing = $pricing;

        // Variants — support both [[variants]] (array of tables) and
        // [variants.size] / [variants.color] style (standard tables)
        $rawVariants = $toml['variants'] ?? [];
        $variants    = [];
        if (array_is_list($rawVariants)) {
            // [[variants]] style
            foreach ($rawVariants as $v) {
                $variants[] = [
                    'id'      => (string) ($v['id']    ?? ''),
                    'label'   => (string) ($v['label'] ?? ''),
                    'options' => (array)  ($v['options'] ?? []),
                ];
            }; // end of list variants
        } else {
            // [variants.size] / [variants.color] style (array-of-tables per type)
            foreach ($rawVariants as $id => $tables) {
                // Each $tables is an array-of-tables with one entry typically
                $table = is_array($tables) ? (isset($tables[0]) ? $tables[0] : $tables) : [];
                $variants[] = [
                    'id'      => (string) $id,
                    'label'   => (string) ($table['label']   ?? ucfirst((string) $id)),
                    'options' => (array)  ($table['options'] ?? []),
                ];
            }; // end of keyed variants
        }; // end of variant style
        $this->variants = $variants;

        // Stock map
        $this->stock = array_map('intval', (array) ($toml['stock'] ?? []));
    } // end of __construct

    // ── Factory ───────────────────────────────────────────────────────────────

    public static function load(string $slug, string $language = DEFAULT_LANGUAGE): self {
        $slug = self::sanitiseSlug($slug);
        $dir  = PRODUCTS_DIR . "/{$slug}";

        if (!is_dir($dir)) {
            throw new RuntimeException("Product not found: {$slug}");
        }; // end of dir check

        $toml = Toml::parseFile("{$dir}/product.toml");

        // Description Markdown with language fallback
        $descFile = "{$dir}/description.{$language}.md";
        if (!file_exists($descFile)) {
            $descFile = "{$dir}/description.eng.md";
        }; // end of fallback
        if (!file_exists($descFile)) {
            $descFile = null;
        }; // end of missing file

        $descriptionHtml = $descFile !== null
            ? Markdown::parse((string) file_get_contents($descFile))
            : '';

        return new self($toml, $descriptionHtml, $language);
    } // end of load

    /** Load all active products, sorted by slug. */
    public static function loadAll(string $language = DEFAULT_LANGUAGE): array {
        $entries  = scandir(PRODUCTS_DIR) ?: [];
        $products = [];

        foreach ($entries as $entry) {
            if (str_starts_with($entry, '.')) { continue; }
            if (!is_dir(PRODUCTS_DIR . "/{$entry}")) { continue; }
            if (!file_exists(PRODUCTS_DIR . "/{$entry}/product.toml")) { continue; }

            try {
                $p = self::load($entry, $language);
                if ($p->status === 'active') {
                    $products[] = $p;
                }; // end of active check
            } catch (RuntimeException $loadErr) {
                if (DEBUG) { throw $loadErr; }
                // Skip broken product files in production
            } // end of try
        }; // end of foreach

        // Sort by localized product name
        usort($products, static function (Product $a, Product $b): int {
            return strcasecmp($a->name, $b->name);
        });

        return $products;
    } // end of loadAll

    // ── Pricing ───────────────────────────────────────────────────────────────

    /** Net price in the given currency (0 if currency not configured). */
    public function netPrice(string $currency): float {
        $currency = strtoupper($currency);
        if (isset($this->pricing[$currency])) {
            return $this->pricing[$currency]['net'];
        }; // end of exact match
        if (isset($this->pricing[$this->baseCurrency])) {
            return $this->pricing[$this->baseCurrency]['net'];
        }; // end of base fallback
        return 0.0;
    } // end of netPrice

    /** Gross price (net + VAT) for the given currency + country. */
    public function grossPrice(string $currency, string $country): float {
        if (self::$vatConfigCache === null) {
            self::$vatConfigCache = require CONFIG_DIR . '/vat.php';
        }; // end of lazy load

        $net     = $this->netPrice($currency);
        $vatRate = (float) (self::$vatConfigCache[$country] ?? 0.0);
        return round($net * (1 + $vatRate), 2);
    } // end of grossPrice

    /** VAT amount for the given currency + country. */
    public function vatAmount(string $currency, string $country): float {
        return round($this->grossPrice($currency, $country) - $this->netPrice($currency), 2);
    } // end of vatAmount

    // ── Stock ─────────────────────────────────────────────────────────────────

    /**
     * Get stock quantity for a variant key (e.g. "M-Natural") or total stock
     * for simple products (null variant key).
     */
    public function stockFor(?string $variantKey): int {
        if ($variantKey === null) {
            // Simple product: return total stock (first stock entry or sum)
            if (empty($this->stock)) { return 999; } // infinite stock if not configured
            return (int) array_sum($this->stock);
        }; // end of null check
        return $this->stock[$variantKey] ?? 0;
    } // end of stockFor

    /** 'in-stock' | 'low-stock' | 'out-of-stock' */
    public function stockStatus(?string $variantKey): string {
        $qty = $this->stockFor($variantKey);
        if ($qty <= 0)  { return 'out-of-stock'; }
        if ($qty <= 3)  { return 'low-stock'; }
        return 'in-stock';
    } // end of stockStatus

    /** Returns true if this product has any variant dimensions. */
    public function hasVariants(): bool {
        return !empty($this->variants);
    } // end of hasVariants

    /**
     * Build a variant key from a submitted form array.
     * e.g. ['size' => 'M', 'color' => 'Natural'] → "M-Natural"
     */
    public static function buildVariantKey(array $selected): ?string {
        if (empty($selected)) { return null; }
        return implode('-', array_values($selected));
    } // end of buildVariantKey

    // ── Helpers ───────────────────────────────────────────────────────────────

    /** Sanitise a slug to prevent directory traversal. */
    private static function sanitiseSlug(string $slug): string {
        $slug = preg_replace('/[^a-z0-9\-]/', '', strtolower($slug));
        if ($slug === '' || $slug === '.' || $slug === '..') {
            throw new InvalidArgumentException("Invalid product slug: {$slug}");
        }; // end of slug check
        return $slug;
    } // end of sanitiseSlug

    /** Format a price for display (currency symbol + 2 decimal places). */
    public static function formatPrice(float $amount, string $currency): string {
        $symbols = ['EUR' => '€', 'USD' => '$', 'GBP' => '£', 'CHF' => 'CHF '];
        $symbol  = $symbols[strtoupper($currency)] ?? $currency . ' ';
        return $symbol . number_format($amount, 2, '.', ',');
    } // end of formatPrice

}; // end of Product
