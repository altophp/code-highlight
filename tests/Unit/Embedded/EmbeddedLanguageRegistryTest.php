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

namespace Alto\Code\Highlight\Tests\Unit\Embedded;

use Alto\Code\Highlight\Embedded\EmbeddedLanguageRegistry;
use Alto\Code\Highlight\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(EmbeddedLanguageRegistry::class)]
final class EmbeddedLanguageRegistryTest extends TestCase
{
    public function testLoadsPlansFromConfigurationFile(): void
    {
        $path = $this->writeConfig(<<<'PHP'
<?php

use Alto\Code\Highlight\Embedded\EmbeddedLanguagePlan;
use Alto\Code\Highlight\Embedded\EmbeddedTrigger;

return [
    EmbeddedLanguagePlan::forHost('html', [EmbeddedTrigger::tag('style', 'css')]),
    [
        'host' => 'markdown',
        'triggers' => [EmbeddedTrigger::tag('code', 'php', ['lang' => ['php']])],
    ],
];
PHP);

        try {
            $registry = new EmbeddedLanguageRegistry($path);

            self::assertNotNull($registry->getPlan('HTML'));
            self::assertNotNull($registry->getPlan('markdown'));
            self::assertNull($registry->getPlan('twig'));
        } finally {
            @unlink($path);
        }
    }

    public function testReturnsNullWhenConfigurationFileMissing(): void
    {
        $registry = new EmbeddedLanguageRegistry(__DIR__ . '/does-not-exist.php');

        self::assertNull($registry->getPlan('html'));
    }

    public function testThrowsWhenConfigurationDoesNotReturnArray(): void
    {
        $path = $this->writeConfig("<?php return 'invalid';");

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Embedded language configuration must return an array.');

        try {
            new EmbeddedLanguageRegistry($path);
        } finally {
            @unlink($path);
        }
    }

    public function testThrowsWhenDefinitionIsNotArrayOrPlan(): void
    {
        $path = $this->writeConfig('<?php return [123];');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Invalid embedded language plan definition.');

        try {
            new EmbeddedLanguageRegistry($path);
        } finally {
            @unlink($path);
        }
    }

    public function testThrowsWhenArrayDefinitionIsMissingRequiredKeys(): void
    {
        $path = $this->writeConfig('<?php return [["host" => "html"]];');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Embedded plan array definitions must specify host and triggers.');

        try {
            new EmbeddedLanguageRegistry($path);
        } finally {
            @unlink($path);
        }
    }

    public function testGetDefaultPlansReturnsArray(): void
    {
        $plans = EmbeddedLanguageRegistry::getDefaultPlans();

        self::assertIsArray($plans);
        self::assertNotEmpty($plans);
    }

    public function testConstructorWithNullUsesDefaultPlans(): void
    {
        $registry = new EmbeddedLanguageRegistry(null);

        // Default plans include html and svg
        self::assertNotNull($registry->getPlan('html'));
        self::assertNotNull($registry->getPlan('svg'));
    }

    /**
     * @param array<string, string|true> $attributes
     */
    #[DataProvider('htmlScriptJsonProvider')]
    public function testDefaultHtmlPlanRoutesJsonDataBlocksToJson(array $attributes): void
    {
        self::assertSame('json', $this->defaultScriptTargetFor('html', $attributes));
    }

    /**
     * @return iterable<string, array{array<string, string|true>}>
     */
    public static function htmlScriptJsonProvider(): iterable
    {
        yield 'type application/json' => [['type' => 'application/json']];
        yield 'type application/ld+json' => [['type' => 'application/ld+json']];
        yield 'type importmap' => [['type' => 'importmap']];
        yield 'type speculationrules' => [['type' => 'speculationrules']];
        yield 'type uppercase' => [['type' => 'APPLICATION/JSON']];
        yield 'type mixed case' => [['type' => 'SpeculationRules']];
        yield 'type with other attributes' => [['id' => 'data', 'type' => 'application/ld+json', 'nonce' => true]];
        yield 'json type wins over typescript lang' => [['type' => 'application/json', 'lang' => 'ts']];
    }

    /**
     * @param array<string, string|true> $attributes
     */
    #[DataProvider('htmlScriptNotJsonProvider')]
    public function testDefaultHtmlPlanKeepsOtherScriptTypesAsJavaScript(array $attributes): void
    {
        self::assertSame('javascript', $this->defaultScriptTargetFor('html', $attributes));
    }

    /**
     * @return iterable<string, array{array<string, string|true>}>
     */
    public static function htmlScriptNotJsonProvider(): iterable
    {
        yield 'no attributes' => [[]];
        yield 'type module' => [['type' => 'module']];
        yield 'type text/javascript' => [['type' => 'text/javascript']];
        yield 'type without value' => [['type' => true]];
        yield 'type with parameter' => [['type' => 'application/json; charset=utf-8']];
        yield 'type with json suffix' => [['type' => 'application/manifest+json']];
        yield 'type text/json' => [['type' => 'text/json']];
        yield 'type json' => [['type' => 'json']];
        yield 'type text/template' => [['type' => 'text/template']];
        yield 'type text/x-handlebars' => [['type' => 'text/x-handlebars']];
        yield 'json type in another attribute' => [['data-type' => 'application/json']];
    }

