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
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Checks that TypeScript keeps every source character: hashbangs, decorators,
 * private members, non-ASCII identifiers and characters without a rule.
 *
 * tests/Language/typescript/comprehensive.ts also needs the template literal
 * fix of fix/typescript-template-backtick to round-trip.
 */
#[CoversClass(TypeScriptLanguage::class)]
final class TypeScriptSourceCharacterTest extends SemanticLanguageTestCase
{
    private const string ROOT = __DIR__ . '/../../..';

    protected function createLanguage(): LanguageInterface
    {
        return new TypeScriptLanguage();
    }

    public function testExampleRebuildsTheInput(): void
    {
        $source = file_get_contents(self::ROOT . '/examples/languages/typescript.ts');
        self::assertIsString($source);

        self::assertSame($source, $this->parseCode($source)->toString());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideUnusualCharacters(): iterable
    {
        yield 'hashbang only' => ['#!/usr/bin/env node'];
        yield 'hashbang and code' => ["#!/usr/bin/env node\nconsole.log(1);"];
        yield 'private members and #x in obj' => ['class A { #n = 0; #inc(): void { if (#n in this) this.#n++; } }'];
        yield 'non-ASCII identifiers and string' => ['const é = "café"; class A { #x = 1 }'];
        yield 'escaped identifiers' => ['const café: number = 1;'];
        yield 'decorators' => ['@Component({}) @$inject @é class Store {}'];
        yield 'stray ASCII characters' => ['a @ b \\ c # d'];
        yield 'non-ASCII symbols' => ["a … b \u{1F600} c"];
        yield 'non-ASCII whitespace' => ["a\u{00A0}b\u{FEFF}c\u{2028}d"];
        yield 'invalid UTF-8' => ["a \xFF\xFE b \xC3"];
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

    public function testDecorators(): void
    {
        $this->assertSemanticTokens('@Component() @$inject @é @ x', [
            ['@Component', Scope::AttributeName],
            ['(', Scope::Punctuation],
            [')', Scope::Punctuation],
            ['@$inject', Scope::AttributeName],
            ['@é', Scope::AttributeName],
            ['@', Scope::MarkupText],
            ['x', Scope::Variable],
        ]);
    }

    public function testPrivateMembers(): void
    {
        $this->assertSemanticTokens('#inc () { return #n in this; }', [
            ['#inc', Scope::FunctionCall],
            ['(', Scope::Punctuation],
            [')', Scope::Punctuation],
            ['{', Scope::Punctuation],
            ['return', Scope::Keyword],
            ['#n', Scope::Variable],
            ['in', Scope::Keyword],
            ['this', Scope::Keyword],
            [';', Scope::Punctuation],
            ['}', Scope::Punctuation],
        ]);
    }

    public function testPrivateFieldTypeAnnotation(): void
    {
        $this->assertSemanticTokens('#count: number = 0;', [
            ['#count', Scope::Variable],
            [':', Scope::Punctuation],
            ['number', Scope::BuiltInType],
            ['=', Scope::Operator],
            ['0', Scope::Number],
            [';', Scope::Punctuation],
        ]);
    }

    public function testNonAsciiAndEscapedIdentifiersStayWhole(): void
    {
        $this->assertSemanticTokens('let café = ab;', [
            ['let', Scope::Keyword],
            ['café', Scope::Variable],
            ['=', Scope::Operator],
            ['ab', Scope::Variable],
            [';', Scope::Punctuation],
        ]);
    }

    public function testUnrecognisedCharactersBecomeText(): void
    {
        $this->assertSemanticTokens("a # b \\ … \u{1F600}", [
            ['a', Scope::Variable],
            ['#', Scope::MarkupText],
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
