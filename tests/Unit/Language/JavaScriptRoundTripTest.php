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
use Alto\Code\Highlight\Language\JavaScript\JavaScriptLexer;
use Alto\Code\Highlight\Language\JavaScript\JavaScriptSemanticParser;
use Alto\Code\Highlight\Language\JavaScriptLanguage;
use Alto\Code\Highlight\Language\LanguageInterface;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Checks that JavaScript token texts rebuild the source byte for byte, on every
 * fixture and example input and on characters the lexer has no rule for.
 */
#[CoversClass(JavaScriptLexer::class)]
#[CoversClass(JavaScriptSemanticParser::class)]
final class JavaScriptRoundTripTest extends SemanticLanguageTestCase
{
    private const string ROOT = __DIR__ . '/../../..';

    protected function createLanguage(): LanguageInterface
    {
        return new JavaScriptLanguage();
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideInputs(): iterable
    {
        $paths = glob(self::ROOT . '/tests/Language/javascript/*.js') ?: [];
        $paths[] = self::ROOT . '/examples/languages/javascript.js';

        foreach ($paths as $path) {
            $relative = substr($path, strlen(self::ROOT) + 1);

            yield $relative => ['javascript', $relative];
        }

        // The end of this file is an unclosed ```javascript block.
        yield 'tests/Language/markdown/full-coverage.md' => ['markdown', 'tests/Language/markdown/full-coverage.md'];
    }

    #[DataProvider('provideInputs')]
    public function testTokenTextsRebuildTheInput(string $language, string $path): void
    {
        $source = file_get_contents(self::ROOT . '/' . $path);
        self::assertIsString($source);

        self::assertSame($source, (new CodeParser())->parse($source, $language)->toString());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideUnusualCharacters(): iterable
    {
        yield 'hashbang only' => ['#!/usr/bin/env node'];
        yield 'hashbang and code' => ["#!/usr/bin/env node\nconsole.log(1);"];
        yield 'private members and #x in obj' => ['class A { #n = 0; #inc() { return #n in this && this.#n++; } }'];
        yield 'non-ASCII identifiers and string' => ['const é = "café"; class A { #x = 1 }'];
        yield 'escaped identifiers' => ['const café = 1, \u{1D49C}x = 2;'];
        yield 'stray ASCII characters' => ['a @ b \\ c # d'];
        yield 'non-ASCII symbols' => ["a … b \u{1F600} c"];
        yield 'non-ASCII whitespace' => ["a\u{00A0}b\u{FEFF}c\u{2028}d"];
        yield 'invalid UTF-8' => ["a \xFF\xFE b \xC3"];
        yield 'Markdown heading' => ['## Inline formatting'];
        yield 'lone hash' => ['#'];
    }

    #[DataProvider('provideUnusualCharacters')]
    public function testUnusualCharactersKeepEveryByte(string $code): void
    {
        self::assertSame($code, $this->parseCode($code)->toString());
    }

    public function testHashbangIsAComment(): void
    {
        $this->assertSemanticTokens("#!/usr/bin/env node\nrun();", [
            ['#!/usr/bin/env node', Scope::Comment],
            ['run', Scope::FunctionCall],
            ['(', Scope::Punctuation],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
        ]);
    }

    public function testHashbangOnlyStartsTheSource(): void
    {
        $this->assertSemanticTokens("x;\n#!y", [
            ['x', Scope::Variable],
            [';', Scope::Punctuation],
            ['#', Scope::MarkupText],
            ['!', Scope::Operator],
            ['y', Scope::Variable],
        ]);
    }

    public function testPrivateMembers(): void
    {
        $this->assertSemanticTokens('#inc() { return #n in this; }', [
            ['#inc', Scope::FunctionCall],
            ['(', Scope::Punctuation],
            [')', Scope::Punctuation],
            ['{', Scope::Punctuation],
            ['return', Scope::KeywordControl],
            ['#n', Scope::Variable],
            ['in', Scope::Keyword],
            ['this', Scope::VariableThis],
            [';', Scope::Punctuation],
            ['}', Scope::Punctuation],
        ]);
    }

    public function testNonAsciiAndEscapedIdentifiersStayWhole(): void
    {
        $this->assertSemanticTokens('const café = ab;', [
            ['const', Scope::KeywordDeclaration],
            ['café', Scope::Variable],
            ['=', Scope::Operator],
            ['ab', Scope::Variable],
            [';', Scope::Punctuation],
        ]);
    }

    public function testUnrecognisedCharactersBecomeText(): void
    {
        $this->assertSemanticTokens("## a @ b \\ … \u{1F600}", [
            ['#', Scope::MarkupText],
            ['#', Scope::MarkupText],
            ['a', Scope::Variable],
            ['@', Scope::MarkupText],
            ['b', Scope::Variable],
            ['\\', Scope::MarkupText],
            ['…', Scope::MarkupText],
            ["\u{1F600}", Scope::MarkupText],
        ]);
    }

    public function testNonAsciiWhitespaceIsWhitespace(): void
    {
        $this->assertSemanticTokens("a\u{00A0}b", [
            ['a', Scope::Variable],
            ["\u{00A0}", Scope::Whitespace],
            ['b', Scope::Variable],
        ], ignoreWhitespace: false);
    }
}
