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

namespace Alto\Code\Highlight\Language\JavaScript;

use Alto\Code\Highlight\Parser\ParsedStream;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;

/**
 * JavaScript Semantic Parser - Pass 2: Context-Aware Scope Assignment.
 *
 * Takes tokens from the lexer and assigns semantic scopes based on context.
 * This is where we distinguish function definitions from calls, class names from instantiations, etc.
 *
 * @internal
 *
 * @final Not declared final to allow test doubles, but treat as final in production code
 *
 * @author Simon André <smn.andre@gmail.com>
 */
class JavaScriptSemanticParser
{
    private JavaScriptState $state = JavaScriptState::TopLevel;

    /**
     * @var list<JavaScriptState>
     */
    private array $stateStack = [];

    /**
     * Source text rebuilt from the tokens, for lookahead past the next token.
     */
    private string $code = '';

    /**
     * Byte offset of each token in $code.
     *
     * @var list<int>
     */
    private array $offsets = [];

    /**
     * Parse tokens and assign semantic scopes.
     *
     * @param list<JavaScriptToken> $tokens
     */
    public function parse(array $tokens): ParsedStream
    {
        $this->state = JavaScriptState::TopLevel;
        $this->stateStack = [];
        $this->code = '';
        $this->offsets = [];
        foreach ($tokens as $token) {
            $this->offsets[] = strlen($this->code);
            $this->code .= $token->text;
        }
        $parsedTokens = [];

        for ($i = 0; $i < count($tokens); ++$i) {
            $token = $tokens[$i];
            $scope = $this->determineScope($token, $tokens, $i);

            $parsedTokens[] = new ParsedToken(
                text: $token->text,
                scope: $scope,
            );

            // Update state based on token
            $this->updateState($token, $tokens, $i);
        }

        return new ParsedStream($parsedTokens);
    }

    /**
     * Determine the semantic scope for a token based on context.
     *
     * @param list<JavaScriptToken> $tokens
     */
    private function determineScope(JavaScriptToken $token, array $tokens, int $index): Scope
    {
        return match ($token->type) {
            JavaScriptTokenType::Whitespace => Scope::Whitespace,
            JavaScriptTokenType::Comment => Scope::Comment,
            JavaScriptTokenType::String => Scope::String,
            JavaScriptTokenType::TemplateLiteral => Scope::String,
            JavaScriptTokenType::TemplateExpression => Scope::StringTemplateExpression,
            JavaScriptTokenType::Regex => Scope::RegExp,
            JavaScriptTokenType::Number => Scope::Number,
            JavaScriptTokenType::BooleanLiteral => Scope::Boolean,
            JavaScriptTokenType::NullLiteral => Scope::Null,
            JavaScriptTokenType::Operator => Scope::Operator,
            JavaScriptTokenType::Punctuation => Scope::Punctuation,
            JavaScriptTokenType::Text => Scope::MarkupText,
            JavaScriptTokenType::Keyword => $this->isPropertyName($tokens, $index) || $this->isAccessorWordUsedAsName($token, $tokens, $index)
                ? $this->classifyIdentifierDefault($token, $tokens, $index)
                : $this->classifyKeyword($token->text),
            JavaScriptTokenType::Identifier => $this->classifyIdentifier($token, $tokens, $index),
        };
    }

    private function classifyKeyword(string $text): Scope
    {
        $declarationKeywords = ['class', 'function', 'const', 'let', 'var', 'import', 'export'];
        $controlKeywords = ['if', 'else', 'for', 'while', 'do', 'switch', 'case', 'break', 'continue', 'return', 'throw', 'try', 'catch', 'finally'];
        $operatorKeywords = ['new', 'typeof', 'instanceof', 'delete', 'void'];

        if (in_array($text, $declarationKeywords, true)) {
            return Scope::KeywordDeclaration;
        }

        if (in_array($text, $controlKeywords, true)) {
            return Scope::KeywordControl;
        }

        if (in_array($text, $operatorKeywords, true)) {
            return Scope::KeywordOperator;
        }

        if ('this' === $text) {
            return Scope::VariableThis;
        }

        return Scope::Keyword;
    }

    /**
     * Classify identifier based on parser state and lookahead.
     *
     * @param list<JavaScriptToken> $tokens
     */
    private function classifyIdentifier(JavaScriptToken $token, array $tokens, int $index): Scope
    {
        // Use state machine for context-aware classification
        return match ($this->state) {
            JavaScriptState::ExpectingClassName => Scope::TypeDefinition,
            JavaScriptState::ExpectingFunctionName => Scope::FunctionDefinition,
            JavaScriptState::ExpectingMethodName => Scope::FunctionDefinition,
            JavaScriptState::ExpectingImportSpecifier => Scope::Variable,
            JavaScriptState::ExpectingExportName => Scope::Variable,
            default => $this->classifyIdentifierDefault($token, $tokens, $index),
        };
    }

