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
use Alto\Code\Highlight\Theme\DraculaTheme;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * DraculaTheme is the deprecated former name of Cardula Dark: same name, classes and colours as before.
 */
#[CoversClass(DraculaTheme::class)]
final class DraculaThemeTest extends ThemeTestCase
{
    public static function themeExpectations(): iterable
    {
        yield 'dracula' => [new DraculaTheme(), 'Dracula', true, self::prefixedExpectedClasses('dracula-')];
    }

    public function testRendersTheCardulaDarkPalette(): void
    {
        $expected = str_replace('cardula-dark-', 'dracula-', (new CardulaTheme())->getStylesheet());

        self::assertSame(
            str_replace('/* Cardula Dark Theme */', '/* Dracula Theme */', $expected),
            (new DraculaTheme())->getStylesheet(),
        );
    }
}
