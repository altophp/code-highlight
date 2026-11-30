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
 * CSS language parser.
 *
 * A single scanner reads one token per iteration. A statement mode (statement, selector,
 * at-rule prelude, property, value) and a stack of open contexts (url, attribute selector,
 * selector list, pseudo-class arguments, function, condition) decide the scope of each token.
 * Subclasses add syntax through scanExtension().
 *
 * @internal Shared by CssLanguage and ScssLanguage.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
abstract class AbstractCssLanguage implements LanguageInterface
{
    protected const string MODE_STATEMENT = 'statement';
    protected const string MODE_SELECTOR = 'selector';
    protected const string MODE_AT_RULE = 'at-rule';
    protected const string MODE_PROPERTY = 'property';
    protected const string MODE_VALUE = 'value';

    protected const string CONTEXT_URL = 'url';
    protected const string CONTEXT_ATTRIBUTE = 'attribute';
    protected const string CONTEXT_SELECTOR_LIST = 'selector-list';
    protected const string CONTEXT_PSEUDO_ARGUMENTS = 'pseudo-arguments';
    protected const string CONTEXT_FUNCTION = 'function';
    protected const string CONTEXT_CONDITION = 'condition';
    protected const string CONTEXT_FEATURE = 'feature';
    protected const string CONTEXT_FEATURE_VALUE = 'feature-value';

    /**
     * Pattern of a CSS identifier, including custom property names and escapes.
     */
    private const string IDENTIFIER = '(?:--|-?(?:[a-zA-Z_\x80-\xff]|\\\\[^\n]))(?:[\w\x80-\xff-]|\\\\[^\n])*+';

    /**
     * Pattern of a number with its optional unit: 0, .5, -1px, 1e3, 70%, 2rem.
     */
    private const string NUMBER = '[+-]?(?:\d+(?:\.\d+)?|\.\d+)(?:[eE][+-]?\d+)?(?:%|[a-zA-Z]+)?';

    private const string WHITESPACE = " \t\n\r\f\v";

    /**
     * Bytes at which findStatementEnd() stops to look: a subclass adds the first byte of the
     * constructs that its opaqueLength() skips.
     */
    protected const string STATEMENT_BYTES = "\"'/\\{};(";

    /**
     * Functional pseudo-classes and pseudo-elements whose arguments are selectors.
     */
    private const array SELECTOR_PSEUDOS = [
        'is', 'where', 'has', 'not', 'matches', 'any', '-webkit-any', '-moz-any',
        'host', 'host-context', 'slotted', 'cue', 'cue-region', 'global', 'local', 'deep',
        'current', 'past', 'future',
    ];

    /**
     * Functions of an at-rule prelude whose arguments are conditions: "name: value" or a range.
     */
    private const array CONDITION_FUNCTIONS = ['supports', 'style', 'media', 'scroll-state'];

    private const array AT_RULE_OPERATORS = ['and', 'or', 'not', 'only'];

    private string $mode = self::MODE_STATEMENT;

    /**
     * Number of open blocks.
     */
    private int $depth = 0;

    /**
     * Open parentheses and brackets of the current statement, innermost last.
     *
     * @var list<string>
     */
    private array $contexts = [];

    /**
     * Position inside an attribute selector: 0 name, 1 after the operator, 2 after the value.
     */
    private int $attributePhase = 0;

    /**
     * Pseudo-class or pseudo-element emitted just before, to classify its arguments.
     */
    private string $lastPseudo = '';

    /**
     * Lowercase name of the at-rule whose prelude is being read, such as "@media".
     */
    private string $atRule = '';

    /**
     * Whether a token of the current at-rule prelude was already read.
     */
    private bool $preludeStarted = false;

    /**
     * Where a declaration that lacks its ";" ends, because a rule starts on a later line.
     */
    private int $declarationEnd = -1;

    /**
     * Context that the "(" right after a function name opens.
     */
    private ?string $pendingCallContext = null;

    public function getIdentifier(): string
    {
        return 'css';
    }

    public function parse(string $code): ParsedStream
    {
        $this->resetState();
        $tokens = [];
        $position = 0;
        $length = strlen($code);

        while ($position < $length) {
            [$tokenLength, $scope] = $this->scanToken($code, $position, $length);

            // Defensive fallback: every iteration must consume at least one byte. When no rule
            // matches the current input (or a rule matches an empty string), the current
            // character is emitted as punctuation and the parser moves past it, so malformed or
            // unexpected input can never stall the loop. Only ASCII reaches this branch: bytes
            // of multibyte UTF-8 characters are always consumed by identifier or value rules.
            if ($tokenLength < 1) {
                $tokenLength = 1;
                $scope = Scope::Punctuation;
            }

            $tokens[] = new ParsedToken(substr($code, $position, $tokenLength), $scope);
            $position += $tokenLength;
        }

        $this->resetState();

        return new ParsedStream($tokens);
    }

