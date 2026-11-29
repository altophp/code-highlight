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

use Alto\Code\Highlight\CodeParser;
use Alto\Code\Highlight\Language\DotEnvLanguage;
use Alto\Code\Highlight\Tests\LanguageTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Test cases for DotEnv language highlighting.
 *
 * Fixtures are auto-discovered from tests/Language/dotenv/ directory.
 * Naming convention:
 *   - Code file: *.env
 *   - Expected HTML: *.env.html
 */
#[CoversClass(DotEnvLanguage::class)]
final class DotEnvLanguageTest extends LanguageTestCase
{
    protected string $language = 'dotenv';
    protected string $languageClass = DotEnvLanguage::class;

    protected function getLanguageIdentifier(): string
    {
        return 'dotenv';
    }

    protected function getFileExtensions(): array
    {
        return ['env'];
    }

    #[DataProvider('provideSources')]
    public function testTokenTextsRebuildTheSource(string $path): void
    {
        $source = file_get_contents(dirname(__DIR__, 2) . '/' . $path);
        $this->assertIsString($source);

        $this->assertSame($source, (new CodeParser())->parse($source, 'dotenv')->toString());
    }

    /**
     * Every fixture input and the catalog example.
     *
     * @return iterable<string, array{string}>
     */
    public static function provideSources(): iterable
    {
        $root = dirname(__DIR__, 2);
        $paths = glob(__DIR__ . '/dotenv/*.env');

        foreach ([...(false === $paths ? [] : $paths), $root . '/examples/languages/dotenv.env'] as $path) {
            $relative = substr($path, strlen($root) + 1);

            yield $relative => [$relative];
        }
    }
}
