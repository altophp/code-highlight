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

use Alto\Code\Highlight\Theme\CardulaTheme;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(CardulaTheme::class)]
final class CardulaThemeTest extends ThemeTestCase
{
    public static function themeExpectations(): iterable
    {
        yield 'dark mode' => [new CardulaTheme(), 'Cardula Dark', true, self::prefixedExpectedClasses('cardula-dark-')];
        yield 'light mode' => [new CardulaTheme(dark: false), 'Cardula Light', false, self::prefixedExpectedClasses('cardula-light-')];
    }

    public function testDarkModeIsTheDefault(): void
    {
        self::assertEquals(new CardulaTheme(dark: true), new CardulaTheme());
    }
}
