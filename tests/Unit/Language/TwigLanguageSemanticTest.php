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
use Alto\Code\Highlight\Language\TwigLanguage;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(TwigLanguage::class)]
final class TwigLanguageSemanticTest extends SemanticLanguageTestCase
{
    protected function createLanguage(): LanguageInterface
    {
        return new TwigLanguage();
    }

    public function testExpressionsAndControlStructures(): void
    {
        $code = <<<'TWIG'
        Hello {{ user.name|upper }} {% if active %}Yes{% endif %}
        TWIG;

        $this->assertSemanticTokens(
            $code,
            [
                ['Hello ', Scope::MarkupText],
                ['{{', Scope::Punctuation],
                ['user', Scope::Variable],
                ['.', Scope::Operator],
                ['name', Scope::Variable],
                ['|', Scope::Operator],
                ['upper', Scope::FunctionCall],
                ['}}', Scope::Punctuation],
                ['{%', Scope::Punctuation],
                ['if', Scope::KeywordControl],
                ['active', Scope::Variable],
                ['%}', Scope::Punctuation],
                ['Yes', Scope::MarkupText],
                ['{%', Scope::Punctuation],
                ['endif', Scope::KeywordControl],
                ['%}', Scope::Punctuation],
            ],
        );
    }

    public function testFiltersAndFunctionsUseFunctionCallScope(): void
    {
        $code = <<<'TWIG'
        {{ date|date('Y') }} {{ text | escape }} {{ template_from_string(tpl) }} {{ forms.input('a') }}
        TWIG;

        $this->assertSemanticTokens(
            $code,
            [
                ['{{', Scope::Punctuation],
                ['date', Scope::Variable],
                ['|', Scope::Operator],
                ['date', Scope::FunctionCall],
                ['(', Scope::Operator],
                ["'Y'", Scope::String],
                [')', Scope::Operator],
                ['}}', Scope::Punctuation],
                ['{{', Scope::Punctuation],
                ['text', Scope::Variable],
                ['|', Scope::Operator],
                ['escape', Scope::FunctionCall],
                ['}}', Scope::Punctuation],
                ['{{', Scope::Punctuation],
                ['template_from_string', Scope::FunctionCall],
                ['(', Scope::Operator],
                ['tpl', Scope::Variable],
                [')', Scope::Operator],
                ['}}', Scope::Punctuation],
                ['{{', Scope::Punctuation],
                ['forms', Scope::Variable],
                ['.', Scope::Operator],
                ['input', Scope::FunctionCall],
                ['(', Scope::Operator],
                ["'a'", Scope::String],
                [')', Scope::Operator],
                ['}}', Scope::Punctuation],
            ],
        );
    }

    /**
     * @param list<array{string, Scope}> $expected
     */
    #[DataProvider('provideNamesInContext')]
    public function testNamesAreScopedByPosition(string $code, array $expected): void
    {
        $this->assertSemanticTokens($code, $expected);
    }

    /**
     * @return array<string, array{string, list<array{string, Scope}>}>
     */
    public static function provideNamesInContext(): array
    {
        return [
            'variable named like a filter' => ['{{ date }}', [
                ['{{', Scope::Punctuation], ['date', Scope::Variable], ['}}', Scope::Punctuation],
            ]],
            'assignment to a filter name' => ['{% set upper = 1 %}', [
                ['{%', Scope::Punctuation], ['set', Scope::KeywordControl], ['upper', Scope::Variable],
                ['=', Scope::Operator], ['1', Scope::Number], ['%}', Scope::Punctuation],
            ]],
            'attribute named like a keyword' => ['{{ page.block }}', [
                ['{{', Scope::Punctuation], ['page', Scope::Variable], ['.', Scope::Operator],
                ['block', Scope::Variable], ['}}', Scope::Punctuation],
            ]],
            'block and include functions' => ['{{ block("title") ~ include("a") }}', [
                ['{{', Scope::Punctuation], ['block', Scope::FunctionCall], ['(', Scope::Operator],
                ['"title"', Scope::String], [')', Scope::Operator], ['~', Scope::Operator],
                ['include', Scope::FunctionCall], ['(', Scope::Operator], ['"a"', Scope::String],
                [')', Scope::Operator], ['}}', Scope::Punctuation],
            ]],
            'apply tag filters' => ['{% apply upper|escape %}', [
                ['{%', Scope::Punctuation], ['apply', Scope::KeywordControl], ['upper', Scope::FunctionCall],
                ['|', Scope::Operator], ['escape', Scope::FunctionCall], ['%}', Scope::Punctuation],
            ]],
            'macro definition' => ['{% macro input(name) %}', [
                ['{%', Scope::Punctuation], ['macro', Scope::KeywordControl], ['input', Scope::FunctionDefinition],
                ['(', Scope::Operator], ['name', Scope::Variable], [')', Scope::Operator], ['%}', Scope::Punctuation],
            ]],
            'from import' => ['{% from "forms.twig" import input %}', [
                ['{%', Scope::Punctuation], ['from', Scope::KeywordControl], ['"forms.twig"', Scope::String],
                ['import', Scope::KeywordControl], ['input', Scope::Variable], ['%}', Scope::Punctuation],
            ]],
            'import outside from' => ['{% set import = 1 %}', [
                ['{%', Scope::Punctuation], ['set', Scope::KeywordControl], ['import', Scope::Variable],
                ['=', Scope::Operator], ['1', Scope::Number], ['%}', Scope::Punctuation],
            ]],
            'include ignore missing' => ['{% include "a" ignore missing %}', [
                ['{%', Scope::Punctuation], ['include', Scope::KeywordControl], ['"a"', Scope::String],
                ['ignore', Scope::KeywordControl], ['missing', Scope::KeywordControl], ['%}', Scope::Punctuation],
            ]],
            'guard kind' => ['{% guard function "x" %}', [
                ['{%', Scope::Punctuation], ['guard', Scope::KeywordControl], ['function', Scope::KeywordControl],
                ['"x"', Scope::String], ['%}', Scope::Punctuation],
            ]],
        ];
    }

