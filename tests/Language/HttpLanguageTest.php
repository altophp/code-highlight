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
use Alto\Code\Highlight\Language\HttpLanguage;
use Alto\Code\Highlight\Tests\LanguageTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Test cases for HTTP language highlighting.
 *
 * Fixtures are auto-discovered from tests/Language/http/ directory.
 * Naming convention:
 *   - Code file: *.http
 *   - Expected HTML: *.http.html
 *   - Example: request.http -> request.http.html
 */
#[CoversClass(HttpLanguage::class)]
class HttpLanguageTest extends LanguageTestCase
{
    protected string $language = 'http';
    protected string $languageClass = HttpLanguage::class;

    protected function getLanguageIdentifier(): string
    {
        return 'http';
    }

    protected function getFileExtensions(): array
    {
        return ['http'];
    }

    #[DataProvider('provideSources')]
    public function testTokenTextsRebuildTheSource(string $path): void
    {
        $source = file_get_contents(dirname(__DIR__, 2) . '/' . $path);
        $this->assertIsString($source);

        $this->assertSame($source, (new CodeParser())->parse($source, 'http')->toString());
    }

    /**
     * Every fixture input and the catalog example.
     *
     * @return iterable<string, array{string}>
     */
    public static function provideSources(): iterable
    {
        $root = dirname(__DIR__, 2);
        $paths = glob(__DIR__ . '/http/*.http');

        foreach ([...(false === $paths ? [] : $paths), $root . '/examples/languages/http.http'] as $path) {
            $relative = substr($path, strlen($root) + 1);

            yield $relative => [$relative];
        }
    }
}
