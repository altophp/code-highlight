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

use Alto\Code\Highlight\Highlighter;
use Alto\Code\Highlight\Language\LanguageInterface;
use Alto\Code\Highlight\Language\Languages;
use Alto\Code\Highlight\Language\TomlLanguage;
use Alto\Code\Highlight\Scope;
use Alto\Code\Highlight\Theme\AltoTheme;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(TomlLanguage::class)]
final class TomlLanguageSemanticTest extends SemanticLanguageTestCase
{
    protected function createLanguage(): LanguageInterface
    {
        return new TomlLanguage();
    }

    public function testIdentifierIsToml(): void
    {
        self::assertSame('toml', (new TomlLanguage())->getIdentifier());
    }

    public function testDefaultRegistryHighlightsToml(): void
    {
        $identifiers = array_map(
            static fn(LanguageInterface $language): string => $language->getIdentifier(),
            Languages::getDefaultLanguages(),
        );

        self::assertContains('toml', $identifiers);

        $html = (new Highlighter(new AltoTheme()))->highlight('enabled = true', 'TOML');

        self::assertStringContainsString('language-toml', $html);
        self::assertStringContainsString('<span class="alto-number">true</span>', $html);
    }

    public function testKeyValuePairsUseKeyOperatorAndValueScopes(): void
    {
        $this->assertSemanticTokens(
            "name = \"Alto\" # project\nsite.\"google.com\" = 'yes'",
            [
                ['name', Scope::AttributeName],
                ['=', Scope::Operator],
                ['"Alto"', Scope::String],
                ['# project', Scope::Comment],
                ['site', Scope::AttributeName],
                ['.', Scope::Punctuation],
                ['"google.com"', Scope::AttributeName],
                ['=', Scope::Operator],
                ["'yes'", Scope::String],
            ],
        );
    }

    public function testTableHeadersAndArraysOfTables(): void
    {
        $this->assertSemanticTokens(
            "[a . \"b.c\"]\n[[products]]\n[[broken]",
            [
                ['[', Scope::Punctuation],
                ['a', Scope::SectionName],
                ['.', Scope::Punctuation],
                ['"b.c"', Scope::SectionName],
                [']', Scope::Punctuation],
                ['[[', Scope::Punctuation],
                ['products', Scope::SectionName],
                [']]', Scope::Punctuation],
                ['[[', Scope::Punctuation],
                ['broken', Scope::SectionName],
                [']', Scope::Punctuation],
            ],
        );
    }

    /**
     * @return iterable<string, array{string, Scope}>
     */
    public static function literalProvider(): iterable
    {
        yield 'signed integer' => ['+99', Scope::Number];
        yield 'underscored integer' => ['5_349_221', Scope::Number];
        yield 'hexadecimal' => ['0xdead_beef', Scope::Number];
        yield 'octal' => ['0o755', Scope::Number];
        yield 'binary' => ['0b1101_0110', Scope::Number];
        yield 'exponent float' => ['-6.626e-34', Scope::Number];
        yield 'signed infinity' => ['-inf', Scope::Number];
        yield 'not a number' => ['+nan', Scope::Number];
        yield 'offset date-time' => ['1979-05-27T00:32:00.999999-07:00', Scope::Number];
        yield 'space separated date-time' => ['1979-05-27 07:32:00Z', Scope::Number];
        yield 'local date-time' => ['1979-05-27T07:32:00', Scope::Number];
        yield 'local date' => ['1979-05-27', Scope::Number];
        yield 'local time' => ['00:32:00.999999', Scope::Number];
        yield 'true' => ['true', Scope::Boolean];
        yield 'false' => ['false', Scope::Boolean];
        yield 'invalid bare word' => ['truest', Scope::MarkupText];
        yield 'invalid date suffix' => ['1979-05-27x', Scope::MarkupText];
    }

    #[DataProvider('literalProvider')]
    public function testLiteralValues(string $literal, Scope $scope): void
    {
        $this->assertSemanticTokens(
            'key = ' . $literal,
            [
                ['key', Scope::AttributeName],
                ['=', Scope::Operator],
                [$literal, $scope],
            ],
        );
    }

