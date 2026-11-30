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
 * DotEnv language parser (.env files).
 *
 * Handles parsing of .env configuration files with support for:
 * - Comments (lines starting with #)
 * - export keyword declarations
 * - KEY=value pairs
 * - Variable references (${VAR} and $VAR)
 * - Quoted strings, including multi-line values and shell-style
 *   concatenation such as 'can'\''t'
 * - Boolean/null values
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class DotEnvLanguage implements LanguageInterface
{
    public function getIdentifier(): string
    {
        return 'dotenv';
    }

    public function parse(string $code): ParsedStream
    {
        $tokens = [];
        $position = 0;
        $length = strlen($code);

        while ($position < $length) {
            if ("\n" === $code[$position]) {
                $tokens[] = new ParsedToken("\n", Scope::Whitespace);
                ++$position;

                continue;
            }

            $this->parseLine($code, $position, $tokens);
        }

        return new ParsedStream($tokens);
    }

    /**
     * Parse one line, up to its line feed or the end of the input.
     *
     * A quoted value that is not closed on its line continues on the next ones.
     *
     * @param list<ParsedToken> $tokens
     */
    private function parseLine(string $code, int &$position, array &$tokens): void
    {
        $length = strlen($code);
        $lineStart = true;

        while ($position < $length && "\n" !== $code[$position]) {
            $char = $code[$position];

            if ($this->isBlank($char)) {
                $this->addWhitespace($code, $position, $tokens);

                continue;
            }

            // Comment line
            if ($lineStart && '#' === $char) {
                $tokens[] = new ParsedToken($this->readUntilLineEnd($code, $position), Scope::Comment);

                continue;
            }

            // export keyword before an assignment
            if ($lineStart && 'export' === substr($code, $position, 6) && $position + 6 < $length && $this->isBlank($code[$position + 6])) {
                $tokens[] = new ParsedToken('export', Scope::KeywordDeclaration);
                $position += 6;
                $lineStart = false;

                continue;
            }

            $lineStart = false;

            // Key, then an optional "=" and its value
            if (ctype_alpha($char) || '_' === $char) {
                $keyLength = strspn($code, 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789_', $position);
                $tokens[] = new ParsedToken(substr($code, $position, $keyLength), Scope::Constant);
                $position += $keyLength;
                $this->addWhitespace($code, $position, $tokens);

                if ($position < $length && '=' === $code[$position]) {
                    $tokens[] = new ParsedToken('=', Scope::Operator);
                    ++$position;
                    $this->addWhitespace($code, $position, $tokens);
                    $this->parseValue($code, $position, $tokens);
                }

                continue;
            }

            // Anything else is kept as plain text up to the next blank
            $textLength = strcspn($code, " \t\r\n", $position);
            $tokens[] = new ParsedToken(substr($code, $position, $textLength), Scope::MarkupText);
            $position += $textLength;
        }
    }

    /**
     * Parse a value up to the end of its line.
     *
     * Quoted parts may follow each other, joined by escaped characters, as in
     * the shell: 'can'\''t'. Anything else goes to the unquoted value parser.
     *
     * @param list<ParsedToken> $tokens
     */
    private function parseValue(string $code, int &$position, array &$tokens): void
    {
        $length = strlen($code);
        $afterQuote = false;

        while ($position < $length && "\n" !== $code[$position]) {
            $char = $code[$position];

            if ('"' === $char || "'" === $char) {
                $tokens[] = new ParsedToken($this->readQuoted($code, $position), Scope::String);
                $afterQuote = true;

                continue;
            }

            // Escaped character between two quoted parts
            if ($afterQuote && '\\' === $char && $position + 1 < $length && "\n" !== $code[$position + 1]) {
                $tokens[] = new ParsedToken(substr($code, $position, 2), Scope::String);
                $position += 2;

                continue;
            }

            $this->parseUnquotedValue($code, $position, $tokens);
        }
    }

    /**
     * Read a quoted string starting at its opening quote.
     *
     * Double quotes accept backslash escapes, single quotes keep every character
     * literally. An unclosed string runs to the end of the input.
     */
    private function readQuoted(string $code, int &$position): string
    {
        $length = strlen($code);
        $quote = $code[$position];
        $start = $position;
        ++$position;

        while ($position < $length) {
            $char = $code[$position];
            ++$position;

            if ('\\' === $char && '"' === $quote) {
                ++$position;

                continue;
            }

            if ($quote === $char) {
                break;
            }
        }

        $position = min($position, $length);

        return substr($code, $start, $position - $start);
    }

    /**
     * Parse an unquoted value up to the end of its line.
     *
     * @param list<ParsedToken> $tokens
     */
    private function parseUnquotedValue(string $code, int &$position, array &$tokens): void
    {
        $length = strlen($code);

        while ($position < $length && "\n" !== $code[$position]) {
            $char = $code[$position];

            // Variable reference: ${VAR}
            if ('$' === $char && $position + 1 < $length && '{' === $code[$position + 1]) {
                $closing = strcspn($code, "}\n", $position + 2);
                $end = $position + 2 + $closing;

                if ($end < $length && '}' === $code[$end]) {
                    ++$end;
                }

                $tokens[] = new ParsedToken(substr($code, $position, $end - $position), Scope::Variable);
                $position = $end;

                continue;
            }

            // Variable reference: $VAR (no braces)
            if ('$' === $char && $position + 1 < $length && (ctype_alpha($code[$position + 1]) || '_' === $code[$position + 1])) {
                $nameLength = strspn($code, 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789_', $position + 1);
                $tokens[] = new ParsedToken(substr($code, $position, $nameLength + 1), Scope::Variable);
                $position += $nameLength + 1;

                continue;
            }

            // Boolean and null keywords
            foreach (['true' => Scope::Boolean, 'false' => Scope::Boolean, 'null' => Scope::Null] as $word => $scope) {
                $end = $position + strlen($word);

                if ($word === substr($code, $position, strlen($word)) && ($end >= $length || !ctype_alnum($code[$end]))) {
                    $tokens[] = new ParsedToken($word, $scope);
                    $position = $end;

                    continue 2;
                }
            }

            // Number (integer or float)
            if (ctype_digit($char) || ('.' === $char && $position + 1 < $length && ctype_digit($code[$position + 1]))) {
                $end = $position + strspn($code, '0123456789', $position);

                if ($end + 1 < $length && '.' === $code[$end] && ctype_digit($code[$end + 1])) {
                    $end += 1 + strspn($code, '0123456789', $end + 1);
                }

                $tokens[] = new ParsedToken(substr($code, $position, $end - $position), Scope::Number);
                $position = $end;

                continue;
            }

            // Plain text up to the next "$", always at least one character
            $end = $position + 1 + strcspn($code, "\$\n", $position + 1);
            $tokens[] = new ParsedToken(substr($code, $position, $end - $position), Scope::String);
            $position = $end;
        }
    }

    /**
     * Read the rest of the line, without its line feed.
     */
    private function readUntilLineEnd(string $code, int &$position): string
    {
        $text = substr($code, $position, strcspn($code, "\n", $position));
        $position += strlen($text);

        return $text;
    }

    /**
     * Add the spaces, tabs and carriage returns at the position as one token.
     *
     * @param list<ParsedToken> $tokens
     */
    private function addWhitespace(string $code, int &$position, array &$tokens): void
    {
        $blankLength = strspn($code, " \t\r", $position);

        if ($blankLength > 0) {
            $tokens[] = new ParsedToken(substr($code, $position, $blankLength), Scope::Whitespace);
            $position += $blankLength;
        }
    }

    private function isBlank(string $char): bool
    {
        return ' ' === $char || "\t" === $char || "\r" === $char;
    }
}
