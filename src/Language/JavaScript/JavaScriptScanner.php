<?php

declare(strict_types=1);

/*
 * This file is part of the ALTO library.
 *
 * © 2026-present Simon André
 *
 * For full copyright and license information, please see
 * the LICENSE file distributed with this source code.
 */

namespace Alto\Code\Highlight\Language\JavaScript;

/**
 * Lexical rules shared by the JavaScript and TypeScript parsers: identifiers,
 * hashbang lines, UTF-8 characters and function expressions.
 *
 * Identifiers follow ECMAScript: a start character is a letter of ID_Start, "$",
 * "_" or a "\u" escape of one; the following characters may also be ID_Continue,
 * ZWNJ or ZWJ. ID_Start and ID_Continue are built from general categories,
 * because the Boolean properties need PCRE2 10.40 or later.
 *
 * All positions and lengths are in bytes.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class JavaScriptScanner
{
    /**
     * ID_Start: letters, letter numbers and Other_ID_Start, without U+2E2F (Pattern_Syntax).
     */
    private const string ID_START = '/^(?!\x{2E2F})[\p{L}\p{Nl}\x{1885}\x{1886}\x{2118}\x{212E}\x{309B}\x{309C}]$/u';

    /**
     * ID_Continue plus ZWNJ and ZWJ: ID_Start, marks, decimal digits, connector
     * punctuation and Other_ID_Continue.
     */
    private const string ID_CONTINUE = '/^(?!\x{2E2F})[\p{L}\p{Nl}\p{Mn}\p{Mc}\p{Nd}\p{Pc}\x{1885}\x{1886}\x{2118}\x{212E}\x{309B}\x{309C}\x{00B7}\x{0387}\x{1369}-\x{1371}\x{19DA}\x{200C}\x{200D}\x{30FB}\x{FF65}]$/u';

    /**
     * Whitespace and line terminators outside ASCII: space separators, U+FEFF,
     * U+2028 and U+2029.
     */
    private const string WHITESPACE = '/^[\p{Zs}\x{FEFF}\x{2028}\x{2029}]$/u';

    /**
     * Length of the identifier starting at $position, or 0 when none starts there.
     */
    public static function identifierLength(string $code, int $position): int
    {
        $start = $position;
        $length = strlen($code);

        while ($position < $length) {
            $characterLength = self::identifierCharacterLength($code, $position, $position === $start);
            if (0 === $characterLength) {
                break;
            }

            $position += $characterLength;
        }

        return $position - $start;
    }

    /**
     * Length of the hashbang line ("#!" up to the line break) that starts the
     * source, or 0. A hashbang is only valid at the very beginning.
     */
    public static function hashbangLength(string $code): int
    {
        if (!str_starts_with($code, '#!')) {
            return 0;
        }

        return strcspn($code, "\r\n");
    }

    /**
     * Length of the UTF-8 character at $position: 1 for ASCII and for a byte that
     * does not start a valid sequence, so that no character is ever split.
     */
    public static function characterLength(string $code, int $position): int
    {
        $byte = ord($code[$position]);

        $expected = match (true) {
            $byte >= 0xC2 && $byte <= 0xDF => 2,
            $byte >= 0xE0 && $byte <= 0xEF => 3,
            $byte >= 0xF0 && $byte <= 0xF4 => 4,
            default => 1,
        };

        if (1 === $expected) {
            return 1;
        }

        $sequence = substr($code, $position, $expected);

        return strlen($sequence) === $expected && mb_check_encoding($sequence, 'UTF-8') ? $expected : 1;
    }

    /**
     * Whether "= <function expression>" follows $position, after optional whitespace:
     * the name before it is bound to a function ("const add = (a, b) => a + b").
     */
    public static function isFunctionAssignment(string $code, int $position): bool
    {
        if (1 !== preg_match('/\G\s*=(?![=>])/', $code, $matches, 0, $position)) {
            return false;
        }

        return self::isFunctionExpression($code, $position + strlen($matches[0]));
    }

    /**
     * Whether a function expression starts at $position, after optional whitespace:
     * "function", "async function", or an arrow function ("x =>", "async (a, b) =>",
     * "<T>(value: T): T =>"), with an optional return type before the arrow.
     */
    public static function isFunctionExpression(string $code, int $position): bool
    {
        if (1 === preg_match('/\G\s*(?:async\s+)?(?:function\b|[A-Za-z_$][\w$]*\s*=>)/', $code, $matches, 0, $position)) {
            return true;
        }

        if (1 === preg_match('/\G\s*(?:async\s*)?/', $code, $matches, 0, $position)) {
            $position += strlen($matches[0]);
        }

        if ('<' === ($code[$position] ?? '')) {
            $position = self::skipBracketed($code, $position, '<', '>');
            if (null === $position) {
                return false;
            }

            $position += strspn($code, " \t\r\n", $position);
        }

        if ('(' !== ($code[$position] ?? '')) {
            return false;
        }

        $position = self::skipBracketed($code, $position, '(', ')');

        return null !== $position
            && 1 === preg_match('/\G\s*(?::[\w$\s.<>,|&\[\]?\'"]*)?=>/', $code, $matches, 0, $position);
    }

    /**
     * Whether a character outside ASCII is JavaScript whitespace or a line terminator.
     */
    public static function isUnicodeWhitespace(string $character): bool
    {
        return 1 === preg_match(self::WHITESPACE, $character);
    }

    /**
     * Position after the bracket that closes the one at $position, skipping quoted
     * strings and the ">" of an arrow, or null when the source ends first.
     */
    private static function skipBracketed(string $code, int $position, string $open, string $close): ?int
    {
        $length = strlen($code);
        $depth = 0;

        for ($i = $position; $i < $length; ++$i) {
            $char = $code[$i];

            if ('"' === $char || "'" === $char || '`' === $char) {
                $end = $i + 1;
                while ($end < $length && $char !== $code[$end]) {
                    $end += '\\' === $code[$end] ? 2 : 1;
                }
                $i = $end;

                continue;
            }

            if ($open === $char) {
                ++$depth;
            } elseif ($close === $char && ('>' !== $char || '=' !== $code[$i - 1]) && 0 === --$depth) {
                return $i + 1;
            }
        }

        return null;
    }

    private static function identifierCharacterLength(string $code, int $position, bool $first): int
    {
        $byte = $code[$position];

        if ('\\' === $byte) {
            return self::unicodeEscapeLength($code, $position, $first);
        }

        if (ord($byte) < 0x80) {
            return self::isAsciiIdentifierCharacter($byte, $first) ? 1 : 0;
        }

        $characterLength = self::characterLength($code, $position);
        if (1 === $characterLength) {
            return 0;
        }

        return self::isUnicodeIdentifierCharacter(substr($code, $position, $characterLength), $first) ? $characterLength : 0;
    }

    /**
     * "\uXXXX" or "\u{X...}" escaping a valid identifier character.
     */
    private static function unicodeEscapeLength(string $code, int $position, bool $first): int
    {
        if (1 !== preg_match('/\G\\\u(?:([0-9a-fA-F]{4})|\{([0-9a-fA-F]{1,6})\})/', $code, $matches, 0, $position)) {
            return 0;
        }

        $codePoint = (int) hexdec('' !== $matches[1] ? $matches[1] : $matches[2]);
        $character = $codePoint <= 0x10FFFF ? mb_chr($codePoint, 'UTF-8') : false;
        if (false === $character) {
            return 0;
        }

        $valid = $codePoint < 0x80
            ? self::isAsciiIdentifierCharacter($character, $first)
            : self::isUnicodeIdentifierCharacter($character, $first);

        return $valid ? strlen($matches[0]) : 0;
    }

    private static function isAsciiIdentifierCharacter(string $character, bool $first): bool
    {
        return '$' === $character
            || '_' === $character
            || ctype_alpha($character)
            || (!$first && ctype_digit($character));
    }

    private static function isUnicodeIdentifierCharacter(string $character, bool $first): bool
    {
        return 1 === preg_match($first ? self::ID_START : self::ID_CONTINUE, $character);
    }
}