    /**
     * @param list<string> $tags
     */
    #[DataProvider('provideTagNames')]
    public function testTagNamesAreKeywords(array $tags): void
    {
        foreach ($tags as $tag) {
            $this->assertSemanticTokens(
                "{%- {$tag} -%}",
                [
                    ['{%', Scope::Punctuation],
                    ['-', Scope::Operator],
                    [$tag, Scope::KeywordControl],
                    ['-', Scope::Operator],
                    ['%}', Scope::Punctuation],
                ],
            );
        }
    }

    /**
     * @return array<string, array{list<string>}>
     */
    public static function provideTagNames(): array
    {
        return [
            'twig 3 tags' => [[
                'apply', 'endapply', 'autoescape', 'endautoescape', 'block', 'endblock', 'cache', 'endcache',
                'deprecated', 'do', 'embed', 'endembed', 'extends', 'flush', 'for', 'endfor', 'from', 'guard',
                'endguard', 'if', 'elseif', 'else', 'endif', 'import', 'include', 'macro', 'endmacro', 'sandbox',
                'endsandbox', 'set', 'endset', 'types', 'use', 'verbatim', 'endverbatim', 'with', 'endwith',
            ]],
            'legacy tags' => [['spaceless', 'endspaceless', 'filter', 'endfilter']],
            'extension tags' => [['trans', 'endtrans', 'form_theme', 'stopwatch']],
        ];
    }

    public function testOperatorsAndTests(): void
    {
        $code = <<<'TWIG'
        {% if a is not defined and b is same as(c) or d is divisible by(3) %}
        {{ s starts with 'x' and s ends with 'y' or s matches '/z/' }}
        {{ not x in list and n b-and 1 and items has some v => v }}
        {{ x is null ? null : false }}
        TWIG;

        $this->assertSemanticTokens(
            $code,
            [
                ['{%', Scope::Punctuation],
                ['if', Scope::KeywordControl],
                ['a', Scope::Variable],
                ['is', Scope::KeywordOperator],
                ['not', Scope::KeywordOperator],
                ['defined', Scope::FunctionCall],
                ['and', Scope::KeywordOperator],
                ['b', Scope::Variable],
                ['is', Scope::KeywordOperator],
                ['same', Scope::FunctionCall],
                ['as', Scope::FunctionCall],
                ['(', Scope::Operator],
                ['c', Scope::Variable],
                [')', Scope::Operator],
                ['or', Scope::KeywordOperator],
                ['d', Scope::Variable],
                ['is', Scope::KeywordOperator],
                ['divisible', Scope::FunctionCall],
                ['by', Scope::FunctionCall],
                ['(', Scope::Operator],
                ['3', Scope::Number],
                [')', Scope::Operator],
                ['%}', Scope::Punctuation],
                ['{{', Scope::Punctuation],
                ['s', Scope::Variable],
                ['starts', Scope::KeywordOperator],
                ['with', Scope::KeywordOperator],
                ["'x'", Scope::String],
                ['and', Scope::KeywordOperator],
                ['s', Scope::Variable],
                ['ends', Scope::KeywordOperator],
                ['with', Scope::KeywordOperator],
                ["'y'", Scope::String],
                ['or', Scope::KeywordOperator],
                ['s', Scope::Variable],
                ['matches', Scope::KeywordOperator],
                ["'/z/'", Scope::String],
                ['}}', Scope::Punctuation],
                ['{{', Scope::Punctuation],
                ['not', Scope::KeywordOperator],
                ['x', Scope::Variable],
                ['in', Scope::KeywordControl],
                ['list', Scope::Variable],
                ['and', Scope::KeywordOperator],
                ['n', Scope::Variable],
                ['b-and', Scope::KeywordOperator],
                ['1', Scope::Number],
                ['and', Scope::KeywordOperator],
                ['items', Scope::Variable],
                ['has', Scope::KeywordOperator],
                ['some', Scope::KeywordOperator],
                ['v', Scope::Variable],
                ['=>', Scope::Operator],
                ['v', Scope::Variable],
                ['}}', Scope::Punctuation],
                ['{{', Scope::Punctuation],
                ['x', Scope::Variable],
                ['is', Scope::KeywordOperator],
                ['null', Scope::FunctionCall],
                ['?', Scope::Operator],
                ['null', Scope::Null],
                [':', Scope::Operator],
                ['false', Scope::Boolean],
                ['}}', Scope::Punctuation],
            ],
        );
    }

