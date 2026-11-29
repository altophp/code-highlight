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

use Alto\Code\Highlight\Language\LanguageInterface;
use Alto\Code\Highlight\Language\TypeScriptLanguage;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(TypeScriptLanguage::class)]
final class TypeScriptLanguageSemanticTest extends SemanticLanguageTestCase
{
    protected function createLanguage(): LanguageInterface
    {
        return new TypeScriptLanguage();
    }

    public function testNewScopesClassNameAsTypeReference(): void
    {
        $this->assertSemanticTokens(
            'new X(); new a.b.X();',
            [
                ['new', Scope::Keyword],
                ['X', Scope::TypeReference],
                ['(', Scope::Punctuation],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['new', Scope::Keyword],
                ['a', Scope::Variable],
                ['.', Scope::Punctuation],
                ['b', Scope::Variable],
                ['.', Scope::Punctuation],
                ['X', Scope::TypeReference],
                ['(', Scope::Punctuation],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testNewWithTypeArgumentsAndWithoutArguments(): void
    {
        $this->assertSemanticTokens(
            'new Map<string, number>(); new Map;',
            [
                ['new', Scope::Keyword],
                ['Map', Scope::TypeReference],
                ['<', Scope::Operator],
                ['string', Scope::BuiltInType],
                [',', Scope::Punctuation],
                ['number', Scope::BuiltInType],
                ['>', Scope::Operator],
                ['(', Scope::Punctuation],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['new', Scope::Keyword],
                ['Map', Scope::TypeReference],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testNewTargetAndCallOnConstructedObject(): void
    {
        $this->assertSemanticTokens(
            'new.target; new a.b().c();',
            [
                ['new', Scope::Keyword],
                ['.', Scope::Punctuation],
                ['target', Scope::Variable],
                [';', Scope::Punctuation],
                ['new', Scope::Keyword],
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

    public function testInstanceofScopesClassNameAsTypeReference(): void
    {
        $this->assertSemanticTokens(
            'x instanceof X; x instanceof a.B; x instanceof f();',
            [
                ['x', Scope::Variable],
                ['instanceof', Scope::Keyword],
                ['X', Scope::TypeReference],
                [';', Scope::Punctuation],
                ['x', Scope::Variable],
                ['instanceof', Scope::Keyword],
                ['a', Scope::Variable],
                ['.', Scope::Punctuation],
                ['B', Scope::TypeReference],
                [';', Scope::Punctuation],
                ['x', Scope::Variable],
                ['instanceof', Scope::Keyword],
                ['f', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testKeywordsAsMethodNames(): void
    {
        $this->assertSemanticTokens(
            'promise.catch(e).finally(f); registry.for(k); a?.delete();',
            [
                ['promise', Scope::Variable],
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
                ['registry', Scope::Variable],
                ['.', Scope::Punctuation],
                ['for', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                ['k', Scope::Variable],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['a', Scope::Variable],
                ['?.', Scope::Operator],
                ['delete', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testKeywordsAsPropertyNamesChangeNoState(): void
    {
        $this->assertSemanticTokens(
            "obj.class; obj.type = 1;\nconsole.log(obj.default);",
            [
                ['obj', Scope::Variable],
                ['.', Scope::Punctuation],
                ['class', Scope::Variable],
                [';', Scope::Punctuation],
                ['obj', Scope::Variable],
                ['.', Scope::Punctuation],
                ['type', Scope::Variable],
                ['=', Scope::Operator],
                ['1', Scope::Number],
                [';', Scope::Punctuation],
                ['console', Scope::Variable],
                ['.', Scope::Punctuation],
                ['log', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                ['obj', Scope::Variable],
                ['.', Scope::Punctuation],
                ['default', Scope::Variable],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testPropertyAccessAndCapitalisedNamesUnchanged(): void
    {
        $this->assertSemanticTokens(
            'obj.prop; a.b = 1; a?.b; a?.b(); Promise.all(y);',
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
                ['Promise', Scope::Variable],
                ['.', Scope::Punctuation],
                ['all', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                ['y', Scope::Variable],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testExtendsCallStaysFunctionCall(): void
    {
        $this->assertSemanticTokens(
            'class A extends mixin(B) implements I {}',
            [
                ['class', Scope::KeywordDeclaration],
                ['A', Scope::TypeDefinition],
                ['extends', Scope::Keyword],
                ['mixin', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                ['B', Scope::Variable],
                [')', Scope::Punctuation],
                ['implements', Scope::Keyword],
                ['I', Scope::TypeReference],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testTypePositionsUnchanged(): void
    {
        $this->assertSemanticTokens(
            "class A extends React.Component {}\nconst r: Foo.Bar = b;",
            [
                ['class', Scope::KeywordDeclaration],
                ['A', Scope::TypeDefinition],
                ['extends', Scope::Keyword],
                ['React', Scope::TypeReference],
                ['.', Scope::Punctuation],
                ['Component', Scope::TypeReference],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['const', Scope::Keyword],
                ['r', Scope::Variable],
                [':', Scope::Punctuation],
                ['Foo', Scope::TypeReference],
                ['.', Scope::Punctuation],
                ['Bar', Scope::TypeReference],
                ['=', Scope::Operator],
                ['b', Scope::Variable],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testImportTypeClauseEndsWithStatement(): void
    {
        $this->assertSemanticTokens(
            "import type { Foo } from './foo'\nconst x = foo()",
            [
                ['import', Scope::Keyword],
                ['type', Scope::KeywordDeclaration],
                ['{', Scope::Punctuation],
                ['Foo', Scope::Variable],
                ['}', Scope::Punctuation],
                ['from', Scope::Keyword],
                ['\'./foo\'', Scope::String],
                ['const', Scope::Keyword],
                ['x', Scope::Variable],
                ['=', Scope::Operator],
                ['foo', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                [')', Scope::Punctuation],
            ],
        );
    }

    public function testImportNamespaceClauseEndsWithStatement(): void
    {
        $this->assertSemanticTokens(
            "import * as ns from 'x'\nns.run()",
            [
                ['import', Scope::Keyword],
                ['*', Scope::Operator],
                ['as', Scope::Keyword],
                ['ns', Scope::Variable],
                ['from', Scope::Keyword],
                ['\'x\'', Scope::String],
                ['ns', Scope::Variable],
                ['.', Scope::Punctuation],
                ['run', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                [')', Scope::Punctuation],
            ],
        );
    }

    public function testInlineTypeSpecifiersAndRenames(): void
    {
        $this->assertSemanticTokens(
            "import { type Foo, default as d, a as b } from 'm'\ng()",
            [
                ['import', Scope::Keyword],
                ['{', Scope::Punctuation],
                ['type', Scope::KeywordDeclaration],
                ['Foo', Scope::Variable],
                [',', Scope::Punctuation],
                ['default', Scope::Keyword],
                ['as', Scope::Keyword],
                ['d', Scope::Variable],
                [',', Scope::Punctuation],
                ['a', Scope::Variable],
                ['as', Scope::Keyword],
                ['b', Scope::Variable],
                ['}', Scope::Punctuation],
                ['from', Scope::Keyword],
                ['\'m\'', Scope::String],
                ['g', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                [')', Scope::Punctuation],
            ],
        );
    }

    public function testExportTypeClauseAndTypeAlias(): void
    {
        $this->assertSemanticTokens(
            "export type { Foo }\nlet z = baz()\nexport type Bar = string;",
            [
                ['export', Scope::Keyword],
                ['type', Scope::KeywordDeclaration],
                ['{', Scope::Punctuation],
                ['Foo', Scope::Variable],
                ['}', Scope::Punctuation],
                ['let', Scope::Keyword],
                ['z', Scope::Variable],
                ['=', Scope::Operator],
                ['baz', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                [')', Scope::Punctuation],
                ['export', Scope::Keyword],
                ['type', Scope::KeywordDeclaration],
                ['Bar', Scope::TypeDefinition],
                ['=', Scope::Operator],
                ['string', Scope::BuiltInType],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testDynamicImportAndImportMetaEndImportClause(): void
    {
        $this->assertSemanticTokens(
            'const m = import.meta.url; await import(\'./x\'); h()',
            [
                ['const', Scope::Keyword],
                ['m', Scope::Variable],
                ['=', Scope::Operator],
                ['import', Scope::Keyword],
                ['.', Scope::Punctuation],
                ['meta', Scope::Variable],
                ['.', Scope::Punctuation],
                ['url', Scope::Variable],
                [';', Scope::Punctuation],
                ['await', Scope::Keyword],
                ['import', Scope::Keyword],
                ['(', Scope::Punctuation],
                ['\'./x\'', Scope::String],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['h', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                [')', Scope::Punctuation],
            ],
        );
    }

    public function testStateDoesNotLeakBetweenParses(): void
    {
        $language = new TypeScriptLanguage();
        $language->parse('import { type Foo');
        $language->parse('import * as ns');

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

    /**
     * @return iterable<string, array{string, string, int, Scope}>
     */
    public static function provideTokenScopes(): iterable
    {
        yield 'built-in type any' => ['let a: any;', 'any', 1, Scope::BuiltInType];
        yield 'built-in type unknown in a parameter' => ['function f(v: unknown) {}', 'unknown', 1, Scope::BuiltInType];
        yield 'built-in type never in an index signature' => ['interface I { [k: string]: never; }', 'never', 1, Scope::BuiltInType];
        yield 'built-in type bigint' => ['let b: bigint;', 'bigint', 1, Scope::BuiltInType];
        yield 'void stays a keyword' => ['function f(): void {}', 'void', 1, Scope::Keyword];
        yield 'keywords are case sensitive: Function' => ['function f(c: Function) {}', 'Function', 1, Scope::TypeReference];
        yield 'keywords are case sensitive: Readonly' => ['type R = Readonly<Point>;', 'Readonly', 1, Scope::TypeReference];
        yield 'keywords are case sensitive: Symbol call' => ['let s = Symbol("x");', 'Symbol', 1, Scope::FunctionCall];
        yield 'null type' => ['type N = T | null;', 'null', 1, Scope::Null];
        yield 'undefined type' => ['let u: undefined;', 'undefined', 1, Scope::Null];
        yield 'true literal type' => ['type B = T extends U ? true : false;', 'true', 1, Scope::Boolean];
        yield 'false literal type' => ['type B = T extends U ? true : false;', 'false', 1, Scope::Boolean];
        yield 'BigInt literal' => ['let n = 100n;', '100n', 1, Scope::Number];
        yield 'hexadecimal BigInt literal' => ['let n = 0xFFn;', '0xFFn', 1, Scope::Number];
        yield 'static modifier' => ['class A { static PI: number = 3; }', 'static', 1, Scope::StorageModifier];
        yield 'static field name' => ['class A { static PI: number = 3; }', 'PI', 1, Scope::Variable];
        yield 'type of a this parameter' => ['function f(this: Counter) {}', 'Counter', 1, Scope::TypeReference];
        yield 'parameter of a type predicate' => ['function f(v: unknown): v is string {}', 'v', 2, Scope::Variable];
        yield 'type predicate keyword' => ['function f(v: unknown): v is string {}', 'is', 1, Scope::Keyword];
        yield 'operand of typeof in a type' => ['type P = typeof add;', 'add', 1, Scope::Variable];
        yield 'anonymous class keeps extends a keyword' => ['const C = class extends Base {};', 'extends', 1, Scope::Keyword];
        yield 'anonymous class base' => ['const C = class extends Base {};', 'Base', 1, Scope::TypeReference];
        yield 'type as a type literal member' => ["type S = { type: 'ok'; data: string };", 'type', 2, Scope::Variable];
        yield 'member after a type member' => ["type S = { type: 'ok'; data: string };", 'data', 1, Scope::Variable];
        yield 'member type after a type member' => ["type S = { type: 'ok'; data: string };", 'string', 1, Scope::BuiltInType];
        yield 'reserved word as an object key' => ['const o = { default: 1 };', 'default', 1, Scope::Variable];
        yield 'contextual keyword as a variable' => ['let from = 1;', 'from', 1, Scope::Variable];
        yield 'module as an object' => ['module.exports = x;', 'module', 1, Scope::Variable];
        yield 'module member after module object' => ['module.exports = x;', 'exports', 1, Scope::Variable];
        yield 'type parameter default does not start the alias' => ['type C<T = {}> = new (...args: any[]) => T;', 'T', 2, Scope::TypeReference];
        yield 'arrow function bound to a const' => ['const f = (x: number): number => x;', 'f', 1, Scope::FunctionDefinition];
        yield 'async arrow function' => ['const f = async (id: number): Promise<string> => id;', 'f', 1, Scope::FunctionDefinition];
        yield 'generic arrow function' => ['const f = <T>(v: T): T => v;', 'f', 1, Scope::FunctionDefinition];
        yield 'function expression bound to a property' => ['d.value = function () {};', 'value', 1, Scope::FunctionDefinition];
        yield 'function-valued object key' => ['const o = { run: () => 1 };', 'run', 1, Scope::FunctionDefinition];
        yield 'object key with a plain value' => ['const o = { run: 1 };', 'run', 1, Scope::Variable];
        yield 'parenthesised value is not a function' => ['const v = (a + b);', 'v', 1, Scope::Variable];
        yield 'comparison is not a binding' => ['if (f == () => 1) {}', 'f', 1, Scope::Variable];
        yield 'tag of a tagged template' => ['const t = tag`x`;', 'tag', 1, Scope::FunctionCall];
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

    public function testTypeAssertionBracketsAreSplit(): void
    {
        $this->assertSemanticTokens(
            'let n = (<Array<string>>x).length;',
            [
                ['let', Scope::Keyword],
                ['n', Scope::Variable],
                ['=', Scope::Operator],
                ['(', Scope::Punctuation],
                ['<', Scope::Operator],
                ['Array', Scope::TypeReference],
                ['<', Scope::Operator],
                ['string', Scope::BuiltInType],
                ['>>', Scope::Operator],
                ['x', Scope::Variable],
                [')', Scope::Punctuation],
                ['.', Scope::Punctuation],
                ['length', Scope::Variable],
                [';', Scope::Punctuation],
            ],
        );
    }
}
