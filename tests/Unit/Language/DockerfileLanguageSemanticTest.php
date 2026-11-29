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

use Alto\Code\Highlight\Language\DockerfileLanguage;
use Alto\Code\Highlight\Language\LanguageInterface;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(DockerfileLanguage::class)]
final class DockerfileLanguageSemanticTest extends SemanticLanguageTestCase
{
    protected function createLanguage(): LanguageInterface
    {
        return new DockerfileLanguage();
    }

    public function testTrailingNewlineIsEmittedOnce(): void
    {
        $this->assertSemanticTokens(
            "FROM alpine\n",
            [
                ['FROM', Scope::KeywordDeclaration],
                [' ', Scope::Whitespace],
                ['alpine', Scope::MarkupText],
                ["\n", Scope::Whitespace],
            ],
            ignoreWhitespace: false,
        );
    }

    public function testSourceWithoutTrailingNewlineGetsNone(): void
    {
        $this->assertSemanticTokens(
            "# base\nFROM alpine",
            [
                ['# base', Scope::Comment],
                ["\n", Scope::Whitespace],
                ['FROM', Scope::KeywordDeclaration],
                [' ', Scope::Whitespace],
                ['alpine', Scope::MarkupText],
            ],
            ignoreWhitespace: false,
        );
    }

    public function testEveryTrailingBlankLineIsKept(): void
    {
        $this->assertSemanticTokens(
            "RUN true\n\n\n",
            [
                ['RUN', Scope::KeywordDeclaration],
                [' ', Scope::Whitespace],
                ['true', Scope::MarkupText],
                ["\n", Scope::Whitespace],
                ["\n", Scope::Whitespace],
                ["\n", Scope::Whitespace],
            ],
            ignoreWhitespace: false,
        );
    }

    public function testNewlineOnlySourceIsOneNewline(): void
    {
        $this->assertSemanticTokens("\n", [["\n", Scope::Whitespace]], ignoreWhitespace: false);
    }

    public function testEmptySourceHasNoToken(): void
    {
        $this->assertSemanticTokens('', [], ignoreWhitespace: false);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function sourceFileProvider(): iterable
    {
        $root = \dirname(__DIR__, 3);
        $files = glob($root . '/tests/Language/dockerfile/*.dockerfile') ?: [];
        $files[] = $root . '/examples/languages/dockerfile.Dockerfile';

        foreach ($files as $file) {
            yield substr($file, \strlen($root) + 1) => [$file];
        }
    }

    #[DataProvider('sourceFileProvider')]
    public function testTokenTextsRebuildSourceFile(string $file): void
    {
        $code = file_get_contents($file);
        self::assertIsString($code);

        $text = implode('', array_map(
            static fn(ParsedToken $token): string => $token->getText(),
            $this->parseCode($code)->getTokens(),
        ));

        self::assertSame($code, $text);
    }
}
