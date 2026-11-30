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

namespace Alto\Code\Highlight\Tests\Language;

use Alto\Code\Highlight\Language\LanguageInterface;
use Alto\Code\Highlight\Language\TypeScriptLanguage;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;
use Alto\Code\Highlight\Tests\Unit\Language\SemanticLanguageTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(TypeScriptLanguage::class)]
final class TypeScriptLanguageTest extends SemanticLanguageTestCase
{
    protected function createLanguage(): LanguageInterface
    {
        return new TypeScriptLanguage();
    }

    public function testInterfacesNamespacesAndDecoratorsEmitSemanticTokens(): void
    {
        $code = <<<'TS'
        interface User<T extends Model> {
            readonly id: number;
        }
        
        namespace App {
            @Injectable()
            export class Store implements Registry {}
        }
        TS;

        $this->assertSemanticTokens(
            $code,
            [
                ['interface', Scope::KeywordDeclaration],
                ['User', Scope::TypeDefinition],
                ['<', Scope::Operator],
                ['T', Scope::TypeReference],
                ['extends', Scope::Keyword],
                ['Model', Scope::TypeReference],
                ['>', Scope::Operator],
                ['{', Scope::Punctuation],
                ['readonly', Scope::Keyword],
                ['id', Scope::Variable],
                [':', Scope::Punctuation],
                ['number', Scope::BuiltInType],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['namespace', Scope::KeywordDeclaration],
                ['App', Scope::NamespaceName],
                ['{', Scope::Punctuation],
                ['@Injectable', Scope::AttributeName],
                ['(', Scope::Punctuation],
                [')', Scope::Punctuation],
                ['export', Scope::Keyword],
                ['class', Scope::KeywordDeclaration],
                ['Store', Scope::TypeDefinition],
                ['implements', Scope::Keyword],
                ['Registry', Scope::TypeReference],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testTypeAliasesAndTypeAssertions(): void
    {
        $code = <<<'TS'
        type Result<T> = T | null;
        const value = <string>getValue();
        TS;

        $this->assertSemanticTokens(
            $code,
            [
                ['type', Scope::KeywordDeclaration],
                ['Result', Scope::TypeDefinition],
                ['<', Scope::Operator],
                ['T', Scope::TypeReference],
                ['>', Scope::Operator],
                ['=', Scope::Operator],
                ['T', Scope::TypeReference],
                ['|', Scope::Operator],
                ['null', Scope::Null],
                [';', Scope::Punctuation],
                ['const', Scope::Keyword],
                ['value', Scope::Variable],
                ['=', Scope::Operator],
                ['<', Scope::Operator],
                ['string', Scope::BuiltInType],
                ['>', Scope::Operator],
                ['getValue', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testGenericsDoNotTriggerTypeAssertion(): void
    {
        $tokens = $this->tokensFrom('const result = identity<T>(value);');

        self::assertFalse($this->hasScope($tokens, Scope::Meta));

        $typeParameter = $this->findToken($tokens, 'T');
        self::assertNotNull($typeParameter);
        self::assertSame(Scope::TypeReference, $typeParameter->getScope());
    }

    public function testModuleAndNamespaceIdentifiersReceiveNamespaceScope(): void
    {
        $tokens = $this->tokensFrom('module App { namespace Core {} }');

        $moduleIdentifier = $this->findToken($tokens, 'App');
        $namespaceIdentifier = $this->findToken($tokens, 'Core');

        self::assertNotNull($moduleIdentifier);
        self::assertSame(Scope::NamespaceName, $moduleIdentifier->getScope());
        self::assertNotNull($namespaceIdentifier);
        self::assertSame(Scope::NamespaceName, $namespaceIdentifier->getScope());
    }

    public function testTypeAnnotationStateResetsBetweenStatements(): void
    {
        $tokens = $this->tokensFrom('let first: string; let second = first;');

        $builtIn = $this->findToken($tokens, 'string');
        $secondIdentifier = $this->findToken($tokens, 'second');

        self::assertNotNull($builtIn);
        self::assertSame(Scope::BuiltInType, $builtIn->getScope());
        self::assertNotNull($secondIdentifier);
        self::assertSame(Scope::Variable, $secondIdentifier->getScope());
    }

    public function testHeritageClausesMarkTypeReferences(): void
    {
        $tokens = $this->tokensFrom('class Store extends Base implements Repository {}');

        $extendsKeyword = $this->findToken($tokens, 'extends');
        $implementsKeyword = $this->findToken($tokens, 'implements');
        $baseType = $this->findToken($tokens, 'Base');
        $repositoryType = $this->findToken($tokens, 'Repository');

        self::assertNotNull($extendsKeyword);
        self::assertSame(Scope::Keyword, $extendsKeyword->getScope());
        self::assertNotNull($implementsKeyword);
        self::assertSame(Scope::Keyword, $implementsKeyword->getScope());
        self::assertNotNull($baseType);
        self::assertSame(Scope::TypeReference, $baseType->getScope());
        self::assertNotNull($repositoryType);
        self::assertSame(Scope::TypeReference, $repositoryType->getScope());
    }

    public function testAsKeywordMarksTypeAnnotationsForBuiltInTypes(): void
    {
        $tokens = $this->tokensFrom('const amount = value as number;');

        $asKeyword = $this->findToken($tokens, 'as');
        $numberType = $this->findToken($tokens, 'number');

        self::assertNotNull($asKeyword);
        self::assertSame(Scope::Keyword, $asKeyword->getScope());
        self::assertNotNull($numberType);
        self::assertSame(Scope::BuiltInType, $numberType->getScope());
    }

    /**
     * @param list<array{string, Scope}> $expected
     */
    #[DataProvider('provideIdentifiersAfterComma')]
    public function testIdentifiersAfterCommaKeepTheirExpressionScope(string $code, array $expected): void
    {
        $this->assertSemanticTokens($code, $expected);
    }

    /**
     * @return iterable<string, array{string, list<array{string, Scope}>}>
     */
    public static function provideIdentifiersAfterComma(): iterable
    {
        yield 'array destructuring and call arguments' => [
            'const [first, second] = call(a, b);',
            [
                ['const', Scope::Keyword],
                ['[', Scope::Punctuation],
                ['first', Scope::Variable],
                [',', Scope::Punctuation],
                ['second', Scope::Variable],
                [']', Scope::Punctuation],
                ['=', Scope::Operator],
                ['call', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                ['a', Scope::Variable],
                [',', Scope::Punctuation],
                ['b', Scope::Variable],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        ];

        yield 'object shorthand' => [
            'const point = { x, y };',
            [
                ['const', Scope::Keyword],
                ['point', Scope::Variable],
                ['=', Scope::Operator],
                ['{', Scope::Punctuation],
                ['x', Scope::Variable],
                [',', Scope::Punctuation],
                ['y', Scope::Variable],
                ['}', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        ];

        yield 'enum members' => [
            'enum Mode { Light, Dark }',
            [
                ['enum', Scope::KeywordDeclaration],
                ['Mode', Scope::TypeDefinition],
                ['{', Scope::Punctuation],
                ['Light', Scope::Variable],
                [',', Scope::Punctuation],
                ['Dark', Scope::Variable],
                ['}', Scope::Punctuation],
            ],
        ];

        yield 'named imports' => [
            "import { A, B } from 'mod';",
            [
                ['import', Scope::Keyword],
                ['{', Scope::Punctuation],
                ['A', Scope::Variable],
                [',', Scope::Punctuation],
                ['B', Scope::Variable],
                ['}', Scope::Punctuation],
                ['from', Scope::Keyword],
                ["'mod'", Scope::String],
                [';', Scope::Punctuation],
            ],
        ];

        yield 'comparisons are not type arguments' => [
            'x = a < b, y = c > d;',
            [
                ['x', Scope::Variable],
                ['=', Scope::Operator],
                ['a', Scope::Variable],
                ['<', Scope::Operator],
                ['b', Scope::Variable],
                [',', Scope::Punctuation],
                ['y', Scope::Variable],
                ['=', Scope::Operator],
                ['c', Scope::Variable],
                ['>', Scope::Operator],
                ['d', Scope::Variable],
                [';', Scope::Punctuation],
            ],
        ];

        yield 'logical expression between angle brackets' => [
            'if (a < b && c > d) {}',
            [
                ['if', Scope::Keyword],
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
            ],
        ];
    }

    /**
     * @param list<array{string, Scope}> $expected
     */
    #[DataProvider('provideTypeArgumentLists')]
    public function testTypesAfterCommaInsideTypeListsStayTypes(string $code, array $expected): void
    {
        $this->assertSemanticTokens($code, $expected);
    }

    /**
     * @return iterable<string, array{string, list<array{string, Scope}>}>
     */
    public static function provideTypeArgumentLists(): iterable
    {
        yield 'type arguments in an annotation' => [
            'let m: Map<string, number>;',
            [
                ['let', Scope::Keyword],
                ['m', Scope::Variable],
                [':', Scope::Punctuation],
                ['Map', Scope::TypeReference],
                ['<', Scope::Operator],
                ['string', Scope::BuiltInType],
                [',', Scope::Punctuation],
                ['number', Scope::BuiltInType],
                ['>', Scope::Operator],
                [';', Scope::Punctuation],
            ],
        ];

        yield 'generic call' => [
            'foo<T, U>(x, y);',
            [
                ['foo', Scope::Variable],
                ['<', Scope::Operator],
                ['T', Scope::TypeReference],
                [',', Scope::Punctuation],
                ['U', Scope::TypeReference],
                ['>', Scope::Operator],
                ['(', Scope::Punctuation],
                ['x', Scope::Variable],
                [',', Scope::Punctuation],
                ['y', Scope::Variable],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        ];

        yield 'generic instantiation' => [
            'const s = new Map<string, Item>();',
            [
                ['const', Scope::Keyword],
                ['s', Scope::Variable],
                ['=', Scope::Operator],
                ['new', Scope::Keyword],
                ['Map', Scope::TypeReference],
                ['<', Scope::Operator],
                ['string', Scope::BuiltInType],
                [',', Scope::Punctuation],
                ['Item', Scope::TypeReference],
                ['>', Scope::Operator],
                ['(', Scope::Punctuation],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        ];

        yield 'type parameters with a constraint' => [
            'class A<T, U extends B> {}',
            [
                ['class', Scope::KeywordDeclaration],
                ['A', Scope::TypeDefinition],
                ['<', Scope::Operator],
                ['T', Scope::TypeReference],
                [',', Scope::Punctuation],
                ['U', Scope::TypeReference],
                ['extends', Scope::Keyword],
                ['B', Scope::TypeReference],
                ['>', Scope::Operator],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        ];

        yield 'nested type arguments closed by a single operator' => [
            'let p: Promise<Array<string>>; let q = r;',
            [
                ['let', Scope::Keyword],
                ['p', Scope::Variable],
                [':', Scope::Punctuation],
                ['Promise', Scope::TypeReference],
                ['<', Scope::Operator],
                ['Array', Scope::TypeReference],
                ['<', Scope::Operator],
                ['string', Scope::BuiltInType],
                ['>>', Scope::Operator],
                [';', Scope::Punctuation],
                ['let', Scope::Keyword],
                ['q', Scope::Variable],
                ['=', Scope::Operator],
                ['r', Scope::Variable],
                [';', Scope::Punctuation],
            ],
        ];

        yield 'tuple type' => [
            'let t: [string, number] = [a, b];',
            [
                ['let', Scope::Keyword],
                ['t', Scope::Variable],
                [':', Scope::Punctuation],
                ['[', Scope::Punctuation],
                ['string', Scope::BuiltInType],
                [',', Scope::Punctuation],
                ['number', Scope::BuiltInType],
                [']', Scope::Punctuation],
                ['=', Scope::Operator],
                ['[', Scope::Punctuation],
                ['a', Scope::Variable],
                [',', Scope::Punctuation],
                ['b', Scope::Variable],
                [']', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        ];

        yield 'heritage clause' => [
            'class C implements A, B {}',
            [
                ['class', Scope::KeywordDeclaration],
                ['C', Scope::TypeDefinition],
                ['implements', Scope::Keyword],
                ['A', Scope::TypeReference],
                [',', Scope::Punctuation],
                ['B', Scope::TypeReference],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        ];
    }

    public function testGenericCallAcceptsATaggedTemplate(): void
    {
        $tokens = $this->tokensFrom('const Button = styled<Props>`color: red;`;');

        self::assertSame(Scope::TypeReference, $this->findToken($tokens, 'Props')?->getScope());
    }

    public function testGenericCallArgumentsWithNestedTypes(): void
    {
        $tokens = $this->tokensFrom('foo<Array<T>>(x); bar<() => void> (y); baz<{ id: number }>(z);');

        self::assertSame(Scope::TypeReference, $this->findToken($tokens, 'T')?->getScope());
        self::assertSame(Scope::Variable, $this->findToken($tokens, 'x')?->getScope());
        self::assertSame(Scope::Variable, $this->findToken($tokens, 'y')?->getScope());
        self::assertSame(Scope::Variable, $this->findToken($tokens, 'id')?->getScope());
        self::assertSame(Scope::BuiltInType, $this->findToken($tokens, 'number')?->getScope());
        self::assertSame(Scope::Variable, $this->findToken($tokens, 'z')?->getScope());
    }

    public function testUnclosedTypeArgumentListEndsAtSemicolon(): void
    {
        $tokens = $this->tokensFrom('let x: Foo<T; y, z');

        self::assertSame(Scope::Variable, $this->findToken($tokens, 'z')?->getScope());
    }

    public function testComparisonsWithoutCallArgumentsAreNotTypeArguments(): void
    {
        $tokens = $this->tokensFrom('const r = a<b; const s = a<b>c; const u = a<b&&c>(d); const t = a<b');

        self::assertSame(Scope::Variable, $this->findToken($tokens, 'b')?->getScope());
        self::assertSame(Scope::Variable, $this->findToken($tokens, 'b', 2)?->getScope());
        self::assertSame(Scope::Variable, $this->findToken($tokens, 'c')?->getScope());
        self::assertSame(Scope::Variable, $this->findToken($tokens, 'b', 3)?->getScope());
        self::assertSame(Scope::Variable, $this->findToken($tokens, 'c', 2)?->getScope());
        self::assertSame(Scope::Variable, $this->findToken($tokens, 'b', 4)?->getScope());
    }

    public function testFunctionDeclarationNamesAreDefinitions(): void
    {
        $this->assertSemanticTokens(
            'function greet(name: string) {} async function* gen<T>() {} greet(name);',
            [
                ['function', Scope::Keyword],
                ['greet', Scope::FunctionDefinition],
                ['(', Scope::Punctuation],
                ['name', Scope::Variable],
                [':', Scope::Punctuation],
                ['string', Scope::BuiltInType],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['async', Scope::Keyword],
                ['function', Scope::Keyword],
                ['*', Scope::Operator],
                ['gen', Scope::FunctionDefinition],
                ['<', Scope::Operator],
                ['T', Scope::TypeReference],
                ['>', Scope::Operator],
                ['(', Scope::Punctuation],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['greet', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                ['name', Scope::Variable],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testAnonymousFunctionDoesNotDefineTheNextIdentifier(): void
    {
        $this->assertSemanticTokens(
            'const f = function (a, b) {};',
            [
                ['const', Scope::Keyword],
                ['f', Scope::FunctionDefinition],
                ['=', Scope::Operator],
                ['function', Scope::Keyword],
                ['(', Scope::Punctuation],
                ['a', Scope::Variable],
                [',', Scope::Punctuation],
                ['b', Scope::Variable],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testObjectLiteralValuesAreExpressions(): void
    {
        $this->assertSemanticTokens(
            'const user = { active: true, admin: false, parent: null, child: undefined };',
            [
                ['const', Scope::Keyword],
                ['user', Scope::Variable],
                ['=', Scope::Operator],
                ['{', Scope::Punctuation],
                ['active', Scope::Variable],
                [':', Scope::Operator],
                ['true', Scope::Boolean],
                [',', Scope::Punctuation],
                ['admin', Scope::Variable],
                [':', Scope::Operator],
                ['false', Scope::Boolean],
                [',', Scope::Punctuation],
                ['parent', Scope::Variable],
                [':', Scope::Operator],
                ['null', Scope::Null],
                [',', Scope::Punctuation],
                ['child', Scope::Variable],
                [':', Scope::Operator],
                ['undefined', Scope::Null],
                ['}', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testLiteralTypesInAnnotationsKeepLiteralScopes(): void
    {
        $this->assertSemanticTokens(
            'let flag: true | null = false;',
            [
                ['let', Scope::Keyword],
                ['flag', Scope::Variable],
                [':', Scope::Punctuation],
                ['true', Scope::Boolean],
                ['|', Scope::Operator],
                ['null', Scope::Null],
                ['=', Scope::Operator],
                ['false', Scope::Boolean],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testConditionalExpressionColonIsNotAnAnnotation(): void
    {
        $this->assertSemanticTokens(
            'const v = c ? a : b;',
            [
                ['const', Scope::Keyword],
                ['v', Scope::Variable],
                ['=', Scope::Operator],
                ['c', Scope::Variable],
                ['?', Scope::Operator],
                ['a', Scope::Variable],
                [':', Scope::Operator],
                ['b', Scope::Variable],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testOptionalParametersAreNotConditionals(): void
    {
        $tokens = $this->tokensFrom('function f(a?: string, b?) {}');

        self::assertSame(Scope::Punctuation, $this->findToken($tokens, ':')?->getScope());
        self::assertSame(Scope::BuiltInType, $this->findToken($tokens, 'string')?->getScope());
        self::assertSame(Scope::Variable, $this->findToken($tokens, 'b')?->getScope());
    }

    public function testReturnTypeEndsAtTheFunctionBody(): void
    {
        $this->assertSemanticTokens(
            'function sum(a: number, b: number): number { return a + b; }',
            [
                ['function', Scope::Keyword],
                ['sum', Scope::FunctionDefinition],
                ['(', Scope::Punctuation],
                ['a', Scope::Variable],
                [':', Scope::Punctuation],
                ['number', Scope::BuiltInType],
                [',', Scope::Punctuation],
                ['b', Scope::Variable],
                [':', Scope::Punctuation],
                ['number', Scope::BuiltInType],
                [')', Scope::Punctuation],
                [':', Scope::Punctuation],
                ['number', Scope::BuiltInType],
                ['{', Scope::Punctuation],
                ['return', Scope::Keyword],
                ['a', Scope::Variable],
                ['+', Scope::Operator],
                ['b', Scope::Variable],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testArrowFunctionReturnTypeEndsAtTheArrow(): void
    {
        $tokens = $this->tokensFrom('const double = (x: number): number => x * 2;');

        self::assertSame(Scope::Variable, $this->findToken($tokens, 'x', 2)?->getScope());
    }

    public function testFunctionTypeParametersAreNotTypes(): void
    {
        $this->assertSemanticTokens(
            'type Fn = (item: T, index: number) => U;',
            [
                ['type', Scope::KeywordDeclaration],
                ['Fn', Scope::TypeDefinition],
                ['=', Scope::Operator],
                ['(', Scope::Punctuation],
                ['item', Scope::Variable],
                [':', Scope::Punctuation],
                ['T', Scope::TypeReference],
                [',', Scope::Punctuation],
                ['index', Scope::Variable],
                [':', Scope::Punctuation],
                ['number', Scope::BuiltInType],
                [')', Scope::Punctuation],
                ['=>', Scope::Operator],
                ['U', Scope::TypeReference],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testTypeLiteralMembersAndObjectLiteralKeys(): void
    {
        $this->assertSemanticTokens(
            'let p: { name: string, age: number } = { name: n, age: a };',
            [
                ['let', Scope::Keyword],
                ['p', Scope::Variable],
                [':', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['name', Scope::Variable],
                [':', Scope::Punctuation],
                ['string', Scope::BuiltInType],
                [',', Scope::Punctuation],
                ['age', Scope::Variable],
                [':', Scope::Punctuation],
                ['number', Scope::BuiltInType],
                ['}', Scope::Punctuation],
                ['=', Scope::Operator],
                ['{', Scope::Punctuation],
                ['name', Scope::Variable],
                [':', Scope::Operator],
                ['n', Scope::Variable],
                [',', Scope::Punctuation],
                ['age', Scope::Variable],
                [':', Scope::Operator],
                ['a', Scope::Variable],
                ['}', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testMappedTypeKeyIsAType(): void
    {
        $this->assertSemanticTokens(
            'type R<T> = { readonly [P in keyof T]?: T[P] };',
            [
                ['type', Scope::KeywordDeclaration],
                ['R', Scope::TypeDefinition],
                ['<', Scope::Operator],
                ['T', Scope::TypeReference],
                ['>', Scope::Operator],
                ['=', Scope::Operator],
                ['{', Scope::Punctuation],
                ['readonly', Scope::Keyword],
                ['[', Scope::Punctuation],
                ['P', Scope::TypeReference],
                ['in', Scope::Keyword],
                ['keyof', Scope::Keyword],
                ['T', Scope::TypeReference],
                [']', Scope::Punctuation],
                ['?', Scope::Operator],
                [':', Scope::Punctuation],
                ['T', Scope::TypeReference],
                ['[', Scope::Punctuation],
                ['P', Scope::TypeReference],
                [']', Scope::Punctuation],
                ['}', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testObjectMethodReturnTypeIsAnAnnotation(): void
    {
        $tokens = $this->tokensFrom('const o = { greet(name: string): string { return name; } };');

        self::assertSame(Scope::Punctuation, $this->findToken($tokens, ':', 2)?->getScope());
        self::assertSame(Scope::BuiltInType, $this->findToken($tokens, 'string', 2)?->getScope());
        self::assertSame(Scope::Variable, $this->findToken($tokens, 'name', 2)?->getScope());
    }

    public function testBlockAfterCaseLabelKeepsAnnotations(): void
    {
        $tokens = $this->tokensFrom('switch (k) { case 1: { const a: string = b; } }');

        self::assertSame(Scope::Operator, $this->findToken($tokens, ':')?->getScope());
        self::assertSame(Scope::Punctuation, $this->findToken($tokens, ':', 2)?->getScope());
        self::assertSame(Scope::BuiltInType, $this->findToken($tokens, 'string')?->getScope());
        self::assertSame(Scope::Variable, $this->findToken($tokens, 'b')?->getScope());
    }

    public function testBracketsAtTheStartOfTheSource(): void
    {
        self::assertSame(Scope::Variable, $this->findToken($this->tokensFrom('{ a, b }'), 'b')?->getScope());
        self::assertSame(Scope::Variable, $this->findToken($this->tokensFrom('< 1, b'), 'b')?->getScope());
    }

    public function testParserStateDoesNotLeakBetweenParses(): void
    {
        $language = new TypeScriptLanguage();
        $language->parse('let m: Map<string, (a: T');

        $tokens = $language->parse('x, y')->getTokens();

        self::assertSame(Scope::Variable, $this->findToken($tokens, 'y')?->getScope());
    }

    /**
     * @return list<ParsedToken>
     */
    private function tokensFrom(string $code): array
    {
        return $this->parseCode($code)->getTokens();
    }

    /**
     * @param list<ParsedToken> $tokens
     */
    private function findToken(array $tokens, string $text, int $occurrence = 1): ?ParsedToken
    {
        $count = 0;
        foreach ($tokens as $token) {
            if ($token->getText() !== $text) {
                continue;
            }

            ++$count;
            if ($count === $occurrence) {
                return $token;
            }
        }

        return null;
    }

    /**
     * @param list<ParsedToken> $tokens
     */
    private function hasScope(array $tokens, Scope $scope): bool
    {
        foreach ($tokens as $token) {
            if ($token->getScope() === $scope) {
                return true;
            }
        }

        return false;
    }
}