    protected function parseComment(string $code, int $position): string
    {
        $end = strpos($code, '*/', $position + 2);

        return false === $end ? substr($code, $position) : substr($code, $position, $end + 2 - $position);
    }

    protected function parseAtRule(string $code, int $position): string
    {
        return '@' . (1 === preg_match('/\G[a-zA-Z-]++/', $code, $match, 0, $position + 1) ? $match[0] : '');
    }

    protected function parseQuotedString(string $code, int $position): string
    {
        $pattern = '"' === $code[$position] ? '/\G"(?:[^"\\\\]++|\\\\.)*+"?/s' : "/\\G'(?:[^'\\\\]++|\\\\.)*+'?/s";

        return 1 === preg_match($pattern, $code, $match, 0, $position) ? $match[0] : $code[$position];
    }

    /**
     * Scope of a simple selector: type, class, ID, pseudo-class or pseudo-element.
     */
    protected function determineSelectorScope(string $selector): Scope
    {
        return Scope::TagName;
    }

    /**
     * Scope of a word in a declaration value or an at-rule prelude.
     */
    protected function determineValueScope(string $value): Scope
    {
        $first = $value[0] ?? '';

        if ('' !== $first && str_contains('0123456789+-.', $first) && 1 === preg_match('/^' . self::NUMBER . '$/', $value)) {
            return Scope::Number;
        }

        if ('#' === $first && 1 === preg_match('/^#[0-9a-fA-F]{3,8}$/', $value)) {
            return Scope::BuiltInConstant;
        }

        if (str_starts_with($value, '--')) {
            return Scope::Variable;
        }

        return Scope::AttributeValue;
    }

    /**
     * Extension point for subclasses, called for every token after whitespace.
     *
     * Returns the length and scope of a token of the extended syntax at the position, or null
     * to let the CSS rules read it. A subclass reads the scanner state with getMode(),
     * getDepth() and getContext(), and changes it with setMode() and pushContext().
     *
     * @return array{int, Scope}|null
     */
    protected function scanExtension(string $code, int $position, int $length): ?array
    {
        return null;
    }

    /**
     * Decides whether the statement at the position is a rule (selector and block) or a
     * declaration.
     */
    protected function startsRule(string $code, int $position, int $length): bool
    {
        [$terminator, $end] = $this->findStatementEnd($code, $position, $length);

        $name = 1 === preg_match('/\G\*?' . self::IDENTIFIER . '/', $code, $match, 0, $position) ? $match[0] : '';
        $colon = $this->skipWhitespace($code, $position + strlen($name));
        $hasColon = '' !== $name && ':' === ($code[$colon] ?? '');

        // A custom property is always a declaration: its value may hold braces.
        if ($hasColon && str_starts_with($name, '--')) {
            return false;
        }

        if ('{' === $terminator) {
            // Inside a block, "name: value" is a declaration: a pseudo-class never has a space
            // after its colon. When the "{" is on a later line, the declaration lacks its ";"
            // and ends at the line break before the rule that follows it.
            if ($this->depth > 0 && $hasColon && strspn($code, self::WHITESPACE, $colon + 1) > 0) {
                $lineBreak = strrpos($code, "\n", $end - $length);
                if (false !== $lineBreak && $lineBreak > $colon) {
                    $this->declarationEnd = $lineBreak + 1;
                }

                return false;
            }

            return true;
        }

        if ($this->depth > 0) {
            return false;
        }

        // At the top level a declaration only appears in an inline style snippet: accept
        // "name: value" when it ends with a semicolon or has a space after the colon.
        if (!$hasColon) {
            return true;
        }

        return ';' !== $terminator && $this->skipWhitespace($code, $colon + 1) === $colon + 1;
    }