    /**
     * Classify identifier when not in a special state.
     *
     * @param list<JavaScriptToken> $tokens
     */
    private function classifyIdentifierDefault(JavaScriptToken $token, array $tokens, int $index): Scope
    {
        if ($this->isClassReference($tokens, $index)) {
            return Scope::TypeReference;
        }

        // Look ahead for function call pattern: identifier( or obj.method(, or a tagged template
        $nextNonWhitespace = $this->peekNextNonWhitespace($tokens, $index);
        if (null !== $nextNonWhitespace && ('(' === $nextNonWhitespace->text || JavaScriptTokenType::TemplateLiteral === $nextNonWhitespace->type)) {
            return Scope::FunctionCall;
        }

        // A name bound to a function: "const add = (a, b) => a + b", "{ run: function () {} }"
        $end = $this->offsets[$index] + strlen($token->text);
        if (JavaScriptScanner::isFunctionAssignment($this->code, $end) || $this->isFunctionValuedKey($tokens, $index)) {
            return Scope::FunctionDefinition;
        }

        // Default to variable
        return Scope::Variable;
    }

    /**
     * Whether "get" or "set" is a plain name rather than an accessor keyword: an accessor
     * is followed by the property name ("get size()"), a name by anything else
     * ("get(key)", "const set = new Set()").
     *
     * @param list<JavaScriptToken> $tokens
     */
    private function isAccessorWordUsedAsName(JavaScriptToken $token, array $tokens, int $index): bool
    {
        if ('get' !== $token->text && 'set' !== $token->text) {
            return false;
        }

        $next = $this->peekNextNonWhitespace($tokens, $index);

        return null === $next || !(
            in_array($next->type, [JavaScriptTokenType::Identifier, JavaScriptTokenType::Keyword, JavaScriptTokenType::String, JavaScriptTokenType::Number], true)
            || '[' === $next->text
        );
    }

    /**
     * Whether the identifier is an object literal key whose value is a function:
     * "{ run: function () {} }", "{ handler: (event) => {} }".
     *
     * @param list<JavaScriptToken> $tokens
     */
    private function isFunctionValuedKey(array $tokens, int $index): bool
    {
        $previous = $this->findPreviousSignificantIndex($tokens, $index);
        if (null === $previous || !in_array($tokens[$previous]->text, ['{', ','], true)) {
            return false;
        }

        $colon = $this->findNextSignificantIndex($tokens, $index);
        if (null === $colon || ':' !== $tokens[$colon]->text) {
            return false;
        }

        return JavaScriptScanner::isFunctionExpression($this->code, $this->offsets[$colon] + 1);
    }

    /**
     * Update the parser state based on the current token.
     *
     * @param list<JavaScriptToken> $tokens
     */
    private function updateState(JavaScriptToken $token, array $tokens, int $index): void
    {
        // A keyword used as a property name (promise.catch, obj.class) changes nothing
        if (JavaScriptTokenType::Keyword === $token->type && $this->isPropertyName($tokens, $index)) {
            return;
        }

        // State transitions based on keywords
        if (JavaScriptTokenType::Keyword === $token->type) {
            if ('class' === $token->text) {
                $this->state = JavaScriptState::ExpectingClassName;

                return;
            }

            if ('function' === $token->text) {
                $this->state = JavaScriptState::ExpectingFunctionName;

                return;
            }

            if ('import' === $token->text) {
                $this->state = JavaScriptState::ExpectingImportSpecifier;

                return;
            }

            if ('export' === $token->text) {
                $this->state = JavaScriptState::ExpectingExportName;

                return;
            }

            // class extends Base {}: the anonymous class has no name to expect
            if ('extends' === $token->text && JavaScriptState::ExpectingClassName === $this->state) {
                $this->state = JavaScriptState::TopLevel;

                return;
            }
        }

        if (
            JavaScriptState::ExpectingImportSpecifier === $this->state
            || JavaScriptState::ExpectingExportName === $this->state
        ) {
            $this->updateModuleClauseState($token);

            return;
        }

        // After seeing a class/function name, return to top level
        if (
            JavaScriptState::ExpectingClassName === $this->state
            || JavaScriptState::ExpectingFunctionName === $this->state
            || JavaScriptState::ExpectingMethodName === $this->state
        ) {
            if (JavaScriptTokenType::Identifier === $token->type) {
                $this->state = JavaScriptState::TopLevel;

                return;
            }
        }

        // Enter function params after seeing (
        if ('(' === $token->text && JavaScriptState::ExpectingFunctionName === $this->state) {
            $this->state = JavaScriptState::InFunctionParams;

            return;
        }

        // Enter function/class body after seeing {
        if ('{' === $token->text) {
            $this->pushState($this->state);
            if (JavaScriptState::InFunctionParams === $this->state || JavaScriptState::ExpectingFunctionName === $this->state) {
                $this->state = JavaScriptState::InFunctionBody;
            } elseif (JavaScriptState::ExpectingClassName === $this->state) {
                $this->state = JavaScriptState::InClassBody;
            }

            return;
        }

        // Exit block on }
        if ('}' === $token->text) {
            $this->popState();

            return;
        }
    }

