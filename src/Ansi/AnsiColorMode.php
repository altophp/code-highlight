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
 * Color encoding used for ANSI foreground escape sequences.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
enum AnsiColorMode
{
    /**
     * 24-bit colors (`ESC[38;2;R;G;Bm`), the exact theme colors.
     */
    case TrueColor;

    /**
     * Nearest entry of the xterm 256-color palette (`ESC[38;5;Nm`).
     */
    case Xterm256;
}
