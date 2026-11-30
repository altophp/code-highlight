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
 * Kind of a brace-delimited region tracked by the semantic parser.
 *
 * Namespace and record bodies contain declarations; every other brace opens
 * a block of statements or an initializer.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
enum CBlockKind
{
    case NamespaceBlock;
    case Record;
    case Block;

    public function containsDeclarations(): bool
    {
        return self::Block !== $this;
    }
}
