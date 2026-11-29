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
use Alto\Code\Highlight\Language\Ruby\RubyLexer;
use Alto\Code\Highlight\Language\Ruby\RubySemanticParser;
use Alto\Code\Highlight\Language\RubyLanguage;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(RubyLanguage::class)]
#[CoversClass(RubyLexer::class)]
#[CoversClass(RubySemanticParser::class)]
final class RubyLanguageSemanticTest extends SemanticLanguageTestCase
{
    private const string ROOT = __DIR__ . '/../../..';

    protected function createLanguage(): LanguageInterface
    {
        return new RubyLanguage();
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
        $inputs = ['examples/languages/ruby.rb' => ['examples/languages/ruby.rb']];

        foreach (glob(self::ROOT . '/tests/Language/ruby/*.rb') ?: [] as $file) {
            $path = 'tests/Language/ruby/' . basename($file);
            $inputs[$path] = [$path];
        }

        return $inputs;
    }

    public function testRegexAtTheStartOfALineKeepsItsAnchors(): void
    {
        $this->assertSemanticTokens("# Regular expressions\n/simple regex/\n/^anchors$/", [
            ['# Regular expressions', Scope::Comment],
            ['/simple regex/', Scope::RegExp],
            ['/^anchors$/', Scope::RegExp],
        ]);
    }

    public function testRegexAtTheStartOfTheSource(): void
    {
        $this->assertSemanticTokens('/^a$/m', [
            ['/^a$/m', Scope::RegExp],
        ]);
    }

    public function testDollarAtTheEndOfTheSourceIsKept(): void
    {
        $this->assertSemanticTokens('x = $', [
            ['x', Scope::Variable],
            ['=', Scope::Operator],
            ['$', Scope::MarkupText],
        ]);
    }

    public function testUnterminatedRegexFallsBackToTheDivisionOperator(): void
    {
        $this->assertSemanticTokens("+ - * / % = < > ! & | ^ ~ @ $ ?\nx", [
            ['+', Scope::Operator],
            ['-', Scope::Operator],
            ['*', Scope::Operator],
            ['/', Scope::Operator],
            ['%', Scope::Operator],
            ['=', Scope::Operator],
            ['<', Scope::Operator],
            ['>', Scope::Operator],
            ['!', Scope::Operator],
            ['&', Scope::Operator],
            ['|', Scope::Operator],
            ['^', Scope::Operator],
            ['~', Scope::Operator],
            ['@', Scope::MarkupText],
            ['$', Scope::MarkupText],
            ['?', Scope::Operator],
            ['x', Scope::Variable],
        ]);
    }

    public function testSlashAfterAValueDivides(): void
    {
        $this->assertSemanticTokens('a / b; n /= 2; list[0] / 2; self / 2', [
            ['a', Scope::Variable],
            ['/', Scope::Operator],
            ['b', Scope::Variable],
            [';', Scope::Punctuation],
            ['n', Scope::Variable],
            ['/=', Scope::Operator],
            ['2', Scope::Number],
            [';', Scope::Punctuation],
            ['list', Scope::Variable],
            ['[', Scope::Punctuation],
            ['0', Scope::Number],
            [']', Scope::Punctuation],
            ['/', Scope::Operator],
            ['2', Scope::Number],
            [';', Scope::Punctuation],
            ['self', Scope::VariableThis],
            ['/', Scope::Operator],
            ['2', Scope::Number],
        ]);
    }

    public function testSlashOpensARegexAfterOperatorsKeywordsAndMethodNames(): void
    {
        $this->assertSemanticTokens("x = /a/i\nwhen /b/\nfoo(/c/)\nline.split /,\\s*/", [
            ['x', Scope::Variable],
            ['=', Scope::Operator],
            ['/a/i', Scope::RegExp],
            ['when', Scope::KeywordControl],
            ['/b/', Scope::RegExp],
            ['foo', Scope::FunctionCall],
            ['(', Scope::Punctuation],
            ['/c/', Scope::RegExp],
            [')', Scope::Punctuation],
            ['line', Scope::Variable],
            ['.', Scope::Punctuation],
            ['split', Scope::Variable],
            ['/,\s*/', Scope::RegExp],
        ]);
    }

    public function testGlobalVariables(): void
    {
        $this->assertSemanticTokens("\$stdout \$LOAD_PATH \$_ \$0 \$12 \$-w\n\$! \$@ \$/ \$\\ \$' \$\" \$` \$~ \$\$ \$?", [
            ['$stdout', Scope::Variable],
            ['$LOAD_PATH', Scope::Variable],
            ['$_', Scope::Variable],
            ['$0', Scope::Variable],
            ['$12', Scope::Variable],
            ['$-w', Scope::Variable],
            ['$!', Scope::Variable],
            ['$@', Scope::Variable],
            ['$/', Scope::Variable],
            ['$\\', Scope::Variable],
            ["\$'", Scope::Variable],
            ['$"', Scope::Variable],
            ['$`', Scope::Variable],
            ['$~', Scope::Variable],
            ['$$', Scope::Variable],
            ['$?', Scope::Variable],
        ]);
    }

    public function testQuoteGlobalsDoNotOpenAString(): void
    {
        $this->assertSemanticTokens("puts \$'\nclass Foo\nend", [
            ['puts', Scope::FunctionBuiltin],
            ["\$'", Scope::Variable],
            ['class', Scope::KeywordDeclaration],
            ['Foo', Scope::TypeDefinition],
            ['end', Scope::KeywordControl],
        ]);
    }

    public function testCharacterLiteralsAndTernaryOperator(): void
    {
        $this->assertSemanticTokens("[?a, ?\\n, ?\\\\]\nok ? yes : no", [
            ['[', Scope::Punctuation],
            ['?a', Scope::String],
            [',', Scope::Punctuation],
            ['?\n', Scope::String],
            [',', Scope::Punctuation],
            ['?\\\\', Scope::String],
            [']', Scope::Punctuation],
            ['ok', Scope::Variable],
            ['?', Scope::Operator],
            ['yes', Scope::Variable],
            [':', Scope::Punctuation],
            ['no', Scope::Variable],
        ]);
    }

    public function testCommandStringsAndNonAsciiIdentifiers(): void
    {
        $this->assertSemanticTokens("café = `ls -l`", [
            ['café', Scope::Variable],
            ['=', Scope::Operator],
            ['`ls -l`', Scope::String],
        ]);
    }

    public function testUnrecognizedCharactersAreKept(): void
    {
        $source = "def -@\nend\nx = 1 \\\n  + 2";

        self::assertSame($source, $this->parseCode($source)->toString());
        $this->assertSemanticTokens($source, [
            ['def', Scope::KeywordDeclaration],
            ['-', Scope::Operator],
            ['@', Scope::MarkupText],
            ['end', Scope::KeywordControl],
            ['x', Scope::Variable],
            ['=', Scope::Operator],
            ['1', Scope::Number],
            ['\\', Scope::MarkupText],
            ['+', Scope::Operator],
            ['2', Scope::Number],
        ]);
    }
}
