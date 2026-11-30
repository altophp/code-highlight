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

/**
 * Selectors with pseudo-classes, nested rules, at-rule preludes, attribute selectors,
 * numbers, if() and custom properties.
 */
#[CoversClass(CssLanguage::class)]
#[CoversClass(AbstractCssLanguage::class)]
final class CssModernSyntaxTest extends SemanticLanguageTestCase
{
    protected function createLanguage(): LanguageInterface
    {
        return new CssLanguage();
    }

    public function testPseudoClassesAndElementsAreSelectors(): void
    {
        $this->assertSemanticTokens(
            "li:first-child, input:disabled,\n::selection, p:not(.special), li:nth-child(2n), a::before {}",
            [
                ['li', Scope::TagName],
                [':first-child', Scope::TagName],
                [',', Scope::Punctuation],
                ['input', Scope::TagName],
                [':disabled', Scope::TagName],
                [',', Scope::Punctuation],
                ['::selection', Scope::TagName],
                [',', Scope::Punctuation],
                ['p', Scope::TagName],
                [':not', Scope::TagName],
                ['(', Scope::Punctuation],
                ['.special', Scope::TagName],
                [')', Scope::Punctuation],
                [',', Scope::Punctuation],
                ['li', Scope::TagName],
                [':nth-child', Scope::TagName],
                ['(', Scope::Punctuation],
                ['2n', Scope::Number],
                [')', Scope::Punctuation],
                [',', Scope::Punctuation],
                ['a', Scope::TagName],
                ['::before', Scope::TagName],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testMinifiedRuleWithPseudoClass(): void
    {
        $this->assertSemanticTokens(
            'a:hover{color:red}',
            [
                ['a', Scope::TagName],
                [':hover', Scope::TagName],
                ['{', Scope::Punctuation],
                ['color', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['red', Scope::AttributeValue],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testKeywordArgumentsOfNthPseudoClasses(): void
    {
        $this->assertSemanticTokens(
            ':nth-child(odd of .item), :lang(en) {}',
            [
                [':nth-child', Scope::TagName],
                ['(', Scope::Punctuation],
                ['odd', Scope::AttributeValue],
                ['of', Scope::Keyword],
                ['.item', Scope::TagName],
                [')', Scope::Punctuation],
                [',', Scope::Punctuation],
                [':lang', Scope::TagName],
                ['(', Scope::Punctuation],
                ['en', Scope::AttributeValue],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testEscapedClassName(): void
    {
        $this->assertSemanticTokens(
            '.md\:flex:hover {}',
            [
                ['.md\:flex', Scope::TagName],
                [':hover', Scope::TagName],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testNativeNesting(): void
    {
        $this->assertSemanticTokens(
            '.card { &:hover { top: 0 } & .title { top: 0 } .grid { top: 0 } dialog[open] { top: 0 } .btn:has(> svg) { top: 0 } }',
            [
                ['.card', Scope::TagName],
                ['{', Scope::Punctuation],
                ['&', Scope::Operator],
                [':hover', Scope::TagName],
                ...self::topZeroBlock(),
                ['&', Scope::Operator],
                ['.title', Scope::TagName],
                ...self::topZeroBlock(),
                ['.grid', Scope::TagName],
                ...self::topZeroBlock(),
                ['dialog', Scope::TagName],
                ['[', Scope::Punctuation],
                ['open', Scope::TagName],
                [']', Scope::Punctuation],
                ...self::topZeroBlock(),
                ['.btn', Scope::TagName],
                [':has', Scope::TagName],
                ['(', Scope::Punctuation],
                ['>', Scope::Punctuation],
                ['svg', Scope::TagName],
                [')', Scope::Punctuation],
                ...self::topZeroBlock(),
                ['}', Scope::Punctuation],
            ],
        );
    }

    /**
     * @param list<array{string, Scope}> $prelude
     */
    #[DataProvider('provideGroupingAtRules')]
    public function testRuleInsideGroupingAtRuleIsASelector(string $code, array $prelude): void
    {
        $this->assertSemanticTokens(
            $code,
            [
                ...$prelude,
                ['{', Scope::Punctuation],
                ['.a', Scope::TagName],
                [':hover', Scope::TagName],
                ...self::topZeroBlock(),
                ['}', Scope::Punctuation],
            ],
        );
    }

    /**
     * @return iterable<string, array{string, list<array{string, Scope}>}>
     */
    public static function provideGroupingAtRules(): iterable
    {
        yield '@media' => ['@media screen { .a:hover { top: 0 } }', [['@media', Scope::Keyword], ['screen', Scope::AttributeValue]]];
        yield '@layer' => ['@layer base { .a:hover { top: 0 } }', [['@layer', Scope::Keyword], ['base', Scope::AttributeValue]]];
        yield '@scope' => ['@scope { .a:hover { top: 0 } }', [['@scope', Scope::Keyword]]];
        yield '@container' => ['@container card { .a:hover { top: 0 } }', [['@container', Scope::Keyword], ['card', Scope::AttributeValue]]];
        yield '@supports' => [
            '@supports (display: grid) { .a:hover { top: 0 } }',
            [['@supports', Scope::Keyword], ['(', Scope::Punctuation], ['display', Scope::AttributeName], [':', Scope::Punctuation], ['grid', Scope::AttributeValue], [')', Scope::Punctuation]],
        ];
        yield '@starting-style' => ['@starting-style { .a:hover { top: 0 } }', [['@starting-style', Scope::Keyword]]];
    }

    public function testScopeSelector(): void
    {
        $this->assertSemanticTokens(
            '@scope (.card) to (.content) { :scope { top: 0 } }',
            [
                ['@scope', Scope::Keyword],
                ['(', Scope::Punctuation],
                ['.card', Scope::TagName],
                [')', Scope::Punctuation],
                ['to', Scope::Keyword],
                ['(', Scope::Punctuation],
                ['.content', Scope::TagName],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                [':scope', Scope::TagName],
                ...self::topZeroBlock(),
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testPropertyAfterNestedRule(): void
    {
        $this->assertSemanticTokens(
            '.a { .b { color: red } color: blue; }',
            [
                ['.a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['.b', Scope::TagName],
                ['{', Scope::Punctuation],
                ['color', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['red', Scope::AttributeValue],
                ['}', Scope::Punctuation],
                ['color', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['blue', Scope::AttributeValue],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testMediaWithDeclarationsAndNestedRules(): void
    {
        $block = [
            ['{', Scope::Punctuation],
            ['color', Scope::AttributeName],
            [':', Scope::Punctuation],
            ['red', Scope::AttributeValue],
            [';', Scope::Punctuation],
            ['.x', Scope::TagName],
            ...self::topZeroBlock(),
            ['}', Scope::Punctuation],
        ];
        $prelude = [
            ['@media', Scope::Keyword],
            ['(', Scope::Punctuation],
            ['width', Scope::AttributeName],
            ['>', Scope::Operator],
            ['40rem', Scope::Number],
            [')', Scope::Punctuation],
        ];

        $this->assertSemanticTokens(
            '.card { @media (width > 40rem) { color: red; .x { top: 0 } } }',
            [['.card', Scope::TagName], ['{', Scope::Punctuation], ...$prelude, ...$block, ['}', Scope::Punctuation]],
        );
        $this->assertSemanticTokens('@media (width > 40rem) { color: red; .x { top: 0 } }', [...$prelude, ...$block]);
    }

    public function testNestedSelectorListAcrossLines(): void
    {
        $this->assertSemanticTokens(
            ".x {\n  .a,\n  .b:focus {\n    top: 0;\n  }\n}",
            [
                ['.x', Scope::TagName],
                ['{', Scope::Punctuation],
                ['.a', Scope::TagName],
                [',', Scope::Punctuation],
                ['.b', Scope::TagName],
                [':focus', Scope::TagName],
                ['{', Scope::Punctuation],
                ['top', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['0', Scope::Number],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testCommentBetweenSelectorAndBlock(): void
    {
        $this->assertSemanticTokens(
            '.a /* top */ { .b /* nested */ { top: 0 } }',
            [
                ['.a', Scope::TagName],
                ['/* top */', Scope::Comment],
                ['{', Scope::Punctuation],
                ['.b', Scope::TagName],
                ['/* nested */', Scope::Comment],
                ...self::topZeroBlock(),
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testDeclarationValuesWithColonOrSlashStayDeclarations(): void
    {
        $this->assertSemanticTokens(
            '.a { background: url(a:b); grid-area: 1 / 2; .b { top: 0 } }',
            [
                ['.a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['background', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['url', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['a:b', Scope::String],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['grid-area', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['1', Scope::Number],
                ['/', Scope::Operator],
                ['2', Scope::Number],
                [';', Scope::Punctuation],
                ['.b', Scope::TagName],
                ...self::topZeroBlock(),
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testCustomPropertyValueWithBracesIsADeclaration(): void
    {
        $this->assertSemanticTokens(
            '.a { --empty: {}; color: red }',
            [
                ['.a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['--empty', Scope::Variable],
                [':', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['color', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['red', Scope::AttributeValue],
                ['}', Scope::Punctuation],
            ],
        );
    }

    /**
     * @param list<array{string, Scope}> $expected
     */
    #[DataProvider('provideAtRulePreludes')]
    public function testAtRulePrelude(string $code, array $expected): void
    {
        $this->assertSemanticTokens($code, $expected);
    }

    /**
     * @return iterable<string, array{string, list<array{string, Scope}>}>
     */
    public static function provideAtRulePreludes(): iterable
    {
        yield '@function' => ['@function --fluid(--min, --max);', [
            ['@function', Scope::KeywordDeclaration],
            ['--fluid', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            ['--min', Scope::Variable],
            [',', Scope::Punctuation],
            ['--max', Scope::Variable],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
        ]];
        yield '@container' => ['@container card (width > 40rem);', [
            ['@container', Scope::Keyword],
            ['card', Scope::AttributeValue],
            ['(', Scope::Punctuation],
            ['width', Scope::AttributeName],
            ['>', Scope::Operator],
            ['40rem', Scope::Number],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
        ]];
        yield '@layer' => ['@layer reset, base;', [
            ['@layer', Scope::Keyword],
            ['reset', Scope::AttributeValue],
            [',', Scope::Punctuation],
            ['base', Scope::AttributeValue],
            [';', Scope::Punctuation],
        ]];
        yield '@import' => ['@import "style.css" layer(base) screen and (orientation: landscape);', [
            ['@import', Scope::Keyword],
            ['"style.css"', Scope::String],
            ['layer', Scope::FunctionCall], ['(', Scope::Punctuation],
            ['base', Scope::AttributeValue],
            [')', Scope::Punctuation],
            ['screen', Scope::AttributeValue],
            ['and', Scope::KeywordOperator],
            ['(', Scope::Punctuation],
            ['orientation', Scope::AttributeName],
            [':', Scope::Punctuation],
            ['landscape', Scope::AttributeValue],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
        ]];
        yield '@namespace' => ['@namespace svg url(http://www.w3.org/2000/svg);', [
            ['@namespace', Scope::Keyword],
            ['svg', Scope::NamespaceName],
            ['url', Scope::FunctionCall], ['(', Scope::Punctuation],
            ['http://www.w3.org/2000/svg', Scope::String],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
        ]];
        yield '@media range' => ['@media (400px <= width <= 700px) and (aspect-ratio: 16 / 9);', [
            ['@media', Scope::Keyword],
            ['(', Scope::Punctuation],
            ['400px', Scope::Number],
            ['<=', Scope::Operator],
            ['width', Scope::AttributeName],
            ['<=', Scope::Operator],
            ['700px', Scope::Number],
            [')', Scope::Punctuation],
            ['and', Scope::KeywordOperator],
            ['(', Scope::Punctuation],
            ['aspect-ratio', Scope::AttributeName],
            [':', Scope::Punctuation],
            ['16', Scope::Number],
            ['/', Scope::Operator],
            ['9', Scope::Number],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
        ]];
        yield '@supports not' => ['@supports not (display: grid);', [
            ['@supports', Scope::Keyword],
            ['not', Scope::KeywordOperator],
            ['(', Scope::Punctuation],
            ['display', Scope::AttributeName],
            [':', Scope::Punctuation],
            ['grid', Scope::AttributeValue],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
        ]];
        yield '@property' => ['@property --hue {}', [
            ['@property', Scope::Keyword],
            ['--hue', Scope::Variable],
            ['{', Scope::Punctuation],
            ['}', Scope::Punctuation],
        ]];
        yield '@keyframes' => ['@keyframes pulse { from {} 50% {} }', [
            ['@keyframes', Scope::Keyword],
            ['pulse', Scope::AttributeValue],
            ['{', Scope::Punctuation],
            ['from', Scope::TagName],
            ['{', Scope::Punctuation],
            ['}', Scope::Punctuation],
            ['50%', Scope::Number],
            ['{', Scope::Punctuation],
            ['}', Scope::Punctuation],
            ['}', Scope::Punctuation],
        ]];
        yield '@page' => ['@page :first {}', [
            ['@page', Scope::Keyword],
            [':first', Scope::TagName],
            ['{', Scope::Punctuation],
            ['}', Scope::Punctuation],
        ]];
        yield '@charset' => ['@charset "UTF-8";', [
            ['@charset', Scope::Keyword],
            ['"UTF-8"', Scope::String],
            [';', Scope::Punctuation],
        ]];
    }

    public function testAttributeSelectors(): void
    {
        $this->assertSemanticTokens(
            '[href^="https" i], [type=text], [title="a b"], svg|rect {}',
            [
                ['[', Scope::Punctuation],
                ['href', Scope::TagName],
                ['^=', Scope::Operator],
                ['"https"', Scope::String],
                ['i', Scope::Keyword],
                [']', Scope::Punctuation],
                [',', Scope::Punctuation],
                ['[', Scope::Punctuation],
                ['type', Scope::TagName],
                ['=', Scope::Operator],
                ['text', Scope::TagAttributeValue],
                [']', Scope::Punctuation],
                [',', Scope::Punctuation],
                ['[', Scope::Punctuation],
                ['title', Scope::TagName],
                ['=', Scope::Operator],
                ['"a b"', Scope::String],
                [']', Scope::Punctuation],
                [',', Scope::Punctuation],
                ['svg', Scope::TagName],
                ['|', Scope::Punctuation],
                ['rect', Scope::TagName],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    #[DataProvider('provideNumbers')]
    public function testNumbersKeepTheirUnit(string $number): void
    {
        $this->assertSemanticTokens(
            "a { margin: {$number}; }",
            [
                ['a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['margin', Scope::AttributeName],
                [':', Scope::Punctuation],
                [$number, Scope::Number],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideNumbers(): iterable
    {
        foreach (['0', '0.15', '.5', '70%', '2rem', '45deg', '1fr', '-1px', '+.5em', '1e3', '0.2s'] as $number) {
            yield $number => [$number];
        }
    }

    public function testNumbersAndOperatorsInFunctionArguments(): void
    {
        $this->assertSemanticTokens(
            'a { color: rgb(from var(--c) r g b / 50%); width: calc(100% - 2px); }',
            [
                ['a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['color', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['rgb', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['from', Scope::AttributeValue],
                ['var', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['--c', Scope::Variable],
                [')', Scope::Punctuation],
                ['r', Scope::AttributeValue],
                ['g', Scope::AttributeValue],
                ['b', Scope::AttributeValue],
                ['/', Scope::Operator],
                ['50%', Scope::Number],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['width', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['calc', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['100%', Scope::Number],
                ['-', Scope::Operator],
                ['2px', Scope::Number],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testCommaSeparatedValues(): void
    {
        $this->assertSemanticTokens(
            'a { font-family: -apple-system, "Segoe UI", sans-serif; }',
            [
                ['a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['font-family', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['-apple-system', Scope::AttributeValue],
                [',', Scope::Punctuation],
                ['"Segoe UI"', Scope::String],
                [',', Scope::Punctuation],
                ['sans-serif', Scope::AttributeValue],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testIfFunctionSeparators(): void
    {
        $this->assertSemanticTokens(
            '.a { padding: if(style(--size: big): 2rem; else: 1rem); .b { top: 0 } }',
            [
                ['.a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['padding', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['if', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['style', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['--size', Scope::Variable],
                [':', Scope::Punctuation],
                ['big', Scope::AttributeValue],
                [')', Scope::Punctuation],
                [':', Scope::Punctuation],
                ['2rem', Scope::Number],
                [';', Scope::Punctuation],
                ['else', Scope::Keyword],
                [':', Scope::Punctuation],
                ['1rem', Scope::Number],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['.b', Scope::TagName],
                ...self::topZeroBlock(),
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testCustomPropertiesAreVariables(): void
    {
        $this->assertSemanticTokens(
            ':root { --accent: oklch(70% 0.15 var(--hue)); } a { font-size: --fluid(1rem, 2rem); }',
            [
                [':root', Scope::TagName],
                ['{', Scope::Punctuation],
                ['--accent', Scope::Variable],
                [':', Scope::Punctuation],
                ['oklch', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['70%', Scope::Number],
                ['0.15', Scope::Number],
                ['var', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['--hue', Scope::Variable],
                [')', Scope::Punctuation],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['font-size', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['--fluid', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['1rem', Scope::Number],
                [',', Scope::Punctuation],
                ['2rem', Scope::Number],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testSubclassSelectorScopeHookIsHonored(): void
    {
        $language = new class extends AbstractCssLanguage {
            protected function determineSelectorScope(string $selector): Scope
            {
                return str_starts_with($selector, ':') ? Scope::AttributeName : Scope::TagName;
            }
        };

        $tokens = array_map(
            static fn(ParsedToken $token): array => [$token->getText(), $token->getScope()],
            array_values(array_filter(
                $language->parse('a:hover {}')->getTokens(),
                static fn(ParsedToken $token): bool => Scope::Whitespace !== $token->getScope(),
            )),
        );

        self::assertSame(
            [['a', Scope::TagName], [':hover', Scope::AttributeName], ['{', Scope::Punctuation], ['}', Scope::Punctuation]],
            $tokens,
        );
    }

    public function testEscapedCharacterInNestedSelector(): void
    {
        $this->assertSemanticTokens(
            '.a { .md\:flex { top: 0 } }',
            [
                ['.a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['.md\:flex', Scope::TagName],
                ...self::topZeroBlock(),
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testPreludeCommentsStrayCharactersAndNestedParentheses(): void
    {
        $this->assertSemanticTokens(
            '@media /* print */ screen! {} @scope (.a:not(.b)) {}',
            [
                ['@media', Scope::Keyword],
                ['/* print */', Scope::Comment],
                ['screen', Scope::AttributeValue],
                ['!', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['@scope', Scope::Keyword],
                ['(', Scope::Punctuation],
                ['.a', Scope::TagName],
                [':not', Scope::TagName],
                ['(', Scope::Punctuation],
                ['.b', Scope::TagName],
                [')', Scope::Punctuation],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testMalformedAttributeSelectors(): void
    {
        $this->assertSemanticTokens(
            '[a!] {} [b {} a"x" {}',
            [
                ['[', Scope::Punctuation],
                ['a', Scope::TagName],
                ['!', Scope::Punctuation],
                [']', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['[', Scope::Punctuation],
                ['b', Scope::TagName],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['a', Scope::TagName],
                ['"x"', Scope::String],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    #[DependsExternal(CssLanguageTerminationTest::class, 'testNestingPreludesAndAttributeSelectorsTerminate')]
    public function testNewLoopsAdvanceWhenAHelperDoesNotAdvance(): void
    {
        $language = new class extends AbstractCssLanguage {
            protected function parseQuotedString(string $code, int $position): string
            {
                return '';
            }

            protected function parseComment(string $code, int $position): string
            {
                return '';
            }
        };

        $code = '[a="b"] { .c"d" { e: f } } @import "g" /* h */;';
        $text = implode('', array_map(
            static fn(ParsedToken $token): string => $token->getText(),
            $language->parse($code)->getTokens(),
        ));

        self::assertSame($code, $text);
    }

    public function testSlashBetweenNumbersIsAnOperator(): void
    {
        $this->assertSemanticTokens(
            'a { font: 12px/1.5 "Inter", sans-serif; }',
            [
                ['a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['font', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['12px', Scope::Number],
                ['/', Scope::Operator],
                ['1.5', Scope::Number],
                ['"Inter"', Scope::String],
                [',', Scope::Punctuation],
                ['sans-serif', Scope::AttributeValue],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testElseIsAKeywordOnlyInsideIf(): void
    {
        $this->assertSemanticTokens(
            'a { b: if(media(width > 40rem): 1rem; else: 2rem); c: else; }',
            [
                ['a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['b', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['if', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['media', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['width', Scope::AttributeValue],
                ['>', Scope::Operator],
                ['40rem', Scope::Number],
                [')', Scope::Punctuation],
                [':', Scope::Punctuation],
                ['1rem', Scope::Number],
                [';', Scope::Punctuation],
                ['else', Scope::Keyword],
                [':', Scope::Punctuation],
                ['2rem', Scope::Number],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['c', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['else', Scope::AttributeValue],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testEscapedBraceStaysInTheSelector(): void
    {
        $this->assertSemanticTokens(
            '.a\{b, .c\}d { top: 0 } .x { .y\{ { top: 0 } }',
            [
                ['.a\{b', Scope::TagName],
                [',', Scope::Punctuation],
                ['.c\}d', Scope::TagName],
                ...self::topZeroBlock(),
                ['.x', Scope::TagName],
                ['{', Scope::Punctuation],
                ['.y\{', Scope::TagName],
                ...self::topZeroBlock(),
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testNegativeStepInNthChild(): void
    {
        $this->assertSemanticTokens(
            'li:nth-child(-n+3), li:nth-last-child(-n + 3), li:nth-child(n) {}',
            [
                ['li', Scope::TagName],
                [':nth-child', Scope::TagName],
                ['(', Scope::Punctuation],
                ['-n', Scope::Number],
                ['+3', Scope::Number],
                [')', Scope::Punctuation],
                [',', Scope::Punctuation],
                ['li', Scope::TagName],
                [':nth-last-child', Scope::TagName],
                ['(', Scope::Punctuation],
                ['-n', Scope::Number],
                ['+', Scope::Operator],
                ['3', Scope::Number],
                [')', Scope::Punctuation],
                [',', Scope::Punctuation],
                ['li', Scope::TagName],
                [':nth-child', Scope::TagName],
                ['(', Scope::Punctuation],
                ['n', Scope::Number],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    /**
     * Recovery from a missing "}": the next rule is nested in the open block, as a browser
     * with CSS nesting reads it, and keeps its selector scopes. A declaration that also lacks
     * its ";" ends at the line break before that rule, so its value does not swallow the
     * selector.
     */
    public function testMissingClosingBraceNestsTheNextRule(): void
    {
        $nested = [
            ['.b', Scope::TagName],
            ...self::topZeroBlock(),
            ['.c', Scope::TagName],
            ['[', Scope::Punctuation],
            ['open', Scope::TagName],
            [']', Scope::Punctuation],
            ...self::topZeroBlock(),
        ];

        $this->assertSemanticTokens(
            ".a { color: red;\n.b { top: 0 }\n.c[open] { top: 0 }",
            [['.a', Scope::TagName], ['{', Scope::Punctuation], ['color', Scope::AttributeName], [':', Scope::Punctuation], ['red', Scope::AttributeValue], [';', Scope::Punctuation], ...$nested],
        );
        $this->assertSemanticTokens(
            ".a { color: red\n.b { top: 0 }\n.c[open] { top: 0 }",
            [['.a', Scope::TagName], ['{', Scope::Punctuation], ['color', Scope::AttributeName], [':', Scope::Punctuation], ['red', Scope::AttributeValue], ...$nested],
        );
    }

    /**
     * The tokens of "{ top: 0 }".
     *
     * @return list<array{string, Scope}>
     */
    private static function topZeroBlock(): array
    {
        return [
            ['{', Scope::Punctuation],
            ['top', Scope::AttributeName],
            [':', Scope::Punctuation],
            ['0', Scope::Number],
            ['}', Scope::Punctuation],
        ];
    }
}