    /**
     * Finds the first "{", "}" or ";" from the position, outside strings, comments and url().
     *
     * A ";" inside parentheses counts too: a selector never has one, so a statement that has
     * one is a declaration either way. The scanner skips the same constructs, so a statement
     * never ends inside a span that this lookahead skipped, and the lookaheads of successive
     * statements do not overlap, apart from a declaration that lacks its ";".
     *
     * @return array{string, int} The terminator ("" at the end of the input) and its position
     */
    private function findStatementEnd(string $code, int $position, int $length): array
    {
        $index = $position;

        while ($index < $length) {
            $index += strcspn($code, static::STATEMENT_BYTES, $index);
            if ($index >= $length) {
                break;
            }

            $char = $code[$index];
            if ('{' === $char || '}' === $char || ';' === $char) {
                return [$char, $index];
            }

            $index += max(1, $this->opaqueLength($code, $index));
        }

        return ['', $length];
    }

    /**
     * Length of a string, a comment, an escape or the "(" and body of url() starting at the
     * index, which findStatementEnd() skips. Returns 0 when none starts there.
     */
    protected function opaqueLength(string $code, int $index): int
    {
        $char = $code[$index];

        if ('"' === $char || "'" === $char) {
            return max(1, strlen($this->parseQuotedString($code, $index)));
        }

        if ('/' === $char && '*' === ($code[$index + 1] ?? '')) {
            return max(2, strlen($this->parseComment($code, $index)));
        }

        if ('(' === $char && $index >= 3 && 0 === substr_compare($code, 'url', $index - 3, 3, true)
            && ($index < 4 || 1 !== preg_match('/[\w\x80-\xff\\\\-]/', $code[$index - 4]))) {
            return 1 + $this->urlBodyLength($code, $index + 1);
        }

        return '\\' === $char ? 2 : 0;
    }

    protected function getMode(): string
    {
        return $this->mode;
    }

    protected function setMode(string $mode): void
    {
        $this->mode = $mode;
    }

    protected function getDepth(): int
    {
        return $this->depth;
    }

    /**
     * The innermost open context, or null outside parentheses and brackets.
     */
    protected function getContext(): ?string
    {
        return [] === $this->contexts ? null : $this->contexts[array_key_last($this->contexts)];
    }

    protected function pushContext(string $context): void
    {
        $this->contexts[] = $context;
    }

    private function resetState(): void
    {
        $this->mode = self::MODE_STATEMENT;
        $this->depth = 0;
        $this->contexts = [];
        $this->attributePhase = 0;
        $this->lastPseudo = '';
        $this->atRule = '';
        $this->preludeStarted = false;
        $this->declarationEnd = -1;
        $this->pendingCallContext = null;
    }

    /**
     * Returns the length and scope of the token at the current position.
     *
     * A length of 0 means that no rule matched; the caller then applies its fallback.
     *
     * @return array{int, Scope}
     */
    private function scanToken(string $code, int $position, int $length): array
    {
        $whitespace = strspn($code, self::WHITESPACE, $position);
        if ($whitespace > 0) {
            return [$whitespace, Scope::Whitespace];
        }

        // The "(" of a function call is punctuation, like its ")".
        if (null !== $this->pendingCallContext) {
            $callContext = $this->pendingCallContext;
            $this->pendingCallContext = null;
            if ('(' === $code[$position]) {
                $this->contexts[] = $callContext;

                return [1, Scope::Punctuation];
            }
        }

        if ($this->declarationEnd >= 0 && $position >= $this->declarationEnd) {
            $this->endStatement();
        }

        $extension = $this->scanExtension($code, $position, $length);
        if (null !== $extension) {
            return $extension;
        }

        $char = $code[$position];
        $context = $this->getContext();

        // Inside url(...) a comment marker or a semicolon belongs to the URL.
        if (self::CONTEXT_URL === $context && '{' !== $char && '}' !== $char) {
            return $this->scanUrl($code, $position, $char);
        }

        if ('/' === $char && '*' === ($code[$position + 1] ?? '')) {
            return [strlen($this->parseComment($code, $position)), Scope::Comment];
        }

        if ('{' === $char || '}' === $char || ';' === $char) {
            return $this->scanDelimiter($char);
        }

        if (self::CONTEXT_ATTRIBUTE === $context) {
            return $this->scanAttributeSelector($code, $position, $char);
        }

        if (self::MODE_STATEMENT === $this->mode) {
            if ('@' === $char) {
                return $this->scanAtRuleName($code, $position);
            }

            $this->mode = $this->startsRule($code, $position, $length) ? self::MODE_SELECTOR : self::MODE_PROPERTY;
        }

        if (self::CONTEXT_SELECTOR_LIST === $context || self::CONTEXT_PSEUDO_ARGUMENTS === $context) {
            return $this->scanSelector($code, $position, $char, $context);
        }

        return match ($this->mode) {
            self::MODE_SELECTOR => $this->scanSelector($code, $position, $char, $context),
            self::MODE_PROPERTY => $this->scanProperty($code, $position, $char),
            default => $this->scanValue($code, $position, $char, $context),
        };
    }

