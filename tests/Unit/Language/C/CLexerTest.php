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

namespace Alto\Code\Highlight\Tests\Unit\Language\C;

use Alto\Code\Highlight\Language\C\CDialect;
use Alto\Code\Highlight\Language\C\CLexer;
use Alto\Code\Highlight\Language\C\CToken;
use Alto\Code\Highlight\Language\C\CTokenType;
use Alto\Code\Highlight\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(CLexer::class)]
#[CoversClass(CDialect::class)]
#[CoversClass(CToken::class)]
#[CoversClass(CTokenType::class)]
final class CLexerTest extends TestCase
{
    public function testDefaultsToTheCDialect(): void
    {
        $tokens = (new CLexer())->tokenize('class');

        self::assertSame(CTokenType::Identifier, $tokens[0]->type);
    }

    /**
     * @param list<array{string, CTokenType}> $expected
     */
    #[DataProvider('tokenProvider')]
    public function testTokenizes(CDialect $dialect, string $code, array $expected): void
    {
        $tokens = array_values(array_filter(
            (new CLexer($dialect))->tokenize($code),
            static fn(CToken $token): bool => CTokenType::Whitespace !== $token->type,
        ));

        self::assertSame($expected, array_map(static fn(CToken $token): array => [$token->text, $token->type], $tokens));
    }

