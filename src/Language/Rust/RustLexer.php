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

namespace Alto\Code\Highlight\Language\Rust;

/**
 * Rust Lexer - Pass 1: Tokenization.
 *
 * Converts raw Rust code into a stream of tokens.
 * Does NOT assign semantic meaning — that's the SemanticParser's job.
 *
 * @internal
 *
 * @final Not declared final to allow test doubles, but treat as final in production code
 *
 * @author Simon André <smn.andre@gmail.com>
 */
class RustLexer
{
    private const KEYWORDS = [
        'as', 'async', 'await', 'break', 'const', 'continue', 'crate',
        'dyn', 'else', 'enum', 'extern', 'false', 'fn', 'for', 'if',
        'impl', 'in', 'let', 'loop', 'match', 'mod', 'move', 'mut',
        'pub', 'ref', 'return', 'self', 'Self', 'static', 'struct',
        'super', 'trait', 'true', 'type', 'union', 'unsafe', 'use',
        'where', 'while',
    ];

    private const BOOLEAN_LITERALS = ['true', 'false'];

    /**
     * Tokenize Rust source code.
     *
     * @return list<RustToken>
     */
    public function tokenize(string $code): array
    {
        $tokens = [];
        $position = 0;
        $length = strlen($code);

        while ($position < $length) {
            $char = $code[$position];

            // Whitespace
            if (' ' === $char || "\t" === $char || "\n" === $char || "\r" === $char) {
                $ws = '';
                while ($position < $length && (' ' === $code[$position] || "\t" === $code[$position] || "\n" === $code[$position] || "\r" === $code[$position])) {
                    $ws .= $code[$position];
                    ++$position;
                }
                $tokens[] = new RustToken($ws, RustTokenType::Whitespace);
                continue;
            }

            // Attribute: #[  or  #![
            if ('#' === $char && $position + 1 < $length && '[' === $code[$position + 1]) {
                $tokens[] = new RustToken('#', RustTokenType::Punctuation);
                ++$position;
                continue;
            }
            if ('#' === $char && $position + 2 < $length && '!' === $code[$position + 1] && '[' === $code[$position + 2]) {
                $tokens[] = new RustToken('#!', RustTokenType::Punctuation);
                $position += 2;
                continue;
            }

            // Comments
            if ('/' === $char && $position + 1 < $length) {
                $next = $code[$position + 1];

                // Doc comment ///  or  //!
                if ('/' === $next && $position + 2 < $length && ('/' === $code[$position + 2] || '!' === $code[$position + 2])) {
                    $comment = '//';
                    $position += 2;
                    while ($position < $length && "\n" !== $code[$position]) {
                        $comment .= $code[$position];
                        ++$position;
                    }
                    $tokens[] = new RustToken($comment, RustTokenType::DocComment);
                    continue;
                }

                // Line comment //
                if ('/' === $next) {
                    $comment = '//';
                    $position += 2;
                    while ($position < $length && "\n" !== $code[$position]) {
                        $comment .= $code[$position];
                        ++$position;
                    }
                    $tokens[] = new RustToken($comment, RustTokenType::Comment);
                    continue;
                }

                // Block comment /* */  (may be nested in Rust, but we do simple parsing)
                if ('*' === $next) {
                    $comment = '/*';
                    $position += 2;
                    $depth = 1;
                    while ($position < $length && $depth > 0) {
                        if ($position + 1 < $length && '/' === $code[$position] && '*' === $code[$position + 1]) {
                            $comment .= '/*';
                            $position += 2;
                            ++$depth;
                        } elseif ($position + 1 < $length && '*' === $code[$position] && '/' === $code[$position + 1]) {
                            $comment .= '*/';
                            $position += 2;
                            --$depth;
                        } else {
                            $comment .= $code[$position];
                            ++$position;
                        }
                    }
                    // Determine if doc comment: /** or /*!
                    $type = (strlen($comment) > 3 && ('*' === $comment[2] || '!' === $comment[2]))
                        ? RustTokenType::DocComment
                        : RustTokenType::Comment;
                    $tokens[] = new RustToken($comment, $type);
                    continue;
                }
            }

            // Prefixed literals: b"..." b'x' c"..." and raw r"..." br"..." cr"..." with any number of #
            if ('b' === $char || 'c' === $char || 'r' === $char) {
                $literal = $this->parsePrefixedLiteral($code, $position);
                if (null !== $literal) {
                    $tokens[] = $literal;
                    $position += strlen($literal->text);
                    continue;
                }
            }

            // String literals "..."
            if ('"' === $char) {
                $str = $this->parseQuotedString($code, $position, '"');
                $tokens[] = new RustToken($str, RustTokenType::String);
                $position += strlen($str);
                continue;
            }

            // Lifetime or char literal: starts with '
            if ('\'' === $char) {
                // Char literal: '.' or '\n' etc. — must have closing '
                // Lifetime: 'identifier (no closing quote)
                $result = $this->parseLifetimeOrChar($code, $position);
                $tokens[] = $result;
                $position += strlen($result->text);
                continue;
            }

            // Numbers
            if (ctype_digit($char)) {
                $number = $this->parseNumber($code, $position);
                $tokens[] = new RustToken($number, RustTokenType::Number);
                continue;
            }

            // Identifiers and keywords (including macro detection)
            if ($this->isIdentifierByte($char, false)) {
                $identifier = $this->parseIdentifier($code, $position);

                // Macro invocation: identifier followed by !  (but not !=)
                if ($position < $length && '!' === $code[$position] && ($position + 1 >= $length || '=' !== $code[$position + 1])) {
                    $tokens[] = new RustToken($identifier . '!', RustTokenType::Macro);
                    ++$position;
                    continue;
                }

                $type = $this->classifyIdentifier($identifier);
                $tokens[] = new RustToken($identifier, $type);
                continue;
            }

            // Multi-character operators
            if ($position + 1 < $length) {
                $two = $char . $code[$position + 1];

                if (in_array($two, ['->', '=>', '::', '..', '&&', '||', '==', '!=', '<=', '>=', '+=', '-=', '*=', '/=', '%=', '&=', '|=', '^=', '<<', '>>', '..='], true)) {
                    // Three-char: ..= <<= >>=
                    if (in_array($two, ['..', '<<', '>>'], true) && $position + 2 < $length && '=' === $code[$position + 2]) {
                        $tokens[] = new RustToken($two . '=', RustTokenType::Operator);
                        $position += 3;
                        continue;
                    }
                    $tokens[] = new RustToken($two, RustTokenType::Operator);
                    $position += 2;
                    continue;
                }
            }

            // Single-character operators and punctuation
            if (in_array($char, ['+', '-', '*', '/', '%', '=', '<', '>', '!', '&', '|', '^', '~', '@'], true)) {
                $tokens[] = new RustToken($char, RustTokenType::Operator);
                ++$position;
                continue;
            }

            if (in_array($char, ['(', ')', '{', '}', '[', ']', ';', ',', '.', ':', '?'], true)) {
                $tokens[] = new RustToken($char, RustTokenType::Punctuation);
                ++$position;
                continue;
            }

            // Unknown character: keep it as plain text so the source is never altered
            $tokens[] = new RustToken($char, RustTokenType::Text);
            ++$position;
        }

        return $tokens;
    }

