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
use Alto\Code\Highlight\Language\YamlLanguage;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(YamlLanguage::class)]
final class YamlLanguageSemanticTest extends SemanticLanguageTestCase
{
    protected function createLanguage(): LanguageInterface
    {
        return new YamlLanguage();
    }

    public function testFlowMappingKeysAreScopedLikeBlockKeys(): void
    {
        $this->assertSemanticTokens(
            'db: {driver: pdo_mysql, port: 3306, debug: true, password: ~}',
            [
                ['db', Scope::Constant],
                [':', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['driver', Scope::Constant],
                [':', Scope::Punctuation],
                ['pdo_mysql', Scope::String],
                [',', Scope::Punctuation],
                ['port', Scope::Constant],
                [':', Scope::Punctuation],
                ['3306', Scope::Number],
                [',', Scope::Punctuation],
                ['debug', Scope::Constant],
                [':', Scope::Punctuation],
                ['true', Scope::Boolean],
                [',', Scope::Punctuation],
                ['password', Scope::Constant],
                [':', Scope::Punctuation],
                ['~', Scope::Null],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testTopLevelAndListItemFlowMappings(): void
    {
        $this->assertSemanticTokens(
            "{a: 1}\n- {b: null}",
            [
                ['{', Scope::Punctuation],
                ['a', Scope::Constant],
                [':', Scope::Punctuation],
                ['1', Scope::Number],
                ['}', Scope::Punctuation],
                ['-', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['b', Scope::Constant],
                [':', Scope::Punctuation],
                ['null', Scope::Null],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testNestedFlowCollections(): void
    {
        $this->assertSemanticTokens(
            'x: [{a: [1, {b: c}]}, {d: e}]',
            [
                ['x', Scope::Constant],
                [':', Scope::Punctuation],
                ['[', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['a', Scope::Constant],
                [':', Scope::Punctuation],
                ['[', Scope::Punctuation],
                ['1', Scope::Number],
                [',', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['b', Scope::Constant],
                [':', Scope::Punctuation],
                ['c', Scope::String],
                ['}', Scope::Punctuation],
                [']', Scope::Punctuation],
                ['}', Scope::Punctuation],
                [',', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['d', Scope::Constant],
                [':', Scope::Punctuation],
                ['e', Scope::String],
                ['}', Scope::Punctuation],
                [']', Scope::Punctuation],
            ],
        );
    }

    public function testQuotedPlainMultiWordAndExplicitKeys(): void
    {
        $this->assertSemanticTokens(
            'm: {"a b": 1, \'c\':2, plain key: yes, ? explicit : value}',
            [
                ['m', Scope::Constant],
                [':', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['"a b"', Scope::Constant],
                [':', Scope::Punctuation],
                ['1', Scope::Number],
                [',', Scope::Punctuation],
                ["'c'", Scope::Constant],
                [':', Scope::Punctuation],
                ['2', Scope::Number],
                [',', Scope::Punctuation],
                ['plain key', Scope::Constant],
                [':', Scope::Punctuation],
                ['yes', Scope::Boolean],
                [',', Scope::Punctuation],
                ['?', Scope::Punctuation],
                ['explicit', Scope::Constant],
                [':', Scope::Punctuation],
                ['value', Scope::String],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testColonsInsideFlowValuesDoNotMakeKeys(): void
    {
        $this->assertSemanticTokens(
            'm: {url: http://h:8080/p, time: 12:30, list: [http://x, a:b]}',
            [
                ['m', Scope::Constant],
                [':', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['url', Scope::Constant],
                [':', Scope::Punctuation],
                ['http://h:8080/p', Scope::String],
                [',', Scope::Punctuation],
                ['time', Scope::Constant],
                [':', Scope::Punctuation],
                ['12:30', Scope::String],
                [',', Scope::Punctuation],
                ['list', Scope::Constant],
                [':', Scope::Punctuation],
                ['[', Scope::Punctuation],
                ['http://x', Scope::String],
                [',', Scope::Punctuation],
                ['a:b', Scope::String],
                [']', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testQuotedValuesInFlowSequencesStayStrings(): void
    {
        $this->assertSemanticTokens(
            "args: ['@service', \"%param%\", !php/const X, -1]",
            [
                ['args', Scope::Constant],
                [':', Scope::Punctuation],
                ['[', Scope::Punctuation],
                ["'@service'", Scope::String],
                [',', Scope::Punctuation],
                ['"%param%"', Scope::String],
                [',', Scope::Punctuation],
                ['!php/const', Scope::Keyword],
                ['X', Scope::String],
                [',', Scope::Punctuation],
                ['-1', Scope::Number],
                [']', Scope::Punctuation],
            ],
        );
    }

    public function testAnchorBeforeFlowMappingAndEmptyMapping(): void
    {
        $this->assertSemanticTokens(
            "a: &anc {k: v}\nb: {}",
            [
                ['a', Scope::Constant],
                [':', Scope::Punctuation],
                ['&anc', Scope::Variable],
                ['{', Scope::Punctuation],
                ['k', Scope::Constant],
                [':', Scope::Punctuation],
                ['v', Scope::String],
                ['}', Scope::Punctuation],
                ['b', Scope::Constant],
                [':', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testMultiLineFlowMapping(): void
    {
        $this->assertSemanticTokens(
            "cfg: {\n  \"a\": 1, b: 2,\n  c: [x, y]\n}\nnext: value",
            [
                ['cfg', Scope::Constant],
                [':', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['"a"', Scope::Constant],
                [':', Scope::Punctuation],
                ['1', Scope::Number],
                [',', Scope::Punctuation],
                ['b', Scope::Constant],
                [':', Scope::Punctuation],
                ['2', Scope::Number],
                [',', Scope::Punctuation],
                ['c', Scope::Constant],
                [':', Scope::Punctuation],
                ['[', Scope::Punctuation],
                ['x', Scope::String],
                [',', Scope::Punctuation],
                ['y', Scope::String],
                [']', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['next', Scope::Constant],
                [':', Scope::Punctuation],
                ['value', Scope::String],
            ],
        );
    }

    public function testBracesInsideABlockScalarDoNotOpenAFlowCollection(): void
    {
        $this->assertSemanticTokens(
            "msg: hello {name: x}\nnext: value",
            [
                ['msg', Scope::Constant],
                [':', Scope::Punctuation],
                ['hello', Scope::String],
                ['{', Scope::Punctuation],
                ['name:', Scope::String],
                ['x', Scope::String],
                ['}', Scope::Punctuation],
                ['next', Scope::Constant],
                [':', Scope::Punctuation],
                ['value', Scope::String],
            ],
        );
    }

    public function testFlowEntriesWithoutKeys(): void
    {
        $this->assertSemanticTokens(
            "s: [a, \"b\", ? , 'c' d]",
            [
                ['s', Scope::Constant],
                [':', Scope::Punctuation],
                ['[', Scope::Punctuation],
                ['a', Scope::String],
                [',', Scope::Punctuation],
                ['"b"', Scope::String],
                [',', Scope::Punctuation],
                ['?', Scope::Punctuation],
                [',', Scope::Punctuation],
                ["'c'", Scope::String],
                ['d', Scope::String],
                [']', Scope::Punctuation],
            ],
        );
    }

    public function testEmptyKeyAndPlainScalarEndingAtAnIndicator(): void
    {
        $this->assertSemanticTokens(
            'e: {: v, k: a:}',
            [
                ['e', Scope::Constant],
                [':', Scope::Punctuation],
                ['{', Scope::Punctuation],
                [':', Scope::Punctuation],
                ['v', Scope::String],
                [',', Scope::Punctuation],
                ['k', Scope::Constant],
                [':', Scope::Punctuation],
                ['a', Scope::String],
                [':', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    #[DataProvider('fixtureProvider')]
    public function testFixtureRoundTrip(string $path): void
    {
        $code = (string) file_get_contents($path);
        $text = implode('', array_map(
            static fn(ParsedToken $token): string => $token->getText(),
            $this->parseCode($code)->getTokens(),
        ));

        self::assertSame($code, $text);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function fixtureProvider(): iterable
    {
        foreach (glob(dirname(__DIR__, 2) . '/Language/yaml/*.{yaml,yml}', \GLOB_BRACE) ?: [] as $path) {
            yield basename($path) => [$path];
        }
    }
}
