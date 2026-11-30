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

namespace Alto\Code\Highlight\Language\CSharp;

/**
 * C# Lexer - Pass 1: Tokenization.
 *
 * Converts raw C# source code into a stream of typed tokens.
 * Does not assign semantic meaning — that is the SemanticParser's job.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class CSharpLexer
{
    private const array KEYWORDS = [
        'abstract', 'as', 'async', 'await', 'base', 'break', 'case', 'catch',
        'checked', 'class', 'const', 'continue', 'default', 'delegate', 'do',
        'else', 'enum', 'event', 'explicit', 'extern', 'false', 'finally',
        'fixed', 'for', 'foreach', 'goto', 'global', 'if', 'implicit', 'in',
        'interface', 'internal', 'is', 'lock', 'namespace', 'new', 'null',
        'operator', 'out', 'override', 'params', 'partial', 'private',
        'protected', 'public', 'readonly', 'record', 'ref', 'return', 'sealed',
        'sizeof', 'stackalloc', 'static', 'struct', 'switch', 'this', 'throw',
        'true', 'try', 'typeof', 'unchecked', 'unsafe', 'using', 'virtual',
        'volatile', 'while', 'yield', 'nameof', 'where', 'with', 'when',
    ];

    private const array BOOLEAN_LITERALS = ['true', 'false'];

    private const array NULL_LITERALS = ['null'];

    /**
     * Tokenize C# source code.
     *
     * @return list<CSharpToken>
     */
    public function tokenize(string $code): array
    {
        $tokens = [];
        $position = 0;
        $length = strlen($code);

        while ($position < $length) {
            $char = $code[$position];

            // Whitespace (greedy, include newlines)
            if (preg_match('/\s/', $char)) {
                $ws = '';
                while ($position < $length && preg_match('/\s/', $code[$position])) {
                    $ws .= $code[$position++];
                }
                $tokens[] = new CSharpToken($ws, CSharpTokenType::Whitespace);
                continue;
            }

            // Preprocessor directives: # at start of line (with possible whitespace)
            if ('#' === $char) {
                $directive = $this->parseDirective($code, $position);
                $tokens[] = new CSharpToken($directive, CSharpTokenType::Directive);
                $position += strlen($directive);
                continue;
            }

            // Doc comment: ///
            if ($position + 2 < $length && '/' === $char && '/' === $code[$position + 1] && '/' === $code[$position + 2]) {
                $comment = '';
                while ($position < $length && "\n" !== $code[$position]) {
                    $comment .= $code[$position++];
                }
                $tokens[] = new CSharpToken($comment, CSharpTokenType::DocComment);
                continue;
            }

            // Doc comment block: /** ... */
            if ($position + 2 < $length && '/' === $char && '*' === $code[$position + 1] && '*' === $code[$position + 2] && ($position + 3 >= $length || ' ' === $code[$position + 3] || '*' === $code[$position + 3])) {
                $comment = $this->parseBlockComment($code, $position);
                $tokens[] = new CSharpToken($comment, CSharpTokenType::DocComment);
                $position += strlen($comment);
                continue;
            }

            // Line comment: //
            if ('/' === $char && $position + 1 < $length && '/' === $code[$position + 1]) {
                $comment = '';
                while ($position < $length && "\n" !== $code[$position]) {
                    $comment .= $code[$position++];
                }
                $tokens[] = new CSharpToken($comment, CSharpTokenType::Comment);
                continue;
            }

            // Block comment: /* ... */
            if ('/' === $char && $position + 1 < $length && '*' === $code[$position + 1]) {
                $comment = $this->parseBlockComment($code, $position);
                $tokens[] = new CSharpToken($comment, CSharpTokenType::Comment);
                $position += strlen($comment);
                continue;
            }

            // Attribute: [
            if ('[' === $char) {
                $tokens[] = new CSharpToken('[', CSharpTokenType::Punctuation);
                ++$position;
                continue;
            }

            // Attribute closing: ]
            if (']' === $char) {
                $tokens[] = new CSharpToken(']', CSharpTokenType::Punctuation);
                ++$position;
                continue;
            }

            // String literals: "...", @"...", $"...", $@"...", @$"...", """...""", $$"""..."""
            if ('"' === $char || '@' === $char || '$' === $char) {
                $literal = $this->parseStringLiteral($code, $position);
                if (null !== $literal) {
                    $tokens[] = new CSharpToken($literal[0], $literal[1]);
                    $position += strlen($literal[0]);
                    continue;
                }
            }

            // Verbatim identifier: @class, @event
            if ('@' === $char && $position + 1 < $length && preg_match('/[a-zA-Z_\x80-\xff]/', $code[$position + 1])) {
                $identifier = '@' . $this->parseIdentifier($code, $position + 1);
                $tokens[] = new CSharpToken($identifier, CSharpTokenType::Identifier);
                $position += strlen($identifier);
                continue;
            }

            // Char literal: '...'
            if ("'" === $char) {
                $string = $this->parseCharLiteral($code, $position);
                $tokens[] = new CSharpToken($string, CSharpTokenType::String);
                $position += strlen($string);
                continue;
            }

            // Number
            if (ctype_digit($char) || ('.' === $char && $position + 1 < $length && ctype_digit($code[$position + 1]))) {
                $number = $this->parseNumber($code, $position);
                $tokens[] = new CSharpToken($number, CSharpTokenType::Number);
                $position += strlen($number);
                continue;
            }

            // Two-character operators
            if ($position + 1 < $length) {
                $two = substr($code, $position, 2);
                if (in_array($two, ['++', '--', '==', '!=', '<=', '>=', '&&', '||', '??', '?.', '=>', '->', '::', '+=', '-=', '*=', '/=', '%=', '&=', '|=', '^=', '<<=', '>>=', '??=', '<<', '>>'], true)) {
                    $tokens[] = new CSharpToken($two, CSharpTokenType::Operator);
                    $position += 2;
                    continue;
                }
            }

            // Single-character operators
            if (preg_match('/[+\-*\/%=<>!&|^~?.]/', $char)) {
                $tokens[] = new CSharpToken($char, CSharpTokenType::Operator);
                ++$position;
                continue;
            }

            // Punctuation
            if (preg_match('/[(){};,:]/', $char)) {
                $tokens[] = new CSharpToken($char, CSharpTokenType::Punctuation);
                ++$position;
                continue;
            }

            // Identifier or keyword, including Unicode letters
            if (preg_match('/[a-zA-Z_\x80-\xff]/', $char)) {
                $identifier = $this->parseIdentifier($code, $position);
                $type = $this->classifyIdentifier($identifier);
                $tokens[] = new CSharpToken($identifier, $type);
                $position += strlen($identifier);
                continue;
            }

            // Unknown character: keep it as plain text so the source is never altered
            $tokens[] = new CSharpToken($char, CSharpTokenType::Text);
            ++$position;
        }

        return $tokens;
    }

    /**
     * Parse identifier: letters, digits, underscore.
     * Pass by value: caller increments position.
     */
    private function parseIdentifier(string $code, int $position): string
    {
        $identifier = '';
        $length = strlen($code);

        while ($position < $length && preg_match('/[a-zA-Z0-9_\x80-\xff]/', $code[$position])) {
            $identifier .= $code[$position++];
        }

        return $identifier;
    }

    /**
     * Parse a string literal of any form at $position, or return null when none starts there.
     *
     * Handles the "@" (verbatim) and "$" (interpolated) prefixes in either order, and raw
     * literals delimited by three or more quotes, optionally prefixed by one or more "$".
     * Pass by value: caller increments position.
     *
     * @return array{string, CSharpTokenType}|null
     */
    private function parseStringLiteral(string $code, int $position): ?array
    {
        $start = $position;
        $verbatim = false;
        $dollars = 0;

        if ('@' === ($code[$position] ?? '')) {
            $verbatim = true;
            ++$position;
            if ('$' === ($code[$position] ?? '')) {
                $dollars = 1;
                ++$position;
            }
        } else {
            $dollars = strspn($code, '$', $position);
            $position += $dollars;
            if (1 === $dollars && '@' === ($code[$position] ?? '')) {
                $verbatim = true;
                ++$position;
            }
        }

        if ('"' !== ($code[$position] ?? '')) {
            return null;
        }

        $quotes = strspn($code, '"', $position);
        if (!$verbatim && $quotes >= 3) {
            // Raw string: the first run of as many quotes closes it
            $close = strpos($code, str_repeat('"', $quotes), $position + $quotes);
            $end = false === $close ? strlen($code) : $close + $quotes;
        } else {
            $end = $this->findQuotedStringEnd($code, $position + 1, $verbatim, $dollars > 0);
        }

        $type = match (true) {
            $dollars > 0 => CSharpTokenType::Interpolation,
            $verbatim => CSharpTokenType::VerbatimString,
            default => CSharpTokenType::String,
        };

        return [substr($code, $start, $end - $start), $type];
    }

    /**
     * Return the offset after the closing quote of a quoted string whose content starts at
     * $position, or the end of the code when the string is not closed.
     *
     * Verbatim strings double their quotes and have no escapes; regular strings use
     * backslash escapes. In interpolated strings, "{{" and "}}" are literal braces and a
     * single "{" opens a hole that may contain nested braces, strings, and characters.
     */
    private function findQuotedStringEnd(string $code, int $position, bool $verbatim, bool $interpolated): int
    {
        $length = strlen($code);

        while ($position < $length) {
            $char = $code[$position];

            if ('\\' === $char && !$verbatim) {
                $position += 2;
                continue;
            }

            if ('"' === $char) {
                if ($verbatim && '"' === ($code[$position + 1] ?? '')) {
                    $position += 2;
                    continue;
                }

                return $position + 1;
            }

            if ($interpolated && ('{' === $char || '}' === $char)) {
                if ($char === ($code[$position + 1] ?? '')) {
                    $position += 2;
                    continue;
                }
                if ('{' === $char) {
                    $position = $this->skipInterpolationHole($code, $position + 1);
                    continue;
                }
            }

            ++$position;
        }

        return $length;
    }

    /**
     * Return the offset after the "}" that closes an interpolation hole whose expression
     * starts at $position, skipping nested braces, strings, and character literals.
     */
    private function skipInterpolationHole(string $code, int $position): int
    {
        $length = strlen($code);
        $depth = 1;

        while ($position < $length) {
            $char = $code[$position];

            if ('"' === $char || '@' === $char || '$' === $char) {
                $literal = $this->parseStringLiteral($code, $position);
                if (null !== $literal) {
                    $position += strlen($literal[0]);
                    continue;
                }
            }

            if ("'" === $char) {
                $position += strlen($this->parseCharLiteral($code, $position));
                continue;
            }

            if ('{' === $char) {
                ++$depth;
            } elseif ('}' === $char && 0 === --$depth) {
                return $position + 1;
            }

            ++$position;
        }

        return $length;
    }

    /**
     * Parse char literal: '...' (single character).
     * Pass by value: caller increments position.
     */
    private function parseCharLiteral(string $code, int $position): string
    {
        $char_lit = "'";
        ++$position;
        $length = strlen($code);
        $escaped = false;

        while ($position < $length) {
            $c = $code[$position];
            $char_lit .= $c;

            if ($escaped) {
                $escaped = false;
                ++$position;
                continue;
            }

            if ('\\' === $c) {
                $escaped = true;
                ++$position;
                continue;
            }

            if ("'" === $c) {
                ++$position;
                break;
            }

            ++$position;
        }

        return $char_lit;
    }

    /**
     * Parse a number: decimal, hex (0x), binary (0b), with optional _ separator.
     * Pass by value: caller increments position.
     */
    private function parseNumber(string $code, int $position): string
    {
        $number = '';
        $length = strlen($code);

        // Check for hex (0x) or binary (0b)
        if ('0' === $code[$position] && $position + 1 < $length) {
            if ('x' === $code[$position + 1] || 'X' === $code[$position + 1]) {
                // Hex number
                $number = substr($code, $position, 2);
                $position += 2;
                while ($position < $length && (ctype_xdigit($code[$position]) || '_' === $code[$position])) {
                    $number .= $code[$position++];
                }

                return $number;
            } elseif ('b' === $code[$position + 1] || 'B' === $code[$position + 1]) {
                // Binary number
                $number = substr($code, $position, 2);
                $position += 2;
                while ($position < $length && ('0' === $code[$position] || '1' === $code[$position] || '_' === $code[$position])) {
                    $number .= $code[$position++];
                }

                return $number;
            }
        }

        // Decimal or float
        while ($position < $length && (ctype_digit($code[$position]) || '_' === $code[$position])) {
            $number .= $code[$position++];
        }

        // Decimal point
        if ($position < $length && '.' === $code[$position]) {
            $number .= $code[$position++];
            while ($position < $length && (ctype_digit($code[$position]) || '_' === $code[$position])) {
                $number .= $code[$position++];
            }
        }

        // Exponent
        if ($position < $length && ('e' === $code[$position] || 'E' === $code[$position])) {
            $number .= $code[$position++];
            if ($position < $length && ('+' === $code[$position] || '-' === $code[$position])) {
                $number .= $code[$position++];
            }
            while ($position < $length && ctype_digit($code[$position])) {
                $number .= $code[$position++];
            }
        }

        // Suffix (f, F, d, D, m, M, l, L, ul, UL, etc.)
        while ($position < $length && preg_match('/[fFdDmMlLuU]/', $code[$position])) {
            $number .= $code[$position++];
        }

        return $number;
    }

    /**
     * Parse a preprocessor directive (entire line starting with #).
     * Pass by value: caller increments position.
     */
    private function parseDirective(string $code, int $position): string
    {
        $directive = '';
        $length = strlen($code);

        while ($position < $length && "\n" !== $code[$position]) {
            $directive .= $code[$position++];
        }

        return $directive;
    }

    /**
     * Parse a block comment: slash-star to star-slash or slash-star-star to star-slash.
     * Pass by value: caller increments position.
     */
    private function parseBlockComment(string $code, int $position): string
    {
        $comment = '';
        $length = strlen($code);

        // Read /* or /**
        $comment .= $code[$position++];  // /
        $comment .= $code[$position++];  // *
        if ($position < $length && '*' === $code[$position]) {
            $comment .= $code[$position++];  // second *
        }

        // Read until */
        while ($position < $length - 1) {
            if ('*' === $code[$position] && '/' === $code[$position + 1]) {
                $comment .= '*';
                $comment .= '/';
                $position += 2;
                break;
            }
            $comment .= $code[$position++];
        }

        // Handle end of code
        if ($position < $length) {
            $comment .= $code[$position++];
        }

        return $comment;
    }

    /**
     * Classify an identifier as keyword, boolean, null, or generic identifier.
     */
    private function classifyIdentifier(string $text): CSharpTokenType
    {
        if (in_array($text, self::BOOLEAN_LITERALS, true)) {
            return CSharpTokenType::BooleanLiteral;
        }

        if (in_array($text, self::NULL_LITERALS, true)) {
            return CSharpTokenType::NullLiteral;
        }

        if (in_array($text, self::KEYWORDS, true)) {
            return CSharpTokenType::Keyword;
        }

        return CSharpTokenType::Identifier;
    }
}