    public function testDefaultSvgPlanKeepsJsonTypeAsJavaScript(): void
    {
        self::assertSame('javascript', $this->defaultScriptTargetFor('svg', ['type' => 'application/json']));
    }

    /**
     * @param array<string, string|true> $attributes
     */
    private function defaultScriptTargetFor(string $host, array $attributes): ?string
    {
        $plan = new EmbeddedLanguageRegistry()->getPlan($host);
        self::assertNotNull($plan);

        return $plan->findTagTrigger('script', $attributes)?->targetLanguage;
    }

    public function testConstructorWithArrayDefinitions(): void
    {
        $registry = new EmbeddedLanguageRegistry([
            ['host' => 'test', 'triggers' => []],
        ]);

        self::assertNotNull($registry->getPlan('test'));
    }

    /**
     * @param array<string, string|true> $attributes
     */
    #[DataProvider('htmlScriptTypeScriptProvider')]
    public function testDefaultHtmlPlanRoutesTypeScriptScriptsToTypeScript(array $attributes): void
    {
        self::assertSame('typescript', $this->defaultScriptTarget('html', $attributes));
    }

    /**
     * @return iterable<string, array{array<string, string|true>}>
     */
    public static function htmlScriptTypeScriptProvider(): iterable
    {
        yield 'type text/typescript' => [['type' => 'text/typescript']];
        yield 'type application/typescript' => [['type' => 'application/typescript']];
        yield 'type application/x-typescript' => [['type' => 'application/x-typescript']];
        yield 'type uppercase' => [['type' => 'TEXT/TYPESCRIPT']];
        yield 'type mixed case' => [['type' => 'Application/X-TypeScript']];
        yield 'lang ts' => [['lang' => 'ts']];
        yield 'lang typescript' => [['lang' => 'typescript']];
        yield 'lang uppercase' => [['lang' => 'TS']];
        yield 'lang mixed case' => [['lang' => 'TypeScript']];
        yield 'lang ts with module type' => [['type' => 'module', 'lang' => 'ts']];
        yield 'lang ts with setup flag' => [['setup' => true, 'lang' => 'ts']];
    }

    /**
     * @param array<string, string|true> $attributes
     */
    #[DataProvider('htmlScriptJavaScriptProvider')]
    public function testDefaultHtmlPlanKeepsOtherScriptsAsJavaScript(array $attributes): void
    {
        self::assertSame('javascript', $this->defaultScriptTarget('html', $attributes));
    }

    /**
     * @return iterable<string, array{array<string, string|true>}>
     */
    public static function htmlScriptJavaScriptProvider(): iterable
    {
        yield 'no attributes' => [[]];
        yield 'type module' => [['type' => 'module']];
        yield 'type text/javascript' => [['type' => 'text/javascript']];
        yield 'type application/javascript' => [['type' => 'application/javascript']];
        yield 'type application/ecmascript' => [['type' => 'application/ecmascript']];
        yield 'empty type' => [['type' => '']];
        yield 'type without value' => [['type' => true]];
        yield 'type text/template' => [['type' => 'text/template']];
        yield 'type containing ts' => [['type' => 'text/tsx']];
        yield 'type with typescript prefix' => [['type' => 'text/typescript-jsx']];
        yield 'type with parameter' => [['type' => 'text/typescript; charset=utf-8']];
        yield 'type short form' => [['type' => 'ts']];
        yield 'lang tsx' => [['lang' => 'tsx']];
        yield 'lang containing ts' => [['lang' => 'tsconfig']];
        yield 'lang natural language' => [['lang' => 'en']];
        yield 'lang without value' => [['lang' => true]];
        yield 'lang media type' => [['lang' => 'text/typescript']];
        yield 'other attribute with ts value' => [['data-lang' => 'ts']];
    }

    public function testDefaultSvgPlanKeepsTypeScriptTypeAsJavaScript(): void
    {
        self::assertSame('javascript', $this->defaultScriptTarget('svg', ['type' => 'text/typescript']));
    }

    /**
     * @param array<string, string|true> $attributes
     */
    private function defaultScriptTarget(string $host, array $attributes): ?string
    {
        $plan = new EmbeddedLanguageRegistry()->getPlan($host);
        self::assertNotNull($plan);

        return $plan->findTagTrigger('script', $attributes)?->targetLanguage;
    }

    private function writeConfig(string $contents): string
    {
        $path = tempnam(sys_get_temp_dir(), 'embedded-config');
        file_put_contents($path, $contents);

        return $path;
    }
}
