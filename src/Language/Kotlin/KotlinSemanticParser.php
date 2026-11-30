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

use Alto\Code\Highlight\Parser\ParsedStream;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;

/**
 * Kotlin Semantic Parser - Pass 2: Context-Aware Scope Assignment.
 *
 * Distinguishes declarations from references, resolves soft and modifier
 * keywords from their position, and tracks parenthesis and brace contexts to
 * recognize parameters, properties, enum entries, and lambda parameters.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class KotlinSemanticParser
{
    private const string BLOCK = 'block';
    private const string CLASS_BODY = 'class';
    private const string ENUM_ENTRIES = 'enum';

    private const string PARAMETERS = 'parameters';
    private const string PRIMARY_CONSTRUCTOR = 'primary';
    private const string CALL = 'call';
    private const string GROUP = 'group';

    private const array DECLARATION_KEYWORDS = [
        'class', 'interface', 'fun', 'val', 'var', 'object', 'typealias', 'package',
    ];

    private const array CONTROL_KEYWORDS = [
        'if', 'else', 'when', 'for', 'while', 'do', 'return', 'break', 'continue', 'throw', 'try',
    ];

    private const array OPERATOR_KEYWORDS = ['as', 'as?', 'is', '!is', 'in', '!in'];

    private const array MODIFIER_KEYWORDS = [
        'abstract', 'actual', 'annotation', 'companion', 'const', 'crossinline', 'data',
        'enum', 'expect', 'external', 'final', 'infix', 'inline', 'inner', 'internal',
        'lateinit', 'noinline', 'open', 'operator', 'out', 'override', 'private',
        'protected', 'public', 'reified', 'sealed', 'suspend', 'tailrec', 'value', 'vararg',
    ];

    /**
     * Hard keywords that a modifier can precede.
     */
    private const array MODIFIER_TARGETS = ['class', 'interface', 'fun', 'val', 'var', 'object', 'typealias'];

    /**
     * Soft keywords, other than modifiers, that a modifier can precede.
     */
    private const array SOFT_MODIFIER_TARGETS = ['constructor', 'get', 'set', 'init'];

    /**
     * Modifiers placed directly before a name: "vararg items", "out T", "reified T".
     */
    private const array NAME_MODIFIERS = ['out', 'reified', 'vararg', 'crossinline', 'noinline'];

    /**
     * A soft keyword followed by one of these tokens is used as a name.
     */
    private const array NAME_FOLLOWERS = [
        ':', '=', '.', '?.', ',', ')', ']', '[', '!!', '::', '+=', '-=', '*=', '/=', '%=', '++', '--',
    ];

    private const array BUILTIN_TYPES = [
        'Any', 'Unit', 'Nothing', 'Boolean', 'Byte', 'Short', 'Int', 'Long', 'Float', 'Double',
        'Char', 'String', 'Number', 'UByte', 'UShort', 'UInt', 'ULong', 'Array', 'BooleanArray',
        'ByteArray', 'ShortArray', 'IntArray', 'LongArray', 'FloatArray', 'DoubleArray',
        'CharArray', 'UByteArray', 'UShortArray', 'UIntArray', 'ULongArray', 'CharSequence',
        'Comparable', 'Throwable', 'dynamic',
    ];

    private const array BUILTIN_FUNCTIONS = [
        'println', 'print', 'readln', 'readLine', 'listOf', 'listOfNotNull', 'mutableListOf',
        'arrayListOf', 'setOf', 'mutableSetOf', 'hashSetOf', 'mapOf', 'mutableMapOf', 'hashMapOf',
        'arrayOf', 'intArrayOf', 'emptyList', 'emptySet', 'emptyMap', 'emptyArray', 'sequenceOf',
        'buildList', 'buildSet', 'buildMap', 'buildString', 'lazy', 'require', 'requireNotNull',
        'check', 'checkNotNull', 'error', 'assert', 'TODO', 'repeat', 'run', 'with', 'apply',
        'also', 'let', 'takeIf', 'takeUnless', 'maxOf', 'minOf',
    ];

    /**
     * Scopes of tokens that end an operand, used to detect infix calls ("a to b").
     */
    private const array OPERAND_SCOPES = [
        Scope::Variable, Scope::VariableProperty, Scope::VariableParameter, Scope::VariableThis,
        Scope::Number, Scope::String, Scope::Boolean, Scope::Null, Scope::Constant, Scope::EnumCase,
    ];

    /**
     * Scopes of tokens after which "(" opens an argument list.
     */
    private const array CALLEE_SCOPES = [
        Scope::FunctionCall, Scope::FunctionBuiltin, Scope::AttributeName, Scope::TypeReference,
        Scope::BuiltInType, Scope::EnumCase, Scope::VariableThis,
    ];

    private KotlinState $state = KotlinState::Default;

    /**
     * @var list<KotlinToken>
     */
    private array $tokens = [];

    /**
     * Open braces, with the parenthesis depth at which each one was opened.
     *
     * @var list<array{kind: string, parens: int}>
     */
    private array $braces = [];

    /**
     * @var list<string>
     */
    private array $parens = [];

    /**
     * Kind of body expected after a class header ('class' or 'enum').
     */
    private ?string $pendingBody = null;
    private int $pendingBodyParens = 0;
    private int $pendingBodyAngles = 0;
    private bool $inSupertypes = false;

    /**
     * The last name was a package segment of a qualified type.
     */
    private bool $namespaceChain = false;
    private bool $pendingEnum = false;
    private bool $pendingParameters = false;
    private bool $pendingWhen = false;
    private bool $atLineStart = true;

    /**
     * Inside "val name: Type" before any initializer, where "get()" is an accessor.
     */
    private bool $inPropertyHeader = false;

    /**
     * @var array<int, true>
     */
    private array $lambdaParameters = [];

    private ?KotlinToken $previous = null;
    private ?Scope $previousScope = null;

    /**
     * @param list<KotlinToken> $tokens
     */
    public function parse(array $tokens): ParsedStream
    {
        $this->tokens = $tokens;
        $parsedTokens = [];

        foreach ($tokens as $index => $token) {
            $scope = $this->determineScope($token, $index);
            $parsedTokens[] = new ParsedToken(text: $token->text, scope: $scope);
            $this->updateState($token, $scope, $index);
        }

        return new ParsedStream($parsedTokens);
    }

    private function determineScope(KotlinToken $token, int $index): Scope
    {
        return match ($token->type) {
            KotlinTokenType::Whitespace => Scope::Whitespace,
            KotlinTokenType::Comment => Scope::Comment,
            KotlinTokenType::DocComment => Scope::CommentDocblock,
            KotlinTokenType::Annotation => Scope::AttributeName,
            KotlinTokenType::Label => Scope::Keyword,
            KotlinTokenType::String, KotlinTokenType::CharLiteral => Scope::String,
            KotlinTokenType::TemplateDelimiter => Scope::StringTemplateExpression,
            KotlinTokenType::TemplateIdentifier => match ($token->text) {
                'this' => Scope::VariableThis,
                'it' => Scope::VariableParameter,
                default => Scope::Variable,
            },
            KotlinTokenType::Number => Scope::Number,
            KotlinTokenType::BooleanLiteral => Scope::Boolean,
            KotlinTokenType::NullLiteral => Scope::Null,
            KotlinTokenType::Operator => Scope::Operator,
            KotlinTokenType::Punctuation => Scope::Punctuation,
            KotlinTokenType::Keyword => $this->classifyKeyword($token->text),
            KotlinTokenType::SoftKeyword => $this->classifySoftKeyword($token->text, $index),
            KotlinTokenType::Identifier => $this->classifyIdentifier($token->text, $index),
        };
    }

    private function classifyKeyword(string $text): Scope
    {
        return match (true) {
            $this->previousIs('::') => Scope::Keyword,
            'this' === $text, 'super' === $text => Scope::VariableThis,
            in_array($text, self::DECLARATION_KEYWORDS, true) => Scope::KeywordDeclaration,
            in_array($text, self::CONTROL_KEYWORDS, true) => Scope::KeywordControl,
            in_array($text, self::OPERATOR_KEYWORDS, true) => Scope::KeywordOperator,
            default => Scope::Keyword,
        };
    }

    private function classifySoftKeyword(string $text, int $index): Scope
    {
        $next = $this->peek($index);

        if (isset($this->lambdaParameters[$index])
            || $this->previousIsAccess()
            || $this->previousIs('::')
            || (KotlinTokenType::Keyword === $this->previous?->type && Scope::KeywordDeclaration === $this->previousScope)
            || (null !== $next && in_array($next->text, self::NAME_FOLLOWERS, true) && $this->isCodeToken($next))) {
            return $this->classifyIdentifier($text, $index);
        }

        if (in_array($text, self::MODIFIER_KEYWORDS, true) && $this->isModifierUsage($text, $index)) {
            return Scope::StorageModifier;
        }

        $isKeyword = match ($text) {
            'import' => $this->atLineStart,
            'get', 'set' => $this->isAccessor($text, $index),
            'init' => '{' === $next?->text,
            'constructor' => '(' === $next?->text,
            'catch' => '(' === $next?->text && $this->previousIs('}'),
            'finally' => '{' === $next?->text && $this->previousIs('}'),
            'by' => $this->isDelegation($index),
            'where' => KotlinTokenType::Identifier === $next?->type && ':' === $this->peek($index, 2)?->text,
            default => false,
        };

        if (!$isKeyword) {
            return $this->classifyIdentifier($text, $index);
        }

        return match ($text) {
            'catch', 'finally' => Scope::KeywordControl,
            'by' => Scope::KeywordOperator,
            'where' => Scope::Keyword,
            default => Scope::KeywordDeclaration,
        };
    }

    private function classifyIdentifier(string $text, int $index): Scope
    {
        if (isset($this->lambdaParameters[$index])) {
            return Scope::VariableParameter;
        }

        $next = $this->peek($index);

        switch ($this->state) {
            case KotlinState::InImportPath:
                return $this->startsUppercase($text) ? Scope::TypeReference : Scope::NamespaceName;

            case KotlinState::ExpectingTypeName:
                return Scope::TypeDefinition;

            case KotlinState::ExpectingFunctionName:
                // Receiver types and type parameters come before the name
                return '(' === $next?->text ? Scope::FunctionDefinition : $this->typeScope($text);

            case KotlinState::ExpectingVariableName:
                if (in_array($next?->text, ['.', '?.', '<', '>', '?'], true)) {
                    return $this->typeScope($text);
                }

                if ($this->isConstantName($text)) {
                    return Scope::Constant;
                }

                return $this->isPropertyContext() ? Scope::VariableProperty : Scope::Variable;

            case KotlinState::Default:
                break;
        }

        $paren = $this->currentParen();

        // Declared parameter: "name: Type"
        if (':' === $next?->text && in_array($paren, [self::PARAMETERS, self::PRIMARY_CONSTRUCTOR], true)) {
            return Scope::VariableParameter;
        }

        // Setter parameter without a type: set(value)
        if (self::PARAMETERS === $paren && $this->previousIs('(') && ')' === $next?->text) {
            return Scope::VariableParameter;
        }

        // Named argument: "name = value"
        if ('=' === $next?->text && self::CALL === $paren && ($this->previousIs('(') || $this->previousIs(','))) {
            return Scope::VariableParameter;
        }

        // Callable reference: ::name, Type::name
        if ($this->previousIs('::')) {
            return Scope::FunctionCall;
        }

        // Qualified type names: java.io.Serializable, kotlin.collections.List
        if ($this->namespaceChain && $this->previousIs('.')) {
            return '.' === $next?->text && !$this->startsUppercase($text) ? Scope::NamespaceName : $this->typeScope($text);
        }

        if ($this->isTypeContext() || ($this->inSupertypes && $this->isInClassHeader())) {
            return '.' === $next?->text && !$this->startsUppercase($text) ? Scope::NamespaceName : $this->typeScope($text);
        }

        if ($this->isEnumEntry($index)) {
            return Scope::EnumCase;
        }

        if (in_array($text, self::BUILTIN_TYPES, true)) {
            return Scope::BuiltInType;
        }

        $afterAccess = $this->previousIsAccess();

        if ($this->isCallee($index)) {
            return !$afterAccess && in_array($text, self::BUILTIN_FUNCTIONS, true)
                ? Scope::FunctionBuiltin
                : Scope::FunctionCall;
        }

        if ($this->isInfixCall($text, $index)) {
            return Scope::FunctionCall;
        }

        if ($this->isConstantName($text)) {
            return Scope::Constant;
        }

        if ($this->startsUppercase($text)) {
            return Scope::TypeReference;
        }

        if ($afterAccess) {
            return Scope::VariableProperty;
        }

        return 'it' === $text ? Scope::VariableParameter : Scope::Variable;
    }

    /**
     * Upper snake case names: MAX_SIZE, RED.
     */
    private function isConstantName(string $text): bool
    {
        return strlen($text) > 1 && 1 === preg_match('/^[A-Z][A-Z0-9_]*$/', $text);
    }

    private function typeScope(string $text): Scope
    {
        return in_array($text, self::BUILTIN_TYPES, true) ? Scope::BuiltInType : Scope::TypeReference;
    }

    private function isModifierUsage(string $text, int $index): bool
    {
        $next = $this->peekOnSameLine($index);

        if (null === $next) {
            return false;
        }

        return match ($next->type) {
            KotlinTokenType::Annotation => true,
            KotlinTokenType::Keyword => in_array($next->text, self::MODIFIER_TARGETS, true),
            KotlinTokenType::SoftKeyword => in_array($next->text, self::MODIFIER_KEYWORDS, true)
                || in_array($next->text, self::SOFT_MODIFIER_TARGETS, true)
                || in_array($text, self::NAME_MODIFIERS, true),
            KotlinTokenType::Identifier => in_array($text, self::NAME_MODIFIERS, true),
            // Suspending function type: suspend () -> Unit
            KotlinTokenType::Punctuation => 'suspend' === $text && '(' === $next->text,
            default => false,
        };
    }

    private function isAccessor(string $text, int $index): bool
    {
        $afterPropertyHeader = $this->inPropertyHeader && (
            in_array($this->previousScope, [Scope::TypeReference, Scope::BuiltInType, Scope::Variable, Scope::VariableProperty, Scope::Constant], true)
            || $this->previousIs('?') || $this->previousIs('>')
        );

        if (!$this->atLineStart && !$afterPropertyHeader
            && Scope::StorageModifier !== $this->previousScope && Scope::AttributeName !== $this->previousScope) {
            return false;
        }

        $next = $this->peekOnSameLine($index);

        if (null === $next) {
            return true;
        }

        if ('(' !== $next->text) {
            return false;
        }

        $afterParen = $this->peek($index, 2);

        if ('get' === $text) {
            return ')' === $afterParen?->text;
        }

        return null !== $afterParen
            && in_array($afterParen->type, [KotlinTokenType::Identifier, KotlinTokenType::SoftKeyword], true)
            && in_array($this->peek($index, 3)?->text, [')', ':'], true);
    }

    private function isDelegation(int $index): bool
    {
        $follows = in_array($this->previousScope, [Scope::TypeReference, Scope::BuiltInType, Scope::Variable, Scope::VariableProperty], true)
            || $this->previousIs(')') || $this->previousIs('>') || $this->previousIs('?');
        $next = $this->peekOnSameLine($index);

        return $follows && null !== $next && (
            in_array($next->type, [KotlinTokenType::Identifier, KotlinTokenType::SoftKeyword, KotlinTokenType::Keyword], true)
            || '(' === $next->text
        );
    }

    private function isTypeContext(): bool
    {
        if ($this->previousIs(':')) {
            return true;
        }

        return KotlinTokenType::Keyword === $this->previous?->type
            && in_array($this->previous->text, ['is', '!is', 'as', 'as?'], true);
    }

    private function isEnumEntry(int $index): bool
    {
        $brace = $this->currentBrace();

        if (null === $brace || self::ENUM_ENTRIES !== $brace['kind'] || count($this->parens) !== $brace['parens']) {
            return false;
        }

        $next = $this->peek($index);

        return null === $next || in_array($next->text, [',', ';', '}', '(', '{'], true);
    }

    private function isCallee(int $index): bool
    {
        $next = $this->peek($index);

        // Labeled trailing lambda: list.forEach lit@{ ... }
        if (KotlinTokenType::Label === $next?->type) {
            return '{' === $this->peek($index, 2)?->text;
        }

        if (null === $next || !$this->isCodeToken($next)) {
            return false;
        }

        if ('(' === $next->text) {
            return true;
        }

        // Trailing lambda on the same line: list.forEach { ... }
        if ('{' === $next->text) {
            return null !== $this->peekOnSameLine($index);
        }

        return '<' === $next->text && $this->isGenericCall($index);
    }

    /**
     * Detect explicit type arguments before a call: listOf<String>(), emptyMap<K, V>().
     */
    private function isGenericCall(int $index): bool
    {
        $angles = 0;
        $parens = 0;
        $count = count($this->tokens);
        $limit = min($count, $index + 96);

        for ($i = $index + 1; $i < $limit; ++$i) {
            $token = $this->tokens[$i];

            if ($this->isTrivia($token) || in_array($token->type, [KotlinTokenType::Identifier, KotlinTokenType::SoftKeyword], true)) {
                continue;
            }

            if (!$this->isCodeToken($token) && 'in' !== $token->text) {
                return false;
            }

            switch ($token->text) {
                case '<':
                    ++$angles;
                    break;

                case '>':
                    if (0 === --$angles) {
                        $after = $this->peek($i);

                        return '(' === $after?->text || '{' === $after?->text;
                    }
                    break;

                case '(':
                    ++$parens;
                    break;

                case ')':
                    if (--$parens < 0) {
                        return false;
                    }
                    break;

                case ',':
                case '.':
                case '?':
                case '*':
                case '->':
                case ':':
                case 'in':
                    break;

                default:
                    return false;
            }
        }

        return false;
    }

    /**
     * Detect infix function calls between two operands: "1 until 10", "a to b".
     */
    private function isInfixCall(string $text, int $index): bool
    {
        if ($this->atLineStart || !ctype_lower($text[0])) {
            return false;
        }

        $operandBefore = in_array($this->previousScope, self::OPERAND_SCOPES, true)
            || $this->previousIs(')') || $this->previousIs(']');

        if (!$operandBefore || KotlinTokenType::TemplateIdentifier === $this->previous?->type) {
            return false;
        }

        $next = $this->peekOnSameLine($index);

        return null !== $next && (
            in_array($next->type, [
                KotlinTokenType::Identifier, KotlinTokenType::Number, KotlinTokenType::String,
                KotlinTokenType::CharLiteral, KotlinTokenType::BooleanLiteral, KotlinTokenType::NullLiteral,
            ], true)
            || 'this' === $next->text
            || '(' === $next->text
        );
    }

    private function isPropertyContext(): bool
    {
        if (self::PRIMARY_CONSTRUCTOR === $this->currentParen()) {
            return true;
        }

        $brace = $this->currentBrace();

        return null !== $brace && self::BLOCK !== $brace['kind'] && count($this->parens) === $brace['parens'];
    }

    private function updateState(KotlinToken $token, Scope $scope, int $index): void
    {
        if (KotlinTokenType::Whitespace === $token->type) {
            if (str_contains($token->text, "\n")) {
                $this->endLine();
            }

            return;
        }

        if ($this->isTrivia($token)) {
            return;
        }

        match ($token->type) {
            KotlinTokenType::Keyword => $this->updateForKeyword($token->text),
            KotlinTokenType::SoftKeyword, KotlinTokenType::Identifier => $this->updateForName($token->text, $scope),
            KotlinTokenType::Punctuation, KotlinTokenType::Operator => $this->updateForSymbol($token->text, $index),
            default => null,
        };

        $this->namespaceChain = Scope::NamespaceName === $scope || ($this->namespaceChain && '.' === $token->text);
        $this->previous = $token;
        $this->previousScope = $scope;
        $this->atLineStart = false;
    }

    private function endLine(): void
    {
        $this->atLineStart = true;
        $this->inPropertyHeader = false;

        if (KotlinState::InImportPath === $this->state) {
            $this->state = KotlinState::Default;
        }

        // A class header without a body ends with its line
        if (null !== $this->pendingBody && count($this->parens) === $this->pendingBodyParens
            && !$this->previousIs(':') && !$this->previousIs(',')) {
            $this->pendingBody = null;
            $this->inSupertypes = false;
        }
    }

    private function updateForKeyword(string $text): void
    {
        if ($this->previousIs('::')) {
            return;
        }

        switch ($text) {
            case 'fun':
                $this->state = KotlinState::ExpectingFunctionName;
                break;

            case 'class':
            case 'interface':
            case 'object':
                $this->state = KotlinState::ExpectingTypeName;
                $this->pendingBody = $this->pendingEnum && 'class' === $text ? self::ENUM_ENTRIES : self::CLASS_BODY;
                $this->pendingBodyParens = count($this->parens);
                $this->pendingBodyAngles = 0;
                $this->inSupertypes = false;
                $this->pendingEnum = false;
                break;

            case 'typealias':
                $this->state = KotlinState::ExpectingTypeName;
                break;

            case 'val':
            case 'var':
                $this->state = KotlinState::ExpectingVariableName;
                $this->inPropertyHeader = true;
                break;

            case 'package':
                $this->state = KotlinState::InImportPath;
                break;

            case 'when':
                $this->pendingWhen = true;
                break;
        }
    }

    private function updateForName(string $text, Scope $scope): void
    {
        if (Scope::StorageModifier === $scope) {
            $this->pendingEnum = $this->pendingEnum || 'enum' === $text;

            return;
        }

        if (Scope::KeywordOperator === $scope) {
            // Delegation ends the supertype list: class A : I by impl
            $this->inSupertypes = false;

            return;
        }

        if (Scope::KeywordDeclaration === $scope || Scope::KeywordControl === $scope) {
            if ('import' === $text) {
                $this->state = KotlinState::InImportPath;
            } elseif (in_array($text, ['constructor', 'catch', 'set', 'get'], true)) {
                $this->pendingParameters = true;
            }

            return;
        }

        if (Scope::FunctionDefinition === $scope) {
            $this->state = KotlinState::Default;
            $this->pendingParameters = true;

            return;
        }

        if (Scope::TypeDefinition === $scope
            || (KotlinState::ExpectingVariableName === $this->state && in_array($scope, [Scope::Variable, Scope::VariableProperty, Scope::Constant], true))) {
            $this->state = KotlinState::Default;
        }
    }

    private function updateForSymbol(string $text, int $index): void
    {
        switch ($text) {
            case '(':
                $this->parens[] = $this->resolveParenKind();
                $this->pendingParameters = false;
                $this->resetDeclarationState();
                break;

            case ')':
                array_pop($this->parens);
                break;

            case '{':
                $this->openBrace($index);
                break;

            case '}':
                array_pop($this->braces);
                break;

            case ';':
                $this->inPropertyHeader = false;
                $this->endStatement();
                break;

            case ':':
                if ($this->isInClassHeader() && 0 === $this->pendingBodyAngles) {
                    $this->inSupertypes = true;
                }
                // Type parameter bounds keep the function name pending: fun <T : Any> name()
                if (KotlinState::ExpectingFunctionName !== $this->state) {
                    $this->resetDeclarationState();
                }
                break;

            case '=':
                $this->inPropertyHeader = false;
                $this->resetDeclarationState();
                break;

            case '<':
            case '>':
                if ($this->isInClassHeader()) {
                    $this->pendingBodyAngles += '<' === $text ? 1 : -1;
                }
                break;

            default:
                if (KotlinState::ExpectingTypeName === $this->state) {
                    $this->state = KotlinState::Default;
                }
        }
    }

    private function isInClassHeader(): bool
    {
        return null !== $this->pendingBody && count($this->parens) === $this->pendingBodyParens;
    }

    private function resolveParenKind(): string
    {
        if (null !== $this->pendingBody && !$this->inSupertypes && count($this->parens) === $this->pendingBodyParens
            && (Scope::TypeDefinition === $this->previousScope || $this->previousIs('>') || 'constructor' === $this->previous?->text)) {
            return self::PRIMARY_CONSTRUCTOR;
        }

        if ($this->pendingParameters || KotlinState::ExpectingFunctionName === $this->state) {
            return self::PARAMETERS;
        }

        if (in_array($this->previousScope, self::CALLEE_SCOPES, true) || $this->previousIs('>')) {
            return self::CALL;
        }

        return self::GROUP;
    }

    private function openBrace(int $index): void
    {
        $depth = count($this->parens);

        if (null !== $this->pendingBody && $depth === $this->pendingBodyParens) {
            $this->braces[] = ['kind' => $this->pendingBody, 'parens' => $depth];
            $this->pendingBody = null;
            $this->inSupertypes = false;
        } elseif ($this->pendingWhen) {
            $this->braces[] = ['kind' => self::BLOCK, 'parens' => $depth];
            $this->pendingWhen = false;
        } else {
            $this->braces[] = ['kind' => self::BLOCK, 'parens' => $depth];
            $this->detectLambdaParameters($index);
        }

        $this->state = KotlinState::Default;
        $this->pendingParameters = false;
    }

    private function endStatement(): void
    {
        $last = count($this->braces) - 1;

        // The first ";" in an enum body ends its entries
        if ($last >= 0 && self::ENUM_ENTRIES === $this->braces[$last]['kind'] && count($this->parens) === $this->braces[$last]['parens']) {
            $this->braces[$last]['kind'] = self::CLASS_BODY;
        }

        if (KotlinState::InImportPath === $this->state) {
            $this->state = KotlinState::Default;
        }
    }

    private function resetDeclarationState(): void
    {
        if (KotlinState::ExpectingTypeName === $this->state || KotlinState::ExpectingVariableName === $this->state
            || KotlinState::ExpectingFunctionName === $this->state) {
            $this->state = KotlinState::Default;
        }
    }

    /**
     * Mark the parameter names of a lambda that starts at $index: { a, (b, c): Pair<X, Y> -> ... }.
     */
    private function detectLambdaParameters(int $index): void
    {
        $candidates = [];
        $inType = false;
        $angles = 0;
        $parens = 0;
        $limit = min(count($this->tokens), $index + 128);

        for ($i = $index + 1; $i < $limit; ++$i) {
            $token = $this->tokens[$i];

            if ($this->isTrivia($token)) {
                continue;
            }

            if (KotlinTokenType::Identifier === $token->type || KotlinTokenType::SoftKeyword === $token->type) {
                if (!$inType) {
                    $candidates[] = $i;
                }
                continue;
            }

            if (!$this->isCodeToken($token)) {
                return;
            }

            switch ($token->text) {
                case '->':
                    if (0 === $parens && 0 === $angles) {
                        foreach ($candidates as $candidate) {
                            $this->lambdaParameters[$candidate] = true;
                        }
                    }

                    return;

                case ',':
                    $inType = $inType && $angles > 0;
                    break;

                case ':':
                    $inType = true;
                    break;

                case '(':
                    ++$parens;
                    break;

                case ')':
                    if (--$parens < 0) {
                        return;
                    }
                    break;

                case '<':
                    ++$angles;
                    break;

                case '>':
                    --$angles;
                    break;

                case '.':
                case '?':
                case '*':
                    break;

                default:
                    return;
            }
        }
    }

    /**
     * First significant token after $index, skipping whitespace and comments.
     */
    private function peek(int $index, int $offset = 1): ?KotlinToken
    {
        $found = 0;

        for ($i = $index + 1, $count = count($this->tokens); $i < $count; ++$i) {
            if ($this->isTrivia($this->tokens[$i])) {
                continue;
            }

            if (++$found === $offset) {
                return $this->tokens[$i];
            }
        }

        return null;
    }

    /**
     * First significant token after $index, or null when a line break comes first.
     */
    private function peekOnSameLine(int $index): ?KotlinToken
    {
        for ($i = $index + 1, $count = count($this->tokens); $i < $count; ++$i) {
            $token = $this->tokens[$i];

            if ($this->isTrivia($token)) {
                if (str_contains($token->text, "\n")) {
                    return null;
                }
                continue;
            }

            return $token;
        }

        return null;
    }

    private function isTrivia(KotlinToken $token): bool
    {
        return KotlinTokenType::Whitespace === $token->type
            || KotlinTokenType::Comment === $token->type
            || KotlinTokenType::DocComment === $token->type;
    }

    private function isCodeToken(KotlinToken $token): bool
    {
        return KotlinTokenType::Punctuation === $token->type || KotlinTokenType::Operator === $token->type;
    }

    private function previousIs(string $text): bool
    {
        return null !== $this->previous && $text === $this->previous->text && $this->isCodeToken($this->previous);
    }

    private function previousIsAccess(): bool
    {
        return $this->previousIs('.') || $this->previousIs('?.');
    }

    private function startsUppercase(string $text): bool
    {
        $first = '`' === $text[0] ? ($text[1] ?? '') : $text[0];

        return '' !== $first && ctype_upper($first);
    }

    private function currentParen(): ?string
    {
        return [] === $this->parens ? null : $this->parens[count($this->parens) - 1];
    }

    /**
     * @return array{kind: string, parens: int}|null
     */
    private function currentBrace(): ?array
    {
        return [] === $this->braces ? null : $this->braces[count($this->braces) - 1];
    }
}
