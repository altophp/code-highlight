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

namespace Alto\Code\Highlight\Tests\Unit\Language;

use Alto\Code\Highlight\Language\C\CBlockKind;
use Alto\Code\Highlight\Language\C\CDialect;
use Alto\Code\Highlight\Language\C\CLexer;
use Alto\Code\Highlight\Language\C\CSemanticParser;
use Alto\Code\Highlight\Language\C\CToken;
use Alto\Code\Highlight\Language\C\CTokenType;
use Alto\Code\Highlight\Language\CppLanguage;
use Alto\Code\Highlight\Language\LanguageInterface;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(CppLanguage::class)]
#[CoversClass(CBlockKind::class)]
#[CoversClass(CDialect::class)]
#[CoversClass(CLexer::class)]
#[CoversClass(CSemanticParser::class)]
#[CoversClass(CToken::class)]
#[CoversClass(CTokenType::class)]
final class CppLanguageTest extends SemanticLanguageTestCase
{
    protected function createLanguage(): LanguageInterface
    {
        return new CppLanguage();
    }

    public function testIdentifier(): void
    {
        self::assertSame('cpp', (new CppLanguage())->getIdentifier());
    }

    #[DataProvider('roundTripProvider')]
    public function testPreservesSourceExactly(string $code): void
    {
        self::assertSame($code, $this->parseCode($code)->toString());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function roundTripProvider(): iterable
    {
        yield 'unterminated raw string' => ['auto s = R"x(never closed'];
        yield 'raw string with a closing parenthesis' => ['auto s = R"(a ) b)";'];
        yield 'attribute without a closing bracket' => ['[[nodiscard'];
        yield 'unbalanced braces' => ['}} int x; {{'];
        yield 'unterminated template argument list' => ['std::vector<int'];
        yield 'unterminated template parameter list' => ['template < ;'];
        yield 'unterminated alignas' => ['struct alignas(16'];
    }

    public function testNamespacesAndQualifiedNames(): void
    {
        $this->assertSemanticTokens('namespace app::detail { using namespace std; namespace fs = std::filesystem; }', [
            ['namespace', Scope::KeywordDeclaration],
            ['app', Scope::NamespaceName],
            ['::', Scope::Operator],
            ['detail', Scope::NamespaceName],
            ['{', Scope::Punctuation],
            ['using', Scope::KeywordDeclaration],
            ['namespace', Scope::KeywordDeclaration],
            ['std', Scope::NamespaceName],
            [';', Scope::Punctuation],
            ['namespace', Scope::KeywordDeclaration],
            ['fs', Scope::NamespaceName],
            ['=', Scope::Operator],
            ['std', Scope::NamespaceName],
            ['::', Scope::Operator],
            ['filesystem', Scope::NamespaceName],
            [';', Scope::Punctuation],
            ['}', Scope::Punctuation],
        ]);
    }

    public function testStandardLibraryNames(): void
    {
        $this->assertSemanticTokens('std::vector<std::string> names; std::size_t n = std::strlen(s) + std::max(a, b); ::reset();', [
            ['std', Scope::NamespaceName],
            ['::', Scope::Operator],
            ['vector', Scope::SupportType],
            ['<', Scope::Operator],
            ['std', Scope::NamespaceName],
            ['::', Scope::Operator],
            ['string', Scope::SupportType],
            ['>', Scope::Operator],
            ['names', Scope::Variable],
            [';', Scope::Punctuation],
            ['std', Scope::NamespaceName],
            ['::', Scope::Operator],
            ['size_t', Scope::SupportType],
            ['n', Scope::Variable],
            ['=', Scope::Operator],
            ['std', Scope::NamespaceName],
            ['::', Scope::Operator],
            ['strlen', Scope::FunctionBuiltin],
            ['(', Scope::Punctuation],
            ['s', Scope::Variable],
            [')', Scope::Punctuation],
            ['+', Scope::Operator],
            ['std', Scope::NamespaceName],
            ['::', Scope::Operator],
            ['max', Scope::FunctionCall],
            ['(', Scope::Punctuation],
            ['a', Scope::Variable],
            [',', Scope::Punctuation],
            ['b', Scope::Variable],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['::', Scope::Operator],
            ['reset', Scope::FunctionCall],
            ['(', Scope::Punctuation],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
        ]);
    }

    public function testClassMembersConstructorsAndDestructors(): void
    {
        $this->assertSemanticTokens('class Widget : public Base { public: explicit Widget(int size) : size_(size), Base{1} {} ~Widget(); int size_; };', [
            ['class', Scope::KeywordDeclaration],
            ['Widget', Scope::TypeDefinition],
            [':', Scope::Operator],
            ['public', Scope::StorageModifier],
            ['Base', Scope::TypeReference],
            ['{', Scope::Punctuation],
            ['public', Scope::StorageModifier],
            [':', Scope::Operator],
            ['explicit', Scope::StorageModifier],
            ['Widget', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            ['size', Scope::VariableParameter],
            [')', Scope::Punctuation],
            [':', Scope::Operator],
            ['size_', Scope::VariableProperty],
            ['(', Scope::Punctuation],
            ['size', Scope::Variable],
            [')', Scope::Punctuation],
            [',', Scope::Punctuation],
            ['Base', Scope::TypeReference],
            ['{', Scope::Punctuation],
            ['1', Scope::Number],
            ['}', Scope::Punctuation],
            ['{', Scope::Punctuation],
            ['}', Scope::Punctuation],
            ['~', Scope::Operator],
            ['Widget', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            ['size_', Scope::VariableProperty],
            [';', Scope::Punctuation],
            ['}', Scope::Punctuation],
            [';', Scope::Punctuation],
        ]);
    }

    public function testConstructorWithoutModifierAndOutOfLineMembers(): void
    {
        $this->assertSemanticTokens('struct Point { Point(); }; Point::Point() {} Point::~Point() {} void Point::move(int dx) const {}', [
            ['struct', Scope::KeywordDeclaration],
            ['Point', Scope::TypeDefinition],
            ['{', Scope::Punctuation],
            ['Point', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['}', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['Point', Scope::TypeReference],
            ['::', Scope::Operator],
            ['Point', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            [')', Scope::Punctuation],
            ['{', Scope::Punctuation],
            ['}', Scope::Punctuation],
            ['Point', Scope::TypeReference],
            ['::', Scope::Operator],
            ['~', Scope::Operator],
            ['Point', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            [')', Scope::Punctuation],
            ['{', Scope::Punctuation],
            ['}', Scope::Punctuation],
            ['void', Scope::BuiltInType],
            ['Point', Scope::TypeReference],
            ['::', Scope::Operator],
            ['move', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            ['dx', Scope::VariableParameter],
            [')', Scope::Punctuation],
            ['const', Scope::StorageModifier],
            ['{', Scope::Punctuation],
            ['}', Scope::Punctuation],
        ]);
    }

    public function testCallsInsideBodiesAreNotDefinitions(): void
    {
        $this->assertSemanticTokens('void f() { Point::create(1); helper(); }', [
            ['void', Scope::BuiltInType],
            ['f', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            [')', Scope::Punctuation],
            ['{', Scope::Punctuation],
            ['Point', Scope::TypeReference],
            ['::', Scope::Operator],
            ['create', Scope::FunctionCall],
            ['(', Scope::Punctuation],
            ['1', Scope::Number],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['helper', Scope::FunctionCall],
            ['(', Scope::Punctuation],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['}', Scope::Punctuation],
        ]);
    }

    public function testOverrideAndFinalAreContextual(): void
    {
        $this->assertSemanticTokens('struct D final : B { void f() const override final; int final = 0; };', [
            ['struct', Scope::KeywordDeclaration],
            ['D', Scope::TypeDefinition],
            ['final', Scope::StorageModifier],
            [':', Scope::Operator],
            ['B', Scope::TypeReference],
            ['{', Scope::Punctuation],
            ['void', Scope::BuiltInType],
            ['f', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            [')', Scope::Punctuation],
            ['const', Scope::StorageModifier],
            ['override', Scope::StorageModifier],
            ['final', Scope::StorageModifier],
            [';', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            ['final', Scope::VariableProperty],
            ['=', Scope::Operator],
            ['0', Scope::Number],
            [';', Scope::Punctuation],
            ['}', Scope::Punctuation],
            [';', Scope::Punctuation],
        ]);
    }

    public function testTemplatesAndTypeParameters(): void
    {
        $this->assertSemanticTokens('template <typename T, class... Ts, int N> T first(T value, Ts... rest);', [
            ['template', Scope::KeywordDeclaration],
            ['<', Scope::Operator],
            ['typename', Scope::KeywordDeclaration],
            ['T', Scope::TypeDefinition],
            [',', Scope::Punctuation],
            ['class', Scope::KeywordDeclaration],
            ['...', Scope::Operator],
            ['Ts', Scope::TypeDefinition],
            [',', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            ['N', Scope::Variable],
            ['>', Scope::Operator],
            ['T', Scope::TypeReference],
            ['first', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            ['T', Scope::TypeReference],
            ['value', Scope::VariableParameter],
            [',', Scope::Punctuation],
            ['Ts', Scope::TypeReference],
            ['...', Scope::Operator],
            ['rest', Scope::VariableParameter],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
        ]);
    }

    public function testTemplateArgumentsAndTemplateCalls(): void
    {
        $this->assertSemanticTokens('auto p = make<Widget>(1); Box<const Item *, Size, LIMIT> box; vector<vector<int>> grid;', [
            ['auto', Scope::BuiltInType],
            ['p', Scope::Variable],
            ['=', Scope::Operator],
            ['make', Scope::FunctionCall],
            ['<', Scope::Operator],
            ['Widget', Scope::TypeReference],
            ['>', Scope::Operator],
            ['(', Scope::Punctuation],
            ['1', Scope::Number],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['Box', Scope::TypeReference],
            ['<', Scope::Operator],
            ['const', Scope::StorageModifier],
            ['Item', Scope::TypeReference],
            ['*', Scope::Operator],
            [',', Scope::Punctuation],
            ['Size', Scope::TypeReference],
            [',', Scope::Punctuation],
            ['LIMIT', Scope::Constant],
            ['>', Scope::Operator],
            ['box', Scope::Variable],
            [';', Scope::Punctuation],
            ['vector', Scope::TypeReference],
            ['<', Scope::Operator],
            ['vector', Scope::TypeReference],
            ['<', Scope::Operator],
            ['int', Scope::BuiltInType],
            ['>>', Scope::Operator],
            ['grid', Scope::Variable],
            [';', Scope::Punctuation],
        ]);
    }

    public function testComparisonsAreNotTemplates(): void
    {
        $this->assertSemanticTokens('{ if (a < b && c > d) {} x = a < b ? c : d > e; y = f(a < b, c); }', [
            ['{', Scope::Punctuation],
            ['if', Scope::KeywordControl],
            ['(', Scope::Punctuation],
            ['a', Scope::Variable],
            ['<', Scope::Operator],
            ['b', Scope::Variable],
            ['&&', Scope::Operator],
            ['c', Scope::Variable],
            ['>', Scope::Operator],
            ['d', Scope::Variable],
            [')', Scope::Punctuation],
            ['{', Scope::Punctuation],
            ['}', Scope::Punctuation],
            ['x', Scope::Variable],
            ['=', Scope::Operator],
            ['a', Scope::Variable],
            ['<', Scope::Operator],
            ['b', Scope::Variable],
            ['?', Scope::Operator],
            ['c', Scope::Variable],
            [':', Scope::Operator],
            ['d', Scope::Variable],
            ['>', Scope::Operator],
            ['e', Scope::Variable],
            [';', Scope::Punctuation],
            ['y', Scope::Variable],
            ['=', Scope::Operator],
            ['f', Scope::FunctionCall],
            ['(', Scope::Punctuation],
            ['a', Scope::Variable],
            ['<', Scope::Operator],
            ['b', Scope::Variable],
            [',', Scope::Punctuation],
            ['c', Scope::Variable],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['}', Scope::Punctuation],
        ]);
    }

    public function testTemplateScanStopsAtShiftAndStatementBoundaries(): void
    {
        $this->assertSemanticTokens('{ x = a < b << 2; y = c < (d) > (e); z = g < h; }', [
            ['{', Scope::Punctuation],
            ['x', Scope::Variable],
            ['=', Scope::Operator],
            ['a', Scope::Variable],
            ['<', Scope::Operator],
            ['b', Scope::Variable],
            ['<<', Scope::Operator],
            ['2', Scope::Number],
            [';', Scope::Punctuation],
            ['y', Scope::Variable],
            ['=', Scope::Operator],
            ['c', Scope::FunctionCall],
            ['<', Scope::Operator],
            ['(', Scope::Punctuation],
            ['d', Scope::Variable],
            [')', Scope::Punctuation],
            ['>', Scope::Operator],
            ['(', Scope::Punctuation],
            ['e', Scope::Variable],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['z', Scope::Variable],
            ['=', Scope::Operator],
            ['g', Scope::Variable],
            ['<', Scope::Operator],
            ['h', Scope::Variable],
            [';', Scope::Punctuation],
            ['}', Scope::Punctuation],
        ]);
    }

    public function testConceptsRequiresAndConstrainedParameters(): void
    {
        $this->assertSemanticTokens('template <typename T> concept Small = sizeof(T) < 4; template <Small U> requires Small<U> void put(U u);', [
            ['template', Scope::KeywordDeclaration],
            ['<', Scope::Operator],
            ['typename', Scope::KeywordDeclaration],
            ['T', Scope::TypeDefinition],
            ['>', Scope::Operator],
            ['concept', Scope::KeywordDeclaration],
            ['Small', Scope::TypeDefinition],
            ['=', Scope::Operator],
            ['sizeof', Scope::KeywordOperator],
            ['(', Scope::Punctuation],
            ['T', Scope::TypeReference],
            [')', Scope::Punctuation],
            ['<', Scope::Operator],
            ['4', Scope::Number],
            [';', Scope::Punctuation],
            ['template', Scope::KeywordDeclaration],
            ['<', Scope::Operator],
            ['Small', Scope::TypeReference],
            ['U', Scope::TypeDefinition],
            ['>', Scope::Operator],
            ['requires', Scope::Keyword],
            ['Small', Scope::TypeReference],
            ['<', Scope::Operator],
            ['U', Scope::TypeReference],
            ['>', Scope::Operator],
            ['void', Scope::BuiltInType],
            ['put', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            ['U', Scope::TypeReference],
            ['u', Scope::VariableParameter],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
        ]);
    }

    public function testQualifiedTemplateMemberDefinition(): void
    {
        $this->assertSemanticTokens('template <typename T, std::size_t N> void Ring<T, N>::push(T v) {}', [
            ['template', Scope::KeywordDeclaration],
            ['<', Scope::Operator],
            ['typename', Scope::KeywordDeclaration],
            ['T', Scope::TypeDefinition],
            [',', Scope::Punctuation],
            ['std', Scope::NamespaceName],
            ['::', Scope::Operator],
            ['size_t', Scope::SupportType],
            ['N', Scope::Variable],
            ['>', Scope::Operator],
            ['void', Scope::BuiltInType],
            ['Ring', Scope::TypeReference],
            ['<', Scope::Operator],
            ['T', Scope::TypeReference],
            [',', Scope::Punctuation],
            ['N', Scope::Variable],
            ['>', Scope::Operator],
            ['::', Scope::Operator],
            ['push', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            ['T', Scope::TypeReference],
            ['v', Scope::VariableParameter],
            [')', Scope::Punctuation],
            ['{', Scope::Punctuation],
            ['}', Scope::Punctuation],
        ]);
    }

    public function testAliasesEnumClassesAndScopedEnumerators(): void
    {
        $this->assertSemanticTokens('using Id = int; enum class Mode : char { On, Off }; Id id = 0; Mode m = Mode::On;', [
            ['using', Scope::KeywordDeclaration],
            ['Id', Scope::TypeDefinition],
            ['=', Scope::Operator],
            ['int', Scope::BuiltInType],
            [';', Scope::Punctuation],
            ['enum', Scope::KeywordDeclaration],
            ['class', Scope::KeywordDeclaration],
            ['Mode', Scope::TypeDefinition],
            [':', Scope::Operator],
            ['char', Scope::BuiltInType],
            ['{', Scope::Punctuation],
            ['On', Scope::EnumCase],
            [',', Scope::Punctuation],
            ['Off', Scope::EnumCase],
            ['}', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['Id', Scope::TypeReference],
            ['id', Scope::Variable],
            ['=', Scope::Operator],
            ['0', Scope::Number],
            [';', Scope::Punctuation],
            ['Mode', Scope::TypeReference],
            ['m', Scope::Variable],
            ['=', Scope::Operator],
            ['Mode', Scope::TypeReference],
            ['::', Scope::Operator],
            ['On', Scope::EnumCase],
            [';', Scope::Punctuation],
        ]);
    }

    public function testNestedTemplateParametersAndArguments(): void
    {
        $this->assertSemanticTokens('template <typename T, typename A = alloc<T>, Concept C> class V; template class V<int>; Map<Box<int>, Item> m;', [
            ['template', Scope::KeywordDeclaration],
            ['<', Scope::Operator],
            ['typename', Scope::KeywordDeclaration],
            ['T', Scope::TypeDefinition],
            [',', Scope::Punctuation],
            ['typename', Scope::KeywordDeclaration],
            ['A', Scope::TypeDefinition],
            ['=', Scope::Operator],
            ['alloc', Scope::TypeReference],
            ['<', Scope::Operator],
            ['T', Scope::TypeReference],
            ['>', Scope::Operator],
            [',', Scope::Punctuation],
            ['Concept', Scope::TypeReference],
            ['C', Scope::TypeDefinition],
            ['>', Scope::Operator],
            ['class', Scope::KeywordDeclaration],
            ['V', Scope::TypeReference],
            [';', Scope::Punctuation],
            ['template', Scope::KeywordDeclaration],
            ['class', Scope::KeywordDeclaration],
            ['V', Scope::TypeReference],
            ['<', Scope::Operator],
            ['int', Scope::BuiltInType],
            ['>', Scope::Operator],
            [';', Scope::Punctuation],
            ['Map', Scope::TypeReference],
            ['<', Scope::Operator],
            ['Box', Scope::TypeReference],
            ['<', Scope::Operator],
            ['int', Scope::BuiltInType],
            ['>', Scope::Operator],
            [',', Scope::Punctuation],
            ['Item', Scope::TypeReference],
            ['>', Scope::Operator],
            ['m', Scope::Variable],
            [';', Scope::Punctuation],
        ]);
    }

    public function testCommaComparisonsAreNotTemplateArguments(): void
    {
        $this->assertSemanticTokens('a, b > c; { d, e > f; } int x = y > ::g();', [
            ['a', Scope::Variable],
            [',', Scope::Punctuation],
            ['b', Scope::Variable],
            ['>', Scope::Operator],
            ['c', Scope::Variable],
            [';', Scope::Punctuation],
            ['{', Scope::Punctuation],
            ['d', Scope::Variable],
            [',', Scope::Punctuation],
            ['e', Scope::Variable],
            ['>', Scope::Operator],
            ['f', Scope::Variable],
            [';', Scope::Punctuation],
            ['}', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            ['x', Scope::Variable],
            ['=', Scope::Operator],
            ['y', Scope::Variable],
            ['>', Scope::Operator],
            ['::', Scope::Operator],
            ['g', Scope::FunctionCall],
            ['(', Scope::Punctuation],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
        ]);
    }

    public function testGlobalQualifierAtStart(): void
    {
        $this->assertSemanticTokens('::init();', [
            ['::', Scope::Operator],
            ['init', Scope::FunctionCall],
            ['(', Scope::Punctuation],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
        ]);
    }

    public function testAttributes(): void
    {
        $this->assertSemanticTokens('[[nodiscard("why"), gnu::hot]] int f(); [[using gnu: cold]] void g(int a [[maybe_unused]]);', [
            ['[[', Scope::Punctuation],
            ['nodiscard', Scope::AttributeName],
            ['(', Scope::Punctuation],
            ['"why"', Scope::String],
            [')', Scope::Punctuation],
            [',', Scope::Punctuation],
            ['gnu', Scope::AttributeName],
            ['::', Scope::Operator],
            ['hot', Scope::AttributeName],
            [']]', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            ['f', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['[[', Scope::Punctuation],
            ['using', Scope::KeywordDeclaration],
            ['gnu', Scope::AttributeName],
            [':', Scope::Operator],
            ['cold', Scope::AttributeName],
            [']]', Scope::Punctuation],
            ['void', Scope::BuiltInType],
            ['g', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            ['a', Scope::Variable],
            ['[[', Scope::Punctuation],
            ['maybe_unused', Scope::AttributeName],
            [']]', Scope::Punctuation],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
        ]);
    }

    public function testAttributeArgumentsUseValueScopes(): void
    {
        $this->assertSemanticTokens('[[assume(count > LIMIT), deprecated(Reason)]] struct [[deprecated]] S {};', [
            ['[[', Scope::Punctuation],
            ['assume', Scope::AttributeName],
            ['(', Scope::Punctuation],
            ['count', Scope::Variable],
            ['>', Scope::Operator],
            ['LIMIT', Scope::Constant],
            [')', Scope::Punctuation],
            [',', Scope::Punctuation],
            ['deprecated', Scope::AttributeName],
            ['(', Scope::Punctuation],
            ['Reason', Scope::Variable],
            [')', Scope::Punctuation],
            [']]', Scope::Punctuation],
            ['struct', Scope::KeywordDeclaration],
            ['[[', Scope::Punctuation],
            ['deprecated', Scope::AttributeName],
            [']]', Scope::Punctuation],
            ['S', Scope::TypeDefinition],
            ['{', Scope::Punctuation],
            ['}', Scope::Punctuation],
            [';', Scope::Punctuation],
        ]);
    }

    public function testSubscriptsAreNotAttributes(): void
    {
        $this->assertSemanticTokens('x = a[b[0]];', [
            ['x', Scope::Variable],
            ['=', Scope::Operator],
            ['a', Scope::Variable],
            ['[', Scope::Punctuation],
            ['b', Scope::Variable],
            ['[', Scope::Punctuation],
            ['0', Scope::Number],
            [']', Scope::Punctuation],
            [']', Scope::Punctuation],
            [';', Scope::Punctuation],
        ]);
    }

    public function testRawStringsAndUserDefinedLiterals(): void
    {
        $this->assertSemanticTokens('auto s = R"sql(a ")" b)sql" + u8R"(x)" + "abc"s + 12_km + 1\'000ull;', [
            ['auto', Scope::BuiltInType],
            ['s', Scope::Variable],
            ['=', Scope::Operator],
            ['R"sql(a ")" b)sql"', Scope::String],
            ['+', Scope::Operator],
            ['u8R"(x)"', Scope::String],
            ['+', Scope::Operator],
            ['"abc"s', Scope::String],
            ['+', Scope::Operator],
            ['12_km', Scope::Number],
            ['+', Scope::Operator],
            ["1'000ull", Scope::Number],
            [';', Scope::Punctuation],
        ]);
    }

    public function testCppKeywordGroups(): void
    {
        $this->assertSemanticTokens('co_await x, new T, delete p, this, nullptr, wchar_t, mutable, typeid, xor', [
            ['co_await', Scope::KeywordControl],
            ['x', Scope::Variable],
            [',', Scope::Punctuation],
            ['new', Scope::KeywordOperator],
            ['T', Scope::TypeReference],
            [',', Scope::Punctuation],
            ['delete', Scope::KeywordOperator],
            ['p', Scope::Variable],
            [',', Scope::Punctuation],
            ['this', Scope::VariableThis],
            [',', Scope::Punctuation],
            ['nullptr', Scope::Null],
            [',', Scope::Punctuation],
            ['wchar_t', Scope::BuiltInType],
            [',', Scope::Punctuation],
            ['mutable', Scope::StorageModifier],
            [',', Scope::Punctuation],
            ['typeid', Scope::KeywordOperator],
            [',', Scope::Punctuation],
            ['xor', Scope::KeywordOperator],
        ]);
    }

    public function testTrailingReturnTypesAndLambdas(): void
    {
        $this->assertSemanticTokens('auto f() -> Result; auto g = [this](int x) -> Value { return x; }; void k() { h()->field; }', [
            ['auto', Scope::BuiltInType],
            ['f', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            [')', Scope::Punctuation],
            ['->', Scope::Operator],
            ['Result', Scope::TypeReference],
            [';', Scope::Punctuation],
            ['auto', Scope::BuiltInType],
            ['g', Scope::Variable],
            ['=', Scope::Operator],
            ['[', Scope::Punctuation],
            ['this', Scope::VariableThis],
            [']', Scope::Punctuation],
            ['(', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            ['x', Scope::Variable],
            [')', Scope::Punctuation],
            ['->', Scope::Operator],
            ['Value', Scope::TypeReference],
            ['{', Scope::Punctuation],
            ['return', Scope::KeywordControl],
            ['x', Scope::Variable],
            [';', Scope::Punctuation],
            ['}', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['void', Scope::BuiltInType],
            ['k', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            [')', Scope::Punctuation],
            ['{', Scope::Punctuation],
            ['h', Scope::FunctionCall],
            ['(', Scope::Punctuation],
            [')', Scope::Punctuation],
            ['->', Scope::Operator],
            ['field', Scope::VariableProperty],
            [';', Scope::Punctuation],
            ['}', Scope::Punctuation],
        ]);
    }

    public function testMemberTemplateCallsAndPointerToMember(): void
    {
        $this->assertSemanticTokens('obj.get<int>(); obj.size; obj.*ptr;', [
            ['obj', Scope::Variable],
            ['.', Scope::Operator],
            ['get', Scope::FunctionCall],
            ['<', Scope::Operator],
            ['int', Scope::BuiltInType],
            ['>', Scope::Operator],
            ['(', Scope::Punctuation],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['obj', Scope::Variable],
            ['.', Scope::Operator],
            ['size', Scope::VariableProperty],
            [';', Scope::Punctuation],
            ['obj', Scope::Variable],
            ['.*', Scope::Operator],
            ['ptr', Scope::VariableProperty],
            [';', Scope::Punctuation],
        ]);
    }

    public function testConstructorCallsOnKnownTypes(): void
    {
        $this->assertSemanticTokens('class Point {}; auto p = Point(1, 2); auto q = std::string("x");', [
            ['class', Scope::KeywordDeclaration],
            ['Point', Scope::TypeDefinition],
            ['{', Scope::Punctuation],
            ['}', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['auto', Scope::BuiltInType],
            ['p', Scope::Variable],
            ['=', Scope::Operator],
            ['Point', Scope::TypeReference],
            ['(', Scope::Punctuation],
            ['1', Scope::Number],
            [',', Scope::Punctuation],
            ['2', Scope::Number],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['auto', Scope::BuiltInType],
            ['q', Scope::Variable],
            ['=', Scope::Operator],
            ['std', Scope::NamespaceName],
            ['::', Scope::Operator],
            ['string', Scope::SupportType],
            ['(', Scope::Punctuation],
            ['"x"', Scope::String],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
        ]);
    }

    public function testModules(): void
    {
        $this->assertSemanticTokens("module;\nexport module app.shapes;\nimport <vector>;\nimport \"local.h\";\nexport import :part;\nint import = 1;", [
            ['module', Scope::KeywordDeclaration],
            [';', Scope::Punctuation],
            ['export', Scope::KeywordDeclaration],
            ['module', Scope::KeywordDeclaration],
            ['app', Scope::NamespaceName],
            ['.', Scope::Operator],
            ['shapes', Scope::NamespaceName],
            [';', Scope::Punctuation],
            ['import', Scope::KeywordDeclaration],
            ['<vector>', Scope::String],
            [';', Scope::Punctuation],
            ['import', Scope::KeywordDeclaration],
            ['"local.h"', Scope::String],
            [';', Scope::Punctuation],
            ['export', Scope::KeywordDeclaration],
            ['import', Scope::KeywordDeclaration],
            [':', Scope::Operator],
            ['part', Scope::Variable],
            [';', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            ['import', Scope::Variable],
            ['=', Scope::Operator],
            ['1', Scope::Number],
            [';', Scope::Punctuation],
        ]);
    }

    public function testExternCOpensADeclarationScope(): void
    {
        $this->assertSemanticTokens('extern "C" { int api(int code); }', [
            ['extern', Scope::StorageModifier],
            ['"C"', Scope::String],
            ['{', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            ['api', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            ['code', Scope::VariableParameter],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['}', Scope::Punctuation],
        ]);
    }

    public function testRecordKeywordInsideParenthesesDoesNotOpenARecord(): void
    {
        $this->assertSemanticTokens('void f() { if (sizeof(struct S) > 4) { run(1); } }', [
            ['void', Scope::BuiltInType],
            ['f', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            [')', Scope::Punctuation],
            ['{', Scope::Punctuation],
            ['if', Scope::KeywordControl],
            ['(', Scope::Punctuation],
            ['sizeof', Scope::KeywordOperator],
            ['(', Scope::Punctuation],
            ['struct', Scope::KeywordDeclaration],
            ['S', Scope::TypeReference],
            [')', Scope::Punctuation],
            ['>', Scope::Operator],
            ['4', Scope::Number],
            [')', Scope::Punctuation],
            ['{', Scope::Punctuation],
            ['run', Scope::FunctionCall],
            ['(', Scope::Punctuation],
            ['1', Scope::Number],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['}', Scope::Punctuation],
            ['}', Scope::Punctuation],
        ]);
    }

    public function testRecordReturnTypeDoesNotOpenARecord(): void
    {
        $this->assertSemanticTokens('struct S *make(void) { return build(); }', [
            ['struct', Scope::KeywordDeclaration],
            ['S', Scope::TypeReference],
            ['*', Scope::Operator],
            ['make', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            ['void', Scope::BuiltInType],
            [')', Scope::Punctuation],
            ['{', Scope::Punctuation],
            ['return', Scope::KeywordControl],
            ['build', Scope::FunctionCall],
            ['(', Scope::Punctuation],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['}', Scope::Punctuation],
        ]);
    }

    public function testAlignasSpecifierKeepsTheRecordName(): void
    {
        $this->assertSemanticTokens('struct alignas(16) Vec { Vec(); };', [
            ['struct', Scope::KeywordDeclaration],
            ['alignas', Scope::StorageModifier],
            ['(', Scope::Punctuation],
            ['16', Scope::Number],
            [')', Scope::Punctuation],
            ['Vec', Scope::TypeDefinition],
            ['{', Scope::Punctuation],
            ['Vec', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['}', Scope::Punctuation],
            [';', Scope::Punctuation],
        ]);
    }
}
