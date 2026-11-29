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
 * Token types produced by the C and C++ lexer.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
enum CTokenType
{
    case Whitespace;
    case Comment;
    case DocComment;
    case Directive;
    case HeaderName;
    case MacroName;
    case DirectiveMessage;
    case LineContinuation;
    case String;
    case Number;
    case Identifier;
    case Keyword;
    case BooleanLiteral;
    case NullLiteral;
    case Operator;
    case Punctuation;
    case AttributeOpen;
    case AttributeClose;
    case Unknown;
}
