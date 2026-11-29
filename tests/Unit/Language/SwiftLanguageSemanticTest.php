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
use Alto\Code\Highlight\Language\Swift\SwiftLexer;
use Alto\Code\Highlight\Language\Swift\SwiftSemanticParser;
use Alto\Code\Highlight\Language\SwiftLanguage;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(SwiftLanguage::class)]
#[CoversClass(SwiftLexer::class)]
#[CoversClass(SwiftSemanticParser::class)]
final class SwiftLanguageSemanticTest extends SemanticLanguageTestCase
{
    private const string ROOT = __DIR__ . '/../../..';

    protected function createLanguage(): LanguageInterface
    {
        return new SwiftLanguage();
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
        $inputs = ['examples/languages/swift.swift' => ['examples/languages/swift.swift']];

        foreach (glob(self::ROOT . '/tests/Language/swift/*.swift') ?: [] as $file) {
            $path = 'tests/Language/swift/' . basename($file);
            $inputs[$path] = [$path];
        }

        return $inputs;
    }

    public function testLoneAtSignIsPunctuation(): void
    {
        $this->assertSemanticTokens('~ @ . ?', [
            ['~', Scope::Operator],
            ['@', Scope::Punctuation],
            ['.', Scope::Punctuation],
            ['?', Scope::Operator],
        ]);
    }

    public function testAttributesAndPropertyWrappers(): void
    {
        $this->assertSemanticTokens("@available(iOS 15, *)\n@MainActor\nstruct V {\n    @State private var count = 0\n}", [
            ['@available', Scope::AttributeName],
            ['(', Scope::Punctuation],
            ['iOS', Scope::Variable],
            ['15', Scope::Number],
            [',', Scope::Punctuation],
            ['*', Scope::Operator],
            [')', Scope::Punctuation],
            ['@MainActor', Scope::AttributeName],
            ['struct', Scope::KeywordDeclaration],
            ['V', Scope::TypeDefinition],
            ['{', Scope::Punctuation],
            ['@State', Scope::AttributeName],
            ['private', Scope::StorageModifier],
            ['var', Scope::KeywordDeclaration],
            ['count', Scope::Variable],
            ['=', Scope::Operator],
            ['0', Scope::Number],
            ['}', Scope::Punctuation],
        ]);
    }

    public function testDollarIdentifiers(): void
    {
        $this->assertSemanticTokens('items.map { $0 + 1 }; Toggle(isOn: $isOn)', [
            ['items', Scope::Variable],
            ['.', Scope::Punctuation],
            ['map', Scope::Variable],
            ['{', Scope::Punctuation],
            ['$0', Scope::Variable],
            ['+', Scope::Operator],
            ['1', Scope::Number],
            ['}', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['Toggle', Scope::FunctionCall],
            ['(', Scope::Punctuation],
            ['isOn', Scope::Variable],
            [':', Scope::Punctuation],
            ['$isOn', Scope::Variable],
            [')', Scope::Punctuation],
        ]);
    }

    public function testRawStrings(): void
    {
        $this->assertSemanticTokens("let a = #\"say \"hi\"\"#\nlet b = ##\"a \"# b\"##\nlet c = #\"\"\"\nline\n\"\"\"#", [
            ['let', Scope::KeywordDeclaration],
            ['a', Scope::Variable],
            ['=', Scope::Operator],
            ['#"say "hi""#', Scope::String],
            ['let', Scope::KeywordDeclaration],
            ['b', Scope::Variable],
            ['=', Scope::Operator],
            ['##"a "# b"##', Scope::String],
            ['let', Scope::KeywordDeclaration],
            ['c', Scope::Variable],
            ['=', Scope::Operator],
            ["#\"\"\"\nline\n\"\"\"#", Scope::String],
        ]);
    }

    public function testUnterminatedRawStringRunsToTheEnd(): void
    {
        $this->assertSemanticTokens("x = #\"open\n", [
            ['x', Scope::Variable],
            ['=', Scope::Operator],
            ["#\"open\n", Scope::String],
        ]);
    }

    public function testDirectivesAndLoneHash(): void
    {
        $this->assertSemanticTokens("#if DEBUG\n#endif\n# x", [
            ['#if', Scope::Keyword],
            ['DEBUG', Scope::TypeReference],
            ['#endif', Scope::Keyword],
            ['#', Scope::Punctuation],
            ['x', Scope::Variable],
        ]);
    }

    public function testKeyPathsAndNonAsciiIdentifiersAreKept(): void
    {
        $source = "let k = \\Person.name\nlet café = 1";

        self::assertSame($source, $this->parseCode($source)->toString());
        $this->assertSemanticTokens($source, [
            ['let', Scope::KeywordDeclaration],
            ['k', Scope::Variable],
            ['=', Scope::Operator],
            ['\\', Scope::MarkupText],
            ['Person', Scope::TypeReference],
            ['.', Scope::Punctuation],
            ['name', Scope::Variable],
            ['let', Scope::KeywordDeclaration],
            ['café', Scope::Variable],
            ['=', Scope::Operator],
            ['1', Scope::Number],
        ]);
    }
}
