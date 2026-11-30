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

use Alto\Code\Highlight\Parser\ParsedStream;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;

/**
 * C and C++ Semantic Parser - Pass 2: Context-Aware Scope Assignment.
 *
 * A definition pass first collects user-defined type names (records, enums,
 * typedefs, aliases, concepts and template parameters) and enumerators, so
 * that later and earlier references resolve to the same scope. The main pass
 * then distinguishes function definitions from calls, parameters, fields,
 * namespaces, attributes and macros, using brace, parenthesis and
 * preprocessor context.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class CSemanticParser
{
    /**
     * C standard library functions highlighted as built-ins when called.
     */
    private const array LIBRARY_FUNCTIONS = [
        'abort', 'abs', 'assert', 'atexit', 'atof', 'atoi', 'atol', 'bsearch',
        'calloc', 'ceil', 'clock', 'cos', 'exit', 'exp', 'fabs', 'fclose',
        'fflush', 'fgets', 'floor', 'fopen', 'fprintf', 'fputs', 'fread',
        'free', 'fscanf', 'fseek', 'ftell', 'fwrite', 'getchar', 'getenv',
        'isalpha', 'isdigit', 'islower', 'isspace', 'isupper', 'labs', 'log',
        'malloc', 'memchr', 'memcmp', 'memcpy', 'memmove', 'memset', 'perror',
        'pow', 'printf', 'putchar', 'puts', 'qsort', 'rand', 'realloc',
        'scanf', 'sin', 'snprintf', 'sprintf', 'sqrt', 'srand', 'sscanf',
        'strcat', 'strchr', 'strcmp', 'strcpy', 'strdup', 'strerror', 'strlen',
        'strncat', 'strncmp', 'strncpy', 'strrchr', 'strstr', 'strtod',
        'strtok', 'strtol', 'strtoul', 'tan', 'time', 'tolower', 'toupper',
        'va_arg', 'va_copy', 'va_end', 'va_start', 'vfprintf', 'vprintf',
        'vsnprintf',
    ];

    /**
     * Standard typedefs shared by C and C++.
     */
    private const array SUPPORT_TYPES = [
        'FILE', 'clock_t', 'div_t', 'fpos_t', 'int8_t', 'int16_t', 'int32_t',
        'int64_t', 'intmax_t', 'intptr_t', 'jmp_buf', 'ldiv_t', 'max_align_t',
        'mbstate_t', 'nullptr_t', 'off_t', 'ptrdiff_t', 'sig_atomic_t',
        'size_t', 'ssize_t', 'time_t', 'uint8_t', 'uint16_t', 'uint32_t',
        'uint64_t', 'uintmax_t', 'uintptr_t', 'va_list', 'wint_t',
    ];

    /**
     * C++ standard library types, recognized after `std::`.
     */
    private const array STD_TYPES = [
        'any', 'array', 'atomic', 'byte', 'deque', 'exception', 'forward_list',
        'fstream', 'function', 'ifstream', 'initializer_list', 'istream',
        'istringstream', 'list', 'lock_guard', 'map', 'multimap', 'multiset',
        'mutex', 'ofstream', 'optional', 'ostream', 'ostringstream', 'pair',
        'priority_queue', 'queue', 'runtime_error', 'set', 'shared_ptr',
        'size_t', 'span', 'stack', 'string', 'string_view', 'stringstream',
        'thread', 'tuple', 'unique_lock', 'unique_ptr', 'unordered_map',
        'unordered_set', 'variant', 'vector', 'weak_ptr', 'wstring',
    ];

    /**
     * Predefined identifiers and macros.
     */
    private const array BUILTIN_CONSTANTS = [
        '__COUNTER__', '__DATE__', '__FILE__', '__FUNCTION__', '__LINE__',
        '__PRETTY_FUNCTION__', '__STDC__', '__STDC_HOSTED__',
        '__STDC_VERSION__', '__TIME__', '__VA_ARGS__', '__VA_OPT__',
        '__cplusplus', '__func__',
    ];

    /**
     * Standard library macros and objects.
     */
    private const array SUPPORT_CONSTANTS = [
        'BUFSIZ', 'CHAR_BIT', 'EOF', 'EXIT_FAILURE', 'EXIT_SUCCESS', 'INT_MAX',
        'INT_MIN', 'LONG_MAX', 'LONG_MIN', 'RAND_MAX', 'SIZE_MAX', 'UINT_MAX',
        'errno', 'stderr', 'stdin', 'stdout',
    ];

    /**
     * Function-like operators available in preprocessor conditions.
     */
    private const array PREPROCESSOR_FUNCTIONS = [
        '__has_attribute', '__has_builtin', '__has_c_attribute',
        '__has_cpp_attribute', '__has_embed', '__has_include',
        '__has_include_next',
    ];

    /**
     * Keywords that introduce a brace-delimited record body.
     */
    private const array RECORD_KEYWORDS = ['struct', 'union', 'class', 'enum'];

    /**
     * Keywords whose parenthesized argument decorates a declaration.
     */
    private const array SPECIFIER_KEYWORDS = ['__attribute__', '__declspec', 'alignas', '_Alignas'];

    /**
     * @var list<CToken>
     */
    private array $tokens = [];

    /**
     * Significant token indexes, per group: group 0 is code, every other
     * group is one preprocessor directive.
     *
     * @var array<int, list<int>>
     */
    private array $groups = [];

    /**
     * @var array<int, array{int, int}> token index => [group, position]
     */
    private array $positions = [];

    /**
     * @var array<int, Scope> token index => scope fixed by the definition pass
     */
    private array $definitions = [];

    /**
     * @var array<int, Scope> token index => scope assigned by the main pass
     */
    private array $scopes = [];

    /**
     * @var array<string, true>
     */
    private array $typeNames = [];

    /**
     * @var array<string, true>
     */
    private array $enumCases = [];

    /**
     * @var array<string, true>
     */
    private array $conceptNames = [];

    /**
     * Non-type template parameter names.
     *
     * @var array<string, true>
     */
    private array $valueNames = [];

    /**
     * Open braces: kind, parenthesis depth at opening, record name.
     *
     * @var list<array{CBlockKind, int, ?string}>
     */
    private array $blocks = [];

    private int $parenDepth = 0;

    private ?CBlockKind $pendingBlock = null;

    private ?string $pendingName = null;

    private int $pendingParenDepth = 0;

    private bool $inBaseClause = false;

    private bool $inMemberInitializers = false;

    private bool $inNamespaceName = false;

    private bool $expectParameters = false;

    private int $parameterDepth = -1;

    private int $attributeDepth = -1;

    private ?string $directive = null;

    private int $macroParameterState = 0;

    /**
     * @var array<string, true>
     */
    private array $macroParameters = [];

    public function __construct(
        private readonly CDialect $dialect = CDialect::C,
    ) {}

    /**
     * @param list<CToken> $tokens
     */
    public function parse(array $tokens): ParsedStream
    {
        $this->reset($tokens);
        $this->collectDefinitions();

        $parsedTokens = [];
        foreach ($tokens as $index => $token) {
            $scope = $this->determineScope($index, $token);
            $this->scopes[$index] = $scope;
            $parsedTokens[] = new ParsedToken(text: $token->text, scope: $scope);
            $this->updateState($index, $token, $scope);
        }

        return new ParsedStream($parsedTokens);
    }

    /**
     * @param list<CToken> $tokens
     */
    private function reset(array $tokens): void
    {
        $this->tokens = $tokens;
        $this->groups = [0 => []];
        $this->positions = [];
        $this->definitions = [];
        $this->scopes = [];
        $this->typeNames = [];
        $this->enumCases = [];
        $this->conceptNames = [];
        $this->valueNames = [];
        $this->blocks = [];
        $this->parenDepth = 0;
        $this->pendingBlock = null;
        $this->pendingName = null;
        $this->pendingParenDepth = 0;
        $this->inBaseClause = false;
        $this->inMemberInitializers = false;
        $this->inNamespaceName = false;
        $this->expectParameters = false;
        $this->parameterDepth = -1;
        $this->attributeDepth = -1;
        $this->directive = null;
        $this->macroParameterState = 0;
        $this->macroParameters = [];

        $group = 0;
        $directives = 0;
        foreach ($tokens as $index => $token) {
            if (CTokenType::Directive === $token->type) {
                $group = ++$directives;
                $this->groups[$group] = [];
            } elseif (CTokenType::Whitespace === $token->type && str_contains($token->text, "\n")) {
                $group = 0;
            }

            if ($this->isSignificant($token)) {
                $this->positions[$index] = [$group, count($this->groups[$group])];
                $this->groups[$group][] = $index;
            }
        }
    }

    private function isSignificant(CToken $token): bool
    {
        return match ($token->type) {
            CTokenType::Whitespace, CTokenType::Comment, CTokenType::DocComment, CTokenType::LineContinuation => false,
            default => true,
        };
    }

    // =========================================================================
    // Definition pass
    // =========================================================================

    private function collectDefinitions(): void
    {
        $list = $this->groups[0];

        foreach ($list as $position => $index) {
            $token = $this->tokens[$index];
            if (CTokenType::Keyword !== $token->type) {
                continue;
            }

            if ('typename' === $token->text || 'class' === $token->text) {
                $this->collectTypeParameter($list, $position);
            }

            match ($token->text) {
                'struct', 'union', 'class', 'enum' => $this->collectRecord($list, $position),
                'typedef' => $this->collectTypedef($list, $position),
                'using', 'concept' => $this->collectAlias($list, $position),
                'template' => $this->collectTemplateParameters($list, $position),
                default => null,
            };
        }
    }

    /**
     * @param list<int> $list
     */
    private function collectRecord(array $list, int $position): void
    {
        $isEnum = 'enum' === $this->tokens[$list[$position]]->text;
        $current = $position + 1;

        if ($isEnum && $this->isKeyword($this->at($list, $current), 'class', 'struct')) {
            ++$current;
        }

        $current = $this->skipSpecifiers($list, $current);
        $name = $this->at($list, $current);

        if (null !== $name && CTokenType::Identifier === $name->type) {
            // C tags live in their own namespace and are always referenced
            // after their keyword; C++ class names are types on their own.
            if ($this->dialect->isCpp()) {
                $this->typeNames[$name->text] = true;
            }
            $next = $current + 1;
            while ($this->isWord($this->at($list, $next), 'final')) {
                ++$next;
            }

            if ($this->isPunctuation($this->at($list, $next), '{') || $this->isOperator($this->at($list, $next), ':')) {
                $this->definitions[$list[$current]] = Scope::TypeDefinition;
            }
            $current = $next;
        }

        if (!$isEnum) {
            return;
        }

        // Find the enumerator list: `enum E : int { ... }`.
        for ($count = count($list); $current < $count; ++$current) {
            $token = $this->tokens[$list[$current]];
            if ($this->isPunctuation($token, '{')) {
                $this->collectEnumerators($list, $current);

                return;
            }

            if ($this->isPunctuation($token, ';', '(', ')', '}')) {
                return;
            }
        }
    }

    /**
     * @param list<int> $list
     */
    private function collectEnumerators(array $list, int $open): void
    {
        $depth = 0;

        for ($current = $open + 1, $count = count($list); $current < $count; ++$current) {
            $token = $this->tokens[$list[$current]];

            if ($this->isPunctuation($token, '{', '(', '[')) {
                ++$depth;
            } elseif ($this->isPunctuation($token, '}', ')', ']')) {
                if (0 === $depth) {
                    return;
                }
                --$depth;
            } elseif (0 === $depth && CTokenType::Identifier === $token->type && $this->isPunctuation($this->at($list, $current - 1), '{', ',')) {
                $this->enumCases[$token->text] = true;
                $this->definitions[$list[$current]] = Scope::EnumCase;
            }
        }
    }

    /**
     * Collect the names declared by a typedef, including function pointer
     * and array typedefs.
     *
     * @param list<int> $list
     */
    private function collectTypedef(array $list, int $position): void
    {
        $braces = 0;
        $parens = 0;
        $brackets = 0;

        for ($current = $position + 1, $count = count($list); $current < $count; ++$current) {
            $token = $this->tokens[$list[$current]];

            if (CTokenType::Punctuation === $token->type) {
                match ($token->text) {
                    '{' => ++$braces,
                    '}' => --$braces,
                    '(' => ++$parens,
                    ')' => --$parens,
                    '[' => ++$brackets,
                    ']' => --$brackets,
                    default => null,
                };

                if ($braces < 0 || (0 === $braces && ';' === $token->text)) {
                    return;
                }
                continue;
            }

            if (CTokenType::Identifier !== $token->type || 0 !== $braces || 0 !== $brackets) {
                continue;
            }

            $next = $this->at($list, $current + 1);
            $isPlainName = 0 === $parens && $this->isPunctuation($next, ';', ',', '[');
            $isPointerName = $parens > 0
                && $this->isOperator($this->at($list, $current - 1), '*', '&', '^')
                && $this->isPunctuation($this->at($list, $current - 2), '(')
                && $this->isPunctuation($next, ')', '[');

            if ($isPlainName || $isPointerName) {
                $this->typeNames[$token->text] = true;
                $this->definitions[$list[$current]] = Scope::TypeDefinition;
            }
        }
    }

    /**
     * Collect `using Name = type;` and `concept Name = ...;`.
     *
     * @param list<int> $list
     */
    private function collectAlias(array $list, int $position): void
    {
        $name = $this->at($list, $position + 1);
        if (null === $name || CTokenType::Identifier !== $name->type) {
            return;
        }

        $isConcept = 'concept' === $this->tokens[$list[$position]]->text;
        if ($isConcept || $this->isOperator($this->at($list, $position + 2), '=')) {
            $this->typeNames[$name->text] = true;
            $this->definitions[$list[$position + 1]] = Scope::TypeDefinition;
        }

        if ($isConcept) {
            $this->conceptNames[$name->text] = true;
        }
    }

    /**
     * Collect `typename T` or `class... Ts` in a template or generic lambda
     * parameter list.
     *
     * @param list<int> $list
     */
    private function collectTypeParameter(array $list, int $position): void
    {
        $current = $position + 1;
        if ($this->isOperator($this->at($list, $current), '...')) {
            ++$current;
        }

        $name = $this->at($list, $current);
        $next = $this->at($list, $current + 1);

        if (null !== $name && CTokenType::Identifier === $name->type && ($this->isPunctuation($next, ',') || $this->isOperator($next, '>', '>>', '='))) {
            $this->typeNames[$name->text] = true;
            $this->definitions[$list[$current]] = Scope::TypeDefinition;
        }
    }

    /**
     * Collect constrained type parameters: `template <Concept T, std::integral U>`.
     *
     * @param list<int> $list
     */
    private function collectTemplateParameters(array $list, int $position): void
    {
        $open = $position + 1;
        if (!$this->isOperator($this->at($list, $open), '<')) {
            return;
        }

        $close = $this->findTemplateClose($list, $open);
        if (null === $close) {
            return;
        }

        $depth = 0;
        for ($current = $open; $current < $close; ++$current) {
            $token = $this->tokens[$list[$current]];

            if ($this->isOperator($token, '<')) {
                ++$depth;
                continue;
            }

            if ($this->isOperator($token, '>', '>>')) {
                $depth -= '>' === $token->text ? 1 : 2;
                continue;
            }

            if (1 !== $depth || CTokenType::Identifier !== $token->type) {
                continue;
            }

            $previous = $this->at($list, $current - 1);
            $next = $this->at($list, $current + 1);
            if (null !== $previous && $this->isOperator($previous, '...')) {
                $previous = $this->at($list, $current - 2);
            }

            if ($this->isOperator($next, '::')) {
                continue;
            }

            $isConstrained = null !== $previous
                && (CTokenType::Identifier === $previous->type || $this->isOperator($previous, '>'))
                && (isset($this->conceptNames[$previous->text]) || (!isset($this->typeNames[$previous->text]) && !in_array($previous->text, self::SUPPORT_TYPES, true)))
                && ($this->isPunctuation($next, ',') || $this->isOperator($next, '>', '>>', '=', '...'));

            if ($isConstrained) {
                $this->typeNames[$token->text] = true;
                $this->definitions[$list[$current]] = Scope::TypeDefinition;
            } elseif ($this->isTypeEnd($previous)) {
                // Non-type parameter: `std::size_t Capacity`
                $this->valueNames[$token->text] = true;
            }
        }
    }

    /**
     * Skip attributes and parenthesized specifiers such as `alignas(16)`.
     *
     * @param list<int> $list
     */
    private function skipSpecifiers(array $list, int $position): int
    {
        $count = count($list);

        while ($position < $count) {
            $token = $this->tokens[$list[$position]];

            if (CTokenType::AttributeOpen === $token->type) {
                while ($position < $count && CTokenType::AttributeClose !== $this->tokens[$list[$position]]->type) {
                    ++$position;
                }
                ++$position;
                continue;
            }

            if ($this->isKeyword($token, ...self::SPECIFIER_KEYWORDS) && $this->isPunctuation($this->at($list, $position + 1), '(')) {
                $position = $this->skipParentheses($list, $position + 1);
                continue;
            }

            break;
        }

        return $position;
    }

    /**
     * Return the position after the parenthesis closing the one at $open.
     *
     * @param list<int> $list
     */
    private function skipParentheses(array $list, int $open): int
    {
        $depth = 0;

        for ($current = $open, $count = count($list); $current < $count; ++$current) {
            $token = $this->tokens[$list[$current]];
            if ($this->isPunctuation($token, '(')) {
                ++$depth;
            } elseif ($this->isPunctuation($token, ')') && 0 === --$depth) {
                return $current + 1;
            }
        }

        return $current;
    }

    /**
     * Find the `>` closing a template argument list, or null when the `<`
     * at $open is a comparison.
     *
     * @param list<int> $list
     */
    private function findTemplateClose(array $list, int $open): ?int
    {
        $depth = 0;
        $parens = 0;

        for ($current = $open, $count = min(count($list), $open + 128); $current < $count; ++$current) {
            $token = $this->tokens[$list[$current]];

            if (CTokenType::Punctuation === $token->type) {
                if ('(' === $token->text || '[' === $token->text) {
                    ++$parens;
                } elseif (')' === $token->text || ']' === $token->text) {
                    if (0 === $parens) {
                        return null;
                    }
                    --$parens;
                } elseif (';' === $token->text || '{' === $token->text || '}' === $token->text) {
                    return null;
                }
                continue;
            }

            if (CTokenType::Operator !== $token->type || $parens > 0) {
                continue;
            }

            switch ($token->text) {
                case '<':
                    ++$depth;
                    break;
                case '>':
                case '>>':
                    $depth -= '>' === $token->text ? 1 : 2;
                    if ($depth <= 0) {
                        return $current;
                    }
                    break;
                case '&&':
                case '||':
                case '?':
                case '<<':
                case '<=':
                case '>=':
                case '>>=':
                case '<<=':
                    return null;
            }
        }

        return null;
    }

    // =========================================================================
    // Main pass: scope assignment
    // =========================================================================

    private function determineScope(int $index, CToken $token): Scope
    {
        if (isset($this->definitions[$index])) {
            return $this->definitions[$index];
        }

        return match ($token->type) {
            CTokenType::Whitespace => Scope::Whitespace,
            CTokenType::Comment => Scope::Comment,
            CTokenType::DocComment => Scope::CommentDocblock,
            CTokenType::Directive => Scope::Keyword,
            CTokenType::HeaderName, CTokenType::DirectiveMessage, CTokenType::String => Scope::String,
            CTokenType::Number => Scope::Number,
            CTokenType::BooleanLiteral => Scope::Boolean,
            CTokenType::NullLiteral => Scope::Null,
            CTokenType::Operator => Scope::Operator,
            CTokenType::LineContinuation, CTokenType::Punctuation, CTokenType::AttributeOpen,
            CTokenType::AttributeClose, CTokenType::Unknown => Scope::Punctuation,
            CTokenType::MacroName => $this->classifyMacroName($index),
            CTokenType::Keyword => $this->dialect->keywordScope($token->text) ?? Scope::Keyword,
            CTokenType::Identifier => null !== $this->directive
                ? $this->classifyDirectiveIdentifier($index, $token->text)
                : $this->classifyIdentifier($index, $token->text),
        };
    }

    /**
     * A macro is function-like when `(` follows its name without whitespace.
     */
    private function classifyMacroName(int $index): Scope
    {
        $next = $this->tokens[$index + 1] ?? null;

        if ('define' === $this->directive && $this->isPunctuation($next, '(')) {
            return Scope::FunctionDefinition;
        }

        return in_array($this->tokens[$index]->text, self::BUILTIN_CONSTANTS, true) ? Scope::BuiltInConstant : Scope::Constant;
    }

    private function classifyDirectiveIdentifier(int $index, string $text): Scope
    {
        if (2 === $this->macroParameterState || isset($this->macroParameters[$text])) {
            return Scope::VariableParameter;
        }

        if ('defined' === $text) {
            return Scope::KeywordOperator;
        }

        if ($this->isSpecifierName($index)) {
            return Scope::AttributeName;
        }

        if (in_array($text, self::PREPROCESSOR_FUNCTIONS, true)) {
            return Scope::FunctionBuiltin;
        }

        if (in_array($text, self::BUILTIN_CONSTANTS, true)) {
            return Scope::BuiltInConstant;
        }

        if ('pragma' === $this->directive) {
            return Scope::Keyword;
        }

        $isCall = $this->isPunctuation($this->sibling($index, 1), '(');

        if ('if' === $this->directive || 'elif' === $this->directive) {
            return $isCall ? Scope::FunctionCall : Scope::Constant;
        }

        if ($isCall) {
            return in_array($text, self::LIBRARY_FUNCTIONS, true) ? Scope::FunctionBuiltin : Scope::FunctionCall;
        }

        if ($this->isOperator($this->sibling($index, -1), '.', '->')) {
            return Scope::VariableProperty;
        }

        return $this->classifyReference($text, false);
    }

    private function classifyIdentifier(int $index, string $text): Scope
    {
        if ($this->attributeDepth >= 0) {
            return 0 === $this->attributeDepth ? Scope::AttributeName : $this->classifyReference($text, false);
        }

        if ($this->isSpecifierName($index)) {
            return Scope::AttributeName;
        }

        if (in_array($text, self::BUILTIN_CONSTANTS, true)) {
            return Scope::BuiltInConstant;
        }

        if ($this->dialect->isCpp() && null !== ($contextual = $this->classifyContextualKeyword($index, $text))) {
            return $contextual;
        }

        if ($this->inNamespaceName) {
            return Scope::NamespaceName;
        }

        $previous = $this->sibling($index, -1);
        $next = $this->sibling($index, 1);

        // Qualifier: `name::`
        if ($this->isOperator($next, '::')) {
            if (isset($this->typeNames[$text]) || 1 === preg_match('/^[A-Z](?![A-Z0-9_]*$)/', $text)) {
                return Scope::TypeReference;
            }

            return Scope::NamespaceName;
        }

        $qualifier = $this->isOperator($previous, '::') ? $this->sibling($index, -2) : null;
        $isStdMember = null !== $qualifier && 'std' === $qualifier->text;

        if (null !== $previous && $this->isOperator($previous, '.', '->', '.*', '->*')) {
            return $this->classifyMember($index, $previous, $next);
        }

        if ($this->isKeyword($previous, ...self::RECORD_KEYWORDS) || $this->inBaseClause || $this->isKeyword($previous, 'new', 'typename')) {
            return Scope::TypeReference;
        }

        // Constructor member initializer: `: name_(value), Base{value}`
        if ($this->inMemberInitializers && $this->isPunctuation($next, '(', '{') && ($this->isOperator($previous, ':') || $this->isPunctuation($previous, ','))) {
            return isset($this->typeNames[$text]) ? Scope::TypeReference : Scope::VariableProperty;
        }

        $templateClose = $this->dialect->isCpp() && $this->isOperator($next, '<') ? $this->templateCloseAfter($index) : null;
        $isCall = $this->isPunctuation(null !== $templateClose ? $this->sibling($templateClose, 1) : $next, '(');

        if ($isCall) {
            return $this->classifyCallee($index, $text, null !== $qualifier, $isStdMember);
        }

        if ($isStdMember && in_array($text, self::STD_TYPES, true)) {
            return Scope::SupportType;
        }

        if (null !== $templateClose) {
            return Scope::TypeReference;
        }

        if (isset($this->enumCases[$text])) {
            return Scope::EnumCase;
        }

        if (isset($this->typeNames[$text])) {
            return Scope::TypeReference;
        }

        if (in_array($text, self::SUPPORT_TYPES, true) || $this->dialect->isDialectSupportType($text)) {
            return Scope::SupportType;
        }

        if ($this->isParameterName($index)) {
            return Scope::VariableParameter;
        }

        if ($this->dialect->isCpp() && !isset($this->valueNames[$text]) && 1 !== preg_match('/^[A-Z][A-Z0-9_]+$/', $text) && $this->isTemplateArgument($index)) {
            return Scope::TypeReference;
        }

        if ($this->isTypePosition($index)) {
            return Scope::TypeReference;
        }

        if ($this->isFieldName($index)) {
            return Scope::VariableProperty;
        }

        return $this->classifyReference($text, true);
    }

    /**
     * Classify a name used as a value or a type, without positional context.
     */
    private function classifyReference(string $text, bool $typeNamesKnown): Scope
    {
        if (isset($this->enumCases[$text])) {
            return Scope::EnumCase;
        }

        if (!$typeNamesKnown && isset($this->typeNames[$text])) {
            return Scope::TypeReference;
        }

        if (in_array($text, self::SUPPORT_CONSTANTS, true)) {
            return Scope::SupportConstant;
        }

        if (1 === preg_match('/^[A-Z][A-Z0-9_]+$/', $text)) {
            return Scope::Constant;
        }

        return Scope::Variable;
    }

    /**
     * C++ contextual keywords: `final`, `override`, `import` and `module`.
     */
    private function classifyContextualKeyword(int $index, string $text): ?Scope
    {
        $previous = $this->sibling($index, -1);

        if ('final' === $text || 'override' === $text) {
            $afterDeclarator = $this->isPunctuation($previous, ')')
                || $this->isKeyword($previous, 'const', 'volatile', 'noexcept')
                || $this->isOperator($previous, '&', '&&')
                || $this->isWord($previous, 'final', 'override')
                || (null !== $previous && Scope::TypeDefinition === $this->scopeOfPrevious($index));

            return $afterDeclarator ? Scope::StorageModifier : null;
        }

        if ('import' === $text || 'module' === $text) {
            $next = $this->sibling($index, 1);
            $atStatementStart = [] === $this->blocks
                && 0 === $this->parenDepth
                && (null === $previous || $this->isPunctuation($previous, ';', '}') || $this->isKeyword($previous, 'export'));
            $introducesName = null !== $next
                && (CTokenType::Identifier === $next->type
                    || CTokenType::HeaderName === $next->type
                    || CTokenType::String === $next->type
                    || $this->isPunctuation($next, ';')
                    || $this->isOperator($next, ':'));

            return $atStatementStart && $introducesName ? Scope::KeywordDeclaration : null;
        }

        if (null !== $previous && $this->isWord($previous, 'import', 'module') && Scope::KeywordDeclaration === $this->scopeOfPrevious($index)) {
            return Scope::NamespaceName;
        }

        return null;
    }

    private function classifyMember(int $index, CToken $previous, ?CToken $next): Scope
    {
        // Trailing return type: `auto f() -> Type`
        if ('->' === $previous->text
            && $this->isPunctuation($this->sibling($index, -2), ')')
            && ($this->inDeclarationScope() || $this->isPunctuation($next, '{'))) {
            return Scope::TypeReference;
        }

        // Dotted module name: `export module geometry.shapes;`
        if ('.' === $previous->text && Scope::NamespaceName === ($this->scopes[$this->siblingIndex($index, -2) ?? -1] ?? null)) {
            return Scope::NamespaceName;
        }

        $templateClose = $this->dialect->isCpp() && $this->isOperator($next, '<') ? $this->templateCloseAfter($index) : null;
        $after = null !== $templateClose ? $this->sibling($templateClose, 1) : $next;

        return $this->isPunctuation($after, '(') ? Scope::FunctionCall : Scope::VariableProperty;
    }

    private function classifyCallee(int $index, string $text, bool $isQualified, bool $isStdMember): Scope
    {
        if ($this->isFunctionDefinition($index, $text)) {
            return Scope::FunctionDefinition;
        }

        if ((!$isQualified || $isStdMember) && in_array($text, self::LIBRARY_FUNCTIONS, true)) {
            return Scope::FunctionBuiltin;
        }

        if ($isStdMember && in_array($text, self::STD_TYPES, true)) {
            return Scope::SupportType;
        }

        if (isset($this->typeNames[$text])) {
            return Scope::TypeReference;
        }

        return Scope::FunctionCall;
    }

    /**
     * A name followed by `(` defines a function when it appears in a
     * declaration scope after a return type, as a constructor or destructor,
     * or as a qualified out-of-line member.
     */
    private function isFunctionDefinition(int $index, string $text): bool
    {
        if (!$this->inDeclarationScope()) {
            return false;
        }

        // Walk back over `~` and `Qualifier::` to the start of the declarator name.
        $start = $index;
        $isQualified = false;
        while (true) {
            $previousIndex = $this->siblingIndex($start, -1);
            if (null !== $previousIndex && $this->isOperator($this->tokens[$previousIndex], '~')) {
                $start = $previousIndex;
                continue;
            }

            if (null !== $previousIndex && $this->isOperator($this->tokens[$previousIndex], '::')) {
                $qualifierIndex = $this->qualifierStart($previousIndex);
                if (null !== $qualifierIndex) {
                    $start = $qualifierIndex;
                    $isQualified = true;
                    continue;
                }
            }

            break;
        }

        $before = $this->sibling($start, -1);

        if ($this->isTypeEnd($before)) {
            return true;
        }

        $atDeclarationStart = null === $before
            || $this->isPunctuation($before, ';', '{', '}')
            || CTokenType::AttributeClose === $before->type
            || ($this->isOperator($before, ':') && $this->isKeyword($this->sibling($start, -2), 'public', 'protected', 'private'));

        if (!$atDeclarationStart) {
            return false;
        }

        $record = [] !== $this->blocks ? $this->blocks[count($this->blocks) - 1][2] : null;

        return $isQualified || $start !== $index || $text === $record;
    }

    /**
     * Return the index of the name qualifying `::`, skipping a template
     * argument list: `Name::` or `Name<T, N>::`.
     */
    private function qualifierStart(int $scopeIndex): ?int
    {
        $index = $this->siblingIndex($scopeIndex, -1);
        if (null === $index) {
            return null;
        }

        if ($this->isOperator($this->tokens[$index], '>')) {
            $depth = 0;
            for ($offset = 0; $offset > -64; --$offset) {
                $token = $this->sibling($index, $offset);
                if (null === $token || $this->isPunctuation($token, ';', '{', '}')) {
                    return null;
                }

                if ($this->isOperator($token, '>')) {
                    ++$depth;
                } elseif ($this->isOperator($token, '<') && 0 === --$depth) {
                    $index = $this->siblingIndex($index, $offset - 1);
                    break;
                }
            }
        }

        return null !== $index && CTokenType::Identifier === $this->tokens[$index]->type ? $index : null;
    }

    private function isParameterName(int $index): bool
    {
        if ($this->parameterDepth < 0) {
            return false;
        }

        $previous = $this->sibling($index, -1);
        $next = $this->sibling($index, 1);

        if ($this->parenDepth === $this->parameterDepth) {
            return $this->isTypeEnd($previous)
                && ($this->isPunctuation($next, ',', ')', '[') || $this->isOperator($next, '='));
        }

        // Function pointer parameter: `void (*callback)(int)`
        return $this->parenDepth === $this->parameterDepth + 1
            && $this->isOperator($previous, '*', '&')
            && $this->isPunctuation($this->sibling($index, -2), '(')
            && $this->isPunctuation($next, ')', '[');
    }

    /**
     * Whether the name is the type of a declaration: `Point p`,
     * `Node *next`, `(Point *) ptr` or an unnamed parameter.
     */
    private function isTypePosition(int $index): bool
    {
        $next = $this->sibling($index, 1);
        if (null === $next) {
            return false;
        }

        if (CTokenType::Identifier === $next->type && !$this->isWord($next, 'final', 'override')) {
            return true;
        }

        $previous = $this->sibling($index, -1);
        $inParameters = $this->parameterDepth === $this->parenDepth && $this->isPunctuation($previous, '(', ',');

        if ($inParameters && $this->isPunctuation($next, ',', ')')) {
            return true;
        }

        $offset = 1;
        while ($this->isOperator($this->sibling($index, $offset), '*', '&', '&&') || $this->isKeyword($this->sibling($index, $offset), 'const', 'volatile', 'restrict')) {
            ++$offset;
        }

        if (1 === $offset && !$this->isKeyword($next, 'const', 'volatile')) {
            return false;
        }

        $after = $this->sibling($index, $offset);

        if ($this->isPunctuation($after, ')')) {
            return $this->isPunctuation($previous, '(', ',');
        }

        if (null === $after || CTokenType::Identifier !== $after->type) {
            return false;
        }

        return $inParameters
            || null === $previous
            || $this->isPunctuation($previous, ';', '{', '}')
            || CTokenType::AttributeClose === $previous->type
            || (CTokenType::Keyword === $previous->type && in_array($this->dialect->keywordScope($previous->text), [Scope::StorageModifier, Scope::KeywordDeclaration], true))
            || ($this->isOperator($previous, ':') && $this->isKeyword($this->sibling($index, -2), 'public', 'protected', 'private'))
            || ($this->isPunctuation($previous, '(') && $this->isKeyword($this->sibling($index, -2), 'for', 'if', 'while', 'switch', 'catch'));
    }

    /**
     * Whether the name is a member declared in a record body.
     */
    private function isFieldName(int $index): bool
    {
        if ([] === $this->blocks || CBlockKind::Record !== $this->blocks[count($this->blocks) - 1][0] || !$this->inDeclarationScope()) {
            return false;
        }

        $next = $this->sibling($index, 1);

        $previous = $this->sibling($index, -1);

        return ($this->isTypeEnd($previous) || $this->isPunctuation($previous, ','))
            && ($this->isPunctuation($next, ';', ',', '[', '{') || $this->isOperator($next, '=', ':'));
    }

    /**
     * Whether the name is a single type argument: `make_unique<Circle>`,
     * `map<Key, const Value*>`.
     */
    private function isTemplateArgument(int $index): bool
    {
        $previous = $this->sibling($index, -1);
        $next = $this->sibling($index, 1);

        if (!$this->isOperator($previous, '<') && !$this->isPunctuation($previous, ',') && !$this->isKeyword($previous, 'const', 'volatile', 'typename', 'struct', 'class')) {
            return false;
        }

        if (!$this->isPunctuation($next, ',') && !$this->isOperator($next, '>', '>>', '*', '&', '&&', '...')) {
            return false;
        }

        [$group, $position] = $this->positions[$index];
        $list = $this->groups[$group];
        $depth = 0;

        for ($open = $position - 1, $limit = max(0, $position - 64); $open >= $limit; --$open) {
            $token = $this->tokens[$list[$open]];

            if ($this->isPunctuation($token, ';', '{', '}', '(', ')')) {
                return false;
            }

            if ($this->isOperator($token, '>', '>>')) {
                $depth += '>' === $token->text ? 1 : 2;
            } elseif ($this->isOperator($token, '<') && 0 === $depth--) {
                $owner = $this->at($list, $open - 1);
                $close = $this->findTemplateClose($list, $open);

                return null !== $close && $close > $position && null !== $owner && in_array($owner->type, [CTokenType::Identifier, CTokenType::Keyword], true);
            }
        }

        return false;
    }

    /**
     * Whether the name is an attribute in `__attribute__((name))` or
     * `__declspec(name)`.
     */
    private function isSpecifierName(int $index): bool
    {
        if (!$this->isPunctuation($this->sibling($index, -1), '(', ',')) {
            return false;
        }

        $depth = 0;
        $unmatched = 0;

        for ($offset = -1; $offset > -64; --$offset) {
            $token = $this->sibling($index, $offset);
            if (null === $token || $this->isPunctuation($token, ';', '{', '}')) {
                return false;
            }

            if ($this->isPunctuation($token, ')')) {
                ++$depth;
            } elseif ($this->isPunctuation($token, '(') && $depth > 0) {
                --$depth;
            } elseif ($this->isPunctuation($token, '(')) {
                $owner = $this->sibling($index, $offset - 1);

                if (1 === ++$unmatched && !$this->isPunctuation($owner, '(')) {
                    return $this->isKeyword($owner, '__declspec');
                }

                if (2 === $unmatched) {
                    return $this->isKeyword($owner, '__attribute__');
                }
            }
        }

        return false;
    }

    /**
     * Whether the token before `(` closes the name of a function pointer
     * typedef: `typedef void (*name)(...)`.
     */
    private function isFunctionPointerTypedef(?int $index): bool
    {
        if (null === $index || !$this->isPunctuation($this->tokens[$index], ')')) {
            return false;
        }

        $nameIndex = $this->siblingIndex($index, -1);

        return null !== $nameIndex
            && Scope::TypeDefinition === ($this->scopes[$nameIndex] ?? null)
            && $this->isOperator($this->sibling($nameIndex, -1), '*', '&', '^');
    }

    /**
     * Whether a token can end a type: a name, a type keyword, a modifier,
     * a pointer or reference declarator, or a template argument list.
     */
    private function isTypeEnd(?CToken $token): bool
    {
        if (null === $token) {
            return false;
        }

        return match ($token->type) {
            CTokenType::Identifier, CTokenType::AttributeClose => true,
            CTokenType::Keyword => in_array($this->dialect->keywordScope($token->text), [Scope::BuiltInType, Scope::StorageModifier], true),
            CTokenType::Operator => in_array($token->text, ['*', '&', '&&', '>', '>>', '...'], true),
            default => false,
        };
    }

    private function inDeclarationScope(): bool
    {
        if ([] === $this->blocks) {
            return 0 === $this->parenDepth;
        }

        [$kind, $parenDepth] = $this->blocks[count($this->blocks) - 1];

        return $kind->containsDeclarations() && $parenDepth === $this->parenDepth;
    }

    private function templateCloseAfter(int $index): ?int
    {
        [$group, $position] = $this->positions[$index];
        $list = $this->groups[$group];
        $close = $this->findTemplateClose($list, $position + 1);

        return null === $close ? null : $list[$close];
    }

    // =========================================================================
    // State tracking
    // =========================================================================

    private function updateState(int $index, CToken $token, Scope $scope): void
    {
        switch ($token->type) {
            case CTokenType::Directive:
                $this->directive = trim(ltrim($token->text, '#'));
                $this->macroParameterState = 0;
                $this->macroParameters = [];

                return;
            case CTokenType::Whitespace:
                if (null !== $this->directive && str_contains($token->text, "\n")) {
                    $this->directive = null;
                    $this->macroParameterState = 0;
                }

                return;
            case CTokenType::Comment:
            case CTokenType::DocComment:
            case CTokenType::LineContinuation:
                return;
            default:
                break;
        }

        if (null !== $this->directive) {
            $this->updateDirectiveState($token, $scope);

            return;
        }

        if ($this->inNamespaceName && CTokenType::Identifier !== $token->type && !$this->isOperator($token, '::') && !$this->isKeyword($token, 'inline')) {
            $this->inNamespaceName = false;
        }

        match ($token->type) {
            CTokenType::Keyword => $this->updateKeywordState($index, $token),
            CTokenType::Identifier => $this->updateIdentifierState($index, $token, $scope),
            CTokenType::Punctuation => $this->updatePunctuationState($index, $token),
            CTokenType::Operator => $this->updateOperatorState($token),
            CTokenType::String => $this->updateStringState($index),
            CTokenType::AttributeOpen => $this->attributeDepth = 0,
            CTokenType::AttributeClose => $this->attributeDepth = -1,
            default => null,
        };
    }

    private function updateDirectiveState(CToken $token, Scope $scope): void
    {
        if (CTokenType::MacroName === $token->type) {
            $this->macroParameterState = Scope::FunctionDefinition === $scope ? 1 : 0;

            return;
        }

        if (1 === $this->macroParameterState && $this->isPunctuation($token, '(')) {
            $this->macroParameterState = 2;
        } elseif (2 === $this->macroParameterState && $this->isPunctuation($token, ')')) {
            $this->macroParameterState = 0;
        } elseif (2 === $this->macroParameterState && CTokenType::Identifier === $token->type) {
            $this->macroParameters[$token->text] = true;
        }
    }

    private function updateKeywordState(int $index, CToken $token): void
    {
        if ($this->attributeDepth >= 0) {
            return;
        }

        switch ($token->text) {
            case 'namespace':
                $this->inNamespaceName = true;
                $this->setPendingBlock(CBlockKind::NamespaceBlock);
                break;
            case 'struct':
            case 'union':
            case 'class':
                if (!$this->isKeyword($this->sibling($index, -1), 'enum')) {
                    $this->setPendingBlock(CBlockKind::Record);
                }
                break;
            case 'enum':
                $this->setPendingBlock(CBlockKind::Block);
                break;
        }
    }

    private function updateIdentifierState(int $index, CToken $token, Scope $scope): void
    {
        if (CBlockKind::Record === $this->pendingBlock && null === $this->pendingName && in_array($scope, [Scope::TypeDefinition, Scope::TypeReference], true)) {
            $this->pendingName = $token->text;
        }

        // Base classes are types for the rest of the source.
        if ($this->inBaseClause && Scope::TypeReference === $scope) {
            $this->typeNames[$token->text] = true;
        }

        if (Scope::FunctionDefinition === $scope && $this->isPunctuation($this->sibling($index, 1), '(')) {
            $this->expectParameters = true;
        }
    }

    private function updatePunctuationState(int $index, CToken $token): void
    {
        if ($this->attributeDepth >= 0) {
            if ('(' === $token->text || '[' === $token->text) {
                ++$this->attributeDepth;
            } elseif (')' === $token->text || ']' === $token->text) {
                --$this->attributeDepth;
            }

            return;
        }

        switch ($token->text) {
            case '{':
                $previous = $this->sibling($index, -1);
                if ($this->inMemberInitializers && CTokenType::Identifier !== $previous?->type && !$this->isOperator($previous, '>')) {
                    $this->inMemberInitializers = false;
                }
                $this->blocks[] = [$this->pendingBlock ?? CBlockKind::Block, $this->parenDepth, $this->pendingName];
                $this->clearPendingBlock();
                break;
            case '}':
                array_pop($this->blocks);
                break;
            case ';':
                $this->clearPendingBlock();
                $this->inMemberInitializers = false;
                break;
            case '(':
                $previousIndex = $this->siblingIndex($index, -1);
                if (null !== $previousIndex && CTokenType::Identifier === $this->tokens[$previousIndex]->type && !$this->isSpecifierName($previousIndex)) {
                    $this->clearPendingBlock();
                }
                ++$this->parenDepth;
                if ($this->expectParameters || $this->isFunctionPointerTypedef($previousIndex)) {
                    $this->parameterDepth = $this->parenDepth;
                    $this->expectParameters = false;
                }
                break;
            case ')':
                if ($this->parameterDepth === $this->parenDepth) {
                    $this->parameterDepth = -1;
                    $this->inMemberInitializers = $this->dialect->isCpp() && $this->isOperator($this->sibling($index, 1), ':');
                }
                $this->parenDepth = max(0, $this->parenDepth - 1);
                if ($this->parenDepth < $this->pendingParenDepth) {
                    $this->clearPendingBlock();
                }
                break;
        }
    }

    private function updateOperatorState(CToken $token): void
    {
        if ('=' === $token->text) {
            // Namespace alias: `namespace fs = std::filesystem;`
            $this->inNamespaceName = CBlockKind::NamespaceBlock === $this->pendingBlock;
            $this->clearPendingBlock();
        } elseif (':' === $token->text && CBlockKind::Record === $this->pendingBlock && null !== $this->pendingName) {
            $this->inBaseClause = true;
        }
    }

    /**
     * `extern "C" {` opens a declaration scope.
     */
    private function updateStringState(int $index): void
    {
        if ($this->isKeyword($this->sibling($index, -1), 'extern')) {
            $this->setPendingBlock(CBlockKind::NamespaceBlock);
        }
    }

    private function setPendingBlock(CBlockKind $kind): void
    {
        $this->pendingBlock = $kind;
        $this->pendingName = null;
        $this->pendingParenDepth = $this->parenDepth;
        $this->inBaseClause = false;
    }

    private function clearPendingBlock(): void
    {
        $this->pendingBlock = null;
        $this->pendingName = null;
        $this->inBaseClause = false;
    }

    // =========================================================================
    // Token helpers
    // =========================================================================

    /**
     * @param list<int> $list
     */
    private function at(array $list, int $position): ?CToken
    {
        return isset($list[$position]) ? $this->tokens[$list[$position]] : null;
    }

    /**
     * Return the index of the significant token $offset positions away in
     * the same group (code or directive).
     */
    private function siblingIndex(int $index, int $offset): ?int
    {
        [$group, $position] = $this->positions[$index];

        return $this->groups[$group][$position + $offset] ?? null;
    }

    private function sibling(int $index, int $offset): ?CToken
    {
        $siblingIndex = $this->siblingIndex($index, $offset);

        return null === $siblingIndex ? null : $this->tokens[$siblingIndex];
    }

    private function scopeOfPrevious(int $index): ?Scope
    {
        $previous = $this->siblingIndex($index, -1);

        return null === $previous ? null : ($this->scopes[$previous] ?? null);
    }

    private function isPunctuation(?CToken $token, string ...$texts): bool
    {
        return null !== $token && CTokenType::Punctuation === $token->type && in_array($token->text, $texts, true);
    }

    private function isOperator(?CToken $token, string ...$texts): bool
    {
        return null !== $token && CTokenType::Operator === $token->type && in_array($token->text, $texts, true);
    }

    private function isKeyword(?CToken $token, string ...$texts): bool
    {
        return null !== $token && CTokenType::Keyword === $token->type && in_array($token->text, $texts, true);
    }

    private function isWord(?CToken $token, string ...$texts): bool
    {
        return null !== $token && CTokenType::Identifier === $token->type && in_array($token->text, $texts, true);
    }
}
