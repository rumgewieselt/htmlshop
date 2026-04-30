<?php
declare(strict_types=1);

/**
 * Order — order creation, retrieval, and status management.
 *
 * Order placement is a single atomic SQLite transaction:
 *   1. Insert orders row
 *   2. Insert order_items rows
 *   3. Insert addresses rows
 *   4. Clear cart from session
 *
 * If any step fails, the transaction is rolled back. The cart is untouched.
 */
class Order {

    // ── Creation ──────────────────────────────────────────────────────────────

    /**
     * Place an order from the current cart + checkout session data.
     *
     * @param  array  $details  Validated customer details from checkout session
     * @param  array  $shipping Validated shipping method from checkout session
     * @param  string $country
     * @param  string $currency
     * @param  string $language
     * @return array  The created order row
     * @throws RuntimeException if the cart is empty or DB insert fails
     */
    public static function create(
        array  $details,
        array  $shipping,
        string $country,
        string $currency,
        string $language,
    ): array {
        if (Cart::isEmpty()) {
            throw new RuntimeException('Cannot create an order from an empty cart');
        }; // end of empty check

        $lines   = Cart::lines($country, $currency, $language);
        $totals  = Cart::totals($country, $currency, $language);

        $shippingNet = (float) ($shipping['net'] ?? 0.0);
        $vatConfig   = require CONFIG_DIR . '/vat.php';
        $vatRate     = (float) ($vatConfig[$country] ?? 0.0);
        $shippingVat = round($shippingNet * $vatRate, 2);
        $shippingGross = round($shippingNet + $shippingVat, 2);

        $totalGross = round($totals['subtotal_gross'] + $shippingGross, 2);

        $now = date('c'); // ISO 8601

        DB::beginTransaction();
        try {
            $orderNumber = self::nextOrderNumber();
        try {
            DB::run(
                'INSERT INTO orders
                    (order_number, email, country, language, currency, status,
                     subtotal_net, vat_amount, shipping_amount, total_gross,
                     shipping_method, created_at, updated_at)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [
                    $orderNumber,
                    $details['email'],
                    $country,
                    $language,
                    $currency,
                    'pending_payment',
                    $totals['subtotal_net'],
                    $totals['vat_amount'] + $shippingVat,
                    $shippingGross,
                    $totalGross,
                    $shipping['id'],
                    $now,
                    $now,
                ]
            );
            $orderId = DB::lastInsertId();

            // Order items
            foreach ($lines as $line) {
                $unitNet   = $line['unit_net'];
                $unitGross = $line['unit_gross'];
                $unitVat   = round($unitGross - $unitNet, 2);
                DB::run(
                    'INSERT INTO order_items
                        (order_id, product_slug, product_name, variant_key, quantity,
                         unit_net, unit_vat, unit_gross)
                     VALUES (?,?,?,?,?,?,?,?,?)',
                    [
                        $orderId,
                        $line['slug'],
                        $line['name'],
                        $line['variant_key'],
                        $line['quantity'],
                        $unitNet,
                        $unitVat,
                        $unitGross,
                    ]
                );
            }; // end of items loop

            // Billing address
            $billing = $details['billing_address'];
            DB::run(
                'INSERT INTO addresses (order_id, type, name, line1, line2, city, postcode, country)
                 VALUES (?,?,?,?,?,?,?,?)',
                [
                    $orderId, 'billing',
                    $billing['name'],
                    $billing['line1'],
                    $billing['line2'] ?? null,
                    $billing['city'],
                    $billing['postcode'],
                    $billing['country'],
                ]
            );

            // Shipping address (same as billing unless provided separately)
            $shippingAddr = $details['shipping_address'] ?? $billing;
            DB::run(
                'INSERT INTO addresses (order_id, type, name, line1, line2, city, postcode, country)
                 VALUES (?,?,?,?,?,?,?,?)',
                [
                    $orderId, 'shipping',
                    $shippingAddr['name'],
                    $shippingAddr['line1'],
                    $shippingAddr['line2'] ?? null,
                    $shippingAddr['city'],
                    $shippingAddr['postcode'],
                    $shippingAddr['country'],
                ]
            );

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw new RuntimeException('Order creation failed: ' . $e->getMessage(), 0, $e);
        }; // end of transaction

        Cart::clear();

        return self::getByNumber($orderNumber)
            ?? throw new RuntimeException('Order created but could not be retrieved');
    } // end of create

    // ── Retrieval ─────────────────────────────────────────────────────────────

    public static function getByNumber(string $orderNumber): ?array {
        $order = DB::one('SELECT * FROM orders WHERE order_number = ?', [$orderNumber]);
        if ($order === null) { return null; }
        $order['items']           = self::getItems((int) $order['id']);
        $order['billing_address'] = self::getAddress((int) $order['id'], 'billing');
        $order['shipping_address']= self::getAddress((int) $order['id'], 'shipping');
        return $order;
    } // end of getByNumber

    public static function getByEmailAndNumber(string $email, string $orderNumber): ?array {
        $order = DB::one(
            'SELECT * FROM orders WHERE email = ? AND order_number = ?',
            [strtolower(trim($email)), $orderNumber]
        );
        if ($order === null) { return null; }
        $order['items']            = self::getItems((int) $order['id']);
        $order['billing_address']  = self::getAddress((int) $order['id'], 'billing');
        $order['shipping_address'] = self::getAddress((int) $order['id'], 'shipping');
        return $order;
    } // end of getByEmailAndNumber

    // ── Admin ─────────────────────────────────────────────────────────────────

    public static function getAll(
        string $statusFilter = '',
        int $limit = 50,
        int $offset = 0,
    ): array {
        if ($statusFilter !== '') {
            return DB::all(
                'SELECT * FROM orders WHERE status = ? ORDER BY created_at DESC LIMIT ? OFFSET ?',
                [$statusFilter, $limit, $offset]
            );
        }; // end of filter check
        return DB::all(
            'SELECT * FROM orders ORDER BY created_at DESC LIMIT ? OFFSET ?',
            [$limit, $offset]
        );
    } // end of getAll

    public static function updateStatus(int $orderId, string $status): void {
        $allowed = ['pending_payment','paid','processing','shipped','complete','cancelled'];
        if (!in_array($status, $allowed, true)) {
            throw new InvalidArgumentException("Invalid order status: {$status}");
        }; // end of status check
        DB::run(
            'UPDATE orders SET status = ?, updated_at = ? WHERE id = ?',
            [$status, date('c'), $orderId]
        );
    } // end of updateStatus

    public static function addNote(int $orderId, string $note): void {
        DB::run(
            'UPDATE orders SET notes = ?, updated_at = ? WHERE id = ?',
            [htmlspecialchars($note, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), date('c'), $orderId]
        );
    } // end of addNote

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * Generate the next order number using the sequences table.
     * Runs inside the order transaction to prevent race conditions.
     */
    private static function nextOrderNumber(): string {
        $year = date('Y');
        $seqName = "order_{$year}";

        // Ensure a row exists for this year
        $exists = DB::one('SELECT next_val FROM sequences WHERE name = ?', [$seqName]);
        if ($exists === null) {
            // Find the current max for this year from existing orders
            $maxSeq = (int) DB::scalar(
                "SELECT MAX(CAST(SUBSTR(order_number, -5) AS INTEGER)) FROM orders WHERE order_number LIKE ?",
                ["ORD-{$year}-%"]
            );
            DB::run(
                'INSERT INTO sequences (name, next_val) VALUES (?, ?)',
                [$seqName, $maxSeq + 1]
            );
        }; // end of ensure row

        $row = DB::one('SELECT next_val FROM sequences WHERE name = ?', [$seqName])
            ?? throw new RuntimeException('Failed to read order sequence');
        $seq = (int) $row['next_val'];

        // Increment for next order
        DB::run(
            'UPDATE sequences SET next_val = ? WHERE name = ?',
            [$seq + 1, $seqName]
        );

        return sprintf('ORD-%s-%05d', $year, $seq);
    } // end of nextOrderNumber

    private static function getItems(int $orderId): array {
        return DB::all('SELECT * FROM order_items WHERE order_id = ?', [$orderId]);
    } // end of getItems

    private static function getAddress(int $orderId, string $type): ?array {
        return DB::one(
            'SELECT * FROM addresses WHERE order_id = ? AND type = ?',
            [$orderId, $type]
        );
    } // end of getAddress

}; // end of Order
