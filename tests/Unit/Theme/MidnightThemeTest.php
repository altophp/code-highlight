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

namespace Alto\Code\Highlight\Tests\Unit\Theme;

use Alto\Code\Highlight\Theme\MidnightTheme;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(MidnightTheme::class)]
final class MidnightThemeTest extends ThemeTestCase
{
    public static function themeExpectations(): iterable
    {
        yield 'dark mode' => [new MidnightTheme(), 'Midnight Dark', true, self::expectedCssClasses('midnight-dark-')];
        yield 'light mode' => [new MidnightTheme(dark: false), 'Midnight Light', false, self::expectedCssClasses('midnight-light-')];
    }

    /**
     * @return array<string, string>
     */
    private static function expectedCssClasses(string $prefix): array
    {
        return self::prefixedExpectedClasses($prefix);
    }

    /**
     * @return iterable<string, array{bool, string, string}>
     */
    public static function paletteProvider(): iterable
    {
        yield 'dark mode follows Noctis' => [true, '#052529', '#b2cacd'];
        yield 'light mode follows Noctis Lux' => [false, '#fef8ec', '#005661'];
    }

    #[DataProvider('paletteProvider')]
    public function testUsesTheNoctisBackgroundAndText(bool $dark, string $background, string $text): void
    {
        self::assertMatchesRegularExpression(
            sprintf('/\.alto-highlight \{\s*background-color: %s;\s*color: %s;/', $background, $text),
            (new MidnightTheme($dark))->getStylesheet(),
        );
    }
}
