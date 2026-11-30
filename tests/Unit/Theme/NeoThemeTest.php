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

use Alto\Code\Highlight\Theme\NeoTheme;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(NeoTheme::class)]
final class NeoThemeTest extends ThemeTestCase
{
    public static function themeExpectations(): iterable
    {
        yield 'dark mode' => [new NeoTheme(), 'Neo Dark', true, self::expectedCssClasses('neo-dark-')];
        yield 'light mode' => [new NeoTheme(dark: false), 'Neo Light', false, self::expectedCssClasses('neo-light-')];
    }

    /**
     * @return array<string, string>
     */
    private static function expectedCssClasses(string $prefix): array
    {
        return self::prefixedExpectedClasses($prefix);
    }
}
