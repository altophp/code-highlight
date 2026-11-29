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

use Alto\Code\Highlight\Language\HttpLanguage;
use Alto\Code\Highlight\Language\LanguageInterface;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(HttpLanguage::class)]
final class HttpLanguageSemanticTest extends SemanticLanguageTestCase
{
    protected function createLanguage(): LanguageInterface
    {
        return new HttpLanguage();
    }

    public function testContentTypeParametersKeepTheirWhitespace(): void
    {
        $code = "HTTP/1.1 200 OK\nContent-Type: text/html ;  charset=utf-8;boundary=x; malformed ; empty=";

        $this->assertSemanticTokens(
            $code,
            [
                ['HTTP/1.1', Scope::Keyword],
                [' ', Scope::Whitespace],
                ['200', Scope::Number],
                [' ', Scope::Whitespace],
                ['OK', Scope::String],
                ["\n", Scope::Whitespace],
                ['Content-Type', Scope::Constant],
                [':', Scope::Punctuation],
                [' ', Scope::Whitespace],
                ['text/html', Scope::TypeReference],
                [' ', Scope::Whitespace],
                [';', Scope::Punctuation],
                ['  ', Scope::Whitespace],
                ['charset', Scope::Constant],
                ['=', Scope::Operator],
                ['utf-8', Scope::String],
                [';', Scope::Punctuation],
                ['boundary', Scope::Constant],
                ['=', Scope::Operator],
                ['x', Scope::String],
                [';', Scope::Punctuation],
                [' ', Scope::Whitespace],
                ['malformed', Scope::String],
                [' ', Scope::Whitespace],
                [';', Scope::Punctuation],
                [' ', Scope::Whitespace],
                ['empty', Scope::Constant],
                ['=', Scope::Operator],
            ],
            ignoreWhitespace: false,
        );
        self::assertSame($code, $this->parseCode($code)->toString());
    }

    public function testRequestLineKeepsItsSeparators(): void
    {
        $code = "GET\t/path  HTTP/1.1\nAuthorization: Bearer \t token";

        $this->assertSemanticTokens(
            $code,
            [
                ['GET', Scope::Keyword],
                ["\t", Scope::Whitespace],
                ['/path', Scope::String],
                ['  ', Scope::Whitespace],
                ['HTTP/1.1', Scope::Constant],
                ["\n", Scope::Whitespace],
                ['Authorization', Scope::Constant],
                [':', Scope::Punctuation],
                [' ', Scope::Whitespace],
                ['Bearer', Scope::Keyword],
                [" \t ", Scope::Whitespace],
                ['token', Scope::String],
            ],
            ignoreWhitespace: false,
        );
        self::assertSame($code, $this->parseCode($code)->toString());
    }

    public function testStatusLineKeepsItsSeparators(): void
    {
        $this->assertSemanticTokens(
            "HTTP/1.1  404\tNot Found",
            [
                ['HTTP/1.1', Scope::Keyword],
                ['  ', Scope::Whitespace],
                ['404', Scope::DiagnosticWarning],
                ["\t", Scope::Whitespace],
                ['Not Found', Scope::String],
            ],
            ignoreWhitespace: false,
        );
        $this->assertSemanticTokens(
            'HTTP/1.1 204 ',
            [
                ['HTTP/1.1', Scope::Keyword],
                [' ', Scope::Whitespace],
                ['204', Scope::Number],
                [' ', Scope::Whitespace],
            ],
            ignoreWhitespace: false,
        );
    }

    public function testCrlfLineEndingsStayInTheTokens(): void
    {
        $code = "HTTP/1.1 200 OK\r\nContent-Type: application/json; charset=utf-8\r\n\r\n{}";

        self::assertSame($code, $this->parseCode($code)->toString());
    }
}
