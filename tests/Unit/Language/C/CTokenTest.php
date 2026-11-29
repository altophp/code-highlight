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

use Alto\Code\Highlight\Language\C\CToken;
use Alto\Code\Highlight\Language\C\CTokenType;
use Alto\Code\Highlight\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(CToken::class)]
#[CoversClass(CTokenType::class)]
final class CTokenTest extends TestCase
{
    public function testHoldsTextAndType(): void
    {
        $token = new CToken('#include', CTokenType::Directive);

        self::assertSame('#include', $token->text);
        self::assertSame(CTokenType::Directive, $token->type);
    }
}
