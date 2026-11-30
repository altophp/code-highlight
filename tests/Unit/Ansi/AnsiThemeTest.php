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

namespace Alto\Code\Highlight\Tests\Unit\Ansi;

use Alto\Code\Highlight\Adapter\PrismThemeAdapter;
use Alto\Code\Highlight\Ansi\AnsiStyle;
use Alto\Code\Highlight\Ansi\AnsiTheme;
use Alto\Code\Highlight\Scope;
use Alto\Code\Highlight\Tests\TestCase;
use Alto\Code\Highlight\Theme\AltoTheme;
use Alto\Code\Highlight\Theme\CupertinoTheme;
use Alto\Code\Highlight\Theme\DraculaTheme;
use Alto\Code\Highlight\Theme\GitHubTheme;
use Alto\Code\Highlight\Theme\NoctisTheme;
use Alto\Code\Highlight\Theme\PolarTheme;
use Alto\Code\Highlight\Theme\SolarTheme;
use Alto\Code\Highlight\ThemeInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(AnsiTheme::class)]
final class AnsiThemeTest extends TestCase
{
    public function testExplicitStylesAreReturnedByScope(): void
    {
        $keyword = new AnsiStyle('#ff0000', bold: true);
        $theme = new AnsiTheme([Scope::Keyword->value => $keyword]);

        self::assertSame($keyword, $theme->getStyle(Scope::Keyword));
        self::assertNull($theme->getStyle(Scope::String));
        self::assertSame([Scope::Keyword->value => $keyword], $theme->getStyles());
    }

    public function testPlainStylesAreDiscarded(): void
    {
        $theme = new AnsiTheme([Scope::Keyword->value => new AnsiStyle()]);

        self::assertNull($theme->getStyle(Scope::Keyword));
        self::assertSame([], $theme->getStyles());
    }

    public function testReadsColorAndAttributesFromAltoTheme(): void
    {
        $theme = AnsiTheme::fromTheme(new AltoTheme());

        $comment = $theme->getStyle(Scope::Comment);
        self::assertNotNull($comment);
        self::assertSame('#768997', $comment->color);
        self::assertTrue($comment->italic);
        // font-weight: 100 is thin, not bold.
        self::assertFalse($comment->bold);

        self::assertSame('#96c0fe', $theme->getStyle(Scope::Keyword)?->color);
        self::assertSame('#a3cc8a', $theme->getStyle(Scope::String)?->color);
    }

    public function testReadsColorsFromLightVariant(): void
    {
        $theme = AnsiTheme::fromTheme(new AltoTheme(dark: false));

        self::assertSame('#3a69ad', $theme->getStyle(Scope::Keyword)?->color);
    }

    public function testReadsGroupedSelectorsAndBoldWeight(): void
    {
        $source = $this->createTheme(
            [Scope::KeywordDeclaration->value => 'd', Scope::KeywordControl->value => 'c', Scope::KeywordOperator->value => 'o'],
            '.d, .c { color: #ff79c6; font-weight: bold; } .o { color: #ff79c6; font-weight: 500; }',
        );
        $theme = AnsiTheme::fromTheme($source);

        $declaration = $theme->getStyle(Scope::KeywordDeclaration);
        self::assertNotNull($declaration);
        self::assertSame('#ff79c6', $declaration->color);
        self::assertTrue($declaration->bold);
        self::assertTrue($theme->getStyle(Scope::KeywordControl)?->bold);

        // 500 is a medium weight, not bold.
        $operator = $theme->getStyle(Scope::KeywordOperator);
        self::assertNotNull($operator);
        self::assertFalse($operator->bold);
    }

    public function testSkipsScopesWithoutCssClass(): void
    {
        $theme = AnsiTheme::fromTheme(new GitHubTheme());

        self::assertNull($theme->getStyle(Scope::Whitespace));
    }

    /**
     * @return iterable<string, array{ThemeInterface}>
     */
    public static function builtInThemeProvider(): iterable
    {
        foreach ([true, false] as $dark) {
            $mode = $dark ? 'dark' : 'light';
            yield 'alto ' . $mode => [new AltoTheme($dark)];
            yield 'cupertino ' . $mode => [new CupertinoTheme($dark)];
            yield 'github ' . $mode => [new GitHubTheme($dark)];
            yield 'noctis ' . $mode => [new NoctisTheme($dark)];
            yield 'solar ' . $mode => [new SolarTheme($dark)];
        }

        yield 'dracula' => [new DraculaTheme()];
        yield 'polar' => [new PolarTheme()];
    }

