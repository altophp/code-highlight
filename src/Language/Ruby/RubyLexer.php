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

namespace Alto\Code\Highlight\Language\Ruby;

/**
 * Ruby Lexer - Pass 1: Tokenization.
 *
 * Converts raw Ruby code into a stream of tokens.
 * Does NOT assign semantic meaning — that's the SemanticParser's job.
 *
 * @internal
 *
 * @final Not declared final to allow test doubles, but treat as final in production code
 *
 * @author Simon André <smn.andre@gmail.com>
 */
class RubyLexer
{
    private const KEYWORDS = [
        '__ENCODING__', '__LINE__', '__FILE__',
        'BEGIN', 'END',
        'alias', 'and', 'begin', 'break', 'case', 'class', 'def',
        'defined?', 'do', 'else', 'elsif', 'end', 'ensure',
        'for', 'if', 'in', 'module', 'next', 'not', 'or',
        'redo', 'rescue', 'retry', 'return', 'self', 'super',
        'then', 'undef', 'unless', 'until', 'when', 'while', 'yield',
    ];

    private const BOOLEAN_LITERALS = ['true', 'false'];

    private const NIL_LITERALS = ['nil'];

    /**
     * Keywords that end a value, so a following `/` divides instead of opening a regex.
     */
    private const VALUE_KEYWORDS = ['self', 'end', '__FILE__', '__LINE__', '__ENCODING__'];

    /**
     * A character literal: `?` and one character or escape, not followed by a word character.
     */
    private const CHARACTER_LITERAL = '/\\G\\?(?:\\\\[MC]-)*(?:\\\\(?:x[0-9a-fA-F]{1,2}|u[0-9a-fA-F]{4}|[0-7]{1,3}|.)|[^\\s\\\\])(?!\\w)/u';

    /**
     * Characters that form a two-character special global variable after `$`: `$!`, `$/`, `$~`.
     */
    private const SPECIAL_GLOBAL_CHARS = '!@&`\'+~=/\\,;.<>_*$?:"';

