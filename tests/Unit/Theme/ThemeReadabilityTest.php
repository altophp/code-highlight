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

use Alto\Code\Highlight\Theme\AltoTheme;
use Alto\Code\Highlight\Theme\CafeinTheme;
use Alto\Code\Highlight\Theme\CardulaTheme;
use Alto\Code\Highlight\Theme\CupertinoTheme;
use Alto\Code\Highlight\Theme\DraculaTheme;
use Alto\Code\Highlight\Theme\DuskTheme;
use Alto\Code\Highlight\Theme\EbooTheme;
use Alto\Code\Highlight\Theme\EdoTheme;
use Alto\Code\Highlight\Theme\GitHubTheme;
use Alto\Code\Highlight\Theme\MidnightTheme;
use Alto\Code\Highlight\Theme\NeoTheme;
use Alto\Code\Highlight\Theme\NoctisTheme;
use Alto\Code\Highlight\Theme\PolarTheme;
use Alto\Code\Highlight\Theme\SolarTheme;
use Alto\Code\Highlight\Theme\VersusTheme;
use Alto\Code\Highlight\ThemeInterface;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Built-in themes stay readable: every text colour reaches WCAG AA (4.5:1) against the block
 * background, and no token is bold (a heavier weight is at most 500).
 */
#[CoversNothing]
final class ThemeReadabilityTest extends TestCase
{
    private const float MINIMUM_RATIO = 4.5;

    /**
     * @return iterable<string, array{ThemeInterface}>
     */
    public static function themeProvider(): iterable
    {
        foreach ([AltoTheme::class, CafeinTheme::class, CardulaTheme::class, CupertinoTheme::class, DuskTheme::class, EbooTheme::class, EdoTheme::class, GitHubTheme::class, MidnightTheme::class, NeoTheme::class, NoctisTheme::class, SolarTheme::class, VersusTheme::class] as $class) {
            foreach ([true, false] as $dark) {
                $theme = new $class($dark);
                yield $theme->getName() => [$theme];
            }
        }

        yield 'Dracula' => [new DraculaTheme()];
        yield 'Polar' => [new PolarTheme()];
        yield 'Dusk Mirage' => [new DuskTheme(mirage: true)];
    }

    #[DataProvider('themeProvider')]
    public function testTextColoursReachAaContrast(ThemeInterface $theme): void
    {
        $css = (string) preg_replace('~/\*.*?\*/~s', '', $theme->getStylesheet());
        self::assertSame(1, preg_match('/\.alto-highlight\s*\{[^}]*?background(?:-color)?:\s*(#[0-9a-fA-F]{6}|#[0-9a-fA-F]{3})\b/', $css, $background));

        preg_match_all('/([^{}]+)\{([^}]*)\}/', $css, $rules, PREG_SET_ORDER);
        $failures = [];
        foreach ($rules as [, $selector, $body]) {
            if (1 !== preg_match('/(?<![-\w])color:\s*(#[0-9a-fA-F]{6}|#[0-9a-fA-F]{3})\b/', $body, $color)) {
                continue;
            }

            $ratio = self::contrast($color[1], $background[1]);
            if ($ratio < self::MINIMUM_RATIO) {
                $failures[] = sprintf('%s %s: %.2f', trim((string) preg_replace('/\s+/', ' ', $selector)), $color[1], $ratio);
            }
        }

        self::assertSame([], $failures, sprintf('%s colours below %.1f:1 on %s', $theme->getName(), self::MINIMUM_RATIO, $background[1]));
    }

    #[DataProvider('themeProvider')]
    public function testNoTokenIsBold(ThemeInterface $theme): void
    {
        // A theme without any font-weight passes too.
        $this->addToAssertionCount(1);
        preg_match_all('/font-weight:\s*([a-z]+|\d+)/', $theme->getStylesheet(), $weights);
        foreach ($weights[1] as $weight) {
            self::assertFalse(
                in_array($weight, ['bold', 'bolder'], true) || (ctype_digit($weight) && (int) $weight > 500),
                sprintf('%s uses font-weight: %s', $theme->getName(), $weight),
            );
        }
    }

    private static function contrast(string $first, string $second): float
    {
        $a = self::luminance($first);
        $b = self::luminance($second);

        return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
    }

    private static function luminance(string $hex): float
    {
        $hex = ltrim($hex, '#');
        if (3 === strlen($hex)) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        $channels = array_map(static function (int $offset) use ($hex): float {
            $value = hexdec(substr($hex, $offset, 2)) / 255;

            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, [0, 2, 4]);

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }
}
