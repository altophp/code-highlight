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

use Alto\Code\Highlight\Theme\EdoTheme;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(EdoTheme::class)]
final class EdoThemeTest extends ThemeTestCase
{
    public static function themeExpectations(): iterable
    {
        yield 'night mode' => [new EdoTheme(), 'Edo Night', true, self::expectedCssClasses('edo-night-')];
        yield 'day mode' => [new EdoTheme(dark: false), 'Edo Day', false, self::expectedCssClasses('edo-day-')];
    }

    /**
     * @return array<string, string>
     */
    private static function expectedCssClasses(string $prefix): array
    {
        return self::prefixedExpectedClasses($prefix);
    }
}