    /**
     * Tokenize Ruby source code.
     *
     * @return list<RubyToken>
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
                $tokens[] = new RubyToken($ws, RubyTokenType::Whitespace);
                continue;
            }

            // Comment: # to end of line
            if ('#' === $char) {
                $comment = '';
                while ($position < $length && "\n" !== $code[$position]) {
                    $comment .= $code[$position];
                    ++$position;
                }
                $tokens[] = new RubyToken($comment, RubyTokenType::Comment);
                continue;
            }

            // Multi-line comment: =begin ... =end (must be at start of line)
            if ('=' === $char && $position + 5 < $length && 'begin' === substr($code, $position + 1, 5) && (0 === $position || "\n" === $code[$position - 1])) {
                $comment = '';
                while ($position < $length) {
                    // Read until we find =end at start of a line
                    $lineStart = $position;
                    $line = '';
                    while ($position < $length && "\n" !== $code[$position]) {
                        $line .= $code[$position];
                        ++$position;
                    }
                    $comment .= $line;
                    if ($position < $length) {
                        $comment .= "\n";
                        ++$position;
                    }
                    if (str_starts_with($line, '=end')) {
                        break;
                    }
                }
                $tokens[] = new RubyToken($comment, RubyTokenType::Comment);
                continue;
            }

            // Here document: <<IDENTIFIER or <<-IDENTIFIER or <<~IDENTIFIER
            if ('<' === $char && $position + 1 < $length && '<' === $code[$position + 1]) {
                $heredoc = $this->parseHeredoc($code, $position);
                if (null !== $heredoc) {
                    $tokens[] = new RubyToken($heredoc, RubyTokenType::String);
                    continue;
                }
            }

            // Percent literals: %q{}, %Q{}, %w[], %i[], etc.
            if ('%' === $char && $position + 1 < $length && ctype_alpha($code[$position + 1])) {
                $percent = $this->parsePercentLiteral($code, $position);
                if (null !== $percent) {
                    $type = in_array($percent[1], ['s'], true) ? RubyTokenType::Symbol : RubyTokenType::String;
                    $tokens[] = new RubyToken($percent, $type);
                    continue;
                }
            }

            // Double-quoted string "..." (supports interpolation — tokenized as one unit)
            if ('"' === $char) {
                $str = $this->parseString($code, $position, '"');
                $tokens[] = new RubyToken($str, RubyTokenType::String);
                $position += strlen($str);
                continue;
            }

            // Command string `...`
            if ('`' === $char) {
                $str = $this->parseString($code, $position, '`');
                $tokens[] = new RubyToken($str, RubyTokenType::String);
                $position += strlen($str);
                continue;
            }

            // Single-quoted string '...'
            if ('\'' === $char) {
                $str = $this->parseSingleQuotedString($code, $position);
                $tokens[] = new RubyToken($str, RubyTokenType::String);
                $position += strlen($str);
                continue;
            }

            // Symbol: :name, :"...", :'...'
            if (':' === $char && $position + 1 < $length && ':' !== $code[$position + 1]) {
                $symbol = $this->parseSymbol($code, $position);
                if (null !== $symbol) {
                    $tokens[] = new RubyToken($symbol, RubyTokenType::Symbol);
                    continue;
                }
            }

            // Instance variable: @name or @@name
            if ('@' === $char && $position + 1 < $length) {
                if ('@' === $code[$position + 1] && $position + 2 < $length && $this->isIdentifierStart($code[$position + 2])) {
                    // Class variable @@name
                    $var = '@@';
                    $position += 2;
                    while ($position < $length && $this->isIdentifierChar($code[$position])) {
                        $var .= $code[$position];
                        ++$position;
                    }
                    $tokens[] = new RubyToken($var, RubyTokenType::ClassVariable);
                    continue;
                }
                if ($this->isIdentifierStart($code[$position + 1])) {
                    // Instance variable @name
                    $var = '@';
                    ++$position;
                    while ($position < $length && $this->isIdentifierChar($code[$position])) {
                        $var .= $code[$position];
                        ++$position;
                    }
                    $tokens[] = new RubyToken($var, RubyTokenType::InstanceVariable);
                    continue;
                }
            }

            // Global variable: $name, $0, $12, $!, $/, $-w
            if ('$' === $char) {
                $global = $this->parseGlobalVariable($code, $position);
                if (null !== $global) {
                    $tokens[] = new RubyToken($global, RubyTokenType::GlobalVariable);
                    $position += strlen($global);
                    continue;
                }
            }

            // Number
            if (ctype_digit($char)) {
                $number = $this->parseNumber($code, $position);
                $tokens[] = new RubyToken($number, RubyTokenType::Number);
                continue;
            }

            // Regex literal /pattern/flags; an unterminated one falls back to the `/` operator
            if ('/' === $char && $this->isRegexContext($tokens, $code, $position)) {
                $regex = $this->parseRegex($code, $position);
                if (null !== $regex) {
                    $tokens[] = new RubyToken($regex, RubyTokenType::Regex);
                    $position += strlen($regex);
                    continue;
                }
            }

            // Character literal: ?a, ?\n, ?\C-a
            if ('?' === $char && $this->isExpressionStart($tokens) && 1 === preg_match(self::CHARACTER_LITERAL, $code, $match, 0, $position)) {
                $tokens[] = new RubyToken($match[0], RubyTokenType::String);
                $position += strlen($match[0]);
                continue;
            }

            // Identifiers and keywords
            if ($this->isIdentifierStart($char)) {
                $identifier = $this->parseIdentifier($code, $position);
                $type = $this->classifyIdentifier($identifier);
                $tokens[] = new RubyToken($identifier, $type);
                continue;
            }

            // Multi-character operators
            if ($position + 1 < $length) {
                $two = $char . $code[$position + 1];
                if (in_array($two, ['::', '..', '...', '<=', '>=', '==', '!=', '=~', '!~', '&&', '||', '**', '+=', '-=', '*=', '/=', '%=', '**=', '&&=', '||=', '&=', '|=', '^=', '<<=', '>>=', '<<', '>>', '->', '=>', '<=>', '!~'], true)) {
                    // Three-char check
                    if (in_array($two, ['...', '**=', '&&=', '||=', '<<=', '>>='], true)) {
                        // Already 3-char in the list above — handled below
                    }
                    if ($position + 2 < $length) {
                        $three = $two . $code[$position + 2];
                        if (in_array($three, ['...', '**=', '&&=', '||=', '<<=', '>>='], true)) {
                            $tokens[] = new RubyToken($three, RubyTokenType::Operator);
                            $position += 3;
                            continue;
                        }
                    }
                    if (in_array($two, ['..', '::', '<=', '>=', '==', '!=', '=~', '!~', '&&', '||', '**', '+=', '-=', '*=', '/=', '%=', '&=', '|=', '^=', '<<', '>>', '->', '=>', '<=>'], true)) {
                        $tokens[] = new RubyToken($two, RubyTokenType::Operator);
                        $position += 2;
                        continue;
                    }
                }
            }

            // Single-character operators
            if (in_array($char, ['+', '-', '*', '/', '%', '=', '<', '>', '!', '&', '|', '^', '~', '?'], true)) {
                $tokens[] = new RubyToken($char, RubyTokenType::Operator);
                ++$position;
                continue;
            }

            // Punctuation
            if (in_array($char, ['(', ')', '{', '}', '[', ']', ';', ',', '.', ':'], true)) {
                $tokens[] = new RubyToken($char, RubyTokenType::Punctuation);
                ++$position;
                continue;
            }

            // Unknown character: keep it as plain text so the source is never altered
            $tokens[] = new RubyToken($char, RubyTokenType::Text);
            ++$position;
        }

        return $tokens;
    }

    private function parseHeredoc(string $code, int &$position): ?string
    {
        $length = strlen($code);
        $start = $position;
        $prefix = '<<';
        $position += 2;

        // Optional dash or tilde for indented heredoc
        $modifier = '';
        if ($position < $length && ('-' === $code[$position] || '~' === $code[$position])) {
            $modifier = $code[$position];
            ++$position;
        }

        // Optional quoted delimiter
        $quoteChar = null;
        if ($position < $length && ('"' === $code[$position] || '\'' === $code[$position] || '`' === $code[$position])) {
            $quoteChar = $code[$position];
            ++$position;
        }

        // Read delimiter identifier
        $delimiter = '';
        while ($position < $length && (ctype_alnum($code[$position]) || '_' === $code[$position])) {
            $delimiter .= $code[$position];
            ++$position;
        }

        if ('' === $delimiter) {
            $position = $start;

            return null;
        }

        if (null !== $quoteChar && $position < $length && $quoteChar === $code[$position]) {
            ++$position;
        }

        // Read to end of current line (the <<HEREDOC is on that line)
        $heredoc = $prefix . $modifier . ($quoteChar ?? '') . $delimiter . ($quoteChar ?? '');
        while ($position < $length && "\n" !== $code[$position]) {
            $heredoc .= $code[$position];
            ++$position;
        }
        if ($position < $length) {
            $heredoc .= "\n";
            ++$position;
        }

        // Read content lines until we hit the delimiter
        $closing = $delimiter . "\n";
        while ($position < $length) {
            $lineStart = $position;
            $line = '';
            while ($position < $length && "\n" !== $code[$position]) {
                $line .= $code[$position];
                ++$position;
            }
            if ($position < $length) {
                $line .= "\n";
                ++$position;
            }
            $heredoc .= $line;
            $trimmed = ltrim($line);
            if (rtrim($trimmed) === $delimiter) {
                break;
            }
        }

        return $heredoc;
    }

    private function parsePercentLiteral(string $code, int &$position): ?string
    {
        $length = strlen($code);
        $start = $position;
        $literal = '%';
        ++$position;

        $type = '';
        if ($position < $length && ctype_alpha($code[$position])) {
            $type = $code[$position];
            ++$position;
        }

        if ($position >= $length) {
            $position = $start;

            return null;
        }

        $open = $code[$position];
        $close = match ($open) {
            '(' => ')',
            '[' => ']',
            '{' => '}',
            '<' => '>',
            default => $open,
        };
        $literal .= $type . $open;
        ++$position;

        $depth = 1;
        while ($position < $length && $depth > 0) {
            $char = $code[$position];
            if ('\\' === $char && $position + 1 < $length) {
                $literal .= $char . $code[$position + 1];
                $position += 2;
                continue;
            }
            if ($char === $open && $open !== $close) {
                ++$depth;
            } elseif ($char === $close) {
                --$depth;
            }
            $literal .= $char;
            ++$position;
        }

        return $literal;
    }

    private function parseString(string $code, int $position, string $quote): string
    {
        $str = $quote;
        ++$position;
        $length = strlen($code);

        while ($position < $length) {
            $char = $code[$position];
            $str .= $char;

            if ('\\' === $char && $position + 1 < $length) {
                $str .= $code[$position + 1];
                $position += 2;
                continue;
            }

            if ($char === $quote) {
                break;
            }

            ++$position;
        }

        return $str;
    }

    private function parseSingleQuotedString(string $code, int $position): string
    {
        $str = "'";
        ++$position;
        $length = strlen($code);

        while ($position < $length) {
            $char = $code[$position];
            $str .= $char;

            // Only \\ and \' are escape sequences in single-quoted strings
            if ('\\' === $char && $position + 1 < $length && in_array($code[$position + 1], ['\\', "'"], true)) {
                $str .= $code[$position + 1];
                $position += 2;
                continue;
            }

            if ('\'' === $char) {
                break;
            }

            ++$position;
        }

        return $str;
    }

    private function parseSymbol(string $code, int &$position): ?string
    {
        $length = strlen($code);
        $symbol = ':';
        ++$position;

        if ($position >= $length) {
            return null;
        }

        $char = $code[$position];

        // Symbol with quotes: :"..." or :'...'
        if ('"' === $char || '\'' === $char) {
            $inner = $this->parseString($code, $position, $char);
            $symbol .= $inner;
            $position += strlen($inner);

            return $symbol;
        }

        // Symbol with identifier chars
        if (ctype_alpha($char) || '_' === $char) {
            while ($position < $length && (ctype_alnum($code[$position]) || '_' === $code[$position] || '?' === $code[$position] || '!' === $code[$position])) {
                $symbol .= $code[$position];
                ++$position;
                // ? and ! are terminal
                if (in_array($code[$position - 1], ['?', '!'], true)) {
                    break;
                }
            }

            return $symbol;
        }

        // Not a valid symbol — back up
        --$position;

        return null;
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

            return $number;
        }

        // Octal: 0o... or 0...
        if ($position + 1 < $length && '0' === $code[$position] && 'o' === strtolower($code[$position + 1])) {
            $number = substr($code, $position, 2);
            $position += 2;
            while ($position < $length && (($code[$position] >= '0' && $code[$position] <= '7') || '_' === $code[$position])) {
                $number .= $code[$position];
                ++$position;
            }

            return $number;
        }

        // Integer and float
        while ($position < $length && (ctype_digit($code[$position]) || '_' === $code[$position])) {
            $number .= $code[$position];
            ++$position;
        }

        // Float
        if ($position < $length && '.' === $code[$position] && $position + 1 < $length && ctype_digit($code[$position + 1])) {
            $number .= '.';
            ++$position;
            while ($position < $length && (ctype_digit($code[$position]) || '_' === $code[$position])) {
                $number .= $code[$position];
                ++$position;
            }
        }

        // Exponent
        if ($position < $length && 'e' === strtolower($code[$position])) {
            $number .= $code[$position];
            ++$position;
            if ($position < $length && in_array($code[$position], ['+', '-'], true)) {
                $number .= $code[$position];
                ++$position;
            }
            while ($position < $length && ctype_digit($code[$position])) {
                $number .= $code[$position];
                ++$position;
            }
        }

        // Rational/Complex suffix: 5r, 5i, 5ri
        if ($position < $length && in_array($code[$position], ['r', 'i'], true)) {
            $number .= $code[$position];
            ++$position;
            if ($position < $length && 'i' === $code[$position] && 'r' === $code[$position - 1]) {
                $number .= $code[$position];
                ++$position;
            }
        }

        return $number;
    }

    private function parseRegex(string $code, int $position): ?string
    {
        $regex = '/';
        ++$position;
        $length = strlen($code);
        $escaped = false;
        $inCharClass = false;

        while ($position < $length) {
            $char = $code[$position];

            if ($escaped) {
                $regex .= $char;
                $escaped = false;
                ++$position;
                continue;
            }

            if ('\\' === $char) {
                $regex .= $char;
                $escaped = true;
                ++$position;
                continue;
            }

            if ('[' === $char) {
                $inCharClass = true;
                $regex .= $char;
                ++$position;
                continue;
            }

            if (']' === $char && $inCharClass) {
                $inCharClass = false;
                $regex .= $char;
                ++$position;
                continue;
            }

            if ('/' === $char && !$inCharClass) {
                $regex .= $char;
                ++$position;
                // Flags: imxosuenr
                while ($position < $length && preg_match('/[imxosuenr]/', $code[$position])) {
                    $regex .= $code[$position];
                    ++$position;
                }

                return $regex;
            }

            if ("\n" === $char) {
                return null;
            }

            $regex .= $char;
            ++$position;
        }

        return null;
    }

    /**
     * Reads a global variable at $position, or returns null when `$` starts none.
     */
    private function parseGlobalVariable(string $code, int $position): ?string
    {
        $next = $code[$position + 1] ?? '';

        if ('' === $next) {
            return null;
        }

        // Named globals: $stdout, $LOAD_PATH, $_special
        if ($this->isIdentifierStart($next)) {
            $end = $position + 2;
            while ($end < strlen($code) && $this->isIdentifierChar($code[$end])) {
                ++$end;
            }

            return substr($code, $position, $end - $position);
        }

        // Match references and the program name: $0, $1, $12
        if (ctype_digit($next)) {
            $end = $position + 2;
            while ($end < strlen($code) && ctype_digit($code[$end])) {
                ++$end;
            }

            return substr($code, $position, $end - $position);
        }

        // Option variables: $-w, $-0
        if ('-' === $next && $position + 2 < strlen($code) && ctype_alnum($code[$position + 2])) {
            return substr($code, $position, 3);
        }

        // Special globals: $!, $@, $/, $\, $', $", $~
        if (str_contains(self::SPECIAL_GLOBAL_CHARS, $next)) {
            return '$' . $next;
        }

        return null;
    }

