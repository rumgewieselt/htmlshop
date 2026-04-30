<?php
declare(strict_types=1);

/**
 * Toml — minimal TOML parser covering the subset used in product.toml files.
 *
 * Supports:
 *  - Key/value pairs (string, integer, float, boolean)
 *  - Quoted keys ("S-Natural" = 12)
 *  - Inline arrays (options = ["XS", "S", "M"])
 *  - Standard tables ([product], [pricing.EUR])
 *  - Array of tables ([[variants]])
 *  - Inline # comments
 *
 * Does NOT support: multi-line strings, datetime, inline tables, dotted keys in
 * key-value position. These are not needed for the product file format.
 */
class Toml {

    public static function parseFile(string $path): array {
        if (!file_exists($path)) {
            throw new RuntimeException("TOML file not found: {$path}");
        }; // end of file check
        return self::parse((string) file_get_contents($path));
    } // end of parseFile

    public static function parse(string $content): array {
        $result          = [];
        $currentPath     = [];        // current table path (array of segments)
        $arrayTableKeys  = [];        // tracks which paths are array-of-tables

        $lines = explode("\n", str_replace("\r\n", "\n", $content));

        foreach ($lines as $line) {
            $line = rtrim($line);

            // Strip inline comment and empty lines
            $line = self::stripComment($line);
            $line = rtrim($line);
            if ($line === '') {
                continue;
            }; // end of empty skip

            // ── Array of tables: [[key.path]] ─────────────────────────────────
            if (preg_match('/^\[\[([^\[\]]+)\]\]$/', trim($line), $m)) {
                $path = self::splitDotted(trim($m[1]));
                $key  = implode('.', $path);
                $arrayTableKeys[$key] = true;
                $currentPath = $path;
                self::appendArrayTable($result, $path);
                continue;
            }; // end of array-of-tables

            // ── Standard table: [key.path] ────────────────────────────────────
            if (preg_match('/^\[([^\[\]]+)\]$/', trim($line), $m)) {
                $currentPath = self::splitDotted(trim($m[1]));
                self::ensurePath($result, $currentPath, $arrayTableKeys);
                continue;
            }; // end of standard table

            // ── Key = value ───────────────────────────────────────────────────
            // Key may be bare (word chars) or quoted ("S-Natural")
            if (preg_match('/^(?:"([^"]+)"|\'([^\']+)\'|([A-Za-z0-9_\-]+))\s*=\s*(.+)$/', trim($line), $m)) {
                $key   = $m[1] !== '' ? $m[1] : ($m[2] !== '' ? $m[2] : $m[3]);
                $value = self::parseValue(trim($m[4]));
                self::setAtPath($result, $currentPath, $arrayTableKeys, $key, $value);
                continue;
            }; // end of key=value
        }; // end of foreach lines

        return $result;
    } // end of parse

    // ── Private helpers ───────────────────────────────────────────────────────

    private static function splitDotted(string $path): array {
        return array_map('trim', explode('.', $path));
    } // end of splitDotted

    /** Remove trailing inline comment, respecting quoted strings. */
    private static function stripComment(string $line): string {
        $inStr    = false;
        $strChar  = '';
        $len      = strlen($line);
        for ($i = 0; $i < $len; $i++) {
            $c = $line[$i];
            if (!$inStr && ($c === '"' || $c === "'")) {
                $inStr   = true;
                $strChar = $c;
            } elseif ($inStr && $c === $strChar && ($i === 0 || $line[$i - 1] !== '\\')) {
                $inStr = false;
            } elseif (!$inStr && $c === '#') {
                return substr($line, 0, $i);
            }; // end of char checks
        }; // end of for
        return $line;
    } // end of stripComment

    private static function parseValue(string $val): mixed {
        if ($val === 'true')  { return true; }
        if ($val === 'false') { return false; }

        // Double-quoted string
        if (strlen($val) >= 2 && $val[0] === '"' && $val[-1] === '"') {
            return stripcslashes(substr($val, 1, -1));
        }; // end of double-quoted

        // Single-quoted string (literal, no escapes)
        if (strlen($val) >= 2 && $val[0] === "'" && $val[-1] === "'") {
            return substr($val, 1, -1);
        }; // end of single-quoted

        // Inline array
        if ($val !== '' && $val[0] === '[') {
            return self::parseInlineArray($val);
        }; // end of inline array

        // Float
        if (preg_match('/^-?\d+\.\d+$/', $val)) {
            return (float) $val;
        }; // end of float

        // Integer
        if (preg_match('/^-?\d+$/', $val)) {
            return (int) $val;
        }; // end of integer

        return $val;
    } // end of parseValue

