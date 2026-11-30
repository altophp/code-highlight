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

use Alto\Code\Highlight\Theme\NoctisTheme;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * NoctisTheme is the deprecated former name of Midnight: same names, classes and colours as before,
 * frozen while Midnight follows the Noctis and Noctis Lux palettes.
 */
#[CoversClass(NoctisTheme::class)]
final class NoctisThemeTest extends ThemeTestCase
{
    public static function themeExpectations(): iterable
    {
        yield 'dark mode' => [new NoctisTheme(), 'Noctis Dark', true, self::prefixedExpectedClasses('noctis-dark-')];
        yield 'light mode' => [new NoctisTheme(dark: false), 'Noctis Light', false, self::prefixedExpectedClasses('noctis-light-')];
    }

    /**
     * @return iterable<string, array{bool, string, string, string}>
     */
    public static function variantProvider(): iterable
    {
        yield 'dark mode' => [true, '#1e1e1e', '#d4d4d4', '312be9c33914c88339abfe704e4a4c90a069dedf79088589c22ae6fdc3963169'];
        yield 'light mode' => [false, '#faf9f5', '#3b4256', '096d344b28cb5f63585771c276675cb190ad0c384dd4eafa861acfa7955b5328'];
    }

    #[DataProvider('variantProvider')]
    public function testKeepsItsFormerPalette(bool $dark, string $background, string $text, string $sha256): void
    {
        $stylesheet = (new NoctisTheme($dark))->getStylesheet();

        self::assertMatchesRegularExpression(sprintf('/\.alto-highlight \{\s*background-color: %s;\s*color: %s;/', $background, $text), $stylesheet);
        self::assertSame($sha256, hash('sha256', $stylesheet));
    }
}
