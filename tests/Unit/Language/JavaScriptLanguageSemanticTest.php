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

use Alto\Code\Highlight\Language\AbstractJavaScriptLanguage;
use Alto\Code\Highlight\Language\JavaScriptLanguage;
use Alto\Code\Highlight\Language\LanguageInterface;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(JavaScriptLanguage::class)]
#[CoversClass(AbstractJavaScriptLanguage::class)]
final class JavaScriptLanguageSemanticTest extends SemanticLanguageTestCase
{
    protected function createLanguage(): LanguageInterface
    {
        return new JavaScriptLanguage();
    }

    public function testFunctionsTemplateLiteralsAndNullishCoalescing(): void
    {
        $this->assertSemanticTokens(
            'function greet(name) { const message = `Hi ${name}`; return message ?? "friend"; }',
            [
                ['function', Scope::KeywordDeclaration],  // Declaration keyword
                ['greet', Scope::FunctionDefinition],    // Function being defined
                ['(', Scope::Punctuation],
                ['name', Scope::Variable],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['const', Scope::KeywordDeclaration],    // Declaration keyword
                ['message', Scope::Variable],
                ['=', Scope::Operator],
                ['`Hi ', Scope::String],
                ['${name}', Scope::StringTemplateExpression],
                ['`', Scope::String],
                [';', Scope::Punctuation],
                ['return', Scope::KeywordControl],       // Control flow keyword
                ['message', Scope::Variable],
                ['??', Scope::Operator],
                ['"friend"', Scope::String],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testRegexBooleanAndNullLiterals(): void
    {
        $this->assertSemanticTokens(
            'const match = /foo\\d+/gi; let fallback = null; const flag = true;',
            [
                ['const', Scope::KeywordDeclaration],  // Declaration keyword
                ['match', Scope::Variable],
                ['=', Scope::Operator],
                ['/foo\\d+/gi', Scope::RegExp],
                [';', Scope::Punctuation],
                ['let', Scope::KeywordDeclaration],    // Declaration keyword
                ['fallback', Scope::Variable],
                ['=', Scope::Operator],
                ['null', Scope::Null],
                [';', Scope::Punctuation],
                ['const', Scope::KeywordDeclaration],  // Declaration keyword
                ['flag', Scope::Variable],
                ['=', Scope::Operator],
                ['true', Scope::Boolean],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testMethodCallsAfterImportStatement(): void
    {
        $this->assertSemanticTokens(
            "import x from 'y';\nconsole.log(x);",
            [
                ['import', Scope::KeywordDeclaration],
                ['x', Scope::Variable],
                ['from', Scope::Keyword],
                ["'y'", Scope::String],
                [';', Scope::Punctuation],
                ['console', Scope::Variable],
                ['.', Scope::Punctuation],
                ['log', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                ['x', Scope::Variable],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testExportClauseEndsBeforeNextStatement(): void
    {
        $this->assertSemanticTokens(
            "export { a }\nfoo();\nexport default bar;\nbaz();",
            [
                ['export', Scope::KeywordDeclaration],
                ['{', Scope::Punctuation],
                ['a', Scope::Variable],
                ['}', Scope::Punctuation],
                ['foo', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['export', Scope::KeywordDeclaration],
                ['default', Scope::Keyword],
                ['bar', Scope::Variable],
                [';', Scope::Punctuation],
                ['baz', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testDynamicImportEndsImportClause(): void
    {
        $this->assertSemanticTokens(
            "await import('./m.js');\nrun();",
            [
                ['await', Scope::Keyword],
                ['import', Scope::KeywordDeclaration],
                ['(', Scope::Punctuation],
                ["'./m.js'", Scope::String],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['run', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testStateDoesNotLeakBetweenParses(): void
    {
        $language = new JavaScriptLanguage();
        $language->parse('import { a');

        $scopes = array_map(
            static fn(ParsedToken $token): array => [$token->getText(), $token->getScope()],
            $language->parse('foo()')->getTokens(),
        );

        self::assertSame(
            [
                ['foo', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                [')', Scope::Punctuation],
            ],
            $scopes,
        );
    }

    public function testChainedMethodCalls(): void
    {
        $this->assertSemanticTokens(
            'promise.then(v => v); arr.reduce(f, 0);',
            [
                ['promise', Scope::Variable],
                ['.', Scope::Punctuation],
                ['then', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                ['v', Scope::Variable],
                ['=>', Scope::Operator],
                ['v', Scope::Variable],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['arr', Scope::Variable],
                ['.', Scope::Punctuation],
                ['reduce', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                ['f', Scope::Variable],
                [',', Scope::Punctuation],
                ['0', Scope::Number],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testKeywordsAsMethodNames(): void
    {
        $this->assertSemanticTokens(
            "p.catch(e).finally(f); p?.catch(e); Symbol.for('k');",
            [
                ['p', Scope::Variable],
                ['.', Scope::Punctuation],
                ['catch', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                ['e', Scope::Variable],
                [')', Scope::Punctuation],
                ['.', Scope::Punctuation],
                ['finally', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                ['f', Scope::Variable],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['p', Scope::Variable],
                ['?.', Scope::Operator],
                ['catch', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                ['e', Scope::Variable],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['Symbol', Scope::Variable],
                ['.', Scope::Punctuation],
                ['for', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                ["'k'", Scope::String],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testKeywordAsPropertyNameKeepsState(): void
    {
        $this->assertSemanticTokens(
            'obj.class; run();',
            [
                ['obj', Scope::Variable],
                ['.', Scope::Punctuation],
                ['class', Scope::Variable],
                [';', Scope::Punctuation],
                ['run', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testPropertyAccessWithoutCallStaysVariable(): void
    {
        $this->assertSemanticTokens(
            'obj.prop; a.b = 1; a?.b; a?.b();',
            [
                ['obj', Scope::Variable],
                ['.', Scope::Punctuation],
                ['prop', Scope::Variable],
                [';', Scope::Punctuation],
                ['a', Scope::Variable],
                ['.', Scope::Punctuation],
                ['b', Scope::Variable],
                ['=', Scope::Operator],
                ['1', Scope::Number],
                [';', Scope::Punctuation],
                ['a', Scope::Variable],
                ['?.', Scope::Operator],
                ['b', Scope::Variable],
                [';', Scope::Punctuation],
                ['a', Scope::Variable],
                ['?.', Scope::Operator],
                ['b', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testNewExpressionNamesAClass(): void
    {
        $this->assertSemanticTokens(
            'new Promise(r); new Map; new ns.Widget(); new.target;',
            [
                ['new', Scope::KeywordOperator],
                ['Promise', Scope::TypeReference],
                ['(', Scope::Punctuation],
                ['r', Scope::Variable],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['new', Scope::KeywordOperator],
                ['Map', Scope::TypeReference],
                [';', Scope::Punctuation],
                ['new', Scope::KeywordOperator],
                ['ns', Scope::Variable],
                ['.', Scope::Punctuation],
                ['Widget', Scope::TypeReference],
                ['(', Scope::Punctuation],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['new', Scope::KeywordOperator],
                ['.', Scope::Punctuation],
                ['target', Scope::Variable],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testNewExpressionOnCallResultStaysCall(): void
    {
        $this->assertSemanticTokens(
            'new a.b().c();',
            [
                ['new', Scope::KeywordOperator],
                ['a', Scope::Variable],
                ['.', Scope::Punctuation],
                ['b', Scope::TypeReference],
                ['(', Scope::Punctuation],
                [')', Scope::Punctuation],
                ['.', Scope::Punctuation],
                ['c', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testExtendsClauseNamesAClass(): void
    {
        $this->assertSemanticTokens(
            'class DerivedClass extends BaseClass {} class Q extends React.Component {}',
            [
                ['class', Scope::KeywordDeclaration],
                ['DerivedClass', Scope::TypeDefinition],
                ['extends', Scope::Keyword],
                ['BaseClass', Scope::TypeReference],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['class', Scope::KeywordDeclaration],
                ['Q', Scope::TypeDefinition],
                ['extends', Scope::Keyword],
                ['React', Scope::Variable],
                ['.', Scope::Punctuation],
                ['Component', Scope::TypeReference],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testExtendsCallStaysCall(): void
    {
        $this->assertSemanticTokens(
            'class E extends mixin(B) {}',
            [
                ['class', Scope::KeywordDeclaration],
                ['E', Scope::TypeDefinition],
                ['extends', Scope::Keyword],
                ['mixin', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                ['B', Scope::Variable],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testClassExpressions(): void
    {
        $this->assertSemanticTokens(
            'const C = class Foo {}; const D = class extends Base {};',
            [
                ['const', Scope::KeywordDeclaration],
                ['C', Scope::Variable],
                ['=', Scope::Operator],
                ['class', Scope::KeywordDeclaration],
                ['Foo', Scope::TypeDefinition],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['const', Scope::KeywordDeclaration],
                ['D', Scope::Variable],
                ['=', Scope::Operator],
                ['class', Scope::KeywordDeclaration],
                ['extends', Scope::Keyword],
                ['Base', Scope::TypeReference],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testInstanceofNamesAClass(): void
    {
        $this->assertSemanticTokens(
            'x instanceof Foo; x instanceof ns.Bar;',
            [
                ['x', Scope::Variable],
                ['instanceof', Scope::KeywordOperator],
                ['Foo', Scope::TypeReference],
                [';', Scope::Punctuation],
                ['x', Scope::Variable],
                ['instanceof', Scope::KeywordOperator],
                ['ns', Scope::Variable],
                ['.', Scope::Punctuation],
                ['Bar', Scope::TypeReference],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testCapitalisedNamesOutsideTypePositionsStayVariable(): void
    {
        $this->assertSemanticTokens(
            'Promise.all(y); Reflect.ownKeys(o); const s = Symbol;',
            [
                ['Promise', Scope::Variable],
                ['.', Scope::Punctuation],
                ['all', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                ['y', Scope::Variable],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['Reflect', Scope::Variable],
                ['.', Scope::Punctuation],
                ['ownKeys', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                ['o', Scope::Variable],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['const', Scope::KeywordDeclaration],
                ['s', Scope::Variable],
                ['=', Scope::Operator],
                ['Symbol', Scope::Variable],
                [';', Scope::Punctuation],
            ],
        );
    }

    /**
     * @return iterable<string, array{string, string, int, Scope}>
     */
    public static function provideTokenScopes(): iterable
    {
        yield 'BigInt literal' => ['const n = 12n;', '12n', 1, Scope::Number];
        yield 'binary BigInt literal' => ['const n = 0b101n;', '0b101n', 1, Scope::Number];
        yield 'function expression bound to a const' => ['const f = function (x) {};', 'f', 1, Scope::FunctionDefinition];
        yield 'arrow function bound to a const' => ['const f = () => 1;', 'f', 1, Scope::FunctionDefinition];
        yield 'arrow function with one bare parameter' => ['let f = x => x;', 'f', 1, Scope::FunctionDefinition];
        yield 'async arrow function' => ['const f = async () => {};', 'f', 1, Scope::FunctionDefinition];
        yield 'default parameter holding a parenthesis' => ["const f = (a = ')') => a;", 'f', 1, Scope::FunctionDefinition];
        yield 'plain value' => ['const v = 1;', 'v', 1, Scope::Variable];
        yield 'parenthesised value' => ['const v = (a, b);', 'v', 1, Scope::Variable];
        yield 'equality is not a binding' => ['x == function () {};', 'x', 1, Scope::Variable];
        yield 'function-valued object key' => ['const o = { method: function () {} };', 'method', 1, Scope::FunctionDefinition];
        yield 'arrow-valued object key' => ['const o = { a: 1, arrow: () => this };', 'arrow', 1, Scope::FunctionDefinition];
        yield 'object key with a plain value' => ['const o = { a: 1 };', 'a', 1, Scope::Variable];
        yield 'conditional branch is not a key' => ['const v = c ? a : () => 1;', 'a', 1, Scope::Variable];
        yield 'tag of a tagged template' => ['const t = tag`a ${b}`;', 'tag', 1, Scope::FunctionCall];
        yield 'get as a method name' => ['const o = { get(t) {} };', 'get', 1, Scope::FunctionCall];
        yield 'set as a variable' => ['const set = new Set();', 'set', 1, Scope::Variable];
        yield 'get accessor' => ['const o = { get size() {} };', 'get', 1, Scope::Keyword];
        yield 'set accessor' => ['class K { set v(a) {} }', 'set', 1, Scope::Keyword];
    }

    #[DataProvider('provideTokenScopes')]
    public function testTokenScope(string $code, string $text, int $occurrence, Scope $expected): void
    {
        $matches = array_values(array_filter(
            $this->parseCode($code)->getTokens(),
            static fn(ParsedToken $token): bool => $token->getText() === $text,
        ));

        self::assertArrayHasKey($occurrence - 1, $matches, sprintf('"%s" occurs fewer than %d times', $text, $occurrence));
        self::assertSame($expected, $matches[$occurrence - 1]->getScope());
    }
}