    public function testMultiLineBasicStringKeepsEscapedQuotesAndLineEndingBackslash(): void
    {
        $string = "\"\"\"\\\n  three \\\"\"\" quotes \"\"\"\"\"";

        $this->assertSemanticTokens(
            "s = {$string}\nnext = 1",
            [
                ['s', Scope::AttributeName],
                ['=', Scope::Operator],
                [$string, Scope::String],
                ['next', Scope::AttributeName],
                ['=', Scope::Operator],
                ['1', Scope::Number],
            ],
        );
    }

    public function testMultiLineLiteralStringIgnoresBackslashes(): void
    {
        $string = "'''C:\\path\\\n'quoted'''''";

        $this->assertSemanticTokens(
            "s = {$string}",
            [
                ['s', Scope::AttributeName],
                ['=', Scope::Operator],
                [$string, Scope::String],
            ],
        );
    }

    public function testUnterminatedMultiLineStringsRunToTheEndOfInput(): void
    {
        $this->assertSemanticTokens(
            "a = '''open\nb = 1",
            [
                ['a', Scope::AttributeName],
                ['=', Scope::Operator],
                ["'''open\nb = 1", Scope::String],
            ],
        );

        $this->assertSemanticTokens(
            'a = """trailing escape \\',
            [
                ['a', Scope::AttributeName],
                ['=', Scope::Operator],
                ['"""trailing escape \\', Scope::String],
            ],
        );
    }

    public function testMultiLineArraysAndInlineTablesSwitchBetweenKeysAndValues(): void
    {
        $this->assertSemanticTokens(
            "points = [\n  { x = 1, y = [2, 3,], },\n  {}, # trailing comma\n]\nafter = true",
            [
                ['points', Scope::AttributeName],
                ['=', Scope::Operator],
                ['[', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['x', Scope::AttributeName],
                ['=', Scope::Operator],
                ['1', Scope::Number],
                [',', Scope::Punctuation],
                ['y', Scope::AttributeName],
                ['=', Scope::Operator],
                ['[', Scope::Punctuation],
                ['2', Scope::Number],
                [',', Scope::Punctuation],
                ['3', Scope::Number],
                [',', Scope::Punctuation],
                [']', Scope::Punctuation],
                [',', Scope::Punctuation],
                ['}', Scope::Punctuation],
                [',', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
                [',', Scope::Punctuation],
                ['# trailing comma', Scope::Comment],
                [']', Scope::Punctuation],
                ['after', Scope::AttributeName],
                ['=', Scope::Operator],
                ['true', Scope::Boolean],
            ],
        );
    }

    public function testInvalidStructureStaysVisible(): void
    {
        $this->assertSemanticTokens(
            "a = ] = 1\n{ [ ] $ = 2",
            [
                ['a', Scope::AttributeName],
                ['=', Scope::Operator],
                [']', Scope::Punctuation],
                ['=', Scope::Operator],
                ['1', Scope::Number],
                ['{', Scope::Punctuation],
                ['[', Scope::Punctuation],
                [']', Scope::Punctuation],
                ['$', Scope::MarkupText],
                ['=', Scope::Operator],
                ['2', Scope::Number],
            ],
        );
    }

    public function testCrlfLineEndingsStayOutsideCommentsAndResetKeys(): void
    {
        $code = "[table]\r\nkey = 1 # note\r\nnext = 'v'\r\n";
        $stream = $this->parseCode($code);

        self::assertSame($code, $stream->toString());

        $this->assertSemanticTokens(
            $code,
            [
                ['[', Scope::Punctuation],
                ['table', Scope::SectionName],
                [']', Scope::Punctuation],
                ['key', Scope::AttributeName],
                ['=', Scope::Operator],
                ['1', Scope::Number],
                ['# note', Scope::Comment],
                ['next', Scope::AttributeName],
                ['=', Scope::Operator],
                ["'v'", Scope::String],
            ],
        );
    }

    public function testParserStateDoesNotLeakBetweenCalls(): void
    {
        $language = new TomlLanguage();
        $language->parse('values = [ { open = 1');

        $tokens = $language->parse('key = 1')->getTokens();

        self::assertSame('key', $tokens[0]->getText());
        self::assertSame(Scope::AttributeName, $tokens[0]->getScope());
    }

    public function testEmptyInputProducesAnEmptyStream(): void
    {
        self::assertTrue((new TomlLanguage())->parse('')->isEmpty());
    }
}
