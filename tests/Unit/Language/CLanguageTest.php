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
use Alto\Code\Highlight\Language\CLanguage;
use Alto\Code\Highlight\Language\LanguageInterface;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(CLanguage::class)]
#[CoversClass(CBlockKind::class)]
#[CoversClass(CDialect::class)]
#[CoversClass(CLexer::class)]
#[CoversClass(CSemanticParser::class)]
#[CoversClass(CToken::class)]
#[CoversClass(CTokenType::class)]
final class CLanguageTest extends SemanticLanguageTestCase
{
    protected function createLanguage(): LanguageInterface
    {
        return new CLanguage();
    }

    public function testIdentifier(): void
    {
        self::assertSame('c', (new CLanguage())->getIdentifier());
    }

    public function testEmptySource(): void
    {
        self::assertCount(0, $this->parseCode(''));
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
        yield 'unterminated string' => ["char *s = \"open\nint x;"];
        yield 'unterminated char' => ["char c = 'x\nint y;"];
        yield 'unterminated block comment' => ['int a; /* open'];
        yield 'unknown characters' => ['int a = @ ` \\ b;'];
        yield 'utf-8 identifier' => ["int caf\u{e9} = 1;"];
        yield 'crlf line continuation' => ["#define A 1 \\\r\n  + 2\r\nint x;\r\n"];
        yield 'empty directive' => ["#\nint x;"];
        yield 'trailing backslash in comment' => ['// comment \\'];
    }