    public function testEscapedQuotesStayInsideTheString(): void
    {
        $this->assertSemanticTokens(
            <<<'TWIG'
            {{ 'it\'s' ~ "say \"hi\"" ~ 'a\\' }}
            TWIG,
            [
                ['{{', Scope::Punctuation],
                ["'it\\'s'", Scope::String],
                ['~', Scope::Operator],
                ['"say \\"hi\\""', Scope::String],
                ['~', Scope::Operator],
                ["'a\\\\'", Scope::String],
                ['}}', Scope::Punctuation],
            ],
        );
    }

    public function testMultiCharacterOperatorsAndDecimals(): void
    {
        $this->assertSemanticTokens(
            '{{ a != b and c <= 1..5 and d ?? e ?: f and g?.h and 10 // 3 ** 2 and 3.14 and 1_000 }}',
            [
                ['{{', Scope::Punctuation],
                ['a', Scope::Variable],
                ['!=', Scope::Operator],
                ['b', Scope::Variable],
                ['and', Scope::KeywordOperator],
                ['c', Scope::Variable],
                ['<=', Scope::Operator],
                ['1', Scope::Number],
                ['..', Scope::Operator],
                ['5', Scope::Number],
                ['and', Scope::KeywordOperator],
                ['d', Scope::Variable],
                ['??', Scope::Operator],
                ['e', Scope::Variable],
                ['?:', Scope::Operator],
                ['f', Scope::Variable],
                ['and', Scope::KeywordOperator],
                ['g', Scope::Variable],
                ['?.', Scope::Operator],
                ['h', Scope::Variable],
                ['and', Scope::KeywordOperator],
                ['10', Scope::Number],
                ['//', Scope::Operator],
                ['3', Scope::Number],
                ['**', Scope::Operator],
                ['2', Scope::Number],
                ['and', Scope::KeywordOperator],
                ['3.14', Scope::Number],
                ['and', Scope::KeywordOperator],
                ['1_000', Scope::Number],
                ['}}', Scope::Punctuation],
            ],
        );
    }

    public function testStrictComparisonSpaceshipAndSpreadOperators(): void
    {
        $this->assertSemanticTokens(
            '{{ a === b and c !== d and e <=> f }}{% set g = [...h] %}',
            [
                ['{{', Scope::Punctuation],
                ['a', Scope::Variable],
                ['===', Scope::Operator],
                ['b', Scope::Variable],
                ['and', Scope::KeywordOperator],
                ['c', Scope::Variable],
                ['!==', Scope::Operator],
                ['d', Scope::Variable],
                ['and', Scope::KeywordOperator],
                ['e', Scope::Variable],
                ['<=>', Scope::Operator],
                ['f', Scope::Variable],
                ['}}', Scope::Punctuation],
                ['{%', Scope::Punctuation],
                ['set', Scope::KeywordControl],
                ['g', Scope::Variable],
                ['=', Scope::Operator],
                ['[', Scope::Operator],
                ['...', Scope::Operator],
                ['h', Scope::Variable],
                [']', Scope::Operator],
                ['%}', Scope::Punctuation],
            ],
        );
    }

    public function testNullSafeAttributeAccess(): void
    {
        $this->assertSemanticTokens(
            '{{ user?.starts and user?.load() }}',
            [
                ['{{', Scope::Punctuation],
                ['user', Scope::Variable],
                ['?.', Scope::Operator],
                ['starts', Scope::Variable],
                ['and', Scope::KeywordOperator],
                ['user', Scope::Variable],
                ['?.', Scope::Operator],
                ['load', Scope::FunctionCall],
                ['(', Scope::Operator],
                [')', Scope::Operator],
                ['}}', Scope::Punctuation],
            ],
        );
    }

    public function testArrowFunctionOperator(): void
    {
        $this->assertSemanticTokens(
            '{{ items|map(x => x) }}',
            [
                ['{{', Scope::Punctuation],
                ['items', Scope::Variable],
                ['|', Scope::Operator],
                ['map', Scope::FunctionCall],
                ['(', Scope::Operator],
                ['x', Scope::Variable],
                ['=>', Scope::Operator],
                ['x', Scope::Variable],
                [')', Scope::Operator],
                ['}}', Scope::Punctuation],
            ],
        );
    }
}
