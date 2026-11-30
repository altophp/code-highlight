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
use Alto\Code\Highlight\Language\LanguageInterface;
use Alto\Code\Highlight\Language\MarkdownLanguage;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Checks that Markdown token texts rebuild the source byte for byte, on every
 * fixture and example input and on headings and list markers in particular.
 */
#[CoversClass(MarkdownLanguage::class)]
final class MarkdownRoundTripTest extends SemanticLanguageTestCase
{
    private const string ROOT = __DIR__ . '/../../..';

    protected function createLanguage(): LanguageInterface
    {
        return new MarkdownLanguage();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideInputs(): iterable
    {
        $paths = glob(self::ROOT . '/tests/Language/markdown/*.md') ?: [];
        $paths[] = self::ROOT . '/examples/languages/markdown.md';

        foreach ($paths as $path) {
            $relative = substr($path, strlen(self::ROOT) + 1);

            yield $relative => [$relative];
        }
    }

    /**
     * MarkdownLanguage::parse() keeps fenced code blocks as strings, so this checks
     * the Markdown parser alone. Embedded languages are checked by their own tests.
     */
    #[DataProvider('provideInputs')]
    public function testTokenTextsRebuildTheInput(string $path): void
    {
        $source = file_get_contents(self::ROOT . '/' . $path);
        self::assertIsString($source);

        self::assertSame($source, $this->parseCode($source)->toString());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideHeadingsAndLists(): iterable
    {
        foreach (range(1, 6) as $level) {
            yield "ATX heading level {$level}" => [str_repeat('#', $level) . ' Title'];
        }

        yield 'seven hashes are not a heading' => ['####### Title'];
        yield 'several spaces after the marker' => ['##   Title'];
        yield 'tab after the marker' => ["#\tTitle"];
        yield 'closing sequence' => ['## Title ##'];
        yield 'closing sequence and trailing spaces' => ['### Title ###   '];
        yield 'inline code, emphasis and link' => ['## Use `parse()` with *care* and [docs](https://example.com)'];
        yield 'indented heading' => ['   ## Title'];
        yield 'empty heading' => ['#'];
        yield 'hash without space' => ['#hashtag'];
        yield 'setext heading level 1' => ["Title\n====="];
        yield 'setext heading level 2' => ["Title\n-----"];
        yield 'heading in a block quote' => ['> ## Quoted title'];
        yield 'heading in a list item' => ['- ## Listed title'];
        yield 'list item with several spaces' => ['-   Item'];
        yield 'ordered list item with a tab' => ["1.\tItem"];
        yield 'nested list item with several spaces' => ['    *   Nested'];
        yield 'document with a closed code block' => [
            "#  Title\n\n##\tSection ##\n\n-   one\n2.  two\n\n```php\necho 1;\n```\n\n> ### Quote\n",
        ];
    }

    #[DataProvider('provideHeadingsAndLists')]
    public function testHeadingsAndListsKeepEveryByte(string $code): void
    {
        self::assertSame($code, (new CodeParser())->parse($code, 'markdown')->toString());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideBlocksAndInlines(): iterable
    {
        yield 'thematic break with trailing spaces' => ["Text\n\n* * *   \n"];
        yield 'unclosed emphasis and code' => ['**open *one `tick ~~strike ![img [link](url'];
        yield 'link with spaces and empty parts' => ['[](u) [t]() [a b](c d) [x][] ![y]'];
        yield 'escapes at the end' => ['a\\* b\\'];
        yield 'table with empty cells' => ["| a || b |\n|---|:-:|\n||x||"];
        yield 'inline HTML and broken tags' => ["<div class='a b' data-x=1 >x</div> <br/> <a <b"];
        yield 'autolinks and comment' => ['<https://x.y> <a@b.c> <!-- c --> <!-- open'];
        yield 'definitions' => ["[a]: <u> \"t\"  \n   [^b]: note\n[c]:"];
        yield 'tilde fence with tabs' => ["~~~\tphp\t\ncode\n~~~\t"];
        yield 'unclosed fence' => ["```\ncode\n\n"];
        yield 'indented code with tabs' => ["\n\tcode\n\n    more\n"];
        yield 'nested quote with list' => ["  >> - [x] done\n>"];
    }

    #[DataProvider('provideBlocksAndInlines')]
    public function testBlocksAndInlinesKeepEveryByte(string $code): void
    {
        self::assertSame($code, $this->parseCode($code)->toString());
    }

    public function testWhitespaceAfterTheHeadingMarkerIsKept(): void
    {
        $this->assertSemanticTokens('##   Title', [
            ['##', Scope::SectionName],
            ['   ', Scope::Whitespace],
            ['Title', Scope::SectionName],
        ], ignoreWhitespace: false);
    }

    public function testTabAfterTheHeadingMarkerIsKept(): void
    {
        $this->assertSemanticTokens("######\tTitle ######", [
            ['######', Scope::SectionName],
            ["\t", Scope::Whitespace],
            ['Title ######', Scope::SectionName],
        ], ignoreWhitespace: false);
    }

    public function testWhitespaceAfterTheListMarkerIsKept(): void
    {
        $this->assertSemanticTokens("-   Item\n1.\tStep", [
            ['-', Scope::TagName],
            ['   ', Scope::Whitespace],
            ['Item', Scope::MarkupText],
            ["\n", Scope::Whitespace],
            ['1', Scope::Number],
            ['.', Scope::Punctuation],
            ["\t", Scope::Whitespace],
            ['Step', Scope::MarkupText],
        ], ignoreWhitespace: false);
    }
}
