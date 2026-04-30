<?php
declare(strict_types=1);

/**
 * Cart — session-based shopping cart.
 *
 * All mutations are atomic within a single PHP request: read session, modify
 * the in-memory cart, write back to session. Prices are NEVER stored — they
 * are always re-derived from the Product class to prevent price tampering.
 *
 * Cart structure in $_SESSION['cart']:
 * [
 *   'items' => [
 *     'uuid' => [
 *       'slug'        => 'merino-tshirt',
 *       'variant_key' => 'M-Natural',   // or null for simple products
 *       'quantity'    => 2,
 *     ],
 *     ...
 *   ]
 * ]
 */
class Cart {

    private const SESSION_KEY = 'cart';
    private const MAX_DISTINCT_ITEMS = 50;

    // ── Mutation ──────────────────────────────────────────────────────────────

    /**
     * Add a product to the cart. If the same slug+variant already exists,
     * increments quantity. Validates the slug exists and variant is valid.
     *
     * @throws InvalidArgumentException on bad input
     * @throws RuntimeException on out-of-stock
     */
    public static function add(
        string $slug,
        ?string $variantKey,
        int $quantity,
        string $language,
    ): void {
        if ($quantity < 1 || $quantity > 99) {
            throw new InvalidArgumentException('Quantity must be between 1 and 99');
        }; // end of quantity check

        // Validate product exists (throws if not)
        $product = Product::load($slug, $language);

        // Validate variant key if product has variants
        if ($product->hasVariants() && $variantKey === null) {
            throw new InvalidArgumentException('Please select all options before adding to cart');
        }; // end of variant check

        // Stock check
        if ($product->stockFor($variantKey) < $quantity) {
            throw new RuntimeException('Not enough stock available');
        }; // end of stock check

        $cart  = self::read();
        $found = false;

        foreach ($cart['items'] as $id => &$item) {
            if ($item['slug'] === $slug && $item['variant_key'] === $variantKey) {
                $newQty = $item['quantity'] + $quantity;
                if ($newQty > 99) { $newQty = 99; }
                $item['quantity'] = $newQty;
                $found = true;
                break;
            }; // end of match check
        }; // end of foreach
        unset($item);

        if (!$found) {
            $cartItems = $cart['items'];
            if (count($cartItems) >= self::MAX_DISTINCT_ITEMS) {
                throw new RuntimeException('Cart cannot contain more than ' . self::MAX_DISTINCT_ITEMS . ' different items');
            }; // end of cart size check
            $id                  = self::newId();
            $cart['items'][$id]  = [
                'slug'        => $slug,
                'variant_key' => $variantKey,
                'quantity'    => $quantity,
            ];
        }; // end of not found

        self::write($cart);
    } // end of add

    /**
     * Update the quantity of a cart item. Setting quantity to 0 removes it.
     */
    public static function update(string $itemId, int $quantity): void {
        if ($quantity < 0 || $quantity > 99) {
            throw new InvalidArgumentException('Quantity must be between 0 and 99');
        }; // end of quantity check

        $cart = self::read();

        if (!isset($cart['items'][$itemId])) {
            throw new InvalidArgumentException("Cart item not found: {$itemId}");
        }; // end of item check

        if ($quantity === 0) {
            unset($cart['items'][$itemId]);
        } else {
            $cart['items'][$itemId]['quantity'] = $quantity;
        }; // end of quantity branch

        self::write($cart);
    } // end of update

    /** Remove a cart item by ID. */
    public static function remove(string $itemId): void {
        $cart = self::read();
        unset($cart['items'][$itemId]);
        self::write($cart);
    } // end of remove

    /** Empty the entire cart. */
    public static function clear(): void {
        self::write(['items' => []]);
    } // end of clear

    // ── Read ──────────────────────────────────────────────────────────────────

    /** Total number of individual items (sum of quantities). */
    public static function count(): int {
        $cart  = self::read();
        $total = 0;
        foreach ($cart['items'] as $item) {
            $total += (int) $item['quantity'];
        }; // end of foreach
        return $total;
    } // end of count

    /** True if the cart has no items. */
    public static function isEmpty(): bool {
        return self::count() === 0;
    } // end of isEmpty

    /**
     * Return fully hydrated cart lines — each item enriched with live Product
     * data. Items whose product no longer exists are skipped automatically.
     *
     * Returns array of:
     * [
     *   'id'          => string,
     *   'slug'        => string,
     *   'name'        => string,
     *   'variant_key' => string|null,
     *   'quantity'    => int,
     *   'unit_net'    => float,
     *   'unit_gross'  => float,
     *   'line_gross'  => float,
     * ]
     */
    public static function lines(string $country, string $currency, string $language): array {
        $cart  = self::read();
        $lines = [];

        foreach ($cart['items'] as $id => $item) {
            try {
                $product = Product::load($item['slug'], $language);
            } catch (RuntimeException) {
                // Product was removed — silently drop from cart
                continue;
            }; // end of try

            $unitNet   = $product->netPrice($currency);
            $unitGross = $product->grossPrice($currency, $country);

            $lines[] = [
                'id'          => $id,
                'slug'        => $item['slug'],
                'name'        => $product->name,
                'type'        => $product->type,
                'has_image'   => $product->hasImage,
                'variant_key' => $item['variant_key'],
                'quantity'    => (int) $item['quantity'],
                'unit_net'    => $unitNet,
                'unit_gross'  => $unitGross,
                'line_gross'  => round($unitGross * (int) $item['quantity'], 2),
            ];
        }; // end of foreach

        return $lines;
    } // end of lines

    /**
     * Calculate cart totals. Returns:
     * [
     *   'subtotal_net'  => float,
     *   'vat_amount'    => float,
     *   'subtotal_gross'=> float,
     * ]
     */
    public static function totals(string $country, string $currency, string $language): array {
        $lines       = self::lines($country, $currency, $language);
        $subtotalNet = 0.0;
        $lineGross   = 0.0;

        foreach ($lines as $line) {
            $subtotalNet += $line['unit_net'] * $line['quantity'];
            $lineGross   += $line['line_gross'];
        }; // end of foreach

        $subtotalNet = round($subtotalNet, 2);
        $lineGross   = round($lineGross, 2);
        $vatAmount   = round($lineGross - $subtotalNet, 2);

        return [
            'subtotal_net'   => $subtotalNet,
            'vat_amount'     => $vatAmount,
            'subtotal_gross' => $lineGross,
        ];
    } // end of totals

    // ── Session I/O ───────────────────────────────────────────────────────────

    private static function read(): array {
        $cart = $_SESSION[self::SESSION_KEY] ?? ['items' => []];
        if (!is_array($cart) || !isset($cart['items']) || !is_array($cart['items'])) {
            $cart = ['items' => []];
        }; // end of validation
        return $cart;
    } // end of read

    private static function write(array $cart): void {
        $_SESSION[self::SESSION_KEY] = $cart;
    } // end of write

    private static function newId(): string {
        return bin2hex(random_bytes(8));
    } // end of newId

}; // end of Cart
