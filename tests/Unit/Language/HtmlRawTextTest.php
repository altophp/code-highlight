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
use Alto\Code\Highlight\Language\AbstractHtmlLanguage;
use Alto\Code\Highlight\Language\HtmlLanguage;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * End of the raw text of <script> and <style> elements, as in the HTML tokenizer.
 */
#[CoversClass(HtmlLanguage::class)]
#[CoversClass(AbstractHtmlLanguage::class)]
final class HtmlRawTextTest extends TestCase
{
    private const array CLOSING = [
        ['</', Scope::TagName],
        ['script', Scope::TagName],
        ['>', Scope::TagName],
    ];

    public function testClosingTagInsideAJavaScriptStringEndsTheScript(): void
    {
        self::assertSame([
            ['<', Scope::TagName],
            ['script', Scope::TagName],
            ['>', Scope::TagName],
            ['a', Scope::Variable],
            ['=', Scope::Operator],
            ['"', Scope::String],
            ...self::CLOSING,
            ['";', Scope::MarkupText],
            ...self::CLOSING,
        ], $this->tokens('<script>a = "</script>";</script>'));
    }

    public function testApostropheInAScriptCommentDoesNotSwallowTheDocument(): void
    {
        $tokens = $this->tokens("<script>\n// don't\n</script>\n<p class=\"x\">Hi</p>");

        self::assertSame(['// don\'t', Scope::Comment], $tokens[3]);
        self::assertSame([
            ...self::CLOSING,
            ['<', Scope::TagName],
            ['p', Scope::TagName],
            ['class', Scope::TagAttributeName],
            ['=', Scope::Punctuation],
            ['"x"', Scope::TagAttributeValue],
            ['>', Scope::TagName],
            ['Hi', Scope::MarkupText],
            ['</', Scope::TagName],
            ['p', Scope::TagName],
            ['>', Scope::TagName],
        ], array_slice($tokens, 4));
    }

    public function testApostropheInAStyleCommentDoesNotSwallowTheDocument(): void
    {
        $tokens = $this->tokens("<style>/* it's */ a {}</style><b>x</b>");

        self::assertSame([
            ['</', Scope::TagName],
            ['style', Scope::TagName],
            ['>', Scope::TagName],
            ['<', Scope::TagName],
            ['b', Scope::TagName],
            ['>', Scope::TagName],
            ['x', Scope::MarkupText],
            ['</', Scope::TagName],
            ['b', Scope::TagName],
            ['>', Scope::TagName],
        ], array_slice($tokens, -10));
    }

    public function testClosingTagNameIsCaseInsensitiveAndMayBeFollowedBySpace(): void
    {
        self::assertSame([
            ['</', Scope::TagName],
            ['SCRIPT', Scope::TagName],
            ['>', Scope::TagName],
            ['x', Scope::MarkupText],
        ], array_slice($this->tokens('<script>a = 1;</SCRIPT >x'), -4));
    }

    public function testLongerTagNameDoesNotEndTheScript(): void
    {
        $tokens = $this->tokens('<script>a = "</scripts>";</script>');

        self::assertContains(['"</scripts>"', Scope::String], $tokens);
        self::assertSame(self::CLOSING, array_slice($tokens, -3));
    }

    public function testSvgCdataSectionProtectsTheClosingTag(): void
    {
        $tokens = $this->tokens('<svg><script><![CDATA[ s = "</script>"; ]]></script><rect/></svg>', 'svg');

        self::assertContains(['"</script>"', Scope::String], $tokens);
        self::assertSame([
            ...self::CLOSING,
            ['<', Scope::TagName],
            ['rect', Scope::TagName],
            ['/', Scope::TagName],
            ['>', Scope::TagName],
            ['</', Scope::TagName],
            ['svg', Scope::TagName],
            ['>', Scope::TagName],
        ], array_slice($tokens, -10));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unclosedProvider(): iterable
    {
        yield 'no closing tag' => ['<script>a = 1;'];
        yield 'closing tag at the end' => ['<script>a = 1;</script'];
        yield 'unclosed svg cdata' => ['<svg><script><![CDATA[ a = 1; </script>'];
    }

    #[DataProvider('unclosedProvider')]
    public function testUnclosedRawTextKeepsTheSource(string $code): void
    {
        $language = str_starts_with($code, '<svg>') ? 'svg' : 'html';
        $text = implode('', array_map(
            static fn(ParsedToken $token): string => $token->getText(),
            new CodeParser()->parse($code, $language)->getTokens(),
        ));

        self::assertSame($code, $text);
    }

    /**
     * @return list<array{string, Scope}>
     */
    private function tokens(string $code, string $language = 'html'): array
    {
        $tokens = [];
        foreach (new CodeParser()->parse($code, $language)->getTokens() as $token) {
            if (Scope::Whitespace !== $token->getScope()) {
                $tokens[] = [$token->getText(), $token->getScope()];
            }
        }

        return $tokens;
    }
}
