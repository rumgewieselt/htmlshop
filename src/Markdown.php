<?php
declare(strict_types=1);

/**
 * Markdown — minimal Markdown → HTML renderer for product descriptions.
 *
 * Supports the CommonMark subset actually used in product description files:
 *   - ATX headings (# h1, ## h2, ### h3, #### h4)
 *   - Paragraphs (blank-line separated)
 *   - Unordered lists (- or *)
 *   - Ordered lists (1. 2. etc.)
 *   - Blockquotes (>)
 *   - Fenced code blocks (```)
 *   - Horizontal rules (--- / ***)
 *   - Inline: **bold**, *italic*, `code`, [link](url), ~~strikethrough~~
 *
 * Output is safe HTML — all inline content that isn't a known inline pattern
 * passes through htmlspecialchars. Links are validated to http/https only.
 *
 * Security: uses a two-pass tokenization approach. Known inline patterns are
 * extracted into placeholder tokens FIRST, then the entire remaining string
 * is escaped. Tokens are restored after escaping. This guarantees that
 * everything outside recognized patterns is safely escaped.
 */
class Markdown {

    public static function parse(string $markdown): string {
        // Normalise line endings
        $text = str_replace(["\r\n", "\r"], "\n", $markdown);

        // Split into blocks (separated by blank lines)
        $blocks = self::splitBlocks($text);

        $html = '';
        foreach ($blocks as $block) {
            $html .= self::renderBlock(trim($block));
        }; // end of foreach

        return $html;
    } // end of parse

    // ── Block-level rendering ─────────────────────────────────────────────────

    private static function splitBlocks(string $text): array {
        // Split on two or more consecutive newlines
        return preg_split('/\n{2,}/', $text) ?: [];
    } // end of splitBlocks

    private static function renderBlock(string $block): string {
        if ($block === '') { return ''; }

        // Fenced code block
        if (preg_match('/^```(\w*)\n(.*?)\n?```$/s', $block, $m)) {
            $lang = htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $code = htmlspecialchars($m[2], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $attr = $lang !== '' ? " class=\"language-{$lang}\"" : '';
            return "<pre><code{$attr}>{$code}</code></pre>\n";
        }; // end of fenced code

        // Horizontal rule
        if (preg_match('/^(\*{3,}|-{3,}|_{3,})\s*$/', $block)) {
            return "<hr>\n";
        }; // end of hr

        // Blockquote
        if (str_starts_with($block, '>')) {
            $inner = preg_replace('/^> ?/m', '', $block);
            return '<blockquote>' . self::parse((string) $inner) . "</blockquote>\n";
        }; // end of blockquote

        // ATX heading
        if (preg_match('/^(#{1,4})\s+(.+)$/', $block, $m)) {
            $level = strlen($m[1]);
            $text  = self::renderInline($m[2]);
            return "<h{$level}>{$text}</h{$level}>\n";
        }; // end of heading

        // Unordered list
        if (preg_match('/^[-*]\s+/m', $block)) {
            return self::renderList($block, false);
        }; // end of unordered list

        // Ordered list
        if (preg_match('/^\d+\.\s+/m', $block)) {
            return self::renderList($block, true);
        }; // end of ordered list

        // Default: paragraph
        // Collapse single newlines within paragraph (soft wraps) to spaces
        $text = preg_replace('/(?<!\n)\n(?!\n)/', ' ', $block);
        return '<p>' . self::renderInline((string) $text) . "</p>\n";
    } // end of renderBlock

    private static function renderList(string $block, bool $ordered): string {
        $tag   = $ordered ? 'ol' : 'ul';
        $lines = explode("\n", $block);
        $html  = "<{$tag}>\n";
        $item  = '';

        foreach ($lines as $line) {
            if (preg_match('/^(?:[-*]|\d+\.)\s+(.+)$/', $line, $m)) {
                if ($item !== '') {
                    $html .= '  <li>' . self::renderInline($item) . "</li>\n";
                }; // end of previous item
                $item = $m[1];
            } elseif (trim($line) !== '') {
                $item .= ' ' . trim($line);
            }; // end of line type
        }; // end of foreach

        if ($item !== '') {
            $html .= '  <li>' . self::renderInline($item) . "</li>\n";
        }; // end of last item

        $html .= "</{$tag}>\n";
        return $html;
    } // end of renderList

    // ── Inline rendering ──────────────────────────────────────────────────────

    private static function renderInline(string $text): string {
        // Two-pass tokenization approach for safe inline rendering:
        // 1. Extract all known inline patterns into placeholder tokens
        // 2. Escape the entire remaining string with htmlspecialchars()
        // 3. Restore tokens (which contain already-safe HTML)
        // This guarantees everything outside recognized patterns is escaped.

        $tokens     = [];
        $tokenIndex = 0;

        $tokenize = static function (string $html) use (&$tokens, &$tokenIndex): string {
            $placeholder = "\x00TOKEN{$tokenIndex}\x00";
            $tokens[$placeholder] = $html;
            $tokenIndex++;
            return $placeholder;
        }; // end of $tokenize

        // Links [text](url) — validate URL, block non-http(s)
        $text = preg_replace_callback(
            '/\[([^\]]+)\]\(([^)]+)\)/',
            static function (array $m) use ($tokenize): string {
                $label = $m[1];
                $href  = filter_var(trim($m[2]), FILTER_VALIDATE_URL);
                if ($href === false) { return $m[0]; }
                $scheme = strtolower((string) parse_url($href, PHP_URL_SCHEME));
                if (!in_array($scheme, ['http', 'https'], true)) { return $m[0]; }
                $safeLabel = htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $safeHref  = htmlspecialchars($href, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                return $tokenize("<a href=\"{$safeHref}\">{$safeLabel}</a>");
            },
            $text
        ) ?? $text;

        // Inline code — extract and replace with token
        $text = preg_replace_callback(
            '/`([^`]+)`/',
            static function (array $m) use ($tokenize): string {
                $safe = htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                return $tokenize("<code>{$safe}</code>");
            },
            $text
        ) ?? $text;

        // Strikethrough ~~text~~
        $text = preg_replace_callback(
            '/~~(.+?)~~/',
            static function (array $m) use ($tokenize): string {
                $safe = htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                return $tokenize("<s>{$safe}</s>");
            },
            $text
        ) ?? $text;

        // Bold **text** or __text__
        $text = preg_replace_callback(
            '/\*\*(.+?)\*\*|__(.+?)__/',
            static function (array $m) use ($tokenize): string {
                $content = $m[1] !== '' ? $m[1] : $m[2];
                $safe = htmlspecialchars($content, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                return $tokenize("<strong>{$safe}</strong>");
            },
            $text
        ) ?? $text;

        // Italic *text* or _text_
        $text = preg_replace_callback(
            '/(?<!\*)\*(?!\*)(.+?)(?<!\*)\*(?!\*)/',
            static function (array $m) use ($tokenize): string {
                $safe = htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                return $tokenize("<em>{$safe}</em>");
            },
            $text
        ) ?? $text;
        $text = preg_replace_callback(
            '/(?<!_)_(?!_)(.+?)(?<!_)_(?!_)/',
            static function (array $m) use ($tokenize): string {
                $safe = htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                return $tokenize("<em>{$safe}</em>");
            },
            $text
        ) ?? $text;

        // Escape everything remaining (plain text between tokens)
        $text = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        // Restore all tokens
        return str_replace(array_keys($tokens), array_values($tokens), $text);
    } // end of renderInline

}; // end of Markdown
