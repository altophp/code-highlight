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
use Alto\Code\Highlight\Language\Rust\RustLexer;
use Alto\Code\Highlight\Language\Rust\RustSemanticParser;
use Alto\Code\Highlight\Language\Rust\RustTokenType;
use Alto\Code\Highlight\Language\RustLanguage;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(RustLanguage::class)]
#[CoversClass(RustLexer::class)]
#[CoversClass(RustSemanticParser::class)]
#[CoversClass(RustTokenType::class)]
final class RustLanguageSemanticTest extends SemanticLanguageTestCase
{
    protected function createLanguage(): LanguageInterface
    {
        return new RustLanguage();
    }

    /**
     * @return iterable<string, array{string, list<array{string, Scope}>}>
     */
    public static function prefixedLiteralProvider(): iterable
    {
        yield 'byte string' => ['b"abc"', [['b"abc"', Scope::String]]];
        yield 'byte string with escapes' => ['b"\n \x7F \" \\\\"', [['b"\n \x7F \" \\\\"', Scope::String]]];
        yield 'byte char' => ["b'x'", [["b'x'", Scope::String]]];
        yield 'byte char with escaped quote' => ["b'\\''", [["b'\\''", Scope::String]]];
        yield 'byte char with hex escape' => ["b'\\x7F'", [["b'\\x7F'", Scope::String]]];
        yield 'raw string' => ['r"a\b"', [['r"a\b"', Scope::String]]];
        yield 'raw string with one hash' => ['r#"say "hi""#', [['r#"say "hi""#', Scope::String]]];
        yield 'raw string with three hashes' => ['r###"a "## b"###', [['r###"a "## b"###', Scope::String]]];
        yield 'raw byte string' => ['br"a\b"', [['br"a\b"', Scope::String]]];
        yield 'raw byte string with hashes' => ['br#"say "hi""#', [['br#"say "hi""#', Scope::String]]];
        yield 'raw byte string with two hashes' => ['br##"a "# b"##', [['br##"a "# b"##', Scope::String]]];
        yield 'C string' => ['c"abc"', [['c"abc"', Scope::String]]];
        yield 'C string with escapes' => ['c"a\"b\\\\"', [['c"a\"b\\\\"', Scope::String]]];
        yield 'raw C string' => ['cr"a\b"', [['cr"a\b"', Scope::String]]];
        yield 'raw C string with hashes' => ['cr#"say "hi""#', [['cr#"say "hi""#', Scope::String]]];
    }

    /**
     * @param list<array{string, Scope}> $expected
     */
    #[DataProvider('prefixedLiteralProvider')]
    public function testPrefixedLiteralIsOneStringToken(string $code, array $expected): void
    {
        $this->assertSemanticTokens($code, $expected);
    }

