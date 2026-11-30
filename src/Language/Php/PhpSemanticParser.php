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

namespace Alto\Code\Highlight\Language\Php;

use Alto\Code\Highlight\Parser\ParsedStream;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;

/**
 * The Semantic Parser builds context and assigns semantic meaning to tokens.
 *
 * This is Pass 2 of the two-pass architecture. It consumes the flat token
 * stream from the Lexer and uses a state machine to understand context.
 *
 * This is a simplified initial implementation. The full semantic parser
 * would be significantly more complex and handle all PHP 8.4+ syntax.
 *
 * @internal
 *
 * @final Not declared final to allow test doubles, but treat as final in production code
 *
 * @author Simon André <smn.andre@gmail.com>
 */
class PhpSemanticParser
{
    private const array NAME_TOKEN_IDS = [
        T_STRING,
        T_NAME_FULLY_QUALIFIED,
        T_NAME_QUALIFIED,
        T_NAME_RELATIVE,
        T_NS_C,
        T_DIR,
        T_FILE,
        T_METHOD_C,
        T_FUNC_C,
        T_CLASS_C,
        T_TRAIT_C,
        T_PROPERTY_C,
        T_LINE,
    ];

    private const array MAGIC_CONSTANTS = [
        '__CLASS__',
        '__FUNCTION__',
        '__METHOD__',
        '__NAMESPACE__',
        '__TRAIT__',
        '__PROPERTY__',
        '__FILE__',
        '__LINE__',
        '__DIR__',
    ];

    /**
     * Scope of each keyword token, by token id.
     *
     * Open and close tags are listed here too: they delimit PHP code and use the meta scope.
     */
    private const array KEYWORD_SCOPES = [
        T_OPEN_TAG => Scope::Meta,
        T_OPEN_TAG_WITH_ECHO => Scope::Meta,
        T_CLOSE_TAG => Scope::Meta,

        T_CLASS => Scope::KeywordDeclaration,
        T_INTERFACE => Scope::KeywordDeclaration,
        T_TRAIT => Scope::KeywordDeclaration,
        T_ENUM => Scope::KeywordDeclaration,
        T_FUNCTION => Scope::KeywordDeclaration,
        T_FN => Scope::KeywordDeclaration,
        T_NAMESPACE => Scope::KeywordDeclaration,
        T_CONST => Scope::KeywordDeclaration,
        T_USE => Scope::KeywordDeclaration,
        T_DECLARE => Scope::KeywordDeclaration,
        T_ENDDECLARE => Scope::KeywordDeclaration,
        T_GLOBAL => Scope::KeywordDeclaration,

        T_IF => Scope::KeywordControl,
        T_ELSE => Scope::KeywordControl,
        T_ELSEIF => Scope::KeywordControl,
        T_ENDIF => Scope::KeywordControl,
        T_WHILE => Scope::KeywordControl,
        T_ENDWHILE => Scope::KeywordControl,
        T_DO => Scope::KeywordControl,
        T_FOR => Scope::KeywordControl,
        T_ENDFOR => Scope::KeywordControl,
        T_FOREACH => Scope::KeywordControl,
        T_ENDFOREACH => Scope::KeywordControl,
        T_SWITCH => Scope::KeywordControl,
        T_ENDSWITCH => Scope::KeywordControl,
        T_CASE => Scope::KeywordControl,
        T_DEFAULT => Scope::KeywordControl,
        T_MATCH => Scope::KeywordControl,
        T_BREAK => Scope::KeywordControl,
        T_CONTINUE => Scope::KeywordControl,
        T_GOTO => Scope::KeywordControl,
        T_RETURN => Scope::KeywordControl,
        T_YIELD => Scope::KeywordControl,
        T_YIELD_FROM => Scope::KeywordControl,
        T_TRY => Scope::KeywordControl,
        T_CATCH => Scope::KeywordControl,
        T_FINALLY => Scope::KeywordControl,
        T_THROW => Scope::KeywordControl,
        T_EXIT => Scope::KeywordControl,
        T_ECHO => Scope::KeywordControl,
        T_PRINT => Scope::KeywordControl,
        T_INCLUDE => Scope::KeywordControl,
        T_INCLUDE_ONCE => Scope::KeywordControl,
        T_REQUIRE => Scope::KeywordControl,
        T_REQUIRE_ONCE => Scope::KeywordControl,

        T_NEW => Scope::KeywordOperator,
        T_CLONE => Scope::KeywordOperator,
        T_INSTANCEOF => Scope::KeywordOperator,
        T_LOGICAL_AND => Scope::KeywordOperator,
        T_LOGICAL_OR => Scope::KeywordOperator,
        T_LOGICAL_XOR => Scope::KeywordOperator,

        T_PUBLIC => Scope::StorageModifier,
        T_PROTECTED => Scope::StorageModifier,
        T_PRIVATE => Scope::StorageModifier,
        T_STATIC => Scope::StorageModifier,
        T_ABSTRACT => Scope::StorageModifier,
        T_FINAL => Scope::StorageModifier,
        T_READONLY => Scope::StorageModifier,
        T_VAR => Scope::StorageModifier,

        T_EXTENDS => Scope::Keyword,
        T_IMPLEMENTS => Scope::Keyword,
        T_AS => Scope::Keyword,
        T_INSTEADOF => Scope::Keyword,
        T_ARRAY => Scope::Keyword,
        T_LIST => Scope::Keyword,
        T_ISSET => Scope::Keyword,
        T_UNSET => Scope::Keyword,
        T_EMPTY => Scope::Keyword,
        T_EVAL => Scope::Keyword,
        T_HALT_COMPILER => Scope::Keyword,
    ];

