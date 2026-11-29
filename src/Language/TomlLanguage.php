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

namespace Alto\Code\Highlight\Language;

use Alto\Code\Highlight\Parser\ParsedStream;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;

/**
 * TOML language parser.
 *
 * Handles TOML v1.0.0 documents (Cargo.toml, pyproject.toml, etc.).
 *
 * Supports:
 * - Comments: # comment
 * - Table headers: [table], [a.b."c"] and arrays of tables: [[products]]
 * - Bare, quoted, and dotted keys: name, "key with spaces", site."google.com"
 * - Basic, literal, multi-line basic, and multi-line literal strings
 * - Integers: decimal with underscores, signs, 0x, 0o, and 0b prefixes
 * - Floats: fractions, exponents, inf, and nan, with optional signs
 * - Booleans: true and false
 * - Offset date-times, local date-times, local dates, and local times
 * - Arrays (multi-line, trailing commas) and inline tables
 *
 * The parser is lenient: invalid input never throws, and every byte of the
 * source is preserved in the returned stream.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class TomlLanguage implements LanguageInterface
{
    private const string DATE_TIME_PATTERN = '/\G\d{4}-\d{2}-\d{2}(?:[Tt ]\d{2}:\d{2}(?::\d{2}(?:\.\d+)?)?(?:[Zz]|[+-]\d{2}:\d{2})?)?/';

    private const string LOCAL_TIME_PATTERN = '/\G\d{2}:\d{2}(?::\d{2}(?:\.\d+)?)?/';

    private const string NUMBER_PATTERN = '/\G(?:[+-]?(?:inf|nan)|0x[0-9A-Fa-f](?:_?[0-9A-Fa-f])*|0o[0-7](?:_?[0-7])*|0b[01](?:_?[01])*|[+-]?\d(?:_?\d)*(?:\.\d(?:_?\d)*)?(?:[eE][+-]?\d(?:_?\d)*)?)/';

    private const string BOOLEAN_PATTERN = '/\G(?:true|false)/';

    /**
     * Characters that end a bare value: whitespace and structural characters.
     */
    private const string VALUE_DELIMITERS = " \t\r\n,[]{}#=\"'";

    private string $code = '';

    private int $position = 0;

    private int $length = 0;

    /**
     * @var list<ParsedToken>
     */
    private array $tokens = [];

    /**
     * Open arrays ("[") and inline tables ("{"), innermost last.
     *
     * @var list<string>
     */
    private array $containers = [];

    private bool $expectKey = true;

    public function getIdentifier(): string
    {
        return 'toml';
    }

    public function parse(string $code): ParsedStream
    {
        $this->code = $code;
        $this->position = 0;
        $this->length = strlen($code);
        $this->tokens = [];
        $this->containers = [];
        $this->expectKey = true;

        while ($this->position < $this->length) {
            $this->parseNext();
        }

        $tokens = $this->tokens;
        $this->tokens = [];
        $this->code = '';

        return new ParsedStream($tokens);
    }

    private function parseNext(): void
    {
        $char = $this->code[$this->position];

        if (' ' === $char || "\t" === $char || "\r" === $char || "\n" === $char) {
            $this->parseWhitespace();

            return;
        }

        if ('#' === $char) {
            $this->emit($this->matchAt('/\G#[^\r\n]*/'), Scope::Comment);

            return;
        }

        if ($this->expectKey && [] === $this->containers && '[' === $char) {
            $this->parseTableHeader();

            return;
        }

        if ($this->expectKey) {
            $this->parseKeyPart($char);

            return;
        }

        $this->parseValuePart($char);
    }

    private function parseWhitespace(): void
    {
        $whitespace = $this->matchAt('/\G[ \t\r\n]+/');

        // A newline outside arrays and inline tables ends the key/value pair.
        if ([] === $this->containers && str_contains($whitespace, "\n")) {
            $this->expectKey = true;
        }

        $this->emit($whitespace, Scope::Whitespace);
    }

    /**
     * Parse a table header ("[a.b]") or an array-of-tables header ("[[a.b]]").
     */
    private function parseTableHeader(): void
    {
        $isArrayOfTables = '[[' === substr($this->code, $this->position, 2);
        $this->emit($isArrayOfTables ? '[[' : '[', Scope::Punctuation);

        while ($this->position < $this->length) {
            $char = $this->code[$this->position];

            if ("\n" === $char || "\r" === $char) {
                return;
            }

            if (']' === $char) {
                $closing = $isArrayOfTables && ']]' === substr($this->code, $this->position, 2) ? ']]' : ']';
                $this->emit($closing, Scope::Punctuation);

                return;
            }

            if (' ' === $char || "\t" === $char) {
                $this->emit($this->matchAt('/\G[ \t]+/'), Scope::Whitespace);
            } elseif ('.' === $char) {
                $this->emit('.', Scope::Punctuation);
            } elseif ('"' === $char || "'" === $char) {
                $this->emit($this->scanSingleLineString($char), Scope::SectionName);
            } else {
                $this->emit($this->matchAt('/\G[^ \t\r\n.\]"\']+/'), Scope::SectionName);
            }
        }
    }

    /**
     * Parse one part of a key: a bare or quoted segment, a dot, or "=".
     */
    private function parseKeyPart(string $char): void
    {
        if ('=' === $char) {
            $this->emit('=', Scope::Operator);
            $this->expectKey = false;

            return;
        }

        if ('.' === $char || ',' === $char || '[' === $char || ']' === $char || '{' === $char) {
            $this->emit($char, Scope::Punctuation);

            return;
        }

        if ('}' === $char) {
            $this->closeContainer();

            return;
        }

        if ('"' === $char || "'" === $char) {
            $this->emit($this->scanSingleLineString($char), Scope::AttributeName);

            return;
        }

        $bareKey = $this->matchAt('/\G[A-Za-z0-9_\-\x80-\xFF]+/');
        if ('' !== $bareKey) {
            $this->emit($bareKey, Scope::AttributeName);

            return;
        }

        $this->emit($this->matchAt('/\G[^ \t\r\n#=.,\[\]{}"\'A-Za-z0-9_\-\x80-\xFF]+/'), Scope::MarkupText);
    }

    /**
     * Parse one part of a value: a literal, a string, or array and inline table punctuation.
     */
    private function parseValuePart(string $char): void
    {
        switch ($char) {
            case '[':
                $this->containers[] = '[';
                $this->emit('[', Scope::Punctuation);

                return;

            case '{':
                $this->containers[] = '{';
                $this->expectKey = true;
                $this->emit('{', Scope::Punctuation);

                return;

            case ']':
            case '}':
                $this->closeContainer();

                return;

            case ',':
                $this->expectKey = '{' === $this->currentContainer();
                $this->emit(',', Scope::Punctuation);

                return;

            case '=':
                $this->emit('=', Scope::Operator);

                return;

            case '"':
                $string = '"""' === substr($this->code, $this->position, 3)
                    ? $this->scanMultiLineString('"""', true)
                    : $this->scanSingleLineString('"');
                $this->emit($string, Scope::String);

                return;

            case "'":
                $string = "'''" === substr($this->code, $this->position, 3)
                    ? $this->scanMultiLineString("'''", false)
                    : $this->scanSingleLineString("'");
                $this->emit($string, Scope::String);

                return;
        }

        $this->parseLiteral();
    }

    /**
     * Parse a date-time, number, or boolean, or an unrecognized bare word.
     */
    private function parseLiteral(): void
    {
        $patterns = [
            self::DATE_TIME_PATTERN => Scope::Number,
            self::LOCAL_TIME_PATTERN => Scope::Number,
            self::NUMBER_PATTERN => Scope::Number,
            self::BOOLEAN_PATTERN => Scope::Boolean,
        ];

        foreach ($patterns as $pattern => $scope) {
            $literal = $this->matchAt($pattern);

            if ('' !== $literal && $this->isValueBoundary($this->position + strlen($literal))) {
                $this->emit($literal, $scope);

                return;
            }
        }

        $word = $this->matchAt('/\G[^' . preg_quote(self::VALUE_DELIMITERS, '/') . ']+/');
        $this->emit($word, Scope::MarkupText);
    }

    private function closeContainer(): void
    {
        $char = $this->code[$this->position];

        if ([] !== $this->containers) {
            array_pop($this->containers);
        }

        $this->expectKey = false;
        $this->emit($char, Scope::Punctuation);
    }

    private function currentContainer(): ?string
    {
        return [] === $this->containers ? null : $this->containers[array_key_last($this->containers)];
    }

    /**
     * Scan a basic ("...") or literal ('...') string that ends on the same line.
     *
     * An unterminated string stops before the line break.
     */
    private function scanSingleLineString(string $quote): string
    {
        $pattern = '"' === $quote
            ? '/\G"(?:[^"\\\\\r\n]|\\\\[^\r\n])*"?/'
            : "/\\G'[^'\\r\\n]*'?/";

        return $this->matchAt($pattern);
    }

    /**
     * Scan a multi-line basic ("""...""") or literal ('''...''') string.
     *
     * Up to two quote characters may directly precede the closing delimiter
     * and belong to the content. An unterminated string runs to the end of input.
     */
    private function scanMultiLineString(string $delimiter, bool $escapes): string
    {
        $quote = $delimiter[0];
        $end = $this->position + 3;

        while ($end < $this->length) {
            $char = $this->code[$end];

            if ($escapes && '\\' === $char) {
                $end += 2;

                continue;
            }

            if ($delimiter === substr($this->code, $end, 3)) {
                $end += 3;

                for ($extra = 0; $extra < 2 && $end < $this->length && $quote === $this->code[$end]; ++$extra) {
                    ++$end;
                }

                return substr($this->code, $this->position, $end - $this->position);
            }

            ++$end;
        }

        return substr($this->code, $this->position);
    }

    private function isValueBoundary(int $offset): bool
    {
        return $offset >= $this->length || str_contains(self::VALUE_DELIMITERS, $this->code[$offset]);
    }

    /**
     * Return the text matched by an anchored pattern at the current position.
     */
    private function matchAt(string $pattern): string
    {
        if (1 !== preg_match($pattern, $this->code, $matches, 0, $this->position)) {
            return '';
        }

        return $matches[0];
    }

    private function emit(string $text, Scope $scope): void
    {
        $this->tokens[] = new ParsedToken($text, $scope);
        $this->position += strlen($text);
    }
}
