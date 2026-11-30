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
use Alto\Code\Highlight\Language\ScssLanguage;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(ScssLanguage::class)]
#[CoversClass(CssLanguage::class)]
#[CoversClass(AbstractCssLanguage::class)]
final class ScssLanguageSemanticTest extends SemanticLanguageTestCase
{
    protected function createLanguage(): LanguageInterface
    {
        return new ScssLanguage();
    }

    public function testPlainCssRule(): void
    {
        $this->assertSemanticTokens(
            '.card { color: red; }',
            [
                ['.card', Scope::TagName],
                ['{', Scope::Punctuation],
                ['color', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['red', Scope::AttributeValue],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function plainCssProvider(): iterable
    {
        yield 'rule' => ['body { color: #fff; margin: 0; display: block; }'];
        yield 'selector list and combinators' => ["h1, h2 > a + b ~ i { font-weight: 700 }\n"];
        yield 'pseudo classes and elements' => ['a:hover::before { content: "x:y"; }'];
        yield 'attribute selector' => ['input[type="text"] { border: 1px solid #ccc; }'];
        yield 'functions' => ['.a { width: calc(100% - 2rem); color: rgba(0, 0, 0, 0.5); transform: translateX(var(--x)); }'];
        yield 'url' => ['.a { background: url("a.png") no-repeat; }'];
        yield 'block comment' => ["/* note */\n.a { /* inner */ color: red !important; }"];
        yield 'at-rules' => ['@import "style.css"; @charset "UTF-8"; @font-face { font-family: X; src: url(x.woff2); }'];
        yield 'custom properties' => [':root { --main: #333; } .a { color: var(--main, blue); }'];
        yield 'quoted url with scheme' => ['.a { background: url("http://example.com/a.png") no-repeat; }'];
        yield 'unquoted url with scheme' => ['.a { background: url(http://example.com/a.png); }'];
        yield 'browser hacks' => ['.a { *zoom: 1; _height: 1px; width: calc((1px + 2px)); }'];
        yield 'edge-cases fixture' => [(string) file_get_contents(dirname(__DIR__, 2) . '/Language/css/edge-cases.css')];
        yield 'comprehensive fixture' => [(string) file_get_contents(dirname(__DIR__, 2) . '/Language/css/comprehensive.css')];
        yield 'modern fixture' => [(string) file_get_contents(dirname(__DIR__, 2) . '/Language/css/modern.css')];
    }

    #[DataProvider('plainCssProvider')]
    public function testPlainCssMatchesCssScopes(string $code): void
    {
        $describe = static fn(ParsedToken $token): array => [$token->getText(), $token->getScope()];

        self::assertSame(
            array_map($describe, (new CssLanguage())->parse($code)->getTokens()),
            array_map($describe, $this->parseCode($code)->getTokens()),
        );
    }

    public function testRuleNestedInAtRuleIsASelector(): void
    {
        $this->assertSemanticTokens(
            '@media screen { .a { color: red } }',
            [
                ['@media', Scope::Keyword],
                ['screen', Scope::AttributeValue],
                ['{', Scope::Punctuation],
                ['.a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['color', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['red', Scope::AttributeValue],
                ['}', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testVariableDeclarationsWithFlags(): void
    {
        $this->assertSemanticTokens(
            '$gap: 2rem !default; $color: blue !global; $half: $gap / 2;',
            [
                ['$gap', Scope::Variable],
                [':', Scope::Punctuation],
                ['2rem', Scope::Number],
                ['!default', Scope::Keyword],
                [';', Scope::Punctuation],
                ['$color', Scope::Variable],
                [':', Scope::Punctuation],
                ['blue', Scope::AttributeValue],
                ['!global', Scope::Keyword],
                [';', Scope::Punctuation],
                ['$half', Scope::Variable],
                [':', Scope::Punctuation],
                ['$gap', Scope::Variable],
                ['/', Scope::Operator],
                ['2', Scope::Number],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testModuleVariableAndOperators(): void
    {
        $this->assertSemanticTokens(
            '$r: math.$pi * 2 % 3 >= 1;',
            [
                ['$r', Scope::Variable],
                [':', Scope::Punctuation],
                ['math', Scope::NamespaceName],
                ['.', Scope::Punctuation],
                ['$pi', Scope::Variable],
                ['*', Scope::Operator],
                ['2', Scope::Number],
                ['%', Scope::Operator],
                ['3', Scope::Number],
                ['>=', Scope::Operator],
                ['1', Scope::Number],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testVariableInDeclarationValue(): void
    {
        $this->assertSemanticTokens(
            '.a { padding: $gap 0; margin: 2*$gap; }',
            [
                ['.a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['padding', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['$gap', Scope::Variable],
                ['0', Scope::Number],
                [';', Scope::Punctuation],
                ['margin', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['2', Scope::Number],
                ['*', Scope::Operator],
                ['$gap', Scope::Variable],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testNestingAndParentSelector(): void
    {
        $this->assertSemanticTokens(
            '.card { &:hover { color: red; } &-header { x: y } .dark & { x: y } & + & { x: y } p { x: y } }',
            [
                ['.card', Scope::TagName],
                ['{', Scope::Punctuation],
                ['&', Scope::Operator],
                [':hover', Scope::TagName],
                ['{', Scope::Punctuation],
                ['color', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['red', Scope::AttributeValue],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['&', Scope::Operator],
                ['-header', Scope::TagName],
                ['{', Scope::Punctuation],
                ['x', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['y', Scope::AttributeValue],
                ['}', Scope::Punctuation],
                ['.dark', Scope::TagName],
                ['&', Scope::Operator],
                ['{', Scope::Punctuation],
                ['x', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['y', Scope::AttributeValue],
                ['}', Scope::Punctuation],
                ['&', Scope::Operator],
                ['+', Scope::Punctuation],
                ['&', Scope::Operator],
                ['{', Scope::Punctuation],
                ['x', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['y', Scope::AttributeValue],
                ['}', Scope::Punctuation],
                ['p', Scope::TagName],
                ['{', Scope::Punctuation],
                ['x', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['y', Scope::AttributeValue],
                ['}', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testNestedMediaQuery(): void
    {
        $this->assertSemanticTokens(
            '.r { width: 100%; @media (min-width: 768px) { width: 50%; } }',
            [
                ['.r', Scope::TagName],
                ['{', Scope::Punctuation],
                ['width', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['100%', Scope::Number],
                [';', Scope::Punctuation],
                // The media query prelude follows the CSS selector rules
                ['@media', Scope::Keyword],
                ['(', Scope::Punctuation],
                ['min-width', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['768px', Scope::Number],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['width', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['50%', Scope::Number],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testNestedProperties(): void
    {
        $this->assertSemanticTokens(
            '.a { font: { family: serif; } }',
            [
                ['.a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['font', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['family', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['serif', Scope::AttributeValue],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testMixinDefinitionAndInclude(): void
    {
        $this->assertSemanticTokens(
            '@mixin pad($size: $gap, $args...) { padding: $size; } .a { @include pad(4px, $args: 1); @include flex; }',
            [
                ['@mixin', Scope::KeywordDeclaration],
                ['pad', Scope::FunctionDefinition],
                ['(', Scope::Punctuation],
                ['$size', Scope::Variable],
                [':', Scope::Punctuation],
                ['$gap', Scope::Variable],
                [',', Scope::Punctuation],
                ['$args', Scope::Variable],
                ['...', Scope::Operator],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['padding', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['$size', Scope::Variable],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['.a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['@include', Scope::KeywordDeclaration],
                ['pad', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                ['4px', Scope::Number],
                [',', Scope::Punctuation],
                ['$args', Scope::Variable],
                [':', Scope::Punctuation],
                ['1', Scope::Number],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['@include', Scope::KeywordDeclaration],
                ['flex', Scope::FunctionCall],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testIncludeWithContentBlock(): void
    {
        $this->assertSemanticTokens(
            '@include breakpoint.up(md) { .a { color: red; } } @mixin m { @content; }',
            [
                ['@include', Scope::KeywordDeclaration],
                ['breakpoint', Scope::NamespaceName],
                ['.', Scope::Punctuation],
                ['up', Scope::FunctionCall],
                ['(', Scope::Punctuation],
                ['md', Scope::AttributeValue],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['.a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['color', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['red', Scope::AttributeValue],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['@mixin', Scope::KeywordDeclaration],
                ['m', Scope::FunctionDefinition],
                ['{', Scope::Punctuation],
                ['@content', Scope::Keyword],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testPlaceholderAndExtend(): void
    {
        $this->assertSemanticTokens(
            '%btn { cursor: pointer; } .b { @extend %btn, .base !optional; }',
            [
                ['%btn', Scope::TagName],
                ['{', Scope::Punctuation],
                ['cursor', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['pointer', Scope::AttributeValue],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['.b', Scope::TagName],
                ['{', Scope::Punctuation],
                ['@extend', Scope::Keyword],
                ['%btn', Scope::TagName],
                [',', Scope::Punctuation],
                ['.base', Scope::TagName],
                ['!optional', Scope::Keyword],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testFunctionAndReturn(): void
    {
        $this->assertSemanticTokens(
            '@function strip($n) { @return $n / ($n * 0 + 1); }',
            [
                ['@function', Scope::KeywordDeclaration],
                ['strip', Scope::FunctionDefinition],
                ['(', Scope::Punctuation],
                ['$n', Scope::Variable],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['@return', Scope::KeywordDeclaration],
                ['$n', Scope::Variable],
                ['/', Scope::Operator],
                ['(', Scope::Punctuation],
                ['$n', Scope::Variable],
                ['*', Scope::Operator],
                ['0', Scope::Number],
                ['+', Scope::Operator],
                ['1', Scope::Number],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testIfElseChain(): void
    {
        $this->assertSemanticTokens(
            '@if $a == #fff and not $b { x: y } @else if $a != null or true { x: y } @else { x: y }',
            [
                ['@if', Scope::Keyword],
                ['$a', Scope::Variable],
                ['==', Scope::Operator],
                ['#fff', Scope::BuiltInConstant],
                ['and', Scope::KeywordOperator],
                ['not', Scope::KeywordOperator],
                ['$b', Scope::Variable],
                ['{', Scope::Punctuation],
                ['x', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['y', Scope::AttributeValue],
                ['}', Scope::Punctuation],
                ['@else', Scope::Keyword],
                ['if', Scope::Keyword],
                ['$a', Scope::Variable],
                ['!=', Scope::Operator],
                ['null', Scope::Null],
                ['or', Scope::KeywordOperator],
                ['true', Scope::Boolean],
                ['{', Scope::Punctuation],
                ['x', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['y', Scope::AttributeValue],
                ['}', Scope::Punctuation],
                ['@else', Scope::Keyword],
                ['{', Scope::Punctuation],
                ['x', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['y', Scope::AttributeValue],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testLoops(): void
    {
        $this->assertSemanticTokens(
            '@each $k, $v in $map { } @for $i from 1 through 4 { } @while $i <= 3 { $i: $i + 1; }',
            [
                ['@each', Scope::Keyword],
                ['$k', Scope::Variable],
                [',', Scope::Punctuation],
                ['$v', Scope::Variable],
                ['in', Scope::Keyword],
                ['$map', Scope::Variable],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['@for', Scope::Keyword],
                ['$i', Scope::Variable],
                ['from', Scope::Keyword],
                ['1', Scope::Number],
                ['through', Scope::Keyword],
                ['4', Scope::Number],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['@while', Scope::Keyword],
                ['$i', Scope::Variable],
                ['<=', Scope::Operator],
                ['3', Scope::Number],
                ['{', Scope::Punctuation],
                ['$i', Scope::Variable],
                [':', Scope::Punctuation],
                ['$i', Scope::Variable],
                ['+', Scope::Operator],
                ['1', Scope::Number],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testUseAndForward(): void
    {
        $this->assertSemanticTokens(
            "@use 'sass:math' as m; @forward 'src/list' hide reset, \$gap;",
            [
                ['@use', Scope::Keyword],
                ["'sass:math'", Scope::String],
                ['as', Scope::Keyword],
                ['m', Scope::NamespaceName],
                [';', Scope::Punctuation],
                ['@forward', Scope::Keyword],
                ["'src/list'", Scope::String],
                ['hide', Scope::Keyword],
                ['reset', Scope::AttributeValue],
                [',', Scope::Punctuation],
                ['$gap', Scope::Variable],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testInterpolationInSelectorPropertyAndValue(): void
    {
        $this->assertSemanticTokens(
            '.col-#{$i} { border-#{$side}-color: red; #{$prop}: 1px; width: calc(100% - #{$w}); }',
            [
                ['.col-', Scope::TagName],
                ['#{$i}', Scope::StringTemplateExpression],
                ['{', Scope::Punctuation],
                ['border-', Scope::AttributeName],
                ['#{$side}', Scope::StringTemplateExpression],
                ['-color', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['red', Scope::AttributeValue],
                [';', Scope::Punctuation],
                ['#{$prop}', Scope::StringTemplateExpression],
                [':', Scope::Punctuation],
                ['1px', Scope::Number],
                [';', Scope::Punctuation],
                ['width', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['calc', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['100%', Scope::Number],
                ['-', Scope::Operator],
                ['#{$w}', Scope::StringTemplateExpression],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testInterpolationWithNestedBracesAndStrings(): void
    {
        $this->assertSemanticTokens(
            '.a-#{map-get($m, "}")} { x: y }',
            [
                ['.a-', Scope::TagName],
                ['#{map-get($m, "}")}', Scope::StringTemplateExpression],
                ['{', Scope::Punctuation],
                ['x', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['y', Scope::AttributeValue],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testInterpolationInVariableValue(): void
    {
        $this->assertSemanticTokens(
            '$query: "screen" and #{$size};',
            [
                ['$query', Scope::Variable],
                [':', Scope::Punctuation],
                ['"screen"', Scope::String],
                ['and', Scope::KeywordOperator],
                ['#{$size}', Scope::StringTemplateExpression],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testMaps(): void
    {
        $this->assertSemanticTokens(
            '$theme: (primary: #007bff, sizes: (sm: 4px), "key": map.get($m, a));',
            [
                ['$theme', Scope::Variable],
                [':', Scope::Punctuation],
                ['(', Scope::Punctuation],
                ['primary', Scope::AttributeValue],
                [':', Scope::Punctuation],
                ['#007bff', Scope::BuiltInConstant],
                [',', Scope::Punctuation],
                ['sizes', Scope::AttributeValue],
                [':', Scope::Punctuation],
                ['(', Scope::Punctuation],
                ['sm', Scope::AttributeValue],
                [':', Scope::Punctuation],
                ['4px', Scope::Number],
                [')', Scope::Punctuation],
                [',', Scope::Punctuation],
                ['"key"', Scope::String],
                [':', Scope::Punctuation],
                ['map', Scope::NamespaceName],
                ['.', Scope::Punctuation],
                ['get', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['$m', Scope::Variable],
                [',', Scope::Punctuation],
                ['a', Scope::AttributeValue],
                [')', Scope::Punctuation],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testFunctionsInDeclarationValues(): void
    {
        $this->assertSemanticTokens(
            '.a { color: darken($c, 10%); background: map-get($m, (k: v)); width: math.div(100px, 3); color: color.adjust(#fff, $lightness: 20%); }',
            [
                ['.a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['color', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['darken', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['$c', Scope::Variable],
                [',', Scope::Punctuation],
                ['10%', Scope::Number],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['background', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['map-get', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['$m', Scope::Variable],
                [',', Scope::Punctuation],
                ['(', Scope::Punctuation],
                ['k', Scope::AttributeValue],
                [':', Scope::Punctuation],
                ['v', Scope::AttributeValue],
                [')', Scope::Punctuation],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['width', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['math', Scope::NamespaceName],
                ['.', Scope::Punctuation],
                ['div', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['100px', Scope::Number],
                [',', Scope::Punctuation],
                ['3', Scope::Number],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['color', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['color', Scope::NamespaceName],
                ['.', Scope::Punctuation],
                ['adjust', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['#fff', Scope::BuiltInConstant],
                [',', Scope::Punctuation],
                ['$lightness', Scope::Variable],
                [':', Scope::Punctuation],
                ['20%', Scope::Number],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testVariablesAndModuleFunctionsInsideArguments(): void
    {
        $this->assertSemanticTokens(
            '.a { color: rgba($c, $alpha : .5); margin: fn($args...); width: max(map.get($m, k), 1px); transform: scale(2*$s); }',
            [
                ['.a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['color', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['rgba', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['$c', Scope::Variable],
                [',', Scope::Punctuation],
                ['$alpha', Scope::Variable],
                [':', Scope::Punctuation],
                ['.5', Scope::Number],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['margin', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['fn', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['$args', Scope::Variable],
                ['...', Scope::Operator],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['width', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['max', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['map', Scope::NamespaceName],
                ['.', Scope::Punctuation],
                ['get', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['$m', Scope::Variable],
                [',', Scope::Punctuation],
                ['k', Scope::AttributeValue],
                [')', Scope::Punctuation],
                [',', Scope::Punctuation],
                ['1px', Scope::Number],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['transform', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['scale', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['2', Scope::Number],
                ['*', Scope::Operator],
                ['$s', Scope::Variable],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testCommentsInsideANestedSelector(): void
    {
        $this->assertSemanticTokens(
            ".a { .b /* { */ { x: y } .c // d;\n { x: y } }",
            [
                ['.a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['.b', Scope::TagName],
                ['/* { */', Scope::Comment],
                ['{', Scope::Punctuation],
                ['x', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['y', Scope::AttributeValue],
                ['}', Scope::Punctuation],
                ['.c', Scope::TagName],
                ['// d;', Scope::Comment],
                ['{', Scope::Punctuation],
                ['x', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['y', Scope::AttributeValue],
                ['}', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testExtendWithInterpolatedSelector(): void
    {
        $this->assertSemanticTokens(
            '.a { @extend #{$base}; }',
            [
                ['.a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['@extend', Scope::Keyword],
                ['#{$base}', Scope::StringTemplateExpression],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testDeclarationCutByEndOfInput(): void
    {
        $this->assertSemanticTokens(
            '.a { color',
            [
                ['.a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['color', Scope::AttributeName],
            ],
        );
    }

    public function testLineAndBlockComments(): void
    {
        $this->assertSemanticTokens(
            "// top\n.a { color: red; // trailing\n /* block */ }\n\$x: 1; // after value",
            [
                ['// top', Scope::Comment],
                ['.a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['color', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['red', Scope::AttributeValue],
                [';', Scope::Punctuation],
                ['// trailing', Scope::Comment],
                ['/* block */', Scope::Comment],
                ['}', Scope::Punctuation],
                ['$x', Scope::Variable],
                [':', Scope::Punctuation],
                ['1', Scope::Number],
                [';', Scope::Punctuation],
                ['// after value', Scope::Comment],
            ],
        );
    }

    public function testDoubleSlashInsideUrlIsNotAComment(): void
    {
        $this->assertSemanticTokens(
            '.a { background: url(http://x.com/a.png); } $img: url(//cdn.example/b.png);',
            [
                ['.a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['background', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['url', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['http://x.com/a.png', Scope::String],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['$img', Scope::Variable],
                [':', Scope::Punctuation],
                ['url', Scope::FunctionCall], ['(', Scope::Punctuation],
                ['//cdn.example/b.png', Scope::String],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testAtRootAndDebugDirectives(): void
    {
        $this->assertSemanticTokens(
            '.a { @at-root .b { x: y } @debug "v: #{$v}"; }',
            [
                ['.a', Scope::TagName],
                ['{', Scope::Punctuation],
                ['@at-root', Scope::Keyword],
                ['.b', Scope::TagName],
                ['{', Scope::Punctuation],
                ['x', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['y', Scope::AttributeValue],
                ['}', Scope::Punctuation],
                ['@debug', Scope::Keyword],
                ['"v: #{$v}"', Scope::String],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function sourceProvider(): iterable
    {
        foreach (self::plainCssProvider() as $name => $sample) {
            yield 'css ' . $name => $sample;
        }

        yield 'nested statements after comments' => [".a {\n  // c {\n  color: red;\n  /* d { */\n  .b { x: y }\n}"];
        yield 'unterminated input' => ['.a { color: #{$x'];
        yield 'module variable and operators' => ['$r: math.$pi * 2 % 3 - -1 >= 2; $l: 1px 2px, 3px;'];
        yield 'unknown flag and stray characters' => ['$x: 1 !foo ? ;'];
        yield 'extend with interpolation and stray character' => ['.a { @extend .x-#{$n} ~; }'];
        yield 'comments in a variable value' => ["\$x: 1 /* a */ // b\n;"];
        yield 'variable without a name' => ['.a { b: $ ; }'];
        yield 'attribute selector with ampersand' => ['a[title="a&b"] { x: y }'];
        yield 'parenthesis in a nested selector' => ['.a { :is(.b, .c) { x: y } }'];
        yield 'statement without terminator' => ['.a { .b'];
        yield 'comprehensive fixture' => [(string) file_get_contents(dirname(__DIR__, 2) . '/Language/scss/comprehensive.scss')];
        yield 'example' => [(string) file_get_contents(dirname(__DIR__, 3) . '/examples/languages/scss.scss')];
    }

    #[DataProvider('sourceProvider')]
    public function testTokensRebuildTheSource(string $code): void
    {
        $rebuilt = implode('', array_map(
            static fn(ParsedToken $token): string => $token->getText(),
            $this->parseCode($code)->getTokens(),
        ));

        self::assertSame($code, $rebuilt);
    }

    public function testIdentifier(): void
    {
        self::assertSame('scss', (new ScssLanguage())->getIdentifier());
    }
}
