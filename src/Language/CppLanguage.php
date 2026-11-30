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
 * C++ language highlighter.
 *
 * Uses the two-pass lexer and semantic parser shared with C, configured for
 * C++20, which adds namespaces, templates, concepts, raw strings and
 * user-defined literals.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class CppLanguage implements LanguageInterface
{
    public function getIdentifier(): string
    {
        return 'cpp';
    }

    public function parse(string $code): ParsedStream
    {
        $tokens = (new CLexer(CDialect::Cpp))->tokenize($code);

        return (new CSemanticParser(CDialect::Cpp))->parse($tokens);
    }
}
