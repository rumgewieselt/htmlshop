<?php
declare(strict_types=1);

/**
 * Csrf — stateless CSRF token generation and verification.
 *
 * The token is derived from the session ID and SHOP_SECRET via HMAC-SHA256.
 * Stateless: no extra session storage required. Token changes when session
 * is regenerated (e.g. after login / privilege escalation).
 *
 * Usage in templates:
 *   <input type="hidden" name="csrf_token" value="<?= Csrf::token() ?>">
 *
 * Usage in POST handlers:
 *   Csrf::verify($_POST['csrf_token'] ?? '');
 */
class Csrf {

    public static function token(): string {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException('Session must be active before generating a CSRF token');
        }; // end of session check
        return hash_hmac('sha256', session_id(), SHOP_SECRET);
    } // end of token

    /**
     * Verify a submitted CSRF token. Throws on failure — fail fast, fail loud.
     *
     * @throws RuntimeException on invalid or missing token
     */
    public static function verify(string $submitted): void {
        if ($submitted === '') {
            throw new RuntimeException('CSRF token missing');
        }; // end of empty check

        if (!hash_equals(self::token(), $submitted)) {
            throw new RuntimeException('Invalid CSRF token — possible CSRF attack');
        }; // end of comparison
    } // end of verify

    /** Render a hidden input field (convenience shorthand for templates). */
    public static function field(): string {
        $token = htmlspecialchars(self::token(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return "<input type=\"hidden\" name=\"csrf_token\" value=\"{$token}\">";
    } // end of field

}; // end of Csrf