    private function endStatement(): void
    {
        $this->mode = self::MODE_STATEMENT;
        $this->contexts = [];
        $this->lastPseudo = '';
        $this->atRule = '';
        $this->declarationEnd = -1;
    }

    /**
     * @return array{int, Scope}
     */
    private function scanDelimiter(string $char): array
    {
        if (';' === $char) {
            // Inside parentheses a semicolon belongs to the value, as in if(a: 1; else: 2).
            if ([] === $this->contexts) {
                $this->endStatement();
            }

            return [1, Scope::Punctuation];
        }

        // Braces close every open parenthesis or bracket, so unbalanced input recovers here.
        $this->depth = '{' === $char ? $this->depth + 1 : max(0, $this->depth - 1);
        $this->endStatement();

        return [1, Scope::Punctuation];
    }

    /**
     * @return array{int, Scope}
     */
    private function scanAtRuleName(string $code, int $position): array
    {
        $name = $this->parseAtRule($code, $position);
        $this->atRule = strtolower($name);
        $this->preludeStarted = false;
        // The prelude of @page is a page selector such as ":first".
        $this->mode = '@page' === $this->atRule ? self::MODE_SELECTOR : self::MODE_AT_RULE;

        return [strlen($name), '@function' === $this->atRule ? Scope::KeywordDeclaration : Scope::Keyword];
    }

    /**
     * @return array{int, Scope}
     */
    private function scanUrl(string $code, int $position, string $char): array
    {
        if ('"' === $char || "'" === $char) {
            return [strlen($this->parseQuotedString($code, $position)), Scope::String];
        }

        if (')' === $char) {
            array_pop($this->contexts);

            return [1, Scope::Punctuation];
        }

        if (1 === preg_match('/\G(?:\\\\.|[^\\\\)\s\'"{}])++/s', $code, $match, 0, $position)) {
            return [strlen($match[0]), Scope::String];
        }

        return [0, Scope::Punctuation];
    }

    /**
     * @return array{int, Scope}
     */
    private function scanAttributeSelector(string $code, int $position, string $char): array
    {
        if (']' === $char) {
            array_pop($this->contexts);

            return [1, Scope::Punctuation];
        }

        $operatorLength = match (true) {
            '=' === $char => 1,
            str_contains('~|^$*', $char) && '=' === ($code[$position + 1] ?? '') => 2,
            default => 0,
        };
        if ($operatorLength > 0) {
            $this->attributePhase = 1;

            return [$operatorLength, Scope::Operator];
        }

        if ('"' === $char || "'" === $char) {
            $this->attributePhase = 2;

            return [strlen($this->parseQuotedString($code, $position)), Scope::String];
        }

        if (1 === preg_match('/\G(?:\\\\.|[\w\x80-\xff-])++/s', $code, $match, 0, $position)) {
            $scope = match ($this->attributePhase) {
                0 => $this->determineSelectorScope($match[0]),
                1 => Scope::TagAttributeValue,
                default => Scope::Keyword,
            };
            if (1 === $this->attributePhase) {
                $this->attributePhase = 2;
            }

            return [strlen($match[0]), $scope];
        }

        return [0, Scope::Punctuation];
    }

    /**
     * @return array{int, Scope}
     */
    private function scanSelector(string $code, int $position, string $char, ?string $context): array
    {
        $lastPseudo = $this->lastPseudo;
        $this->lastPseudo = '';

        if (self::CONTEXT_PSEUDO_ARGUMENTS === $context) {
            $token = $this->scanPseudoArgument($code, $position, $char);
            if (null !== $token) {
                return $token;
            }
        }

        if ('"' === $char || "'" === $char) {
            return [strlen($this->parseQuotedString($code, $position)), Scope::String];
        }

        if ('[' === $char) {
            $this->contexts[] = self::CONTEXT_ATTRIBUTE;
            $this->attributePhase = 0;

            return [1, Scope::Punctuation];
        }

        if ('(' === $char) {
            $name = strtolower(ltrim($lastPseudo, ':'));
            $this->contexts[] = '' !== $name && !in_array($name, self::SELECTOR_PSEUDOS, true)
                ? self::CONTEXT_PSEUDO_ARGUMENTS
                : self::CONTEXT_SELECTOR_LIST;

            return [1, Scope::Punctuation];
        }

        if (')' === $char) {
            array_pop($this->contexts);

            return [1, Scope::Punctuation];
        }

        // Type, class, pseudo-class and pseudo-element selectors, then ID selectors.
        if (1 === preg_match('/\G(?:::?|\.)?' . self::IDENTIFIER . '|\G#(?:[\w\x80-\xff-]|\\\\[^\n])++/', $code, $match, 0, $position)) {
            if (':' === $char) {
                $this->lastPseudo = $match[0];
            }

            return [strlen($match[0]), $this->determineSelectorScope($match[0])];
        }

        // Keyframe selectors such as 50%.
        if (1 === preg_match('/\G(?:\d+(?:\.\d+)?|\.\d+)%?/', $code, $match, 0, $position)) {
            return [strlen($match[0]), Scope::Number];
        }

        return match ($char) {
            '*' => [1, Scope::TagName],
            '&' => [1, Scope::Operator],
            '>', '+', '~', ',', '|', ':' => [1, Scope::Punctuation],
            default => [0, Scope::Punctuation],
        };
    }

