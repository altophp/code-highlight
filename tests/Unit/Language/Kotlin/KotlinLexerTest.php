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

namespace Alto\Code\Highlight\Tests\Unit\Language\Kotlin;

use Alto\Code\Highlight\Language\Kotlin\KotlinLexer;
use Alto\Code\Highlight\Language\Kotlin\KotlinToken;
use Alto\Code\Highlight\Language\Kotlin\KotlinTokenType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(KotlinLexer::class)]
#[CoversClass(KotlinToken::class)]
final class KotlinLexerTest extends TestCase
{
    public function testEmptyInputProducesNoTokens(): void
    {
        self::assertSame([], (new KotlinLexer())->tokenize(''));
    }

    /**
     * @param list<array{string, KotlinTokenType}> $expected
     */
    #[DataProvider('tokenProvider')]
    public function testTokenizesConstruct(string $code, array $expected): void
    {
        self::assertSame($expected, $this->significantTokens($code));
    }

    /**
     * @return iterable<string, array{string, list<array{string, KotlinTokenType}>}>
     */
    public static function tokenProvider(): iterable
    {
        yield 'hard, soft, and literal words' => ['fun data true null value', [
            ['fun', KotlinTokenType::Keyword],
            ['data', KotlinTokenType::SoftKeyword],
            ['true', KotlinTokenType::BooleanLiteral],
            ['null', KotlinTokenType::NullLiteral],
            ['value', KotlinTokenType::SoftKeyword],
        ]];

        yield 'line comment, block comment, KDoc' => ["// a\n/* b */ /** c */ /**/", [
            ['// a', KotlinTokenType::Comment],
            ['/* b */', KotlinTokenType::Comment],
            ['/** c */', KotlinTokenType::DocComment],
            ['/**/', KotlinTokenType::Comment],
        ]];

        yield 'nested block comment' => ['/* a /* b */ c */ x', [
            ['/* a /* b */ c */', KotlinTokenType::Comment],
            ['x', KotlinTokenType::Identifier],
        ]];

        yield 'unterminated block comment' => ['/* open /* nested */', [
            ['/* open /* nested */', KotlinTokenType::Comment],
        ]];

        yield 'line comment at end of input' => ['x // trailing', [
            ['x', KotlinTokenType::Identifier],
            ['// trailing', KotlinTokenType::Comment],
        ]];

        yield 'simple string' => ['"text"', [['"text"', KotlinTokenType::String]]];

        yield 'escapes stay in the fragment' => ['"a \" \$b \\\\"', [
            ['"a \" \$b \\\\"', KotlinTokenType::String],
        ]];

        yield 'identifier template' => ['"Hi $name!"', [
            ['"Hi ', KotlinTokenType::String],
            ['$', KotlinTokenType::TemplateDelimiter],
            ['name', KotlinTokenType::TemplateIdentifier],
            ['!"', KotlinTokenType::String],
        ]];

        yield 'expression template' => ['"${a.b}"', [
            ['"', KotlinTokenType::String],
            ['${', KotlinTokenType::TemplateDelimiter],
            ['a', KotlinTokenType::Identifier],
            ['.', KotlinTokenType::Punctuation],
            ['b', KotlinTokenType::Identifier],
            ['}', KotlinTokenType::TemplateDelimiter],
            ['"', KotlinTokenType::String],
        ]];

        yield 'lambda braces inside a template' => ['"${f { it }}"', [
            ['"', KotlinTokenType::String],
            ['${', KotlinTokenType::TemplateDelimiter],
            ['f', KotlinTokenType::Identifier],
            ['{', KotlinTokenType::Punctuation],
            ['it', KotlinTokenType::Identifier],
            ['}', KotlinTokenType::Punctuation],
            ['}', KotlinTokenType::TemplateDelimiter],
            ['"', KotlinTokenType::String],
        ]];

        yield 'nested string inside a template' => ['"${"in"}"', [
            ['"', KotlinTokenType::String],
            ['${', KotlinTokenType::TemplateDelimiter],
            ['"in"', KotlinTokenType::String],
            ['}', KotlinTokenType::TemplateDelimiter],
            ['"', KotlinTokenType::String],
        ]];

        yield 'unterminated template at end of input' => ['"${x', [
            ['"', KotlinTokenType::String],
            ['${', KotlinTokenType::TemplateDelimiter],
            ['x', KotlinTokenType::Identifier],
        ]];

        yield 'dollar without identifier is literal' => ['"$ $1 end$"', [
            ['"$ $1 end$"', KotlinTokenType::String],
        ]];

        yield 'single-line string stops at line end' => ["\"open\nx", [
            ['"open', KotlinTokenType::String],
            ['x', KotlinTokenType::Identifier],
        ]];

        yield 'backslash before line end' => ["\"a\\\nx", [
            ['"a\\', KotlinTokenType::String],
            ['x', KotlinTokenType::Identifier],
        ]];

        yield 'raw string keeps backslashes and templates' => ['"""a\n$b"""', [
            ['"""a\n', KotlinTokenType::String],
            ['$', KotlinTokenType::TemplateDelimiter],
            ['b', KotlinTokenType::TemplateIdentifier],
            ['"""', KotlinTokenType::String],
        ]];

        yield 'raw string with extra closing quotes' => ['"""x""""', [['"""x""""', KotlinTokenType::String]]];

        yield 'unterminated raw string' => ["\"\"\"open\nstill", [["\"\"\"open\nstill", KotlinTokenType::String]]];

        yield 'char literals' => ["'a' '\\n' '\\u0041' '\\''", [
            ["'a'", KotlinTokenType::CharLiteral],
            ["'\\n'", KotlinTokenType::CharLiteral],
            ["'\\u0041'", KotlinTokenType::CharLiteral],
            ["'\\''", KotlinTokenType::CharLiteral],
        ]];

        yield 'unterminated char literal' => ["'a\nb", [
            ["'a", KotlinTokenType::CharLiteral],
            ['b', KotlinTokenType::Identifier],
        ]];

        yield 'char literal ending with a backslash' => ["'\\", [["'\\", KotlinTokenType::CharLiteral]]];

        yield 'integer literals and suffixes' => ['1_000 0xFF_FF 0b1010 7L 7u 7uL 0xFFUL', [
            ['1_000', KotlinTokenType::Number],
            ['0xFF_FF', KotlinTokenType::Number],
            ['0b1010', KotlinTokenType::Number],
            ['7L', KotlinTokenType::Number],
            ['7u', KotlinTokenType::Number],
            ['7uL', KotlinTokenType::Number],
            ['0xFFUL', KotlinTokenType::Number],
        ]];

        yield 'floating-point literals' => ['3.14 2.5f 1e10 1.5E-3F .5 6e+2', [
            ['3.14', KotlinTokenType::Number],
            ['2.5f', KotlinTokenType::Number],
            ['1e10', KotlinTokenType::Number],
            ['1.5E-3F', KotlinTokenType::Number],
            ['.5', KotlinTokenType::Number],
            ['6e+2', KotlinTokenType::Number],
        ]];

        yield 'exponent marker without digits' => ['1e', [
            ['1', KotlinTokenType::Number],
            ['e', KotlinTokenType::Identifier],
        ]];

        yield 'ranges and member access on numbers' => ['1..10 2.dp', [
            ['1', KotlinTokenType::Number],
            ['..', KotlinTokenType::Operator],
            ['10', KotlinTokenType::Number],
            ['2', KotlinTokenType::Number],
            ['.', KotlinTokenType::Punctuation],
            ['dp', KotlinTokenType::Identifier],
        ]];

        yield 'annotations' => ['@Test @file:JvmName @kotlin.jvm.JvmStatic @get:', [
            ['@Test', KotlinTokenType::Annotation],
            ['@file:JvmName', KotlinTokenType::Annotation],
            ['@kotlin.jvm.JvmStatic', KotlinTokenType::Annotation],
            ['@get', KotlinTokenType::Annotation],
            [':', KotlinTokenType::Punctuation],
        ]];

        yield 'labels' => ['loop@ for return@forEach this@Outer break @x', [
            ['loop@', KotlinTokenType::Label],
            ['for', KotlinTokenType::Keyword],
            ['return', KotlinTokenType::Keyword],
            ['@forEach', KotlinTokenType::Label],
            ['this', KotlinTokenType::Keyword],
            ['@Outer', KotlinTokenType::Label],
            ['break', KotlinTokenType::Keyword],
            ['@x', KotlinTokenType::Annotation],
        ]];

        yield 'bare at sign' => ['@[A]', [
            ['@', KotlinTokenType::Operator],
            ['[', KotlinTokenType::Punctuation],
            ['A', KotlinTokenType::Identifier],
            [']', KotlinTokenType::Punctuation],
        ]];

        yield 'composite keyword operators' => ['as? as?. !is !in !inside', [
            ['as?', KotlinTokenType::Keyword],
            ['as', KotlinTokenType::Keyword],
            ['?.', KotlinTokenType::Operator],
            ['!is', KotlinTokenType::Keyword],
            ['!in', KotlinTokenType::Keyword],
            ['!', KotlinTokenType::Operator],
            ['inside', KotlinTokenType::Identifier],
        ]];

        yield 'longest operator match' => ['=== !== ..< ?: !! :: -> ++ < >', [
            ['===', KotlinTokenType::Operator],
            ['!==', KotlinTokenType::Operator],
            ['..<', KotlinTokenType::Operator],
            ['?:', KotlinTokenType::Operator],
            ['!!', KotlinTokenType::Operator],
            ['::', KotlinTokenType::Operator],
            ['->', KotlinTokenType::Operator],
            ['++', KotlinTokenType::Operator],
            ['<', KotlinTokenType::Operator],
            ['>', KotlinTokenType::Operator],
        ]];

        yield 'generic closing angles stay separate' => ['List<List<Int>>', [
            ['List', KotlinTokenType::Identifier],
            ['<', KotlinTokenType::Operator],
            ['List', KotlinTokenType::Identifier],
            ['<', KotlinTokenType::Operator],
            ['Int', KotlinTokenType::Identifier],
            ['>', KotlinTokenType::Operator],
            ['>', KotlinTokenType::Operator],
        ]];

        yield 'backtick identifiers' => ['`is` `open', [
            ['`is`', KotlinTokenType::Identifier],
            ['`open', KotlinTokenType::Identifier],
        ]];

        yield 'unicode identifiers' => ['val café = π', [
            ['val', KotlinTokenType::Keyword],
            ['café', KotlinTokenType::Identifier],
            ['=', KotlinTokenType::Operator],
            ['π', KotlinTokenType::Identifier],
        ]];

        yield 'unknown characters are preserved' => ['a # b', [
            ['a', KotlinTokenType::Identifier],
            ['#', KotlinTokenType::Punctuation],
            ['b', KotlinTokenType::Identifier],
        ]];
    }

