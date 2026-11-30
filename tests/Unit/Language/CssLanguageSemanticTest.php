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

use Alto\Code\Highlight\Language\AbstractCssLanguage;
use Alto\Code\Highlight\Language\CssLanguage;
use Alto\Code\Highlight\Language\LanguageInterface;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DependsExternal;

#[CoversClass(CssLanguage::class)]
#[CoversClass(AbstractCssLanguage::class)]
final class CssLanguageSemanticTest extends SemanticLanguageTestCase
{
    protected function createLanguage(): LanguageInterface
    {
        return new CssLanguage();
    }

    public function testBasicRuleTokenization(): void
    {
        $this->assertSemanticTokens(
            'body { color: #fff; margin: 0; display: block; }',
            [
                ['body', Scope::TagName],
                ['{', Scope::Punctuation],
                ['color', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['#fff', Scope::BuiltInConstant],
                [';', Scope::Punctuation],
                ['margin', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['0', Scope::Number],
                [';', Scope::Punctuation],
                ['display', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['block', Scope::AttributeValue],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testAtRuleAndPseudoSelectorHandling(): void
    {
        $this->assertSemanticTokens(
            '@media screen { button:hover { transform: scale(1.1); } }',
            [
                ['@media', Scope::Keyword],
                ['screen', Scope::AttributeValue],
                ['{', Scope::Punctuation],
                ['button', Scope::TagName],
                [':hover', Scope::TagName],
                ['{', Scope::Punctuation],
                ['transform', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['scale', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['1.1', Scope::Number],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    #[DependsExternal(CssLanguageTerminationTest::class, 'testValidCssThatUsedToHangTerminates')]
    public function testUnquotedUrlWithSchemeIsOneString(): void
    {
        $this->assertSemanticTokens(
            'a { background: url(http://x.com/a.png) no-repeat; }',
            [
                ['a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['background', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['url', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['http://x.com/a.png', Scope::String],
                [')', Scope::Punctuation],
                ['no-repeat', Scope::AttributeValue],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    #[DependsExternal(CssLanguageTerminationTest::class, 'testValidCssThatUsedToHangTerminates')]
    public function testQuotedUrlsAndDataUri(): void
    {
        $this->assertSemanticTokens(
            'a { src: url( "a.woff2" ), url(\'b.woff\'); background: url(data:image/png;base64,AA/*=); color: red; }',
            [
                ['a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['src', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['url', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['"a.woff2"', Scope::String],
                [')', Scope::Punctuation],
                [',', Scope::Punctuation],
                ['url', Scope::FunctionCall], ['(', Scope::Punctuation],
                ["'b.woff'", Scope::String],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['background', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['url', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['data:image/png;base64,AA/*=', Scope::String],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['color', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['red', Scope::AttributeValue],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    #[DependsExternal(CssLanguageTerminationTest::class, 'testValidCssThatUsedToHangTerminates')]
    public function testInternetExplorerPropertyHacks(): void
    {
        $this->assertSemanticTokens(
            '.legacy { *zoom: 1; _height: 1px; }',
            [
                ['.legacy', Scope::TagName],
                ['{', Scope::Punctuation],
                ['*zoom', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['1', Scope::Number],
                [';', Scope::Punctuation],
                ['_height', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['1px', Scope::Number],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    #[DependsExternal(CssLanguageTerminationTest::class, 'testValidCssThatUsedToHangTerminates')]
    public function testNestedParenthesesInFunctions(): void
    {
        $this->assertSemanticTokens(
            'a { width: calc((100% - var(--gap)) / 2); height: min(10vh, max(2rem, 5px)); padding: clamp(1rem, calc(2vw + 4px), 3rem); }',
            [
                ['a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['width', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['calc', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['(', Scope::Punctuation],
                ['100%', Scope::Number],
                ['-', Scope::Operator],
                ['var', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['--gap', Scope::Variable],
                [')', Scope::Punctuation],
                [')', Scope::Punctuation],
                ['/', Scope::Operator],
                ['2', Scope::Number],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['height', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['min', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['10vh', Scope::Number],
                [',', Scope::Punctuation],
                ['max', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['2rem', Scope::Number],
                [',', Scope::Punctuation],
                ['5px', Scope::Number],
                [')', Scope::Punctuation],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['padding', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['clamp', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['1rem', Scope::Number],
                [',', Scope::Punctuation],
                ['calc', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['2vw', Scope::Number],
                ['+', Scope::Operator],
                ['4px', Scope::Number],
                [')', Scope::Punctuation],
                [',', Scope::Punctuation],
                ['3rem', Scope::Number],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    #[DependsExternal(CssLanguageTerminationTest::class, 'testValidCssThatUsedToHangTerminates')]
    public function testImportantFlag(): void
    {
        $this->assertSemanticTokens(
            'a { color: red !important; margin: 0 ! IMPORTANT; }',
            [
                ['a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['color', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['red', Scope::AttributeValue],
                ['!important', Scope::Keyword],
                [';', Scope::Punctuation],
                ['margin', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['0', Scope::Number],
                ['! IMPORTANT', Scope::Keyword],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    #[DependsExternal(CssLanguageTerminationTest::class, 'testValidCssThatUsedToHangTerminates')]
    public function testCustomProperties(): void
    {
        $this->assertSemanticTokens(
            ':root { --gap: 8px; --brand: #36f; } a { margin: var(--gap, calc((1px + 2px))); }',
            [
                [':root', Scope::TagName],
                ['{', Scope::Punctuation],
                ['--gap', Scope::Variable],
                [':', Scope::Punctuation],
                ['8px', Scope::Number],
                [';', Scope::Punctuation],
                ['--brand', Scope::Variable],
                [':', Scope::Punctuation],
                ['#36f', Scope::BuiltInConstant],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['margin', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['var', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['--gap', Scope::Variable],
                [',', Scope::Punctuation],
                ['calc', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['(', Scope::Punctuation],
                ['1px', Scope::Number],
                ['+', Scope::Operator],
                ['2px', Scope::Number],
                [')', Scope::Punctuation],
                [')', Scope::Punctuation],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    #[DependsExternal(CssLanguageTerminationTest::class, 'testValidCssThatUsedToHangTerminates')]
    public function testAttributeSelectors(): void
    {
        $this->assertSemanticTokens(
            'a[href^="http://"], a[target=_blank i], [*|data-x] {}',
            [
                ['a', Scope::TagName],
                ['[', Scope::Punctuation],
                ['href', Scope::TagName],
                ['^=', Scope::Operator],
                ['"http://"', Scope::String],
                [']', Scope::Punctuation],
                [',', Scope::Punctuation],
                ['a', Scope::TagName],
                ['[', Scope::Punctuation],
                ['target', Scope::TagName],
                ['=', Scope::Operator],
                ['_blank', Scope::TagAttributeValue],
                ['i', Scope::Keyword],
                [']', Scope::Punctuation],
                [',', Scope::Punctuation],
                ['[', Scope::Punctuation],
                ['*', Scope::Punctuation],
                ['|', Scope::Punctuation],
                ['data-x', Scope::TagName],
                [']', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    #[DependsExternal(CssLanguageTerminationTest::class, 'testValidCssThatUsedToHangTerminates')]
    public function testPseudoClassesAndPseudoElements(): void
    {
        $this->assertSemanticTokens(
            'ul li:nth-child(-n+3)::before, li:nth-child(2n of .item), p:lang(en):first-child, tr:nth-of-type(2n + 1):lang("de") {}',
            [
                ['ul', Scope::TagName],
                ['li', Scope::TagName],
                [':nth-child', Scope::TagName],
                ['(', Scope::Punctuation],
                ['-n', Scope::Number],
                ['+3', Scope::Number],
                [')', Scope::Punctuation],
                ['::before', Scope::TagName],
                [',', Scope::Punctuation],
                ['li', Scope::TagName],
                [':nth-child', Scope::TagName],
                ['(', Scope::Punctuation],
                ['2n', Scope::Number],
                ['of', Scope::Keyword],
                ['.item', Scope::TagName],
                [')', Scope::Punctuation],
                [',', Scope::Punctuation],
                ['p', Scope::TagName],
                [':lang', Scope::TagName],
                ['(', Scope::Punctuation],
                ['en', Scope::AttributeValue],
                [')', Scope::Punctuation],
                [':first-child', Scope::TagName],
                [',', Scope::Punctuation],
                ['tr', Scope::TagName],
                [':nth-of-type', Scope::TagName],
                ['(', Scope::Punctuation],
                ['2n', Scope::Number],
                ['+', Scope::Operator],
                ['1', Scope::Number],
                [')', Scope::Punctuation],
                [':lang', Scope::TagName],
                ['(', Scope::Punctuation],
                ['"de"', Scope::String],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    #[DependsExternal(CssLanguageTerminationTest::class, 'testValidCssThatUsedToHangTerminates')]
    public function testFunctionalPseudoClassesWithNestedSelectors(): void
    {
        $this->assertSemanticTokens(
            ':is(h1, h2):where(.title, :not(.muted)) > a:has(> img, :is(.icon)) {}',
            [
                [':is', Scope::TagName],
                ['(', Scope::Punctuation],
                ['h1', Scope::TagName],
                [',', Scope::Punctuation],
                ['h2', Scope::TagName],
                [')', Scope::Punctuation],
                [':where', Scope::TagName],
                ['(', Scope::Punctuation],
                ['.title', Scope::TagName],
                [',', Scope::Punctuation],
                [':not', Scope::TagName],
                ['(', Scope::Punctuation],
                ['.muted', Scope::TagName],
                [')', Scope::Punctuation],
                [')', Scope::Punctuation],
                ['>', Scope::Punctuation],
                ['a', Scope::TagName],
                [':has', Scope::TagName],
                ['(', Scope::Punctuation],
                ['>', Scope::Punctuation],
                ['img', Scope::TagName],
                [',', Scope::Punctuation],
                [':is', Scope::TagName],
                ['(', Scope::Punctuation],
                ['.icon', Scope::TagName],
                [')', Scope::Punctuation],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    #[DependsExternal(CssLanguageTerminationTest::class, 'testValidCssThatUsedToHangTerminates')]
    public function testImportAndMediaAtRules(): void
    {
        $this->assertSemanticTokens(
            '@import url(theme.css) screen; @media only screen and (min-width: 768px) { .grid { gap: 1rem; } }',
            [
                ['@import', Scope::Keyword],
                ['url', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['theme.css', Scope::String],
                [')', Scope::Punctuation],
                ['screen', Scope::AttributeValue],
                [';', Scope::Punctuation],
                ['@media', Scope::Keyword],
                ['only', Scope::KeywordOperator],
                ['screen', Scope::AttributeValue],
                ['and', Scope::KeywordOperator],
                ['(', Scope::Punctuation],
                ['min-width', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['768px', Scope::Number],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['.grid', Scope::TagName],
                ['{', Scope::Punctuation],
                ['gap', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['1rem', Scope::Number],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    #[DependsExternal(CssLanguageTerminationTest::class, 'testValidCssThatUsedToHangTerminates')]
    public function testSupportsAndFontFaceAtRules(): void
    {
        $this->assertSemanticTokens(
            '@supports (display: grid) and (not (display: inline-grid)) { a { b: c } } @font-face { font-family: "Inter"; src: url(/f.woff2) format("woff2"); }',
            [
                ['@supports', Scope::Keyword],
                ['(', Scope::Punctuation],
                ['display', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['grid', Scope::AttributeValue],
                [')', Scope::Punctuation],
                ['and', Scope::KeywordOperator],
                ['(', Scope::Punctuation],
                ['not', Scope::KeywordOperator],
                ['(', Scope::Punctuation],
                ['display', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['inline-grid', Scope::AttributeValue],
                [')', Scope::Punctuation],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['b', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['c', Scope::AttributeValue],
                ['}', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['@font-face', Scope::Keyword],
                ['{', Scope::Punctuation],
                ['font-family', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['"Inter"', Scope::String],
                [';', Scope::Punctuation],
                ['src', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['url', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['/f.woff2', Scope::String],
                [')', Scope::Punctuation],
                ['format', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['"woff2"', Scope::String],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    #[DependsExternal(CssLanguageTerminationTest::class, 'testValidCssThatUsedToHangTerminates')]
    public function testNestedRulesInsideDeclarationBlock(): void
    {
        $this->assertSemanticTokens(
            '.card { color: red; &:hover { color: blue; } }',
            [
                ['.card', Scope::TagName],
                ['{', Scope::Punctuation],
                ['color', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['red', Scope::AttributeValue],
                [';', Scope::Punctuation],
                ['&', Scope::Operator],
                [':hover', Scope::TagName],
                ['{', Scope::Punctuation],
                ['color', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['blue', Scope::AttributeValue],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    #[DependsExternal(CssLanguageTerminationTest::class, 'testValidCssThatUsedToHangTerminates')]
    public function testTopLevelDeclarationsAndSelectors(): void
    {
        $this->assertSemanticTokens(
            'color: red; background: url(http://x.com/a.png)',
            [
                ['color', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['red', Scope::AttributeValue],
                [';', Scope::Punctuation],
                ['background', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['url', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['http://x.com/a.png', Scope::String],
                [')', Scope::Punctuation],
            ],
        );

        $this->assertSemanticTokens(
            'a:hover',
            [
                ['a', Scope::TagName],
                [':hover', Scope::TagName],
            ],
        );
    }

    #[DependsExternal(CssLanguageTerminationTest::class, 'testValidCssThatUsedToHangTerminates')]
    public function testStringsWithEscapedQuotes(): void
    {
        $this->assertSemanticTokens(
            'q::before { content: "say \\"hi\\""; }',
            [
                ['q', Scope::TagName],
                ['::before', Scope::TagName],
                ['{', Scope::Punctuation],
                ['content', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['"say \\"hi\\""', Scope::String],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    #[DependsExternal(CssLanguageTerminationTest::class, 'testValidCssThatUsedToHangTerminates')]
    public function testUnmatchedCharactersFallBackToPunctuation(): void
    {
        $this->assertSemanticTokens(
            'a $ b { x: y !; 10%; }',
            [
                ['a', Scope::TagName],
                ['$', Scope::Punctuation],
                ['b', Scope::TagName],
                ['{', Scope::Punctuation],
                ['x', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['y', Scope::AttributeValue],
                ['!', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['10%', Scope::Number],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    #[DependsExternal(CssLanguageTerminationTest::class, 'testValidCssThatUsedToHangTerminates')]
    #[DependsExternal(CssLanguageTerminationTest::class, 'testGeneratedCssTerminatesAndRoundTrips')]
    #[DataProvider('provideMalformedCss')]
    public function testMalformedCssRebuildsInput(string $code): void
    {
        $text = implode('', array_map(
            static fn(ParsedToken $token): string => $token->getText(),
            $this->parseCode($code)->getTokens(),
        ));

        self::assertSame($code, $text);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideMalformedCss(): iterable
    {
        yield 'unterminated url' => ['a { background: url(http://x'];
        yield 'url ending with a backslash' => ['a { background: url(x\\'];
        yield 'url interrupted by a brace' => ['a { background: url(x } b { c: d }'];
        yield 'unterminated string' => ['a { content: "x'];
        yield 'unterminated attribute selector' => ['a[href="x'];
        yield 'unterminated pseudo-class arguments' => [':is(a, :not(b'];
        yield 'unterminated function' => ['a { b: c((1px'];
        yield 'stray closing parenthesis' => ['a { b: c); } d) { }'];
        yield 'stray closing braces' => ['} } a { }'];
        yield 'unterminated comment' => ['a { /* b'];
        yield 'escaped identifiers' => ['.a\\:b, #\\31 x { c\\:d: e\\9; }'];
        yield 'multibyte identifiers' => ['.café::after { content: "é"; grid-area: zoné; }'];
        yield 'at-rule without a name' => ['@ { }'];
        yield 'colon without a property' => ['a { : b; }'];
        yield 'stray characters' => ['a $ b { x: y !; ` }'];
        yield 'missing closing brace' => [".a { color: red\n.b { top: 0 }\n.c { top: 0 }"];
        yield 'escaped braces and semicolon in a selector' => ['.a\\{ .b\\} .c\\; { top: 0 }'];
    }

    #[DependsExternal(CssLanguageTerminationTest::class, 'testValidCssThatUsedToHangTerminates')]
    public function testColonInsideValueIsNotAPropertyName(): void
    {
        $this->assertSemanticTokens(
            'a { color : red; b: c(d:e); }',
            [
                ['a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['color', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['red', Scope::AttributeValue],
                [';', Scope::Punctuation],
                ['b', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['c', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['d', Scope::AttributeValue],
                [':', Scope::Punctuation],
                ['e', Scope::AttributeValue],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testExtensionPointSeesTheScannerState(): void
    {
        $language = new class extends AbstractCssLanguage {
            /**
             * @var list<string>
             */
            public array $states = [];

            protected function scanExtension(string $code, int $position, int $length): ?array
            {
                if ('~' !== $code[$position] || self::MODE_VALUE !== $this->getMode()) {
                    return null;
                }

                $this->states[] = $this->getDepth() . ' ' . ($this->getContext() ?? 'none');

                return [1, Scope::Operator];
            }
        };

        $tokens = array_map(
            static fn(ParsedToken $token): array => [$token->getText(), $token->getScope()],
            array_values(array_filter(
                $language->parse('a ~ b { c: ~ d(~) }')->getTokens(),
                static fn(ParsedToken $token): bool => Scope::Whitespace !== $token->getScope(),
            )),
        );

        self::assertSame(
            [
                ['a', Scope::TagName],
                ['~', Scope::Punctuation],
                ['b', Scope::TagName],
                ['{', Scope::Punctuation],
                ['c', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['~', Scope::Operator],
                ['d', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['~', Scope::Operator],
                [')', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
            $tokens,
        );
        self::assertSame(['1 none', '1 function'], $language->states);
    }

    #[DependsExternal(CssLanguageTerminationTest::class, 'testSubclassWithNonAdvancingHelpersTerminates')]
    public function testLoopFallbackEmitsTheCurrentByteWhenAHelperDoesNotAdvance(): void
    {
        $language = new class extends AbstractCssLanguage {
            protected function parseQuotedString(string $code, int $position): string
            {
                return '';
            }
        };

        $tokens = array_map(
            static fn(ParsedToken $token): array => [$token->getText(), $token->getScope()],
            array_values(array_filter(
                $language->parse('a { b: "x" c("y") }')->getTokens(),
                static fn(ParsedToken $token): bool => Scope::Whitespace !== $token->getScope(),
            )),
        );

        self::assertSame(
            [
                ['a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['b', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['"', Scope::Punctuation],
                ['x', Scope::AttributeValue],
                ['"', Scope::Punctuation],
                ['c', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['"', Scope::Punctuation],
                ['y', Scope::AttributeValue],
                ['"', Scope::Punctuation],
                [')', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
            $tokens,
        );
    }
}
