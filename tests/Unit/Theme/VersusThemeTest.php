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

use Alto\Code\Highlight\Theme\VersusTheme;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(VersusTheme::class)]
final class VersusThemeTest extends ThemeTestCase
{
    public static function themeExpectations(): iterable
    {
        yield 'dark mode' => [new VersusTheme(), 'Versus Dark', true, self::expectedCssClasses('versus-dark-')];
        yield 'light mode' => [new VersusTheme(dark: false), 'Versus Light', false, self::expectedCssClasses('versus-light-')];
    }

    /**
     * @return array<string, string>
     */
    private static function expectedCssClasses(string $prefix): array
    {
        return self::prefixedExpectedClasses($prefix);
    }
}