    /**
     * Parse a literal that starts with a b, c or r prefix.
     *
     * Returns null when the prefix letters do not start a literal, so the caller reads them as an
     * identifier.
     */
    private function parsePrefixedLiteral(string $code, int $position): ?RustToken
    {
        $length = strlen($code);
        $prefix = $code[$position];
        $next = $position + 1;

        if ('r' !== $prefix && $next < $length && 'r' === $code[$next]) {
            $prefix .= 'r';
            ++$next;
        }

        if (str_ends_with($prefix, 'r')) {
            $end = $this->findRawStringEnd($code, $next);

            return null === $end ? null : new RustToken(substr($code, $position, $end - $position), RustTokenType::RawString);
        }

        if ($next >= $length) {
            return null;
        }

        if ('"' === $code[$next]) {
            return new RustToken($prefix . $this->parseQuotedString($code, $next, '"'), RustTokenType::String);
        }

        if ('b' === $prefix && '\'' === $code[$next]) {
            $end = $this->findCharLiteralEnd($code, $next);

            return null === $end ? null : new RustToken(substr($code, $position, $end - $position), RustTokenType::Char);
        }

        return null;
    }

    /**
     * Find the end of a raw string body that starts with its optional hashes at $position.
     *
     * Returns null when the hashes are not followed by a double quote. An unclosed raw string ends
     * with the source.
     */
    private function findRawStringEnd(string $code, int $position): ?int
    {
        $length = strlen($code);
        $hashes = strspn($code, '#', $position);
        $quote = $position + $hashes;

        if ($quote >= $length || '"' !== $code[$quote]) {
            return null;
        }

        $closing = '"' . str_repeat('#', $hashes);
        $close = strpos($code, $closing, $quote + 1);

        return false === $close ? $length : $close + strlen($closing);
    }