    /**
     * Arguments of :nth-child(), :lang(), :dir() and similar pseudo-classes.
     *
     * @return array{int, Scope}|null
     */
    private function scanPseudoArgument(string $code, int $position, string $char): ?array
    {
        // The An+B steps: "2n", "-n", "+3"; "odd" and "even" are words.
        if (1 === preg_match('/\G[+-]?(?:\d*n|\d+)(?![\w\x80-\xff\\\\-])/i', $code, $match, 0, $position)) {
            return [strlen($match[0]), Scope::Number];
        }

        if ($this->isKeywordAt($code, $position, 'of')) {
            // ":nth-child(2n of .item)": a selector list follows.
            array_pop($this->contexts);
            $this->contexts[] = self::CONTEXT_SELECTOR_LIST;

            return [2, Scope::Keyword];
        }

        if (1 === preg_match('/\G' . self::IDENTIFIER . '/', $code, $match, 0, $position)) {
            return [strlen($match[0]), Scope::AttributeValue];
        }

        if ('+' === $char || '-' === $char) {
            return [1, Scope::Operator];
        }

        return null;
    }

    /**
     * @return array{int, Scope}
     */
    private function scanProperty(string $code, int $position, string $char): array
    {
        if (':' === $char) {
            $this->mode = self::MODE_VALUE;

            return [1, Scope::Punctuation];
        }

        // "*zoom" and "_height" are legacy Internet Explorer property hacks.
        if (1 === preg_match('/\G\*?' . self::IDENTIFIER . '/', $code, $match, 0, $position)) {
            return [strlen($match[0]), str_starts_with($match[0], '--') ? Scope::Variable : Scope::AttributeName];
        }

        // Malformed declaration without a name: read the rest as a value.
        $this->mode = self::MODE_VALUE;

        return $this->scanValue($code, $position, $char, $this->getContext());
    }

