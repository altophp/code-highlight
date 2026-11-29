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

namespace Alto\Code\Highlight\Language\C;

/**
 * C and C++ Lexer - Pass 1: Tokenization.
 *
 * Converts raw C or C++ source code into a stream of typed tokens. The
 * dialect enables raw strings and user-defined literal suffixes for C++.
 * Every byte of the input belongs to exactly one token.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class CLexer
{
    /**
     * Directives followed by a header name between angle brackets.
     */
    private const array INCLUDE_DIRECTIVES = ['include', 'include_next', 'import', 'embed'];

    /**
     * Operators whose argument may be a header name between angle brackets.
     */
    private const array HEADER_NAME_OPERATORS = ['__has_include', '__has_include_next', '__has_embed'];

    /**
     * Directives whose first word is a macro name.
     */
    private const array MACRO_NAME_DIRECTIVES = ['define', 'undef', 'ifdef', 'ifndef', 'elifdef', 'elifndef'];

    /**
     * Directives followed by free text.
     */
    private const array MESSAGE_DIRECTIVES = ['error', 'warning'];

    private const array THREE_CHAR_OPERATORS = ['<<=', '>>=', '<=>', '->*', '...'];

    private const array TWO_CHAR_OPERATORS = [
        '->', '++', '--', '<<', '>>', '<=', '>=', '==', '!=', '&&', '||',
        '+=', '-=', '*=', '/=', '%=', '&=', '|=', '^=', '::', '.*', '##',
    ];

    private const string STRING_BODY = '(?:[^"\\\\\n]|\\\\(?:\r?\n|.)?)*';

    private const string CHAR_BODY = "(?:[^'\\\\\\n]|\\\\(?:\\r?\\n|.)?)*";

    public function __construct(
        private readonly CDialect $dialect = CDialect::C,
    ) {}

    /**
     * Tokenize C or C++ source code.
     *
     * @return list<CToken>
     */
    public function tokenize(string $code): array
    {
        $tokens = [];
        $position = 0;
        $length = strlen($code);
        $atLineStart = true;
        $directive = null;
        $directiveWords = 0;
        $attributeDepth = -1;
        $previousTexts = [null, null];

        while ($position < $length) {
            $char = $code[$position];

            // Whitespace (greedy, newlines included). A newline ends a directive.
            if (1 === preg_match('/\G[ \t\r\n\f\v]+/', $code, $match, 0, $position)) {
                $tokens[] = new CToken($match[0], CTokenType::Whitespace);
                $position += strlen($match[0]);
                if (str_contains($match[0], "\n")) {
                    $atLineStart = true;
                    $directive = null;
                }
                continue;
            }

            $token = $this->readComment($code, $position)
                ?? $this->readLineContinuation($code, $position);

            if (null !== $token) {
                $tokens[] = $token;
                $position += strlen($token->text);
                continue;
            }

            // Preprocessor directive: '#' first on its line.
            if ($atLineStart && 1 === preg_match('/\G#[ \t]*([A-Za-z_]\w*)?/', $code, $match, 0, $position)) {
                $tokens[] = new CToken($match[0], CTokenType::Directive);
                $position += strlen($match[0]);
                $directive = $match[1] ?? '';
                $directiveWords = 0;
                $atLineStart = false;

                if (in_array($directive, self::MESSAGE_DIRECTIVES, true)) {
                    $position = $this->readDirectiveMessage($code, $position, $tokens);
                }
                continue;
            }

            $atLineStart = false;
            $token = $this->readHeaderName($code, $position, $directive, $directiveWords, $previousTexts)
                ?? $this->readStringLiteral($code, $position)
                ?? $this->readNumber($code, $position);

            if (null === $token && 1 === preg_match('/\G[A-Za-z_$\x80-\xff][A-Za-z0-9_$\x80-\xff]*/', $code, $match, 0, $position)) {
                $isMacroName = null !== $directive && 0 === $directiveWords && in_array($directive, self::MACRO_NAME_DIRECTIVES, true);
                $token = new CToken($match[0], $isMacroName ? CTokenType::MacroName : $this->classifyWord($match[0]));
            }

            if (null === $token) {
                [$token, $attributeDepth] = $this->readSymbol($code, $position, $attributeDepth);
            }

            $tokens[] = $token;
            $position += strlen($token->text);
            $previousTexts = [$previousTexts[1], $token->text];
            if (null !== $directive) {
                ++$directiveWords;
            }
        }

        return $tokens;
    }

    /**
     * Read a line or block comment, recognizing Doxygen documentation comments.
     */
    private function readComment(string $code, int $position): ?CToken
    {
        if ('/' !== $code[$position]) {
            return null;
        }

        // A backslash before the newline continues a line comment.
        if (1 === preg_match('/\G\/\/(?:[^\\\\\n]|\\\\(?:\r?\n)?)*/', $code, $match, 0, $position)) {
            $isDoc = 1 === preg_match('/\A\/\/(?:\/(?!\/)|!)/', $match[0]);

            return new CToken($match[0], $isDoc ? CTokenType::DocComment : CTokenType::Comment);
        }

        if (1 === preg_match('/\G\/\*.*?(?:\*\/|\z)/s', $code, $match, 0, $position)) {
            $isDoc = 1 === preg_match('/\A\/\*(?:\*(?!\/)|!)/', $match[0]);

            return new CToken($match[0], $isDoc ? CTokenType::DocComment : CTokenType::Comment);
        }

        return null;
    }

    private function readLineContinuation(string $code, int $position): ?CToken
    {
        if (1 === preg_match('/\G\\\\\r?\n/', $code, $match, 0, $position)) {
            return new CToken($match[0], CTokenType::LineContinuation);
        }

        return null;
    }

    /**
     * Read the free text of an #error or #warning directive.
     *
     * @param list<CToken> $tokens
     */
    private function readDirectiveMessage(string $code, int $position, array &$tokens): int
    {
        if (1 === preg_match('/\G[ \t]+/', $code, $match, 0, $position)) {
            $tokens[] = new CToken($match[0], CTokenType::Whitespace);
            $position += strlen($match[0]);
        }

        if (1 === preg_match('/\G(?:\\\\\r?\n|[^\n])+/', $code, $match, 0, $position)) {
            $tokens[] = new CToken($match[0], CTokenType::DirectiveMessage);
            $position += strlen($match[0]);
        }

        return $position;
    }

    /**
     * Read `<header>` after an include directive, inside `__has_include(...)`,
     * or after a C++20 `import`.
     *
     * @param array{?string, ?string} $previousTexts The last two significant token texts
     */
    private function readHeaderName(string $code, int $position, ?string $directive, int $directiveWords, array $previousTexts): ?CToken
    {
        if ('<' !== $code[$position]) {
            return null;
        }

        if (null !== $directive && 0 === $directiveWords && in_array($directive, self::INCLUDE_DIRECTIVES, true) && 1 === preg_match('/\G<[^>\n]*>?/', $code, $match, 0, $position)) {
            return new CToken($match[0], CTokenType::HeaderName);
        }

        $afterHasInclude = '(' === $previousTexts[1] && in_array($previousTexts[0], self::HEADER_NAME_OPERATORS, true);
        $afterImport = $this->dialect->isCpp() && 'import' === $previousTexts[1];

        if (($afterHasInclude || $afterImport) && 1 === preg_match('/\G<[\w.\/+-]+>/', $code, $match, 0, $position)) {
            return new CToken($match[0], CTokenType::HeaderName);
        }

        return null;
    }

    /**
     * Read a string or character literal with its encoding prefix.
     *
     * C++ also accepts raw strings and a user-defined literal suffix.
     */
    private function readStringLiteral(string $code, int $position): ?CToken
    {
        $char = $code[$position];
        if ('"' !== $char && "'" !== $char && 'u' !== $char && 'U' !== $char && 'L' !== $char && 'R' !== $char) {
            return null;
        }

        $literal = null;

        if ($this->dialect->isCpp() && 1 === preg_match('/\G(?:u8|[uUL])?R"([^ ()\\\\\t\v\f\r\n"]{0,16})\(/', $code, $match, 0, $position)) {
            $start = $position + strlen($match[0]);
            $end = strpos($code, ')' . $match[1] . '"', $start);
            $literal = false === $end
                ? substr($code, $position)
                : substr($code, $position, $end + strlen($match[1]) + 2 - $position);
        } elseif (1 === preg_match('/\G(?:u8|[uUL])?"' . self::STRING_BODY . '"?/', $code, $match, 0, $position)) {
            $literal = $match[0];
        } elseif (1 === preg_match("/\\G(?:u8|[uUL])?'" . self::CHAR_BODY . "'?/", $code, $match, 0, $position)) {
            $literal = $match[0];
        }

        if (null === $literal) {
            return null;
        }

        $end = $position + strlen($literal);
        if ($this->dialect->isCpp() && 1 === preg_match('/\G[A-Za-z_]\w*/', $code, $match, 0, $end)) {
            $literal .= $match[0];
        }

        return new CToken($literal, CTokenType::String);
    }

    /**
     * Read a number with the preprocessing number grammar: hexadecimal,
     * binary, octal, floating point, exponents, digit separators and
     * suffixes (including user-defined ones) form a single token.
     */
    private function readNumber(string $code, int $position): ?CToken
    {
        if (1 === preg_match("/\\G\\.?[0-9](?:[eEpP][+-]|'[0-9A-Za-z_]|[0-9A-Za-z_.])*/", $code, $match, 0, $position)) {
            return new CToken($match[0], CTokenType::Number);
        }

        return null;
    }

    /**
     * Read an operator, punctuation or attribute bracket.
     *
     * @return array{CToken, int} The token and the updated attribute depth
     */
    private function readSymbol(string $code, int $position, int $attributeDepth): array
    {
        $two = substr($code, $position, 2);

        if ($attributeDepth < 0 && '[[' === $two) {
            return [new CToken('[[', CTokenType::AttributeOpen), 0];
        }

        if (0 === $attributeDepth && ']]' === $two) {
            return [new CToken(']]', CTokenType::AttributeClose), -1];
        }

        $three = substr($code, $position, 3);
        if (in_array($three, self::THREE_CHAR_OPERATORS, true)) {
            return [new CToken($three, CTokenType::Operator), $attributeDepth];
        }

        if (in_array($two, self::TWO_CHAR_OPERATORS, true)) {
            return [new CToken($two, CTokenType::Operator), $attributeDepth];
        }

        $char = $code[$position];

        if (str_contains('+-*/%=<>!&|^~?:.#', $char)) {
            return [new CToken($char, CTokenType::Operator), $attributeDepth];
        }

        if (str_contains('(){}[];,', $char)) {
            if ($attributeDepth >= 0 && ('(' === $char || '[' === $char)) {
                ++$attributeDepth;
            } elseif ($attributeDepth > 0 && (')' === $char || ']' === $char)) {
                --$attributeDepth;
            }

            return [new CToken($char, CTokenType::Punctuation), $attributeDepth];
        }

        return [new CToken($char, CTokenType::Unknown), $attributeDepth];
    }

    private function classifyWord(string $word): CTokenType
    {
        if ('true' === $word || 'false' === $word) {
            return CTokenType::BooleanLiteral;
        }

        if ('nullptr' === $word || 'NULL' === $word) {
            return CTokenType::NullLiteral;
        }

        if ($this->dialect->isKeyword($word)) {
            return CTokenType::Keyword;
        }

        return CTokenType::Identifier;
    }
}
