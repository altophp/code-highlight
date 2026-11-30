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
 * Parser state machine states for Kotlin semantic analysis.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
enum KotlinState
{
    case Default;
    case ExpectingFunctionName; // After 'fun': receiver types, then the name
    case ExpectingTypeName;     // After 'class' | 'interface' | 'object' | 'typealias'
    case ExpectingVariableName; // After 'val' | 'var': receiver types, then the name
    case InImportPath;          // After 'package' | 'import', until the end of the line
}
