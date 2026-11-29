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
use Alto\Code\Highlight\Ansi\AnsiStyle;
use Alto\Code\Highlight\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(AnsiStyle::class)]
final class AnsiStyleTest extends TestCase
{
    public function testDefaultStyleIsPlain(): void
    {
        $style = new AnsiStyle();

        self::assertTrue($style->isPlain());
        self::assertNull($style->color);
        self::assertSame('', $style->toSgrParameters());
        self::assertSame('', $style->toSgrParameters(AnsiColorMode::Xterm256));
    }

    public function testExposesConstructorValues(): void
    {
        $style = new AnsiStyle('#C084FC', bold: true, italic: true, underline: true);

        self::assertSame('#C084FC', $style->color);
        self::assertTrue($style->bold);
        self::assertTrue($style->italic);
        self::assertTrue($style->underline);
        self::assertFalse($style->isPlain());
    }

    public function testRendersTrueColorForeground(): void
    {
        self::assertSame('38;2;192;132;252', new AnsiStyle('#c084fc')->toSgrParameters());
    }

    public function testExpandsShortHexColor(): void
    {
        self::assertSame('38;2;255;102;0', new AnsiStyle('#f60')->toSgrParameters());
    }

    public function testAppendsAttributesInStableOrder(): void
    {
        $style = new AnsiStyle('#000000', bold: true, italic: true, underline: true);

        self::assertSame('38;2;0;0;0;1;3;4', $style->toSgrParameters());
    }

    public function testRendersAttributesWithoutColor(): void
    {
        self::assertSame('1', new AnsiStyle(bold: true)->toSgrParameters());
        self::assertSame('3', new AnsiStyle(italic: true)->toSgrParameters());
        self::assertSame('4', new AnsiStyle(underline: true)->toSgrParameters());
        self::assertFalse(new AnsiStyle(italic: true)->isPlain());
    }

    #[DataProvider('xterm256Provider')]
    public function testMapsColorToNearestXterm256Entry(string $color, int $expected): void
    {
        self::assertSame(
            '38;5;' . $expected,
            new AnsiStyle($color)->toSgrParameters(AnsiColorMode::Xterm256),
        );
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function xterm256Provider(): iterable
    {
        yield 'black' => ['#000000', 16];
        yield 'white' => ['#ffffff', 231];
        yield 'pure red' => ['#ff0000', 196];
        yield 'mid gray uses grayscale ramp' => ['#808080', 244];
        yield 'near black gray' => ['#080808', 232];
        yield 'light gray' => ['#eeeeee', 255];
        yield 'purple' => ['#c084fc', 141];
        yield 'exact cube entry' => ['#5f87af', 67];
    }

    #[DataProvider('invalidColorProvider')]
    public function testRejectsInvalidColor(string $color): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(sprintf('Invalid ANSI style color "%s"', $color));

        new AnsiStyle($color);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidColorProvider(): iterable
    {
        yield 'named color' => ['red'];
        yield 'missing hash' => ['ff0000'];
        yield 'four digits' => ['#ff00'];
        yield 'non hexadecimal' => ['#gg0000'];
        yield 'escape sequence' => ["#ff0000\e[0m"];
        yield 'trailing line break' => ["#ff0000\n"];
    }
}