    /**
     * Find the end of a character literal whose opening quote is at $position.
     *
     * Returns null when the quote does not open a complete character literal.
     */
    private function findCharLiteralEnd(string $code, int $position): ?int
    {
        $length = strlen($code);
        $i = $position + 1;

        if ($i >= $length || '\'' === $code[$i] || "\n" === $code[$i]) {
            return null;
        }

        if ('\\' === $code[$i]) {
            $i = $this->skipEscape($code, $i);
        } else {
            $i += $this->characterLength($code, $i);
        }

        return $i < $length && '\'' === $code[$i] ? $i + 1 : null;
    }

    /**
     * Return the position after the escape sequence whose backslash is at $position.
     */
    private function skipEscape(string $code, int $position): int
    {
        $length = strlen($code);
        $i = $position + 1;

        if ($i >= $length) {
            return $i;
        }

        if ('x' === $code[$i]) {
            return $i + 1 + strspn($code, '0123456789abcdefABCDEF', $i + 1, 2);
        }

        if ('u' === $code[$i] && $i + 1 < $length && '{' === $code[$i + 1]) {
            $close = $i + 2 + strspn($code, '0123456789abcdefABCDEF_', $i + 2);

            return $close < $length && '}' === $code[$close] ? $close + 1 : $close;
        }

        return $i + $this->characterLength($code, $i);
    }

    /**
     * Byte length of the UTF-8 character at $position (1 for an invalid lead byte).
     */
    private function characterLength(string $code, int $position): int
    {
        $byte = ord($code[$position]);
        $length = match (true) {
            $byte < 0xC0 => 1,
            $byte < 0xE0 => 2,
            $byte < 0xF0 => 3,
            $byte < 0xF8 => 4,
            default => 1,
        };

        return min($length, strlen($code) - $position);
    }

    private function parseQuotedString(string $code, int $position, string $quote): string
    {
        $str = $quote;
        ++$position;
        $length = strlen($code);
        $escaped = false;

        while ($position < $length) {
            $char = $code[$position];
            $str .= $char;

            if ($escaped) {
                $escaped = false;
                ++$position;
                continue;
            }

            if ('\\' === $char) {
                $escaped = true;
                ++$position;
                continue;
            }

            if ($char === $quote) {
                break;
            }

            ++$position;
        }

        return $str;
    }

    private function parseLifetimeOrChar(string $code, int $position): RustToken
    {
        $length = strlen($code);

        // Complete char literal: 'x', 'é', '\n', '\x7F', '\u{1F600}'
        $end = $this->findCharLiteralEnd($code, $position);
        if (null !== $end) {
            return new RustToken(substr($code, $position, $end - $position), RustTokenType::Char);
        }

        $next = $position + 1 < $length ? $code[$position + 1] : null;

        // Lifetime or loop label: 'ident
        if (null !== $next && $this->isIdentifierByte($next, false)) {
            $nameEnd = $position + 1;

            return new RustToken("'" . $this->parseIdentifier($code, $nameEnd), RustTokenType::Lifetime);
        }

        // Unclosed escaped char: keep the quote, the escape, and nothing more
        if ('\\' === $next) {
            return new RustToken(substr($code, $position, $this->skipEscape($code, $position + 1) - $position), RustTokenType::Char);
        }

        return new RustToken("'", RustTokenType::Punctuation);
    }

