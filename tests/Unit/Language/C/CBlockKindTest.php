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

namespace Alto\Code\Highlight\Tests\Unit\Language\C;

use Alto\Code\Highlight\Language\C\CBlockKind;
use Alto\Code\Highlight\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(CBlockKind::class)]
final class CBlockKindTest extends TestCase
{
    public function testOnlyNamespaceAndRecordBodiesContainDeclarations(): void
    {
        self::assertTrue(CBlockKind::NamespaceBlock->containsDeclarations());
        self::assertTrue(CBlockKind::Record->containsDeclarations());
        self::assertFalse(CBlockKind::Block->containsDeclarations());
    }
}