    /**
     * Declaration values and at-rule preludes.
     *
     * @return array{int, Scope}
     */
    private function scanValue(string $code, int $position, string $char, ?string $context): array
    {
        $inAtRule = self::MODE_AT_RULE === $this->mode;
        $firstInPrelude = $inAtRule && !$this->preludeStarted;
        if ($inAtRule) {
            $this->preludeStarted = true;
        }

        if ('"' === $char || "'" === $char) {
            return [strlen($this->parseQuotedString($code, $position)), Scope::String];
        }

        if ('!' === $char) {
            $keyword = $this->skipWhitespace($code, $position + 1);
            if ($this->isKeywordAt($code, $keyword, 'important')) {
                return [$keyword + 9 - $position, Scope::Keyword];
            }
        }

        if (('-' === $char || '_' === $char || '\\' === $char || ctype_alpha($char) || $char >= "\x80")
            && 1 === preg_match('/\G' . self::IDENTIFIER . '/', $code, $match, 0, $position)) {
            $word = $match[0];
            $wordLength = strlen($word);

            if ('(' === ($code[$position + $wordLength] ?? '')) {
                // "@function --name(--a, --b)": the name is a definition, the "(" opens the
                // parameter list as the next token.
                if ($firstInPrelude && '@function' === $this->atRule) {
                    return [$wordLength, Scope::FunctionDefinition];
                }

                $function = strtolower($word);
                $this->pendingCallContext = match (true) {
                    'url' === $function => self::CONTEXT_URL,
                    'if' === $function && !$inAtRule => self::CONTEXT_CONDITION,
                    $inAtRule && in_array($function, self::CONDITION_FUNCTIONS, true) => self::CONTEXT_FEATURE,
                    $inAtRule && 'selector' === $function => self::CONTEXT_SELECTOR_LIST,
                    default => self::CONTEXT_FUNCTION,
                };

                return [$wordLength, Scope::FunctionCall];
            }

            if ($inAtRule) {
                $scope = $this->determinePreludeWordScope($word, $context);
                if (null !== $scope) {
                    return [$wordLength, $scope];
                }
            } elseif (self::CONTEXT_CONDITION === $context && 0 === strcasecmp($word, 'else')) {
                return [$wordLength, Scope::Keyword];
            }
        }

        if ('(' === $char) {
            $this->contexts[] = match (true) {
                !$inAtRule, '@function' === $this->atRule => self::CONTEXT_FUNCTION,
                '@scope' === $this->atRule => self::CONTEXT_SELECTOR_LIST,
                default => self::CONTEXT_FEATURE,
            };

            return [1, Scope::Punctuation];
        }

        if (')' === $char) {
            array_pop($this->contexts);

            return [1, Scope::Punctuation];
        }

        if (':' === $char) {
            // In "(min-width: 768px)" the words after the colon are values.
            if (self::CONTEXT_FEATURE === $context) {
                array_pop($this->contexts);
                $this->contexts[] = self::CONTEXT_FEATURE_VALUE;
            }

            return [1, Scope::Punctuation];
        }

        if (',' === $char || '[' === $char || ']' === $char) {
            return [1, Scope::Punctuation];
        }

        if (str_contains('<>=/*', $char)) {
            return [('<' === $char || '>' === $char) && '=' === ($code[$position + 1] ?? '') ? 2 : 1, Scope::Operator];
        }

        // A sign is an operator unless a number or a word follows it: "a - b", but "-1px".
        if ('+' === $char || '-' === $char) {
            $next = $code[$position + 1] ?? ' ';
            if (!ctype_alnum($next) && !str_contains('_.\\-', $next) && $next < "\x80") {
                return [1, Scope::Operator];
            }
        }

        if (1 !== preg_match('/\G(?:\\\\.|[^\\\\\s;{}()\[\],:!\'"\/*=<>])++/s', $code, $match, 0, $position)) {
            return [0, Scope::Punctuation];
        }

        return [strlen($match[0]), $this->determineValueScope($match[0])];
    }

    /**
     * Scope of an identifier in an at-rule prelude, or null for the value scopes.
     */
    private function determinePreludeWordScope(string $word, ?string $context): ?Scope
    {
        if (str_starts_with($word, '--')) {
            return Scope::Variable;
        }

        $lower = strtolower($word);

        if ((null === $context || self::CONTEXT_FEATURE === $context) && in_array($lower, self::AT_RULE_OPERATORS, true)) {
            return Scope::KeywordOperator;
        }

        // The feature name of "(min-width: 768px)" and of the range "(400px <= width)".
        if (self::CONTEXT_FEATURE === $context) {
            return Scope::AttributeName;
        }

        if (null !== $context) {
            return null;
        }

        return match (true) {
            '@namespace' === $this->atRule => Scope::NamespaceName,
            '@scope' === $this->atRule && 'to' === $lower => Scope::Keyword,
            default => null,
        };
    }

    /**
     * Length of the body of url() from the position, up to ")" or a brace. A comment marker
     * or a ";" belongs to the body, as in scanUrl().
     */
    private function urlBodyLength(string $code, int $position): int
    {
        $length = strlen($code);
        $index = $position;

        while ($index < $length) {
            $index += strcspn($code, ")\"'\\#{}", $index);
            if ($index >= $length || str_contains('){}', $code[$index])) {
                break;
            }

            $index += max(1, $this->opaqueLength($code, $index));
        }

        return min($index, $length) - $position;
    }

    private function skipWhitespace(string $code, int $position): int
    {
        return $position + strspn($code, self::WHITESPACE, $position);
    }

    /**
     * Whether the case-insensitive keyword starts at the position and is not followed by
     * an identifier character.
     */
    private function isKeywordAt(string $code, int $position, string $keyword): bool
    {
        $keywordLength = strlen($keyword);

        return 0 === strncasecmp(substr($code, $position, $keywordLength), $keyword, $keywordLength)
            && 1 !== preg_match('/\G[\w\x80-\xff\\\\-]/', $code, $match, 0, $position + $keywordLength);
    }
}
