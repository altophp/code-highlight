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

namespace Alto\Code\Highlight\Tests\Unit\Language\JavaScript;

use Alto\Code\Highlight\Language\JavaScript\JavaScriptScanner;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(JavaScriptScanner::class)]
final class JavaScriptScannerTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideIdentifiers(): iterable
    {
        yield 'ASCII' => ['value', 'value'];
        yield 'dollar and underscore' => ['$_x1', '$_x1'];
        yield 'stops at punctuation' => ['name.length', 'name'];
        yield 'two-byte letter' => ['café = 1', 'café'];
        yield 'starts with a non-ASCII letter' => ['été', 'été'];
        yield 'CJK' => ['変数;', '変数'];
        yield 'letter number' => ['ↂx', 'ↂx'];
        yield 'combining mark after a letter' => ["e\u{0301}t", "e\u{0301}t"];
        yield 'ZWNJ inside' => ["x\u{200C}y", "x\u{200C}y"];
        yield 'Other_ID_Start' => ["\u{2118}x", "\u{2118}x"];
        yield 'Other_ID_Continue' => ["a\u{00B7}b", "a\u{00B7}b"];
        yield 'four-byte letter' => ["\u{1D49C}x", "\u{1D49C}x"];
        yield 'escape of an ASCII letter' => ['ab', 'ab'];
        yield 'braced escape' => ['x\u{1D49C}', 'x\u{1D49C}'];
        yield 'escape of a combining mark inside' => ['x́', 'x́'];
        yield 'stops at an ellipsis' => ['a…', 'a'];
        yield 'stops at an emoji' => ["a\u{1F600}", 'a'];
        yield 'stops at a no-break space' => ["a\u{00A0}b", 'a'];
        yield 'stops at an invalid byte' => ["a\xFFb", 'a'];
        yield 'stops at a truncated sequence' => ["a\xC3", 'a'];
    }

    #[DataProvider('provideIdentifiers')]
    public function testIdentifierLength(string $code, string $expected): void
    {
        self::assertSame(strlen($expected), JavaScriptScanner::identifierLength($code, 0));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideNonIdentifiers(): iterable
    {
        yield 'digit' => ['1abc'];
        yield 'hash' => ['#x'];
        yield 'combining mark' => ["\u{0301}x"];
        yield 'U+2E2F, excluded as Pattern_Syntax' => ["\u{2E2F}"];
        yield 'ellipsis' => ['…'];
        yield 'escape of a digit' => ['1'];
        yield 'escape of a space' => [' x'];
        yield 'escape of a surrogate' => ['\uD800'];
        yield 'escape beyond U+10FFFF' => ['\u{110000}'];
        yield 'short escape' => ['\u61'];
        yield 'other escape' => ['\x61'];
        yield 'lone backslash' => ['\\'];
        yield 'invalid byte' => ["\xFF"];
        yield 'empty' => [''];
    }

    #[DataProvider('provideNonIdentifiers')]
    public function testNoIdentifierStarts(string $code): void
    {
        self::assertSame(0, JavaScriptScanner::identifierLength($code, 0));
    }

    public function testIdentifierLengthFromAnOffset(): void
    {
        self::assertSame(5, JavaScriptScanner::identifierLength('this.#count', 6));
    }

    public function testHashbangLength(): void
    {
        self::assertSame(19, JavaScriptScanner::hashbangLength("#!/usr/bin/env node\nrun();"));
        self::assertSame(6, JavaScriptScanner::hashbangLength("#!node\r\nrun();"));
        self::assertSame(2, JavaScriptScanner::hashbangLength('#!'));
        self::assertSame(0, JavaScriptScanner::hashbangLength(" #!node\n"));
        self::assertSame(0, JavaScriptScanner::hashbangLength('#x'));
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function provideCharacters(): iterable
    {
        yield 'ASCII' => ['a', 1];
        yield 'two bytes' => ['é', 2];
        yield 'three bytes' => ['…', 3];
        yield 'four bytes' => ["\u{1F600}", 4];
        yield 'continuation byte' => ["\x80", 1];
        yield 'overlong lead byte' => ["\xC0\x80", 1];
        yield 'invalid lead byte' => ["\xFF", 1];
        yield 'truncated sequence' => ["\xE2\x80", 1];
        yield 'bad continuation' => ["\xC3A", 1];
        yield 'encoded surrogate' => ["\xED\xA0\x80", 1];
    }

    #[DataProvider('provideCharacters')]
    public function testCharacterLength(string $code, int $expected): void
    {
        self::assertSame($expected, JavaScriptScanner::characterLength($code, 0));
    }

    public function testUnicodeWhitespace(): void
    {
        self::assertTrue(JavaScriptScanner::isUnicodeWhitespace("\u{00A0}"));
        self::assertTrue(JavaScriptScanner::isUnicodeWhitespace("\u{2003}"));
        self::assertTrue(JavaScriptScanner::isUnicodeWhitespace("\u{FEFF}"));
        self::assertTrue(JavaScriptScanner::isUnicodeWhitespace("\u{2028}"));
        self::assertTrue(JavaScriptScanner::isUnicodeWhitespace("\u{2029}"));
        self::assertFalse(JavaScriptScanner::isUnicodeWhitespace('…'));
        self::assertFalse(JavaScriptScanner::isUnicodeWhitespace('é'));
        self::assertFalse(JavaScriptScanner::isUnicodeWhitespace("\xFF"));
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function provideFunctionExpressions(): iterable
    {
        yield 'function' => [' function () {}', true];
        yield 'async function' => ['async function () {}', true];
        yield 'bare parameter arrow' => ['x => x', true];
        yield 'async bare parameter arrow' => ['async x => x', true];
        yield 'parenthesised parameters' => ['(a, b) => a + b', true];
        yield 'nested parentheses' => ['(a = f(1)) => a', true];
        yield 'quoted parenthesis in a default' => ["(a = ')') => a", true];
        yield 'return type' => ['(id: number): Promise<string> => id', true];
        yield 'type parameters' => ['<T>(value: T): T => value', true];
        yield 'type parameter with a function type' => ['<T extends () => void>(f: T) => f', true];
        yield 'parenthesised expression' => ['(a + b) * 2', false];
        yield 'call' => ['f(x)', false];
        yield 'functional name' => ['functional', false];
        yield 'unclosed parameter list' => ['(a, b', false];
        yield 'unclosed type parameter list' => ['<T(a) => a', false];
    }

    #[DataProvider('provideFunctionExpressions')]
    public function testIsFunctionExpression(string $code, bool $expected): void
    {
        self::assertSame($expected, JavaScriptScanner::isFunctionExpression($code, 0));
    }

    public function testIsFunctionAssignment(): void
    {
        self::assertTrue(JavaScriptScanner::isFunctionAssignment('f = () => 1', 1));
        self::assertFalse(JavaScriptScanner::isFunctionAssignment('f == () => 1', 1));
        self::assertFalse(JavaScriptScanner::isFunctionAssignment('f => 1', 1));
        self::assertFalse(JavaScriptScanner::isFunctionAssignment('f = 1', 1));
    }
}
