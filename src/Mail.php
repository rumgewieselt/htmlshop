<?php
declare(strict_types=1);

/**
 * Mail — transactional email via PHP mail() or SMTP.
 *
 * v1 uses PHP's built-in mail() function. If SMTP_HOST is configured, it
 * uses a minimal hand-rolled SMTP client (no dependencies). Every mail is
 * HTML + plain-text multipart.
 */
class Mail {

    /**
     * Send an order confirmation email to the customer.
     *
     * @param  array $order  Fully hydrated order array from Order::getByNumber()
     */
    public static function sendOrderConfirmation(array $order): void {
        $to      = $order['email'];
        $subject = sprintf('[%s] Order Confirmation — %s', SHOP_NAME, $order['order_number']);

        // Render HTML body from template
        $html = self::renderOrderConfirmationHtml($order);
        $text = self::renderOrderConfirmationText($order);

        self::send($to, $subject, $html, $text);
    } // end of sendOrderConfirmation

    /**
     * Send a shipping notification email to the customer.
     *
     * @param  array  $order         Fully hydrated order array
     * @param  string $trackingCode  Optional tracking reference
     */
    public static function sendShippingNotification(array $order, string $trackingCode = ''): void {
        $to      = $order['email'];
        $subject = sprintf('[%s] Your order %s has shipped!', SHOP_NAME, $order['order_number']);

        $html = self::renderShippingHtml($order, $trackingCode);
        $text = self::renderShippingText($order, $trackingCode);

        self::send($to, $subject, $html, $text);
    } // end of sendShippingNotification

    // ── Transport ─────────────────────────────────────────────────────────────

    private static function send(
        string $to,
        string $subject,
        string $html,
        string $text,
    ): void {
        $boundary = 'HTMLSHOP_' . bin2hex(random_bytes(8));
        $from     = SHOP_EMAIL;

        $headers  = implode("\r\n", [
            'From: ' . SHOP_NAME . ' <' . $from . '>',
            'Reply-To: ' . $from,
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
            'X-Mailer: HTMLSHOP/1.0',
        ]);

        $body  = "--{$boundary}\r\n";
        $body .= "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n";
        $body .= quoted_printable_encode($text) . "\r\n";
        $body .= "--{$boundary}\r\n";
        $body .= "Content-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n";
        $body .= quoted_printable_encode($html) . "\r\n";
        $body .= "--{$boundary}--";

        $smtpHost = $_ENV['SMTP_HOST'] ?? '';

        if ($smtpHost !== '') {
            self::sendSmtp($to, $from, $subject, $headers, $body);
        } else {
            // Fallback to PHP mail()
            mail($to, $subject, $body, $headers);
        }; // end of transport check
    } // end of send