    private function parseNumber(string $code, int &$position): string
    {
        $number = '';
        $length = strlen($code);

        // Hex: 0x...
        if ($position + 1 < $length && '0' === $code[$position] && 'x' === strtolower($code[$position + 1])) {
            $number = substr($code, $position, 2);
            $position += 2;
            while ($position < $length && (ctype_xdigit($code[$position]) || '_' === $code[$position])) {
                $number .= $code[$position];
                ++$position;
            }
            $number .= $this->parseNumericSuffix($code, $position);

            return $number;
        }

        // Binary: 0b...
        if ($position + 1 < $length && '0' === $code[$position] && 'b' === strtolower($code[$position + 1])) {
            $number = substr($code, $position, 2);
            $position += 2;
            while ($position < $length && in_array($code[$position], ['0', '1', '_'], true)) {
                $number .= $code[$position];
                ++$position;
            }
            $number .= $this->parseNumericSuffix($code, $position);

            return $number;
        }

        // Octal: 0o...
        if ($position + 1 < $length && '0' === $code[$position] && 'o' === strtolower($code[$position + 1])) {
            $number = substr($code, $position, 2);
            $position += 2;
            while ($position < $length && (($code[$position] >= '0' && $code[$position] <= '7') || '_' === $code[$position])) {
                $number .= $code[$position];
                ++$position;
            }
            $number .= $this->parseNumericSuffix($code, $position);

            return $number;
        }

        // Integer and float (decimal)
        while ($position < $length && (ctype_digit($code[$position]) || '_' === $code[$position])) {
            $number .= $code[$position];
            ++$position;
        }

        // Float: decimal part
        if ($position < $length && '.' === $code[$position] && ($position + 1 >= $length || '.' !== $code[$position + 1])) {
            $number .= '.';
            ++$position;
            while ($position < $length && (ctype_digit($code[$position]) || '_' === $code[$position])) {
                $number .= $code[$position];
                ++$position;
            }
        }

        // Float: exponent
        if ($position < $length && in_array(strtolower($code[$position]), ['e'], true)) {
            $number .= $code[$position];
            ++$position;
            if ($position < $length && in_array($code[$position], ['+', '-'], true)) {
                $number .= $code[$position];
                ++$position;
            }
            while ($position < $length && (ctype_digit($code[$position]) || '_' === $code[$position])) {
                $number .= $code[$position];
                ++$position;
            }
        }

        $number .= $this->parseNumericSuffix($code, $position);

        return $number;
    }

    /**
     * Parse optional numeric type suffix: u8, i32, f64, usize, isize, etc.
     */
    private function parseNumericSuffix(string $code, int &$position): string
    {
        $length = strlen($code);
        if ($position >= $length) {
            return '';
        }

        $suffixes = ['u8', 'u16', 'u32', 'u64', 'u128', 'usize', 'i8', 'i16', 'i32', 'i64', 'i128', 'isize', 'f32', 'f64'];
        foreach ($suffixes as $suffix) {
            $len = strlen($suffix);
            if (substr($code, $position, $len) === $suffix) {
                // Make sure it's not part of a longer identifier
                $after = $position + $len;
                if ($after >= $length || !$this->isIdentifierByte($code[$after])) {
                    $position += $len;

                    return $suffix;
                }
            }
        }

        return '';
    }

    private function parseIdentifier(string $code, int &$position): string
    {
        $identifier = '';
        $length = strlen($code);

        while ($position < $length && $this->isIdentifierByte($code[$position])) {
            $identifier .= $code[$position];
            ++$position;
        }

        return $identifier;
    }

    /**
     * Whether a byte can be part of an identifier.
     *
     * Bytes of multibyte UTF-8 characters always qualify, so a non-ASCII identifier stays in one
     * token whatever the ctype locale.
     */
    private function isIdentifierByte(string $byte, bool $allowDigit = true): bool
    {
        return '_' === $byte || ord($byte) >= 0x80 || ctype_alpha($byte) || ($allowDigit && ctype_digit($byte));
    }

    private function classifyIdentifier(string $identifier): RustTokenType
    {
        if (in_array($identifier, self::BOOLEAN_LITERALS, true)) {
            return RustTokenType::BooleanLiteral;
        }

        if (in_array($identifier, self::KEYWORDS, true)) {
            return RustTokenType::Keyword;
        }

        return RustTokenType::Identifier;
    }
}
