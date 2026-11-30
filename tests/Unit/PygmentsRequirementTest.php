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

use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\SkippedTest;
use PHPUnit\Framework\TestCase;

/**
 * Checks that the Pygments comparison cannot be skipped silently when ALTO_REQUIRE_PYGMENTS is set.
 */
#[CoversNothing]
final class PygmentsRequirementTest extends TestCase
{
    private string|false $originalValue;

    protected function setUp(): void
    {
        $this->originalValue = getenv(PygmentsComparisonTest::REQUIRE_PYGMENTS_ENV);
    }

    protected function tearDown(): void
    {
        $this->setRequirement($this->originalValue);
    }

    /**
     * @return iterable<string, array{string|false, bool}>
     */
    public static function requirementProvider(): iterable
    {
        yield 'unset' => [false, false];
        yield 'empty' => ['', false];
        yield 'zero' => ['0', false];
        yield 'one' => ['1', true];
        yield 'other value' => ['true', true];
    }

    #[DataProvider('requirementProvider')]
    public function testIsPygmentsRequiredReadsTheEnvironment(string|false $value, bool $expected): void
    {
        $this->setRequirement($value);

        self::assertSame($expected, PygmentsComparisonTest::isPygmentsRequired());
    }

    public function testMissingPygmentsFailsWhenRequired(): void
    {
        $this->setRequirement('1');

        $exception = $this->catchMissingPygments();

        self::assertInstanceOf(AssertionFailedError::class, $exception);
        self::assertNotInstanceOf(SkippedTest::class, $exception);
        self::assertStringContainsString('ALTO_REQUIRE_PYGMENTS is set', $exception->getMessage());
    }

    public function testMissingPygmentsSkipsWhenNotRequired(): void
    {
        $this->setRequirement(false);

        $exception = $this->catchMissingPygments();

        self::assertInstanceOf(SkippedTest::class, $exception);
        self::assertStringContainsString('Pygments is not installed', $exception->getMessage());
    }

    private function catchMissingPygments(): \Throwable
    {
        try {
            PygmentsComparisonTest::handleMissingPygments();
        } catch (\Throwable $exception) {
            return $exception;
        }
    }

    private function setRequirement(string|false $value): void
    {
        $name = PygmentsComparisonTest::REQUIRE_PYGMENTS_ENV;

        putenv(false === $value ? $name : $name . '=' . $value);
    }
}