    /**
     * Minimal SMTP client (no dependencies).
     * Supports STARTTLS + AUTH LOGIN on port 587.
     */
    private static function sendSmtp(
        string $to,
        string $from,
        string $subject,
        string $headers,
        string $body,
    ): void {
        $host = $_ENV['SMTP_HOST'] ?? '';
        $port = (int) ($_ENV['SMTP_PORT'] ?? 587);
        $user = $_ENV['SMTP_USER'] ?? '';
        $pass = $_ENV['SMTP_PASS'] ?? '';

        $sock = fsockopen("tcp://{$host}", $port, $errno, $errstr, 10);
        if ($sock === false) {
            throw new RuntimeException("SMTP connection failed: {$errstr}");
        }; // end of connection check

        $read = static fn() => fgets($sock, 512);
        $cmd  = static function (string $c) use ($sock, $read): string {
            fwrite($sock, $c . "\r\n");
            return (string) $read();
        };

        $read(); // greeting
        $cmd('EHLO htmlshop');
        $cmd('STARTTLS');
        stream_socket_enable_crypto($sock, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        $cmd('EHLO htmlshop');

        if ($user !== '') {
            $cmd('AUTH LOGIN');
            $cmd(base64_encode($user));
            $cmd(base64_encode($pass));
        }; // end of auth

        $cmd("MAIL FROM:<{$from}>");
        $cmd("RCPT TO:<{$to}>");
        $cmd('DATA');
        fwrite($sock, "Subject: {$subject}\r\n{$headers}\r\n\r\n{$body}\r\n.\r\n");
        $read();
        $cmd('QUIT');
        fclose($sock);
    } // end of sendSmtp

    // ── Templates ─────────────────────────────────────────────────────────────

    private static function renderOrderConfirmationHtml(array $order): string {
        $n   = htmlspecialchars($order['order_number'], ENT_QUOTES, 'UTF-8');
        $cur = $order['currency'];
        $bank = require CONFIG_DIR . '/bank.php';
        $e2  = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $itemsHtml = '';
        foreach ($order['items'] as $item) {
            $name    = htmlspecialchars($item['product_name'] ?? $item['product_slug'], ENT_QUOTES, 'UTF-8');
            $variant = $item['variant_key'] ? ' (' . htmlspecialchars($item['variant_key'], ENT_QUOTES, 'UTF-8') . ')' : '';
            $gross   = Product::formatPrice((float) $item['unit_gross'], $cur);
            $qty     = (int) $item['quantity'];
            $itemsHtml .= "<tr><td>{$name}{$variant}</td><td style='text-align:right'>{$qty}</td><td style='text-align:right'>{$gross}</td></tr>\n";
        }; // end of items loop

        $total = Product::formatPrice((float) $order['total_gross'], $cur);
        $html  = <<<HTML
        <!DOCTYPE html><html><head><meta charset="UTF-8"></head><body style="font-family:sans-serif;color:#222;max-width:600px;margin:0 auto;padding:2rem">
        <h1 style="color:#1A1A2E">Order Confirmed</h1>
        <p>Thank you for your order! Your order number is <strong>{$n}</strong>.</p>
        <h2>Order Summary</h2>
        <table style="width:100%;border-collapse:collapse">
          <thead><tr style="border-bottom:2px solid #DDD"><th style="text-align:left">Product</th><th style="text-align:right">Qty</th><th style="text-align:right">Price</th></tr></thead>
          <tbody>{$itemsHtml}</tbody>
          <tfoot><tr style="border-top:2px solid #DDD;font-weight:bold"><td colspan="2">Total</td><td style="text-align:right">{$total}</td></tr></tfoot>
        </table>
        <h2>Payment Instructions</h2>
        <p>Please transfer <strong>{$total}</strong> to the following bank account, quoting your order number <strong>{$n}</strong> as the payment reference:</p>
        <ul>
          <li><strong>Bank:</strong> {$e2($bank['name'])}</li>
          <li><strong>IBAN:</strong> {$e2($bank['iban'])}</li>
          <li><strong>BIC:</strong> {$e2($bank['bic'])}</li>
          <li><strong>Reference:</strong> {$n}</li>
        </ul>
        <p>Your order will be processed once payment is received.</p>
        <p>Questions? Reply to this email.</p>
        <p style="color:#888;font-size:0.8rem">— The HTMLSHOP Team</p>
        </body></html>
        HTML;

        return $html;
    } // end of renderOrderConfirmationHtml

    private static function renderOrderConfirmationText(array $order): string {
        $n    = $order['order_number'];
        $cur  = $order['currency'];
        $bank = require CONFIG_DIR . '/bank.php';

        $items = '';
        foreach ($order['items'] as $item) {
            $name    = $item['product_name'] ?? $item['product_slug'];
            $variant = $item['variant_key'] ? " ({$item['variant_key']})" : '';
            $gross   = Product::formatPrice((float) $item['unit_gross'], $cur);
            $items  .= "  - {$name}{$variant} x{$item['quantity']}  {$gross}\n";
        }; // end of items loop

        $total = Product::formatPrice((float) $order['total_gross'], $cur);

        return <<<TEXT
        ORDER CONFIRMED — {$n}

        Thank you for your order!

        ITEMS:
        {$items}
        TOTAL: {$total}

        PAYMENT INSTRUCTIONS:
        Please transfer {$total} to:
          Bank:      {$bank['name']}
          IBAN:      {$bank['iban']}
          BIC:       {$bank['bic']}
          Reference: {$n}

        Your order will be processed once payment is received.

        Questions? Reply to this email.

        — The HTMLSHOP Team
        TEXT;
    } // end of renderOrderConfirmationText

    private static function renderShippingHtml(array $order, string $trackingCode): string {
        $n       = htmlspecialchars($order['order_number'], ENT_QUOTES, 'UTF-8');
        $tracking = $trackingCode !== ''
            ? '<p>Tracking reference: <strong>' . htmlspecialchars($trackingCode, ENT_QUOTES, 'UTF-8') . '</strong></p>'
            : '';
        return <<<HTML
        <!DOCTYPE html><html><head><meta charset="UTF-8"></head><body style="font-family:sans-serif;color:#222;max-width:600px;margin:0 auto;padding:2rem">
        <h1 style="color:#1A1A2E">Your Order Has Shipped!</h1>
        <p>Great news — order <strong>{$n}</strong> is on its way.</p>
        {$tracking}
        <p>Thank you for shopping with HTMLSHOP.</p>
        </body></html>
        HTML;
    } // end of renderShippingHtml

    private static function renderShippingText(array $order, string $trackingCode): string {
        $n       = $order['order_number'];
        $tracking = $trackingCode !== '' ? "Tracking reference: {$trackingCode}\n" : '';
        return "YOUR ORDER HAS SHIPPED — {$n}\n\nGreat news! Order {$n} is on its way.\n{$tracking}\nThank you for shopping with HTMLSHOP.\n";
    } // end of renderShippingText

}; // end of Mail
