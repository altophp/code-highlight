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

use Alto\Code\Highlight\CodeParser;
use Alto\Code\Highlight\Highlighter;
use Alto\Code\Highlight\Language\KotlinLanguage;
use Alto\Code\Highlight\Language\LanguageInterface;
use Alto\Code\Highlight\Scope;
use Alto\Code\Highlight\Theme\AltoTheme;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(KotlinLanguage::class)]
final class KotlinLanguageSemanticTest extends SemanticLanguageTestCase
{
    protected function createLanguage(): LanguageInterface
    {
        return new KotlinLanguage();
    }

    public function testIdentifier(): void
    {
        self::assertSame('kotlin', (new KotlinLanguage())->getIdentifier());
    }

    public function testDataClassDeclaration(): void
    {
        $this->assertSemanticTokens('data class User(val name: String) : Base()', [
            ['data', Scope::StorageModifier],
            ['class', Scope::KeywordDeclaration],
            ['User', Scope::TypeDefinition],
            ['(', Scope::Punctuation],
            ['val', Scope::KeywordDeclaration],
            ['name', Scope::VariableProperty],
            [':', Scope::Punctuation],
            ['String', Scope::BuiltInType],
            [')', Scope::Punctuation],
            [':', Scope::Punctuation],
            ['Base', Scope::TypeReference],
            ['(', Scope::Punctuation],
            [')', Scope::Punctuation],
        ]);
    }

    public function testFunctionDeclarationAndCalls(): void
    {
        $this->assertSemanticTokens('fun greet(name: String) = println(name.trim())', [
            ['fun', Scope::KeywordDeclaration],
            ['greet', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            ['name', Scope::VariableParameter],
            [':', Scope::Punctuation],
            ['String', Scope::BuiltInType],
            [')', Scope::Punctuation],
            ['=', Scope::Operator],
            ['println', Scope::FunctionBuiltin],
            ['(', Scope::Punctuation],
            ['name', Scope::Variable],
            ['.', Scope::Punctuation],
            ['trim', Scope::FunctionCall],
            ['(', Scope::Punctuation],
            [')', Scope::Punctuation],
            [')', Scope::Punctuation],
        ]);
    }

    public function testStringTemplatesExposeEmbeddedExpressions(): void
    {
        $this->assertSemanticTokens('"Hi $name, ${user.age + 1}"', [
            ['"Hi ', Scope::String],
            ['$', Scope::StringTemplateExpression],
            ['name', Scope::Variable],
            [', ', Scope::String],
            ['${', Scope::StringTemplateExpression],
            ['user', Scope::Variable],
            ['.', Scope::Punctuation],
            ['age', Scope::VariableProperty],
            ['+', Scope::Operator],
            ['1', Scope::Number],
            ['}', Scope::StringTemplateExpression],
            ['"', Scope::String],
        ]);
    }

    public function testNestedTemplatesAndRawStrings(): void
    {
        $this->assertSemanticTokens('"""a ${"b $c"}"""', [
            ['"""a ', Scope::String],
            ['${', Scope::StringTemplateExpression],
            ['"b ', Scope::String],
            ['$', Scope::StringTemplateExpression],
            ['c', Scope::Variable],
            ['"', Scope::String],
            ['}', Scope::StringTemplateExpression],
            ['"""', Scope::String],
        ]);
    }

    public function testAnnotationsAndKDoc(): void
    {
        $this->assertSemanticTokens("/** Doc. */\n@JvmStatic @get:JvmName(\"n\")", [
            ['/** Doc. */', Scope::CommentDocblock],
            ['@JvmStatic', Scope::AttributeName],
            ['@get:JvmName', Scope::AttributeName],
            ['(', Scope::Punctuation],
            ['"n"', Scope::String],
            [')', Scope::Punctuation],
        ]);
    }

    public function testParsedStreamPreservesSource(): void
    {
        $code = "package a.b\n\nfun main() {\n    val s = \"\${listOf(1).map { it * 2 }}\"\n}\n";

        self::assertSame($code, $this->parseCode($code)->toString());
    }

    #[DataProvider('aliasProvider')]
    public function testAliasesResolveThroughCodeParser(string $alias): void
    {
        $stream = (new CodeParser())->parse('val answer = 42', $alias);

        self::assertSame('val answer = 42', $stream->toString());
        self::assertSame(Scope::KeywordDeclaration, $stream->getTokens()[0]->getScope());
    }

    #[DataProvider('aliasProvider')]
    public function testAliasesRenderWithTheKotlinLanguageClass(string $alias): void
    {
        $html = (new Highlighter(new AltoTheme()))->highlight('fun f() = 1', $alias);

        self::assertStringContainsString('<pre class="alto-highlight language-kotlin">', $html);
        self::assertStringContainsString('<span class="alto-function">f</span>', $html);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function aliasProvider(): iterable
    {
        yield 'identifier' => ['kotlin'];
        yield 'kt' => ['kt'];
        yield 'kts' => ['kts'];
        yield 'uppercase with spaces' => [' KT '];
    }
}