    /**
     * Declaration keywords that read as a type name right after a type declaration keyword.
     */
    private const array TYPE_NAME_KEYWORD_IDS = [
        T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM, T_FUNCTION, T_NAMESPACE, T_CONST,
    ];

    private PhpState $state = PhpState::TopLevel;

    /**
     * @var list<PhpState>
     */
    private array $stateStack = [];

    /**
     * Type scope of each token in a type position, by token index.
     *
     * @var array<int, Scope>
     */
    private array $typeScopes = [];

    /**
     * State to restore once the function being declared ends.
     */
    private PhpState $stateBeforeFunction = PhpState::TopLevel;

    /**
     * Open brackets, innermost last: "(", "[", "{" or "#[" for an attribute group.
     *
     * @var list<string>
     */
    private array $brackets = [];

    /**
     * Parse a stream of tokens and assign semantic scopes.
     *
     * @param list<\PhpToken> $tokens
     */
    public function parse(array $tokens): ParsedStream
    {
        $this->state = PhpState::TopLevel;
        $this->stateStack = [];
        $this->typeScopes = (new PhpTypeScanner())->scan($tokens);
        $this->brackets = [];
        $this->stateBeforeFunction = PhpState::TopLevel;

        $parsedTokens = [];
        $lineStartOffset = 0;

        for ($i = 0; $i < count($tokens); ++$i) {
            $token = $tokens[$i];

            // Handle PHP 8.4 asymmetric visibility tokens (e.g. "private(set)")
            if ($this->isAsymmetricVisibilityToken($token)) {
                $this->expandAsymmetricVisibility($token, $parsedTokens, $lineStartOffset);
                $this->updateState($token, $tokens, $i);
                $this->advanceLineStartOffset($token, $lineStartOffset);

                continue;
            }

            // Handle pipe operator |> which is a single token in PHP 8.5
            if (defined('T_PIPE') && T_PIPE === $token->id) {
                $column = $token->pos - $lineStartOffset;
                $parsedTokens[] = new ParsedToken('|', Scope::Operator, offset: $token->pos, line: $token->line, column: $column);
                $parsedTokens[] = new ParsedToken('>', Scope::Operator, offset: $token->pos + 1, line: $token->line, column: $column + 1);
                $this->updateState($token, $tokens, $i);
                $this->advanceLineStartOffset($token, $lineStartOffset);

                continue;
            }

            $scope = $this->determineScope($token, $tokens, $i);

            $parsedTokens[] = new ParsedToken(
                text: $token->text,
                scope: $scope,
                offset: $token->pos,
                line: $token->line,
                column: $token->pos - $lineStartOffset,
            );

            // Update state based on token
            $this->trackBrackets($token);
            $this->updateState($token, $tokens, $i);
            $this->advanceLineStartOffset($token, $lineStartOffset);
        }

        return new ParsedStream($parsedTokens);
    }

