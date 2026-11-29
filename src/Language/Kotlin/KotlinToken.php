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

namespace Alto\Code\Highlight\Language\Kotlin;

/**
 * Represents a token produced by the Kotlin lexer.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class KotlinToken
{
    public function __construct(
        public string $text,
        public KotlinTokenType $type,
    ) {}
}
