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

use Alto\Code\Highlight\Language\CSharp\CSharpLexer;
use Alto\Code\Highlight\Language\CSharp\CSharpSemanticParser;
use Alto\Code\Highlight\Language\CSharpLanguage;
use Alto\Code\Highlight\Language\LanguageInterface;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(CSharpLanguage::class)]
#[CoversClass(CSharpLexer::class)]
#[CoversClass(CSharpSemanticParser::class)]
final class CSharpLanguageSemanticTest extends SemanticLanguageTestCase
{
    private const string ROOT = __DIR__ . '/../../..';

    protected function createLanguage(): LanguageInterface
    {
        return new CSharpLanguage();
    }

    #[DataProvider('provideSourceInputs')]
    public function testTokenTextsRebuildTheInput(string $path): void
    {
        $source = file_get_contents(self::ROOT . '/' . $path);
        self::assertIsString($source);

        self::assertSame($source, $this->parseCode($source)->toString());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideSourceInputs(): array
    {
        $inputs = ['examples/languages/csharp.cs' => ['examples/languages/csharp.cs']];

        foreach (glob(self::ROOT . '/tests/Language/csharp/*.cs') ?: [] as $file) {
            $path = 'tests/Language/csharp/' . basename($file);
            $inputs[$path] = [$path];
        }

        return $inputs;
    }

    /**
     * @return iterable<string, array{string, Scope}>
     */
    public static function provideStringLiterals(): iterable
    {
        yield 'regular' => ['"Hello \"world\""', Scope::String];
        yield 'verbatim' => ['@"C:\Path\To\""File"""', Scope::String];
        yield 'interpolated' => ['$"Value: {value}"', Scope::StringInterpolated];
        yield 'verbatim interpolated, @ first' => ['@$"Path: {path}"', Scope::StringInterpolated];
        yield 'verbatim interpolated, $ first' => ['$@"Alt: ""{alt}"""', Scope::StringInterpolated];
        yield 'escaped braces' => ['$"{{literal}} {value} }}"', Scope::StringInterpolated];
        yield 'format specifier' => ['$"{price:N2}"', Scope::StringInterpolated];
        yield 'braces in a hole' => ['$"{new { A = "}" }.A}"', Scope::StringInterpolated];
        yield 'nested string in a hole' => ['$"{(ok ? "yes" : "no")}"', Scope::StringInterpolated];
        yield 'nested interpolation' => ['$"a {$"b {c}"} d"', Scope::StringInterpolated];
        yield 'char literal in a hole' => ['$"{string.Join(\'}\', items)}"', Scope::StringInterpolated];
        yield 'verbatim hole with quotes' => ['$@"{(ok ? "a" : "b")}\"', Scope::StringInterpolated];
        yield 'raw' => ["\"\"\"\n    say \"hi\" or \"\"maybe\"\"\n    \"\"\"", Scope::String];
        yield 'raw, single line' => ['"""a "b" c"""', Scope::String];
        yield 'raw, four quotes' => ['""""contains """ inside""""', Scope::String];
        yield 'raw interpolated' => ['$"""Name: {name}"""', Scope::StringInterpolated];
        yield 'raw interpolated, two dollars' => ['$$"""{"name": {{name}}}"""', Scope::StringInterpolated];
    }

    #[DataProvider('provideStringLiterals')]
    public function testStringLiteralIsOneToken(string $literal, Scope $scope): void
    {
        $this->assertSemanticTokens('x = ' . $literal . ';', [
            ['x', Scope::Variable],
            ['=', Scope::Operator],
            [$literal, $scope],
            [';', Scope::Punctuation],
        ]);
    }

    public function testEmptyStringIsNotARawString(): void
    {
        $this->assertSemanticTokens('a = "" + b;', [
            ['a', Scope::Variable],
            ['=', Scope::Operator],
            ['""', Scope::String],
            ['+', Scope::Operator],
            ['b', Scope::Variable],
            [';', Scope::Punctuation],
        ]);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideUnterminatedLiterals(): iterable
    {
        yield 'regular' => ['"open'];
        yield 'interpolated hole' => ['$"open {value'];
        yield 'raw' => ['"""open'];
    }

    #[DataProvider('provideUnterminatedLiterals')]
    public function testUnterminatedStringRunsToTheEnd(string $literal): void
    {
        $this->assertSemanticTokens('x = ' . $literal, [
            ['x', Scope::Variable],
            ['=', Scope::Operator],
            [$literal, str_starts_with($literal, '$') ? Scope::StringInterpolated : Scope::String],
        ]);
    }

    public function testColonsAreKept(): void
    {
        $this->assertSemanticTokens("case 1:\nvar y = ok ? 1 : 2;", [
            ['case', Scope::KeywordControl],
            ['1', Scope::Number],
            [':', Scope::Punctuation],
            ['var', Scope::BuiltInType],
            ['y', Scope::Variable],
            ['=', Scope::Operator],
            ['ok', Scope::Variable],
            ['?', Scope::Operator],
            ['1', Scope::Number],
            [':', Scope::Punctuation],
            ['2', Scope::Number],
            [';', Scope::Punctuation],
        ]);
    }

    public function testVerbatimAndNonAsciiIdentifiers(): void
    {
        $this->assertSemanticTokens('var n = @class + café;', [
            ['var', Scope::BuiltInType],
            ['n', Scope::Variable],
            ['=', Scope::Operator],
            ['@class', Scope::Variable],
            ['+', Scope::Operator],
            ['café', Scope::Variable],
            [';', Scope::Punctuation],
        ]);
    }

    public function testUnrecognizedCharactersAreKept(): void
    {
        $source = 'a = $ @ \\ `;';

        self::assertSame($source, $this->parseCode($source)->toString());
        $this->assertSemanticTokens($source, [
            ['a', Scope::Variable],
            ['=', Scope::Operator],
            ['$', Scope::MarkupText],
            ['@', Scope::MarkupText],
            ['\\', Scope::MarkupText],
            ['`', Scope::MarkupText],
            [';', Scope::Punctuation],
        ]);
    }
}