    public function testShebangBecomesAComment(): void
    {
        self::assertSame(
            [['#!/usr/bin/env kotlin', KotlinTokenType::Comment], ['println', KotlinTokenType::Identifier]],
            $this->significantTokens("#!/usr/bin/env kotlin\nprintln"),
        );
        self::assertSame([['#!kotlin', KotlinTokenType::Comment]], $this->significantTokens('#!kotlin'));
    }

    public function testShebangIsOnlyRecognizedAtTheStart(): void
    {
        self::assertSame(
            [['x', KotlinTokenType::Identifier], ['#', KotlinTokenType::Punctuation], ['!', KotlinTokenType::Operator]],
            $this->significantTokens('x #!'),
        );
    }

    public function testWhitespaceRunsAreSingleTokens(): void
    {
        $tokens = (new KotlinLexer())->tokenize("a \t\n  b");

        self::assertCount(3, $tokens);
        self::assertSame(" \t\n  ", $tokens[1]->text);
        self::assertSame(KotlinTokenType::Whitespace, $tokens[1]->type);
    }

    #[DataProvider('roundTripProvider')]
    public function testTokensReproduceTheSource(string $code): void
    {
        $text = implode('', array_map(
            static fn(KotlinToken $token): string => $token->text,
            (new KotlinLexer())->tokenize($code),
        ));

        self::assertSame($code, $text);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function roundTripProvider(): iterable
    {
        yield 'templates' => ['val s = "a ${"b ${c}"} $d"'];
        yield 'unterminated template' => ['"${ open'];
        yield 'raw string' => ["\"\"\"\n  |x\n\"\"\".trimMargin()"];
        yield 'mixed' => ["@file:JvmName(\"X\")\nfun `a b`() = 1_000uL..0xFF # \\"];
    }

    /**
     * @return list<array{string, KotlinTokenType}>
     */
    private function significantTokens(string $code): array
    {
        $tokens = array_filter(
            (new KotlinLexer())->tokenize($code),
            static fn(KotlinToken $token): bool => KotlinTokenType::Whitespace !== $token->type,
        );

        return array_values(array_map(
            static fn(KotlinToken $token): array => [$token->text, $token->type],
            $tokens,
        ));
    }
}
