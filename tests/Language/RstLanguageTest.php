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

use Alto\Code\Highlight\Language\RstLanguage;
use Alto\Code\Highlight\Tests\LanguageTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Test cases for reStructuredText language highlighting.
 *
 * Fixtures are auto-discovered from tests/Language/rst/ directory.
 * Naming convention:
 *   - Code file: *.rst
 *   - Expected HTML: *.rst.html
 *   - Example: basic.rst -> basic.rst.html
 */
#[CoversClass(RstLanguage::class)]
class RstLanguageTest extends LanguageTestCase
{
    protected string $language = 'rst';
    protected string $languageClass = RstLanguage::class;

    protected function getLanguageIdentifier(): string
    {
        return 'rst';
    }

    protected function getFileExtensions(): array
    {
        return ['rst'];
    }
}
