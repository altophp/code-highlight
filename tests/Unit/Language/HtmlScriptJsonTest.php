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

namespace Alto\Code\Highlight\Tests\Unit\Language;

use Alto\Code\Highlight\CodeParser;
use Alto\Code\Highlight\Embedded\EmbeddedLanguageRegistry;
use Alto\Code\Highlight\Language\AbstractHtmlLanguage;
use Alto\Code\Highlight\Language\HtmlLanguage;
use Alto\Code\Highlight\Language\JsonLanguage;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * JSON data blocks in HTML <script> elements, parsed through the default
 * embedding plan.
 */
#[CoversClass(EmbeddedLanguageRegistry::class)]
#[CoversClass(HtmlLanguage::class)]
#[CoversClass(AbstractHtmlLanguage::class)]
#[CoversClass(JsonLanguage::class)]
final class HtmlScriptJsonTest extends TestCase
{
    private const array JSON_BODY = [
        ['{', Scope::Punctuation],
        ['"name"', Scope::AttributeName],
        [':', Scope::Punctuation],
        ['"Alto"', Scope::String],
        [',', Scope::Punctuation],
        ['"n"', Scope::AttributeName],
        [':', Scope::Punctuation],
        ['1', Scope::Number],
        [',', Scope::Punctuation],
        ['"ok"', Scope::AttributeName],
        [':', Scope::Punctuation],
        ['true', Scope::Boolean],
        [',', Scope::Punctuation],
        ['"none"', Scope::AttributeName],
        [':', Scope::Punctuation],
        ['null', Scope::Null],
        ['}', Scope::Punctuation],
    ];

    private const array JAVASCRIPT_BODY = [
        ['{', Scope::Punctuation],
        ['"name"', Scope::String],
        [':', Scope::Operator],
        ['"Alto"', Scope::String],
        [',', Scope::Punctuation],
        ['"n"', Scope::String],
        [':', Scope::Operator],
        ['1', Scope::Number],
        [',', Scope::Punctuation],
        ['"ok"', Scope::String],
        [':', Scope::Operator],
        ['true', Scope::Boolean],
        [',', Scope::Punctuation],
        ['"none"', Scope::String],
        [':', Scope::Operator],
        ['null', Scope::Null],
        ['}', Scope::Punctuation],
    ];

    private const string BODY = '{"name": "Alto", "n": 1, "ok": true, "none": null}';

    private const array SCRIPT_CLOSING = [
        ['</', Scope::TagName],
        ['script', Scope::TagName],
        ['>', Scope::TagName],
    ];

