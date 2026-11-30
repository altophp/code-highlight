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

use Alto\Code\Highlight\Theme\DuskTheme;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(DuskTheme::class)]
final class DuskThemeTest extends ThemeTestCase
{
    public static function themeExpectations(): iterable
    {
        yield 'dark mode' => [new DuskTheme(), 'Dusk Dark', true, self::expectedCssClasses('dusk-dark-')];
        yield 'mirage mode' => [new DuskTheme(mirage: true), 'Dusk Mirage', true, self::expectedCssClasses('dusk-mirage-')];
        yield 'light mode' => [new DuskTheme(dark: false), 'Dusk Light', false, self::expectedCssClasses('dusk-light-')];
    }

    public function testMirageRejectsLightMode(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Dusk Mirage is a dark variant');

        new DuskTheme(dark: false, mirage: true);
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
