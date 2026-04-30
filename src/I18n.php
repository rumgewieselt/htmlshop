<?php
declare(strict_types=1);

/**
 * I18n — internationalisation: translation loading, locale detection, mismatch check.
 *
 * Usage:
 *   I18n::init('eng', 'de');          // call once at the start of each request
 *   echo I18n::t('Add to cart');      // translate a key
 *   echo I18n::t('%d items', [3]);    // translate with sprintf substitution
 *   $mismatch = I18n::detectMismatch('de', 'eng'); // locale banner logic
 */
class I18n {

    private static string $language = DEFAULT_LANGUAGE;
    private static string $country  = DEFAULT_COUNTRY;

    /** @var array<string, string> */
    private static array $strings = [];

    // ── Bootstrap ─────────────────────────────────────────────────────────────

    public static function init(string $language, string $country): void {
        if (!in_array($language, SUPPORTED_LANGUAGES, true)) {
            throw new InvalidArgumentException("Unsupported language: {$language}");
        }; // end of language check
        if (!in_array($country, SUPPORTED_COUNTRIES, true)) {
            throw new InvalidArgumentException("Unsupported country: {$country}");
        }; // end of country check

        self::$language = $language;
        self::$country  = $country;
        self::$strings  = self::loadStrings($language);
    } // end of init

    // ── Accessors ─────────────────────────────────────────────────────────────

    public static function language(): string { return self::$language; }
    public static function country(): string  { return self::$country; }

    public static function htmlLang(): string {
        return LANGUAGE_HTML[self::$language] ?? 'en';
    } // end of htmlLang

    // ── Translation ───────────────────────────────────────────────────────────

    /**
     * Translate a key, optionally running it through sprintf with $args.
     *
     * Falls back: current language → English → key itself.
     */
    public static function t(string $key, array $args = []): string {
        $translated = self::$strings[$key] ?? self::fallback($key);

        if (!empty($args)) {
            $translated = vsprintf($translated, $args);
        }; // end of sprintf

        return $translated;
    } // end of t

    // ── Locale detection and mismatch ─────────────────────────────────────────

    /**
     * Returns true if the visitor's browser/IP locale differs from the URL locale
     * AND they haven't dismissed the banner yet.
     */
    public static function detectMismatch(string $urlCountry, string $urlLanguage): bool {
        if (isset($_COOKIE['locale_dismissed'])) {
            return false;
        }; // end of dismissed check

        $detected = self::detectFromRequest();
        return $detected['country'] !== $urlCountry || $detected['language'] !== $urlLanguage;
    } // end of detectMismatch

    /**
     * Returns the suggested country + language based on Accept-Language header.
     * Returns ['country' => string, 'language' => string, 'label' => string].
     */
    public static function detectFromRequest(): array {
        $header   = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
        $language = self::parseAcceptLanguage($header);
        $country  = self::guessCountryFromLanguage($language);

        return [
            'country'  => $country,
            'language' => $language,
            'label'    => (COUNTRY_NAMES[$country] ?? $country) . ' / ' . (LANGUAGE_NAMES[$language] ?? $language),
        ];
    } // end of detectFromRequest

    // ── Private helpers ───────────────────────────────────────────────────────

    private static function loadStrings(string $language): array {
        $file = LOCALES_DIR . "/{$language}.php";
        if (!file_exists($file)) {
            // Fallback to English if the file doesn't exist
            $file = LOCALES_DIR . '/eng.php';
        }; // end of fallback

        if (!file_exists($file)) {
            return [];
        }; // end of missing file

        $strings = require $file;
        if (!is_array($strings)) {
            throw new RuntimeException("Locale file must return an array: {$file}");
        }; // end of type check

        return $strings;
    } // end of loadStrings

    private static function fallback(string $key): string {
        // Try English strings if not already in English
        if (self::$language !== DEFAULT_LANGUAGE) {
            $eng = LOCALES_DIR . '/eng.php';
            if (file_exists($eng)) {
                $strings = require $eng;
                if (is_array($strings) && isset($strings[$key])) {
                    return $strings[$key];
                }; // end of eng fallback
            }; // end of file check
        }; // end of language check

        // Last resort: return the key itself
        return $key;
    } // end of fallback

    /**
     * Parse Accept-Language header into the best matching SUPPORTED_LANGUAGES code.
     * e.g. "de-DE,de;q=0.9,en-US;q=0.8" → "deu"
     */
    private static function parseAcceptLanguage(string $header): string {
        if ($header === '') {
            return DEFAULT_LANGUAGE;
        }; // end of empty header

        // Map of BCP47 prefixes to our ISO 639-2 codes
        $map = [
            'de' => 'deu',
            'en' => 'eng',
            'fr' => 'fra',
        ];

        // Extract language tags sorted by quality value
        $tags = [];
        foreach (explode(',', $header) as $part) {
            $part = trim($part);
            if (preg_match('/^([a-zA-Z]{2,3})(?:-[a-zA-Z0-9]+)*(?:;q=([\d.]+))?/', $part, $m)) {
                $lang = strtolower($m[1]);
                $q    = isset($m[2]) ? (float) $m[2] : 1.0;
                $tags[$lang] = $q;
            }; // end of regex match
        }; // end of foreach

        arsort($tags); // highest quality first

        foreach (array_keys($tags) as $tag) {
            if (isset($map[$tag])) {
                return $map[$tag];
            }; // end of exact match
        }; // end of foreach

        return DEFAULT_LANGUAGE;
    } // end of parseAcceptLanguage

    private static function guessCountryFromLanguage(string $language): string {
        // Heuristic: language → most likely country
        $map = [
            'deu' => 'de',
            'eng' => 'gb',
            'fra' => 'fr',
        ];
        return $map[$language] ?? DEFAULT_COUNTRY;
    } // end of guessCountryFromLanguage

}; // end of I18n