    public function testRawByteStringInsideStatement(): void
    {
        $this->assertSemanticTokens(
            'let s = br#"x "y""#;',
            [
                ['let', Scope::KeywordDeclaration],
                ['s', Scope::Variable],
                ['=', Scope::Operator],
                ['br#"x "y""#', Scope::String],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testPrefixLettersStayIdentifiersWithoutQuote(): void
    {
        $this->assertSemanticTokens(
            'b + c * r - br - cr',
            [
                ['b', Scope::Variable],
                ['+', Scope::Operator],
                ['c', Scope::Variable],
                ['*', Scope::Operator],
                ['r', Scope::Variable],
                ['-', Scope::Operator],
                ['br', Scope::Variable],
                ['-', Scope::Operator],
                ['cr', Scope::Variable],
            ],
        );
    }

    public function testPrefixLetterAtEndOfSourceIsAnIdentifier(): void
    {
        $this->assertSemanticTokens(
            'x = c',
            [
                ['x', Scope::Variable],
                ['=', Scope::Operator],
                ['c', Scope::Variable],
            ],
        );
    }

    public function testNonAsciiIdentifierStaysInOneToken(): void
    {
        $this->assertSemanticTokens(
            "let café = 'é; 'x: loop {}",
            [
                ['let', Scope::KeywordDeclaration],
                ['café', Scope::Variable],
                ['=', Scope::Operator],
                ["'é", Scope::Keyword],
                [';', Scope::Punctuation],
                ["'x", Scope::Keyword],
                [':', Scope::Punctuation],
                ['loop', Scope::KeywordControl],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testCharLiteralWithInvalidUtf8Byte(): void
    {
        $this->assertSemanticTokens("'\xFF'", [["'\xFF'", Scope::String]]);
    }

    public function testPrefixLetterInsideIdentifierIsNotALiteralPrefix(): void
    {
        $this->assertSemanticTokens(
            'sub"x"',
            [
                ['sub', Scope::Variable],
                ['"x"', Scope::String],
            ],
        );
    }

    public function testRawStringPrefixWithoutQuoteKeepsHash(): void
    {
        $this->assertSemanticTokens(
            'r#match',
            [
                ['r', Scope::Variable],
                ['#', Scope::MarkupText],
                ['match', Scope::KeywordControl],
            ],
        );
    }

    public function testCharLiteralEscapes(): void
    {
        $this->assertSemanticTokens(
            "'\\x7F' '\\u{1F600}' '\\'' 'é' '€' '😀'",
            [
                ["'\\x7F'", Scope::String],
                ["'\\u{1F600}'", Scope::String],
                ["'\\''", Scope::String],
                ["'é'", Scope::String],
                ["'€'", Scope::String],
                ["'😀'", Scope::String],
            ],
        );
    }

    public function testLifetimeIsNotACharLiteral(): void
    {
        $this->assertSemanticTokens(
            "&'a str",
            [
                ['&', Scope::Operator],
                ["'a", Scope::Keyword],
                ['str', Scope::BuiltInType],
            ],
        );
    }

    public function testUnknownCharactersAreKept(): void
    {
        $this->assertSemanticTokens(
            '($x:expr) => { $x } \\ `',
            [
                ['(', Scope::Punctuation],
                ['$', Scope::MarkupText],
                ['x', Scope::Variable],
                [':', Scope::Punctuation],
                ['expr', Scope::Variable],
                [')', Scope::Punctuation],
                ['=>', Scope::Operator],
                ['{', Scope::Punctuation],
                ['$', Scope::MarkupText],
                ['x', Scope::Variable],
                ['}', Scope::Punctuation],
                ['\\', Scope::MarkupText],
                ['`', Scope::MarkupText],
            ],
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unterminatedLiteralProvider(): iterable
    {
        yield 'raw byte string' => ['br#"never closed'];
        yield 'raw C string' => ['cr##"never "# closed'];
        yield 'byte string' => ['b"never closed \\'];
        yield 'C string' => ['c"never closed'];
        yield 'byte char' => ["b'"];
        yield 'byte char without closing quote' => ["b'ab"];
        yield 'char' => ["'\\"];
        yield 'char with unclosed unicode escape' => ["'\\u{1F6"];
        yield 'hashes without quote' => ['br## x'];
        yield 'lone quote' => ["'"];
    }

    #[DataProvider('unterminatedLiteralProvider')]
    public function testUnterminatedLiteralKeepsEveryByte(string $code): void
    {
        $this->assertSame($code, $this->concatenate($code));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function sourceFileProvider(): iterable
    {
        $root = \dirname(__DIR__, 3);
        $files = glob($root . '/tests/Language/rust/*.rs') ?: [];
        $files[] = $root . '/examples/languages/rust.rs';

        foreach ($files as $file) {
            yield substr($file, \strlen($root) + 1) => [$file];
        }
    }

    #[DataProvider('sourceFileProvider')]
    public function testTokenTextsRebuildSourceFile(string $file): void
    {
        $code = file_get_contents($file);
        self::assertIsString($code);

        self::assertSame($code, $this->concatenate($code));
    }

    private function concatenate(string $code): string
    {
        return implode('', array_map(
            static fn(ParsedToken $token): string => $token->getText(),
            $this->parseCode($code)->getTokens(),
        ));
    }
}
