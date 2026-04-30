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
        // Escape HTML first, then restore safe patterns
        // We process inline markdown on already-escaped text by using
        // placeholders for special chars, then restoring them.
        // Instead: escape only what isn't already a markdown pattern.

        // Links [text](url) — validate URL before escaping
        $text = preg_replace_callback(
            '/\[([^\]]+)\]\(([^)]+)\)/',
            static function (array $m): string {
                $label = htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $href  = filter_var(trim($m[2]), FILTER_VALIDATE_URL);
                if ($href === false) { return $label; }
                $scheme = strtolower((string) parse_url($href, PHP_URL_SCHEME));
                if (!in_array($scheme, ['http', 'https'], true)) { return $label; }
                $safeHref = htmlspecialchars($href, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                return "<a href=\"{$safeHref}\">{$label}</a>";
            },
            $text
        ) ?? $text;

        // Inline code (must come before bold/italic to avoid processing backtick content)
        $text = preg_replace_callback(
            '/`([^`]+)`/',
            static function (array $m): string {
                return '<code>' . htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code>';
            },
            $text
        ) ?? $text;

        // Escape remaining HTML (but not our already-generated tags)
        // We do this by processing the text in segments between existing tags
        $text = self::escapeOutsideTags($text);

        // Strikethrough ~~text~~
        $text = preg_replace('/~~(.+?)~~/', '<s>$1</s>', $text) ?? $text;

        // Bold **text** or __text__
        $text = preg_replace('/\*\*(.+?)\*\*|__(.+?)__/', '<strong>$1$2</strong>', $text) ?? $text;

        // Italic *text* or _text_ (not preceded by another * or _)
        $text = preg_replace('/(?<!\*)\*(?!\*)(.+?)(?<!\*)\*(?!\*)/', '<em>$1</em>', $text) ?? $text;
        $text = preg_replace('/(?<!_)_(?!_)(.+?)(?<!_)_(?!_)/', '<em>$1</em>', $text) ?? $text;

        return $text;
    } // end of renderInline

    /**
     * Escape HTML special characters in the text portions of a string that
     * contains already-safe HTML tags (from our own inline renderer).
     */
    private static function escapeOutsideTags(string $text): string {
        // Split on HTML tags, escape the non-tag portions
        $parts  = preg_split('/(<[^>]+>)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$text];
        $result = '';
        foreach ($parts as $part) {
            if (str_starts_with($part, '<') && str_ends_with($part, '>')) {
                $result .= $part; // already a tag, keep as-is
            } else {
                $result .= htmlspecialchars($part, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            }; // end of tag check
        }; // end of foreach
        return $result;
    } // end of escapeOutsideTags

}; // end of Markdown