    #[DataProvider('builtInThemeProvider')]
    public function testBuiltInThemesColorTheMainScopes(ThemeInterface $builtInTheme): void
    {
        $theme = AnsiTheme::fromTheme($builtInTheme);

        foreach ([Scope::Comment, Scope::Keyword, Scope::String, Scope::FunctionCall, Scope::Number] as $scope) {
            self::assertNotNull($theme->getStyle($scope)?->color, sprintf('%s has no color for %s', $builtInTheme->getName(), $scope->value));
        }
    }

    public function testMatchesCompoundClassSelectorsOfAdapters(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'prism');
        file_put_contents($path, <<<'CSS'
            code[class*="language-"] { color: #ccc; }
            .token.comment, .token.prolog { color: #999; font-style: italic; }
            .alto-highlight .token.keyword { color: #cc99cd; }
            .token.function { color: #f08d49; }
            .token.important, .token.bold { font-weight: bold; }
            CSS);

        try {
            $theme = AnsiTheme::fromTheme(PrismThemeAdapter::fromFile($path, isDark: true));
        } finally {
            @unlink($path);
        }

        self::assertSame('#999', $theme->getStyle(Scope::Comment)?->color);
        self::assertTrue($theme->getStyle(Scope::Comment)->italic);
        self::assertSame('#cc99cd', $theme->getStyle(Scope::Keyword)?->color);
        self::assertSame('#f08d49', $theme->getStyle(Scope::FunctionCall)?->color);
        self::assertTrue($theme->getStyle(Scope::Meta)?->bold);
        self::assertNull($theme->getStyle(Scope::String));
    }

    public function testMoreSpecificAndLaterRulesWin(): void
    {
        $theme = AnsiTheme::fromTheme($this->createTheme(
            ['keyword' => 'tok kw', 'string' => 'tok str', 'comment' => 'tok cm'],
            <<<'CSS'
                .tok.kw { color: #111111; }
                .kw { color: #222222; font-weight: 700; }
                .str { color: #333333; }
                .str { color: #444444; }
                .tok { text-decoration: underline; }
                .tok.cm { text-decoration: none; }
                CSS,
        ));

        $keyword = $theme->getStyle(Scope::Keyword);
        self::assertSame('#111111', $keyword?->color);
        self::assertTrue($keyword->bold);
        self::assertTrue($keyword->underline);

        self::assertSame('#444444', $theme->getStyle(Scope::String)?->color);
        self::assertNull($theme->getStyle(Scope::Comment));
    }

    #[DataProvider('colorNotationProvider')]
    public function testParsesColorNotations(string $value, ?string $expected): void
    {
        $theme = AnsiTheme::fromTheme($this->createTheme(
            ['keyword' => 'kw'],
            '.kw { color: ' . $value . '; font-style: italic }',
        ));

        self::assertSame($expected, $theme->getStyle(Scope::Keyword)?->color);
    }

    /**
     * @return iterable<string, array{string, string|null}>
     */
    public static function colorNotationProvider(): iterable
    {
        yield 'short hex' => ['#AbC', '#abc'];
        yield 'short hex with alpha' => ['#abcd', '#abc'];
        yield 'long hex' => ['#a1b2c3', '#a1b2c3'];
        yield 'long hex with alpha' => ['#a1b2c3d4', '#a1b2c3'];
        yield 'important flag' => ['#a1b2c3 !important', '#a1b2c3'];
        yield 'rgb' => ['rgb(255, 128, 0)', '#ff8000'];
        yield 'rgba' => ['rgba(255, 128, 0, 0.5)', '#ff8000'];
        yield 'space separated rgb' => ['rgb(1 2 3 / 50%)', '#010203'];
        yield 'clamped rgb' => ['rgb(300, 0, 0)', '#ff0000'];
        yield 'named color is ignored' => ['slategray', null];
        yield 'inherit is ignored' => ['inherit', null];
        yield 'five digit hex is ignored' => ['#abcde', null];
    }

    #[DataProvider('attributeProvider')]
    public function testParsesTextAttributes(string $declarations, bool $bold, bool $italic, bool $underline): void
    {
        $theme = AnsiTheme::fromTheme($this->createTheme(['keyword' => 'kw'], '.kw { color: #000; ' . $declarations . ' }'));
        $style = $theme->getStyle(Scope::Keyword);

        self::assertNotNull($style);
        self::assertSame($bold, $style->bold);
        self::assertSame($italic, $style->italic);
        self::assertSame($underline, $style->underline);
    }

    /**
     * @return iterable<string, array{string, bool, bool, bool}>
     */
    public static function attributeProvider(): iterable
    {
        yield 'bold keyword' => ['font-weight: bold', true, false, false];
        yield 'bolder keyword' => ['font-weight: bolder', true, false, false];
        yield 'numeric bold' => ['font-weight: 600', true, false, false];
        yield 'numeric regular' => ['font-weight: 400', false, false, false];
        yield 'oblique' => ['font-style: oblique', false, true, false];
        yield 'normal style' => ['font-style: normal', false, false, false];
        yield 'underline shorthand' => ['text-decoration: underline dotted', false, false, true];
        yield 'underline longhand' => ['text-decoration-line: underline', false, false, true];
        yield 'uppercase property' => ['FONT-WEIGHT: BOLD', true, false, false];
    }

    public function testIgnoresUnsupportedSelectorsAndDeclarations(): void
    {
        $theme = AnsiTheme::fromTheme($this->createTheme(
            ['keyword' => 'kw', 'string' => 'str', 'comment' => 'cm'],
            <<<'CSS'
                /* .kw { color: #111111; } */
                @import url('theme.css');
                .kw:hover { color: #222222; }
                span.kw { color: #333333; }
                .kw > [data-x] { color: #444444; }
                .str { background-color: #555555; padding: 1px; }
                .cm { color }
                @media (prefers-color-scheme: dark) {
                    .cm { color: #666666; }
                }
                CSS,
        ));

        self::assertNull($theme->getStyle(Scope::Keyword));
        self::assertNull($theme->getStyle(Scope::String));
        self::assertSame('#666666', $theme->getStyle(Scope::Comment)?->color);
    }

    public function testLanguageRulesApplyToTheirLanguageOnly(): void
    {
        $stylesheet = '.k { color: #111111; } .language-json .k { color: #222222; } .alto-highlight.language-php .k { font-weight: bold; }';
        $source = $this->createTheme([Scope::Keyword->value => 'k'], $stylesheet);

        self::assertSame('#111111', AnsiTheme::fromTheme($source)->getStyle(Scope::Keyword)?->color);
        self::assertSame('#222222', AnsiTheme::fromTheme($source, 'json')->getStyle(Scope::Keyword)?->color);
        self::assertSame('#222222', AnsiTheme::fromTheme($source, ' JSON ')->getStyle(Scope::Keyword)?->color);
        self::assertSame('#111111', AnsiTheme::fromTheme($source, 'yaml')->getStyle(Scope::Keyword)?->color);
        self::assertFalse(AnsiTheme::fromTheme($source, 'yaml')->getStyle(Scope::Keyword)?->bold);
        self::assertTrue(AnsiTheme::fromTheme($source, 'php')->getStyle(Scope::Keyword)?->bold);
    }

    public function testLanguageRuleWithInheritColorFallsBackToTheTerminalDefault(): void
    {
        $source = $this->createTheme([Scope::Keyword->value => 'k'], '.k { color: #111111; } .language-go .k { color: inherit; }');

        self::assertNull(AnsiTheme::fromTheme($source, 'go')->getStyle(Scope::Keyword));
    }

    /**
     * @param array<string, string> $cssClasses
     */
    private function createTheme(array $cssClasses, string $stylesheet): ThemeInterface
    {
        return new class ($cssClasses, $stylesheet) implements ThemeInterface {
            /**
             * @param array<string, string> $cssClasses
             */
            public function __construct(
                private readonly array $cssClasses,
                private readonly string $stylesheet,
            ) {}

            public function getCssClasses(): array
            {
                return $this->cssClasses + ['whitespace' => '   '];
            }

            public function getStylesheet(): string
            {
                return $this->stylesheet;
            }

            public function getName(): string
            {
                return 'test';
            }

            public function isDark(): bool
            {
                return true;
            }
        };
    }
}
