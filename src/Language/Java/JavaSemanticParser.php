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

namespace Alto\Code\Highlight\Language\Java;

use Alto\Code\Highlight\Parser\ParsedStream;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;

/**
 * Java Semantic Parser - Pass 2: Context-Aware Scope Assignment.
 *
 * Distinguishes class/interface definitions from references, function
 * definitions from calls, and tracks semantic context through brace depth.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class JavaSemanticParser
{
    private JavaState $state = JavaState::TopLevel;
    private int $braceDepth = 0;

    /**
     * Last token that is neither whitespace nor a comment.
     */
    private ?JavaToken $previousSignificant = null;

    /**
     * Record declaration tracking: the name, the type parameter list and the
     * component list (record header) of the record being declared.
     */
    private bool $recordAwaitingName = false;
    private bool $recordAwaitingHeader = false;
    private ?string $recordName = null;
    private int $recordTypeParameterDepth = 0;
    private int $recordHeaderDepth = 0;
    private int $recordHeaderAngleDepth = 0;
    private bool $inAnnotationName = false;

    /**
     * Name of the record whose header is closed and whose body is not open yet.
     */
    private ?string $recordBodyPending = null;

    /**
     * Open record bodies, innermost last, as [record name, brace depth].
     *
     * @var list<array{string, int}>
     */
    private array $recordBodies = [];

    private const array MODIFIER_KEYWORDS = [
        'abstract', 'final', 'native', 'private', 'protected', 'public', 'static',
        'strictfp', 'synchronized', 'transient', 'volatile', 'sealed', 'non-sealed',
    ];

    private const array DECLARATION_KEYWORDS = [
        'class', 'interface', 'enum', 'extends', 'implements', 'import', 'package',
        'record', 'permits', 'throws',
    ];

    private const array CONTROL_KEYWORDS = [
        'break', 'case', 'catch', 'continue', 'default', 'do', 'else', 'finally',
        'for', 'if', 'instanceof', 'new', 'return', 'switch', 'throw', 'try', 'while',
    ];

    private const array BUILTIN_TYPES = [
        'boolean', 'byte', 'char', 'double', 'float', 'int', 'long', 'short', 'void',
    ];

    private const array COMMON_REFERENCE_TYPES = [
        'String', 'Object', 'Integer', 'Long', 'Double', 'Float', 'Boolean',
        'Character', 'Byte', 'Short', 'Number', 'Math', 'System', 'StringBuilder',
        'StringBuffer', 'Comparable', 'Iterable', 'Cloneable', 'Serializable',
        'Runnable', 'Thread', 'Exception', 'RuntimeException', 'Error', 'Override',
        'Deprecated', 'SuppressWarnings', 'List', 'ArrayList', 'LinkedList', 'Map',
        'HashMap', 'Set', 'HashSet', 'Optional', 'Stream', 'Arrays', 'Collections',
        'Objects',
    ];

    /**
     * @param list<JavaToken> $tokens
     */
    public function parse(array $tokens): ParsedStream
    {
        $parsedTokens = [];

        for ($i = 0, $count = count($tokens); $i < $count; ++$i) {
            $token = $tokens[$i];
            $scope = $this->determineScope($token, $tokens, $i);
            $parsedTokens[] = new ParsedToken(text: $token->text, scope: $scope);
            $this->updateState($token);
        }

        return new ParsedStream($parsedTokens);
    }

    /**
     * @param list<JavaToken> $tokens
     */
    private function determineScope(JavaToken $token, array $tokens, int $index): Scope
    {
        return match ($token->type) {
            JavaTokenType::Whitespace => Scope::Whitespace,
            JavaTokenType::Comment => Scope::Comment,
            JavaTokenType::DocComment => Scope::CommentDocblock,
            JavaTokenType::String => Scope::String,
            JavaTokenType::CharLiteral => Scope::String,
            JavaTokenType::Number => Scope::Number,
            JavaTokenType::BooleanLiteral => Scope::Boolean,
            JavaTokenType::NullLiteral => Scope::Null,
            JavaTokenType::Operator => Scope::Operator,
            JavaTokenType::Punctuation => Scope::Punctuation,
            JavaTokenType::Annotation => Scope::AttributeName,
            JavaTokenType::Keyword => $this->classifyKeyword($token->text),
            JavaTokenType::Identifier => $this->classifyIdentifier($token, $tokens, $index),
        };
    }

    private function classifyKeyword(string $text): Scope
    {
        if (in_array($text, self::MODIFIER_KEYWORDS, true)) {
            return Scope::StorageModifier;
        }

        if (in_array($text, self::DECLARATION_KEYWORDS, true)) {
            return Scope::KeywordDeclaration;
        }

        if (in_array($text, self::CONTROL_KEYWORDS, true)) {
            return Scope::KeywordControl;
        }

        return Scope::Keyword;
    }

    /**
     * @param list<JavaToken> $tokens
     */
    private function classifyIdentifier(JavaToken $token, array $tokens, int $index): Scope
    {
        if ($this->recordTypeParameterDepth > 0) {
            return $this->classifyRecordTypeParameter($token);
        }

        if (1 === $this->recordHeaderDepth) {
            return $this->classifyRecordComponent($token, $tokens, $index);
        }

        if ($this->isCompactConstructor($token, $tokens, $index)) {
            return Scope::FunctionDefinition;
        }

        // In ExpectingTypeName state
        if (JavaState::ExpectingTypeName === $this->state) {
            return Scope::TypeDefinition;
        }

        // Check for 'this' keyword
        if ('this' === $token->text) {
            return Scope::VariableThis;
        }

        // Check for 'super' keyword
        if ('super' === $token->text) {
            return Scope::TypeReference;
        }

        // Check for builtin types
        if (in_array($token->text, self::BUILTIN_TYPES, true)) {
            return Scope::BuiltInType;
        }

        // Check for common reference types
        if (in_array($token->text, self::COMMON_REFERENCE_TYPES, true)) {
            return Scope::TypeReference;
        }

        // Lookahead: identifier followed by ( is a function call or definition
        $next = $this->peekNextNonWhitespace($tokens, $index);
        if (null !== $next && '(' === $next->text && JavaTokenType::Punctuation === $next->type) {
            // If braceDepth == 1 (class body), it's a method definition
            if (1 === $this->braceDepth) {
                return Scope::FunctionDefinition;
            }

            // If braceDepth >= 2 (method body), it's a function/method call
            if ($this->braceDepth >= 2) {
                return Scope::FunctionCall;
            }

            // If braceDepth == 0 (top level), could be a function definition (like main)
            if (0 === $this->braceDepth) {
                return Scope::FunctionDefinition;
            }
        }

        return Scope::Variable;
    }

    /**
     * Type parameter of a record declaration: `record Pair<A, B extends Number>`.
     */
    private function classifyRecordTypeParameter(JavaToken $token): Scope
    {
        $previous = $this->previousSignificant?->text;
        if (1 === $this->recordTypeParameterDepth && ('<' === $previous || ',' === $previous)) {
            return Scope::TypeDefinition;
        }

        return $this->classifyTypeName($token->text);
    }

    /**
     * Identifier at the top level of a record header: the component name is the
     * identifier that ends the component, everything before it is its type.
     *
     * @param list<JavaToken> $tokens
     */
    private function classifyRecordComponent(JavaToken $token, array $tokens, int $index): Scope
    {
        if ($this->inAnnotationName && '.' === $this->previousSignificant?->text) {
            return Scope::AttributeName;
        }

        $next = $this->peekNextSignificant($tokens, $index);
        if (0 === $this->recordHeaderAngleDepth
            && null !== $next
            && JavaTokenType::Punctuation === $next->type
            && (',' === $next->text || ')' === $next->text)
        ) {
            return Scope::VariableParameter;
        }

        return $this->classifyTypeName($token->text);
    }

    private function classifyTypeName(string $name): Scope
    {
        return in_array($name, self::BUILTIN_TYPES, true) ? Scope::BuiltInType : Scope::TypeReference;
    }

    /**
     * Compact canonical constructor: the record name followed by `{` directly
     * in the record body.
     *
     * @param list<JavaToken> $tokens
     */
    private function isCompactConstructor(JavaToken $token, array $tokens, int $index): bool
    {
        $body = end($this->recordBodies);
        if (false === $body || $body[0] !== $token->text || $body[1] !== $this->braceDepth) {
            return false;
        }

        $next = $this->peekNextSignificant($tokens, $index);

        return null !== $next && JavaTokenType::Punctuation === $next->type && '{' === $next->text;
    }

    /**
     * @param list<JavaToken> $tokens
     */
    private function peekNextSignificant(array $tokens, int $from): ?JavaToken
    {
        for ($i = $from + 1, $count = count($tokens); $i < $count; ++$i) {
            if (!$this->isTrivia($tokens[$i])) {
                return $tokens[$i];
            }
        }

        return null;
    }

    private function isTrivia(JavaToken $token): bool
    {
        return JavaTokenType::Whitespace === $token->type
            || JavaTokenType::Comment === $token->type
            || JavaTokenType::DocComment === $token->type;
    }

    /**
     * @param list<JavaToken> $tokens
     */
    private function peekNextNonWhitespace(array $tokens, int $from): ?JavaToken
    {
        for ($i = $from + 1, $count = count($tokens); $i < $count; ++$i) {
            if (JavaTokenType::Whitespace !== $tokens[$i]->type) {
                return $tokens[$i];
            }
        }

        return null;
    }

    private function updateState(JavaToken $token): void
    {
        // Whitespace and comments never trigger state transitions
        if ($this->isTrivia($token)) {
            return;
        }

        $consumed = $this->updateRecordState($token);
        $this->previousSignificant = $token;
        if ($consumed) {
            return;
        }

        // Update brace depth
        if (JavaTokenType::Punctuation === $token->type) {
            if ('{' === $token->text) {
                ++$this->braceDepth;

                // After class/interface/enum/record declaration, we enter class body
                if (JavaState::ExpectingTypeName === $this->state) {
                    $this->state = JavaState::InClassBody;
                }
            } elseif ('}' === $token->text) {
                $body = end($this->recordBodies);
                if (false !== $body && $body[1] === $this->braceDepth) {
                    array_pop($this->recordBodies);
                }

                --$this->braceDepth;

                // Exiting class body
                if (JavaState::InClassBody === $this->state && 0 === $this->braceDepth) {
                    $this->state = JavaState::TopLevel;
                }
            }

            return;
        }

        // Keywords that trigger state changes
        if (JavaTokenType::Keyword === $token->type) {
            if (in_array($token->text, ['class', 'interface', 'enum', 'record'], true)) {
                $this->state = JavaState::ExpectingTypeName;

                return;
            }

            if ('package' === $token->text || 'import' === $token->text) {
                // Next identifier is a namespace
                // This is handled inline in classifyIdentifier if needed
                return;
            }

            // Any other keyword resets pending states (except class body)
            if (JavaState::ExpectingTypeName === $this->state) {
                $this->state = JavaState::TopLevel;
            }

            return;
        }

        // Identifier in ExpectingTypeName resets state
        if (JavaTokenType::Identifier === $token->type && JavaState::ExpectingTypeName === $this->state) {
            // State will be reset to InClassBody when we see '{'
            return;
        }
    }

    /**
     * Tracks a record declaration from the `record` keyword to its body.
     *
     * Returns true when the token belongs to the record type parameters or
     * header and must not reach the generic state transitions.
     */
    private function updateRecordState(JavaToken $token): bool
    {
        if ($this->recordHeaderDepth > 0) {
            return $this->updateRecordHeaderState($token);
        }

        if ($this->recordTypeParameterDepth > 0) {
            if (JavaTokenType::Punctuation === $token->type && in_array($token->text, ['{', '}', ';'], true)) {
                $this->resetRecordDeclaration();

                return false;
            }

            $this->recordTypeParameterDepth = max(0, $this->recordTypeParameterDepth + $this->angleDelta($token));

            return true;
        }

        if ($this->recordAwaitingName) {
            $this->recordAwaitingName = false;
            if (JavaTokenType::Identifier === $token->type) {
                $this->recordName = $token->text;
                $this->recordAwaitingHeader = true;
            }

            return false;
        }

        if ($this->recordAwaitingHeader) {
            if (JavaTokenType::Operator === $token->type && '<' === $token->text) {
                $this->recordTypeParameterDepth = 1;

                return true;
            }

            if (JavaTokenType::Punctuation === $token->type && '(' === $token->text) {
                $this->recordAwaitingHeader = false;
                $this->recordHeaderDepth = 1;
                $this->recordHeaderAngleDepth = 0;
                $this->inAnnotationName = false;
                $this->state = JavaState::TopLevel;

                return true;
            }

            $this->resetRecordDeclaration();

            return false;
        }

        if (JavaTokenType::Keyword === $token->type && 'record' === $token->text) {
            $this->recordAwaitingName = true;

            return false;
        }

        if (null !== $this->recordBodyPending && JavaTokenType::Punctuation === $token->type) {
            if ('{' === $token->text) {
                $this->recordBodies[] = [$this->recordBodyPending, $this->braceDepth + 1];
                $this->recordBodyPending = null;
            } elseif (';' === $token->text || '}' === $token->text) {
                $this->recordBodyPending = null;
            }
        }

        return false;
    }

    private function updateRecordHeaderState(JavaToken $token): bool
    {
        $this->inAnnotationName = match (true) {
            JavaTokenType::Annotation === $token->type => true,
            '.' === $token->text, JavaTokenType::Identifier === $token->type => $this->inAnnotationName,
            default => false,
        };

        if (JavaTokenType::Operator === $token->type) {
            if (1 === $this->recordHeaderDepth) {
                $this->recordHeaderAngleDepth = max(0, $this->recordHeaderAngleDepth + $this->angleDelta($token));
            }

            return true;
        }

        if (JavaTokenType::Punctuation !== $token->type) {
            return true;
        }

        if (1 === $this->recordHeaderDepth && in_array($token->text, ['{', '}', ';'], true)) {
            // Unterminated header: give the token back to the generic transitions.
            $this->resetRecordDeclaration();
            $this->state = JavaState::ExpectingTypeName;

            return false;
        }

        if ('(' === $token->text) {
            ++$this->recordHeaderDepth;
        } elseif (')' === $token->text && 0 === --$this->recordHeaderDepth) {
            $this->recordBodyPending = $this->recordName;
            $this->resetRecordDeclaration();
            $this->state = JavaState::ExpectingTypeName;
        }

        return true;
    }

    private function angleDelta(JavaToken $token): int
    {
        if (JavaTokenType::Operator !== $token->type || 1 !== preg_match('/^[<>]+$/', $token->text)) {
            return 0;
        }

        return substr_count($token->text, '<') - substr_count($token->text, '>');
    }

    private function resetRecordDeclaration(): void
    {
        $this->recordAwaitingName = false;
        $this->recordAwaitingHeader = false;
        $this->recordName = null;
        $this->recordTypeParameterDepth = 0;
        $this->recordHeaderDepth = 0;
        $this->recordHeaderAngleDepth = 0;
        $this->inAnnotationName = false;
    }
}
