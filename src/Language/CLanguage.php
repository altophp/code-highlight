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

namespace Alto\Code\Highlight\Language;

use Alto\Code\Highlight\Language\C\CDialect;
use Alto\Code\Highlight\Language\C\CLexer;
use Alto\Code\Highlight\Language\C\CSemanticParser;
use Alto\Code\Highlight\Parser\ParsedStream;

/**
 * C language highlighter.
 *
 * Uses the two-pass lexer and semantic parser shared with C++, configured for
 * C17, to distinguish definitions from calls, typedef names from variables,
 * and macros from other identifiers.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class CLanguage implements LanguageInterface
{
    public function getIdentifier(): string
    {
        return 'c';
    }

    public function parse(string $code): ParsedStream
    {
        $tokens = (new CLexer(CDialect::C))->tokenize($code);

        return (new CSemanticParser(CDialect::C))->parse($tokens);
    }
}
