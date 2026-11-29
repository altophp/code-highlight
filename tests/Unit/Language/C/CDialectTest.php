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

namespace Alto\Code\Highlight\Tests\Unit\Language\C;

use Alto\Code\Highlight\Language\C\CDialect;
use Alto\Code\Highlight\Scope;
use Alto\Code\Highlight\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(CDialect::class)]
final class CDialectTest extends TestCase
{
    #[DataProvider('keywordProvider')]
    public function testKeywordScope(CDialect $dialect, string $word, ?Scope $expected): void
    {
        self::assertSame($expected, $dialect->keywordScope($word));
        self::assertSame(null !== $expected, $dialect->isKeyword($word));
    }

    /**
     * @return iterable<string, array{CDialect, string, ?Scope}>
     */
    public static function keywordProvider(): iterable
    {
        yield 'shared type' => [CDialect::C, 'int', Scope::BuiltInType];
        yield 'shared control' => [CDialect::Cpp, 'return', Scope::KeywordControl];
        yield 'c auto is a storage class' => [CDialect::C, 'auto', Scope::StorageModifier];
        yield 'cpp auto is a type placeholder' => [CDialect::Cpp, 'auto', Scope::BuiltInType];
        yield 'c restrict' => [CDialect::C, 'restrict', Scope::StorageModifier];
        yield 'cpp has no restrict' => [CDialect::Cpp, 'restrict', null];
        yield 'c typeof' => [CDialect::C, 'typeof', Scope::KeywordOperator];
        yield 'cpp class' => [CDialect::Cpp, 'class', Scope::KeywordDeclaration];
        yield 'c has no class' => [CDialect::C, 'class', null];
        yield 'cpp coroutine' => [CDialect::Cpp, 'co_return', Scope::KeywordControl];
        yield 'cpp this' => [CDialect::Cpp, 'this', Scope::VariableThis];
        yield 'cpp concept' => [CDialect::Cpp, 'concept', Scope::KeywordDeclaration];
        yield 'cpp requires' => [CDialect::Cpp, 'requires', Scope::Keyword];
        yield 'cpp alternative operator' => [CDialect::Cpp, 'not_eq', Scope::KeywordOperator];
        yield 'contextual final is not reserved' => [CDialect::Cpp, 'final', null];
        yield 'literal words are not keywords' => [CDialect::Cpp, 'true', null];
        yield 'plain identifier' => [CDialect::C, 'value', null];
    }

    public function testDialectSupportTypes(): void
    {
        self::assertTrue(CDialect::C->isDialectSupportType('wchar_t'));
        self::assertFalse(CDialect::Cpp->isDialectSupportType('wchar_t'));
        self::assertFalse(CDialect::C->isDialectSupportType('size_t'));
    }

    public function testIsCpp(): void
    {
        self::assertFalse(CDialect::C->isCpp());
        self::assertTrue(CDialect::Cpp->isCpp());
    }
}
