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

use Alto\Code\Highlight\Theme\CafeinTheme;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(CafeinTheme::class)]
final class CafeinThemeTest extends ThemeTestCase
{
    public static function themeExpectations(): iterable
    {
        yield 'dark mode' => [new CafeinTheme(), 'Cafein Dark', true, self::expectedCssClasses('cafein-dark-')];
        yield 'light mode' => [new CafeinTheme(dark: false), 'Cafein Light', false, self::expectedCssClasses('cafein-light-')];
    }

    /**
     * @return array<string, string>
     */
    private static function expectedCssClasses(string $prefix): array
    {
        return self::prefixedExpectedClasses($prefix, [
            'regexp' => 'regexp',
            'tag-name' => 'tag',
            'tag-attribute-name' => 'tag-attribute',
        ]);
    }
}
