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

use Alto\Code\Highlight\Language\Java\JavaLexer;
use Alto\Code\Highlight\Language\Java\JavaSemanticParser;
use Alto\Code\Highlight\Language\JavaLanguage;
use Alto\Code\Highlight\Language\LanguageInterface;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(JavaLanguage::class)]
#[CoversClass(JavaLexer::class)]
#[CoversClass(JavaSemanticParser::class)]
final class JavaLanguageSemanticTest extends SemanticLanguageTestCase
{
    protected function createLanguage(): LanguageInterface
    {
        return new JavaLanguage();
    }

    public function testRecordComponentsAreParametersWithTypes(): void
    {
        $this->assertSemanticTokens(
            'record User(String name, boolean active) {}',
            [
                ['record', Scope::KeywordDeclaration],
                ['User', Scope::TypeDefinition],
                ['(', Scope::Punctuation],
                ['String', Scope::TypeReference],
                ['name', Scope::VariableParameter],
                [',', Scope::Punctuation],
                ['boolean', Scope::BuiltInType],
                ['active', Scope::VariableParameter],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testGenericRecordDefinesTypeParametersAndReferencesThemInComponents(): void
    {
        $this->assertSemanticTokens(
            'record Pair<A, B extends Comparable<B>>(A first, B second) {}',
            [
                ['record', Scope::KeywordDeclaration],
                ['Pair', Scope::TypeDefinition],
                ['<', Scope::Operator],
                ['A', Scope::TypeDefinition],
                [',', Scope::Punctuation],
                ['B', Scope::TypeDefinition],
                ['extends', Scope::KeywordDeclaration],
                ['Comparable', Scope::TypeReference],
                ['<', Scope::Operator],
                ['B', Scope::TypeReference],
                ['>>', Scope::Operator],
                ['(', Scope::Punctuation],
                ['A', Scope::TypeReference],
                ['first', Scope::VariableParameter],
                [',', Scope::Punctuation],
                ['B', Scope::TypeReference],
                ['second', Scope::VariableParameter],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testGenericArrayAndVarargsComponentTypes(): void
    {
        $this->assertSemanticTokens(
            'record Index(Map<String, List<Integer>> entries, int[] sizes, String... tags) {}',
            [
                ['record', Scope::KeywordDeclaration],
                ['Index', Scope::TypeDefinition],
                ['(', Scope::Punctuation],
                ['Map', Scope::TypeReference],
                ['<', Scope::Operator],
                ['String', Scope::TypeReference],
                [',', Scope::Punctuation],
                ['List', Scope::TypeReference],
                ['<', Scope::Operator],
                ['Integer', Scope::TypeReference],
                ['>>', Scope::Operator],
                ['entries', Scope::VariableParameter],
                [',', Scope::Punctuation],
                ['int', Scope::BuiltInType],
                ['[', Scope::Punctuation],
                [']', Scope::Punctuation],
                ['sizes', Scope::VariableParameter],
                [',', Scope::Punctuation],
                ['String', Scope::TypeReference],
                ['.', Scope::Punctuation],
                ['.', Scope::Punctuation],
                ['.', Scope::Punctuation],
                ['tags', Scope::VariableParameter],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testAnnotatedComponents(): void
    {
        $this->assertSemanticTokens(
            'record Account(@NotNull @javax.annotation.Nonnull String id, @Size(max = 10) /* code */ String code) {}',
            [
                ['record', Scope::KeywordDeclaration],
                ['Account', Scope::TypeDefinition],
                ['(', Scope::Punctuation],
                ['@NotNull', Scope::AttributeName],
                ['@javax', Scope::AttributeName],
                ['.', Scope::Punctuation],
                ['annotation', Scope::AttributeName],
                ['.', Scope::Punctuation],
                ['Nonnull', Scope::AttributeName],
                ['String', Scope::TypeReference],
                ['id', Scope::VariableParameter],
                [',', Scope::Punctuation],
                ['@Size', Scope::AttributeName],
                ['(', Scope::Punctuation],
                ['max', Scope::Variable],
                ['=', Scope::Operator],
                ['10', Scope::Number],
                [')', Scope::Punctuation],
                ['/* code */', Scope::Comment],
                ['String', Scope::TypeReference],
                ['code', Scope::VariableParameter],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testAnnotationArrayArgumentDoesNotOpenABody(): void
    {
        $this->assertSemanticTokens(
            'record R(@SuppressWarnings({"a"}) int x) {}',
            [
                ['record', Scope::KeywordDeclaration],
                ['R', Scope::TypeDefinition],
                ['(', Scope::Punctuation],
                ['@SuppressWarnings', Scope::AttributeName],
                ['(', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['"a"', Scope::String],
                ['}', Scope::Punctuation],
                [')', Scope::Punctuation],
                ['int', Scope::BuiltInType],
                ['x', Scope::VariableParameter],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testRecordImplementingInterfacesWithCompactConstructorAndMethod(): void
    {
        $this->assertSemanticTokens(
            "record Range(int lo, int hi) implements Serializable {\n"
            . "    Range {\n"
            . "        if (lo > hi) throw new IllegalArgumentException();\n"
            . "    }\n"
            . "    int length() { return hi - lo; }\n"
            . '}',
            [
                ['record', Scope::KeywordDeclaration],
                ['Range', Scope::TypeDefinition],
                ['(', Scope::Punctuation],
                ['int', Scope::BuiltInType],
                ['lo', Scope::VariableParameter],
                [',', Scope::Punctuation],
                ['int', Scope::BuiltInType],
                ['hi', Scope::VariableParameter],
                [')', Scope::Punctuation],
                ['implements', Scope::KeywordDeclaration],
                ['Serializable', Scope::TypeReference],
                ['{', Scope::Punctuation],
                ['Range', Scope::FunctionDefinition],
                ['{', Scope::Punctuation],
                ['if', Scope::KeywordControl],
                ['(', Scope::Punctuation],
                ['lo', Scope::Variable],
                ['>', Scope::Operator],
                ['hi', Scope::Variable],
                [')', Scope::Punctuation],
                ['throw', Scope::KeywordControl],
                ['new', Scope::KeywordControl],
                ['IllegalArgumentException', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['int', Scope::BuiltInType],
                ['length', Scope::FunctionDefinition],
                ['(', Scope::Punctuation],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['return', Scope::KeywordControl],
                ['hi', Scope::Variable],
                ['-', Scope::Operator],
                ['lo', Scope::Variable],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testNestedRecordWithCompactConstructor(): void
    {
        $this->assertSemanticTokens(
            'class Outer { record Point(int x, int y) { Point { check(x); } } Point origin; }',
            [
                ['class', Scope::KeywordDeclaration],
                ['Outer', Scope::TypeDefinition],
                ['{', Scope::Punctuation],
                ['record', Scope::KeywordDeclaration],
                ['Point', Scope::TypeDefinition],
                ['(', Scope::Punctuation],
                ['int', Scope::BuiltInType],
                ['x', Scope::VariableParameter],
                [',', Scope::Punctuation],
                ['int', Scope::BuiltInType],
                ['y', Scope::VariableParameter],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['Point', Scope::FunctionDefinition],
                ['{', Scope::Punctuation],
                ['check', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                ['x', Scope::Variable],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['Point', Scope::Variable],
                ['origin', Scope::Variable],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testIdentifierFollowedByBraceOutsideARecordIsNotAConstructor(): void
    {
        $this->assertSemanticTokens(
            'enum Op { PLUS { } }',
            [
                ['enum', Scope::KeywordDeclaration],
                ['Op', Scope::TypeDefinition],
                ['{', Scope::Punctuation],
                ['PLUS', Scope::Variable],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testMethodParametersAreUnchanged(): void
    {
        $this->assertSemanticTokens(
            'class A { void m(String name) {} }',
            [
                ['class', Scope::KeywordDeclaration],
                ['A', Scope::TypeDefinition],
                ['{', Scope::Punctuation],
                ['void', Scope::BuiltInType],
                ['m', Scope::FunctionDefinition],
                ['(', Scope::Punctuation],
                ['String', Scope::TypeReference],
                ['name', Scope::Variable],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testRecordUsedAsAnIdentifierDoesNotOpenAHeader(): void
    {
        $scopes = [];
        foreach ($this->parseCode('record.save(x); record = load(y);')->getTokens() as $token) {
            $scopes[$token->getText()] = $token->getScope();
        }

        self::assertNotSame(Scope::VariableParameter, $scopes['x']);
        self::assertNotSame(Scope::VariableParameter, $scopes['y']);
    }

    public function testRecordWithoutHeaderDoesNotOpenAHeader(): void
    {
        $this->assertSemanticTokens(
            'record R extends Base {}',
            [
                ['record', Scope::KeywordDeclaration],
                ['R', Scope::TypeDefinition],
                ['extends', Scope::KeywordDeclaration],
                ['Base', Scope::Variable],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testHeaderClosedBySemicolonDoesNotMarkTheNextBlockAsARecordBody(): void
    {
        $this->assertSemanticTokens(
            'record R(int x); class C { R { } }',
            [
                ['record', Scope::KeywordDeclaration],
                ['R', Scope::TypeDefinition],
                ['(', Scope::Punctuation],
                ['int', Scope::BuiltInType],
                ['x', Scope::VariableParameter],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['class', Scope::KeywordDeclaration],
                ['C', Scope::TypeDefinition],
                ['{', Scope::Punctuation],
                ['R', Scope::Variable],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testHeaderCutAtEndOfInput(): void
    {
        $this->assertSemanticTokens(
            'record R(int x',
            [
                ['record', Scope::KeywordDeclaration],
                ['R', Scope::TypeDefinition],
                ['(', Scope::Punctuation],
                ['int', Scope::BuiltInType],
                ['x', Scope::TypeReference],
            ],
        );
    }

    public function testUnterminatedHeaderRecoversAtTheBody(): void
    {
        $this->assertSemanticTokens(
            'record R(int x { int y; }',
            [
                ['record', Scope::KeywordDeclaration],
                ['R', Scope::TypeDefinition],
                ['(', Scope::Punctuation],
                ['int', Scope::BuiltInType],
                ['x', Scope::TypeReference],
                ['{', Scope::Punctuation],
                ['int', Scope::BuiltInType],
                ['y', Scope::Variable],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testUnterminatedTypeParametersRecoverAtTheBody(): void
    {
        $this->assertSemanticTokens(
            'record R<T { }',
            [
                ['record', Scope::KeywordDeclaration],
                ['R', Scope::TypeDefinition],
                ['<', Scope::Operator],
                ['T', Scope::TypeDefinition],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    #[DataProvider('fixtureProvider')]
    public function testFixtureRoundTrip(string $path): void
    {
        $code = (string) file_get_contents($path);
        $text = implode('', array_map(
            static fn(ParsedToken $token): string => $token->getText(),
            $this->parseCode($code)->getTokens(),
        ));

        self::assertSame($code, $text);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function fixtureProvider(): iterable
    {
        foreach (glob(dirname(__DIR__, 2) . '/Language/java/*.java') ?: [] as $path) {
            yield basename($path) => [$path];
        }
    }
}