    /**
     * Decides whether a `/` at $position opens a regex rather than a division.
     *
     * @param list<RubyToken> $tokens
     */
    private function isRegexContext(array $tokens, string $code, int $position): bool
    {
        if ($this->isExpressionStart($tokens)) {
            return true;
        }

        // Method call with a regex argument: `split /,\s*/`, but `a / b` and `a /= b` divide
        $count = count($tokens);
        $next = $code[$position + 1] ?? ' ';

        return $count >= 2
            && RubyTokenType::Whitespace === $tokens[$count - 1]->type
            && RubyTokenType::Identifier === $tokens[$count - 2]->type
            && !ctype_space($next)
            && '=' !== $next;
    }

    /**
     * Tells whether the next token starts an expression, where `/` opens a regex and `?` a
     * character literal, rather than following a value.
     *
     * @param list<RubyToken> $tokens
     */
    private function isExpressionStart(array $tokens): bool
    {
        $count = count($tokens);
        if (0 === $count) {
            return true;
        }

        $previous = $tokens[$count - 1];
        if (RubyTokenType::Whitespace === $previous->type) {
            // A line break ends the statement
            if (1 === $count || str_contains($previous->text, "\n")) {
                return true;
            }
            $previous = $tokens[$count - 2];
        }

        if (RubyTokenType::Keyword === $previous->type) {
            return !in_array($previous->text, self::VALUE_KEYWORDS, true);
        }

        return in_array($previous->text, ['(', '[', '{', ',', ':', ';'], true)
            || RubyTokenType::Operator === $previous->type
            || RubyTokenType::Comment === $previous->type;
    }

