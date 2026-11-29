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

use Alto\Code\Highlight\Language\Kotlin\KotlinLexer;
use Alto\Code\Highlight\Language\Kotlin\KotlinSemanticParser;
use Alto\Code\Highlight\Parser\ParsedStream;

/**
 * Kotlin language highlighter.
 *
 * Uses a two-pass parser to distinguish declarations from references,
 * resolve soft and modifier keywords from context, and highlight the
 * expressions embedded in string templates. The "kt" and "kts" aliases
 * resolve to this language (see Languages::getDefaultAliases()).
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class KotlinLanguage implements LanguageInterface
{
    public function getIdentifier(): string
    {
        return 'kotlin';
    }

    public function parse(string $code): ParsedStream
    {
        $lexer = new KotlinLexer();
        $tokens = $lexer->tokenize($code);

        $parser = new KotlinSemanticParser();

        return $parser->parse($tokens);
    }
}
