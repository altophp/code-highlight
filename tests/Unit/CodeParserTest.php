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

namespace Alto\Code\Highlight\Tests\Unit;

use Alto\Code\Highlight\CodeParser;
use Alto\Code\Highlight\Embedded\EmbeddedLanguageRegistry;
use Alto\Code\Highlight\Exception\LanguageNotFoundException;
use Alto\Code\Highlight\Language\LanguageInterface;
use Alto\Code\Highlight\Parser\ParsedStream;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;
use Alto\Code\Highlight\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(CodeParser::class)]
final class CodeParserTest extends TestCase
{
    public function testParsesPhpFragmentWithoutChangingTheSource(): void
    {
        $code = '$page->getByRole("button")->click();';

        $stream = (new CodeParser())->parse($code, 'php');

        self::assertSame($code, $stream->toString());
        self::assertContains(Scope::Variable, array_map(
            static fn(ParsedToken $token): Scope => $token->scope,
            $stream->tokens,
        ));
        self::assertContains(Scope::FunctionCall, array_map(
            static fn(ParsedToken $token): Scope => $token->scope,
            $stream->tokens,
        ));
    }

    public function testNormalizesLanguageIdentifierAndPhpSnippetAlias(): void
    {
        $parser = new CodeParser();
        $code = '$answer = 42;';

        self::assertSame($code, $parser->parse($code, ' PHP ')->toString());
        self::assertSame($code, $parser->parse($code, 'php-snippet')->toString());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function aliasProvider(): iterable
    {
        yield 'sh' => ['sh', 'bash'];
        yield 'zsh' => [' ZSH ', 'bash'];
        yield 'kt' => ['kt', 'kotlin'];
        yield 'kts' => [' KTS ', 'kotlin'];
        yield 'h' => ['h', 'c'];
        yield 'c++' => ['C++', 'cpp'];
        yield 'cc' => ['cc', 'cpp'];
        yield 'cxx' => ['cxx', 'cpp'];
        yield 'hpp' => [' hpp ', 'cpp'];
        yield 'hxx' => ['hxx', 'cpp'];
        yield 'rest' => ['rest', 'http'];
        yield 'php-snippet' => ['php-snippet', 'php'];
    }

    #[DataProvider('aliasProvider')]
    public function testResolvesDefaultAliases(string $alias, string $identifier): void
    {
        $parser = new CodeParser();

        self::assertSame($identifier, $parser->resolveLanguage($alias));
        self::assertSame('int x;', $parser->parse('int x;', $alias)->toString());
    }

    public function testRegisteredIdentifierTakesPrecedenceOverAlias(): void
    {
        $parser = new CodeParser();
        $parser->registerLanguage(self::customLanguage('sh'));

        self::assertSame('sh', $parser->resolveLanguage('sh'));
        self::assertSame('bash', $parser->resolveLanguage('bash'));

        $parser->registerLanguage(self::customLanguage('kt'));

        self::assertSame('kt', $parser->resolveLanguage('kt'));
        self::assertSame('kotlin', $parser->resolveLanguage('kotlin'));

        $parser->registerLanguage(self::customLanguage('h'));

        self::assertSame('h', $parser->resolveLanguage('h'));
        self::assertSame('c', $parser->resolveLanguage('c'));
    }

    public function testAliasToAnUnregisteredLanguageIsNotResolved(): void
    {
        $parser = new CodeParser(languages: []);

        self::assertSame('zsh', $parser->resolveLanguage('zsh'));
        self::assertSame('kt', $parser->resolveLanguage('kt'));
        self::assertSame('c++', $parser->resolveLanguage('c++'));

        $this->expectException(LanguageNotFoundException::class);
        $this->expectExceptionMessage('zsh');

        $parser->parse('int x;', 'zsh');
    }

    public function testZshAliasParsesZshSyntaxWithTheBashGrammar(): void
    {
        $code = <<<'ZSH'
            #!/usr/bin/env zsh
            setopt extended_glob null_glob
            typeset -A config
            lines=(${(f)"$(git status --short)"})
            for file in *(.); do
              print -r -- "${file:t} ${#lines}"
            done
            ZSH;

        $stream = (new CodeParser())->parse($code, 'zsh');

        self::assertSame($code, $stream->toString());
        self::assertTrue($this->hasToken($stream, 'for', Scope::KeywordControl));
    }

    public function testThrowsForUnknownLanguage(): void
    {
        $this->expectException(LanguageNotFoundException::class);

        (new CodeParser())->parse('code', 'unknown-language');
    }

    public function testCanRegisterAndParseACustomLanguage(): void
    {
        $language = self::customLanguage('custom');
        $parser = new CodeParser(languages: []);
        $parser->registerLanguage($language);

        $stream = $parser->parse('source', 'custom');

        self::assertSame('source', $stream->toString());
        self::assertSame(Scope::String, $stream->tokens[0]->scope);
    }

    public function testAcceptsLanguagesInConstructor(): void
    {
        $parser = new CodeParser(languages: [self::customLanguage('custom')]);

        self::assertSame('source', $parser->parse('source', 'custom')->toString());
    }

    public function testRejectsInvalidConstructorLanguage(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('All languages must implement LanguageInterface.');

        new CodeParser(languages: [new \stdClass()]);
    }

    public function testExposesInjectedEmbeddedLanguageRegistry(): void
    {
        $registry = new EmbeddedLanguageRegistry([]);

        $parser = new CodeParser($registry);

        self::assertSame($registry, $parser->getEmbeddedRegistry());
        self::assertSame(
            '<script>var answer = 42;</script>',
            $parser->parse('<script>var answer = 42;</script>', 'html')->toString(),
        );
    }

    public function testCanDisableAndReEnableEmbeddedLanguageParsing(): void
    {
        $parser = new CodeParser();
        $code = '<script>var answer = 42;</script>';

        self::assertTrue($this->hasToken($parser->parse($code, 'html'), 'var', Scope::KeywordDeclaration));

        $parser->setEmbeddingEnabled('HTML', 'JAVASCRIPT', false);
        self::assertFalse($this->hasToken($parser->parse($code, 'html'), 'var', Scope::KeywordDeclaration));

        $parser->setEmbeddingEnabled('html', 'javascript', true);
        self::assertTrue($this->hasToken($parser->parse($code, 'html'), 'var', Scope::KeywordDeclaration));
    }

    public function testAssignsPositionsRelativeToTheInputForEveryLanguage(): void
    {
        $token = $this->findToken((new CodeParser())->parse("a {\n  color: red;\n}", 'css'), 'red');

        self::assertSame([13, 2, 9], [$token->offset, $token->line, $token->column]);
    }

    public function testAssignsEmbeddedTokenPositionsRelativeToTheHostInput(): void
    {
        $parser = new CodeParser();
        $html = "<p>x</p>\n<style>\nb { color: red; }\n</style>\n<script>let n = 1;</script>";
        $markdown = "# Title\n\n```php\n\$total = 1;\n```\n";

        $color = $this->findToken($parser->parse($html, 'html'), 'red');
        $declaration = $this->findToken($parser->parse($html, 'html'), 'let');
        $variable = $this->findToken($parser->parse($markdown, 'markdown'), '$total');

        self::assertSame([(int) strpos($html, 'red'), 3, 11], [$color->offset, $color->line, $color->column]);
        self::assertSame([(int) strpos($html, 'let'), 5, 8], [$declaration->offset, $declaration->line, $declaration->column]);
        self::assertSame([(int) strpos($markdown, '$total'), 4, 0], [$variable->offset, $variable->line, $variable->column]);
    }

    public function testAssignsPositionsToCustomLanguageTokens(): void
    {
        $parser = new CodeParser(languages: [new class implements LanguageInterface {
            public function parse(string $code): ParsedStream
            {
                return new ParsedStream(array_map(
                    static fn(string $line): ParsedToken => new ParsedToken($line, Scope::String),
                    preg_split('/(?<=\n)/', $code) ?: [],
                ));
            }

            public function getIdentifier(): string
            {
                return 'lines';
            }
        }]);

        $tokens = $parser->parse("first\nsecond\nthird", 'lines')->tokens;

        self::assertSame([13, 3, 0], [$tokens[2]->offset, $tokens[2]->line, $tokens[2]->column]);
    }

    private function findToken(ParsedStream $stream, string $text): ParsedToken
    {
        $token = $stream->find(static fn(ParsedToken $token): bool => $text === $token->text);
        self::assertNotNull($token, sprintf('No token "%s".', $text));

        return $token;
    }

    private static function customLanguage(string $identifier): LanguageInterface
    {
        return new class ($identifier) implements LanguageInterface {
            public function __construct(private readonly string $identifier) {}

            public function parse(string $code): ParsedStream
            {
                return new ParsedStream([new ParsedToken($code, Scope::String)]);
            }

            public function getIdentifier(): string
            {
                return $this->identifier;
            }
        };
    }

    private function hasToken(ParsedStream $stream, string $text, Scope $scope): bool
    {
        foreach ($stream as $token) {
            if ($text === $token->text && $scope === $token->scope) {
                return true;
            }
        }

        return false;
    }
}
