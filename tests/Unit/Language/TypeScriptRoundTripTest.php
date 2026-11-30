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

use Alto\Code\Highlight\Language\LanguageInterface;
use Alto\Code\Highlight\Language\TypeScriptLanguage;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Checks that TypeScript token texts rebuild the source byte for byte, on every
 * fixture and example input and on template literals in particular.
 */
#[CoversClass(TypeScriptLanguage::class)]
final class TypeScriptRoundTripTest extends SemanticLanguageTestCase
{
    private const string ROOT = __DIR__ . '/../../..';

    protected function createLanguage(): LanguageInterface
    {
        return new TypeScriptLanguage();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideInputs(): iterable
    {
        $paths = glob(self::ROOT . '/tests/Language/typescript/*.ts') ?: [];
        $paths[] = self::ROOT . '/examples/languages/typescript.ts';

        foreach ($paths as $path) {
            $relative = substr($path, strlen(self::ROOT) + 1);

            yield $relative => [$relative];
        }
    }

    #[DataProvider('provideInputs')]
    public function testTokenTextsRebuildTheInput(string $path): void
    {
        $source = file_get_contents(self::ROOT . '/' . $path);
        self::assertIsString($source);

        self::assertSame($source, $this->parseCode($source)->toString());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideTemplateLiterals(): iterable
    {
        yield 'plain' => ['`plain`'];
        yield 'interpolation right after the opening backtick' => ['`${greeting}, ${name}`'];
        yield 'one character between interpolations' => ['`a${x}b${y}c`'];
        yield 'adjacent interpolations' => ['`${a}${b}`'];
        yield 'nested template' => ['`${ `inner ${deep}` } tail`'];
        yield 'object literal in interpolation' => ['`${ {k: 1}.k }`'];
        yield 'tagged template' => ['tag`${x} y`'];
        yield 'multi-line template' => ["`line1\n\${x}\nline3`"];
        yield 'escaped interpolation' => ['`\${not} ${yes}`'];
        yield 'unclosed template' => ['`unclosed ${x'];
    }

    #[DataProvider('provideTemplateLiterals')]
    public function testTemplateLiteralKeepsEveryByte(string $code): void
    {
        self::assertSame($code, $this->parseCode($code)->toString());
    }

    public function testInterpolationRightAfterTheOpeningBacktickKeepsTheBacktick(): void
    {
        $this->assertSemanticTokens('`${greeting}, ${name}`;', [
            ['`', Scope::String],
            ['${greeting}', Scope::StringTemplateExpression],
            [', ', Scope::String],
            ['${name}', Scope::StringTemplateExpression],
            ['`', Scope::String],
            [';', Scope::Punctuation],
        ]);
    }

    public function testOneCharacterBetweenInterpolationsIsKept(): void
    {
        $this->assertSemanticTokens('`a${x}b${y}c`', [
            ['`a', Scope::String],
            ['${x}', Scope::StringTemplateExpression],
            ['b', Scope::String],
            ['${y}', Scope::StringTemplateExpression],
            ['c`', Scope::String],
        ]);
    }

    public function testAdjacentInterpolations(): void
    {
        $this->assertSemanticTokens('`${a}${b}`', [
            ['`', Scope::String],
            ['${a}', Scope::StringTemplateExpression],
            ['${b}', Scope::StringTemplateExpression],
            ['`', Scope::String],
        ]);
    }

    public function testTaggedTemplate(): void
    {
        $this->assertSemanticTokens('tag`${x} y`', [
            ['tag', Scope::FunctionCall],
            ['`', Scope::String],
            ['${x}', Scope::StringTemplateExpression],
            [' y`', Scope::String],
        ]);
    }

    public function testNestedTemplateStaysInsideTheInterpolation(): void
    {
        $this->assertSemanticTokens('`${ `inner ${deep}` } tail`', [
            ['`', Scope::String],
            ['${ `inner ${deep}` }', Scope::StringTemplateExpression],
            [' tail`', Scope::String],
        ]);
    }

    public function testMultiLineTemplate(): void
    {
        $this->assertSemanticTokens("`\${x}\nline2`", [
            ['`', Scope::String],
            ['${x}', Scope::StringTemplateExpression],
            ["\nline2`", Scope::String],
        ]);
    }
}
