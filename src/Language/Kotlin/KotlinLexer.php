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

namespace Alto\Code\Highlight\Language\Kotlin;

/**
 * Kotlin Lexer - Pass 1: Tokenization.
 *
 * Converts raw Kotlin source code into a stream of typed tokens. String
 * templates are split into literal fragments, delimiters, and the tokens of
 * each embedded expression, which are lexed recursively so nested strings
 * and lambdas inside "${...}" keep their own tokens.
 *
 * Does not assign semantic meaning: that is the SemanticParser's job.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class KotlinLexer
{
    private const array HARD_KEYWORDS = [
        'as', 'break', 'class', 'continue', 'do', 'else', 'for', 'fun', 'if', 'in',
        'interface', 'is', 'object', 'package', 'return', 'super', 'this', 'throw',
        'try', 'typealias', 'typeof', 'val', 'var', 'when', 'while',
    ];

    private const array SOFT_KEYWORDS = [
        // Soft keywords
        'by', 'catch', 'constructor', 'finally', 'get', 'import', 'init', 'set', 'where',
        // Modifier keywords
        'abstract', 'actual', 'annotation', 'companion', 'const', 'crossinline', 'data',
        'enum', 'expect', 'external', 'final', 'infix', 'inline', 'inner', 'internal',
        'lateinit', 'noinline', 'open', 'operator', 'out', 'override', 'private',
        'protected', 'public', 'reified', 'sealed', 'suspend', 'tailrec', 'value', 'vararg',
    ];

    /**
     * Keywords that accept a label reference such as "return@forEach".
     */
    private const array LABEL_JUMP_KEYWORDS = ['break', 'continue', 'return', 'this', 'super'];

    /**
     * Annotation use-site targets, as in "@get:JvmName".
     */
    private const array USE_SITE_TARGETS = [
        'all', 'delegate', 'field', 'file', 'get', 'param', 'property', 'receiver', 'set', 'setparam',
    ];

    private const array THREE_CHAR_OPERATORS = ['===', '!==', '..<'];

    private const array TWO_CHAR_OPERATORS = [
        '++', '--', '&&', '||', '==', '!=', '<=', '>=', '+=', '-=', '*=', '/=', '%=',
        '?.', '?:', '!!', '::', '..', '->',
    ];

    private const string OPERATOR_CHARS = '+-*/%=<>!&|?@';

    private const string DECIMAL_DIGITS = '0123456789_';

    /**
     * Tokenize Kotlin source code.
     *
     * @return list<KotlinToken>
     */
    public function tokenize(string $code): array
    {
        $tokens = [];
        $position = 0;

        // Shebang line of a script (.kts)
        if (str_starts_with($code, '#!')) {
            $end = strpos($code, "\n");
            $position = false === $end ? strlen($code) : $end;
            $tokens[] = new KotlinToken(substr($code, 0, $position), KotlinTokenType::Comment);
        }

        $this->lexCode($code, $position, $tokens, false);

        return $tokens;
    }

    /**
     * Lex code until the end of input or, inside a template expression, until
     * the "}" that closes it (left unconsumed for the caller).
     *
     * @param list<KotlinToken> $tokens
     */
    private function lexCode(string $code, int &$position, array &$tokens, bool $inTemplate): void
    {
        $length = strlen($code);
        $braceDepth = 0;

        while ($position < $length) {
            $char = $code[$position];
            $next = $code[$position + 1] ?? '';

            if ($inTemplate && '}' === $char && 0 === $braceDepth) {
                return;
            }

            // Whitespace
            if (ctype_space($char)) {
                $run = strspn($code, " \t\n\r\v\f", $position);
                $tokens[] = new KotlinToken(substr($code, $position, $run), KotlinTokenType::Whitespace);
                $position += $run;
                continue;
            }

            // Line comment
            if ('/' === $char && '/' === $next) {
                $end = strpos($code, "\n", $position);
                $end = false === $end ? $length : $end;
                $tokens[] = new KotlinToken(substr($code, $position, $end - $position), KotlinTokenType::Comment);
                $position = $end;
                continue;
            }

            // Block comment or KDoc, both nestable
            if ('/' === $char && '*' === $next) {
                $comment = $this->readBlockComment($code, $position);
                $type = str_starts_with($comment, '/**') && '/**/' !== $comment
                    ? KotlinTokenType::DocComment
                    : KotlinTokenType::Comment;
                $tokens[] = new KotlinToken($comment, $type);
                $position += strlen($comment);
                continue;
            }

            // Raw string """...""" or regular string "..."
            if ('"' === $char) {
                $this->lexString($code, $position, $tokens, '"""' === substr($code, $position, 3));
                continue;
            }

            // Character literal
            if ("'" === $char) {
                $literal = $this->readCharLiteral($code, $position);
                $tokens[] = new KotlinToken($literal, KotlinTokenType::CharLiteral);
                $position += strlen($literal);
                continue;
            }

            // Number
            if (ctype_digit($char) || ('.' === $char && ctype_digit($next))) {
                $number = $this->readNumber($code, $position);
                $tokens[] = new KotlinToken($number, KotlinTokenType::Number);
                $position += strlen($number);
                continue;
            }

            // Label reference (return@forEach), annotation (@Name), or a bare @
            if ('@' === $char) {
                $tokens[] = $this->readAt($code, $position, $tokens);
                $position += strlen($tokens[count($tokens) - 1]->text);
                continue;
            }

            // Backtick identifier
            if ('`' === $char) {
                $end = $position + 1;
                while ($end < $length && '`' !== $code[$end] && "\n" !== $code[$end]) {
                    ++$end;
                }
                if ($end < $length && '`' === $code[$end]) {
                    ++$end;
                }
                $tokens[] = new KotlinToken(substr($code, $position, $end - $position), KotlinTokenType::Identifier);
                $position = $end;
                continue;
            }

            // Identifier, keyword, or label definition (loop@)
            if ($this->isIdentifierStart($char)) {
                $tokens[] = $this->readWord($code, $position);
                $position += strlen($tokens[count($tokens) - 1]->text);
                continue;
            }

            // Negated operators !is and !in
            if ('!' === $char && in_array(substr($code, $position + 1, 2), ['is', 'in'], true)
                && !$this->isIdentifierChar($code[$position + 3] ?? '')) {
                $tokens[] = new KotlinToken(substr($code, $position, 3), KotlinTokenType::Keyword);
                $position += 3;
                continue;
            }

            // Operators, longest match first
            $operator = $this->readOperator($code, $position);
            if (null !== $operator) {
                $tokens[] = new KotlinToken($operator, KotlinTokenType::Operator);
                $position += strlen($operator);
                continue;
            }

            // Punctuation and any other character, kept so the source round-trips
            if ('{' === $char) {
                ++$braceDepth;
            } elseif ('}' === $char) {
                --$braceDepth;
            }

            $tokens[] = new KotlinToken($char, KotlinTokenType::Punctuation);
            ++$position;
        }
    }

    /**
     * Lex a string literal into fragments, template delimiters, and the tokens
     * of embedded expressions.
     *
     * @param list<KotlinToken> $tokens
     */
    private function lexString(string $code, int &$position, array &$tokens, bool $raw): void
    {
        $length = strlen($code);
        $fragment = $raw ? '"""' : '"';
        $position += strlen($fragment);

        while ($position < $length) {
            $char = $code[$position];

            if ($raw && '"""' === substr($code, $position, 3)) {
                // Quotes before the closing delimiter belong to the content
                $run = strspn($code, '"', $position);
                $tokens[] = new KotlinToken($fragment . substr($code, $position, $run), KotlinTokenType::String);
                $position += $run;

                return;
            }

            if (!$raw) {
                if ('"' === $char) {
                    $tokens[] = new KotlinToken($fragment . '"', KotlinTokenType::String);
                    ++$position;

                    return;
                }

                // Unterminated single-line string
                if ("\n" === $char) {
                    break;
                }

                if ('\\' === $char && $position + 1 < $length && "\n" !== $code[$position + 1]) {
                    $fragment .= substr($code, $position, 2);
                    $position += 2;
                    continue;
                }
            }

            if ('$' === $char && '{' === ($code[$position + 1] ?? '')) {
                $this->flushFragment($fragment, $tokens);
                $tokens[] = new KotlinToken('${', KotlinTokenType::TemplateDelimiter);
                $position += 2;
                $this->lexCode($code, $position, $tokens, true);
                if ($position < $length) {
                    $tokens[] = new KotlinToken('}', KotlinTokenType::TemplateDelimiter);
                    ++$position;
                }
                continue;
            }

            if ('$' === $char && $this->isIdentifierStart($code[$position + 1] ?? '')) {
                $this->flushFragment($fragment, $tokens);
                $tokens[] = new KotlinToken('$', KotlinTokenType::TemplateDelimiter);
                $identifier = $this->readIdentifier($code, $position + 1);
                $tokens[] = new KotlinToken($identifier, KotlinTokenType::TemplateIdentifier);
                $position += 1 + strlen($identifier);
                continue;
            }

            $fragment .= $char;
            ++$position;
        }

        $this->flushFragment($fragment, $tokens);
    }

    /**
     * @param list<KotlinToken> $tokens
     */
    private function flushFragment(string &$fragment, array &$tokens): void
    {
        if ('' !== $fragment) {
            $tokens[] = new KotlinToken($fragment, KotlinTokenType::String);
            $fragment = '';
        }
    }

    private function readBlockComment(string $code, int $position): string
    {
        $length = strlen($code);
        $end = $position + 2;
        $depth = 1;

        while ($end < $length && $depth > 0) {
            $pair = substr($code, $end, 2);
            if ('/*' === $pair) {
                ++$depth;
                $end += 2;
            } elseif ('*/' === $pair) {
                --$depth;
                $end += 2;
            } else {
                ++$end;
            }
        }

        return substr($code, $position, $end - $position);
    }

    private function readCharLiteral(string $code, int $position): string
    {
        $length = strlen($code);
        $end = $position + 1;

        while ($end < $length && "'" !== $code[$end] && "\n" !== $code[$end]) {
            $end += '\\' === $code[$end] ? 2 : 1;
        }

        if ($end < $length && "'" === $code[$end]) {
            ++$end;
        }

        return substr($code, $position, min($end, $length) - $position);
    }

    private function readNumber(string $code, int $position): string
    {
        $length = strlen($code);
        $prefix = strtolower(substr($code, $position, 2));

        // Hexadecimal and binary integers
        if ('0x' === $prefix || '0b' === $prefix) {
            $digits = '0x' === $prefix ? '0123456789abcdefABCDEF_' : '01_';
            $end = $position + 2 + strspn($code, $digits, $position + 2);

            return substr($code, $position, $this->integerSuffixEnd($code, $end) - $position);
        }

        $end = $position + strspn($code, self::DECIMAL_DIGITS, $position);
        $isFloat = false;

        // Fraction: only when a digit follows, so ranges like 1..10 stay intact
        if ('.' === ($code[$end] ?? '') && ctype_digit($code[$end + 1] ?? '')) {
            $isFloat = true;
            $end += 1 + strspn($code, self::DECIMAL_DIGITS, $end + 1);
        }

        // Exponent
        if ($end < $length && ('e' === $code[$end] || 'E' === $code[$end])) {
            $exponent = $end + 1;
            if ($exponent < $length && ('+' === $code[$exponent] || '-' === $code[$exponent])) {
                ++$exponent;
            }
            if (ctype_digit($code[$exponent] ?? '')) {
                $isFloat = true;
                $end = $exponent + strspn($code, self::DECIMAL_DIGITS, $exponent);
            }
        }

        // Float suffix
        if ($end < $length && ('f' === $code[$end] || 'F' === $code[$end])) {
            return substr($code, $position, $end + 1 - $position);
        }

        if (!$isFloat) {
            $end = $this->integerSuffixEnd($code, $end);
        }

        return substr($code, $position, $end - $position);
    }

    /**
     * Consume the optional unsigned (u, U) and long (L) integer suffixes.
     */
    private function integerSuffixEnd(string $code, int $end): int
    {
        if ('u' === ($code[$end] ?? '') || 'U' === ($code[$end] ?? '')) {
            ++$end;
        }

        if ('L' === ($code[$end] ?? '')) {
            ++$end;
        }

        return $end;
    }

    /**
     * @param list<KotlinToken> $tokens
     */
    private function readAt(string $code, int $position, array $tokens): KotlinToken
    {
        if (!$this->isIdentifierStart($code[$position + 1] ?? '')) {
            return new KotlinToken('@', KotlinTokenType::Operator);
        }

        $name = $this->readIdentifier($code, $position + 1);
        $previous = [] === $tokens ? null : $tokens[count($tokens) - 1];

        if (null !== $previous && KotlinTokenType::Keyword === $previous->type
            && in_array($previous->text, self::LABEL_JUMP_KEYWORDS, true)) {
            return new KotlinToken('@' . $name, KotlinTokenType::Label);
        }

        $annotation = '@' . $name;
        $end = $position + strlen($annotation);

        // Use-site target: @get:JvmName
        if (in_array($name, self::USE_SITE_TARGETS, true) && ':' === ($code[$end] ?? '')
            && $this->isIdentifierStart($code[$end + 1] ?? '')) {
            $target = $this->readIdentifier($code, $end + 1);
            $annotation .= ':' . $target;
            $end += 1 + strlen($target);
        }

        // Qualified name: @kotlin.jvm.JvmStatic
        while ('.' === ($code[$end] ?? '') && $this->isIdentifierStart($code[$end + 1] ?? '')) {
            $segment = $this->readIdentifier($code, $end + 1);
            $annotation .= '.' . $segment;
            $end += 1 + strlen($segment);
        }

        return new KotlinToken($annotation, KotlinTokenType::Annotation);
    }

    private function readWord(string $code, int $position): KotlinToken
    {
        $word = $this->readIdentifier($code, $position);
        $end = $position + strlen($word);
        $type = $this->classifyWord($word);

        // as? safe cast
        if ('as' === $word && '?' === ($code[$end] ?? '') && !in_array($code[$end + 1] ?? '', ['.', ':'], true)) {
            return new KotlinToken('as?', KotlinTokenType::Keyword);
        }

        // Label definition: loop@
        if ('@' === ($code[$end] ?? '')
            && (KotlinTokenType::Identifier === $type || KotlinTokenType::SoftKeyword === $type)) {
            return new KotlinToken($word . '@', KotlinTokenType::Label);
        }

        return new KotlinToken($word, $type);
    }

    private function readOperator(string $code, int $position): ?string
    {
        $three = substr($code, $position, 3);
        if (in_array($three, self::THREE_CHAR_OPERATORS, true)) {
            return $three;
        }

        $two = substr($code, $position, 2);
        if (in_array($two, self::TWO_CHAR_OPERATORS, true)) {
            return $two;
        }

        $char = $code[$position];
        if (str_contains(self::OPERATOR_CHARS, $char)) {
            return $char;
        }

        return null;
    }

    private function readIdentifier(string $code, int $position): string
    {
        $end = $position;
        $length = strlen($code);

        while ($end < $length && $this->isIdentifierChar($code[$end])) {
            ++$end;
        }

        return substr($code, $position, $end - $position);
    }

    private function classifyWord(string $word): KotlinTokenType
    {
        return match (true) {
            'true' === $word, 'false' === $word => KotlinTokenType::BooleanLiteral,
            'null' === $word => KotlinTokenType::NullLiteral,
            in_array($word, self::HARD_KEYWORDS, true) => KotlinTokenType::Keyword,
            in_array($word, self::SOFT_KEYWORDS, true) => KotlinTokenType::SoftKeyword,
            default => KotlinTokenType::Identifier,
        };
    }

    /**
     * Letters, underscore, and any non-ASCII byte (Kotlin accepts Unicode letters).
     */
    private function isIdentifierStart(string $char): bool
    {
        return '' !== $char && (ctype_alpha($char) || '_' === $char || ord($char) >= 0x80);
    }

    private function isIdentifierChar(string $char): bool
    {
        return $this->isIdentifierStart($char) || ctype_digit($char);
    }
}