    /**
     * Determine the semantic scope for a token based on context.
     */
    /**
     * @param list<\PhpToken> $tokens
     */
    private function determineScope(\PhpToken $token, array $tokens, int $index): Scope
    {
        // Handle whitespace
        if (T_WHITESPACE === $token->id) {
            return Scope::Whitespace;
        }

        // Handle comments
        if (T_COMMENT === $token->id || T_DOC_COMMENT === $token->id) {
            return T_DOC_COMMENT === $token->id
                ? Scope::CommentDocblock
                : Scope::Comment;
        }

        // Handle strings
        if (in_array($token->id, [T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE], true)) {
            return Scope::String;
        }

        // Handle numbers
        if (in_array($token->id, [T_LNUMBER, T_DNUMBER], true)) {
            return Scope::Number;
        }

        // Handle variables
        if (T_VARIABLE === $token->id) {
            if ('$this' === $token->text) {
                return Scope::VariableThis;
            }

            return match ($this->state) {
                PhpState::InFunctionParams => Scope::VariableParameter,
                default => Scope::Variable,
            };
        }

        // Handle names in type positions (parameters, return types, properties, ...)
        if (isset($this->typeScopes[$index])) {
            return $this->typeScopes[$index];
        }

        // Handle keywords
        if ($this->isKeyword($token)) {
            return $this->classifyKeyword($token);
        }

        // Handle identifiers / names (T_STRING, qualified names, etc.)
        if ($this->isNameToken($token)) {
            return $this->classifyNameToken($token, $tokens, $index);
        }

        // Handle operators
        if ($this->isOperator($token)) {
            return Scope::Operator;
        }

        // Default to punctuation for most single-character tokens
        return Scope::Punctuation;
    }

    /**
     * Update the parser state based on the current token.
     */
    /**
     * @param list<\PhpToken> $tokens
     */
    private function updateState(\PhpToken $token, array $tokens, int $index): void
    {
        // Update state machine based on tokens
        // This is a simplified version - full implementation would be more complex

        if (T_NAMESPACE === $token->id) {
            $this->state = PhpState::ExpectingNamespaceName;

            return;
        }

        if (PhpState::ExpectingNamespaceName === $this->state) {
            if ($this->isNameToken($token)) {
                $this->state = PhpState::TopLevel;

                return;
            }

            if (in_array($token->text, [';', '{'], true)) {
                $this->state = PhpState::TopLevel;

                return;
            }
        }

        if (
            in_array($this->state, [
                PhpState::ExpectingClassName,
                PhpState::ExpectingInterfaceName,
                PhpState::ExpectingTraitName,
                PhpState::ExpectingEnumName,
            ], true)
            && $this->isNameToken($token)
        ) {
            $this->state = PhpState::TopLevel;

            return;
        }

        if (T_CLASS === $token->id) {
            $this->state = PhpState::ExpectingClassName;
        } elseif (T_INTERFACE === $token->id) {
            $this->state = PhpState::ExpectingInterfaceName;
        } elseif (T_TRAIT === $token->id) {
            $this->state = PhpState::ExpectingTraitName;
        } elseif (T_ENUM === $token->id) {
            $this->state = PhpState::ExpectingEnumName;
        } elseif (T_FUNCTION === $token->id) {
            if (PhpState::ExpectingFunctionName !== $this->state && PhpState::InFunctionParams !== $this->state) {
                $this->stateBeforeFunction = $this->state;
            }
            $this->state = PhpState::ExpectingFunctionName;
        } elseif ('(' === $token->text && PhpState::ExpectingFunctionName === $this->state) {
            $this->state = PhpState::InFunctionParams;
        } elseif ('{' === $token->text) {
            if (PhpState::InFunctionParams === $this->state || PhpState::ExpectingFunctionName === $this->state) {
                // The body ends back in the state that preceded the declaration.
                $this->pushState($this->stateBeforeFunction);
                $this->state = PhpState::InFunctionBody;
            } else {
                $this->pushState($this->state);
            }
        } elseif (';' === $token->text && PhpState::InFunctionParams === $this->state) {
            // Abstract and interface methods have no body.
            $this->state = $this->stateBeforeFunction;
        } elseif ('}' === $token->text) {
            $this->popState();
        }
    }

