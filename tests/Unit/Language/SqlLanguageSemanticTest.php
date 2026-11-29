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
use Alto\Code\Highlight\Language\SqlLanguage;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(SqlLanguage::class)]
final class SqlLanguageSemanticTest extends SemanticLanguageTestCase
{
    protected function createLanguage(): LanguageInterface
    {
        return new SqlLanguage();
    }

    public function testCommonTableExpressionWithUsingJoin(): void
    {
        $this->assertSemanticTokens(
            'WITH a AS (SELECT id FROM t) SELECT * FROM a JOIN b USING (id);',
            [
                ['WITH', Scope::Keyword],
                ['a', Scope::Variable],
                ['AS', Scope::Keyword],
                ['(', Scope::Punctuation],
                ['SELECT', Scope::Keyword],
                ['id', Scope::Variable],
                ['FROM', Scope::Keyword],
                ['t', Scope::Variable],
                [')', Scope::Punctuation],
                ['SELECT', Scope::Keyword],
                ['*', Scope::Operator],
                ['FROM', Scope::Keyword],
                ['a', Scope::Variable],
                ['JOIN', Scope::Keyword],
                ['b', Scope::Variable],
                ['USING', Scope::Keyword],
                ['(', Scope::Punctuation],
                ['id', Scope::Variable],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testBooleanAndNullLiterals(): void
    {
        $this->assertSemanticTokens(
            'SELECT TRUE, false, Unknown WHERE x IS NOT NULL',
            [
                ['SELECT', Scope::Keyword],
                ['TRUE', Scope::Boolean],
                [',', Scope::Punctuation],
                ['false', Scope::Boolean],
                [',', Scope::Punctuation],
                ['Unknown', Scope::Boolean],
                ['WHERE', Scope::Keyword],
                ['x', Scope::Variable],
                ['IS', Scope::Keyword],
                ['NOT', Scope::Keyword],
                ['NULL', Scope::Null],
            ],
        );
    }

    public function testUpdateSetReturning(): void
    {
        $this->assertSemanticTokens(
            'update t set a = 1 returning a',
            [
                ['update', Scope::Keyword],
                ['t', Scope::Variable],
                ['set', Scope::Keyword],
                ['a', Scope::Variable],
                ['=', Scope::Operator],
                ['1', Scope::Number],
                ['returning', Scope::Keyword],
                ['a', Scope::Variable],
            ],
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function addedKeywordProvider(): iterable
    {
        $keywords = [
            'WITH', 'RECURSIVE', 'USING', 'NATURAL', 'LATERAL', 'SET', 'RETURNING', 'TO', 'IF',
            'INTERSECT', 'EXCEPT', 'ANY', 'SOME', 'ILIKE', 'ESCAPE', 'FILTER',
            'OVER', 'PARTITION', 'WINDOW', 'ROWS', 'RANGE', 'PRECEDING', 'FOLLOWING', 'UNBOUNDED',
            'CURRENT', 'ROW', 'FETCH', 'FIRST', 'NEXT', 'LAST', 'ONLY', 'NULLS',
            'CASCADE', 'RESTRICT', 'SCHEMA', 'FUNCTION', 'PROCEDURE', 'TRIGGER', 'ADD', 'COLUMN',
        ];

        foreach ($keywords as $keyword) {
            yield $keyword => [$keyword];
            yield strtolower($keyword) => [strtolower($keyword)];
        }
    }

    #[DataProvider('addedKeywordProvider')]
    public function testAddedKeywordsMatchCaseInsensitively(string $keyword): void
    {
        $this->assertSemanticTokens($keyword, [[$keyword, Scope::Keyword]]);
    }

    public function testWindowFrameClause(): void
    {
        $this->assertSemanticTokens(
            'OVER (PARTITION BY g ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW)',
            [
                ['OVER', Scope::Keyword],
                ['(', Scope::Punctuation],
                ['PARTITION', Scope::Keyword],
                ['BY', Scope::Keyword],
                ['g', Scope::Variable],
                ['ROWS', Scope::Keyword],
                ['BETWEEN', Scope::Keyword],
                ['UNBOUNDED', Scope::Keyword],
                ['PRECEDING', Scope::Keyword],
                ['AND', Scope::Keyword],
                ['CURRENT', Scope::Keyword],
                ['ROW', Scope::Keyword],
                [')', Scope::Punctuation],
            ],
        );
    }

    public function testKeywordsInsideLongerIdentifiersStayIdentifiers(): void
    {
        $this->assertSemanticTokens(
            'SELECT with_tax, true_count, null_ratio, settings, nullable FROM users_using',
            [
                ['SELECT', Scope::Keyword],
                ['with_tax', Scope::Variable],
                [',', Scope::Punctuation],
                ['true_count', Scope::Variable],
                [',', Scope::Punctuation],
                ['null_ratio', Scope::Variable],
                [',', Scope::Punctuation],
                ['settings', Scope::Variable],
                [',', Scope::Punctuation],
                ['nullable', Scope::Variable],
                ['FROM', Scope::Keyword],
                ['users_using', Scope::Variable],
            ],
        );
    }

    public function testQuotedIdentifiersAndStringsAreNotKeywords(): void
    {
        $this->assertSemanticTokens(
            'SELECT "with", `true`, \'null\'',
            [
                ['SELECT', Scope::Keyword],
                ['"with"', Scope::Variable],
                [',', Scope::Punctuation],
                ['`true`', Scope::Variable],
                [',', Scope::Punctuation],
                ["'null'", Scope::String],
            ],
        );
    }
}
