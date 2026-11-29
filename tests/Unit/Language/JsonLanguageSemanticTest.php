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

use Alto\Code\Highlight\Language\JsonLanguage;
use Alto\Code\Highlight\Language\LanguageInterface;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(JsonLanguage::class)]
final class JsonLanguageSemanticTest extends SemanticLanguageTestCase
{
    protected function createLanguage(): LanguageInterface
    {
        return new JsonLanguage();
    }

    public function testObjectLiteralsAreTokenizedWithCanonicalScopes(): void
    {
        $this->assertSemanticTokens(
            '{ "name": "Alto", "enabled": true, "count": 42, "items": null }',
            [
                ['{', Scope::Punctuation],
                ['"name"', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['"Alto"', Scope::String],
                [',', Scope::Punctuation],
                ['"enabled"', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['true', Scope::Boolean],
                [',', Scope::Punctuation],
                ['"count"', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['42', Scope::Number],
                [',', Scope::Punctuation],
                ['"items"', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['null', Scope::Null],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testArrayLiteralsCoverStringsNumbersAndBooleans(): void
    {
        $this->assertSemanticTokens(
            '[ "A", -1.5, false, {"inner": []} ]',
            [
                ['[', Scope::Punctuation],
                ['"A"', Scope::String],
                [',', Scope::Punctuation],
                ['-1.5', Scope::Number],
                [',', Scope::Punctuation],
                ['false', Scope::Boolean],
                [',', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['"inner"', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['[', Scope::Punctuation],
                [']', Scope::Punctuation],
                ['}', Scope::Punctuation],
                [']', Scope::Punctuation],
            ],
        );
    }

    public function testEveryEscapeStaysInsideItsString(): void
    {
        $this->assertSemanticTokens(
            <<<'JSON'
                {"escapes": "\" \\ \/ \b \f \n \r \t \u00e9 \ud83d\ude00 end"}
                JSON,
            [
                ['{', Scope::Punctuation],
                ['"escapes"', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['"\" \\\\ \/ \b \f \n \r \t \u00e9 \ud83d\ude00 end"', Scope::String],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testEscapedBackslashBeforeTheClosingQuoteEndsTheString(): void
    {
        $this->assertSemanticTokens(
            <<<'JSON'
                {"quotes": "Quote: \" and backslash: \\", "even": "\\\\", "next": 1}
                JSON,
            [
                ['{', Scope::Punctuation],
                ['"quotes"', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['"Quote: \" and backslash: \\\\"', Scope::String],
                [',', Scope::Punctuation],
                ['"even"', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['"\\\\\\\\"', Scope::String],
                [',', Scope::Punctuation],
                ['"next"', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['1', Scope::Number],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testUnterminatedStringRunsToTheEndOfTheInput(): void
    {
        $this->assertSemanticTokens(
            '["open \"',
            [
                ['[', Scope::Punctuation],
                ['"open \"', Scope::String],
            ],
        );
    }

    #[DataProvider('provideLineBreaks')]
    public function testUnterminatedStringEndsAtTheLineBreak(string $break): void
    {
        // "x\\" closes the string, so the second quote of the line opens one that never closes.
        $code = '{"a": "x\\\\" tail", ' . $break . '  "b": 1.5e-5, "c\\n\\"": [true]}';

        $this->assertSemanticTokens(
            $code,
            [
                ['{', Scope::Punctuation],
                ['"a"', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['"x\\\\"', Scope::String],
                ['tail', Scope::MarkupText],
                ['", ', Scope::String],
                ['"b"', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['1.5e-5', Scope::Number],
                [',', Scope::Punctuation],
                ['"c\\n\\""', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['[', Scope::Punctuation],
                ['true', Scope::Boolean],
                [']', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
        self::assertSame($code, $this->parseCode($code)->toString());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideLineBreaks(): iterable
    {
        yield 'LF' => ["\n"];
        yield 'CRLF' => ["\r\n"];
        yield 'CR' => ["\r"];
    }

    public function testEscapedLineBreakDoesNotJoinTheNextLine(): void
    {
        $this->assertSemanticTokens(
            "[\"a\\\n\"b\"]",
            [
                ['[', Scope::Punctuation],
                ['"a\\', Scope::String],
                ['"b"', Scope::String],
                [']', Scope::Punctuation],
            ],
        );
    }

    public function testInvalidJsonKeepsEveryByteAsPlainText(): void
    {
        // The string closes after "x\\", so the rest of the line is invalid JSON.
        $code = <<<'JSON'
            {"a": "x\\" tail é\\\\", "b": 1}
            JSON;

        $this->assertSemanticTokens(
            $code,
            [
                ['{', Scope::Punctuation],
                ['"a"', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['"x\\\\"', Scope::String],
                ['tail', Scope::MarkupText],
                ['é\\\\\\\\', Scope::MarkupText],
                ['", "', Scope::String],
                ['b', Scope::MarkupText],
                ['": 1}', Scope::String],
            ],
        );
        self::assertSame($code, $this->parseCode($code)->toString());
    }

    public function testLiteralPrefixFollowedByLettersSplitsIntoLiteralAndPlainText(): void
    {
        $this->assertSemanticTokens(
            '[nullish, falsehood]',
            [
                ['[', Scope::Punctuation],
                ['null', Scope::Null],
                ['ish', Scope::MarkupText],
                [',', Scope::Punctuation],
                ['false', Scope::Boolean],
                ['hood', Scope::MarkupText],
                [']', Scope::Punctuation],
            ],
        );
    }
}
