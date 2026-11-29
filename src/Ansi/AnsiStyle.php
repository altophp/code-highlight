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

namespace Alto\Code\Highlight\Ansi;

/**
 * Terminal style of a semantic scope: a foreground color and text attributes.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class AnsiStyle
{
    private const array CUBE_LEVELS = [0, 95, 135, 175, 215, 255];

    /**
     * @var array{int, int, int}|null
     */
    private ?array $rgb;

    /**
     * @param string|null $color Foreground color as `#rgb` or `#rrggbb`, or null for the terminal default
     *
     * @throws \InvalidArgumentException When the color is not a hexadecimal color
     */
    public function __construct(
        public ?string $color = null,
        public bool $bold = false,
        public bool $italic = false,
        public bool $underline = false,
    ) {
        $this->rgb = null === $color ? null : self::parseHexColor($color);
    }

    /**
     * Whether the style changes nothing in the terminal output.
     */
    public function isPlain(): bool
    {
        return null === $this->rgb && !$this->bold && !$this->italic && !$this->underline;
    }

    /**
     * Return the SGR parameters of this style, without the `ESC[` prefix and `m` suffix.
     *
     * Returns an empty string for a plain style.
     */
    public function toSgrParameters(AnsiColorMode $colorMode = AnsiColorMode::TrueColor): string
    {
        $parameters = [];

        if (null !== $this->rgb) {
            [$red, $green, $blue] = $this->rgb;
            $parameters[] = match ($colorMode) {
                AnsiColorMode::TrueColor => sprintf('38;2;%d;%d;%d', $red, $green, $blue),
                AnsiColorMode::Xterm256 => '38;5;' . self::toXterm256($red, $green, $blue),
            };
        }

        if ($this->bold) {
            $parameters[] = '1';
        }

        if ($this->italic) {
            $parameters[] = '3';
        }

        if ($this->underline) {
            $parameters[] = '4';
        }

        return implode(';', $parameters);
    }

    /**
     * @return array{int, int, int}
     */
    private static function parseHexColor(string $color): array
    {
        if (1 !== preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/iD', $color, $matches)) {
            throw new \InvalidArgumentException(sprintf('Invalid ANSI style color "%s": expected #rgb or #rrggbb.', $color));
        }

        $hex = $matches[1];
        if (3 === strlen($hex)) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        return [
            (int) hexdec(substr($hex, 0, 2)),
            (int) hexdec(substr($hex, 2, 2)),
            (int) hexdec(substr($hex, 4, 2)),
        ];
    }

    /**
     * Map a color to the closest entry of the 6x6x6 cube or the grayscale ramp.
     */
    private static function toXterm256(int $red, int $green, int $blue): int
    {
        $cube = [self::cubeIndex($red), self::cubeIndex($green), self::cubeIndex($blue)];
        $cubeCode = 16 + 36 * $cube[0] + 6 * $cube[1] + $cube[2];
        $cubeDistance = self::distance(
            [$red, $green, $blue],
            [self::CUBE_LEVELS[$cube[0]], self::CUBE_LEVELS[$cube[1]], self::CUBE_LEVELS[$cube[2]]],
        );

        $average = intdiv($red + $green + $blue, 3);
        $grayIndex = max(0, min(23, (int) round(($average - 8) / 10)));
        $gray = 8 + 10 * $grayIndex;
        $grayDistance = self::distance([$red, $green, $blue], [$gray, $gray, $gray]);

        return $grayDistance < $cubeDistance ? 232 + $grayIndex : $cubeCode;
    }

    /**
     * @return int<0, 5>
     */
    private static function cubeIndex(int $value): int
    {
        if ($value < 48) {
            return 0;
        }

        if ($value < 115) {
            return 1;
        }

        return max(2, min(5, intdiv($value - 35, 40)));
    }

    /**
     * @param array{int, int, int} $a
     * @param array{int, int, int} $b
     */
    private static function distance(array $a, array $b): int
    {
        return ($a[0] - $b[0]) ** 2 + ($a[1] - $b[1]) ** 2 + ($a[2] - $b[2]) ** 2;
    }
}
