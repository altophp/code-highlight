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

use Alto\Code\Highlight\Language\TomlLanguage;
use Alto\Code\Highlight\Tests\LanguageTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Test cases for TOML language highlighting.
 *
 * Fixtures are auto-discovered from tests/Language/toml/ directory.
 * Naming convention:
 *   - Code file: *.toml
 *   - Expected HTML: *.toml.html
 *   - Example: basic.toml -> basic.toml.html
 */
#[CoversClass(TomlLanguage::class)]
class TomlLanguageTest extends LanguageTestCase
{
    protected string $language = 'toml';
    protected string $languageClass = TomlLanguage::class;

    protected function getLanguageIdentifier(): string
    {
        return 'toml';
    }

    protected function getFileExtensions(): array
    {
        return ['toml'];
    }
}
