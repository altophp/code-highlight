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
 * Token types produced by the Kotlin lexer.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
enum KotlinTokenType
{
    case Whitespace;
    case Comment;
    case DocComment;         // KDoc: /** ... */
    case Annotation;         // @Name, @file:JvmName, @kotlin.jvm.JvmStatic
    case Label;              // loop@ (definition) and @loop (reference)
    case String;             // Literal fragment of "..." or """...""", quotes included
    case CharLiteral;        // 'a', '\n', 'A'
    case TemplateDelimiter;  // $ before an identifier, ${ and the closing }
    case TemplateIdentifier; // Identifier following $ inside a string
    case Number;
    case Identifier;
    case Keyword;            // Hard keywords, plus the composite as?, !is and !in
    case SoftKeyword;        // Soft and modifier keywords, valid as identifiers elsewhere
    case BooleanLiteral;
    case NullLiteral;
    case Operator;
    case Punctuation;
}