    /**
     * Classify a keyword token.
     */
    private function classifyKeyword(\PhpToken $token): Scope
    {
        if (
            in_array($token->id, self::TYPE_NAME_KEYWORD_IDS, true)
            && in_array($this->state, [
                PhpState::ExpectingClassName,
                PhpState::ExpectingInterfaceName,
                PhpState::ExpectingTraitName,
                PhpState::ExpectingEnumName,
            ], true)
        ) {
            return Scope::TypeDefinition;
        }

        return self::KEYWORD_SCOPES[$token->id] ?? Scope::Keyword;
    }

    /**
     * Classify identifier/name tokens (T_STRING, qualified names, etc.).
     *
     * @param list<\PhpToken> $tokens
     */
    private function classifyNameToken(\PhpToken $token, array $tokens, int $index): Scope
    {
        $lower = strtolower($token->text);

        if (in_array($lower, ['true', 'false'], true)) {
            return Scope::Boolean;
        }

        if ('null' === $lower) {
            return Scope::Null;
        }

        if (PhpState::ExpectingNamespaceName === $this->state) {
            return Scope::NamespaceName;
        }

        return match ($this->state) {
            PhpState::ExpectingClassName,
            PhpState::ExpectingInterfaceName,
            PhpState::ExpectingTraitName,
            PhpState::ExpectingEnumName => Scope::TypeDefinition,
            PhpState::ExpectingFunctionName => Scope::FunctionDefinition,
            PhpState::ExpectingType => Scope::TypeReference,
            default => $this->classifyIdentifierDefault($token, $tokens, $index),
        };
    }

    /**
     * Classify identifier tokens when not in a special parser state.
     *
     * @param list<\PhpToken> $tokens
     */
    private function classifyIdentifierDefault(\PhpToken $token, array $tokens, int $index): Scope
    {
        if ($this->isBuiltInConstant($token->text)) {
            return Scope::BuiltInConstant;
        }

        $previous = $this->peekPreviousNonWhitespace($tokens, $index);
        $next = $this->peekNextNonWhitespace($tokens, $index);
        $bracket = [] === $this->brackets ? null : $this->brackets[array_key_last($this->brackets)];

        // The class of an attribute: #[Route('/x')], #[A, B]
        if ('#[' === $bracket && null !== $previous && (T_ATTRIBUTE === $previous->id || ',' === $previous->text)) {
            return Scope::TypeReference;
        }

        // A class before "::" or after "new": Foo::BAR, new Foo()
        if ((null !== $next && T_DOUBLE_COLON === $next->id) || (null !== $previous && T_NEW === $previous->id)) {
            return Scope::TypeReference;
        }

        // A named argument: foo(name: $value), #[Route(methods: ['GET'])]
        if ('(' === $bracket && null !== $next && ':' === $next->text
            && null !== $previous && in_array($previous->text, ['(', ','], true)) {
            return Scope::VariableParameter;
        }

        // Look ahead for function call pattern
        if (null !== $next && '(' === $next->text) {
            return Scope::FunctionCall;
        }

        return Scope::Constant;
    }

    private function trackBrackets(\PhpToken $token): void
    {
        if (T_ATTRIBUTE === $token->id) {
            $this->brackets[] = '#[';
        } elseif (in_array($token->text, ['(', '['], true) || T_CURLY_OPEN === $token->id || T_DOLLAR_OPEN_CURLY_BRACES === $token->id || '{' === $token->text) {
            $this->brackets[] = T_CURLY_OPEN === $token->id || T_DOLLAR_OPEN_CURLY_BRACES === $token->id ? '{' : $token->text;
        } elseif (in_array($token->text, [')', ']', '}'], true)) {
            array_pop($this->brackets);
        }
    }

