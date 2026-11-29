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

use Alto\Code\Highlight\Language\DotEnvLanguage;
use Alto\Code\Highlight\Language\LanguageInterface;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(DotEnvLanguage::class)]
final class DotEnvLanguageSemanticTest extends SemanticLanguageTestCase
{
    protected function createLanguage(): LanguageInterface
    {
        return new DotEnvLanguage();
    }

    public function testMultiLineDoubleQuotedValueIsOneString(): void
    {
        $this->assertSemanticTokens(
            "MULTILINE=\"First line\nSecond line\"\nNEXT=1",
            [
                ['MULTILINE', Scope::Constant],
                ['=', Scope::Operator],
                ["\"First line\nSecond line\"", Scope::String],
                ["\n", Scope::Whitespace],
                ['NEXT', Scope::Constant],
                ['=', Scope::Operator],
                ['1', Scope::Number],
            ],
            ignoreWhitespace: false,
        );
    }

    public function testShellStyleQuoteConcatenationStaysInTheValue(): void
    {
        $this->assertSemanticTokens(
            <<<'ENV'
                QUOTE='can'\''t'
                PATH_VALUE='C:\path\'
                MIXED="${BASE}/path"_suffix
                ENV,
            [
                ['QUOTE', Scope::Constant],
                ['=', Scope::Operator],
                ["'can'", Scope::String],
                ["\\'", Scope::String],
                ["'t'", Scope::String],
                ['PATH_VALUE', Scope::Constant],
                ['=', Scope::Operator],
                ["'C:\\path\\'", Scope::String],
                ['MIXED', Scope::Constant],
                ['=', Scope::Operator],
                ['"${BASE}/path"', Scope::String],
                ['_suffix', Scope::String],
            ],
        );
    }

    public function testDoubleQuotedEscapesDoNotCloseTheString(): void
    {
        $this->assertSemanticTokens(
            <<<'ENV'
                ESCAPED="quote: \" backslash: \\" # tail
                ENV,
            [
                ['ESCAPED', Scope::Constant],
                ['=', Scope::Operator],
                ['"quote: \" backslash: \\\\"', Scope::String],
                [' # tail', Scope::String],
            ],
        );
    }

    public function testUnclosedQuoteRunsToTheEndOfTheInput(): void
    {
        $this->assertSemanticTokens(
            "OPEN='never closed\nOTHER=1",
            [
                ['OPEN', Scope::Constant],
                ['=', Scope::Operator],
                ["'never closed\nOTHER=1", Scope::String],
            ],
        );
    }

    public function testWhitespaceCommentsAndExportAreKept(): void
    {
        $this->assertSemanticTokens(
            "  # indented\r\nexport\tKEY = value\r\n-BAD=1\nINCOMPLETE",
            [
                ['  ', Scope::Whitespace],
                ["# indented\r", Scope::Comment],
                ["\n", Scope::Whitespace],
                ['export', Scope::KeywordDeclaration],
                ["\t", Scope::Whitespace],
                ['KEY', Scope::Constant],
                [' ', Scope::Whitespace],
                ['=', Scope::Operator],
                [' ', Scope::Whitespace],
                ["value\r", Scope::String],
                ["\n", Scope::Whitespace],
                ['-BAD=1', Scope::MarkupText],
                ["\n", Scope::Whitespace],
                ['INCOMPLETE', Scope::Constant],
            ],
            ignoreWhitespace: false,
        );
    }

    public function testDollarWithoutVariableNameIsPlainText(): void
    {
        $this->assertSemanticTokens(
            "PASSWORD=pa\$\$word\nPRICE=\$5\nEND=\$",
            [
                ['PASSWORD', Scope::Constant],
                ['=', Scope::Operator],
                ['pa', Scope::String],
                ['$', Scope::String],
                ['$word', Scope::Variable],
                ['PRICE', Scope::Constant],
                ['=', Scope::Operator],
                ['$5', Scope::String],
                ['END', Scope::Constant],
                ['=', Scope::Operator],
                ['$', Scope::String],
            ],
        );
    }

    public function testValueLiteralsAndReferences(): void
    {
        $this->assertSemanticTokens(
            "A=true\nB=false_x\nC=null\nD=3.14\nE=.5\nF=\${UNCLOSED",
            [
                ['A', Scope::Constant],
                ['=', Scope::Operator],
                ['true', Scope::Boolean],
                ['B', Scope::Constant],
                ['=', Scope::Operator],
                ['false', Scope::Boolean],
                ['_x', Scope::String],
                ['C', Scope::Constant],
                ['=', Scope::Operator],
                ['null', Scope::Null],
                ['D', Scope::Constant],
                ['=', Scope::Operator],
                ['3.14', Scope::Number],
                ['E', Scope::Constant],
                ['=', Scope::Operator],
                ['.5', Scope::Number],
                ['F', Scope::Constant],
                ['=', Scope::Operator],
                ['${UNCLOSED', Scope::Variable],
            ],
        );
    }

    #[DataProvider('provideSources')]
    public function testTokenTextsRebuildTheSource(string $code): void
    {
        self::assertSame($code, $this->parseCode($code)->toString());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideSources(): iterable
    {
        yield 'trailing backslash in double quotes' => ["A=\"x\\"];
        yield 'escaped quote between quoted parts at the end' => ["A='x'\\"];
        yield 'key followed by blanks only' => ["KEY \t\r\n"];
        yield 'empty value' => ["A=\nB="];
        yield 'export alone' => ['export'];
    }
}