    /**
     * @return iterable<string, array{CDialect, string, list<array{string, CTokenType}>}>
     */
    public static function tokenProvider(): iterable
    {
        yield 'directive with spaces and header name' => [CDialect::C, "  #  include <sys/types.h>\n", [
            ['#  include', CTokenType::Directive],
            ['<sys/types.h>', CTokenType::HeaderName],
        ]];

        yield 'hash in the middle of a line is an operator' => [CDialect::C, 'a # b ## c', [
            ['a', CTokenType::Identifier],
            ['#', CTokenType::Operator],
            ['b', CTokenType::Identifier],
            ['##', CTokenType::Operator],
            ['c', CTokenType::Identifier],
        ]];

        yield 'macro name only directly after the directive' => [CDialect::C, '#define NAME OTHER', [
            ['#define', CTokenType::Directive],
            ['NAME', CTokenType::MacroName],
            ['OTHER', CTokenType::Identifier],
        ]];

        yield 'angle brackets after an include argument are operators' => [CDialect::C, '#include HEADER <x>', [
            ['#include', CTokenType::Directive],
            ['HEADER', CTokenType::Identifier],
            ['<', CTokenType::Operator],
            ['x', CTokenType::Identifier],
            ['>', CTokenType::Operator],
        ]];

        yield 'directive message with continuation' => [CDialect::C, "#warning first \\\nsecond\nint", [
            ['#warning', CTokenType::Directive],
            ["first \\\nsecond", CTokenType::DirectiveMessage],
            ['int', CTokenType::Keyword],
        ]];

        yield 'line continuation outside a directive' => [CDialect::C, "a \\\n b", [
            ['a', CTokenType::Identifier],
            ["\\\n", CTokenType::LineContinuation],
            ['b', CTokenType::Identifier],
        ]];

        yield 'line comment continued by a backslash' => [CDialect::C, "// one \\\n two\nx", [
            ["// one \\\n two", CTokenType::Comment],
            ['x', CTokenType::Identifier],
        ]];

        yield 'string escapes and prefixes' => [CDialect::C, 'L"a\"b" u8"c" u"d" U"e" "f\\\\"', [
            ['L"a\"b"', CTokenType::String],
            ['u8"c"', CTokenType::String],
            ['u"d"', CTokenType::String],
            ['U"e"', CTokenType::String],
            ['"f\\\\"', CTokenType::String],
        ]];

        yield 'char literals' => [CDialect::C, "'\\'' L'x' u8'y' 'ab'", [
            ["'\\''", CTokenType::String],
            ["L'x'", CTokenType::String],
            ["u8'y'", CTokenType::String],
            ["'ab'", CTokenType::String],
        ]];

        yield 'prefix letters alone are identifiers' => [CDialect::C, 'u U L u8 R', [
            ['u', CTokenType::Identifier],
            ['U', CTokenType::Identifier],
            ['L', CTokenType::Identifier],
            ['u8', CTokenType::Identifier],
            ['R', CTokenType::Identifier],
        ]];

        yield 'string ending a line is not continued' => [CDialect::C, "\"open\nx", [
            ['"open', CTokenType::String],
            ['x', CTokenType::Identifier],
        ]];

        yield 'numbers' => [CDialect::C, ".5 1. 0x1Fp-2 0755 10e+3L 0xE+1", [
            ['.5', CTokenType::Number],
            ['1.', CTokenType::Number],
            ['0x1Fp-2', CTokenType::Number],
            ['0755', CTokenType::Number],
            ['10e+3L', CTokenType::Number],
            ['0xE+1', CTokenType::Number],
        ]];

        yield 'operators by length' => [CDialect::Cpp, 'a<<=b<=>c->*d...e.*f::g', [
            ['a', CTokenType::Identifier],
            ['<<=', CTokenType::Operator],
            ['b', CTokenType::Identifier],
            ['<=>', CTokenType::Operator],
            ['c', CTokenType::Identifier],
            ['->*', CTokenType::Operator],
            ['d', CTokenType::Identifier],
            ['...', CTokenType::Operator],
            ['e', CTokenType::Identifier],
            ['.*', CTokenType::Operator],
            ['f', CTokenType::Identifier],
            ['::', CTokenType::Operator],
            ['g', CTokenType::Identifier],
        ]];

        yield 'literal words' => [CDialect::Cpp, 'true false nullptr NULL', [
            ['true', CTokenType::BooleanLiteral],
            ['false', CTokenType::BooleanLiteral],
            ['nullptr', CTokenType::NullLiteral],
            ['NULL', CTokenType::NullLiteral],
        ]];

        yield 'nested attribute brackets' => [CDialect::Cpp, '[[a(b[1])]] x[y[0]]', [
            ['[[', CTokenType::AttributeOpen],
            ['a', CTokenType::Identifier],
            ['(', CTokenType::Punctuation],
            ['b', CTokenType::Identifier],
            ['[', CTokenType::Punctuation],
            ['1', CTokenType::Number],
            [']', CTokenType::Punctuation],
            [')', CTokenType::Punctuation],
            [']]', CTokenType::AttributeClose],
            ['x', CTokenType::Identifier],
            ['[', CTokenType::Punctuation],
            ['y', CTokenType::Identifier],
            ['[', CTokenType::Punctuation],
            ['0', CTokenType::Number],
            [']', CTokenType::Punctuation],
            [']', CTokenType::Punctuation],
        ]];

        yield 'raw string with delimiter' => [CDialect::Cpp, 'R"--(a)" b)--"x', [
            ['R"--(a)" b)--"x', CTokenType::String],
        ]];

        yield 'raw string prefixes' => [CDialect::Cpp, 'LR"(a)" uR"(b)" UR"(c)" u8R"(d)"', [
            ['LR"(a)"', CTokenType::String],
            ['uR"(b)"', CTokenType::String],
            ['UR"(c)"', CTokenType::String],
            ['u8R"(d)"', CTokenType::String],
        ]];

        yield 'cpp import header name' => [CDialect::Cpp, 'import <vector>;', [
            ['import', CTokenType::Identifier],
            ['<vector>', CTokenType::HeaderName],
            [';', CTokenType::Punctuation],
        ]];

        yield 'c import is an identifier' => [CDialect::C, 'import <vector>', [
            ['import', CTokenType::Identifier],
            ['<', CTokenType::Operator],
            ['vector', CTokenType::Identifier],
            ['>', CTokenType::Operator],
        ]];

        yield 'unknown characters' => [CDialect::C, '@`\\', [
            ['@', CTokenType::Unknown],
            ['`', CTokenType::Unknown],
            ['\\', CTokenType::Unknown],
        ]];
    }

    public function testTokensCoverEveryByte(): void
    {
        $code = "#include <a.h>\n/* c */ int main() { return u8\"\u{e9}\"[0] + 'x'; } // end\n";

        $text = implode('', array_map(
            static fn(CToken $token): string => $token->text,
            (new CLexer(CDialect::Cpp))->tokenize($code),
        ));

        self::assertSame($code, $text);
    }
}