    /**
     * Peek at the previous token that is neither whitespace nor a comment.
     *
     * @param list<\PhpToken> $tokens
     */
    private function peekPreviousNonWhitespace(array $tokens, int $currentIndex): ?\PhpToken
    {
        for ($i = $currentIndex - 1; $i >= 0; --$i) {
            if (!in_array($tokens[$i]->id, [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                return $tokens[$i];
            }
        }

        return null;
    }

    /**
     * Determine if a token represents an identifier/name that should be
     * classified semantically (e.g., T_STRING or T_NAME_* tokens).
     */
    private function isNameToken(\PhpToken $token): bool
    {
        return in_array($token->id, self::NAME_TOKEN_IDS, true);
    }

    private function isBuiltInConstant(string $text): bool
    {
        $upper = strtoupper($text);

        if (in_array($upper, self::MAGIC_CONSTANTS, true)) {
            return true;
        }

        return \str_starts_with($upper, 'PHP_');
    }

    /**
     * Check if a token is a keyword or a PHP open or close tag.
     */
    private function isKeyword(\PhpToken $token): bool
    {
        return isset(self::KEYWORD_SCOPES[$token->id]);
    }

    /**
     * Check if a token is an operator.
     */
    private function isOperator(\PhpToken $token): bool
    {
        return in_array($token->text, [
            '+', '-', '*', '/', '%', '**',
            '=', '==', '===', '!=', '!==', '<', '>', '<=', '>=', '<=>',
            '&&', '||', '!', '&', '|', '^', '~', '<<', '>>',
            '.', '?:', '??', '->', '=>', '::', '\\',
        ], true);
    }

    /**
     * Peek at the next non-whitespace token.
     *
     * @param list<\PhpToken> $tokens
     */
    private function peekNextNonWhitespace(array $tokens, int $currentIndex): ?\PhpToken
    {
        for ($i = $currentIndex + 1; $i < count($tokens); ++$i) {
            if (T_WHITESPACE !== $tokens[$i]->id) {
                return $tokens[$i];
            }
        }

        return null;
    }

    /**
     * Push current state onto stack.
     */
    private function pushState(PhpState $state): void
    {
        $this->stateStack[] = $state;
    }

    /**
     * Pop state from stack.
     */
    private function popState(): void
    {
        $this->state = array_pop($this->stateStack) ?? PhpState::TopLevel;
    }

    /**
     * Check if a token is a PHP 8.4 asymmetric visibility token.
     */
    private function isAsymmetricVisibilityToken(\PhpToken $token): bool
    {
        return (defined('T_PUBLIC_SET') && T_PUBLIC_SET === $token->id) || (defined('T_PROTECTED_SET') && T_PROTECTED_SET === $token->id) || (defined('T_PRIVATE_SET') && T_PRIVATE_SET === $token->id);
    }

    /**
     * Expand a composite asymmetric visibility token (e.g. "private(set)") into separate tokens.
     *
     * @param list<ParsedToken> $parsedTokens
     */
    private function expandAsymmetricVisibility(\PhpToken $token, array &$parsedTokens, int $lineStartOffset): void
    {
        // Extract the keyword part (e.g. "private" from "private(set)")
        $parenPos = (int) strpos($token->text, '(');
        $keyword = substr($token->text, 0, $parenPos);
        $inner = substr($token->text, $parenPos + 1, -1); // "set"

        $column = $token->pos - $lineStartOffset;
        $keywordLength = strlen($keyword);
        $parsedTokens[] = new ParsedToken($keyword, Scope::StorageModifier, offset: $token->pos, line: $token->line, column: $column);
        $parsedTokens[] = new ParsedToken('(', Scope::Punctuation, offset: $token->pos + $keywordLength, line: $token->line, column: $column + $keywordLength);
        $parsedTokens[] = new ParsedToken($inner, Scope::StorageModifier, offset: $token->pos + $keywordLength + 1, line: $token->line, column: $column + $keywordLength + 1);
        $parsedTokens[] = new ParsedToken(')', Scope::Punctuation, offset: $token->pos + strlen($token->text) - 1, line: $token->line, column: $column + strlen($token->text) - 1);
    }

    private function advanceLineStartOffset(\PhpToken $token, int &$lineStartOffset): void
    {
        $lastNewline = strrpos($token->text, "\n");

        if (false !== $lastNewline) {
            $lineStartOffset = $token->pos + $lastNewline + 1;
        }
    }
}
