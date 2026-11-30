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

namespace Alto\Code\Highlight\Tests\Language;

use Alto\Code\Highlight\Language\C\CBlockKind;
use Alto\Code\Highlight\Language\C\CDialect;
use Alto\Code\Highlight\Language\C\CLexer;
use Alto\Code\Highlight\Language\C\CSemanticParser;
use Alto\Code\Highlight\Language\C\CToken;
use Alto\Code\Highlight\Language\C\CTokenType;
use Alto\Code\Highlight\Language\CppLanguage;
use Alto\Code\Highlight\Tests\LanguageTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(CppLanguage::class)]
#[CoversClass(CBlockKind::class)]
#[CoversClass(CDialect::class)]
#[CoversClass(CLexer::class)]
#[CoversClass(CSemanticParser::class)]
#[CoversClass(CToken::class)]
#[CoversClass(CTokenType::class)]
final class CppLanguageTest extends LanguageTestCase
{
    protected string $language = 'cpp';

    protected string $languageClass = CppLanguage::class;

    protected function getLanguageIdentifier(): string
    {
        return 'cpp';
    }

    protected function getFileExtensions(): array
    {
        return ['cpp', 'hpp'];
    }
}