    private static function parseInlineArray(string $val): array {
        $inner  = trim(substr($val, 1, strrpos($val, ']') - 1));
        if ($inner === '') { return []; }

        $result  = [];
        $current = '';
        $depth   = 0;
        $inStr   = false;
        $strChar = '';
        $len     = strlen($inner);

        for ($i = 0; $i < $len; $i++) {
            $c = $inner[$i];
            if (!$inStr && ($c === '"' || $c === "'")) {
                $inStr   = true;
                $strChar = $c;
                $current .= $c;
            } elseif ($inStr && $c === $strChar) {
                $inStr   = false;
                $current .= $c;
            } elseif (!$inStr && ($c === '[' || $c === '{')) {
                $depth++;
                $current .= $c;
            } elseif (!$inStr && ($c === ']' || $c === '}')) {
                $depth--;
                $current .= $c;
            } elseif (!$inStr && $c === ',' && $depth === 0) {
                $t = trim($current);
                if ($t !== '') { $result[] = self::parseValue($t); }
                $current = '';
            } else {
                $current .= $c;
            }; // end of char switch
        }; // end of for

        $t = trim($current);
        if ($t !== '') { $result[] = self::parseValue($t); }

        return $result;
    } // end of parseInlineArray

    /**
     * Navigate to a path within $result, treating array-of-tables entries by
     * always following the LAST element when an indexed list is encountered.
     */
    private static function &refAtPath(array &$result, array $path, array $arrayTableKeys): mixed {
        $current = &$result;
        foreach ($path as $i => $segment) {
            if (!isset($current[$segment])) {
                $current[$segment] = [];
            }; // end of ensure
            $subPath = implode('.', array_slice($path, 0, $i + 1));
            if (isset($arrayTableKeys[$subPath]) && is_array($current[$segment]) && count($current[$segment]) > 0) {
                // It's an array of tables — navigate to the last element
                $last    = count($current[$segment]) - 1;
                $current = &$current[$segment][$last];
            } else {
                $current = &$current[$segment];
            }; // end of navigation
        }; // end of foreach
        return $current;
    } // end of refAtPath

    /** Append a new empty table to the array-of-tables at $path. */
    private static function appendArrayTable(array &$result, array $path): void {
        $current = &$result;
        $last    = array_pop($path);

        foreach ($path as $i => $segment) {
            if (!isset($current[$segment])) {
                $current[$segment] = [];
            }; // end of ensure
            // If already a list, follow the last element
            if (is_array($current[$segment]) && isset($current[$segment][0]) && is_int(array_key_first($current[$segment]))) {
                $idx     = count($current[$segment]) - 1;
                $current = &$current[$segment][$idx];
            } else {
                $current = &$current[$segment];
            }; // end of navigation
        }; // end of foreach

        if (!isset($current[$last])) {
            $current[$last] = [];
        }; // end of ensure key
        $current[$last][] = [];
    } // end of appendArrayTable

    /** Ensure the nested path exists in $result without clobbering existing data. */
    private static function ensurePath(array &$result, array $path, array $arrayTableKeys): void {
        $current = &$result;
        foreach ($path as $i => $segment) {
            if (!isset($current[$segment])) {
                $current[$segment] = [];
            }; // end of ensure
            $subPath = implode('.', array_slice($path, 0, $i + 1));
            if (isset($arrayTableKeys[$subPath]) && is_array($current[$segment]) && count($current[$segment]) > 0) {
                $last    = count($current[$segment]) - 1;
                $current = &$current[$segment][$last];
            } else {
                $current = &$current[$segment];
            }; // end of navigation
        }; // end of foreach
    } // end of ensurePath

    /** Set a key/value at the current table path. */
    private static function setAtPath(array &$result, array $path, array $arrayTableKeys, string $key, mixed $value): void {
        if (empty($path)) {
            $result[$key] = $value;
            return;
        }; // end of root check
        $ref       = &self::refAtPath($result, $path, $arrayTableKeys);
        $ref[$key] = $value;
    } // end of setAtPath

}; // end of Toml
