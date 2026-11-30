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

namespace Alto\Code\Highlight\Language\C;

/**
 * A token produced by the C and C++ lexer.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class CToken
{
    public function __construct(
        public string $text,
        public CTokenType $type,
    ) {}
}