    #[DataProvider('jsonTypeProvider')]
    public function testJsonScriptTypesUseTheJsonParser(string $typeAttribute): void
    {
        self::assertSame(
            [...$this->scriptOpening($typeAttribute), ...self::JSON_BODY, ...self::SCRIPT_CLOSING],
            $this->tokens('<script ' . $typeAttribute . '>' . self::BODY . '</script>'),
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function jsonTypeProvider(): iterable
    {
        yield 'application/json' => ['type="application/json"'];
        yield 'application/ld+json' => ['type="application/ld+json"'];
        yield 'importmap' => ['type="importmap"'];
        yield 'speculationrules' => ['type="speculationrules"'];
        yield 'uppercase' => ['type="APPLICATION/LD+JSON"'];
        yield 'single quotes' => ["type='importmap'"];
    }

    #[DataProvider('javaScriptTypeProvider')]
    public function testOtherScriptTypesKeepTheJavaScriptParser(string $typeAttribute): void
    {
        self::assertSame(
            [...$this->scriptOpening($typeAttribute), ...self::JAVASCRIPT_BODY, ...self::SCRIPT_CLOSING],
            $this->tokens('<script ' . $typeAttribute . '>' . self::BODY . '</script>'),
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function javaScriptTypeProvider(): iterable
    {
        yield 'module' => ['type="module"'];
        yield 'media type parameter' => ['type="application/json; charset=utf-8"'];
        yield 'other json media type' => ['type="application/manifest+json"'];
        yield 'text/template' => ['type="text/template"'];
        yield 'text/x-handlebars' => ['type="text/x-handlebars"'];
    }

    public function testScriptWithoutTypeKeepsTheJavaScriptParser(): void
    {
        self::assertSame(
            [['<', Scope::TagName], ['script', Scope::TagName], ['>', Scope::TagName], ...self::JAVASCRIPT_BODY, ...self::SCRIPT_CLOSING],
            $this->tokens('<script>' . self::BODY . '</script>'),
        );
    }

    public function testDisablingJsonHandsTheBlockToTheJavaScriptTrigger(): void
    {
        $parser = new CodeParser();
        $parser->setEmbeddingEnabled('html', 'json', false);

        self::assertSame(
            [...$this->scriptOpening('type="importmap"'), ...self::JAVASCRIPT_BODY, ...self::SCRIPT_CLOSING],
            $this->tokens('<script type="importmap">' . self::BODY . '</script>', $parser),
        );
    }

    public function testDisablingJavaScriptKeepsJsonParsed(): void
    {
        $parser = new CodeParser();
        $parser->setEmbeddingEnabled('html', 'javascript', false);

        self::assertSame(
            [...$this->scriptOpening('type="application/json"'), ...self::JSON_BODY, ...self::SCRIPT_CLOSING],
            $this->tokens('<script type="application/json">' . self::BODY . '</script>', $parser),
        );
    }

    public function testSvgScriptKeepsTheJavaScriptParser(): void
    {
        $tokens = $this->tokens('<svg><script type="application/json">' . self::BODY . '</script></svg>', language: 'svg');

        self::assertContains(['"name"', Scope::String], $tokens);
        self::assertNotContains(['"name"', Scope::AttributeName], $tokens);
    }

    public function testMultiLineJsonKeepsItsSourceText(): void
    {
        $html = "<script type=\"application/ld+json\">\n  {\n    \"@type\": \"Thing\"\n  }\n</script>";
        $stream = new CodeParser()->parse($html, 'html');

        self::assertSame($html, implode('', array_map(
            static fn(ParsedToken $token): string => $token->getText(),
            $stream->getTokens(),
        )));
        self::assertContains(['"@type"', Scope::AttributeName], $this->tokens($html));
    }

    #[DataProvider('fixtureProvider')]
    public function testHtmlFixtureRoundTrip(string $path): void
    {
        $code = (string) file_get_contents($path);
        $text = implode('', array_map(
            static fn(ParsedToken $token): string => $token->getText(),
            new CodeParser()->parse($code, 'html')->getTokens(),
        ));

        self::assertSame($code, $text);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function fixtureProvider(): iterable
    {
        foreach (glob(dirname(__DIR__, 2) . '/Language/html/*.html') ?: [] as $path) {
            if (!str_ends_with($path, '.html.html')) {
                yield basename($path) => [$path];
            }
        }
    }

    /**
     * @return list<array{string, Scope}>
     */
    private function scriptOpening(string $typeAttribute): array
    {
        [$name, $value] = explode('=', $typeAttribute, 2);

        return [
            ['<', Scope::TagName],
            ['script', Scope::TagName],
            [$name, Scope::TagAttributeName],
            ['=', Scope::Punctuation],
            [$value, Scope::TagAttributeValue],
            ['>', Scope::TagName],
        ];
    }

    /**
     * @return list<array{string, Scope}>
     */
    private function tokens(string $code, ?CodeParser $parser = null, string $language = 'html'): array
    {
        $tokens = [];
        foreach (($parser ?? new CodeParser())->parse($code, $language)->getTokens() as $token) {
            if (Scope::Whitespace !== $token->getScope()) {
                $tokens[] = [$token->getText(), $token->getScope()];
            }
        }

        return $tokens;
    }
}
