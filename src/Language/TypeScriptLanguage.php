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

use Alto\Code\Highlight\Language\JavaScript\JavaScriptScanner;
use Alto\Code\Highlight\Parser\ParsedStream;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;

/**
 * TypeScript language parser extending JavaScript.
 *
 * Handles TypeScript-specific syntax including type annotations, interfaces,
 * enums, generics, decorators, and access modifiers.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class TypeScriptLanguage extends AbstractJavaScriptLanguage
{
    private const TS_KEYWORDS = [
        'interface', 'type', 'enum', 'namespace', 'module', 'declare',
        'abstract', 'implements', 'readonly', 'keyof', 'infer', 'is',
        'asserts', 'any', 'unknown', 'never', 'void', 'bigint', 'symbol',
    ];

    private const JS_KEYWORDS = [
        'break', 'case', 'catch', 'class', 'const', 'continue', 'debugger', 'default', 'delete',
        'do', 'else', 'export', 'extends', 'finally', 'for', 'function', 'if', 'import', 'in',
        'instanceof', 'let', 'new', 'return', 'super', 'switch', 'this', 'throw', 'try',
        'typeof', 'var', 'void', 'while', 'with', 'yield', 'async', 'await', 'from',
    ];

    private const MODIFIERS = ['public', 'private', 'protected', 'static'];

    /**
     * Words that are keywords only in some positions: "type: 'a'", "{ any }" and
     * "let from = 1" use them as plain names.
     */
    private const CONTEXTUAL_KEYWORDS = [
        'type', 'namespace', 'module', 'declare', 'abstract', 'readonly', 'keyof', 'infer', 'is',
        'asserts', 'any', 'unknown', 'never', 'bigint', 'symbol', 'static', 'async', 'from', 'as',
        'satisfies',
    ];

    private bool $expectingTypeDefinitionName = false;

    private bool $expectingNamespaceName = false;

    private bool $inTypeAnnotation = false;

    private bool $pendingTypeAlias = false;

    private bool $heritageClauseActive = false;

    private bool $expectingFunctionName = false;

    /**
     * Open brackets: '(', '[', '{' (statement block or class body), '{o' (object literal),
     * '{t' (type literal), '(p' (function type parameter list) and '<' (type parameter or
     * type argument list).
     *
     * @var list<string>
     */
    private array $bracketStack = [];

    /**
     * Bracket depth at which the current type annotation started.
     */
    private int $annotationNesting = 0;

    /**
     * Bracket depths of the conditional "?" operators still waiting for their ":".
     *
     * @var list<int>
     */
    private array $pendingConditionals = [];

    /**
     * Annotation state saved when a type literal or a function type parameter list opens.
     *
     * @var list<array{bool, int, bool}>
     */
    private array $suspendedAnnotations = [];

    private bool $inModuleClause = false;

    private bool $inModuleClauseBraces = false;

    public function getIdentifier(): string
    {
        return 'typescript';
    }

    public function parse(string $code): ParsedStream
    {
        /** @var list<ParsedToken> $tokens */
        $tokens = [];
        $position = 0;
        $length = strlen($code);

        $this->resetTypeScriptState();

        $position = JavaScriptScanner::hashbangLength($code);
        if ($position > 0) {
            $tokens[] = new ParsedToken(substr($code, 0, $position), Scope::Comment);
        }

        while ($position < $length) {
            $char = $code[$position];

            // Whitespace
            if (preg_match('/\s/', $char)) {
                $ws = '';
                while ($position < $length && preg_match('/\s/', $code[$position])) {
                    $ws .= $code[$position];
                    ++$position;
                }
                $tokens[] = new ParsedToken($ws, Scope::Whitespace);

                continue;
            }

            // Single-line comment
            if ('/' === $char && $position + 1 < $length && '/' === $code[$position + 1]) {
                $comment = '//';
                $position += 2;
                while ($position < $length && "\n" !== $code[$position]) {
                    $comment .= $code[$position];
                    ++$position;
                }
                $tokens[] = new ParsedToken($comment, Scope::Comment);

                continue;
            }

            // Multi-line comment
            if ('/' === $char && $position + 1 < $length && '*' === $code[$position + 1]) {
                $comment = '/*';
                $position += 2;
                while ($position < $length - 1) {
                    $comment .= $code[$position];
                    if ('*' === $code[$position] && '/' === $code[$position + 1]) {
                        $comment .= '/';
                        $position += 2;
                        break;
                    }
                    ++$position;
                }
                $tokens[] = new ParsedToken($comment, Scope::Comment);

                continue;
            }

            // Decorator @name
            if ('@' === $char && ($nameLength = JavaScriptScanner::identifierLength($code, $position + 1)) > 0) {
                $tokens[] = new ParsedToken(substr($code, $position, $nameLength + 1), Scope::AttributeName);
                $position += $nameLength + 1;

                continue;
            }

            // Private class member #name: a method when a parenthesis follows
            if ('#' === $char && ($nameLength = JavaScriptScanner::identifierLength($code, $position + 1)) > 0) {
                $next = $position + $nameLength + 1;
                $next += strspn($code, " \t\r\n", $next);
                $scope = '(' === ($code[$next] ?? '') ? Scope::FunctionCall : Scope::Variable;
                $tokens[] = new ParsedToken(substr($code, $position, $nameLength + 1), $scope);
                $position += $nameLength + 1;

                continue;
            }

            // Template literal
            if ('`' === $char) {
                $this->parseTemplateLiteral($code, $position, $tokens);

                continue;
            }

            // String (single or double quotes)
            if ('"' === $char || "'" === $char) {
                $string = $this->parseString($code, $position, $char);
                $tokens[] = new ParsedToken($string, Scope::String);
                $position += strlen($string);

                // The module string ends an import or export clause
                $this->inModuleClause = false;
                $this->inModuleClauseBraces = false;

                continue;
            }

            // Type assertion "<Type>value" or type parameters of an arrow function "<T>(x: T) =>":
            // the brackets open a type argument list
            if ('<' === $char && $this->isTypeAssertion($code, $position, $tokens) && $this->closesTypeAssertion($code, $position)) {
                $this->bracketStack[] = '<';
                $tokens[] = new ParsedToken('<', Scope::Operator);
                ++$position;

                continue;
            }

            // Regex literal
            if ('/' === $char && $this->isRegexContext($tokens)) {
                $regex = $this->parseRegex($code, $position);
                if (null !== $regex) {
                    $tokens[] = new ParsedToken($regex, Scope::RegExp);
                    $position += strlen($regex);

                    continue;
                }
            }

            // Number
            if (ctype_digit($char) || ('.' === $char && $position + 1 < $length && ctype_digit($code[$position + 1]))) {
                $number = $this->parseNumber($code, $position);
                $tokens[] = new ParsedToken($number, Scope::Number);
                $position += strlen($number);

                continue;
            }

            // Arrow function =>
            if ('=' === $char && $position + 1 < $length && '>' === $code[$position + 1]) {
                // "(item: T) => U" is a function type; "(): T => body" ends the return type.
                if ($this->inTypeAnnotation && ')' !== $this->previousSignificantToken($tokens)?->getText()) {
                    $this->endTypeAnnotation();
                }
                $tokens[] = new ParsedToken('=>', Scope::Operator);
                $position += 2;

                continue;
            }

            // Spread operator ...
            if ('.' === $char && $position + 2 < $length && '.' === $code[$position + 1] && '.' === $code[$position + 2]) {
                $tokens[] = new ParsedToken('...', Scope::Operator);
                $position += 3;

                continue;
            }

            // Type annotation colon :
            if (':' === $char && $this->isTypeAnnotation($code, $position, $tokens)) {
                $tokens[] = new ParsedToken(':', Scope::Punctuation);
                ++$position;
                $this->startTypeAnnotation();

                continue;
            }

            // Operators
            if (preg_match('/[+\-*\/%=<>!&|^~?:]/', $char)) {
                $operator = $this->parseOperator($code, $position);
                $this->handleAngleBracket($operator, $code, $position, $tokens);
                if ('?' === $operator && !$this->isOptionalMarker($code, $position + 1)) {
                    $this->pendingConditionals[] = count($this->bracketStack);
                }
                $tokens[] = new ParsedToken($operator, Scope::Operator);
                $position += strlen($operator);

                $this->updateModuleClauseState($operator);

                if ('=' === $operator) {
                    // "type Box<T = {}> = ...": the default of a type parameter is not the alias value
                    if ($this->pendingTypeAlias && !$this->inTypeArgumentList()) {
                        $this->pendingTypeAlias = false;
                        $this->startTypeAnnotation();
                    } elseif ($this->inTypeAnnotation) {
                        $this->inTypeAnnotation = false;
                    }
                }

                continue;
            }

            // Generics and angle brackets
            if ('<' === $char || '>' === $char) {
                $tokens[] = new ParsedToken($char, Scope::Punctuation);
                ++$position;

                continue;
            }

            // Punctuation
            if (preg_match('/[(){}\[\];,.]/', $char)) {
                $this->handlePunctuationTypeContext($char, $code, $position, $tokens);
                $tokens[] = new ParsedToken($char, Scope::Punctuation);
                ++$position;

                $this->updateModuleClauseState($char);

                continue;
            }

            // Identifiers and keywords
            if (JavaScriptScanner::identifierLength($code, $position) > 0) {
                $identifier = $this->parseIdentifier($code, $position);
                $scope = $this->determineTypeScriptIdentifierScope($identifier, $code, $position, $tokens);
                $tokens[] = new ParsedToken($identifier, $scope);
                $position += strlen($identifier);

                continue;
            }

            // Any other character is kept whole, so the token texts still rebuild the source
            $character = substr($code, $position, JavaScriptScanner::characterLength($code, $position));
            $scope = JavaScriptScanner::isUnicodeWhitespace($character) ? Scope::Whitespace : Scope::MarkupText;
            $tokens[] = new ParsedToken($character, $scope);
            $position += strlen($character);
        }

        return new ParsedStream($tokens);
    }

    /**
     * @param list<ParsedToken> $tokens
     */
    private function isTypeAssertion(string $code, int $position, array $tokens): bool
    {
        // Check previous token to avoid confusing generics with assertions
        $prevToken = null;
        for ($i = count($tokens) - 1; $i >= 0; --$i) {
            if (Scope::Whitespace !== $tokens[$i]->getScope() && Scope::Comment !== $tokens[$i]->getScope()) {
                $prevToken = $tokens[$i];
                break;
            }
        }

        if (null !== $prevToken) {
            $scope = $prevToken->getScope();

            $disallowedScopes = [
                Scope::Variable,
                Scope::FunctionCall,
                Scope::FunctionDefinition,
                Scope::Boolean,
                Scope::Null,
                Scope::TypeReference,
                Scope::TypeDefinition,
                Scope::String,
                Scope::Number,
            ];

            // If preceded by identifier, it's likely a generic (e.g., func<T>) or comparison
            if (
                in_array($scope, $disallowedScopes, true)
                || ')' === $prevToken->getText()
                || ']' === $prevToken->getText()
            ) {
                return false;
            }
        }

        // Simple heuristic: look for <TypeName> pattern
        $nextPos = $position + 1;
        $length = strlen($code);

        // Skip whitespace
        while ($nextPos < $length && preg_match('/\s/', $code[$nextPos])) {
            ++$nextPos;
        }

        // Should be followed by a type name (allow lower/upper-case identifiers)
        return $nextPos < $length && preg_match('/[A-Za-z_]/', $code[$nextPos]);
    }

    /**
     * Whether the "<" of a type assertion has a matching ">", nested lists such as
     * "<Array<string>>" included.
     */
    private function closesTypeAssertion(string $code, int $position): bool
    {
        $length = strlen($code);
        $depth = 0;

        for ($i = $position; $i < $length; ++$i) {
            if ('<' === $code[$i]) {
                ++$depth;
            } elseif ('>' === $code[$i] && 0 === --$depth) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<ParsedToken> $tokens
     */
    private function isTypeAnnotation(string $code, int $position, array $tokens): bool
    {
        // Simple heuristic: colon in parameter/variable context is likely a type annotation
        // This is a simplified check - a full implementation would need better context awareness

        // Find previous non-whitespace token
        for ($i = count($tokens) - 1; $i >= 0; --$i) {
            $candidate = $tokens[$i];
            if (Scope::Whitespace === $candidate->getScope()) {
                continue;
            }

            if ('?' === $candidate->getText()) {
                continue;
            }

            $prevToken = $candidate;
            break;
        }

        if (!isset($prevToken)) {
            return false;
        }

        // "cond ? a : b" and "T extends U ? X : Y": the colon closes the conditional.
        if (count($this->bracketStack) === end($this->pendingConditionals)) {
            array_pop($this->pendingConditionals);

            return false;
        }

        // Inside an object literal, a colon separates a key from its value (or closes a
        // conditional expression). Only a method return type follows a closing paren.
        if ('{o' === $this->innermostBracket()) {
            return ')' === $prevToken->getText();
        }

        // "function f(this: Window)": the type of this
        if ('this' === $prevToken->getText() && in_array($this->innermostBracket(), ['(', '(p'], true)) {
            return true;
        }

        // If previous token is an identifier or closing paren, likely a type annotation
        return Scope::Variable === $prevToken->getScope()
               || ')' === $prevToken->getText()
               || ']' === $prevToken->getText();
    }

    /**
     * @param list<ParsedToken> $tokens Tokens emitted before this punctuation character
     */
    private function handlePunctuationTypeContext(string $char, string $code, int $position, array $tokens): void
    {
        if (';' === $char) {
            $this->pendingTypeAlias = false;
            $this->expectingFunctionName = false;
            $this->pendingConditionals = [];
            $this->closeTypeArgumentLists();
        }

        if ('(' === $char) {
            $this->expectingFunctionName = false;

            // Parameter list of a function type: "(item: T) => U". Its names are not types.
            if ($this->inTypeAnnotation && $this->opensParameterList($code, $position)) {
                $this->suspendTypeAnnotation('(p');

                return;
            }

            $this->bracketStack[] = '(';

            return;
        }

        if ('[' === $char) {
            $this->bracketStack[] = '[';

            return;
        }

        if ('{' === $char) {
            $this->openBrace($tokens);

            return;
        }

        if (')' === $char || ']' === $char || '}' === $char) {
            $this->closeBracket();

            if (count($this->bracketStack) < $this->annotationNesting) {
                $this->endTypeAnnotation();
            }

            return;
        }

        if (!$this->inTypeAnnotation) {
            return;
        }

        // A comma ends the annotation only at its own depth: commas inside tuple types and
        // type argument lists belong to the type, commas of a heritage clause separate types.
        if (';' === $char || (',' === $char && !$this->heritageClauseActive && count($this->bracketStack) <= $this->annotationNesting)) {
            $this->endTypeAnnotation();
        }
    }

    /**
     * @param list<ParsedToken> $tokens
     */
    private function openBrace(array $tokens): void
    {
        if ($this->inTypeAnnotation) {
            // "): string {" or "extends Base {": the type is complete, a body starts.
            if (count($this->bracketStack) <= $this->annotationNesting && $this->previousTokenEndsType($tokens)) {
                $this->endTypeAnnotation();
                $this->bracketStack[] = '{';

                return;
            }

            // Type literal: "{ name: string }". Its member names are not types.
            $this->suspendTypeAnnotation('{t');

            return;
        }

        if ($this->inTypeArgumentList()) {
            $this->suspendTypeAnnotation('{t');

            return;
        }

        $this->bracketStack[] = $this->opensObjectLiteral($tokens) ? '{o' : '{';
    }

    /**
     * @param list<ParsedToken> $tokens
     */
    private function previousTokenEndsType(array $tokens): bool
    {
        $previous = $this->previousSignificantToken($tokens);

        return null !== $previous && !in_array($previous->getText(), [
            ':', '|', '&', '<', ',', '(', '[', '=', '=>', '?',
            'extends', 'implements', 'keyof', 'readonly', 'typeof', 'in', 'is', 'as', 'satisfies',
        ], true);
    }

    /**
     * "name?: T", "name?)" and "name?," mark an optional member or parameter, not a conditional.
     */
    private function isOptionalMarker(string $code, int $position): bool
    {
        return 1 === preg_match('/\G\s*[:,)=]/', $code, $matches, 0, $position);
    }

    /**
     * Look past "(" for "()", a rest parameter, or a name followed by ":", "?:" or ",".
     */
    private function opensParameterList(string $code, int $position): bool
    {
        return 1 === preg_match('/\G\(\s*(?:\)|\.\.\.|[A-Za-z_$][\w$]*\s*\??\s*[:,])/', $code, $matches, 0, $position);
    }

    /**
     * Tell an object literal from a statement block or class body by the token before the
     * opening brace: only an expression position opens an object literal.
     *
     * @param list<ParsedToken> $tokens
     */
    private function opensObjectLiteral(array $tokens): bool
    {
        $previous = $this->previousSignificantToken($tokens);
        if (null === $previous) {
            return false;
        }

        $text = $previous->getText();

        // A colon opens a nested object literal only as an object value, not after "case x:".
        if (':' === $text) {
            return '{o' === $this->innermostBracket();
        }

        return in_array($text, ['=', '(', '[', ',', '?', '??', '||', '&&', '...', 'return'], true);
    }

    /**
     * Track "<" and ">" when they delimit a type parameter or type argument list.
     *
     * The scope of the operator token itself is unchanged.
     *
     * @param list<ParsedToken> $tokens Tokens emitted before this operator
     */
    private function handleAngleBracket(string $operator, string $code, int $position, array $tokens): void
    {
        if ('<' === $operator) {
            if ($this->opensTypeArgumentList($code, $position, $tokens)) {
                $this->bracketStack[] = '<';
            }

            return;
        }

        if (!in_array($operator, ['>', '>>', '>>>'], true)) {
            return;
        }

        // "Promise<Array<string>>" closes two lists with a single ">>" operator.
        for ($i = strlen($operator); $i > 0 && '<' === $this->innermostBracket(); --$i) {
            array_pop($this->bracketStack);
        }

        if (count($this->bracketStack) < $this->annotationNesting) {
            $this->endTypeAnnotation();
        }
    }

    /**
     * @param list<ParsedToken> $tokens
     */
    private function opensTypeArgumentList(string $code, int $position, array $tokens): bool
    {
        if ($this->inTypeAnnotation || $this->inTypeArgumentList()) {
            return true;
        }

        $previous = $this->previousSignificantToken($tokens);
        if (null === $previous) {
            return false;
        }

        $scope = $previous->getScope();

        // class Box<T>, interface Map<K, V>, type Pair<A, B>, function identity<T>
        if (Scope::TypeDefinition === $scope || Scope::FunctionDefinition === $scope) {
            return true;
        }

        // Generic call or instantiation: identity<T>(x), new Map<string, number>()
        return in_array($scope, [Scope::Variable, Scope::FunctionCall, Scope::TypeReference], true)
            && $position > 0
            && !ctype_space($code[$position - 1])
            && $this->isFollowedByCallArguments($code, $position);
    }

    /**
     * Scan ahead from "<" to its matching ">" and require the list to be followed by call
     * arguments or a tagged template, so that a comparison such as "a<b" is not a generic.
     */
    private function isFollowedByCallArguments(string $code, int $position): bool
    {
        $length = strlen($code);
        $depth = 1;

        for ($i = $position + 1; $i < $length; ++$i) {
            $char = $code[$i];

            if ('<' === $char) {
                ++$depth;

                continue;
            }

            if ('>' === $char) {
                // Arrow of a function type: "foo<() => void>()".
                if ('=' === $code[$i - 1]) {
                    continue;
                }

                if (0 === --$depth) {
                    $next = $i + 1;
                    while ($next < $length && ctype_space($code[$next])) {
                        ++$next;
                    }

                    return $next < $length && ('(' === $code[$next] || '`' === $code[$next]);
                }

                continue;
            }

            if (('&' === $char || '|' === $char) && $i + 1 < $length && $char === $code[$i + 1]) {
                return false;
            }

            // Characters of type expressions, including object types: "useState<{ id: number }>()".
            if (!preg_match('/[\w$\s,.|&\[\]{}?:\'"=()]/', $char)) {
                return false;
            }
        }

        return false;
    }

    /**
     * True when the innermost enclosing list is a type parameter or type argument list.
     * A type literal, object literal, block or parameter list in between ends it.
     */
    private function inTypeArgumentList(): bool
    {
        for ($i = count($this->bracketStack) - 1; $i >= 0; --$i) {
            $bracket = $this->bracketStack[$i];
            if ('<' === $bracket) {
                return true;
            }

            if ('(' !== $bracket && '[' !== $bracket) {
                return false;
            }
        }

        return false;
    }

    private function innermostBracket(): ?string
    {
        return [] === $this->bracketStack ? null : $this->bracketStack[count($this->bracketStack) - 1];
    }

    /**
     * Pop the innermost bracket, discarding any type argument list left open inside it, and
     * resume the type annotation that a type literal or parameter list suspended.
     */
    private function closeBracket(): void
    {
        $this->closeTypeArgumentLists();
        $bracket = array_pop($this->bracketStack);
        $depth = count($this->bracketStack);
        $this->pendingConditionals = array_values(array_filter(
            $this->pendingConditionals,
            static fn(int $conditionalDepth): bool => $conditionalDepth <= $depth,
        ));

        if ('{t' === $bracket || '(p' === $bracket) {
            [$this->inTypeAnnotation, $this->annotationNesting, $this->heritageClauseActive] = array_pop($this->suspendedAnnotations)
                ?? [false, 0, false];
        }
    }

    private function suspendTypeAnnotation(string $bracket): void
    {
        $this->suspendedAnnotations[] = [$this->inTypeAnnotation, $this->annotationNesting, $this->heritageClauseActive];
        $this->bracketStack[] = $bracket;
        $this->inTypeAnnotation = false;
        $this->heritageClauseActive = false;
    }

    private function closeTypeArgumentLists(): void
    {
        while ('<' === $this->innermostBracket()) {
            array_pop($this->bracketStack);
        }
    }

    private function startTypeAnnotation(): void
    {
        if (!$this->inTypeAnnotation) {
            $this->annotationNesting = count($this->bracketStack);
        }

        $this->inTypeAnnotation = true;
    }

    private function endTypeAnnotation(): void
    {
        $this->inTypeAnnotation = false;
        $this->heritageClauseActive = false;
    }

    /**
     * @param list<ParsedToken> $tokens
     */
    private function previousSignificantToken(array $tokens): ?ParsedToken
    {
        for ($i = count($tokens) - 1; $i >= 0; --$i) {
            $scope = $tokens[$i]->getScope();
            if (Scope::Whitespace !== $scope && Scope::Comment !== $scope) {
                return $tokens[$i];
            }
        }

        return null;
    }

    /**
     * @param list<ParsedToken> $tokens
     */
    private function determineTypeScriptIdentifierScope(string $identifier, string $code, int $position, array $tokens): Scope
    {
        // "class extends Base": an anonymous class has no name
        if ($this->expectingTypeDefinitionName && !in_array($identifier, ['extends', 'implements'], true)) {
            $this->expectingTypeDefinitionName = false;

            return Scope::TypeDefinition;
        }

        $this->expectingTypeDefinitionName = false;

        if ($this->expectingNamespaceName) {
            $this->expectingNamespaceName = false;

            return Scope::NamespaceName;
        }

        if ($this->expectingFunctionName) {
            $this->expectingFunctionName = false;

            return Scope::FunctionDefinition;
        }

        $inType = $this->inTypeAnnotation || $this->inTypeArgumentList();

        if ($inType && !$this->isMemberName($tokens)) {
            $literalTypeScope = $this->classifyTypeKeyword($identifier, $code, $position, $tokens);
            if (null !== $literalTypeScope) {
                return $literalTypeScope;
            }
        }

        // A reserved word after . or ?. is a member name (promise.catch, obj.class):
        // it goes through the identifier rules and changes no state
        if (!$this->isMemberName($tokens)) {
            $reservedWordScope = $this->classifyReservedWord($identifier, $code, $position, $tokens);
            if (null !== $reservedWordScope) {
                return $reservedWordScope;
            }
        }

        $classReferenceKeyword = $this->findClassReferenceKeyword($code, $position + strlen($identifier), $tokens);
        $nextChar = $this->peekNextNonWhitespaceChar($code, $position + strlen($identifier));

        // class A extends mixin(B): the heritage expression is a call, not a type
        if ('extends' === $classReferenceKeyword && '(' === $nextChar) {
            $this->endTypeAnnotation();

            return Scope::FunctionCall;
        }

        if ($inType || $this->isMappedTypeKey($code, $position + strlen($identifier))) {
            if ($this->isBuiltInTypeLiteral($identifier)) {
                return Scope::BuiltInType;
            }

            return Scope::TypeReference;
        }

        if ('true' === $identifier || 'false' === $identifier) {
            return Scope::Boolean;
        }

        if ('null' === $identifier || 'undefined' === $identifier) {
            return Scope::Null;
        }

        if ('new' === $classReferenceKeyword || ('instanceof' === $classReferenceKeyword && '(' !== $nextChar)) {
            return Scope::TypeReference;
        }

        // A call, or a tagged template: html`<p>${text}</p>`
        if ('(' === $nextChar || '`' === $nextChar) {
            return Scope::FunctionCall;
        }

        // A name bound to a function: "const add = (a, b) => a + b", "{ run: function () {} }"
        $end = $position + strlen($identifier);
        if (
            JavaScriptScanner::isFunctionAssignment($code, $end)
            || ('{o' === $this->innermostBracket() && ':' === $nextChar && $this->isObjectKey($tokens)
                && JavaScriptScanner::isFunctionExpression($code, $this->skipWhitespace($code, $end) + 1))
        ) {
            return Scope::FunctionDefinition;
        }

        // Default to variable for identifiers
        return Scope::Variable;
    }

    /**
     * Scope of a word inside a type: a built-in type, a literal type, the operand of
     * "typeof" or the parameter of a type predicate. Null for any other word.
     *
     * @param list<ParsedToken> $tokens
     */
    private function classifyTypeKeyword(string $identifier, string $code, int $position, array $tokens): ?Scope
    {
        if ('typeof' === $this->previousSignificantToken($tokens)?->getText() && !in_array($identifier, self::JS_KEYWORDS, true)) {
            return Scope::Variable;
        }

        // "value is string", "asserts value is string"
        if ('this' !== $identifier && 1 === preg_match('/\G\s+is\s/', $code, $matches, 0, $position + strlen($identifier))) {
            return Scope::Variable;
        }

        return match (true) {
            'true' === $identifier, 'false' === $identifier => Scope::Boolean,
            'null' === $identifier, 'undefined' === $identifier => Scope::Null,
            $this->isBuiltInTypeLiteral($identifier) => Scope::BuiltInType,
            default => null,
        };
    }

    /**
     * Whether the next identifier starts an object or type literal member: it follows "{", "," or ";".
     *
     * @param list<ParsedToken> $tokens
     */
    private function isObjectKey(array $tokens): bool
    {
        return in_array($this->previousSignificantToken($tokens)?->getText(), ['{', ',', ';'], true);
    }

    /**
     * Whether a contextual keyword is used as a plain name: a property or parameter name
     * ("type: string", "readonly?: boolean"), a shorthand property, or an assigned variable.
     */
    private function isUsedAsName(string $code, int $offset): bool
    {
        return 1 === preg_match('/\G\s*(?:[:,;)\]}=.]|\??\s*!?\s*:|\?[,)]|\?\.)/', $code, $matches, 0, $offset);
    }

    /**
     * Classify a reserved word, or return null for a plain identifier.
     *
     * @param list<ParsedToken> $tokens
     */
    private function classifyReservedWord(string $identifier, string $code, int $position, array $tokens): ?Scope
    {
        if ($this->inModuleClause) {
            $moduleClauseScope = $this->classifyModuleClauseWord($identifier, $code, $position, $tokens);
            if (null !== $moduleClauseScope) {
                return $moduleClauseScope;
            }
        }

        $end = $position + strlen($identifier);

        // A contextual keyword used as a name, or any reserved word as an object or type literal key
        if (
            (in_array($identifier, self::CONTEXTUAL_KEYWORDS, true) && $this->isUsedAsName($code, $end))
            || (in_array($this->innermostBracket(), ['{o', '{t'], true) && $this->isObjectKey($tokens)
                && 1 === preg_match('/\G\s*\??\s*:/', $code, $matches, 0, $end))
        ) {
            return null;
        }

        if ('import' === $identifier || 'export' === $identifier) {
            $this->inModuleClause = true;
            $this->inModuleClauseBraces = false;
        }

        if ('function' === $identifier) {
            $this->expectingFunctionName = true;

            return Scope::Keyword;
        }

        if (in_array($identifier, self::MODIFIERS, true)) {
            return Scope::StorageModifier;
        }

        if (in_array($identifier, ['interface', 'class', 'enum'], true)) {
            $this->expectingTypeDefinitionName = true;

            return Scope::KeywordDeclaration;
        }

        if ('type' === $identifier) {
            $this->expectingTypeDefinitionName = true;
            $this->pendingTypeAlias = true;

            return Scope::KeywordDeclaration;
        }

        if (in_array($identifier, ['namespace', 'module'], true)) {
            $this->expectingNamespaceName = true;

            return Scope::KeywordDeclaration;
        }

        if (in_array($identifier, ['extends', 'implements', 'as', 'keyof', 'infer', 'satisfies'], true)) {
            $this->startTypeAnnotation();
            if (in_array($identifier, ['extends', 'implements'], true)) {
                $this->heritageClauseActive = true;
            }

            return Scope::Keyword;
        }

        if (in_array($identifier, self::TS_KEYWORDS, true)) {
            return Scope::Keyword;
        }

        if (in_array($identifier, self::JS_KEYWORDS, true)) {
            return Scope::Keyword;
        }

        return null;
    }

    /**
     * Classify a word inside an import or export clause.
     *
     * In the clause, as renames a binding and type marks a type-only import or
     * export: neither starts a type annotation or a type alias. Names are
     * variables. Outside a brace list, any other reserved word ends the clause
     * and returns null (export const, export default, import ... from), as does
     * type in export type Alias = ...
     *
     * @param list<ParsedToken> $tokens
     */
    private function classifyModuleClauseWord(string $identifier, string $code, int $position, array $tokens): ?Scope
    {
        if ('as' === $identifier) {
            return Scope::Keyword;
        }

        $nextChar = $this->peekNextNonWhitespaceChar($code, $position + strlen($identifier));

        if ('type' === $identifier) {
            $previous = $this->previousSignificantToken($tokens);
            $isAliasDeclaration = !$this->inModuleClauseBraces
                && null !== $previous
                && 'export' === $previous->getText()
                && null !== $nextChar
                && 1 === preg_match('/[a-zA-Z_$]/', $nextChar);

            if (!$isAliasDeclaration) {
                return Scope::KeywordDeclaration;
            }
        }

        $isReservedWord = in_array($identifier, [...self::TS_KEYWORDS, ...self::JS_KEYWORDS], true);

        if ($this->inModuleClauseBraces) {
            return $isReservedWord ? Scope::Keyword : Scope::Variable;
        }

        if ($isReservedWord) {
            $this->inModuleClause = false;

            return null;
        }

        return Scope::Variable;
    }

    /**
     * The key of a mapped type: "{ [P in keyof T]: T[P] }".
     */
    private function isMappedTypeKey(string $code, int $offset): bool
    {
        $depth = count($this->bracketStack);

        return $depth >= 2
            && '[' === $this->bracketStack[$depth - 1]
            && '{t' === $this->bracketStack[$depth - 2]
            && 1 === preg_match('/\G\s+in\s/', $code, $matches, 0, $offset);
    }

    /**
     * End an import or export clause at a punctuation mark or operator.
     *
     * A brace list keeps the clause open until its closing brace. A semicolon,
     * =, and the ( or . of import() and import.meta end the clause.
     */
    private function updateModuleClauseState(string $text): void
    {
        if (!$this->inModuleClause) {
            return;
        }

        if ('{' === $text) {
            $this->inModuleClauseBraces = true;

            return;
        }

        if (in_array($text, ['}', ';', '(', '.', '='], true)) {
            $this->inModuleClause = false;
            $this->inModuleClauseBraces = false;
        }
    }

    /**
     * Whether the next identifier follows a member access operator (obj.name, obj?.name).
     *
     * @param list<ParsedToken> $tokens
     */
    private function isMemberName(array $tokens): bool
    {
        $previous = $this->previousSignificantToken($tokens);

        return null !== $previous && in_array($previous->getText(), ['.', '?.'], true);
    }

    /**
     * Find the keyword that puts the next identifier in a class reference position.
     *
     * Returns new, extends or instanceof when the identifier is the last name of
     * a dotted path that follows that keyword (new Map(), new ns.Widget(),
     * x instanceof Foo), or null otherwise. The rule is syntactic: there is no
     * capitalisation heuristic.
     *
     * @param list<ParsedToken> $tokens
     */
    private function findClassReferenceKeyword(string $code, int $end, array $tokens): ?string
    {
        $next = $this->skipWhitespace($code, $end);
        if ('.' === substr($code, $next, 1) || '?.' === substr($code, $next, 2)) {
            return null;
        }

        $index = $this->findPreviousSignificantIndex($tokens, count($tokens));
        while (null !== $index) {
            $token = $tokens[$index];

            if (Scope::Keyword === $token->getScope()) {
                return in_array($token->getText(), ['new', 'extends', 'instanceof'], true) ? $token->getText() : null;
            }

            if ('.' !== $token->getText() || Scope::Punctuation !== $token->getScope()) {
                return null;
            }

            $owner = $this->findPreviousSignificantIndex($tokens, $index);
            if (null === $owner || !in_array($tokens[$owner]->getScope(), [Scope::Variable, Scope::TypeReference], true)) {
                return null;
            }

            $index = $this->findPreviousSignificantIndex($tokens, $owner);
        }

        return null;
    }

    /**
     * Find the index of the last token before $before that is neither whitespace nor a comment.
     *
     * @param list<ParsedToken> $tokens
     */
    private function findPreviousSignificantIndex(array $tokens, int $before): ?int
    {
        for ($i = $before - 1; $i >= 0; --$i) {
            $scope = $tokens[$i]->getScope();
            if (Scope::Whitespace !== $scope && Scope::Comment !== $scope) {
                return $i;
            }
        }

        return null;
    }

    private function peekNextNonWhitespaceChar(string $code, int $position): ?string
    {
        $position = $this->skipWhitespace($code, $position);

        return $position < strlen($code) ? $code[$position] : null;
    }

    private function skipWhitespace(string $code, int $position): int
    {
        $length = strlen($code);
        while ($position < $length && 1 === preg_match('/\s/', $code[$position])) {
            ++$position;
        }

        return $position;
    }

    private function isBuiltInTypeLiteral(string $identifier): bool
    {
        return in_array($identifier, [
            'string',
            'number',
            'boolean',
            'object',
            'any',
            'unknown',
            'never',
            'symbol',
            'bigint',
        ], true);
    }

    /**
     * Parse an identifier starting at the given position.
     *
     * Identifiers follow ECMAScript, including non-ASCII letters and \u escapes.
     */
    private function parseIdentifier(string $code, int $position): string
    {
        return substr($code, $position, JavaScriptScanner::identifierLength($code, $position));
    }

    /**
     * Parse an operator starting at the given position.
     *
     * Handles single, double, and triple character operators.
     */
    private function parseOperator(string $code, int $position): string
    {
        $length = strlen($code);
        $char = $code[$position];

        // Three-character operators
        if ($position + 2 < $length) {
            $three = substr($code, $position, 3);
            if (in_array($three, ['===', '!==', '>>>', '**=', '<<=', '>>='], true)) {
                return $three;
            }
        }

        // Two-character operators
        if ($position + 1 < $length) {
            $two = substr($code, $position, 2);
            if (in_array($two, ['==', '!=', '<=', '>=', '&&', '||', '++', '--', '<<', '>>', '**', '+=', '-=', '*=', '/=', '%=', '&=', '|=', '^=', '??', '?.'], true)) {
                return $two;
            }
        }

        // Single-character operator
        return $char;
    }

    /**
     * Parse a numeric literal starting at the given position.
     *
     * Supports hexadecimal (0x), binary (0b), octal (0o), decimal, and scientific notation.
     */
    private function parseNumber(string $code, int $position): string
    {
        $number = '';
        $length = strlen($code);

        // Hex: 0x...
        if ($position + 1 < $length && '0' === $code[$position] && 'x' === strtolower($code[$position + 1])) {
            $number = '0x';
            $position += 2;
            while ($position < $length && ctype_xdigit($code[$position])) {
                $number .= $code[$position];
                ++$position;
            }

            return $number . $this->bigIntSuffix($code, $position);
        }

        // Binary: 0b...
        if ($position + 1 < $length && '0' === $code[$position] && 'b' === strtolower($code[$position + 1])) {
            $number = '0b';
            $position += 2;
            while ($position < $length && in_array($code[$position], ['0', '1'], true)) {
                $number .= $code[$position];
                ++$position;
            }

            return $number . $this->bigIntSuffix($code, $position);
        }

        // Octal: 0o...
        if ($position + 1 < $length && '0' === $code[$position] && 'o' === strtolower($code[$position + 1])) {
            $number = '0o';
            $position += 2;
            while ($position < $length && $code[$position] >= '0' && $code[$position] <= '7') {
                $number .= $code[$position];
                ++$position;
            }

            return $number . $this->bigIntSuffix($code, $position);
        }

        // Integer and decimal
        while ($position < $length && ctype_digit($code[$position])) {
            $number .= $code[$position];
            ++$position;
        }

        // BigInt: 123n
        if ('n' === ($code[$position] ?? '')) {
            return $number . 'n';
        }

        // Decimal part
        if ($position < $length && '.' === $code[$position]) {
            $number .= '.';
            ++$position;
            while ($position < $length && ctype_digit($code[$position])) {
                $number .= $code[$position];
                ++$position;
            }
        }

        // Exponent
        if ($position < $length && in_array(strtolower($code[$position]), ['e'], true)) {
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

        return $number;
    }

    /**
     * The "n" suffix of a BigInt literal at $position, or an empty string.
     */
    private function bigIntSuffix(string $code, int $position): string
    {
        return 'n' === ($code[$position] ?? '') ? 'n' : '';
    }

    /**
     * @param list<ParsedToken> $tokens
     */
    private function isRegexContext(array $tokens): bool
    {
        if ([] === $tokens) {
            return true;
        }

        $lastToken = $tokens[count($tokens) - 1];

        if (Scope::Whitespace === $lastToken->getScope()) {
            for ($i = count($tokens) - 1; $i >= 0; --$i) {
                if (Scope::Whitespace !== $tokens[$i]->getScope()) {
                    $lastToken = $tokens[$i];
                    break;
                }
            }
        }

        if (Scope::Whitespace === $lastToken->getScope()) {
            return true;
        }

        return in_array($lastToken->getText(), ['=', '(', '[', ',', ':', 'return', '{', ';'], true)
            || Scope::Operator === $lastToken->getScope();
    }

    /**
     * Parse a string literal with the given quote character.
     *
     * Handles escape sequences within the string.
     *
     * @param string $quote The quote character (' or ")
     */
    private function parseString(string $code, int $position, string $quote): string
    {
        $string = $quote;
        ++$position;
        $length = strlen($code);
        $escaped = false;

        while ($position < $length) {
            $char = $code[$position];
            $string .= $char;

            if ($escaped) {
                $escaped = false;
                ++$position;

                continue;
            }

            if ('\\' === $char) {
                $escaped = true;
                ++$position;

                continue;
            }

            if ($char === $quote) {
                break;
            }

            ++$position;
        }

        return $string;
    }

    /**
     * Parse a regular expression literal starting at the given position.
     *
     * Handles escape sequences, character classes, and regex flags.
     *
     * @return string|null The regex including delimiters and flags, or null if invalid
     */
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

                // Parse flags
                while ($position < $length && preg_match('/[gimsuvy]/', $code[$position])) {
                    $regex .= $code[$position];
                    ++$position;
                }

                return $regex;
            }

            if ("\n" === $char) {
                // Invalid regex (newline not allowed)
                return null;
            }

            $regex .= $char;
            ++$position;
        }

        // Unclosed regex
        return null;
    }

    /**
     * @param list<ParsedToken> $tokens
     */
    private function parseTemplateLiteral(string $code, int &$position, array &$tokens): void
    {
        $literal = '`';
        ++$position;
        $length = strlen($code);

        while ($position < $length) {
            $char = $code[$position];

            if ('\\' === $char) {
                $literal .= $char;
                ++$position;
                if ($position < $length) {
                    $literal .= $code[$position];
                    ++$position;
                }

                continue;
            }

            if ('$' === $char && $position + 1 < $length && '{' === $code[$position + 1]) {
                // End current literal part, even a lone opening backtick or one character
                if ('' !== $literal) {
                    $tokens[] = new ParsedToken($literal, Scope::String);
                }

                // Parse expression
                $expr = '${';
                $position += 2;
                $braceCount = 1;

                while ($position < $length && $braceCount > 0) {
                    if ('{' === $code[$position]) {
                        ++$braceCount;
                    } elseif ('}' === $code[$position]) {
                        --$braceCount;
                    }
                    $expr .= $code[$position];
                    ++$position;
                }

                $tokens[] = new ParsedToken($expr, Scope::StringTemplateExpression);
                $literal = '';

                continue;
            }

            if ('`' === $char) {
                $literal .= $char;
                ++$position;
                $tokens[] = new ParsedToken($literal, Scope::String);

                return;
            }

            $literal .= $char;
            ++$position;
        }

        // Unclosed template literal
        if ('' !== $literal) {
            $tokens[] = new ParsedToken($literal, Scope::String);
        }
    }

    /**
     * Reset TypeScript-specific parser state flags.
     *
     * Called at the start of each parse operation to ensure clean state.
     */
    private function resetTypeScriptState(): void
    {
        $this->expectingTypeDefinitionName = false;
        $this->expectingNamespaceName = false;
        $this->inTypeAnnotation = false;
        $this->pendingTypeAlias = false;
        $this->heritageClauseActive = false;
        $this->expectingFunctionName = false;
        $this->bracketStack = [];
        $this->annotationNesting = 0;
        $this->suspendedAnnotations = [];
        $this->pendingConditionals = [];
        $this->inModuleClause = false;
        $this->inModuleClauseBraces = false;
    }
}