    public function testFunctionDefinitionParametersAndCalls(): void
    {
        $this->assertSemanticTokens('static int add(int a, const char *name) { return sum(a); }', [
            ['static', Scope::StorageModifier],
            ['int', Scope::BuiltInType],
            ['add', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            ['a', Scope::VariableParameter],
            [',', Scope::Punctuation],
            ['const', Scope::StorageModifier],
            ['char', Scope::BuiltInType],
            ['*', Scope::Operator],
            ['name', Scope::VariableParameter],
            [')', Scope::Punctuation],
            ['{', Scope::Punctuation],
            ['return', Scope::KeywordControl],
            ['sum', Scope::FunctionCall],
            ['(', Scope::Punctuation],
            ['a', Scope::Variable],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['}', Scope::Punctuation],
        ]);
    }

    public function testPrototypeIsADefinitionAndLibraryCallIsBuiltin(): void
    {
        $this->assertSemanticTokens('void *alloc(size_t n); int x = printf("%d", n);', [
            ['void', Scope::BuiltInType],
            ['*', Scope::Operator],
            ['alloc', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            ['size_t', Scope::SupportType],
            ['n', Scope::VariableParameter],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            ['x', Scope::Variable],
            ['=', Scope::Operator],
            ['printf', Scope::FunctionBuiltin],
            ['(', Scope::Punctuation],
            ['"%d"', Scope::String],
            [',', Scope::Punctuation],
            ['n', Scope::Variable],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
        ]);
    }

    public function testStructTagsStayInTheirOwnNamespace(): void
    {
        $this->assertSemanticTokens('struct node { int value; struct node *next; }; int node = 1;', [
            ['struct', Scope::KeywordDeclaration],
            ['node', Scope::TypeDefinition],
            ['{', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            ['value', Scope::VariableProperty],
            [';', Scope::Punctuation],
            ['struct', Scope::KeywordDeclaration],
            ['node', Scope::TypeReference],
            ['*', Scope::Operator],
            ['next', Scope::VariableProperty],
            [';', Scope::Punctuation],
            ['}', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            ['node', Scope::Variable],
            ['=', Scope::Operator],
            ['1', Scope::Number],
            [';', Scope::Punctuation],
        ]);
    }

    public function testTypedefNamesAreTypes(): void
    {
        $this->assertSemanticTokens('typedef unsigned char byte_t, *byte_ptr; typedef int matrix[4]; byte_t b;', [
            ['typedef', Scope::KeywordDeclaration],
            ['unsigned', Scope::BuiltInType],
            ['char', Scope::BuiltInType],
            ['byte_t', Scope::TypeDefinition],
            [',', Scope::Punctuation],
            ['*', Scope::Operator],
            ['byte_ptr', Scope::TypeDefinition],
            [';', Scope::Punctuation],
            ['typedef', Scope::KeywordDeclaration],
            ['int', Scope::BuiltInType],
            ['matrix', Scope::TypeDefinition],
            ['[', Scope::Punctuation],
            ['4', Scope::Number],
            [']', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['byte_t', Scope::TypeReference],
            ['b', Scope::Variable],
            [';', Scope::Punctuation],
        ]);
    }

    public function testFunctionPointerTypedefDeclaresParameters(): void
    {
        $this->assertSemanticTokens('typedef void (*handler)(int code);', [
            ['typedef', Scope::KeywordDeclaration],
            ['void', Scope::BuiltInType],
            ['(', Scope::Punctuation],
            ['*', Scope::Operator],
            ['handler', Scope::TypeDefinition],
            [')', Scope::Punctuation],
            ['(', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            ['code', Scope::VariableParameter],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
        ]);
    }

    public function testTypedefOfAnonymousStructAndNestedBraces(): void
    {
        $this->assertSemanticTokens('typedef struct { int x; } point_t; typedef struct { int y; }', [
            ['typedef', Scope::KeywordDeclaration],
            ['struct', Scope::KeywordDeclaration],
            ['{', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            ['x', Scope::VariableProperty],
            [';', Scope::Punctuation],
            ['}', Scope::Punctuation],
            ['point_t', Scope::TypeDefinition],
            [';', Scope::Punctuation],
            ['typedef', Scope::KeywordDeclaration],
            ['struct', Scope::KeywordDeclaration],
            ['{', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            ['y', Scope::VariableProperty],
            [';', Scope::Punctuation],
            ['}', Scope::Punctuation],
        ]);
    }

    public function testEnumeratorsAreEnumCasesEverywhere(): void
    {
        $this->assertSemanticTokens('enum color { RED, GREEN = RED + f(1, 2) }; int c = GREEN;', [
            ['enum', Scope::KeywordDeclaration],
            ['color', Scope::TypeDefinition],
            ['{', Scope::Punctuation],
            ['RED', Scope::EnumCase],
            [',', Scope::Punctuation],
            ['GREEN', Scope::EnumCase],
            ['=', Scope::Operator],
            ['RED', Scope::EnumCase],
            ['+', Scope::Operator],
            ['f', Scope::FunctionCall],
            ['(', Scope::Punctuation],
            ['1', Scope::Number],
            [',', Scope::Punctuation],
            ['2', Scope::Number],
            [')', Scope::Punctuation],
            ['}', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            ['c', Scope::Variable],
            ['=', Scope::Operator],
            ['GREEN', Scope::EnumCase],
            [';', Scope::Punctuation],
        ]);
    }

    public function testEnumDeclarationsWithoutBody(): void
    {
        $this->assertSemanticTokens('enum mode m; enum { ONE };', [
            ['enum', Scope::KeywordDeclaration],
            ['mode', Scope::TypeReference],
            ['m', Scope::Variable],
            [';', Scope::Punctuation],
            ['enum', Scope::KeywordDeclaration],
            ['{', Scope::Punctuation],
            ['ONE', Scope::EnumCase],
            ['}', Scope::Punctuation],
            [';', Scope::Punctuation],
        ]);
    }

    public function testUnionFieldsBitFieldsAndDesignatedInitializers(): void
    {
        $this->assertSemanticTokens('union v { int i, j; unsigned flag : 1; }; union v x = { .i = 1 };', [
            ['union', Scope::KeywordDeclaration],
            ['v', Scope::TypeDefinition],
            ['{', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            ['i', Scope::VariableProperty],
            [',', Scope::Punctuation],
            ['j', Scope::VariableProperty],
            [';', Scope::Punctuation],
            ['unsigned', Scope::BuiltInType],
            ['flag', Scope::VariableProperty],
            [':', Scope::Operator],
            ['1', Scope::Number],
            [';', Scope::Punctuation],
            ['}', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['union', Scope::KeywordDeclaration],
            ['v', Scope::TypeReference],
            ['x', Scope::Variable],
            ['=', Scope::Operator],
            ['{', Scope::Punctuation],
            ['.', Scope::Operator],
            ['i', Scope::VariableProperty],
            ['=', Scope::Operator],
            ['1', Scope::Number],
            ['}', Scope::Punctuation],
            [';', Scope::Punctuation],
        ]);
    }

    public function testPointerDeclarationsCastsAndMemberAccess(): void
    {
        $this->assertSemanticTokens('{ Node *n = (Node *)p; n->next.value = x * y; for (Item *it = 0;;) {} }', [
            ['{', Scope::Punctuation],
            ['Node', Scope::TypeReference],
            ['*', Scope::Operator],
            ['n', Scope::Variable],
            ['=', Scope::Operator],
            ['(', Scope::Punctuation],
            ['Node', Scope::TypeReference],
            ['*', Scope::Operator],
            [')', Scope::Punctuation],
            ['p', Scope::Variable],
            [';', Scope::Punctuation],
            ['n', Scope::Variable],
            ['->', Scope::Operator],
            ['next', Scope::VariableProperty],
            ['.', Scope::Operator],
            ['value', Scope::VariableProperty],
            ['=', Scope::Operator],
            ['x', Scope::Variable],
            ['*', Scope::Operator],
            ['y', Scope::Variable],
            [';', Scope::Punctuation],
            ['for', Scope::KeywordControl],
            ['(', Scope::Punctuation],
            ['Item', Scope::TypeReference],
            ['*', Scope::Operator],
            ['it', Scope::Variable],
            ['=', Scope::Operator],
            ['0', Scope::Number],
            [';', Scope::Punctuation],
            [';', Scope::Punctuation],
            [')', Scope::Punctuation],
            ['{', Scope::Punctuation],
            ['}', Scope::Punctuation],
            ['}', Scope::Punctuation],
        ]);
    }

    public function testUnnamedParametersAndFunctionPointerParameters(): void
    {
        $this->assertSemanticTokens('void run(Task, void (*done)(int), int values[]);', [
            ['void', Scope::BuiltInType],
            ['run', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            ['Task', Scope::TypeReference],
            [',', Scope::Punctuation],
            ['void', Scope::BuiltInType],
            ['(', Scope::Punctuation],
            ['*', Scope::Operator],
            ['done', Scope::VariableParameter],
            [')', Scope::Punctuation],
            ['(', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            [')', Scope::Punctuation],
            [',', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            ['values', Scope::VariableParameter],
            ['[', Scope::Punctuation],
            [']', Scope::Punctuation],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
        ]);
    }

    public function testConstantsAndPredefinedIdentifiers(): void
    {
        $this->assertSemanticTokens('{ x = MAX_SIZE + __LINE__ + EOF + errno; MACRO(x); bool b = true; void *p = NULL; }', [
            ['{', Scope::Punctuation],
            ['x', Scope::Variable],
            ['=', Scope::Operator],
            ['MAX_SIZE', Scope::Constant],
            ['+', Scope::Operator],
            ['__LINE__', Scope::BuiltInConstant],
            ['+', Scope::Operator],
            ['EOF', Scope::SupportConstant],
            ['+', Scope::Operator],
            ['errno', Scope::SupportConstant],
            [';', Scope::Punctuation],
            ['MACRO', Scope::FunctionCall],
            ['(', Scope::Punctuation],
            ['x', Scope::Variable],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['bool', Scope::BuiltInType],
            ['b', Scope::Variable],
            ['=', Scope::Operator],
            ['true', Scope::Boolean],
            [';', Scope::Punctuation],
            ['void', Scope::BuiltInType],
            ['*', Scope::Operator],
            ['p', Scope::Variable],
            ['=', Scope::Operator],
            ['NULL', Scope::Null],
            [';', Scope::Punctuation],
            ['}', Scope::Punctuation],
        ]);
    }

    public function testKeywordGroups(): void
    {
        $this->assertSemanticTokens('auto, restrict, _Atomic, typeof, sizeof, _Generic, _Static_assert, goto, this, class', [
            ['auto', Scope::StorageModifier],
            [',', Scope::Punctuation],
            ['restrict', Scope::StorageModifier],
            [',', Scope::Punctuation],
            ['_Atomic', Scope::StorageModifier],
            [',', Scope::Punctuation],
            ['typeof', Scope::KeywordOperator],
            [',', Scope::Punctuation],
            ['sizeof', Scope::KeywordOperator],
            [',', Scope::Punctuation],
            ['_Generic', Scope::KeywordOperator],
            [',', Scope::Punctuation],
            ['_Static_assert', Scope::Keyword],
            [',', Scope::Punctuation],
            ['goto', Scope::KeywordControl],
            [',', Scope::Punctuation],
            ['this', Scope::Variable],
            [',', Scope::Punctuation],
            ['class', Scope::Variable],
        ]);
    }

    public function testCSpecificSupportTypes(): void
    {
        $this->assertSemanticTokens('wchar_t w; char16_t u;', [
            ['wchar_t', Scope::SupportType],
            ['w', Scope::Variable],
            [';', Scope::Punctuation],
            ['char16_t', Scope::SupportType],
            ['u', Scope::Variable],
            [';', Scope::Punctuation],
        ]);
    }

    public function testIncludeDirectives(): void
    {
        $this->assertSemanticTokens("#include <stdio.h>\n#  include \"local.h\"\n#include HEADER", [
            ['#include', Scope::Keyword],
            ['<stdio.h>', Scope::String],
            ['#  include', Scope::Keyword],
            ['"local.h"', Scope::String],
            ['#include', Scope::Keyword],
            ['HEADER', Scope::Constant],
        ]);
    }

    public function testFunctionLikeMacroParametersAreScopedToTheirDefinition(): void
    {
        $this->assertSemanticTokens("#define MAX(a, b) ((a) > (b) ? a : b)\nint a;", [
            ['#define', Scope::Keyword],
            ['MAX', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            ['a', Scope::VariableParameter],
            [',', Scope::Punctuation],
            ['b', Scope::VariableParameter],
            [')', Scope::Punctuation],
            ['(', Scope::Punctuation],
            ['(', Scope::Punctuation],
            ['a', Scope::VariableParameter],
            [')', Scope::Punctuation],
            ['>', Scope::Operator],
            ['(', Scope::Punctuation],
            ['b', Scope::VariableParameter],
            [')', Scope::Punctuation],
            ['?', Scope::Operator],
            ['a', Scope::VariableParameter],
            [':', Scope::Operator],
            ['b', Scope::VariableParameter],
            [')', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            ['a', Scope::Variable],
            [';', Scope::Punctuation],
        ]);
    }

    public function testObjectLikeMacroWithParenthesizedBody(): void
    {
        $this->assertSemanticTokens("#define SIZE (4 * 2)\n#undef SIZE", [
            ['#define', Scope::Keyword],
            ['SIZE', Scope::Constant],
            ['(', Scope::Punctuation],
            ['4', Scope::Number],
            ['*', Scope::Operator],
            ['2', Scope::Number],
            [')', Scope::Punctuation],
            ['#undef', Scope::Keyword],
            ['SIZE', Scope::Constant],
        ]);
    }

    public function testMacroBodyClassification(): void
    {
        $this->assertSemanticTokens("#define CALL(p) fprintf(stderr, #p) + helper(p->field, __VA_ARGS__, count, LIMIT)\n", [
            ['#define', Scope::Keyword],
            ['CALL', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            ['p', Scope::VariableParameter],
            [')', Scope::Punctuation],
            ['fprintf', Scope::FunctionBuiltin],
            ['(', Scope::Punctuation],
            ['stderr', Scope::SupportConstant],
            [',', Scope::Punctuation],
            ['#', Scope::Operator],
            ['p', Scope::VariableParameter],
            [')', Scope::Punctuation],
            ['+', Scope::Operator],
            ['helper', Scope::FunctionCall],
            ['(', Scope::Punctuation],
            ['p', Scope::VariableParameter],
            ['->', Scope::Operator],
            ['field', Scope::VariableProperty],
            [',', Scope::Punctuation],
            ['__VA_ARGS__', Scope::BuiltInConstant],
            [',', Scope::Punctuation],
            ['count', Scope::Variable],
            [',', Scope::Punctuation],
            ['LIMIT', Scope::Constant],
            [')', Scope::Punctuation],
        ]);
    }

    public function testConditionalDirectives(): void
    {
        $this->assertSemanticTokens("#if defined(X) && __has_include(<a.h>) && version(2) > lower\n#ifdef __cplusplus\n#endif", [
            ['#if', Scope::Keyword],
            ['defined', Scope::KeywordOperator],
            ['(', Scope::Punctuation],
            ['X', Scope::Constant],
            [')', Scope::Punctuation],
            ['&&', Scope::Operator],
            ['__has_include', Scope::FunctionBuiltin],
            ['(', Scope::Punctuation],
            ['<a.h>', Scope::String],
            [')', Scope::Punctuation],
            ['&&', Scope::Operator],
            ['version', Scope::FunctionCall],
            ['(', Scope::Punctuation],
            ['2', Scope::Number],
            [')', Scope::Punctuation],
            ['>', Scope::Operator],
            ['lower', Scope::Constant],
            ['#ifdef', Scope::Keyword],
            ['__cplusplus', Scope::BuiltInConstant],
            ['#endif', Scope::Keyword],
        ]);
    }

    public function testMessagePragmaAndLineDirectives(): void
    {
        $this->assertSemanticTokens("#error Unsupported \"platform\"\n#pragma GCC poison gets\n#line 10 \"x.c\"\n#warning", [
            ['#error', Scope::Keyword],
            ['Unsupported "platform"', Scope::String],
            ['#pragma', Scope::Keyword],
            ['GCC', Scope::Keyword],
            ['poison', Scope::Keyword],
            ['gets', Scope::Keyword],
            ['#line', Scope::Keyword],
            ['10', Scope::Number],
            ['"x.c"', Scope::String],
            ['#warning', Scope::Keyword],
        ]);
    }

    public function testLineContinuationKeepsTheDirectiveOpen(): void
    {
        $this->assertSemanticTokens("#define BLOCK(x) \\\n    { x = 1; }\nint y;", [
            ['#define', Scope::Keyword],
            ['BLOCK', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            ['x', Scope::VariableParameter],
            [')', Scope::Punctuation],
            ["\\\n", Scope::Punctuation],
            ['{', Scope::Punctuation],
            ['x', Scope::VariableParameter],
            ['=', Scope::Operator],
            ['1', Scope::Number],
            [';', Scope::Punctuation],
            ['}', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            ['y', Scope::Variable],
            [';', Scope::Punctuation],
        ]);
    }

    public function testDirectivesDoNotDisturbTheSurroundingCode(): void
    {
        $this->assertSemanticTokens("int f(\n#ifdef WIDE\n  long a,\n#endif\n  int b) { return b; }", [
            ['int', Scope::BuiltInType],
            ['f', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            ['#ifdef', Scope::Keyword],
            ['WIDE', Scope::Constant],
            ['long', Scope::BuiltInType],
            ['a', Scope::VariableParameter],
            [',', Scope::Punctuation],
            ['#endif', Scope::Keyword],
            ['int', Scope::BuiltInType],
            ['b', Scope::VariableParameter],
            [')', Scope::Punctuation],
            ['{', Scope::Punctuation],
            ['return', Scope::KeywordControl],
            ['b', Scope::Variable],
            [';', Scope::Punctuation],
            ['}', Scope::Punctuation],
        ]);
    }

    public function testGnuAndMicrosoftSpecifiers(): void
    {
        $this->assertSemanticTokens('struct __attribute__((aligned(8), packed)) s { int a; }; __declspec(dllexport) int f(void);', [
            ['struct', Scope::KeywordDeclaration],
            ['__attribute__', Scope::Keyword],
            ['(', Scope::Punctuation],
            ['(', Scope::Punctuation],
            ['aligned', Scope::AttributeName],
            ['(', Scope::Punctuation],
            ['8', Scope::Number],
            [')', Scope::Punctuation],
            [',', Scope::Punctuation],
            ['packed', Scope::AttributeName],
            [')', Scope::Punctuation],
            [')', Scope::Punctuation],
            ['s', Scope::TypeDefinition],
            ['{', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            ['a', Scope::VariableProperty],
            [';', Scope::Punctuation],
            ['}', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['__declspec', Scope::Keyword],
            ['(', Scope::Punctuation],
            ['dllexport', Scope::AttributeName],
            [')', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            ['f', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            ['void', Scope::BuiltInType],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
        ]);
    }

    public function testSpecifierArgumentsInsideDirectives(): void
    {
        $this->assertSemanticTokens("#define API __attribute__((format(printf, 1, 2))) __declspec(noreturn)\n", [
            ['#define', Scope::Keyword],
            ['API', Scope::Constant],
            ['__attribute__', Scope::Keyword],
            ['(', Scope::Punctuation],
            ['(', Scope::Punctuation],
            ['format', Scope::AttributeName],
            ['(', Scope::Punctuation],
            ['printf', Scope::Variable],
            [',', Scope::Punctuation],
            ['1', Scope::Number],
            [',', Scope::Punctuation],
            ['2', Scope::Number],
            [')', Scope::Punctuation],
            [')', Scope::Punctuation],
            [')', Scope::Punctuation],
            ['__declspec', Scope::Keyword],
            ['(', Scope::Punctuation],
            ['noreturn', Scope::AttributeName],
            [')', Scope::Punctuation],
        ]);
    }

    public function testC23AttributesAndNumbers(): void
    {
        $this->assertSemanticTokens('[[nodiscard, gnu::cold]] int f(int); int n = 0x1.8p+3 + 1\'000 + 0b11u;', [
            ['[[', Scope::Punctuation],
            ['nodiscard', Scope::AttributeName],
            [',', Scope::Punctuation],
            ['gnu', Scope::AttributeName],
            ['::', Scope::Operator],
            ['cold', Scope::AttributeName],
            [']]', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            ['f', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['int', Scope::BuiltInType],
            ['n', Scope::Variable],
            ['=', Scope::Operator],
            ['0x1.8p+3', Scope::Number],
            ['+', Scope::Operator],
            ["1'000", Scope::Number],
            ['+', Scope::Operator],
            ['0b11u', Scope::Number],
            [';', Scope::Punctuation],
        ]);
    }

    public function testStringsDoNotTakeSuffixesInC(): void
    {
        $this->assertSemanticTokens('x = "%"PRId64; y = R"(raw)";', [
            ['x', Scope::Variable],
            ['=', Scope::Operator],
            ['"%"', Scope::String],
            ['PRId64', Scope::Variable],
            [';', Scope::Punctuation],
            ['y', Scope::Variable],
            ['=', Scope::Operator],
            ['R', Scope::Variable],
            ['"(raw)"', Scope::String],
            [';', Scope::Punctuation],
        ]);
    }

    public function testCommentsAndDocComments(): void
    {
        $this->assertSemanticTokens("/** doc */ /*! qt */ /**/ /// line\n//! bang\n//// rule\n// plain", [
            ['/** doc */', Scope::CommentDocblock],
            ['/*! qt */', Scope::CommentDocblock],
            ['/**/', Scope::Comment],
            ['/// line', Scope::CommentDocblock],
            ['//! bang', Scope::CommentDocblock],
            ['//// rule', Scope::Comment],
            ['// plain', Scope::Comment],
        ]);
    }

    public function testDivisionAndExpressionStatements(): void
    {
        $this->assertSemanticTokens('{ a * 3; x = y / 2; } z = w', [
            ['{', Scope::Punctuation],
            ['a', Scope::Variable],
            ['*', Scope::Operator],
            ['3', Scope::Number],
            [';', Scope::Punctuation],
            ['x', Scope::Variable],
            ['=', Scope::Operator],
            ['y', Scope::Variable],
            ['/', Scope::Operator],
            ['2', Scope::Number],
            [';', Scope::Punctuation],
            ['}', Scope::Punctuation],
            ['z', Scope::Variable],
            ['=', Scope::Operator],
            ['w', Scope::Variable],
        ]);
    }

    public function testDirectivesSeeEnumeratorsAndTypedefs(): void
    {
        $this->assertSemanticTokens("enum { FIRST };\ntypedef int count_t;\n#define DEFAULT FIRST + sizeof(count_t)\n", [
            ['enum', Scope::KeywordDeclaration],
            ['{', Scope::Punctuation],
            ['FIRST', Scope::EnumCase],
            ['}', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['typedef', Scope::KeywordDeclaration],
            ['int', Scope::BuiltInType],
            ['count_t', Scope::TypeDefinition],
            [';', Scope::Punctuation],
            ['#define', Scope::Keyword],
            ['DEFAULT', Scope::Constant],
            ['FIRST', Scope::EnumCase],
            ['+', Scope::Operator],
            ['sizeof', Scope::KeywordOperator],
            ['(', Scope::Punctuation],
            ['count_t', Scope::TypeReference],
            [')', Scope::Punctuation],
        ]);
    }

    public function testUnknownTypeFollowedByADeclarator(): void
    {
        $this->assertSemanticTokens('Widget w;', [
            ['Widget', Scope::TypeReference],
            ['w', Scope::Variable],
            [';', Scope::Punctuation],
        ]);
    }

    public function testImplicitIntFunctionAtStartIsACall(): void
    {
        $this->assertSemanticTokens('main() {}', [
            ['main', Scope::FunctionCall],
            ['(', Scope::Punctuation],
            [')', Scope::Punctuation],
            ['{', Scope::Punctuation],
            ['}', Scope::Punctuation],
        ]);
    }

    public function testLongExpressionsWithoutSpecifiers(): void
    {
        $code = 'x = f(' . str_repeat('a, ', 40) . 'b);';
        $tokens = array_values(array_filter(
            $this->parseCode($code)->getTokens(),
            static fn(ParsedToken $token): bool => Scope::Whitespace !== $token->getScope(),
        ));

        self::assertSame(['b', Scope::Variable], [$tokens[84]->getText(), $tokens[84]->getScope()]);
    }

    public function testParserStateIsResetBetweenParses(): void
    {
        $language = new CLanguage();
        $language->parse("typedef int seconds;\n#define X {");

        $tokens = array_values(array_filter(
            $language->parse('x = seconds;')->getTokens(),
            static fn(ParsedToken $token): bool => Scope::Whitespace !== $token->getScope(),
        ));

        self::assertSame(Scope::Variable, $tokens[2]->getScope());
    }
}
