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

namespace Alto\Code\Highlight\Tests\Unit\Ansi;

use Alto\Code\Highlight\Ansi\AnsiColorMode;
use Alto\Code\Highlight\Ansi\AnsiRenderer;
use Alto\Code\Highlight\Ansi\AnsiStyle;
use Alto\Code\Highlight\Ansi\AnsiTheme;
use Alto\Code\Highlight\Parser\ParsedStream;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;
use Alto\Code\Highlight\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(AnsiRenderer::class)]
final class AnsiRendererTest extends TestCase
{
    private const string RESET = "\e[0m";

    public function testWrapsStyledTokensAndResetsAfterEach(): void
    {
        $output = $this->renderer()->render($this->stream(
            ['echo', Scope::Keyword],
            [' ', Scope::Whitespace],
            ['"hi"', Scope::String],
            [';', Scope::Punctuation],
        ));

        self::assertSame(
            "\e[38;2;255;0;0;1mecho" . self::RESET . " \e[38;2;0;255;0m\"hi\"" . self::RESET . ';',
            $output,
        );
    }

    public function testUsesXterm256Colors(): void
    {
        $output = $this->renderer(AnsiColorMode::Xterm256)->render($this->stream(['echo', Scope::Keyword]));

        self::assertSame("\e[38;5;196;1mecho" . self::RESET, $output);
    }

    public function testDoesNotStyleWhitespaceEvenWhenThemeDefinesIt(): void
    {
        $renderer = new AnsiRenderer(new AnsiTheme([Scope::Whitespace->value => new AnsiStyle('#ffffff')]));

        self::assertSame('  ', $renderer->render($this->stream(['  ', Scope::Whitespace])));
    }

    public function testResetsBeforeEveryLineBreak(): void
    {
        $output = $this->renderer()->render($this->stream(["/* a\nb */", Scope::Comment]));

        self::assertSame("\e[3m/* a" . self::RESET . "\n\e[3mb */" . self::RESET, $output);
    }

    public function testKeepsEmptyLines(): void
    {
        $output = $this->renderer()->render($this->stream(["x\n\n", Scope::Keyword], ['y', Scope::Keyword]));

        self::assertSame(
            "\e[38;2;255;0;0;1mx" . self::RESET . "\n\n\e[38;2;255;0;0;1my" . self::RESET,
            $output,
        );
    }

    public function testRendersEmptyStream(): void
    {
        self::assertSame('', $this->renderer()->render(new ParsedStream([])));
    }

    public function testRendersLineNumbersInDimGutter(): void
    {
        $output = $this->renderer()->render($this->stream(["a\nb", Scope::Punctuation]), lineNumbers: true);

        self::assertSame("\e[2m   1" . self::RESET . " a\n\e[2m   2" . self::RESET . ' b', $output);
    }

    public function testEmphasizesHighlightedLineNumbers(): void
    {
        $output = $this->renderer()->render(
            $this->stream(["a\nb\nc", Scope::Punctuation]),
            lineNumbers: true,
            highlightLines: [2],
        );

        self::assertSame(
            "\e[2m   1" . self::RESET . " a\n\e[1m   2" . self::RESET . " b\n\e[2m   3" . self::RESET . ' c',
            $output,
        );
    }

    public function testIgnoresHighlightedLinesWithoutLineNumbers(): void
    {
        $output = $this->renderer()->render($this->stream(["a\nb", Scope::Punctuation]), highlightLines: [1]);

        self::assertSame("a\nb", $output);
    }

    public function testNumbersTheFirstLineOfEmptyStream(): void
    {
        self::assertSame("\e[2m   1" . self::RESET . ' ', $this->renderer()->render(new ParsedStream([]), lineNumbers: true));
    }

    #[DataProvider('controlCharacterProvider')]
    public function testRemovesControlCharactersFromSource(string $source, string $expected): void
    {
        $output = $this->renderer()->render($this->stream([$source, Scope::Punctuation]));

        self::assertSame($expected, $output);
        self::assertStringNotContainsString("\e", $output);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function controlCharacterProvider(): iterable
    {
        yield 'color sequence' => ["a\e[31mb", 'a[31mb'];
        yield 'clear screen' => ["\e[2J\e[Hx", '[2J[Hx'];
        yield 'operating system command' => ["\e]0;title\x07x", ']0;titlex'];
        yield 'carriage return overwrite' => ["safe\rEVIL", 'safeEVIL'];
        yield 'windows line ending' => ["a\r\nb", "a\nb"];
        yield 'backspace and null byte' => ["a\x08\x00b", 'ab'];
        yield 'delete' => ["a\x7Fb", 'ab'];
        yield 'c1 control sequence introducer' => ["a\u{9B}31mb", 'a31mb'];
        yield 'raw c1 byte is invalid utf-8' => ["a\x9B31mb", 'a?31mb'];
        yield 'tab is preserved' => ["a\tb", "a\tb"];
        yield 'unicode is preserved' => ['café → ok', 'café → ok'];
    }

    public function testRemovesControlCharactersFromStyledTokens(): void
    {
        $output = $this->renderer()->render($this->stream(["// \e[0m\e[31mred", Scope::Comment]));

        self::assertSame("\e[3m// [0m[31mred" . self::RESET, $output);
    }

    private function renderer(AnsiColorMode $colorMode = AnsiColorMode::TrueColor): AnsiRenderer
    {
        return new AnsiRenderer(new AnsiTheme([
            Scope::Keyword->value => new AnsiStyle('#ff0000', bold: true),
            Scope::String->value => new AnsiStyle('#00ff00'),
            Scope::Comment->value => new AnsiStyle(italic: true),
        ]), $colorMode);
    }

    /**
     * @param array{string, Scope} ...$tokens
     */
    private function stream(array ...$tokens): ParsedStream
    {
        return new ParsedStream(array_map(
            static fn(array $token): ParsedToken => new ParsedToken($token[0], $token[1]),
            array_values($tokens),
        ));
    }
}
