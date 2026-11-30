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
use Alto\Code\Highlight\Parser\StreamBuilder;
use Alto\Code\Highlight\Scope;

/**
 * Twig language parser.
 *
 * Provides a lightweight, semantic tokenizer for Twig templates, including:
 *  - Expressions: {{ ... }}
 *  - Tags: {% ... %}
 *  - Comments: {# ... #}
 *
 * It does not aim to be a full Twig parser, but to capture enough structure for
 * high-quality syntax highlighting.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class TwigLanguage implements EmbeddedLanguageCapable
{
    /**
     * Names highlighted as keywords in any expression.
     */
    private const KEYWORDS = [
        'if',
        'else',
        'elseif',
        'endif',
        'for',
        'endfor',
        'in',
        'set',
        'block',
        'endblock',
        'extends',
        'include',
        'with',
        'without',
        'only',
        'as',
    ];

    /**
     * Single-word operators. "starts with", "ends with", "has some", "has every"
     * and "b-and", "b-or", "b-xor" are matched as phrases.
     */
    private const WORD_OPERATORS = [
        'and',
        'or',
        'xor',
        'not',
        'is',
        'matches',
    ];

    public function getIdentifier(): string
    {
        return 'twig';
    }

    public function parse(string $code): ParsedStream
    {
        return $this->parseWithEmbedding($code, EmbeddedLanguageContext::disabled());
    }

    public function parseWithEmbedding(string $code, EmbeddedLanguageContext $context): ParsedStream
    {
        $stream = new StreamBuilder();
        $length = strlen($code);
        $position = 0;
        $blockStack = [];

        while ($position < $length) {
            if ('{#' === substr($code, $position, 2)) {
                $end = strpos($code, '#}', $position + 2);
                if (false === $end) {
                    $end = $length;
                } else {
                    $end += 2;
                }

                $text = substr($code, $position, $end - $position);
                $stream->add($text, Scope::Comment);
                $position = $end;

                continue;
            }

            if ('{{' === substr($code, $position, 2)) {
                $end = strpos($code, '}}', $position + 2);
                if (false === $end) {
                    $end = $length;
                }

                $inner = substr($code, $position + 2, $end - ($position + 2));
                $stream->add('{{', Scope::Punctuation);
                $this->tokenizeTwigInner($inner, $stream);
                $stream->add('}}', Scope::Punctuation);

                $position = ($end === $length) ? $length : $end + 2;

                continue;
            }

            if ('{%' === substr($code, $position, 2)) {
                $end = strpos($code, '%}', $position + 2);
                if (false === $end) {
                    $end = $length;
                }

                $inner = substr($code, $position + 2, $end - ($position + 2));

                // Track block stack
                if (preg_match('/^\s*block\s+([a-zA-Z0-9_]+)/', $inner, $matches)) {
                    $blockStack[] = $matches[1];
                } elseif (preg_match('/^\s*endblock\b/', $inner)) {
                    array_pop($blockStack);
                }

                $stream->add('{%', Scope::Punctuation);
                $this->tokenizeTwigInner($inner, $stream, isTag: true);
                $stream->add('%}', Scope::Punctuation);

                $position = ($end === $length) ? $length : $end + 2;

                continue;
            }

            $text = '';
            while (
                $position < $length
                && '{{' !== substr($code, $position, 2)
                && '{%' !== substr($code, $position, 2)
                && '{#' !== substr($code, $position, 2)
            ) {
                $text .= $code[$position];
                ++$position;
            }

            if ('' !== $text) {
                $targetLang = 'html';

                // Check if we are inside a mapped block
                if (!empty($blockStack) && $context->getPlan()) {
                    $currentBlock = end($blockStack);
                    $trigger = $context->getPlan()->findBlockTrigger($currentBlock);
                    if ($trigger) {
                        $targetLang = $trigger->targetLanguage;
                    }
                }

                if ($context->supportsEmbedding()) {
                    // If target is html, and we are already in HTML (default), this is fine.
                    // But if we are in a JS block, we want JS.
                    $embeddedStream = $context->parseEmbedded($targetLang, $text);
                    $stream->appendStream($embeddedStream);
                } elseif (preg_match('/^\s+$/', $text)) {
                    $stream->add($text, Scope::Whitespace);
                } else {
                    $stream->add($text, Scope::MarkupText);
                }
            }
        }

        return $stream->build();
    }


    /**
     * Tokenize inner Twig content (inside {{ }} or {% %}).
     */
    private function tokenizeTwigInner(string $inner, StreamBuilder $stream, bool $isTag = false): void
    {
        $length = strlen($inner);
        $position = 0;

        // Lowercased text of the last non-whitespace token.
        $previous = '';
        // Name of the current tag: null inside {{ }}, empty until the first name of {% %}.
        $tagName = $isTag ? '' : null;
        // A test name follows "is" and "is not".
        $expectTest = false;

        while ($position < $length) {
            $char = $inner[$position];

            // Whitespace
            if (preg_match('/\s/', $char)) {
                $ws = '';
                while ($position < $length && preg_match('/\s/', $inner[$position])) {
                    $ws .= $inner[$position];
                    ++$position;
                }
                $stream->add($ws, Scope::Whitespace);

                continue;
            }

            // Strings: a backslash escapes the next character ('it\'s')
            if ('"' === $char || "'" === $char) {
                preg_match('/\G' . $char . '(?:[^\\\\' . $char . ']|\\\\.)*+' . $char . '?/s', $inner, $match, 0, $position);
                $value = $match[0] ?? $char;
                $position += strlen($value);

                $stream->add($value, Scope::String);
                $previous = $value;
                $expectTest = false;

                continue;
            }

            // Numbers: 1_000, 3.14, but not the range operator of 1..5
            if (preg_match('/[0-9]/', $char)) {
                preg_match('/\G[0-9_]+(?:\.[0-9][0-9_]*)?/', $inner, $match, 0, $position);
                $number = $match[0] ?? $char;
                $position += strlen($number);
                $stream->add($number, Scope::Number);
                $previous = $number;
                $expectTest = false;

                continue;
            }

            // Names: tags, operators, tests, filters, functions, variables
            if (preg_match('/[A-Za-z_]/', $char)) {
                if ($expectTest && 1 === preg_match('/\G(?:same\s+as|divisible\s+by)\b/i', $inner, $match, 0, $position)) {
                    $this->addWords($match[0], Scope::FunctionCall, $stream);
                    $position += strlen($match[0]);
                    $previous = strtolower($match[0]);
                    $expectTest = false;

                    continue;
                }

                if ('.' !== $previous && '?.' !== $previous && 1 === preg_match('/\G(?:(?:starts|ends)\s+with|has\s+(?:some|every)|b-(?:and|or|xor))\b/i', $inner, $match, 0, $position)) {
                    $this->addWords($match[0], Scope::KeywordOperator, $stream);
                    $position += strlen($match[0]);
                    $previous = strtolower($match[0]);
                    $expectTest = false;

                    continue;
                }

                if (in_array($tagName, ['include', 'embed'], true) && 1 === preg_match('/\Gignore\s+missing\b/i', $inner, $match, 0, $position)) {
                    $this->addWords($match[0], Scope::KeywordControl, $stream);
                    $position += strlen($match[0]);
                    $previous = strtolower($match[0]);

                    continue;
                }

                preg_match('/\G[A-Za-z_][A-Za-z0-9_]*/', $inner, $match, 0, $position);
                $identifier = $match[0] ?? $char;
                $position += strlen($identifier);

                $scope = $this->classifyName(
                    strtolower($identifier),
                    $previous,
                    $tagName,
                    $expectTest,
                    '(' === ($inner[$position] ?? ''),
                );
                $stream->add($identifier, $scope);

                $expectTest = ('is' === strtolower($identifier) && Scope::KeywordOperator === $scope)
                    || ($expectTest && 'not' === strtolower($identifier));
                if ('' === $tagName) {
                    $tagName = strtolower($identifier);
                }
                $previous = strtolower($identifier);

                continue;
            }

            $expectTest = false;

            // Operators and punctuation, longest first: "===", "!==", "<=>", "!=", "...", "..", "//", "??", "?.", "=>"
            if (str_contains('=+-/*%()[]{}.,:|>?<!~', $char)) {
                preg_match('/\G(?:<=>|[=!]==|[=!<>]=|\.\.\.?|\/\/|\*\*|\?[?:.]|=>|.)/s', $inner, $match, 0, $position);
                $operator = $match[0] ?? $char;
                $stream->add($operator, Scope::Operator);
                $previous = $operator;
                $position += strlen($operator);

                continue;
            }

            // Fallback
            $stream->add($char, Scope::Punctuation);
            $previous = $char;
            ++$position;
        }
    }

    /**
     * Resolve the scope of a single name from its position in the expression.
     */
    private function classifyName(
        string $name,
        string $previous,
        ?string $tagName,
        bool $expectTest,
        bool $beforeParenthesis,
    ): Scope {
        // Filters: "|upper", and the filter list of {% apply upper %}.
        if ('|' === $previous || ('apply' === $tagName && 'apply' === $previous)) {
            return Scope::FunctionCall;
        }

        if ($expectTest) {
            return 'not' === $name ? Scope::KeywordOperator : Scope::FunctionCall;
        }

        // Every tag starts with its name, including tags added by extensions.
        if ('' === $tagName) {
            return Scope::KeywordControl;
        }

        // Attribute access: "user.name", "user?.name", "forms.input(...)".
        if ('.' === $previous || '?.' === $previous) {
            return $beforeParenthesis ? Scope::FunctionCall : Scope::Variable;
        }

        if ('true' === $name || 'false' === $name) {
            return Scope::Boolean;
        }

        if ('null' === $name) {
            return Scope::Null;
        }

        if (in_array($name, self::WORD_OPERATORS, true)) {
            return Scope::KeywordOperator;
        }

        // block() and include() are functions as well as tags.
        if ($beforeParenthesis && in_array($name, ['block', 'include'], true)) {
            return Scope::FunctionCall;
        }

        if (in_array($name, self::KEYWORDS, true) || ('from' === $tagName && 'import' === $name)) {
            return Scope::KeywordControl;
        }

        // {% guard function 'name' %}, also for filters and tests.
        if ('guard' === $tagName && 'guard' === $previous && in_array($name, ['function', 'filter', 'test'], true)) {
            return Scope::KeywordControl;
        }

        if ('macro' === $tagName && 'macro' === $previous) {
            return Scope::FunctionDefinition;
        }

        return $beforeParenthesis ? Scope::FunctionCall : Scope::Variable;
    }

    /**
     * Add a multi-word token such as "starts with", keeping whitespace separate.
     */
    private function addWords(string $text, Scope $scope, StreamBuilder $stream): void
    {
        foreach (preg_split('/(\s+)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [] as $part) {
            $stream->add($part, '' === trim($part) ? Scope::Whitespace : $scope);
        }
    }
}
