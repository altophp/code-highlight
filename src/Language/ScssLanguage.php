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

use Alto\Code\Highlight\Scope;

/**
 * SCSS language parser.
 *
 * Runs the CSS scanner and adds the SCSS syntax through scanExtension(): variables, the
 * parent selector, Sass at-rules, placeholders, interpolation, maps, flags, line comments and
 * module functions. Plain CSS gets the same tokens as with CssLanguage.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class ScssLanguage extends AbstractCssLanguage
{
    /**
     * Sass at-rules, mapped to the words that act as keywords in their prelude.
     *
     * Other at-rules (@media, @import, @function, ...) follow the CSS rules.
     */
    private const array AT_RULES = [
        '@at-root' => [],
        '@content' => ['using'],
        '@debug' => [],
        '@each' => ['in'],
        '@else' => ['if'],
        '@error' => [],
        '@extend' => [],
        '@for' => ['from', 'through', 'to'],
        '@forward' => ['as', 'show', 'hide', 'with'],
        '@if' => [],
        '@include' => ['using'],
        '@mixin' => [],
        '@return' => [],
        '@use' => ['as', 'with'],
        '@warn' => [],
        '@while' => [],
    ];

    private const array DECLARATION_AT_RULES = ['@mixin', '@include', '@return'];

    /**
     * At-rules whose prelude is a selector.
     */
    private const array SELECTOR_AT_RULES = ['@extend', '@at-root'];

    private const array FLAGS = ['!default', '!global', '!optional'];

    private const string NAME = '-*[a-zA-Z_][\w-]*+';

    protected const string STATEMENT_BYTES = "\"'/\\#{};(";

    /**
     * Keywords of the Sass expression being read (an at-rule prelude or a variable value), or
     * null outside a Sass expression.
     *
     * @var list<string>|null
     */
    private ?array $keywords = null;

    /**
     * The at-rule (@mixin or @include) whose name is the next token, or an empty string.
     */
    private string $pendingCallable = '';

    /**
     * Word read by the previous token, for the alias after "as".
     */
    private string $previousWord = '';

    /**
     * Whether the previous token is a module name, such as the "math" of math.div().
     */
    private bool $afterNamespace = false;

    public function getIdentifier(): string
    {
        return 'scss';
    }

    /**
     * @return array{int, Scope}|null
     */
    protected function scanExtension(string $code, int $position, int $length): ?array
    {
        $mode = $this->getMode();
        if (self::MODE_STATEMENT === $mode) {
            $this->keywords = null;
            $this->pendingCallable = '';
        }
        $previousWord = $this->previousWord;
        $this->previousWord = '';

        $char = $code[$position];
        $next = $code[$position + 1] ?? '';
        $context = $this->getContext();

        // Line comment, except in url(//cdn.example/a.png).
        if ('/' === $char && '/' === $next && self::CONTEXT_URL !== $context) {
            return [strcspn($code, "\n", $position), Scope::Comment];
        }

        if ('#' === $char && '{' === $next) {
            if (self::MODE_STATEMENT === $mode) {
                $this->setMode($this->startsRule($code, $position, $length) ? self::MODE_SELECTOR : self::MODE_PROPERTY);
            }

            return [$this->interpolationLength($code, $position, $length), Scope::StringTemplateExpression];
        }

        if (self::CONTEXT_URL === $context || self::CONTEXT_ATTRIBUTE === $context) {
            return null;
        }

        return match ($mode) {
            self::MODE_STATEMENT => $this->scanStatementStart($code, $position, $char),
            self::MODE_SELECTOR => $this->scanSelectorExtension($code, $position, $char),
            self::MODE_PROPERTY => $this->scanPropertyExtension($code, $position),
            default => $this->scanExpression($code, $position, $char, $previousWord),
        };
    }

    /**
     * Skips line comments and interpolation too, so that "{", "}" and ";" inside them do not
     * end the statement.
     */
    protected function opaqueLength(string $code, int $index): int
    {
        $char = $code[$index];
        $next = $code[$index + 1] ?? '';

        if ('/' === $char && '/' === $next) {
            return strcspn($code, "\n", $index);
        }

        if ('#' === $char && '{' === $next) {
            return $this->interpolationLength($code, $index, strlen($code));
        }

        return parent::opaqueLength($code, $index);
    }

    /**
     * @return array{int, Scope}|null
     */
    private function scanStatementStart(string $code, int $position, string $char): ?array
    {
        // Variable declaration: $name: value;
        if ('$' === $char) {
            $variable = $this->match('/\G\$[\w-]*+/', $code, $position);
            $colon = $position + strlen($variable);
            if (':' === ($code[$colon + strspn($code, " \t\n\r\f\v", $colon)] ?? '')) {
                $this->setMode(self::MODE_PROPERTY);
                $this->keywords = [];
            }

            return [strlen($variable), Scope::Variable];
        }

        if ('%' === $char) {
            $this->setMode(self::MODE_SELECTOR);

            return $this->scanSelectorExtension($code, $position, $char);
        }

        if ('@' !== $char) {
            return null;
        }

        $atRule = $this->parseAtRule($code, $position);
        $name = strtolower($atRule);
        if (!array_key_exists($name, self::AT_RULES)) {
            return null;
        }

        $this->keywords = self::AT_RULES[$name];
        $this->pendingCallable = '@mixin' === $name || '@include' === $name ? $name : '';
        $this->setMode(in_array($name, self::SELECTOR_AT_RULES, true) ? self::MODE_SELECTOR : self::MODE_VALUE);

        return [strlen($atRule), in_array($name, self::DECLARATION_AT_RULES, true) ? Scope::KeywordDeclaration : Scope::Keyword];
    }

    /**
     * Placeholder selectors and the flags of @extend.
     *
     * @return array{int, Scope}|null
     */
    private function scanSelectorExtension(string $code, int $position, string $char): ?array
    {
        if ('%' === $char && '' !== ($placeholder = $this->match('/\G%[\w-]++/', $code, $position))) {
            return [strlen($placeholder), $this->determineSelectorScope($placeholder)];
        }

        return $this->scanFlag($code, $position, $char);
    }

    /**
     * The name fragment before an interpolation, such as the "-" of #{$property}-#{$side}.
     *
     * @return array{int, Scope}|null
     */
    private function scanPropertyExtension(string $code, int $position): ?array
    {
        $fragment = $this->match('/\G[\w-]++/', $code, $position);
        $end = $position + strlen($fragment);

        return '' !== $fragment && '#' === ($code[$end] ?? '') && '{' === ($code[$end + 1] ?? '')
            ? [strlen($fragment), Scope::AttributeName]
            : null;
    }

    /**
     * Declaration values, at-rule preludes and variable values.
     *
     * @return array{int, Scope}|null
     */
    private function scanExpression(string $code, int $position, string $char, string $previousWord): ?array
    {
        $afterNamespace = $this->afterNamespace;
        $this->afterNamespace = false;

        if ($afterNamespace && '.' === $char) {
            return [1, Scope::Punctuation];
        }

        if ('$' === $char) {
            return [strlen($this->match('/\G\$[\w-]*+/', $code, $position)), Scope::Variable];
        }

        $namespace = $this->moduleNameLength($code, $position, $char);
        if ($namespace > 0) {
            $this->afterNamespace = true;

            return [$namespace, Scope::NamespaceName];
        }

        if ('' !== $this->pendingCallable) {
            $callable = $this->match('/\G' . self::NAME . '/', $code, $position);
            $definition = '@mixin' === $this->pendingCallable;
            $this->pendingCallable = '';
            if ('' !== $callable) {
                return [strlen($callable), $definition ? Scope::FunctionDefinition : Scope::FunctionCall];
            }
        }

        if ('' !== ($operator = $this->match('/\G(?:\.\.\.|[=!]=)/', $code, $position))) {
            return [strlen($operator), Scope::Operator];
        }

        if ('%' === $char) {
            return [1, Scope::Operator];
        }

        $flag = $this->scanFlag($code, $position, $char);
        if (null !== $flag || null === $this->keywords) {
            return $flag;
        }

        // Words of a Sass expression; a word before "(" is a function call, read by CSS.
        if (1 !== preg_match('/\G' . self::NAME . '(?![\w(.-])/', $code, $match, 0, $position)) {
            return null;
        }

        $word = $match[0];
        $this->previousWord = $word;
        $scope = match (true) {
            in_array($word, $this->keywords, true) => Scope::Keyword,
            'as' === $previousWord && in_array('as', $this->keywords, true) => Scope::NamespaceName,
            in_array($word, ['and', 'or', 'not'], true) => Scope::KeywordOperator,
            'true' === $word || 'false' === $word => Scope::Boolean,
            'null' === $word => Scope::Null,
            default => null,
        };

        return null === $scope ? null : [strlen($word), $scope];
    }

    /**
     * Length of the module name of a module member, such as the "math" of math.$pi and
     * math.div(), or of the mixin name after @include; 0 when no module member starts here.
     *
     * The parts are matched one by one: a pattern with a literal after a repeated part, such
     * as "\.", makes PCRE look for that literal in the rest of the input on every call.
     */
    private function moduleNameLength(string $code, int $position, string $char): int
    {
        if ('_' !== $char && !ctype_alpha($char)) {
            return 0;
        }

        $length = strlen($this->match('/\G[\w-]++/', $code, $position));
        $dot = $position + $length;
        if ('.' !== ($code[$dot] ?? '')) {
            return 0;
        }

        if ('$' === ($code[$dot + 1] ?? '')) {
            return $length;
        }

        $member = $this->match('/\G[a-zA-Z_][\w-]*+/', $code, $dot + 1);
        $next = $code[$dot + 1 + strlen($member)] ?? '';
        $callable = '' !== $this->pendingCallable && '.' !== $next;

        return '' !== $member && ('(' === $next || $callable) ? $length : 0;
    }

    /**
     * @return array{int, Scope}|null
     */
    private function scanFlag(string $code, int $position, string $char): ?array
    {
        if ('!' !== $char) {
            return null;
        }

        $flag = $this->match('/\G![a-z]++/', $code, $position);

        return in_array($flag, self::FLAGS, true) ? [strlen($flag), Scope::Keyword] : null;
    }

    /**
     * Length of the interpolation starting at the position, up to its closing brace outside
     * strings.
     */
    private function interpolationLength(string $code, int $position, int $length): int
    {
        $end = $position + 2;

        while ($end < $length) {
            $end += strcspn($code, "\"'}", $end);
            if ($end >= $length) {
                break;
            }

            if ('}' === $code[$end]) {
                return $end + 1 - $position;
            }

            $end += max(1, strlen($this->parseQuotedString($code, $end)));
        }

        return $length - $position;
    }

    private function match(string $pattern, string $code, int $position): string
    {
        return 1 === preg_match($pattern, $code, $match, 0, $position) ? $match[0] : '';
    }
}
