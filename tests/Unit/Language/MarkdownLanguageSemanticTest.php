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
use Alto\Code\Highlight\Language\MarkdownLanguage;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(MarkdownLanguage::class)]
final class MarkdownLanguageSemanticTest extends SemanticLanguageTestCase
{
    protected function createLanguage(): LanguageInterface
    {
        return new MarkdownLanguage();
    }

    public function testHeadingsListsAndFencedCodeBlocks(): void
    {
        $code = <<<'MD'
        # Title

        - Item
        ```php
        echo "Hi";
        ```
        MD;

        $this->assertSemanticTokens(
            $code,
            [
                ['#', Scope::SectionName],
                ['Title', Scope::SectionName],
                ['-', Scope::TagName],
                ['Item', Scope::MarkupText],
                ['```', Scope::Punctuation],
                ['php', Scope::AttributeValue],
                ['echo "Hi";', Scope::String],
                ['```', Scope::Punctuation],
            ],
        );
    }

    public function testHeadingTextKeepsInlineCode(): void
    {
        $this->assertSemanticTokens('## Use `parse()`', [
            ['##', Scope::SectionName],
            ['Use ', Scope::SectionName],
            ['`', Scope::Punctuation],
            ['parse()', Scope::String],
            ['`', Scope::Punctuation],
        ]);
    }