    private function isIdentifierStart(string $char): bool
    {
        return ctype_alpha($char) || '_' === $char || ord($char) >= 0x80;
    }

    private function isIdentifierChar(string $char): bool
    {
        return ctype_alnum($char) || '_' === $char || ord($char) >= 0x80;
    }

    private function parseIdentifier(string $code, int &$position): string
    {
        $identifier = '';
        $length = strlen($code);

        while ($position < $length && $this->isIdentifierChar($code[$position])) {
            $identifier .= $code[$position];
            ++$position;
        }

        // Method names can end with ? or !
        if ($position < $length && in_array($code[$position], ['?', '!'], true)) {
            // But not !=
            if ('!' !== $code[$position] || $position + 1 >= $length || '=' !== $code[$position + 1]) {
                $identifier .= $code[$position];
                ++$position;
            }
        }

        return $identifier;
    }

    private function classifyIdentifier(string $identifier): RubyTokenType
    {
        if (in_array($identifier, self::BOOLEAN_LITERALS, true)) {
            return RubyTokenType::BooleanLiteral;
        }

        if (in_array($identifier, self::NIL_LITERALS, true)) {
            return RubyTokenType::NilLiteral;
        }

        if (in_array($identifier, self::KEYWORDS, true)) {
            return RubyTokenType::Keyword;
        }

        return RubyTokenType::Identifier;
    }
}
