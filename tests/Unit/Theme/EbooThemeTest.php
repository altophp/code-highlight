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

use Alto\Code\Highlight\Theme\EbooTheme;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(EbooTheme::class)]
final class EbooThemeTest extends ThemeTestCase
{
    public static function themeExpectations(): iterable
    {
        yield 'dark mode' => [new EbooTheme(), 'Eboo Dark', true, self::expectedCssClasses('eboo-dark-')];
        yield 'light mode' => [new EbooTheme(dark: false), 'Eboo Light', false, self::expectedCssClasses('eboo-light-')];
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