    /**
     * End an import or export clause.
     *
     * The clause ends at its module string, at a semicolon, at the next keyword
     * (export const, export default, import ... from), or at the call or member
     * access of a dynamic import() or import.meta. A brace list keeps the clause
     * open and returns to the top level when it closes.
     */
    private function updateModuleClauseState(JavaScriptToken $token): void
    {
        if ('{' === $token->text) {
            $this->pushState(JavaScriptState::TopLevel);

            return;
        }

        if ('}' === $token->text) {
            $this->popState();

            return;
        }

        if (
            JavaScriptTokenType::String === $token->type
            || JavaScriptTokenType::TemplateLiteral === $token->type
            || JavaScriptTokenType::Keyword === $token->type
            || in_array($token->text, [';', '(', '.'], true)
        ) {
            $this->state = JavaScriptState::TopLevel;
        }
    }

    /**
     * Whether the token follows a member access operator (obj.name, obj?.name).
     *
     * @param list<JavaScriptToken> $tokens
     */
    private function isPropertyName(array $tokens, int $index): bool
    {
        $previous = $this->findPreviousSignificantIndex($tokens, $index);
        if (null === $previous) {
            return false;
        }

        return '.' === $tokens[$previous]->text || '?.' === $tokens[$previous]->text;
    }

    /**
     * Whether the identifier names a class in a syntactic type position.
     *
     * Matches the last name of a dotted path that follows new, extends or
     * instanceof: new Map(), new ns.Widget(), class A extends B, x instanceof Foo.
     * After extends and instanceof, a name followed by ( is a call instead.
     *
     * @param list<JavaScriptToken> $tokens
     */
    private function isClassReference(array $tokens, int $index): bool
    {
        $next = $this->peekNextNonWhitespace($tokens, $index);
        if (null !== $next && ('.' === $next->text || '?.' === $next->text)) {
            return false;
        }

        $current = $index;
        while (null !== $previous = $this->findPreviousSignificantIndex($tokens, $current)) {
            $token = $tokens[$previous];

            if (JavaScriptTokenType::Keyword === $token->type) {
                if ('new' === $token->text) {
                    return true;
                }

                if ('extends' === $token->text || 'instanceof' === $token->text) {
                    return null === $next || '(' !== $next->text;
                }

                return false;
            }

            if ('.' !== $token->text) {
                return false;
            }

            $owner = $this->findPreviousSignificantIndex($tokens, $previous);
            if (null === $owner || JavaScriptTokenType::Identifier !== $tokens[$owner]->type) {
                return false;
            }

            $current = $owner;
        }

        return false;
    }

    /**
     * Find the index of the previous token that is neither whitespace nor a comment.
     *
     * @param list<JavaScriptToken> $tokens
     */
    private function findPreviousSignificantIndex(array $tokens, int $currentIndex): ?int
    {
        for ($i = $currentIndex - 1; $i >= 0; --$i) {
            $type = $tokens[$i]->type;
            if (JavaScriptTokenType::Whitespace !== $type && JavaScriptTokenType::Comment !== $type) {
                return $i;
            }
        }

        return null;
    }

    /**
     * Find the index of the next token that is neither whitespace nor a comment.
     *
     * @param list<JavaScriptToken> $tokens
     */
    private function findNextSignificantIndex(array $tokens, int $currentIndex): ?int
    {
        for ($i = $currentIndex + 1; $i < count($tokens); ++$i) {
            $type = $tokens[$i]->type;
            if (JavaScriptTokenType::Whitespace !== $type && JavaScriptTokenType::Comment !== $type) {
                return $i;
            }
        }

        return null;
    }

    /**
     * Peek at the next non-whitespace token.
     *
     * @param list<JavaScriptToken> $tokens
     */
    private function peekNextNonWhitespace(array $tokens, int $currentIndex): ?JavaScriptToken
    {
        for ($i = $currentIndex + 1; $i < count($tokens); ++$i) {
            if (JavaScriptTokenType::Whitespace !== $tokens[$i]->type) {
                return $tokens[$i];
            }
        }

        return null;
    }

    private function pushState(JavaScriptState $state): void
    {
        $this->stateStack[] = $state;
    }

    private function popState(): void
    {
        $this->state = array_pop($this->stateStack) ?? JavaScriptState::TopLevel;
    }
}
