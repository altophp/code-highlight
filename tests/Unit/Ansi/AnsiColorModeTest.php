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

namespace Alto\Code\Highlight\Tests\Unit\Ansi;

use Alto\Code\Highlight\Ansi\AnsiColorMode;
use Alto\Code\Highlight\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(AnsiColorMode::class)]
final class AnsiColorModeTest extends TestCase
{
    public function testDeclaresTrueColorAndXterm256Modes(): void
    {
        self::assertSame(
            ['TrueColor', 'Xterm256'],
            array_map(static fn(AnsiColorMode $mode): string => $mode->name, AnsiColorMode::cases()),
        );
    }
}