    public function testSetextHeadings(): void
    {
        $this->assertSemanticTokens("Title\n=====\n\nSubtitle\n---", [
            ['Title', Scope::SectionName],
            ['=====', Scope::SectionName],
            ['Subtitle', Scope::SectionName],
            ['---', Scope::SectionName],
        ]);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideThematicBreaks(): iterable
    {
        yield 'dashes' => ['---'];
        yield 'spaced dashes' => ['- - -'];
        yield 'spaced asterisks' => ['* * *'];
        yield 'spaced underscores' => ['_ _ _'];
    }

    #[DataProvider('provideThematicBreaks')]
    public function testThematicBreaks(string $code): void
    {
        $this->assertSemanticTokens("\n" . $code . '  ', [
            [$code, Scope::Punctuation],
        ]);
    }

    public function testFenceMarkersAndInfoString(): void
    {
        $this->assertSemanticTokens("  ~~~~ js  \ncode\n  ~~~~~ ", [
            ['  ', Scope::Whitespace],
            ['~~~~', Scope::Punctuation],
            [' ', Scope::Whitespace],
            ['js', Scope::AttributeValue],
            ['  ', Scope::Whitespace],
            ["\n", Scope::Whitespace],
            ['code', Scope::String],
            ["\n", Scope::Whitespace],
            ['  ', Scope::Whitespace],
            ['~~~~~', Scope::Punctuation],
            [' ', Scope::Whitespace],
        ], ignoreWhitespace: false);
    }

    public function testShorterFenceDoesNotCloseTheBlock(): void
    {
        $this->assertSemanticTokens("````\n```\n````", [
            ['````', Scope::Punctuation],
            ['```', Scope::String],
            ['````', Scope::Punctuation],
        ]);
    }

    public function testIndentedCodeBlockAfterABlankLine(): void
    {
        $this->assertSemanticTokens("Text\n\n    code\n\n    more\nText", [
            ['Text', Scope::MarkupText],
            ['code', Scope::String],
            ['more', Scope::String],
            ['Text', Scope::MarkupText],
        ]);
    }

    public function testIndentedLineInAListIsNotCode(): void
    {
        $this->assertSemanticTokens("- Item\n\n    continued", [
            ['-', Scope::TagName],
            ['Item', Scope::MarkupText],
            ['    continued', Scope::MarkupText],
        ]);
    }

    public function testListMarkersAndTaskBoxes(): void
    {
        $this->assertSemanticTokens("1. One\n2) Two\n* [x] Done\n+ [ ] Open", [
            ['1', Scope::Number],
            ['.', Scope::Punctuation],
            ['One', Scope::MarkupText],
            ['2', Scope::Number],
            [')', Scope::Punctuation],
            ['Two', Scope::MarkupText],
            ['*', Scope::TagName],
            ['[x]', Scope::Keyword],
            ['Done', Scope::MarkupText],
            ['+', Scope::TagName],
            ['[ ]', Scope::Keyword],
            ['Open', Scope::MarkupText],
        ]);
    }

    public function testBlockquoteTextTakesTheMarkerScope(): void
    {
        $this->assertSemanticTokens(">> Quote with **bold**\n> - item", [
            ['>> ', Scope::TagName],
            ['Quote with ', Scope::TagName],
            ['**', Scope::Punctuation],
            ['bold', Scope::Keyword],
            ['**', Scope::Punctuation],
            ['> ', Scope::TagName],
            ['-', Scope::TagName],
            ['item', Scope::TagName],
        ]);
    }

    public function testEmphasisDelimitersArePunctuation(): void
    {
        $this->assertSemanticTokens('**bold *nested* text** ~~gone~~ ___all___', [
            ['**', Scope::Punctuation],
            ['bold ', Scope::Keyword],
            ['*', Scope::Punctuation],
            ['nested', Scope::Keyword],
            ['*', Scope::Punctuation],
            [' text', Scope::Keyword],
            ['**', Scope::Punctuation],
            [' ', Scope::MarkupText],
            ['~~', Scope::Punctuation],
            ['gone', Scope::Keyword],
            ['~~', Scope::Punctuation],
            [' ', Scope::MarkupText],
            ['___', Scope::Punctuation],
            ['all', Scope::Keyword],
            ['___', Scope::Punctuation],
        ]);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideTextWithoutEmphasis(): iterable
    {
        yield 'spaced asterisks' => ['2 * 3 * 4'];
        yield 'snake case' => ['snake_case_name'];
        yield 'lone asterisk' => ['a lone * here'];
        yield 'single tilde' => ['~approx~'];
        yield 'unclosed backtick' => ['a lone ` here'];
    }

    #[DataProvider('provideTextWithoutEmphasis')]
    public function testDelimitersWithoutAMatchStayText(string $code): void
    {
        $this->assertSemanticTokens($code, [[$code, Scope::MarkupText]]);
    }

    public function testLongLineOfUnmatchedOpenersStaysText(): void
    {
        $code = str_repeat('**a ~~b _c ', 5000);

        $this->assertSemanticTokens($code, [[$code, Scope::MarkupText]]);
    }

    public function testCodeSpanWithDoubleBackticks(): void
    {
        $this->assertSemanticTokens('``a ` b``', [
            ['``', Scope::Punctuation],
            ['a ` b', Scope::String],
            ['``', Scope::Punctuation],
        ]);
    }

    public function testEscapesDoNotOpenEmphasis(): void
    {
        $this->assertSemanticTokens('\*not italic\*', [
            ['\*', Scope::String],
            ['not italic', Scope::MarkupText],
            ['\*', Scope::String],
        ]);
    }

    public function testInlineLinkAndImage(): void
    {
        $this->assertSemanticTokens('[Docs](https://example.com "Title") ![Alt](a.png)', [
            ['[', Scope::Punctuation],
            ['Docs', Scope::MarkupText],
            ['](', Scope::Punctuation],
            ['https://example.com', Scope::AttributeValue],
            ['"Title"', Scope::String],
            [')', Scope::Punctuation],
            [' ', Scope::MarkupText],
            ['![', Scope::Punctuation],
            ['Alt', Scope::MarkupText],
            ['](', Scope::Punctuation],
            ['a.png', Scope::AttributeValue],
            [')', Scope::Punctuation],
        ]);
    }

    public function testReferenceLinksAndDefinitions(): void
    {
        $this->assertSemanticTokens("[Docs][ref] and [short]\n[ref]: https://example.com 'Title'", [
            ['[', Scope::Punctuation],
            ['Docs', Scope::MarkupText],
            ['][', Scope::Punctuation],
            ['ref', Scope::AttributeName],
            [']', Scope::Punctuation],
            [' and ', Scope::MarkupText],
            ['[', Scope::Punctuation],
            ['short', Scope::MarkupText],
            [']', Scope::Punctuation],
            ['[', Scope::Punctuation],
            ['ref', Scope::AttributeName],
            [']:', Scope::Punctuation],
            ['https://example.com', Scope::AttributeValue],
            ["'Title'", Scope::String],
        ]);
    }

    public function testFootnotes(): void
    {
        $this->assertSemanticTokens("Text[^1].\n[^1]: Note.", [
            ['Text', Scope::MarkupText],
            ['[', Scope::Punctuation],
            ['^', Scope::Punctuation],
            ['1', Scope::AttributeName],
            [']', Scope::Punctuation],
            ['.', Scope::MarkupText],
            ['[', Scope::Punctuation],
            ['^', Scope::Punctuation],
            ['1', Scope::AttributeName],
            [']:', Scope::Punctuation],
            [' Note.', Scope::MarkupText],
        ]);
    }

    public function testAutolinks(): void
    {
        $this->assertSemanticTokens('<https://example.com> <me@example.com>', [
            ['<', Scope::Punctuation],
            ['https://example.com', Scope::AttributeValue],
            ['>', Scope::Punctuation],
            [' ', Scope::MarkupText],
            ['<', Scope::Punctuation],
            ['me@example.com', Scope::AttributeValue],
            ['>', Scope::Punctuation],
        ]);
    }

    public function testInlineHtmlAndComments(): void
    {
        $this->assertSemanticTokens('<a href="/x" hidden>Go</a> <!-- note -->', [
            ['<', Scope::TagName],
            ['a', Scope::TagName],
            ['href', Scope::TagAttributeName],
            ['=', Scope::Punctuation],
            ['"/x"', Scope::TagAttributeValue],
            ['hidden', Scope::TagAttributeName],
            ['>', Scope::TagName],
            ['Go', Scope::MarkupText],
            ['</', Scope::TagName],
            ['a', Scope::TagName],
            ['>', Scope::TagName],
            [' ', Scope::MarkupText],
            ['<!-- note -->', Scope::Comment],
        ]);
    }

    public function testTableRows(): void
    {
        $this->assertSemanticTokens("| A | `b` |\n|:--|--:|", [
            ['|', Scope::Punctuation],
            [' A ', Scope::MarkupText],
            ['|', Scope::Punctuation],
            [' ', Scope::MarkupText],
            ['`', Scope::Punctuation],
            ['b', Scope::String],
            ['`', Scope::Punctuation],
            [' ', Scope::MarkupText],
            ['|', Scope::Punctuation],
            ['|', Scope::Punctuation],
            [':--', Scope::Punctuation],
            ['|', Scope::Punctuation],
            ['--:', Scope::Punctuation],
            ['|', Scope::Punctuation],
        ]);
    }
}
